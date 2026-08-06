<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Documents attached to train path orders.
 * Synced bidirectionally with Reservail order files.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfTrainPathOrderDocument extends Model
{
    protected $table = 'inf_train_path_order_documents';

    const DIRECTION_FROM_RESERVAIL = 'from_reservail';

    const DIRECTION_TO_RESERVAIL = 'to_reservail';

    protected $fillable = [
        'inf_train_path_order_id',
        'filename',
        'original_name',
        'disk',
        'path',
        'reservail_filename',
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
