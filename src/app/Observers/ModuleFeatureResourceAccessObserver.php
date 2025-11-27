<?php

namespace App\Observers;

use App\Models\ModuleFeatureResourceAccess;
use App\Models\SubscriptionItem;
use App\Services\SubscriptionAccessService;
use Illuminate\Support\Facades\Cache;

class ModuleFeatureResourceAccessObserver
{
    /**
     * Handle the ModuleFeatureResourceAccess "created" event.
     */
    public function created(ModuleFeatureResourceAccess $moduleFeatureResourceAccess): void
    {
        $this->clearRelevantCaches($moduleFeatureResourceAccess);
    }

    /**
     * Handle the ModuleFeatureResourceAccess "updated" event.
     */
    public function updated(ModuleFeatureResourceAccess $moduleFeatureResourceAccess): void
    {
        $this->clearRelevantCaches($moduleFeatureResourceAccess);
    }

    /**
     * Handle the ModuleFeatureResourceAccess "deleted" event.
     */
    public function deleted(ModuleFeatureResourceAccess $moduleFeatureResourceAccess): void
    {
        $this->clearRelevantCaches($moduleFeatureResourceAccess);
    }

    /**
     * Handle the ModuleFeatureResourceAccess "restored" event.
     */
    public function restored(ModuleFeatureResourceAccess $moduleFeatureResourceAccess): void
    {
        $this->clearRelevantCaches($moduleFeatureResourceAccess);
    }

    /**
     * Handle the ModuleFeatureResourceAccess "force deleted" event.
     */
    public function forceDeleted(ModuleFeatureResourceAccess $moduleFeatureResourceAccess): void
    {
        $this->clearRelevantCaches($moduleFeatureResourceAccess);
    }

    /**
     * Clear caches for all tenants that have the affected module/feature
     */
    protected function clearRelevantCaches(ModuleFeatureResourceAccess $access): void
    {
        $itemCode = $access->billable_item_code;
        $resourceId = $access->resource_permission_id;

        // Get the resource class
        $resourcePermission = $access->resourcePermission;
        if (! $resourcePermission) {
            return;
        }

        $resourceClass = $resourcePermission->resource_class;

        // Find all tenants that have this module/feature subscribed
        $tenants = SubscriptionItem::where('item_code', $itemCode)
            ->where('status', SubscriptionItem::STATUS_ACTIVE)
            ->where('subscription_end', '>', now())
            ->with('tenant')
            ->get()
            ->pluck('tenant')
            ->unique('id');

        $subscriptionService = app(SubscriptionAccessService::class);

        foreach ($tenants as $tenant) {
            if (! $tenant) {
                continue;
            }

            // Clear specific resource access cache
            Cache::forget("tenant_{$tenant->id}_resource_access_{$resourceClass}");

            // Clear accessible resources cache
            Cache::forget("tenant_{$tenant->id}_accessible_resources");

            // Also clear full tenant cache
            $subscriptionService->clearTenantCache($tenant);
        }
    }
}
