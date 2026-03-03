<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ZLB Section Lock Log — Audit trail for section lock status changes.
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbSectionLockLog extends Model
{
    protected $table = 'zlb_section_lock_logs';

    public $timestamps = false;

    protected $fillable = [
        'zlb_section_lock_id',
        'action',
        'action_by_user_id',
        'action_at',
        'reason_note',
    ];

    protected $casts = [
        'action_at' => 'datetime',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function sectionLock(): BelongsTo
    {
        return $this->belongsTo(ZlbSectionLock::class, 'zlb_section_lock_id');
    }

    public function actionBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'action_by_user_id');
    }
}
