<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * ZLB Telephone Entry — Individual entry in the Fernsprechbuch.
 * Invalidated entries remain visible (greyed out) — never deleted.
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbTelephoneEntry extends Model
{
    protected $table = 'zlb_telephone_entries';

    public $timestamps = false;

    protected $fillable = [
        'zlb_telephone_book_id',
        'sequence_number',
        'time_hour',
        'time_minute',
        'conversation_partner',
        'zug_or_rf',
        'zuglaufstelle',
        'message_type',
        'message_text',
        'notes',
        'status',
        'invalidated_at',
        'invalidated_by_user_id',
        'invalidation_reason',
        'created_by_user_id',
        'created_at',
    ];

    protected $casts = [
        'time_hour' => 'integer',
        'time_minute' => 'integer',
        'invalidated_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function telephoneBook(): BelongsTo
    {
        return $this->belongsTo(ZlbTelephoneBook::class, 'zlb_telephone_book_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function invalidatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invalidated_by_user_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ZlbTelephoneEntryLog::class, 'zlb_telephone_entry_id');
    }

    // ========================================
    // Helpers
    // ========================================

    public function isValid(): bool
    {
        return $this->status === 'valid';
    }

    public function isInvalidated(): bool
    {
        return $this->status === 'invalidated';
    }

    public function getFormattedTimeAttribute(): string
    {
        return sprintf('%02d:%02d', $this->time_hour, $this->time_minute);
    }

    /**
     * Invalidate this entry. Only the FDL who created it can do this.
     */
    public function invalidate(User $user, string $reason): void
    {
        $this->update([
            'status' => 'invalidated',
            'invalidated_at' => now(),
            'invalidated_by_user_id' => $user->id,
            'invalidation_reason' => $reason,
        ]);

        ZlbTelephoneEntryLog::create([
            'zlb_telephone_entry_id' => $this->id,
            'action' => 'invalidated',
            'action_by_user_id' => $user->id,
            'action_at' => now(),
            'note' => $reason,
        ]);
    }
}
