<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Check for expiring driver functions and suggest employment end reports
Schedule::command('driver-functions:check-expiring --days=30')->dailyAt('08:00'); // 30 days warning
Schedule::command('driver-functions:check-expiring --days=7')->dailyAt('08:00');  // 7 days warning

// Reservail: Bestellungen alle 5 Minuten abholen (Pull-Alternative zu Webhooks)
Schedule::command('reservail:pull-orders')->everyFiveMinutes();
Schedule::command('reservail:pull-service-orders')->everyFiveMinutes();
Schedule::command('occupancy:prune')->daily();

// Infrastructure inspection management
Schedule::command('inspections:generate')->daily();
Schedule::command('inspections:notify-upcoming --days=7')->weeklyOn(1, '08:00');
Schedule::command('inspections:notify-upcoming --days=1')->dailyAt('08:00');

// Check GitHub Releases for a newer Railsky version
Schedule::command('railsky:check-updates')->daily();

// Report builder: send scheduled reports by e-mail (each run is claimed atomically, see ScheduledReportService)
Schedule::command('reports:send-scheduled')->everyMinute()->withoutOverlapping(10);
