<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'item_type', // 'module', 'operating_unit', 'feature'
        'item_name', // 'infrastructure', 'personnel', 'api_access', etc.
        'quantity',
        'unit_price',
        'total_price',
        'subscription_start',
        'subscription_end',
        'is_trial',
        'status',
        'stripe_subscription_id',
        'stripe_price_id',
    ];

    protected $casts = [
        'subscription_start' => 'datetime',
        'subscription_end' => 'datetime',
        'unit_price' => 'decimal:2',
        'total_price' => 'decimal:2',
        'is_trial' => 'boolean',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->subscription_end->isFuture();
    }

    public function isExpired(): bool
    {
        return $this->subscription_end->isPast();
    }

    public function isInGracePeriod(): bool
    {
        if (!$this->isExpired()) {
            return false;
        }

        $gracePeriodEnd = $this->subscription_end->addDays(30);
        return $gracePeriodEnd->isFuture();
    }
}