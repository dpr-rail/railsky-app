<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Translation extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'locale',
        'value',
        'group',
        'context',
        'notes',
        'placeholders',
        'is_html',
        'is_system',
    ];

    protected $casts = [
        'placeholders' => 'array',
        'is_html' => 'boolean',
        'is_system' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public static function getTranslation(string $key, ?string $default = null, ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        $translation = static::where('key', $key)
            ->where('locale', $locale)
            ->first();

        if ($translation) {
            return $translation->value;
        }

        // If no translation found, return default or key
        return $default ?? $key;
    }

    public static function setTranslation(string $key, string $locale, string $value, string $group = 'general'): void
    {
        static::updateOrCreate(
            ['key' => $key, 'locale' => $locale],
            ['value' => $value, 'group' => $group]
        );
    }
}
