<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Send 3-day and 24-hour reminder emails. Hourly reliably catches both windows;
// the command is idempotent so overlapping/retried ticks never double-send.
Schedule::command('events:send-reminders')->hourly()->withoutOverlapping();
