<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

/*
| Scheduled maintenance. On the server, run the scheduler every minute:
|   * * * * * cd /path/to/navs-alumni && php artisan schedule:run >> /dev/null 2>&1
| (see docs/DEPLOYMENT.md). Locally: php artisan schedule:work
*/
Schedule::command('backup:run')->dailyAt('01:30')->withoutOverlapping()->onOneServer()
    ->after(fn() => Artisan::call('backup:verify'));
Schedule::command('privacy:prune')->weeklyOn(0, '02:30');
// Once fingerprints were recorded at deployment, check the code files every day.
Schedule::command('security:file-integrity')->dailyAt('03:00')
    ->when(fn() => is_file(\App\Console\Commands\FileIntegrity::manifestPath()));
// Web shells or stray backups dropped into public/ (production only: dev copies hold test files).
Schedule::command('security:check-public')->dailyAt('03:15')->environments(['production']);
