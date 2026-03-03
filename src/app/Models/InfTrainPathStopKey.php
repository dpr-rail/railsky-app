<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Key rotation per stop (auto-calculated, manually overridable).
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfTrainPathStopKey extends Model
{
    protected $table = 'inf_train_path_stop_keys';

    const ACTION_PICKUP = 'pickup';

    const ACTION_RETURN = 'return';

    const ACTION_CARRY = 'carry';

    const ACTION_HANDOVER = 'handover';

    protected $fillable = [
        'train_path_stop_id',
        'section_key_id',
        'action',
        'is_auto_calculated',
        'is_overridden',
        'notes',
    ];

    protected $casts = [
        'is_auto_calculated' => 'boolean',
        'is_overridden' => 'boolean',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function stop(): BelongsTo
    {
        return $this->belongsTo(InfTrainPathStop::class, 'train_path_stop_id');
    }

    public function sectionKey(): BelongsTo
    {
        return $this->belongsTo(InfSectionKey::class, 'section_key_id');
    }

    // ========================================
    // Helpers
    // ========================================

    public function getActionLabelAttribute(): string
    {
        return match ($this->action) {
            self::ACTION_PICKUP => __('railsky.timetable.key_action.pickup'),
            self::ACTION_RETURN => __('railsky.timetable.key_action.return'),
            self::ACTION_CARRY => __('railsky.timetable.key_action.carry'),
            self::ACTION_HANDOVER => __('railsky.timetable.key_action.handover'),
            default => $this->action,
        };
    }

    public static function getActionOptions(): array
    {
        return [
            self::ACTION_PICKUP => __('railsky.timetable.key_action.pickup'),
            self::ACTION_RETURN => __('railsky.timetable.key_action.return'),
            self::ACTION_CARRY => __('railsky.timetable.key_action.carry'),
            self::ACTION_HANDOVER => __('railsky.timetable.key_action.handover'),
        ];
    }
}
