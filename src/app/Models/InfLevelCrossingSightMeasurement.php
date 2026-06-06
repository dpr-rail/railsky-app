<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sichtflächenmessung je Messpunkt (Anlage 4-1)
 *
 * Module: Infrastructure | Feature: inf_level_crossing
 */
class InfLevelCrossingSightMeasurement extends Model
{
    use HasFactory;

    protected $table = 'inf_level_crossing_sight_measurements';

    protected $fillable = [
        'inf_level_crossing_id',
        'quadrant',
        'row_index',
        'd_m',
        'vst_kmh',
        'ia_m',
        'sa_soll_m',
        'sa_ist_current_m',
        'veue_current_kmh',
        'erforderl_sa_current_m',
        'sa_ist_improved_m',
        'veue_improved_kmh',
        'erforderl_sa_improved_m',
        'calculation_type',
        'measured_at',
    ];

    protected $casts = [
        'd_m' => 'decimal:1',
        'vst_kmh' => 'decimal:1',
        'ia_m' => 'decimal:1',
        'sa_soll_m' => 'decimal:1',
        'sa_ist_current_m' => 'decimal:1',
        'erforderl_sa_current_m' => 'decimal:1',
        'sa_ist_improved_m' => 'decimal:1',
        'erforderl_sa_improved_m' => 'decimal:1',
        'measured_at' => 'date',
    ];

    // Quadrant constants
    // I  = Richtung / rechts der Bahn  (Fahrzeug kommt von rechts, Zug fährt Richtung)
    // II = Richtung / links der Bahn
    // III = Gegenrichtung / rechts der Bahn
    // IV  = Gegenrichtung / links der Bahn
    const QUADRANT_I = 'I';

    const QUADRANT_II = 'II';

    const QUADRANT_III = 'III';

    const QUADRANT_IV = 'IV';

    const CALC_STRASSE = 'strasse';

    const CALC_PRIVATWEG = 'privatweg';

    const CALC_FUSSWEG = 'fussweg';

    public function levelCrossing(): BelongsTo
    {
        return $this->belongsTo(InfLevelCrossing::class, 'inf_level_crossing_id');
    }

    /** Ampel-Status für diese Messreihe – exakt gleiche Logik wie Wizard Schritt 3 */
    public function getSightStatusAttribute(): string
    {
        $saIst = (float) ($this->sa_ist_current_m ?? 0);
        $saSoll = (float) ($this->sa_soll_m ?? 0);

        if ($saIst <= 0 || $saSoll <= 0) {
            return 'gray';
        }

        if ($saIst >= $saSoll) {
            return 'green';
        }

        $saIstImp = (float) ($this->sa_ist_improved_m ?? 0);
        $erfImp = (float) ($this->erforderl_sa_improved_m ?? 0);

        if ($saIstImp > 0 && $erfImp > 0 && $saIstImp >= $erfImp) {
            return 'green';
        }
        if ($saIstImp > 0) {
            return 'yellow';
        }

        return 'red';
    }

    public function getSichtDeficitAttribute(): ?float
    {
        if ($this->sa_ist_current_m === null || $this->sa_soll_m === null) {
            return null;
        }

        return round((float) $this->sa_soll_m - (float) $this->sa_ist_current_m, 1);
    }

    public function scopeForQuadrant($query, string $quadrant)
    {
        return $query->where('quadrant', $quadrant)->orderBy('row_index');
    }
}
