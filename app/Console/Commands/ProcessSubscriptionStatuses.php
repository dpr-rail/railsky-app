<?php

namespace App\Console\Commands;

use App\Models\SubscriptionItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessSubscriptionStatuses extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscriptions:process-statuses';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process subscription statuses: move expired to read-only, deactivate after grace period';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Processing subscription statuses...');

        // 1. Move active subscriptions that have expired to cancelled/expired status
        $expiredActive = SubscriptionItem::where('status', SubscriptionItem::STATUS_ACTIVE)
            ->where('subscription_end', '<', now())
            ->get();

        foreach ($expiredActive as $subscription) {
            if ($subscription->cancellation_requested_at) {
                $subscription->status = SubscriptionItem::STATUS_CANCELLED;
            } else {
                $subscription->status = SubscriptionItem::STATUS_EXPIRED;
            }
            $subscription->save();

            Log::info("Subscription {$subscription->id} ({$subscription->item_name}) moved to {$subscription->status} status");
            $this->line("  → Subscription {$subscription->id} moved to {$subscription->status}");
        }

        $this->info("Processed {$expiredActive->count()} expired active subscriptions");

        // 2. Move expired/cancelled subscriptions to read-only (if they're still in expired/cancelled status)
        $needsReadOnly = SubscriptionItem::whereIn('status', [
                SubscriptionItem::STATUS_EXPIRED,
                SubscriptionItem::STATUS_CANCELLED
            ])
            ->where('subscription_end', '<', now())
            ->get();

        foreach ($needsReadOnly as $subscription) {
            $subscription->moveToReadOnly();

            Log::info("Subscription {$subscription->id} ({$subscription->item_name}) moved to read-only status");
            $this->line("  → Subscription {$subscription->id} moved to read-only");
        }

        $this->info("Processed {$needsReadOnly->count()} subscriptions to read-only");

        // 3. Deactivate subscriptions after 30-day read-only period
        $needsDeactivation = SubscriptionItem::where('status', SubscriptionItem::STATUS_READ_ONLY)
            ->whereRaw('subscription_end < ?', [now()->subDays(30)])
            ->get();

        foreach ($needsDeactivation as $subscription) {
            $subscription->deactivate();

            Log::info("Subscription {$subscription->id} ({$subscription->item_name}) deactivated after grace period");
            $this->line("  → Subscription {$subscription->id} deactivated");
        }

        $this->info("Processed {$needsDeactivation->count()} subscriptions to deactivated");

        // 4. Permanently delete subscriptions that have been deactivated for more than 90 days
        $needsDeletion = SubscriptionItem::where('status', SubscriptionItem::STATUS_DEACTIVATED)
            ->whereRaw('subscription_end < ?', [now()->subDays(120)]) // 30 days read-only + 90 days deactivated
            ->get();

        foreach ($needsDeletion as $subscription) {
            Log::info("Subscription {$subscription->id} ({$subscription->item_name}) marked for permanent deletion after 120 days");
            $this->line("  → Subscription {$subscription->id} eligible for deletion (120+ days old)");
            // Note: We're not actually deleting here, just logging. Super-admin can decide to delete manually.
        }

        if ($needsDeletion->count() > 0) {
            $this->warn("Found {$needsDeletion->count()} subscriptions eligible for deletion (120+ days old)");
        }

        $this->info('Subscription status processing completed!');
        return 0;
    }
}
