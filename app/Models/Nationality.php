<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nationality extends Model
{
    protected $primaryKey = 'code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'code',
        'name_en',
        'name_de',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Get translated name based on current locale
     * Falls back to English if locale is not German
     */
    public function getNameAttribute(): string
    {
        $locale = app()->getLocale();

        // Always fallback to English
        return match ($locale) {
            'de' => $this->name_de ?? $this->name_en,
            default => $this->name_en,
        };
    }

    /**
     * Scope to get only active nationalities
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to order by sort order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    /**
     * Scope to order alphabetically by current locale
     */
    public function scopeOrderedByName($query)
    {
        $locale = app()->getLocale();
        $nameColumn = $locale === 'de' ? 'name_de' : 'name_en';

        return $query->orderBy($nameColumn);
    }

    /**
     * Get all nationalities for dropdown (sorted alphabetically by locale)
     */
    public static function getForSelect(): array
    {
        $locale = app()->getLocale();
        $nameColumn = $locale === 'de' ? 'name_de' : 'name_en';

        return static::active()
            ->orderedByName()
            ->pluck($nameColumn, 'code')
            ->toArray();
    }
}
