<?php

namespace App\Services;

use App\Models\BillableItem;
use App\Models\SubscriptionItem;
use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;

class SubscriptionAccessService
{
    /**
     * Check if tenant has access to a specific module
     */
    public function hasModule(Tenant $tenant, string $moduleCode): bool
    {
        return Cache::remember(
            "tenant_{$tenant->id}_module_{$moduleCode}",
            now()->addMinutes(5),
            function () use ($tenant, $moduleCode) {
                return SubscriptionItem::where('tenant_id', $tenant->id)
                    ->where('item_code', $moduleCode)
                    ->where('item_type', BillableItem::TYPE_MODULE)
                    ->where('status', SubscriptionItem::STATUS_ACTIVE)
                    ->where('subscription_end', '>', now())
                    ->exists();
            }
        );
    }

    /**
     * Check if tenant has access to a specific feature
     */
    public function hasFeature(Tenant $tenant, string $featureCode): bool
    {
        return Cache::remember(
            "tenant_{$tenant->id}_feature_{$featureCode}",
            now()->addMinutes(5),
            function () use ($tenant, $featureCode) {
                // Check if feature is subscribed
                $hasFeature = SubscriptionItem::where('tenant_id', $tenant->id)
                    ->where('item_code', $featureCode)
                    ->where('item_type', BillableItem::TYPE_FEATURE)
                    ->where('status', SubscriptionItem::STATUS_ACTIVE)
                    ->where('subscription_end', '>', now())
                    ->exists();

                if (! $hasFeature) {
                    return false;
                }

                // Check if required module is also active
                $feature = BillableItem::where('code', $featureCode)->first();
                if ($feature && $feature->requires_module) {
                    return $this->hasModule($tenant, $feature->requires_module);
                }

                return true;
            }
        );
    }

    /**
     * Check if tenant has a specific operating unit quantity
     */
    public function hasOperatingUnit(Tenant $tenant, string $unitCode): bool
    {
        return Cache::remember(
            "tenant_{$tenant->id}_unit_{$unitCode}",
            now()->addMinutes(5),
            function () use ($tenant, $unitCode) {
                return SubscriptionItem::where('tenant_id', $tenant->id)
                    ->where('item_code', $unitCode)
                    ->where('item_type', BillableItem::TYPE_OPERATING_UNIT)
                    ->where('status', SubscriptionItem::STATUS_ACTIVE)
                    ->where('subscription_end', '>', now())
                    ->where('quantity', '>', 0)
                    ->exists();
            }
        );
    }

    /**
     * Get available quantity for an operating unit
     */
    public function getOperatingUnitQuantity(Tenant $tenant, string $unitCode): int
    {
        return Cache::remember(
            "tenant_{$tenant->id}_unit_qty_{$unitCode}",
            now()->addMinutes(5),
            function () use ($tenant, $unitCode) {
                $subscription = SubscriptionItem::where('tenant_id', $tenant->id)
                    ->where('item_code', $unitCode)
                    ->where('item_type', BillableItem::TYPE_OPERATING_UNIT)
                    ->where('status', SubscriptionItem::STATUS_ACTIVE)
                    ->where('subscription_end', '>', now())
                    ->first();

                return $subscription ? $subscription->quantity : 0;
            }
        );
    }

    /**
     * Check if tenant has ANY active subscription
     */
    public function hasActiveSubscription(Tenant $tenant): bool
    {
        return Cache::remember(
            "tenant_{$tenant->id}_has_active",
            now()->addMinutes(5),
            function () use ($tenant) {
                return SubscriptionItem::where('tenant_id', $tenant->id)
                    ->where('status', SubscriptionItem::STATUS_ACTIVE)
                    ->where('subscription_end', '>', now())
                    ->exists();
            }
        );
    }

    /**
     * Get all active modules for tenant
     */
    public function getActiveModules(Tenant $tenant): array
    {
        return Cache::remember(
            "tenant_{$tenant->id}_active_modules",
            now()->addMinutes(5),
            function () use ($tenant) {
                return SubscriptionItem::where('tenant_id', $tenant->id)
                    ->where('item_type', BillableItem::TYPE_MODULE)
                    ->where('status', SubscriptionItem::STATUS_ACTIVE)
                    ->where('subscription_end', '>', now())
                    ->pluck('item_code')
                    ->toArray();
            }
        );
    }

    /**
     * Get all active features for tenant
     */
    public function getActiveFeatures(Tenant $tenant): array
    {
        return Cache::remember(
            "tenant_{$tenant->id}_active_features",
            now()->addMinutes(5),
            function () use ($tenant) {
                return SubscriptionItem::where('tenant_id', $tenant->id)
                    ->where('item_type', BillableItem::TYPE_FEATURE)
                    ->where('status', SubscriptionItem::STATUS_ACTIVE)
                    ->where('subscription_end', '>', now())
                    ->pluck('item_code')
                    ->toArray();
            }
        );
    }

    /**
     * Check if tenant is in trial period
     */
    public function isInTrial(Tenant $tenant): bool
    {
        return SubscriptionItem::where('tenant_id', $tenant->id)
            ->where('is_trial', true)
            ->where('status', SubscriptionItem::STATUS_ACTIVE)
            ->where('subscription_end', '>', now())
            ->exists();
    }

