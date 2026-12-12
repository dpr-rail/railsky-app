<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Price component of a tariff.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfTariffComponent extends Model
{
    protected $table = 'inf_tariff_components';

    protected $fillable = [
        'tariff_id',
        'name',
        'basis',
        'unit_price',
        'time_unit',
        'time_rounding',
        'free_units',
        'min_charge',
        'max_charge',
        'tiers',
        'conditions',
        'distance_price_band_id',
        'sort_order',
    ];

    protected $casts = [
        'unit_price' => 'decimal:4',
        'free_units' => 'decimal:4',
        'min_charge' => 'decimal:2',
        'max_charge' => 'decimal:2',
        'tiers' => 'array',
        'conditions' => 'array',
    ];

    public const BASES = ['per_order', 'per_time_unit', 'per_quantity', 'per_axle', 'per_wagon', 'per_vehicle', 'per_meter', 'per_weight_t', 'per_km', 'per_train_km', 'per_stop', 'per_gross_tonne_km'];

    public const TIME_UNITS = ['minute', 'hour', 'day', 'night', 'week', 'month'];

    public function tariff(): BelongsTo
    {
        return $this->belongsTo(InfTariff::class, 'tariff_id');
    }

    /**
     * Graduated tiers derived from the distance price bands (Entfernungsstaffel) of the chosen band's
     * line and train type, valid today. Only bands with a price per km take part; used for km based bases.
     *
     * @return array<int, array{from: float, to: float|null, unit_price: float}>
     */
    public function distanceBandTiers(): array
    {
        if (! $this->distance_price_band_id || ! in_array($this->basis, ['per_km', 'per_train_km'], true)) {
            return [];
        }
        $anchor = InfDistancePriceBand::find($this->distance_price_band_id);
        if (! $anchor) {
            return [];
        }
        $today = now()->toDateString();

        return InfDistancePriceBand::where('is_active', true)
            ->where('line_id', $anchor->line_id)
            ->where('train_type', $anchor->train_type)
            ->whereNotNull('price_per_km')
            ->where('valid_from', '<=', $today)
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $today))
            ->orderBy('from_km')->get()
            ->map(fn ($b) => ['from' => (float) $b->from_km, 'to' => $b->to_km !== null ? (float) $b->to_km : null, 'unit_price' => (float) $b->price_per_km])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function toRule(): array
    {
        $rule = [
            'id' => $this->id,
            'name' => $this->name,
            'basis' => $this->basis,
            'unit_price' => (float) $this->unit_price,
            'time_unit' => $this->time_unit,
            'time_rounding' => $this->time_rounding ?: 'none',
            'free_units' => $this->free_units !== null ? (float) $this->free_units : null,
            'min_charge' => $this->min_charge !== null ? (float) $this->min_charge : null,
            'max_charge' => $this->max_charge !== null ? (float) $this->max_charge : null,
            'tiers' => $this->tiers ?: $this->distanceBandTiers(),
            'conditions' => $this->conditions ?: [],
        ];

        return array_filter($rule, fn ($v) => $v !== null);
    }
}
