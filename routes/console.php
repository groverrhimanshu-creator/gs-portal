<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ---- The Learning Solutions: automatic emails ----
// These run only while the scheduler is running (see README-WEEK5.md).
Schedule::command('classes:send-reminders')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('classes:check-no-shows')->everyMinute()->withoutOverlapping();
Schedule::command('payments:send-reminders')->dailyAt('13:00'); // server time (UTC): 8 am Toronto, 6:30 pm India
