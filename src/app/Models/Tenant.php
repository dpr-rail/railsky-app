<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Cashier\Billable;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use Billable, HasFactory, SoftDeletes;
    use HasDatabase, HasDomains;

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

    public function subscription()
    {
        return $this->hasOne(Subscription::class, 'user_id')
            ->where('stripe_status', 'active')
            ->latest();
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'user_id');
    }

    public function subscriptionItems()
    {
        return $this->hasMany(SubscriptionItem::class);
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

    public function hasValidSubscription(): bool
    {
        return $this->subscription_ends_at && $this->subscription_ends_at->isFuture();
    }

    public function canCreateOperationalDivision(): bool
    {
        return $this->operationalDivisions()->count() < $this->max_operating_units;
    }

    public function canCreateUser(): bool
    {
        return $this->users()->count() < $this->max_users;
    }

    public function getDatabaseConnectionName(): string
    {
        return "tenant_{$this->slug}";
    }

    /**
     * Check if tenant has access to a module
     */
    public function hasModule(string $moduleCode): bool
    {
        return app(\App\Services\SubscriptionAccessService::class)->hasModule($this, $moduleCode);
    }

    /**
     * Check if tenant has access to a feature
     */
    public function hasFeature(string $featureCode): bool
    {
        return app(\App\Services\SubscriptionAccessService::class)->hasFeature($this, $featureCode);
    }

    /**
     * Check if tenant has access to an operating unit
     */
    public function hasOperatingUnit(string $unitCode): bool
    {
        return app(\App\Services\SubscriptionAccessService::class)->hasOperatingUnit($this, $unitCode);
    }

    /**
     * Get available quantity for an operating unit
     */
    public function getOperatingUnitQuantity(string $unitCode): int
    {
        return app(\App\Services\SubscriptionAccessService::class)->getOperatingUnitQuantity($this, $unitCode);
    }

    /**
     * Check if tenant has any active subscription
     */
    public function hasActiveSubscription(): bool
    {
        return app(\App\Services\SubscriptionAccessService::class)->hasActiveSubscription($this);
    }

    /**
     * Get all active modules
     */
    public function getActiveModules(): array
    {
        return app(\App\Services\SubscriptionAccessService::class)->getActiveModules($this);
    }

    /**
     * Get all active features
     */
    public function getActiveFeatures(): array
    {
        return app(\App\Services\SubscriptionAccessService::class)->getActiveFeatures($this);
    }

    /**
     * Check if tenant is in trial period
     */
    public function isInTrial(): bool
    {
        return app(\App\Services\SubscriptionAccessService::class)->isInTrial($this);
    }

    /**
     * Get expiring subscriptions
     */
    public function getExpiringSubscriptions(int $days = 30): array
    {
        return app(\App\Services\SubscriptionAccessService::class)->getExpiringSubscriptions($this, $days);
    }

    /**
     * Clear subscription cache
     */
    public function clearSubscriptionCache(): void
    {
        app(\App\Services\SubscriptionAccessService::class)->clearTenantCache($this);
    }

    /**
     * Check if tenant can access a resource
     */
    public function canAccessResource(?string $requiredModule = null, ?string $requiredFeature = null): bool
    {
        return app(\App\Services\SubscriptionAccessService::class)->canAccessResource($this, $requiredModule, $requiredFeature);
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
