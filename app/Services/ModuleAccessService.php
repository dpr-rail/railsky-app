<?php

namespace App\Services;

use App\Models\InstalledModule;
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
        return Cache::remember(
            'installed_modules_enabled_codes',
            self::CACHE_TTL,
            fn () => InstalledModule::query()->modules()->enabled()->pluck('code')->all()
        );
    }

    public function getEnabledFeatureCodes(): array
    {
        return Cache::remember(
            'installed_features_enabled_codes',
            self::CACHE_TTL,
            fn () => InstalledModule::query()->features()->enabled()->pluck('code')->all()
        );
    }

    public function clearCache(): void
    {
        foreach (InstalledModule::query()->pluck('item_type', 'code') as $code => $type) {
            Cache::forget($type === InstalledModule::TYPE_MODULE ? "installed_module_{$code}" : "installed_feature_{$code}");
        }
        Cache::forget('installed_modules_enabled_codes');
        Cache::forget('installed_features_enabled_codes');
    }
}
