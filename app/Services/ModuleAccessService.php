<?php

namespace App\Services;

use App\Models\InstalledModule;
use App\Support\Restrictions;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cache;

/**
 * Cached on/off checks against the installed_modules registry.
 * Replaces the multi-tenant SubscriptionAccessService — there is no
 * trial/expiry/grace-period logic anymore, just a boolean per code.
 */
class ModuleAccessService
{
    protected const CACHE_TTL = 300;

    public function isModuleEnabled(string $moduleCode): bool
    {
        if (Restrictions::hides($moduleCode)) {
            return false;
        }

        return Cache::remember(
            "installed_module_{$moduleCode}",
            self::CACHE_TTL,
            fn () => InstalledModule::query()
                ->where('code', $moduleCode)
                ->where('is_enabled', true)
                ->exists()
        );
    }

    public function isFeatureEnabled(string $featureCode): bool
    {
        if (Restrictions::hides($featureCode)) {
            return false;
        }

        return Cache::remember(
            "installed_feature_{$featureCode}",
            self::CACHE_TTL,
            fn () => InstalledModule::query()
                ->where('code', $featureCode)
                ->where('is_enabled', true)
                ->exists()
        );
    }

    /**
     * Check both a module and a feature requirement at once. Either may be null
     * to skip that half of the check (mirrors HasModuleAccess's $requiredModule/$requiredFeature).
     */
    public function canAccess(?string $requiredModule, ?string $requiredFeature): bool
    {
        if ($requiredModule !== null && ! $this->isModuleEnabled($requiredModule)) {
            return false;
        }

        if ($requiredFeature !== null && ! $this->isFeatureEnabled($requiredFeature)) {
            return false;
        }

        return true;
    }

    public function getEnabledModuleCodes(): array
    {
        $codes = Cache::remember(
            'installed_modules_enabled_codes',
            self::CACHE_TTL,
            fn () => InstalledModule::query()->modules()->enabled()->pluck('code')->all()
        );

        return array_values(array_filter($codes, fn (string $code) => ! Restrictions::hides($code)));
    }

    public function getEnabledFeatureCodes(): array
    {
        $codes = Cache::remember(
            'installed_features_enabled_codes',
            self::CACHE_TTL,
            fn () => InstalledModule::query()->features()->enabled()->pluck('code')->all()
        );

        return array_values(array_filter($codes, fn (string $code) => ! Restrictions::hides($code)));
    }

    public function clearCache(): void
    {
        foreach (InstalledModule::query()->pluck('item_type', 'code') as $code => $type) {
            Cache::forget($type === InstalledModule::TYPE_MODULE ? "installed_module_{$code}" : "installed_feature_{$code}");
        }
        Cache::forget('installed_modules_enabled_codes');
        Cache::forget('installed_features_enabled_codes');
    }

    /**
     * Whether the current user can actually view at least one Resource/Page
     * gated by $requiredModule (e.g. 'personal_management') — unlike
     * isModuleEnabled(), this is user-permission-aware, not just the
     * tenant-wide module toggle. Used to decide whether the topbar's
     * personnel/infrastructure switcher has anything to switch to for this
     * specific user (e.g. an impersonated account with no permissions in
     * one of the two module families shouldn't see that switcher option).
     * Deliberately calls Resource/Page canViewAny() (module toggle +
     * permission, no navigation-context filtering) rather than
     * shouldRegisterNavigation(), since the latter would report false for
     * the module family the user isn't currently viewing.
     */
    public function userCanAccessResourceGroup(string $requiredModule): bool
    {
        $panel = Filament::getPanel('admin');

        foreach ([...$panel->getResources(), ...$panel->getPages()] as $class) {
            if (! method_exists($class, 'getRequiredModule') || ! method_exists($class, 'canViewAny')) {
                continue;
            }

            if ($class::getRequiredModule() !== $requiredModule) {
                continue;
            }

            if ($class::canViewAny()) {
                return true;
            }
        }

        return false;
    }
}
