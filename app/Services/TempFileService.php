<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\DeleteTempFileJob;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * TempFileService handles temporary file storage with automatic cleanup.
 *
 * Privacy requirements:
 * - Default deletion: 30 seconds after processing completes
 * - Session mode: 10 minute TTL from last activity (refreshable)
 * - Manual delete: Always available
 * - Backup cleanup: Scheduled job every 2 hours
 *
 * All processed images are stored in storage/app/tmp with UUID tokens.
 * The tmp directory is NOT publicly accessible.
 */
class TempFileService
{
    /**
     * Temp directory path relative to storage/app
     */
    private const TMP_DIR = 'tmp';

    /**
     * Default auto-delete delay in seconds (30s)
     */
    private const DEFAULT_DELETE_DELAY_SECONDS = 30;

    /**
     * Session TTL in seconds (10 minutes)
     */
    private const SESSION_TTL_SECONDS = 600;

    /**
     * Cache key prefix for session metadata
     */
    private const CACHE_PREFIX = 'photoapi:session:';

    /**
     * Store image data and return a unique token.
     * Schedules automatic deletion based on mode.
     *
     * @param string $imageData Binary image data
     * @param string $extension File extension (jpg, png, webp)
     * @param bool $continueEditing Whether to enable session mode (10 min TTL)
     * @return string UUID token for retrieval
     */
    public function store(string $imageData, string $extension = 'jpg', bool $continueEditing = false): string
    {
        $token = Str::uuid()->toString();
        $extension = $this->normalizeExtension($extension);
        $filename = $this->buildFilename($token, $extension);
        $path = self::TMP_DIR . '/' . $filename;

        // Ensure tmp directory exists
        $this->ensureDirectoryExists();

        // Store the file
        Storage::disk('local')->put($path, $imageData);

        if ($continueEditing) {
            // Session mode: store metadata and schedule deletion at TTL expiry
            $this->createSession($token, $extension);
        } else {
            // Default mode: delete after 30 seconds
            $this->scheduleDelete($token, $extension, self::DEFAULT_DELETE_DELAY_SECONDS);
        }

        return $token;
    }

    /**
     * Update an existing file (for continued editing).
     * Refreshes the session TTL.
     *
     * @param string $token Existing token
     * @param string $imageData New image data
     * @param string $extension File extension
     * @return bool True if updated successfully
     */
    public function update(string $token, string $imageData, string $extension = 'jpg'): bool
    {
        if (!$this->isValidToken($token)) {
            return false;
        }

        // Check if session exists
        $session = $this->getSession($token);
        if ($session === null) {
            return false;
        }

        // Delete old file(s)
        $this->deleteFilesByToken($token);

        // Store new file
        $extension = $this->normalizeExtension($extension);
        $path = $this->buildPath($token, $extension);
        Storage::disk('local')->put($path, $imageData);

        // Refresh session TTL
        $this->refreshSession($token, $extension);

        return true;
    }

    /**
     * Retrieve file data by token.
     *
     * @param string $token UUID token
     * @return array{data: string, mime: string, extension: string}|null File data and mime type, or null if not found
     */
    public function retrieve(string $token): ?array
    {
        // Validate token format (UUID)
        if (!$this->isValidToken($token)) {
            return null;
        }

        // Check all supported extensions
        foreach (['jpg', 'jpeg', 'png', 'webp', 'gif'] as $extension) {
            $path = $this->buildPath($token, $extension);

            if (Storage::disk('local')->exists($path)) {
                $mime = $this->getMimeType($extension);
                return [
                    'data' => Storage::disk('local')->get($path),
                    'mime' => $mime,
                    'extension' => $extension,
                ];
            }
        }

        return null;
    }

    /**
     * Delete a file by token immediately.
     *
     * @param string $token UUID token
     * @return bool True if file was deleted, false if not found
     */
    public function delete(string $token): bool
    {
        if (!$this->isValidToken($token)) {
            return false;
        }

        // Delete session metadata
        $this->deleteSession($token);

        // Delete file(s)
        return $this->deleteFilesByToken($token);
    }

