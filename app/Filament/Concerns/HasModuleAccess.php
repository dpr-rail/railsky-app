<?php

namespace App\Filament\Concerns;

use App\Services\ModuleAccessService;

/**
 * Gates a Filament Resource or Page behind an installed_modules entry.
 * Define in the class using this trait:
 *   protected static ?string $requiredModule = 'infrastructure_module';
 *   protected static ?string $requiredFeature = 'inf_train_control'; // optional
 *
 * Replaces the multi-tenant HasSubscriptionAccess trait — same static
 * property interface, but checked against ModuleAccessService instead of
 * a paid subscription.
 */
trait HasModuleAccess
{
    public static function canAccess(): bool
    {
        if (! static::hasRequiredModuleAccess()) {
            return false;
        }

        return parent::canAccess();
    }

    public static function shouldRegisterNavigation(): bool
    {
        if (! static::hasRequiredModuleAccess()) {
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

        return parent::shouldRegisterNavigation();
    }

    protected static function hasRequiredModuleAccess(): bool
    {
        $module = static::$requiredModule ?? null;
        $feature = static::$requiredFeature ?? null;

        if ($module === null && $feature === null) {
            return true;
        }

        return app(ModuleAccessService::class)->canAccess($module, $feature);
    }
}
