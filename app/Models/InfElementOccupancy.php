<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Occupancy report of a track or service facility.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfElementOccupancy extends Model
{
    protected $table = 'inf_element_occupancies';

    protected $fillable = [
        'element_id',
        'state',
        'occupied_length_m',
        'occupied_percent',
        'measured_at',
        'source',
        'external_ref',
        'raw_payload',
        'client_id',
    ];

    protected $casts = [
        'measured_at' => 'datetime',
        'raw_payload' => 'array',
        'occupied_length_m' => 'decimal:2',
        'occupied_percent' => 'decimal:2',
    ];

    public const STATES = ['free', 'partial', 'occupied'];

    public function element(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'element_id');
    }
}
