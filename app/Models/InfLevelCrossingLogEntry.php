<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Betriebsjournal (Anlage 10 BÜV NE)
 *
 * Module: Infrastructure | Feature: inf_level_crossing
 */
class InfLevelCrossingLogEntry extends Model
{
    use HasFactory;

    protected $table = 'inf_level_crossing_log_entries';

    protected $fillable = [
        'inf_level_crossing_id',
        'entry_type',
        'acceptance_date',
        'accepted_by',
        'event_at',
        'description',
        'resolved_at',
        'fault_analysis',
        'confirmed_by',
        'meter_id',
        'train_number',
        'reason',
        'inspection_notes',
    ];

    protected $casts = [
        'acceptance_date' => 'date',
        'event_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    // Entry type constants (Anlage 10)
    const TYPE_INCIDENT = 'incident';    // Störung

    const TYPE_MAINTENANCE = 'maintenance'; // Wartung

    const TYPE_INSPECTION = 'inspection';  // Inspektion

    const TYPE_TRAINING = 'training';    // Schulung / Einweisung

    const TYPE_ACCEPTANCE = 'acceptance';  // Abnahme (Teil 1)

    const TYPE_COUNTER_OP = 'counter_op';  // Zählwerk-Bedienung (Teil 3)

    public static function typeOptions(): array
    {
        return [
            self::TYPE_ACCEPTANCE => 'Abnahme (Anlage 10/1)',
            self::TYPE_INCIDENT => 'Störung (Anlage 10/2)',
            self::TYPE_MAINTENANCE => 'Wartung (Anlage 10/2)',
            self::TYPE_INSPECTION => 'Inspektion',
            self::TYPE_TRAINING => 'Einweisung / Schulung',
            self::TYPE_COUNTER_OP => 'Zählwerk-Bedienung (Anlage 10/3)',
        ];
    }

    public function levelCrossing(): BelongsTo
    {
        return $this->belongsTo(InfLevelCrossing::class, 'inf_level_crossing_id');
    }

    public function getLabelAttribute(): string
    {
        return static::typeOptions()[$this->entry_type] ?? $this->entry_type;
    }

    public function getIsResolvedAttribute(): bool
    {
        return $this->resolved_at !== null;
    }

    public function scopeForType($query, string $type)
    {
        return $query->where('entry_type', $type);
    }

    public function scopeOpenIncidents($query)
    {
        return $query->whereIn('entry_type', [self::TYPE_INCIDENT, self::TYPE_MAINTENANCE])
            ->whereNull('resolved_at');
    }
}
