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
