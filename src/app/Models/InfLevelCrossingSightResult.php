<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ergebnisse je Richtung (VEÜ, Signal-Positionen)
 *
 * Module: Infrastructure | Feature: inf_level_crossing
 */
class InfLevelCrossingSightResult extends Model
{
    use HasFactory;

    protected $table = 'inf_level_crossing_sight_results';

    protected $fillable = [
        'inf_level_crossing_id',
        'direction',
        'veue_current_kmh',
        'lf7_current_km',
        'lf7_current_dist_m',
        'lf6_current_km',
        'lf6_current_speed_kmh',
        'lf7_bue_current_km',
        'bue4_near_current_km',
        'bue4_far_current_km',
        'veue_improved_kmh',
        'lf7_improved_km',
        'lf7_improved_dist_m',
        'lf6_improved_km',
        'lf6_improved_speed_kmh',
        'lf7_bue_improved_km',
        'road_speed_rdb_kmh',
        'road_speed_ldb_kmh',
    ];

    protected $casts = [
        'lf7_current_km' => 'decimal:3',
        'lf6_current_km' => 'decimal:3',
        'lf7_bue_current_km' => 'decimal:3',
        'bue4_near_current_km' => 'decimal:3',
        'bue4_far_current_km' => 'decimal:3',
        'lf7_improved_km' => 'decimal:3',
        'lf6_improved_km' => 'decimal:3',
        'lf7_bue_improved_km' => 'decimal:3',
    ];

    const DIRECTION_RI = 'ri';

    const DIRECTION_GERI = 'geri';

    public function levelCrossing(): BelongsTo
    {
        return $this->belongsTo(InfLevelCrossing::class, 'inf_level_crossing_id');
    }

    /** Formatted Lf7 position string */
    public function getLf7CurrentFormattedAttribute(): string
    {
        if ($this->lf7_current_km === null) {
            return '–';
        }
        $km = number_format((float) $this->lf7_current_km, 3, ',', '.');
        $dist = $this->lf7_current_dist_m ? " ({$this->lf7_current_dist_m} m vor BÜ)" : '';

        return "km {$km}{$dist}";
    }

    /** Formatted Lf6 position string */
    public function getLf6CurrentFormattedAttribute(): string
    {
        if ($this->lf6_current_km === null) {
            return '–';
        }
        $km = number_format((float) $this->lf6_current_km, 3, ',', '.');
        $speed = $this->lf6_current_speed_kmh ? " ({$this->lf6_current_speed_kmh} km/h)" : '';

        return "km {$km}{$speed}";
    }
}
