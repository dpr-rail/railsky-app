<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubscriptionPlan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'description',
        'price_monthly',
        'price_yearly',
        'features',
        'max_employees',
        'max_operating_units',
        'has_api_access',
        'has_advanced_reporting',
        'has_custom_branding',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'price_monthly' => 'decimal:2',
        'price_yearly' => 'decimal:2',
        'features' => 'array',
        'max_employees' => 'integer',
        'max_operating_units' => 'integer',
        'has_api_access' => 'boolean',
        'has_advanced_reporting' => 'boolean',
        'has_custom_branding' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'type', 'code');
    }

    public function getYearlySavingsAttribute(): float
    {
        return ($this->price_monthly * 12) - $this->price_yearly;
    }

    public function getYearlySavingsPercentageAttribute(): float
    {
        if ($this->price_monthly == 0) {
            return 0;
        }

        return (($this->price_monthly * 12 - $this->price_yearly) / ($this->price_monthly * 12)) * 100;
    }
}
