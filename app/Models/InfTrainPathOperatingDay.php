<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Operating days for train paths (n:m relationship).
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfTrainPathOperatingDay extends Model
{
    protected $table = 'inf_train_path_operating_days';

    public $timestamps = false;

    protected $fillable = [
        'train_path_id',
        'operating_date',
    ];

    protected $casts = [
        'operating_date' => 'date',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function trainPath(): BelongsTo
    {
        return $this->belongsTo(InfTrainPath::class, 'train_path_id');
    }
}
