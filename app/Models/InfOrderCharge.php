<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Price position (snapshot) of an order.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfOrderCharge extends Model
{
    protected $table = 'inf_order_charges';

    protected $fillable = [
        'order_type',
        'order_id',
        'version',
        'is_current',
        'position',
        'type',
        'description',
        'quantity',
        'unit',
        'unit_price',
        'amount',
        'tax_rate',
        'tariff_id',
        'component_id',
        'discount_id',
        'manual_override',
        'override_reason',
        'created_by_id',
    ];

    protected $casts = [
        'is_current' => 'boolean',
        'manual_override' => 'boolean',
        'amount' => 'decimal:2',
        'quantity' => 'decimal:4',
        'unit_price' => 'decimal:4',
        'tax_rate' => 'decimal:2',
    ];

    public function order(): MorphTo
    {
        return $this->morphTo('order', 'order_type', 'order_id');
    }

    public function scopeCurrent($query)
    {
        return $query->where('is_current', true)->orderBy('position');
    }
}
