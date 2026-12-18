<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Scheduled inbound email polling for Travel Booking module
Schedule::command('travel:poll-inbound')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground();

// Scheduled Vendor Outstanding Report notifications (evaluates Asia/Jakarta due schedules)
Schedule::command('travel:dispatch-vendor-outstanding-reports')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

// Scheduled RFP Due Date Reminders (evaluates Asia/Jakarta due schedules every minute)
Schedule::command('travel:dispatch-rfp-due-date-reminders')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();
