<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Vehicle rotation group (Umlauf) grouping multiple train paths.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfTrainPathUmlauf extends Model
{
    use SoftDeletes;

    protected $table = 'inf_train_path_umlaeufe';

    protected $fillable = [
        'line_id',
        'name',
    ];

    public function line(): BelongsTo
    {
        return $this->belongsTo(InfLine::class, 'line_id');
    }

    public function trainPaths(): HasMany
    {
        return $this->hasMany(InfTrainPath::class, 'umlauf_id');
    }
}
