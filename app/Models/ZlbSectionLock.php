<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * ZLB Section Lock — Streckensperrung.
 * When active, no Fahrerlaubnis can be granted for the affected section.
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbSectionLock extends Model
{
    protected $table = 'zlb_section_locks';

    protected $fillable = [
        'zlb_book_id',
        'zlb_station_config_id',
        'lock_type',
        'reason_text',
        'locked_from',
        'locked_until',
        'requires_elevated_permission',
        'locked_by_user_id',
        'unlocked_by_user_id',
        'unlocked_at',
        'status',
    ];

    protected $casts = [
        'locked_from' => 'datetime',
        'locked_until' => 'datetime',
        'unlocked_at' => 'datetime',
        'requires_elevated_permission' => 'boolean',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function book(): BelongsTo
    {
        return $this->belongsTo(ZlbBook::class, 'zlb_book_id');
    }

    public function stationConfig(): BelongsTo
    {
        return $this->belongsTo(ZlbStationConfig::class, 'zlb_station_config_id');
    }

    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by_user_id');
    }

    public function unlockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'unlocked_by_user_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ZlbSectionLockLog::class, 'zlb_section_lock_id');
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeLifted($query)
    {
        return $query->where('status', 'lifted');
    }

    // ========================================
    // Helpers
    // ========================================

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function requiresElevated(): bool
    {
        return $this->requires_elevated_permission;
    }

    public function lift(User $user, ?string $note = null): void
    {
        $this->update([
            'status' => 'lifted',
            'unlocked_by_user_id' => $user->id,
            'unlocked_at' => now(),
        ]);

        ZlbSectionLockLog::create([
            'zlb_section_lock_id' => $this->id,
            'action' => 'unlocked',
            'action_by_user_id' => $user->id,
            'action_at' => now(),
            'reason_note' => $note,
        ]);
    }
}
