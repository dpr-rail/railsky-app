<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tariff (price position) for train paths or services.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfTariff extends Model
{
    protected $table = 'inf_tariffs';

    protected $fillable = [
        'subject',
        'code',
        'name',
        'service_kind',
        'element_type_id',
        'element_id',
        'line_id',
        'railway_operator_id',
        'train_type',
        'valid_from',
        'valid_to',
        'currency',
        'tax_rate',
        'priority',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'valid_from' => 'date',
        'valid_to' => 'date',
        'tax_rate' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public const SUBJECT_TRAIN_PATH = 'train_path';

    public const SUBJECT_SERVICE = 'service';

    public function components(): HasMany
    {
        return $this->hasMany(InfTariffComponent::class, 'tariff_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Rule payload for the PriceCalculator (and the Reservail sync).
     *
     * @return array<string, mixed>
     */
    public function toRule(): array
    {
        return [
            'id' => $this->id,
            'subject' => $this->subject,
            'code' => $this->code,
            'name' => $this->name,
            'service_kind' => $this->service_kind,
            'element_type_id' => $this->element_type_id,
            'element_id' => $this->element_id,
            'line_id' => $this->line_id,
            'railway_operator_id' => $this->railway_operator_id,
            'train_type' => $this->train_type,
            'valid_from' => $this->valid_from?->toDateString(),
            'valid_to' => $this->valid_to?->toDateString(),
            'currency' => $this->currency,
            'tax_rate' => (float) $this->tax_rate,
            'priority' => $this->priority,
            'is_active' => $this->is_active,
            'components' => $this->components->map->toRule()->all(),
        ];
    }
}
