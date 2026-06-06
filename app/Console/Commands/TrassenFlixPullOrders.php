<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\TrassenFlixSyncService;
use Illuminate\Console\Command;

class TrassenFlixPullOrders extends Command
{
    protected $signature = 'trassenflix:pull-orders
                            {--tenant= : Nur für diesen Tenant (ID) ausführen}
                            {--since=  : Bestellungen ab diesem Zeitpunkt holen (ISO-Datetime). Standard: letzter Pull}
                            {--fresh   : Alle offenen Bestellungen ohne Zeitfilter holen (Erstabgleich)}';

    protected $description = 'Holt neue/geänderte Bestellungen von TrassenFlix (Pull-Alternative zu Webhooks)';

    public function handle(TrassenFlixSyncService $service): int
    {
        $tenantId = $this->option('tenant');
        $tenants = $tenantId
            ? Tenant::where('id', $tenantId)->get()
            : Tenant::all();

        foreach ($tenants as $tenant) {
            $this->info("Tenant {$tenant->id}:");

            $since = null;
            if (! $this->option('fresh')) {
                $since = $this->option('since')
                    ?? ($tenant->trassenflix_settings['last_pull_at'] ?? null);
            }

            tenancy()->initialize($tenant);

            $result = $service->pullForTenant($tenant, $since);

            tenancy()->end();

            if ($result['error']) {
                $this->error("  Fehler: {$result['error']}");
            } else {
                $this->line("  Neu: {$result['imported']} | Storniert: {$result['cancelled']} | Übersprungen: {$result['skipped']}");
            }
        }

        return Command::SUCCESS;
    }
}
