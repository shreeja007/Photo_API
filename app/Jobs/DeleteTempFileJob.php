<?php

declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * DeleteTempFileJob handles automatic deletion of temporary files.
 *
 * Dispatched with delay when a file is stored:
 * - Default mode: 30 second delay
 * - Session mode: delay matches session TTL (10 minutes)
 *
 * Session-aware:
 * - Checks if session has been refreshed before deleting
 * - Only deletes if session has expired or doesn't exist
 *
 * Ensures privacy by auto-deleting processed images.
 */
class DeleteTempFileJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout = 30;

    /**
     * Cache key prefix for session metadata
     */
    private const CACHE_PREFIX = 'photoapi:session:';

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly string $token,
        public readonly string $extension = 'jpg',
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Check if session exists and is still active
        $session = Cache::get(self::CACHE_PREFIX . $this->token);

        if ($session !== null) {
            $expiresAt = $session['expires_at'] ?? 0;

            // If session hasn't expired yet, don't delete
            // The session was refreshed after this job was dispatched
            if ($expiresAt > time()) {
                Log::debug('Skipping temp file deletion - session still active', [
                    'token' => $this->token,
                    'expires_at' => date('c', $expiresAt),
                ]);
                return;
            }
        }

        // Delete the file
        $deleted = false;

        // Try all supported extensions
        foreach (['jpg', 'jpeg', 'png', 'webp', 'gif'] as $ext) {
            $path = 'tmp/' . $this->token . '.' . $ext;

            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
                $deleted = true;

                Log::debug('Temp file auto-deleted', [
                    'token' => $this->token,
                    'extension' => $ext,
                ]);
            }
        }

        // Clean up session metadata
        Cache::forget(self::CACHE_PREFIX . $this->token);

        if (!$deleted) {
            Log::debug('Temp file already deleted or not found', [
                'token' => $this->token,
            ]);
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(?\Throwable $exception): void
    {
        Log::error('Failed to auto-delete temp file', [
            'token' => $this->token,
            'error' => $exception?->getMessage(),
        ]);
    }

    /**
     * Get the tags that should be assigned to the job.
     *
     * @return array<int, string>
     */
    public function tags(): array
    {
        return ['temp-file-cleanup', 'token:' . $this->token];
    }
}
