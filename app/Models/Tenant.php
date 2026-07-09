<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;
    use HasFactory, SoftDeletes;

    // Disable VirtualColumn/HasDataColumn functionality - we use real columns
    protected function encodeAttributes(): void
    {
        // Do nothing - don't encode attributes into data column
    }

    protected function decodeVirtualColumn(): void
    {
        // Do nothing - don't decode from data column
    }

    public function getColumnForQuery(string $column): string
    {
        // Map Stancl's internal keys to our actual column names
        $columnMap = [
            'tenancy_db_name' => 'database_name',
        ];

        return $columnMap[$column] ?? $column;
    }

    // Override performInsert to extract data from JSON back to columns
    protected function performInsert(\Illuminate\Database\Eloquent\Builder $query)
    {
        // Stancl has moved everything into 'data' JSON by now
        // We need to extract it back out
        if (isset($this->attributes['data'])) {
            $data = is_string($this->attributes['data'])
                ? json_decode($this->attributes['data'], true)
                : $this->attributes['data'];

            if (is_array($data)) {
                // Set each field as direct attribute
                foreach ($data as $key => $value) {
                    $this->attributes[$key] = $value;
                }
            }

            // Remove the data field
            unset($this->attributes['data']);
        }

        return parent::performInsert($query);
    }

    // Same for updates
    protected function performUpdate(\Illuminate\Database\Eloquent\Builder $query)
    {
        if (isset($this->attributes['data'])) {
            $data = is_string($this->attributes['data'])
                ? json_decode($this->attributes['data'], true)
                : $this->attributes['data'];

            if (is_array($data)) {
                foreach ($data as $key => $value) {
                    $this->attributes[$key] = $value;
                }
            }

            unset($this->attributes['data']);
        }

        return parent::performUpdate($query);
    }

    protected $fillable = [
        'name',
        'slug',
        'domain',
        'database_name',
        'status',
        'plan',
        'trial_ends_at',
        'subscription_ends_at',
        'data',
        'max_users',
        'max_operating_units',
        'has_infrastructure_module',
        'has_personnel_module',
        'has_api_access',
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
        'trial_ends_at' => 'datetime',
        'subscription_ends_at' => 'datetime',
        'data' => 'array',
        'has_infrastructure_module' => 'boolean',
        'has_personnel_module' => 'boolean',
        'has_api_access' => 'boolean',
        'theme_settings' => 'array',
        'timetable_recipients' => 'array',
        'zlb_sms_settings' => 'array',
        'trassenflix_settings' => 'array',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function operationalDivisions()
    {
        return $this->hasMany(OperationalDivision::class);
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
     * Override getInternal to map internal keys to our actual database columns
     */
    public function getInternal(string $key)
    {
        // Map Stancl's internal key 'tenancy_db_name' or 'db_name' to our 'database_name' column
        if ($key === 'tenancy_db_name' || $key === 'db_name') {
            return $this->database_name;
        }

        return parent::getInternal($key);
    }

    /**
     * Override setInternal to map internal keys to our actual database columns
     */
    public function setInternal(string $key, $value): self
    {
        // Map Stancl's internal key 'tenancy_db_name' to our 'database_name' column
        if ($key === 'tenancy_db_name' || $key === 'db_name') {
            $this->database_name = $value;

            return $this;
        }

        return parent::setInternal($key, $value);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isTrial(): bool
    {
        return $this->trial_ends_at && $this->trial_ends_at->isFuture();
    }

    public function getDatabaseConnectionName(): string
    {
        return "tenant_{$this->slug}";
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

    /**
     * TODO(Phase 5): replace with a real check against the installed_modules table.
     */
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
     * Get tenant admins, falling back to all users if no admins exist.
     */
    public function getAdminsOrFallback(): \Illuminate\Database\Eloquent\Collection
    {
        $admins = $this->users()->whereHas('roles', function ($query) {
            $query->where('name', 'LIKE', '%admin%');
        })->get();

        return $admins->isNotEmpty() ? $admins : $this->users()->get();
    }
}
