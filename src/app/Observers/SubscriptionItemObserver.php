<?php

namespace App\Observers;

use App\Models\SubscriptionItem;

class SubscriptionItemObserver
{
    /**
     * Handle the SubscriptionItem "created" event.
     */
    public function created(SubscriptionItem $subscriptionItem): void
    {
        $this->clearSubscriptionCache($subscriptionItem);
    }

    /**
     * Handle the SubscriptionItem "updated" event.
     */
    public function updated(SubscriptionItem $subscriptionItem): void
    {
        $this->clearSubscriptionCache($subscriptionItem);
    }

    /**
     * Handle the SubscriptionItem "deleted" event.
     */
    public function deleted(SubscriptionItem $subscriptionItem): void
    {
        $this->clearSubscriptionCache($subscriptionItem);
    }

    /**
     * Handle the SubscriptionItem "restored" event.
     */
    public function restored(SubscriptionItem $subscriptionItem): void
    {
        $this->clearSubscriptionCache($subscriptionItem);
    }

    /**
     * Handle the SubscriptionItem "force deleted" event.
     */
    public function forceDeleted(SubscriptionItem $subscriptionItem): void
    {
        $this->clearSubscriptionCache($subscriptionItem);
    }

    /**
     * Clear subscription cache for the tenant
     */
    protected function clearSubscriptionCache(SubscriptionItem $subscriptionItem): void
    {
        if ($subscriptionItem->tenant) {
            $subscriptionItem->tenant->clearSubscriptionCache();
        }
    }
}
