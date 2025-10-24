<?php

namespace App\Filament\Concerns;

use Illuminate\Support\Facades\Auth;
use App\Services\SubscriptionAccessService;

trait HasSubscriptionAccess
{
    /**
     * LEGACY: Define these properties in your resource (optional, for backwards compatibility):
     * protected static ?string $requiredModule = null;
     * protected static ?string $requiredFeature = null;
     *
     * NEW: Access is now controlled via the dynamic Permission Matrix in Super-Admin Panel
     */

    /**
     * Check if the current tenant can access this resource
     */
    public static function canAccess(): bool
    {
        // Check parent access first
        if (!parent::canAccess()) {
            return false;
        }

        // SuperAdmin panel bypasses subscription checks
        if (request()->is('super-admin/*')) {
            return true;
        }

        // Check if user is authenticated
        if (!Auth::check()) {
            return false;
        }

        $tenant = Auth::user()->tenant;

        // If no tenant, deny access
        if (!$tenant) {
            return false;
        }

        // Use dynamic permission matrix check
        $subscriptionService = app(SubscriptionAccessService::class);
        $resourceClass = static::class;

        return $subscriptionService->canAccessResourceByClass($tenant, $resourceClass);
    }

    /**
     * Determine if the resource should be registered in navigation
     */
    public static function shouldRegisterNavigation(): bool
    {
        // Check parent registration first
        if (!parent::shouldRegisterNavigation()) {
            return false;
        }

        // SuperAdmin panel bypasses subscription checks
        if (request()->is('super-admin/*')) {
            return true;
        }

        // Check if user is authenticated
        if (!Auth::check()) {
            return false;
        }

        $tenant = Auth::user()->tenant;

        // If no tenant, don't show in navigation
        if (!$tenant) {
            return false;
        }

        // Use dynamic permission matrix check
        $subscriptionService = app(SubscriptionAccessService::class);
        $resourceClass = static::class;

        return $subscriptionService->canAccessResourceByClass($tenant, $resourceClass);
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
