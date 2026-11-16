<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Discount or surcharge, optionally bound to a voucher code.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfDiscount extends Model
{
    protected $table = 'inf_discounts';

    protected $fillable = [
        'subject',
        'name',
        'code',
        'kind',
        'type',
        'value',
        'scope',
        'scope_ids',
        'railway_operator_id',
        'min_order_value',
        'min_quantity',
        'min_duration_minutes',
        'valid_from',
        'valid_to',
        'stackable',
        'priority',
        'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:4',
        'scope_ids' => 'array',
        'valid_from' => 'date',
        'valid_to' => 'date',
        'stackable' => 'boolean',
        'is_active' => 'boolean',
        'min_order_value' => 'decimal:2',
        'min_quantity' => 'decimal:4',
    ];

    /**
     * @return array<string, mixed>
     */
    public function toRule(): array
    {
        return array_filter([
            'id' => $this->id,
            'subject' => $this->subject,
            'name' => $this->name,
            'code' => $this->code,
            'kind' => $this->kind,
            'type' => $this->type,
            'value' => (float) $this->value,
            'scope' => $this->scope,
            'scope_ids' => $this->scope_ids ?: [],
            'railway_operator_id' => $this->railway_operator_id,
            'min_order_value' => $this->min_order_value !== null ? (float) $this->min_order_value : null,
            'min_quantity' => $this->min_quantity !== null ? (float) $this->min_quantity : null,
            'min_duration_minutes' => $this->min_duration_minutes,
            'valid_from' => $this->valid_from?->toDateString(),
            'valid_to' => $this->valid_to?->toDateString(),
            'stackable' => $this->stackable,
            'priority' => $this->priority,
            'is_active' => $this->is_active,
        ], fn ($v) => $v !== null);
    }
}
