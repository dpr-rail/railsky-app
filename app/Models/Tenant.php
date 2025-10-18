<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Cashier\Billable;

class Tenant extends Model
{
    use HasFactory, SoftDeletes, Billable;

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
    ];

    protected $casts = [
        'trial_ends_at' => 'datetime',
        'subscription_ends_at' => 'datetime',
        'data' => 'array',
        'has_infrastructure_module' => 'boolean',
        'has_personnel_module' => 'boolean',
        'has_api_access' => 'boolean',
        'theme_settings' => 'array',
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
}