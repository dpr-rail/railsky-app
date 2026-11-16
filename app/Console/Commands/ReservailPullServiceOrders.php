<?php

namespace App\Console\Commands;

use App\Models\Settings;
use App\Services\ReservailSyncService;
use Illuminate\Console\Command;

class ReservailPullServiceOrders extends Command
{
    protected $signature = 'reservail:pull-service-orders
                            {--since=  : Only orders changed since this datetime. Default: last pull}
                            {--fresh   : Pull all open orders without a time filter}';

    protected $description = 'Pulls new/changed service orders from Reservail (alternative to webhooks)';

    public function handle(ReservailSyncService $service): int
    {
        $settings = Settings::current();
        $since = $this->option('fresh') ? null : ($this->option('since') ?? ($settings->reservail_settings['last_service_pull_at'] ?? null));

        $result = $service->pullServiceOrdersForTenant($settings, $since);

        if ($result['error']) {
            $this->error("Error: {$result['error']}");
        } else {
            $this->line("New: {$result['imported']} | Updated: {$result['updated']} | Cancelled: {$result['cancelled']} | Skipped: {$result['skipped']}");
        }

        return Command::SUCCESS;
    }
}
