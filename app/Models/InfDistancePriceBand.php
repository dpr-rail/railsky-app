<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Distance price band (Entfernungsstaffel).
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfDistancePriceBand extends Model
{
    protected $table = 'inf_distance_price_bands';

    protected $fillable = [
        'name',
        'line_id',
        'train_type',
        'from_km',
        'to_km',
        'price_per_km',
        'fixed_price',
        'valid_from',
        'valid_to',
        'is_active',
    ];

    protected $casts = [
        'from_km' => 'decimal:3',
        'to_km' => 'decimal:3',
        'price_per_km' => 'decimal:4',
        'fixed_price' => 'decimal:2',
        'valid_from' => 'date',
        'valid_to' => 'date',
        'is_active' => 'boolean',
    ];
}
