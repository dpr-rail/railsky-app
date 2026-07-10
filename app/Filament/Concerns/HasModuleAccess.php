<?php

namespace App\Filament\Concerns;

use App\Services\ModuleAccessService;
use Illuminate\Database\Eloquent\Model;

/**
 * Gates a Filament Resource or Page behind an installed_modules entry.
 * Define in the class using this trait:
 *   protected static ?string $requiredModule = 'infrastructure_module';
 *   protected static ?string $requiredFeature = 'inf_train_control'; // optional
 *
 * Replaces the multi-tenant HasSubscriptionAccess trait — same static
 * property interface, but checked against ModuleAccessService instead of
 * a paid subscription.
 *
 * Also enforces coarse-grained CRUD permissions (view/create/update/delete)
 * per module/feature via Spatie roles: a Resource gated by
 * $requiredFeature/$requiredModule requires the matching
 * "{action}_{code}" permission (see RolesAndPermissionsSeeder::MODULE_CODES).
 * Resources with no module/feature requirement are unaffected — CRUD is
 * open to any panel user, same as before this trait existed.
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

    public static function canViewAny(): bool
    {
        return static::hasRequiredModuleAccess() && static::hasModulePermission('view');
    }

    public static function canCreate(): bool
    {
        return static::hasRequiredModuleAccess() && static::hasModulePermission('create');
    }

    public static function canEdit(Model $record): bool
    {
        return static::hasRequiredModuleAccess() && static::hasModulePermission('update');
    }

    public static function canDelete(Model $record): bool
    {
        return static::hasRequiredModuleAccess() && static::hasModulePermission('delete');
    }

    public static function canView(Model $record): bool
    {
        return static::hasRequiredModuleAccess() && static::hasModulePermission('view');
    }

    protected static function hasModulePermission(string $action): bool
    {
        $code = static::$requiredFeature ?? static::$requiredModule ?? null;

        if ($code === null) {
            return true;
        }

        $user = auth()->user();

        return $user !== null && $user->can("{$action}_{$code}");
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
