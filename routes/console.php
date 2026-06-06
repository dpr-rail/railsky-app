<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule subscription status processing to run daily at midnight
Schedule::command('subscriptions:process-statuses')->daily();

// Schedule price change activation to run daily at 1 AM
Schedule::command('prices:activate-scheduled')->dailyAt('01:00');

// Notify tenants about upcoming price changes (30 days before)
Schedule::command('prices:notify-upcoming --days=30')->weeklyOn(1, '09:00');

// Reminder notification (7 days before)
Schedule::command('prices:notify-upcoming --days=7')->weeklyOn(1, '09:00');

// Notify tenant admins about expiring subscriptions
Schedule::command('subscriptions:notify-expiring --days=60')->weeklyOn(1, '09:00');
Schedule::command('subscriptions:notify-expiring --days=30')->weeklyOn(1, '09:00');
Schedule::command('subscriptions:notify-expiring --days=7')->weeklyOn(1, '09:00');

// Check for expiring driver functions and suggest employment end reports
Schedule::command('driver-functions:check-expiring --days=30')->dailyAt('08:00'); // 30 days warning
Schedule::command('driver-functions:check-expiring --days=7')->dailyAt('08:00');  // 7 days warning

// TrassenFlix: Bestellungen alle 5 Minuten abholen (Pull-Alternative zu Webhooks)
Schedule::command('trassenflix:pull-orders')->everyFiveMinutes();

// Infrastructure inspection management
Schedule::command('inspections:generate')->daily();
Schedule::command('inspections:notify-upcoming --days=7')->weeklyOn(1, '08:00');
Schedule::command('inspections:notify-upcoming --days=1')->dailyAt('08:00');
