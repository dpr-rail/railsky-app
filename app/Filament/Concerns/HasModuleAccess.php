<?php

namespace App\Filament\Concerns;

use App\Services\ModuleAccessService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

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
 * Also enforces per-Resource/Page CRUD permissions (view/create/update/delete)
 * via Spatie roles: every class using this trait requires the matching
 * "{action}_{code}" permission, where {code} is derived from the class's own
 * name (see getPermissionCode()) — see RolesAndPermissionsSeeder, which seeds
 * these permissions for every Resource/Page registered on the panel.
 * $requiredModule/$requiredFeature separately gate on the tenant-wide
 * module/feature on-off switch (hasRequiredModuleAccess()) — both checks
 * must pass.
 */
trait HasModuleAccess
{
    public static function canAccess(): bool
    {
        if (! static::hasRequiredModuleAccess()) {
            return false;
        }

        if (! static::hasModulePermission('view')) {
            return false;
        }

        return parent::canAccess();
    }

    /**
     * Permission code for this Resource/Page, derived from its own class
     * name (e.g. EmployeeResource -> 'employee', SettingsPage -> 'settings').
     * Stable regardless of which module/feature (if any) the class is gated
     * by, and collision-checked against all registered panel Resources/Pages.
     */
    public static function getPermissionCode(): string
    {
        return Str::snake(preg_replace('/(Resource|Page)$/', '', class_basename(static::class)));
    }

    /**
     * Module/feature code this class belongs to, for grouping purposes only
     * (e.g. RoleResource's permission UI) — has no bearing on access checks.
     */
    public static function getModuleGroupKey(): ?string
    {
        return static::$requiredFeature ?? static::$requiredModule ?? null;
    }

    /**
     * The top-level module code this class belongs to (e.g.
     * 'personal_management'), regardless of any sub-feature — public
     * accessor since $requiredModule itself is protected. Used by
     * ModuleAccessService::userCanAccessResourceGroup() to determine which
     * "sidebar family" (personnel vs. infrastructure) a Resource/Page
     * belongs to.
     */
    public static function getRequiredModule(): ?string
    {
        return static::$requiredModule ?? null;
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
        $user = auth()->user();

        return $user !== null && $user->can("{$action}_".static::getPermissionCode());
    }

    public static function shouldRegisterNavigation(): bool
    {
        if (! static::hasRequiredModuleAccess()) {
            return false;
        }

        if (! static::hasModulePermission('view')) {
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
