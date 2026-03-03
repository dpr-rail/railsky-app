<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ZLB Remark — Column 11: Meldungen und Vermerke (free-text remarks per entry).
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbRemark extends Model
{
    protected $table = 'zlb_remarks';

    public $timestamps = false;

    protected $fillable = [
        'zlb_entry_id',
        'remark_text',
        'recorded_by_user_id',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function entry(): BelongsTo
    {
        return $this->belongsTo(ZlbEntry::class, 'zlb_entry_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}
