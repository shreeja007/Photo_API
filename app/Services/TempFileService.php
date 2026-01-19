<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\DeleteTempFileJob;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * TempFileService handles temporary file storage with automatic cleanup.
 * 
 * All processed images are stored in storage/app/tmp with UUID tokens.
 * Files are automatically scheduled for deletion after 30 seconds.
 * The tmp directory is NOT publicly accessible.
 */
class TempFileService
{
    /**
     * Temp directory path relative to storage/app
     */
    private const TMP_DIR = 'tmp';

    /**
     * Auto-delete delay in seconds (30s as per privacy requirement)
     */
    private const DELETE_DELAY_SECONDS = 30;

    /**
     * Store image data and return a unique token.
     * Schedules automatic deletion after 30 seconds.
     *
     * @param string $imageData Binary image data
     * @param string $extension File extension (jpg, jpeg)
     * @return string UUID token for retrieval
     */
    public function store(string $imageData, string $extension = 'jpg'): string
    {
        $token = Str::uuid()->toString();
        $filename = $this->buildFilename($token, $extension);
        $path = self::TMP_DIR . '/' . $filename;

        // Ensure tmp directory exists
        $this->ensureDirectoryExists();

        // Store the file
        Storage::disk('local')->put($path, $imageData);

        // Schedule deletion after 30 seconds
        $this->scheduleDelete($token, $extension);

        return $token;
    }

    /**
     * Retrieve file data by token.
     *
     * @param string $token UUID token
     * @return array{data: string, mime: string}|null File data and mime type, or null if not found
     */
    public function retrieve(string $token): ?array
    {
        // Validate token format (UUID)
        if (!$this->isValidToken($token)) {
            return null;
        }

        // Try both jpg and jpeg extensions
        foreach (['jpg', 'jpeg'] as $extension) {
            $path = $this->buildPath($token, $extension);

            if (Storage::disk('local')->exists($path)) {
                return [
                    'data' => Storage::disk('local')->get($path),
                    'mime' => 'image/jpeg',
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

        $deleted = false;

        // Try both extensions
        foreach (['jpg', 'jpeg'] as $extension) {
            $path = $this->buildPath($token, $extension);

            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
                $deleted = true;
            }
        }

        return $deleted;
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

        foreach (['jpg', 'jpeg'] as $extension) {
            if (Storage::disk('local')->exists($this->buildPath($token, $extension))) {
                return true;
            }
        }

        return false;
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

        foreach (['jpg', 'jpeg'] as $extension) {
            $path = $this->buildPath($token, $extension);

            if (Storage::disk('local')->exists($path)) {
                return Storage::disk('local')->path($path);
            }
        }

        return null;
    }

    /**
     * Clean up old files in the tmp directory.
     *
     * @param int $olderThanSeconds Delete files older than this many seconds
     * @return int Number of files deleted
     */
    public function cleanup(int $olderThanSeconds = 60): int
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
            if (!preg_match('/^[a-f0-9-]{36}\.(jpg|jpeg)$/i', $filename)) {
                continue;
            }

            $fullPath = Storage::disk('local')->path($file);
            $modifiedTime = filemtime($fullPath);

            if ($modifiedTime && $modifiedTime < $cutoff) {
                Storage::disk('local')->delete($file);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Schedule automatic file deletion.
     *
     * @param string $token UUID token
     * @param string $extension File extension
     * @return void
     */
    private function scheduleDelete(string $token, string $extension): void
    {
        DeleteTempFileJob::dispatch($token, $extension)
            ->delay(now()->addSeconds(self::DELETE_DELAY_SECONDS));
    }

    /**
     * Build the relative storage path for a token.
     *
     * @param string $token UUID token
     * @param string $extension File extension
     * @return string
     */
    private function buildPath(string $token, string $extension): string
    {
        return self::TMP_DIR . '/' . $this->buildFilename($token, $extension);
    }

    /**
     * Build the filename for a token.
     *
     * @param string $token UUID token
     * @param string $extension File extension
     * @return string
     */
    private function buildFilename(string $token, string $extension): string
    {
        return $token . '.' . ltrim($extension, '.');
    }

    /**
     * Validate that a token is a valid UUID format.
     *
     * @param string $token
     * @return bool
     */
    private function isValidToken(string $token): bool
    {
        return (bool) preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i', $token);
    }

    /**
     * Ensure the tmp directory exists.
     *
     * @return void
     */
    private function ensureDirectoryExists(): void
    {
        if (!Storage::disk('local')->exists(self::TMP_DIR)) {
            Storage::disk('local')->makeDirectory(self::TMP_DIR);
        }
    }
}
