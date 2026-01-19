<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\TempFileService;
use Illuminate\Console\Command;

/**
 * CleanupTempFiles is a safety net for missed file deletions.
 *
 * Runs every 2 hours to remove any files that weren't deleted
 * by the normal job-based deletion mechanism.
 *
 * This is NOT the primary deletion mechanism - that's handled by
 * DeleteTempFileJob dispatched with delays.
 */
class CleanupTempFiles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'photoapi:cleanup
                            {--older-than=7200 : Delete files older than this many seconds (default: 2 hours)}
                            {--dry-run : Show what would be deleted without actually deleting}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up old temporary files (safety net for missed deletions)';

    /**
     * Execute the console command.
     */
    public function handle(TempFileService $tempFileService): int
    {
        $olderThan = (int) $this->option('older-than');
        $dryRun = (bool) $this->option('dry-run');

        if ($dryRun) {
            $this->info('DRY RUN - No files will actually be deleted');
        }

        $this->info("Cleaning up temp files older than {$olderThan} seconds...");

        if ($dryRun) {
            // For dry run, we just count files that would be deleted
            $this->info('(Dry run not implemented for counting - run without --dry-run to clean up)');
            return self::SUCCESS;
        }

        $count = $tempFileService->cleanup($olderThan);

        if ($count > 0) {
            $this->info("Cleaned up {$count} old temporary file(s).");
        } else {
            $this->info('No old temporary files found.');
        }

        return self::SUCCESS;
    }
}
