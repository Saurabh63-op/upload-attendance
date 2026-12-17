<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment('Track time. Build trust. — Medusa');
})->purpose('Display an inspiring quote');

// Privacy: delete old check-in/out selfies (needs `php artisan schedule:run` every minute via cron / Task Scheduler).
Schedule::command('attendance:purge-photos')->dailyAt('02:00');
