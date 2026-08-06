<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Singleton model holding this installation's configuration.
 * Replaces the multi-tenant Tenant model — there is always exactly one row.
 */
class Settings extends Model
{
    protected $table = 'settings';

    protected $fillable = [
        'name',
        'contact_name',
        'contact_email',
        'contact_phone',
        'address',
        'postal_code',
        'city',
        'country',
        'timezone',
        'locale',
        'theme_settings',
        'logo',
        'default_nationality_code',
        'design_theme_id',
        'timetable_recipients',
        'zlb_sms_settings',
        'trassenflix_settings',
        'setup_completed',
        'imprint_text',
    ];

    protected $casts = [
        'theme_settings' => 'array',
        'timetable_recipients' => 'array',
        'zlb_sms_settings' => 'array',
        'trassenflix_settings' => 'array',
        'setup_completed' => 'boolean',
    ];

    /**
     * Get the single settings row, creating it with defaults if it doesn't exist yet.
     */
    public static function current(): self
    {
        return Cache::rememberForever('installation_settings', function () {
            // Not firstOrCreate(['id' => 1]): 'id' isn't mass-assignable (it's the
            // primary key), so a create() would silently drop it and let the DB
            // autoincrement instead - fine until a prior insert-then-rollback (e.g.
            // RefreshDatabase in tests) advances the sequence past 1, after which
            // every call here would find no id=1 row and create yet another one.
            // Grabbing whichever single row exists avoids relying on its id at all.
            return static::query()->first() ?? static::create([]);
        });
    }

    public static function clearCache(): void
    {
        Cache::forget('installation_settings');
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::clearCache());
        static::deleted(fn () => static::clearCache());
    }

    public function defaultNationality()
    {
        return $this->belongsTo(Nationality::class, 'default_nationality_code', 'code');
    }

    public function designTheme()
    {
        return $this->belongsTo(DesignTheme::class);
    }

    /**
     * This installation is always active — there is no subscription/suspension concept anymore.
     */
    public function isActive(): bool
    {
        return true;
    }

    public function hasModule(string $moduleCode): bool
    {
        return app(\App\Services\ModuleAccessService::class)->isModuleEnabled($moduleCode);
    }

    public function hasFeature(string $featureCode): bool
    {
        return app(\App\Services\ModuleAccessService::class)->isFeatureEnabled($featureCode);
    }

    /**
     * Operating units (Betriebsteile/Strecken) are unlimited — no quota system anymore.
     */
    public function hasOperatingUnit(string $unitCode): bool
    {
        return true;
    }

    /**
     * Operating units (Betriebsteile/Strecken) are unlimited — no quota system anymore.
     */
    public function getOperatingUnitQuantity(string $unitCode): int
    {
        return PHP_INT_MAX;
    }

    public function hasActiveSubscription(): bool
    {
        return true;
    }

    public function getActiveModules(): array
    {
        return app(\App\Services\ModuleAccessService::class)->getEnabledModuleCodes();
    }

    public function getActiveFeatures(): array
    {
        return app(\App\Services\ModuleAccessService::class)->getEnabledFeatureCodes();
    }

    public function isInTrial(): bool
    {
        return false;
    }

    public function getExpiringSubscriptions(int $days = 30): array
    {
        return [];
    }

    public function clearSubscriptionCache(): void
    {
        // No-op — no subscription cache anymore.
    }

    public function canAccessResource(?string $requiredModule = null, ?string $requiredFeature = null): bool
    {
        return app(\App\Services\ModuleAccessService::class)->canAccess($requiredModule, $requiredFeature);
    }

    /**
     * All users in this installation (there is no tenant scoping anymore).
     */
    public function users()
    {
        return User::query();
    }

    /**
     * Get admin users, falling back to all users if no admins exist.
     */
    public function getAdminsOrFallback(): \Illuminate\Database\Eloquent\Collection
    {
        $admins = User::whereHas('roles', function ($query) {
            $query->where('name', 'LIKE', '%admin%');
        })->get();

        return $admins->isNotEmpty() ? $admins : User::all();
    }
}
