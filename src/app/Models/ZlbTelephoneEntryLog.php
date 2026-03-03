<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ZLB Telephone Entry Log — Audit trail for Fernsprechbuch entry changes.
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbTelephoneEntryLog extends Model
{
    protected $table = 'zlb_telephone_entry_logs';

    public $timestamps = false;

    protected $fillable = [
        'zlb_telephone_entry_id',
        'action',
        'action_by_user_id',
        'action_at',
        'note',
    ];

    protected $casts = [
        'action_at' => 'datetime',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function telephoneEntry(): BelongsTo
    {
        return $this->belongsTo(ZlbTelephoneEntry::class, 'zlb_telephone_entry_id');
    }

    public function actionBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'action_by_user_id');
    }
}
