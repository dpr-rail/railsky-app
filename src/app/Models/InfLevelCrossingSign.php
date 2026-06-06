<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * StVO-Schilder & Warnbaken am BÜ
 *
 * Module: Infrastructure | Feature: inf_level_crossing
 */
class InfLevelCrossingSign extends Model
{
    use HasFactory;

    protected $table = 'inf_level_crossing_signs';

    protected $fillable = [
        'inf_level_crossing_id',
        'sign_type',
        'count_rdb',
        'count_ldb',
        'speed_kmh',
        'description',
    ];

    protected $casts = [
        'count_rdb' => 'integer',
        'count_ldb' => 'integer',
        'speed_kmh' => 'integer',
    ];

    // Sign type constants (StVO-Zeichen / EBO-Zeichen)
    const TYPE_BILD_201 = 'bild_201';        // Andreaskreuz

    const TYPE_BILD_150 = 'bild_150';        // Pfeifen

    const TYPE_BILD_151 = 'bild_151';        // Achtung-Bahn

    const TYPE_BILD_276 = 'bild_276';        // Überholen verboten

    const TYPE_BILD_274 = 'bild_274';        // Zulässige Höchstgeschwindigkeit

    const TYPE_WARNBAKE_1 = 'warnbake_einstr'; // 1-streifige Bake

    const TYPE_WARNBAKE_2 = 'warnbake_zweistr'; // 2-streifige Bake

    const TYPE_WARNBAKE_3 = 'warnbake_dreistr'; // 3-streifige Bake

    const TYPE_SONSTIGE = 'sonstige';

    public static function typeOptions(): array
    {
        return [
            self::TYPE_BILD_201 => 'Bild 201 – Andreaskreuz',
            self::TYPE_BILD_150 => 'Bild 150 – Pfeifzeichen',
            self::TYPE_BILD_151 => 'Bild 151 – Achtung Bahnübergang',
            self::TYPE_BILD_276 => 'Bild 276 – Überholen verboten',
            self::TYPE_BILD_274 => 'Bild 274 – Zulässige Höchstgeschwindigkeit',
            self::TYPE_WARNBAKE_1 => '1-streifige Warnbake',
            self::TYPE_WARNBAKE_2 => '2-streifige Warnbake',
            self::TYPE_WARNBAKE_3 => '3-streifige Warnbake',
            self::TYPE_SONSTIGE => 'Sonstige',
        ];
    }

    public function levelCrossing(): BelongsTo
    {
        return $this->belongsTo(InfLevelCrossing::class, 'inf_level_crossing_id');
    }

    public function getLabelAttribute(): string
    {
        return static::typeOptions()[$this->sign_type] ?? $this->sign_type;
    }
}
