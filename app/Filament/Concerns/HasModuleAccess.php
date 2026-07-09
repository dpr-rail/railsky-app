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
