<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Distance table between operational points.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfDistanceTable extends Model
{
    protected $table = 'inf_distance_tables';

    protected $fillable = [
        'name',
        'line_id',
        'valid_from',
        'valid_to',
        'is_active',
    ];

    protected $casts = [
        'valid_from' => 'date',
        'valid_to' => 'date',
        'is_active' => 'boolean',
    ];

    public function rows(): HasMany
    {
        return $this->hasMany(InfDistanceTableRow::class, 'distance_table_id');
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(InfLine::class, 'line_id');
    }
}