    /**
     * Check if a file exists by token.
     *
     * @param string $token UUID token
     * @return bool
     */
    public function exists(string $token): bool
    {
        if (!$this->isValidToken($token)) {
            return false;
        }

        foreach (['jpg', 'jpeg', 'png', 'webp', 'gif'] as $extension) {
            if (Storage::disk('local')->exists($this->buildPath($token, $extension))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get file status including expiry information.
     *
     * @param string $token UUID token
     * @return array|null Status info or null if not found
     */
    public function getStatus(string $token): ?array
    {
        if (!$this->isValidToken($token)) {
            return null;
        }

        if (!$this->exists($token)) {
            return null;
        }

        $session = $this->getSession($token);
        $fileInfo = $this->getFileInfo($token);

        if ($session !== null) {
            // Session mode
            $expiresAt = $session['expires_at'];
            $remainingSeconds = max(0, $expiresAt - time());

            return [
                'exists' => true,
                'mode' => 'session',
                'session_active' => $remainingSeconds > 0,
                'expires_at' => date('c', $expiresAt),
                'remaining_seconds' => $remainingSeconds,
                'last_activity_at' => date('c', $session['last_activity_at']),
                'extension' => $session['extension'],
                'file_size' => $fileInfo['size'] ?? null,
                'file_size_formatted' => $fileInfo['size_formatted'] ?? null,
            ];
        }

        // Non-session mode (file exists but no session = already queued for deletion)
        return [
            'exists' => true,
            'mode' => 'default',
            'session_active' => false,
            'expires_at' => null,
            'remaining_seconds' => null,
            'extension' => $fileInfo['extension'] ?? 'jpg',
            'file_size' => $fileInfo['size'] ?? null,
            'file_size_formatted' => $fileInfo['size_formatted'] ?? null,
        ];
    }

    /**
     * Refresh session TTL (called on each edit in session mode).
     *
     * @param string $token UUID token
     * @param string|null $extension New extension (if changed)
     * @return bool True if refreshed, false if session doesn't exist
     */
    public function refreshSession(string $token, ?string $extension = null): bool
    {
        $session = $this->getSession($token);
        if ($session === null) {
            return false;
        }

        $now = time();
        $newExpiresAt = $now + self::SESSION_TTL_SECONDS;

        $session['last_activity_at'] = $now;
        $session['expires_at'] = $newExpiresAt;
        if ($extension !== null) {
            $session['extension'] = $this->normalizeExtension($extension);
        }

        // Update cache
        Cache::put(
            self::CACHE_PREFIX . $token,
            $session,
            $newExpiresAt
        );

        // Reschedule deletion job
        $this->scheduleDelete($token, $session['extension'], self::SESSION_TTL_SECONDS);

        return true;
    }

    /**
     * Enable session mode for an existing token.
     *
     * @param string $token UUID token
     * @return bool True if session created
     */
    public function enableSession(string $token): bool
    {
        if (!$this->exists($token)) {
            return false;
        }

        $fileInfo = $this->getFileInfo($token);
        $extension = $fileInfo['extension'] ?? 'jpg';

        $this->createSession($token, $extension);

        return true;
    }

    /**
     * Get the full storage path for a token.
     *
     * @param string $token UUID token
     * @return string|null Full path or null if not found
     */
    public function getFullPath(string $token): ?string
    {
        if (!$this->isValidToken($token)) {
            return null;
        }

        foreach (['jpg', 'jpeg', 'png', 'webp', 'gif'] as $extension) {
            $path = $this->buildPath($token, $extension);

            if (Storage::disk('local')->exists($path)) {
                return Storage::disk('local')->path($path);
            }
        }

        return null;
    }

    /**
     * Clean up old files in the tmp directory.
     * Safety net for missed deletions (runs every 2 hours).
     *
     * @param int $olderThanSeconds Delete files older than this many seconds (default: 2 hours)
     * @return int Number of files deleted
     */
    public function cleanup(int $olderThanSeconds = 7200): int
    {
        $count = 0;
        $cutoff = time() - $olderThanSeconds;
        $directory = self::TMP_DIR;

        if (!Storage::disk('local')->exists($directory)) {
            return 0;
        }

        $files = Storage::disk('local')->files($directory);

        foreach ($files as $file) {
            // Only process files matching our naming pattern (UUID.ext)
            $filename = basename($file);
            if (!preg_match('/^[a-f0-9-]{36}\.(jpg|jpeg|png|webp|gif)$/i', $filename)) {
                continue;
            }

            $fullPath = Storage::disk('local')->path($file);
            $modifiedTime = filemtime($fullPath);

            if ($modifiedTime && $modifiedTime < $cutoff) {
                // Also clean up any orphaned session data
                $token = pathinfo($filename, PATHINFO_FILENAME);
                $this->deleteSession($token);

                Storage::disk('local')->delete($file);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Create a session for continue-editing mode.
     */
    private function createSession(string $token, string $extension): void
    {
        $now = time();
        $expiresAt = $now + self::SESSION_TTL_SECONDS;

        $session = [
            'token' => $token,
            'extension' => $extension,
            'created_at' => $now,
            'last_activity_at' => $now,
            'expires_at' => $expiresAt,
        ];

        Cache::put(
            self::CACHE_PREFIX . $token,
            $session,
            $expiresAt
        );

        // Schedule deletion at expiry
        $this->scheduleDelete($token, $extension, self::SESSION_TTL_SECONDS);
    }

    /**
     * Get session data from cache.
     */
    private function getSession(string $token): ?array
    {
        return Cache::get(self::CACHE_PREFIX . $token);
    }

    /**
     * Delete session data from cache.
     */
    private function deleteSession(string $token): void
    {
        Cache::forget(self::CACHE_PREFIX . $token);
    }

    /**
     * Delete all files for a token.
     */
    private function deleteFilesByToken(string $token): bool
    {
        $deleted = false;

        foreach (['jpg', 'jpeg', 'png', 'webp', 'gif'] as $extension) {
            $path = $this->buildPath($token, $extension);

            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
                $deleted = true;
            }
        }

        return $deleted;
    }

    /**
     * Get file info for a token.
     */
    private function getFileInfo(string $token): array
    {
        foreach (['jpg', 'jpeg', 'png', 'webp', 'gif'] as $extension) {
            $path = $this->buildPath($token, $extension);

            if (Storage::disk('local')->exists($path)) {
                $fullPath = Storage::disk('local')->path($path);
                $size = filesize($fullPath);

                return [
                    'extension' => $extension,
                    'path' => $path,
                    'size' => $size,
                    'size_formatted' => $this->formatBytes((int) $size),
                ];
            }
        }

        return [];
    }

    /**
     * Schedule automatic file deletion.
     */
    private function scheduleDelete(string $token, string $extension, int $delaySeconds): void
    {
        DeleteTempFileJob::dispatch($token, $extension)
            ->delay(now()->addSeconds($delaySeconds));
    }

    /**
     * Build the relative storage path for a token.
     */
    private function buildPath(string $token, string $extension): string
    {
        return self::TMP_DIR . '/' . $this->buildFilename($token, $extension);
    }

    /**
     * Build the filename for a token.
     */
    private function buildFilename(string $token, string $extension): string
    {
        return $token . '.' . ltrim($extension, '.');
    }

    /**
     * Validate that a token is a valid UUID format.
     */
    private function isValidToken(string $token): bool
    {
        return (bool) preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i', $token);
    }

    /**
     * Normalize file extension.
     */
    private function normalizeExtension(string $extension): string
    {
        $extension = strtolower(ltrim($extension, '.'));

        // Normalize jpeg to jpg
        if ($extension === 'jpeg') {
            return 'jpg';
        }

        return $extension;
    }

    /**
     * Get MIME type for extension.
     */
    private function getMimeType(string $extension): string
    {
        return match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/jpeg',
        };
    }

    /**
     * Ensure the tmp directory exists.
     */
    private function ensureDirectoryExists(): void
    {
        if (!Storage::disk('local')->exists(self::TMP_DIR)) {
            Storage::disk('local')->makeDirectory(self::TMP_DIR);
        }
    }

    /**
     * Format bytes to human-readable string.
     */
    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 2) . ' KB';
        }

        return round($bytes / (1024 * 1024), 2) . ' MB';
    }
}
