<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\TempFileService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * DeleteTempFileJob handles automatic deletion of temporary files.
 * 
 * Dispatched with 30-second delay when a file is stored.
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
        $path = 'tmp/' . $this->token . '.' . $this->extension;

        if (Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);

            Log::debug('Temp file auto-deleted', [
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
