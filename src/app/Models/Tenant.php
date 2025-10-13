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

    public function subscriptionItems()
    {
        return $this->hasMany(SubscriptionItem::class);
    }

    public function defaultNationality()
    {
        return $this->belongsTo(Nationality::class, 'default_nationality_code', 'code');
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
}