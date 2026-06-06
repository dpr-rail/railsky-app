<?php

namespace App\Console\Commands;

use App\Models\SubscriptionItem;
use App\Notifications\SubscriptionExpiryNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class NotifyExpiringSubscriptions extends Command
{
    protected $signature = 'subscriptions:notify-expiring {--days=30 : Days before expiry to notify}';

    protected $description = 'Notify tenant admins about subscriptions expiring soon';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $this->info("Checking for subscriptions expiring in the next {$days} days...");

        $expiringSubscriptions = SubscriptionItem::where('status', SubscriptionItem::STATUS_ACTIVE)
            ->whereBetween('subscription_end', [now(), now()->addDays($days)])
            ->with('tenant')
            ->get();

        if ($expiringSubscriptions->isEmpty()) {
            $this->info('No expiring subscriptions found.');

            return 0;
        }

        $this->info("Found {$expiringSubscriptions->count()} expiring subscription(s).");

        foreach ($expiringSubscriptions as $subscription) {
            $tenant = $subscription->tenant;

            if (! $tenant) {
                continue;
            }

            try {
                $daysUntil = (int) now()->diffInDays($subscription->subscription_end);

                $admins = $tenant->getAdminsOrFallback();

                foreach ($admins as $admin) {
                    $admin->notify(new SubscriptionExpiryNotification($subscription, $daysUntil));
                }

                Log::info('Subscription expiry notification sent', [
                    'tenant_id' => $tenant->id,
                    'tenant_name' => $tenant->name,
                    'subscription_item_id' => $subscription->id,
                    'item_code' => $subscription->item_code,
                    'expiry_date' => $subscription->subscription_end->toDateString(),
                    'days_until' => $daysUntil,
                    'admins_notified' => $admins->count(),
                ]);

                $this->line("  Notified {$admins->count()} admin(s) for {$tenant->name} ({$subscription->item_name}, {$daysUntil} days)");

            } catch (\Exception $e) {
                Log::error('Failed to send subscription expiry notification', [
                    'tenant_id' => $tenant->id ?? null,
                    'subscription_item_id' => $subscription->id,
                    'error' => $e->getMessage(),
                ]);

                $this->error("  Failed to notify tenant {$tenant->name}: {$e->getMessage()}");
            }
        }

        $this->info('Subscription expiry notifications completed.');

        return 0;
    }
}
