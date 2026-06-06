<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Documents attached to train path orders.
 * Synced bidirectionally with TrassenFlix order files.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfTrainPathOrderDocument extends Model
{
    protected $table = 'inf_train_path_order_documents';

    const DIRECTION_FROM_TRASSENFLIX = 'from_trassenflix';

    const DIRECTION_TO_TRASSENFLIX = 'to_trassenflix';

    protected $fillable = [
        'inf_train_path_order_id',
        'filename',
        'original_name',
        'disk',
        'path',
        'trassenflix_filename',
        'direction',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(InfTrainPathOrder::class, 'inf_train_path_order_id');
    }

    public function getUrl(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    public function exists(): bool
    {
        return Storage::disk($this->disk)->exists($this->path);
    }
}
