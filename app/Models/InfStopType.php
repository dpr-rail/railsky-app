<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Stop types (Haltarten) for train path stops.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfStopType extends Model
{
    protected $table = 'inf_stop_types';

    protected $fillable = [
        'code',
        'label_de',
        'label_en',
        'show_in_buchfahrplan',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'show_in_buchfahrplan' => 'boolean',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function stops(): HasMany
    {
        return $this->hasMany(InfTrainPathStop::class, 'stop_type_id');
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // ========================================
    // Helpers
    // ========================================

    public function getLabelAttribute(): string
    {
        return app()->getLocale() === 'de'
            ? ($this->label_de ?: $this->code)
            : ($this->label_en ?: $this->label_de ?: $this->code);
    }

    public static function toSelectOptions(): array
    {
        return static::active()
            ->orderBy('sort_order')
            ->get()
            ->mapWithKeys(fn ($t) => [$t->id => "{$t->code} – {$t->label_de}"])
            ->toArray();
    }
}