    /**
     * Get expiring subscriptions within days
     */
    public function getExpiringSubscriptions(Tenant $tenant, int $days = 30): array
    {
        return SubscriptionItem::where('tenant_id', $tenant->id)
            ->where('status', SubscriptionItem::STATUS_ACTIVE)
            ->whereBetween('subscription_end', [now(), now()->addDays($days)])
            ->get()
            ->map(function ($item) {
                return [
                    'item_name' => $item->item_name,
                    'item_code' => $item->item_code,
                    'expires_at' => $item->subscription_end,
                    'days_remaining' => now()->diffInDays($item->subscription_end),
                    'is_trial' => $item->is_trial,
                ];
            })
            ->toArray();
    }

    /**
     * Clear cache for tenant subscriptions
     */
    public function clearTenantCache(Tenant $tenant): void
    {
        // For wildcard patterns, we need to clear all keys that match
        // Since Laravel cache doesn't support wildcard forget, we'll use tags or clear specific keys

        // Clear specific cache keys
        Cache::forget("tenant_{$tenant->id}_has_active");
        Cache::forget("tenant_{$tenant->id}_active_modules");
        Cache::forget("tenant_{$tenant->id}_active_features");
        Cache::forget("tenant_{$tenant->id}_accessible_resources");

        // Clear module/feature/unit caches for all known items
        $allItems = \App\Models\BillableItem::pluck('code');
        foreach ($allItems as $code) {
            Cache::forget("tenant_{$tenant->id}_module_{$code}");
            Cache::forget("tenant_{$tenant->id}_feature_{$code}");
            Cache::forget("tenant_{$tenant->id}_unit_{$code}");
            Cache::forget("tenant_{$tenant->id}_unit_qty_{$code}");
        }

        // Clear resource access caches for all known resources
        $allResources = \App\Models\ResourcePermission::pluck('resource_class');
        foreach ($allResources as $resourceClass) {
            Cache::forget("tenant_{$tenant->id}_resource_access_{$resourceClass}");
        }
    }

    /**
     * Check if tenant can access a resource based on required module/feature
     * LEGACY METHOD - kept for backwards compatibility
     */
    public function canAccessResource(Tenant $tenant, ?string $requiredModule = null, ?string $requiredFeature = null): bool
    {
        if ($requiredModule && ! $this->hasModule($tenant, $requiredModule)) {
            return false;
        }

        if ($requiredFeature && ! $this->hasFeature($tenant, $requiredFeature)) {
            return false;
        }

        return true;
    }

    /**
     * Check if tenant can access a specific resource by its class name
     * This uses the dynamic permission matrix configured by Super-Admin
     */
    public function canAccessResourceByClass(Tenant $tenant, string $resourceClass): bool
    {
        return Cache::remember(
            "tenant_{$tenant->id}_resource_access_{$resourceClass}",
            now()->addMinutes(5),
            function () use ($tenant, $resourceClass) {
                // Get the resource permission record
                $resourcePermission = \App\Models\ResourcePermission::where('resource_class', $resourceClass)->first();

                if (! $resourcePermission) {
                    // Resource not registered - deny access by default
                    return false;
                }

                // System resources are always accessible
                if ($resourcePermission->is_system_resource) {
                    return true;
                }

                // Get tenant's active subscriptions (modules + features)
                $activeItems = \App\Models\SubscriptionItem::where('tenant_id', $tenant->id)
                    ->whereIn('item_type', [
                        \App\Models\BillableItem::TYPE_MODULE,
                        \App\Models\BillableItem::TYPE_FEATURE,
                    ])
                    ->where('status', \App\Models\SubscriptionItem::STATUS_ACTIVE)
                    ->where('subscription_end', '>', now())
                    ->pluck('item_code')
                    ->toArray();

                if (empty($activeItems)) {
                    return false;
                }

                // Check if any of tenant's active items has access to this resource
                $hasAccess = \App\Models\ModuleFeatureResourceAccess::where('resource_permission_id', $resourcePermission->id)
                    ->whereIn('billable_item_code', $activeItems)
                    ->where('can_access', true)
                    ->exists();

                return $hasAccess;
            }
        );
    }

    /**
     * Get all resources a tenant can access based on their subscriptions
     */
    public function getAccessibleResources(Tenant $tenant): array
    {
        return Cache::remember(
            "tenant_{$tenant->id}_accessible_resources",
            now()->addMinutes(5),
            function () use ($tenant) {
                // Get tenant's active subscriptions
                $activeItems = \App\Models\SubscriptionItem::where('tenant_id', $tenant->id)
                    ->whereIn('item_type', [
                        \App\Models\BillableItem::TYPE_MODULE,
                        \App\Models\BillableItem::TYPE_FEATURE,
                    ])
                    ->where('status', \App\Models\SubscriptionItem::STATUS_ACTIVE)
                    ->where('subscription_end', '>', now())
                    ->pluck('item_code')
                    ->toArray();

                if (empty($activeItems)) {
                    // Only system resources
                    return \App\Models\ResourcePermission::systemResources()
                        ->pluck('resource_class')
                        ->toArray();
                }

                // Get all resources the tenant can access
                $resourceIds = \App\Models\ModuleFeatureResourceAccess::whereIn('billable_item_code', $activeItems)
                    ->where('can_access', true)
                    ->pluck('resource_permission_id')
                    ->unique()
                    ->toArray();

                $resources = \App\Models\ResourcePermission::whereIn('id', $resourceIds)
                    ->orWhere('is_system_resource', true)
                    ->pluck('resource_class')
                    ->toArray();

                return $resources;
            }
        );
    }
}
