<?php

namespace App\Console\Commands;

use App\Models\PriceChange;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use App\Notifications\UpcomingPriceChangeNotification;

class NotifyUpcomingPriceChanges extends Command
{
    protected $signature = 'prices:notify-upcoming {--days=30 : Number of days before effective date to notify}';

    protected $description = 'Notify tenants about upcoming price changes';

    public function handle()
    {
        $days = (int) $this->option('days');
        $this->info("Checking for price changes effective in the next {$days} days...");

        $upcomingDate = now()->addDays($days);

        // Find scheduled price changes within the notification window
        $priceChanges = PriceChange::where('status', PriceChange::STATUS_SCHEDULED)
            ->whereBetween('effective_date', [now(), $upcomingDate])
            ->with('billableItem')
            ->get();

        if ($priceChanges->isEmpty()) {
            $this->info('No upcoming price changes to notify about.');
            return 0;
        }

        $this->info("Found {$priceChanges->count()} upcoming price change(s).");

        // Group price changes by billable item for better notifications
        $changesByItem = $priceChanges->groupBy('billable_item_code');

        foreach ($changesByItem as $itemCode => $changes) {
            $nextChange = $changes->sortBy('effective_date')->first();

            if (!$nextChange) {
                continue;
            }

            $daysUntil = now()->diffInDays($nextChange->effective_date);

            // Get all tenants subscribed to this item
            $affectedTenants = Tenant::whereHas('subscriptionItems', function ($query) use ($itemCode) {
                $query->where('item_code', $itemCode)
                      ->where('status', 'active');
            })->get();

            if ($affectedTenants->isEmpty()) {
                $this->line("  ℹ No active tenants for {$nextChange->billableItem->name}");
                continue;
            }

            $this->line("  📧 Notifying {$affectedTenants->count()} tenant(s) about price change for {$nextChange->billableItem->name}");

            foreach ($affectedTenants as $tenant) {
                try {
                    // Get all tenant admins
                    $admins = $tenant->users()->whereHas('roles', function ($query) {
                        $query->where('name', 'LIKE', '%admin%');
                    })->get();

                    if ($admins->isEmpty()) {
                        // Fall back to all users if no admins found
                        $admins = $tenant->users;
                    }

                    foreach ($admins as $admin) {
                        $admin->notify(new UpcomingPriceChangeNotification(
                            $nextChange,
                            $daysUntil
                        ));
                    }

                    Log::info("Price change notification sent", [
                        'tenant_id' => $tenant->id,
                        'tenant_name' => $tenant->name,
                        'price_change_id' => $nextChange->id,
                        'item_code' => $itemCode,
                        'effective_date' => $nextChange->effective_date->toDateString(),
                        'days_until' => $daysUntil,
                        'admins_notified' => $admins->count(),
                    ]);

                    $this->line("    ✓ Notified {$admins->count()} admin(s) for {$tenant->name}");

                } catch (\Exception $e) {
                    Log::error("Failed to send price change notification", [
                        'tenant_id' => $tenant->id,
                        'price_change_id' => $nextChange->id,
                        'error' => $e->getMessage(),
                    ]);

                    $this->error("    ✗ Failed to notify {$tenant->name}: {$e->getMessage()}");
                }
            }
        }

        $this->info('Price change notifications completed!');
        return 0;
    }
}
