<?php

namespace App\Console\Commands;

use App\Models\Settings;
use App\Services\ReservailSyncService;
use Illuminate\Console\Command;

class ReservailPullOrders extends Command
{
    protected $signature = 'reservail:pull-orders
                            {--since=  : Bestellungen ab diesem Zeitpunkt holen (ISO-Datetime). Standard: letzter Pull}
                            {--fresh   : Alle offenen Bestellungen ohne Zeitfilter holen (Erstabgleich)}';

    protected $description = 'Holt neue/geänderte Bestellungen von Reservail (Pull-Alternative zu Webhooks)';

    public function handle(ReservailSyncService $service): int
    {
        $settings = Settings::current();

        $since = null;
        if (! $this->option('fresh')) {
            $since = $this->option('since')
                ?? ($settings->reservail_settings['last_pull_at'] ?? null);
        }

        $result = $service->pullForTenant($settings, $since);

        if ($result['error']) {
            $this->error("Fehler: {$result['error']}");
        } else {
            $this->line("Neu: {$result['imported']} | Storniert: {$result['cancelled']} | Übersprungen: {$result['skipped']}");
        }

        return Command::SUCCESS;
    }
}
