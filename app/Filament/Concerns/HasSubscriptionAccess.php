<?php

namespace App\Filament\Concerns;

use Illuminate\Support\Facades\Auth;

trait HasSubscriptionAccess
{
    /**
     * Define these properties in your resource:
     * protected static ?string $requiredModule = null;
     * protected static ?string $requiredFeature = null;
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

        // Check module access
        $requiredModule = static::getRequiredModule();
        if ($requiredModule && !$tenant->hasModule($requiredModule)) {
            return false;
        }

        // Check feature access
        $requiredFeature = static::getRequiredFeature();
        if ($requiredFeature && !$tenant->hasFeature($requiredFeature)) {
            return false;
        }

        return true;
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

        // Check module access
        $requiredModule = static::getRequiredModule();
        if ($requiredModule && !$tenant->hasModule($requiredModule)) {
            return false;
        }

        // Check feature access
        $requiredFeature = static::getRequiredFeature();
        if ($requiredFeature && !$tenant->hasFeature($requiredFeature)) {
            return false;
        }

        return true;
    }

    /**
     * Get the required module code
     */
    public static function getRequiredModule(): ?string
    {
        return static::$requiredModule ?? null;
    }

    /**
     * Get the required feature code
     */
    public static function getRequiredFeature(): ?string
    {
        return static::$requiredFeature ?? null;
    }
}
