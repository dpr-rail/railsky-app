<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Fee rule for changing or cancelling an order, by lead time.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfChangeFeeRule extends Model
{
    protected $table = 'inf_change_fee_rules';

    protected $fillable = [
        'subject',
        'name',
        'service_kind',
        'element_type_id',
        'element_id',
        'train_type',
        'railway_operator_id',
        'action',
        'lead_time_from_hours',
        'lead_time_to_hours',
        'fee_type',
        'value',
        'min_fee',
        'max_fee',
        'applies_to_components',
        'free_changes',
        'refund_policy',
        'conditions',
        'valid_from',
        'valid_to',
        'priority',
        'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:4',
        'min_fee' => 'decimal:2',
        'max_fee' => 'decimal:2',
        'applies_to_components' => 'array',
        'conditions' => 'array',
        'valid_from' => 'date',
        'valid_to' => 'date',
        'is_active' => 'boolean',
    ];

    public const ACTIONS = ['cancel', 'modify', 'modify_time', 'modify_quantity', 'modify_route', 'no_show'];

    public const FEE_TYPES = ['percent_of_order', 'percent_of_component', 'fixed', 'per_unit', 'none'];

    /**
     * @return array<string, mixed>
     */
    public function toRule(): array
    {
        return array_filter([
            'id' => $this->id,
            'subject' => $this->subject,
            'name' => $this->name,
            'service_kind' => $this->service_kind,
            'element_type_id' => $this->element_type_id,
            'element_id' => $this->element_id,
            'train_type' => $this->train_type,
            'railway_operator_id' => $this->railway_operator_id,
            'action' => $this->action,
            'lead_time_from_hours' => $this->lead_time_from_hours,
            'lead_time_to_hours' => $this->lead_time_to_hours,
            'fee_type' => $this->fee_type,
            'value' => (float) $this->value,
            'min_fee' => $this->min_fee !== null ? (float) $this->min_fee : null,
            'max_fee' => $this->max_fee !== null ? (float) $this->max_fee : null,
            'applies_to_components' => $this->applies_to_components ?: null,
            'free_changes' => $this->free_changes,
            'refund_policy' => $this->refund_policy,
            'conditions' => $this->conditions ?: null,
            'valid_from' => $this->valid_from?->toDateString(),
            'valid_to' => $this->valid_to?->toDateString(),
            'priority' => $this->priority,
            'is_active' => $this->is_active,
        ], fn ($v) => $v !== null);
    }
}
