<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\TempFileService;
use Illuminate\Console\Command;

/**
 * PhotosCleanupCommand provides backup cleanup for temporary files.
 * 
 * Usage: php artisan photos:cleanup --older-than=60
 * 
 * This command is a safety net for the queue-based auto-deletion.
 * It should be run periodically via cron to catch any files that
 * weren't deleted by the queue (e.g., if queue was down).
 */
class PhotosCleanupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'photos:cleanup 
                            {--older-than=60 : Delete files older than this many seconds}
                            {--dry-run : Show what would be deleted without actually deleting}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up expired temporary photo files';

    /**
     * Execute the console command.
     */
    public function handle(TempFileService $tempFileService): int
    {
        $olderThan = (int) $this->option('older-than');
        $dryRun = $this->option('dry-run');

        if ($olderThan < 30) {
            $this->error('Minimum --older-than value is 30 seconds.');
            return Command::FAILURE;
        }

        $this->info("Cleaning up temp files older than {$olderThan} seconds...");

        if ($dryRun) {
            $this->warn('DRY RUN - no files will be deleted.');
        }

        if ($dryRun) {
            // In dry run, just count what would be deleted
            $count = $this->countOldFiles($olderThan);
            $this->info("Would delete {$count} file(s).");
        } else {
            $count = $tempFileService->cleanup($olderThan);
            $this->info("Deleted {$count} file(s).");
        }

        return Command::SUCCESS;
    }

    /**
     * Count files that would be deleted (for dry run).
     */
    private function countOldFiles(int $olderThanSeconds): int
    {
        $count = 0;
        $cutoff = time() - $olderThanSeconds;
        $directory = storage_path('app/tmp');

        if (!is_dir($directory)) {
            return 0;
        }

        $files = glob($directory . '/*.{jpg,jpeg}', GLOB_BRACE);

        foreach ($files as $file) {
            $filename = basename($file);
            // Only count files matching UUID pattern
            if (!preg_match('/^[a-f0-9-]{36}\.(jpg|jpeg)$/i', $filename)) {
                continue;
            }

            if (filemtime($file) < $cutoff) {
                $this->line("  Would delete: {$filename}");
                $count++;
            }
        }

        return $count;
    }
}
