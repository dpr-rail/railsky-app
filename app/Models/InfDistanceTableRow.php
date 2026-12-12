<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Row of a distance table.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfDistanceTableRow extends Model
{
    protected $table = 'inf_distance_table_rows';

    protected $fillable = [
        'distance_table_id',
        'from_element_id',
        'to_element_id',
        'distance_km',
    ];

    protected $casts = [
        'distance_km' => 'decimal:3',
    ];

    public function from(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'from_element_id');
    }

    public function to(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'to_element_id');
    }
}
