<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled Tasks
|--------------------------------------------------------------------------
|
| Backup cleanup runs every 2 hours as a safety net for missed deletions.
| This is NOT the primary deletion mechanism - that's handled by
| DeleteTempFileJob dispatched with delays.
|
*/

Schedule::command('photoapi:cleanup --older-than=7200')
    ->everyTwoHours()
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/cleanup.log'));
