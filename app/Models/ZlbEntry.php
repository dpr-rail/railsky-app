<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * ZLB Entry — Triple-row train entry (Dreifachzeile) in the Zugmeldebuch.
 * Represents one train movement. Train number is the sole identification.
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbEntry extends Model
{
    protected $table = 'zlb_entries';

    protected $fillable = [
        'zlb_book_id',
        'sequence_number',
        'train_number',
        'inf_train_path_id',
        'direction',
        'start_station_config_id',
        'end_station_config_id',
        'is_carryover',
        'entry_type',
        'drive_request_at',
        'section_status_overview',
    ];

    protected $casts = [
        'is_carryover' => 'boolean',
        'drive_request_at' => 'datetime',
        'section_status_overview' => 'array',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function book(): BelongsTo
    {
        return $this->belongsTo(ZlbBook::class, 'zlb_book_id');
    }

    public function trainPath(): BelongsTo
    {
        return $this->belongsTo(InfTrainPath::class, 'inf_train_path_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ZlbEntryMessage::class, 'zlb_entry_id');
    }

    public function ril408Entries(): HasMany
    {
        return $this->hasMany(ZlbEntryRil408::class, 'zlb_entry_id');
    }

    public function remarks(): HasMany
    {
        return $this->hasMany(ZlbRemark::class, 'zlb_entry_id');
    }

    public function commands(): HasMany
    {
        return $this->hasMany(ZlbCommand::class, 'zlb_entry_id');
    }

    public function startStationConfig(): BelongsTo
    {
        return $this->belongsTo(ZlbStationConfig::class, 'start_station_config_id');
    }

    public function endStationConfig(): BelongsTo
    {
        return $this->belongsTo(ZlbStationConfig::class, 'end_station_config_id');
    }

    // ========================================
    // Helpers
    // ========================================

    public function isOutbound(): bool
    {
        return $this->direction === 'outbound';
    }

    public function getDirectionArrowAttribute(): string
    {
        return $this->direction === 'outbound' ? '→' : '←';
    }

    public function getMessageForStation(int $stationConfigId, string $type): ?ZlbEntryMessage
    {
        return $this->messages
            ->where('zlb_station_config_id', $stationConfigId)
            ->where('message_type', $type)
            ->sortByDesc('created_at')
            ->first();
    }

    /**
     * Returns all non-Fe, non-Ak messages for a station (Zuglaufmeldungen: Ve, As, FsE, Rueckmeldung, sonstige).
     */
    public function getZlmMessagesForStation(int $stationConfigId): \Illuminate\Support\Collection
    {
        return $this->messages
            ->where('zlb_station_config_id', $stationConfigId)
            ->whereNotIn('message_type', ['Fe', 'Ak'])
            ->sortBy('created_at')
            ->values();
    }

    public function isSectionOccupied(int $stationConfigId): bool
    {
        $overview = $this->section_status_overview ?? [];

        return ($overview[$stationConfigId] ?? 'free') === 'occupied';
    }

    public function markSectionOccupied(int $stationConfigId): void
    {
        $overview = $this->section_status_overview ?? [];
        $overview[$stationConfigId] = 'occupied';
        $this->update(['section_status_overview' => $overview]);
    }

    public function markSectionFree(int $stationConfigId): void
    {
        $overview = $this->section_status_overview ?? [];
        $overview[$stationConfigId] = 'free';
        $this->update(['section_status_overview' => $overview]);
    }

    /**
     * Mark all sections within a sort_order range as occupied.
     * Range is exclusive on the lower bound, inclusive on the upper bound.
     * This matches the section-bar convention: SecBar(X) represents section entering X.
     *
     * For outbound Fe from station X to Y: pass (X.sort_order, Y.sort_order)
     * For inbound Fe from station X to Z: pass (Z.sort_order, X.sort_order)
     */
    public function markSectionsOccupiedInRange(
        \Illuminate\Support\Collection $allStations,
        int $minSortOrder,
        int $maxSortOrder
    ): void {
        $overview = $this->section_status_overview ?? [];
        foreach ($allStations as $station) {
            if ($station->sort_order > $minSortOrder && $station->sort_order <= $maxSortOrder) {
                $overview[$station->id] = 'occupied';
            }
        }
        $this->update(['section_status_overview' => $overview]);
    }

    /**
     * Free all sections at or below the given sort_order (for outbound Ak).
     * Frees all occupied sections from line-start up to and including X.
     */
    public function markSectionsFreeThroughStation(
        \Illuminate\Support\Collection $allStations,
        int $throughSortOrder
    ): void {
        $overview = $this->section_status_overview ?? [];
        foreach ($allStations as $station) {
            if ($station->sort_order <= $throughSortOrder && isset($overview[$station->id])) {
                $overview[$station->id] = 'free';
            }
        }
        $this->update(['section_status_overview' => $overview]);
    }

    /**
     * Free all sections at or above the given sort_order (for inbound Ak).
     * Frees all occupied sections from X up to line-end.
     */
    public function markSectionsFreeFromStation(
        \Illuminate\Support\Collection $allStations,
        int $fromSortOrder
    ): void {
        $overview = $this->section_status_overview ?? [];
        foreach ($allStations as $station) {
            if ($station->sort_order >= $fromSortOrder && isset($overview[$station->id])) {
                $overview[$station->id] = 'free';
            }
        }
        $this->update(['section_status_overview' => $overview]);
    }
}
