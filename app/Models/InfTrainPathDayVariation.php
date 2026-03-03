<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-day stop-time overrides for a train path operating day.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfTrainPathDayVariation extends Model
{
    protected $table = 'inf_train_path_day_variations';

    protected $fillable = [
        'train_path_id',
        'operating_date',
        'stops_json',
        'notes',
    ];

    protected $casts = [
        'operating_date' => 'date',
    ];

    public function trainPath(): BelongsTo
    {
        return $this->belongsTo(InfTrainPath::class, 'train_path_id');
    }

    /** Decode stops_json into an array. */
    public function getStopsArray(): array
    {
        $decoded = json_decode($this->stops_json, true);

        return is_array($decoded) ? $decoded : [];
    }
}
