<?php

namespace App\Models;

use App\Services\ZlbPdfService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * ZLB Book — one Zugmeldebuch per day per Zugleiter.
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbBook extends Model
{
    protected $table = 'zlb_books';

    protected $fillable = [
        'zlb_configuration_id',
        'date',
        'zugleiter_user_id',
        'started_at',
        'closed_at',
        'status',
        'pdf_path',
    ];

    protected $casts = [
        'date' => 'date',
        'started_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function configuration(): BelongsTo
    {
        return $this->belongsTo(ZlbConfiguration::class, 'zlb_configuration_id');
    }

    public function zugleiter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'zugleiter_user_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(ZlbEntry::class, 'zlb_book_id')->orderBy('sequence_number');
    }

    public function sectionLocks(): HasMany
    {
        return $this->hasMany(ZlbSectionLock::class, 'zlb_book_id');
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function scopeClosed($query)
    {
        return $query->where('status', 'closed');
    }

    // ========================================
    // Helpers
    // ========================================

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    public function close(): void
    {
        $this->update([
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        // Generate PDF asynchronously
        dispatch(fn () => app(ZlbPdfService::class)->generateForBook($this));
    }

    public function getNextSequenceNumber(): int
    {
        return ($this->entries()->max('sequence_number') ?? 0) + 1;
    }

    /**
     * The commands() relation only exists if an optional extension registers it via
     * Model::resolveRelationUsing() — falls back to 1 when none is registered.
     * See docs/extension-points.md.
     */
    public function getNextCommandSequenceNumber(): int
    {
        if (! static::relationResolver(static::class, 'commands')) {
            return 1;
        }

        return ($this->commands()->max('sequence_number') ?? 0) + 1;
    }

    public function getActiveSectionLocks(): Collection
    {
        return $this->sectionLocks()->where('status', 'active')->get();
    }

    public function isSectionLocked(int $stationConfigId): bool
    {
        return $this->sectionLocks()
            ->where('zlb_station_config_id', $stationConfigId)
            ->where('status', 'active')
            ->exists();
    }
}
