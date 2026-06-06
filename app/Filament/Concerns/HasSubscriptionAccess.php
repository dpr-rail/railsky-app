<?php

namespace App\Filament\Concerns;

use App\Services\SubscriptionAccessService;
use Illuminate\Support\Facades\Auth;

trait HasSubscriptionAccess
{
    /**
     * LEGACY: Define these properties in your resource (optional, for backwards compatibility):
     * protected static ?string $requiredModule = null;
     * protected static ?string $requiredFeature = null;
     *
     * NEW: Access is now controlled via the dynamic Permission Matrix in Super-Admin Panel
     *
     * Module context: set to 'personnel' or 'infrastructure' to only show this
     * resource/page when the user has switched to that module context.
     * Null (or not defined) means always show (regardless of module context).
     * Define in each resource/page: protected static ?string $navigationModule = 'personnel';
     */

    /**
     * Check if the current tenant can access this resource
     */
    public static function canAccess(array $parameters = []): bool
    {
        // SuperAdmin panel bypasses all checks
        if (request()->is('super-admin/*')) {
            return parent::canAccess($parameters);
        }

        // Check if user is authenticated
        if (! Auth::check()) {
            return false;
        }

        $tenant = current_tenant();

        // If no tenant, deny access
        if (! $tenant) {
            return false;
        }

        // Use dynamic permission matrix check
        $subscriptionService = app(SubscriptionAccessService::class);
        $resourceClass = static::class;

        $hasSubscriptionAccess = $subscriptionService->canAccessResourceByClass($tenant, $resourceClass);

        // If subscription access is denied, return false immediately
        if (! $hasSubscriptionAccess) {
            return false;
        }

        // For system resources, skip parent::canAccess() policy checks
        // and return true if subscription access is granted
        $resourcePermission = \App\Models\ResourcePermission::where('resource_class', $resourceClass)->first();
        if ($resourcePermission && $resourcePermission->is_system_resource) {
            return true;
        }

        // For non-system resources, also check parent access (Policies, etc.)
        return parent::canAccess($parameters);
    }

    /**
     * Determine if the resource should be registered in navigation
     */
    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        // SuperAdmin panel bypasses all checks
        if (request()->is('super-admin/*')) {
            return parent::shouldRegisterNavigation();
        }

        // Check if user is authenticated
        if (! Auth::check()) {
            return false;
        }

        // Filter by module context (personnel vs. infrastructure sidebar).
        // $navigationModule is defined per-class (not in this trait to avoid redeclaration conflicts).
        if (property_exists(static::class, 'navigationModule')) {
            $module = static::$navigationModule ?? null;
            if ($module !== null) {
                try {
                    if (current_module_context() !== $module) {
                        return false;
                    }
                } catch (\Throwable) {
                    // Fall through — show item if context check fails
                }
            }
        }

        $tenant = current_tenant();

        // If no tenant, don't show in navigation
        if (! $tenant) {
            return false;
        }

        // Use dynamic permission matrix check
        $subscriptionService = app(SubscriptionAccessService::class);
        $resourceClass = static::class;

        $hasSubscriptionAccess = $subscriptionService->canAccessResourceByClass($tenant, $resourceClass);

        // If subscription access is denied, return false immediately
        if (! $hasSubscriptionAccess) {
            return false;
        }

        // For system resources, skip parent::shouldRegisterNavigation() policy checks
        // and return true if subscription access is granted
        $resourcePermission = \App\Models\ResourcePermission::where('resource_class', $resourceClass)->first();
        if ($resourcePermission && $resourcePermission->is_system_resource) {
            return true;
        }

        // For non-system resources, also check parent navigation registration (Policies, etc.)
        return parent::shouldRegisterNavigation();
    }

    /**
     * LEGACY: Get the required module code (kept for backwards compatibility)
     */
    public static function getRequiredModule(): ?string
    {
        return static::$requiredModule ?? null;
    }

    /**
     * LEGACY: Get the required feature code (kept for backwards compatibility)
     */
    public static function getRequiredFeature(): ?string
    {
        return static::$requiredFeature ?? null;
    }
}
