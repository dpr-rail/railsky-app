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
    ];

    protected $casts = [
        'theme_settings' => 'array',
        'timetable_recipients' => 'array',
        'zlb_sms_settings' => 'array',
        'trassenflix_settings' => 'array',
    ];

    /**
     * Get the single settings row, creating it with defaults if it doesn't exist yet.
     */
    public static function current(): self
    {
        return Cache::rememberForever('installation_settings', function () {
            return static::query()->firstOrCreate(['id' => 1]);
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

    /**
     * TODO(Phase 5): replace with a real check against the installed_modules table.
     * All modules/features are unconditionally available until the module-settings
     * system (ModuleAccessService) is introduced — there is no more billing gate.
     */
    public function hasModule(string $moduleCode): bool
    {
        return true;
    }

    /**
     * TODO(Phase 5): replace with a real check against the installed_modules table.
     */
    public function hasFeature(string $featureCode): bool
    {
        return true;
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

    /**
     * TODO(Phase 5): replace with the real list of enabled modules.
     */
    public function getActiveModules(): array
    {
        return ['personal_management', 'infrastructure_module'];
    }

    /**
     * TODO(Phase 5): replace with the real list of enabled features.
     */
    public function getActiveFeatures(): array
    {
        return [];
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

    /**
     * TODO(Phase 5): replace with a real check against the installed_modules table.
     */
    public function canAccessResource(?string $requiredModule = null, ?string $requiredFeature = null): bool
    {
        return true;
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
