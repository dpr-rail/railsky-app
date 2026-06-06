<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * BÜV Ne – Bahnübergang Stammdaten
 *
 * Module: Infrastructure | Feature: inf_level_crossing
 */
class InfLevelCrossing extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inf_level_crossings';

    protected $fillable = [
        'inf_line_id',
        'inf_element_id',
        'bu_number',
        'sort_order',
        'is_private_way',
        'designation',
        'km_position',
        'km_ldb',
        'km_rdb',
        'crossing_angle_deg',
        'veue_ri_kmh',
        'veue_geri_kmh',
        'is_in_braking_distance',
        'blocking_distance_ldb_m',
        'blocking_distance_rdb_m',
        'grade_ldb_pct',
        'grade_rdb_pct',
        'visibility_reason',
        'vehicle_traffic_k',
        'traffic_load_category',
        'ebo_par11_relevant',
        'photo_1_path',
        'photo_2_path',
        'photo_3_path',
        'photo_4_path',
        'site_plan_path',
        'last_inspection_date',
        'last_inspector',
        'last_inspection_findings',
        'last_inspection_measures',
        'remarks',
        'notes',
        'is_active',
        'braking_table_m',
    ];

    protected $casts = [
        'km_position' => 'decimal:3',
        'km_ldb' => 'decimal:3',
        'km_rdb' => 'decimal:3',
        'crossing_angle_deg' => 'decimal:1',
        'is_private_way' => 'boolean',
        'is_in_braking_distance' => 'boolean',
        'ebo_par11_relevant' => 'boolean',
        'is_active' => 'boolean',
        'blocking_distance_ldb_m' => 'decimal:1',
        'blocking_distance_rdb_m' => 'decimal:1',
        'grade_ldb_pct' => 'decimal:1',
        'grade_rdb_pct' => 'decimal:1',
        'vehicle_traffic_k' => 'decimal:1',
        'last_inspection_date' => 'date',
    ];

    // Road type constants (values stored on InfElement attribute 'road_type')
    const ROAD_TYPE_WIRTSCHAFTSWEG_OEFFENTLICH = 'wirtschaftsweg_oeffentlich';

    const ROAD_TYPE_WIRTSCHAFTSWEG_PRIVAT = 'wirtschaftsweg_privat';

    const ROAD_TYPE_KREISSTRASSE = 'kreisstrasse';

    const ROAD_TYPE_LANDESSTRASSE = 'landesstrasse';

    const ROAD_TYPE_BUNDESSTRASSE = 'bundesstrasse';

    const ROAD_TYPE_GEMEINDESTRASSE = 'gemeindestrasse';

    const ROAD_TYPE_FUSSWEG = 'fussweg';

    const ROAD_TYPE_PRIVATWEG = 'privatweg';

    const ROAD_TYPE_FELDWEG = 'feldweg';

    const ROAD_TYPE_SONSTIGER = 'sonstiger';

    // Technical security constants (values stored on InfElement attribute 'technical_security')
    const SECURITY_NTG = 'ntg';

    const SECURITY_LZG = 'lzg';

    const SECURITY_HALBSCHRANKEN = 'halbschranken';

    const SECURITY_SCHRANKEN = 'schranken';

    const SECURITY_BESETZT = 'besetzt';

    const SECURITY_SONSTIGE = 'sonstige';

    /** Reads road_type from the linked InfElement's EAV attribute, falls back to direct column. */
    public function getRoadTypeAttribute(): ?string
    {
        return $this->element?->getElementAttribute('road_type')
            ?? $this->attributes['road_type']
            ?? null;
    }

    /** Reads technical_security from the linked InfElement's EAV attribute, falls back to direct column. */
    public function getTechnicalSecurityAttribute(): ?string
    {
        return $this->element?->getElementAttribute('technical_security')
            ?? $this->attributes['technical_security']
            ?? 'ntg';
    }

    /** Calculation path derived from road_type on the linked element. */
    public function getCalculationTypeAttribute(): string
    {
        $roadType = $this->road_type;

        if ($roadType === self::ROAD_TYPE_FUSSWEG) {
            return 'fussweg';
        }
        if (in_array($roadType, [
            self::ROAD_TYPE_PRIVATWEG,
            self::ROAD_TYPE_FELDWEG,
            self::ROAD_TYPE_WIRTSCHAFTSWEG_PRIVAT,
        ])) {
            return 'privatweg';
        }

        return 'strasse';
    }

    public function getDisplayNameAttribute(): string
    {
        $parts = [];
        if ($this->bu_number) {
            $parts[] = 'BÜ '.$this->bu_number;
        }
        if ($this->designation) {
            $parts[] = $this->designation;
        }
        if (empty($parts)) {
            $parts[] = 'BÜ km '.number_format($this->km_position, 3, ',', '.');
        }

        return implode(' – ', $parts);
    }

    public function getKmFormattedAttribute(): string
    {
        return 'km '.number_format((float) $this->km_position, 3, ',', '.');
    }

    /** Returns true if grades exceed 7% on either side (triggers grade surcharge) */
    public function hasGradeSurcharge(): bool
    {
        return (abs($this->grade_ldb_pct ?? 0) > 7)
            || (abs($this->grade_rdb_pct ?? 0) > 7);
    }

    // ─── Relationships ──────────────────────────────────────────────────

    public function line(): BelongsTo
    {
        return $this->belongsTo(InfLine::class, 'inf_line_id');
    }

    public function element(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'inf_element_id');
    }

    public function sightMeasurements(): HasMany
    {
        return $this->hasMany(InfLevelCrossingSightMeasurement::class)
            ->orderBy('quadrant')
            ->orderBy('row_index');
    }

    public function sightResults(): HasMany
    {
        return $this->hasMany(InfLevelCrossingSightResult::class);
    }

    public function sightResultRi(): ?InfLevelCrossingSightResult
    {
        return $this->sightResults()->where('direction', 'ri')->first();
    }

    public function sightResultGeri(): ?InfLevelCrossingSightResult
    {
        return $this->sightResults()->where('direction', 'geri')->first();
    }

    public function signs(): HasMany
    {
        return $this->hasMany(InfLevelCrossingSign::class);
    }

    public function trafficCounts(): HasMany
    {
        return $this->hasMany(InfLevelCrossingTrafficCount::class)
            ->orderBy('count_day');
    }

    public function logEntries(): HasMany
    {
        return $this->hasMany(InfLevelCrossingLogEntry::class)
            ->orderByDesc('event_at');
    }

    // ─── Scopes ──────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForLine($query, int $lineId)
    {
        return $query->where('inf_line_id', $lineId)->orderBy('km_position');
    }

    // ─── Helper methods ───────────────────────────────────────────────────

    /** Mittlerer K-Wert aus allen drei Zähltagen */
    public function calculateAverageKValue(): ?float
    {
        $kValues = $this->trafficCounts()
            ->whereNotNull('k_daily')
            ->pluck('k_daily')
            ->map(fn ($v) => (float) $v)
            ->values();

        if ($kValues->isEmpty()) {
            return null;
        }

        return round($kValues->sum() / $kValues->count(), 1);
    }

    /** Ampel-Status für einen einzelnen Quadranten – verwendet Row-Status aus Measurement-Modell */
    public function getSightStatusForQuadrant(string $quadrant): string
    {
        $rows = $this->sightMeasurements()->where('quadrant', $quadrant)->get();

        if ($rows->isEmpty()) {
            return 'gray';
        }

        // Schlechtester Status über alle Zeilen bestimmen (gray < green < yellow < red)
        $rank = ['gray' => 0, 'green' => 1, 'yellow' => 2, 'red' => 3];
        $worst = 'gray';
        foreach ($rows as $row) {
            $s = $row->sight_status;
            if (($rank[$s] ?? 0) > ($rank[$worst] ?? 0)) {
                $worst = $s;
            }
        }

        return $worst;
    }

    /** Verzeichnis-Anzeige Istsicht/Sollsicht je Quadrant */
    public function getSightDisplayForQuadrant(string $quadrant): string
    {
        $rows = $this->sightMeasurements()->where('quadrant', $quadrant)->get();

        $istMin = $rows->min('sa_ist_current_m');
        $sollMax = $rows->max('sa_soll_m');

        if ($istMin === null && $sollMax === null) {
            return '–';
        }

        $ist = $istMin !== null ? number_format((float) $istMin, 0) : '?';
        $soll = $sollMax !== null ? number_format((float) $sollMax, 0) : '?';

        return $ist.'-'.$soll;
    }

    /**
     * Returns sight cell value for the official Nachweisung table.
     *
     * Each cell corresponds to a measurement row with matching quadrant and ia_m (la) value.
     * If sa_ist >= sa_soll (or no data): returns only formatted sa_soll.
     * If sa_ist < sa_soll: returns "sa_soll / sa_ist" (deficit shown).
     *
     * @param  string  $quadrant  'I'|'II'|'III'|'IV'
     * @param  float  $ia  la value (4, 6, 16, 22, 41)
     */
    public function getSightCellValue(string $quadrant, float $ia): string
    {
        // Find measurement by quadrant + ia_m (use pre-loaded collection if available)
        $measurement = $this->sightMeasurements
            ->where('quadrant', $quadrant)
            ->first(fn ($m) => abs((float) $m->ia_m - $ia) < 0.5);

        if (! $measurement) {
            return '–';
        }

        $saSoll = $measurement->sa_soll_m !== null ? (float) $measurement->sa_soll_m : null;
        $saIst = $measurement->sa_ist_current_m !== null ? (float) $measurement->sa_ist_current_m : null;

        // No soll calculated yet but ist measured: show ist value
        if ($saSoll === null) {
            return $saIst !== null ? number_format($saIst, 0) : '–';
        }

        if ($saIst !== null && $saIst >= $saSoll) {
            return number_format($saSoll, 0);
        }

        if ($saIst !== null) {
            return number_format($saSoll, 0)."\n".number_format($saIst, 0);
        }

        return number_format($saSoll, 0);
    }

    /**
     * Returns the sight cell status for the Nachweisung (green/yellow/red/gray).
     *
     * Used for cell background coloring in the official table.
     */
    public function getSightCellStatus(string $quadrant, float $ia): string
    {
        $measurement = $this->sightMeasurements
            ->where('quadrant', $quadrant)
            ->first(fn ($m) => abs((float) $m->ia_m - $ia) < 0.5);

        if (! $measurement) {
            return 'gray';
        }

        // If no soll calculated yet but ist is present: show yellow (data present, no comparison done)
        if ($measurement->sa_soll_m === null && $measurement->sa_ist_current_m !== null) {
            return 'yellow';
        }

        return $measurement->sight_status;
    }

    /** Returns the sight result for a given direction ('ri' or 'geri'). */
    public function getSightResultByDirection(string $direction): ?InfLevelCrossingSightResult
    {
        return $this->sightResults->firstWhere('direction', $direction);
    }

    /** Returns the sign record for a given sign_type, or null if not present. */
    public function getSignByType(string $type): ?InfLevelCrossingSign
    {
        return $this->signs->firstWhere('sign_type', $type);
    }

    /**
     * Renumber all BÜ of a line sequentially by km_position (1 = lowest km).
     * Called by InfLevelCrossingObserver on saved/deleted/restored.
     */
    public static function renumberForLine(int $lineId): void
    {
        $crossings = self::where('inf_line_id', $lineId)
            ->orderBy('km_position')
            ->get();

        foreach ($crossings as $index => $crossing) {
            $crossing->updateQuietly(['bu_number' => $index + 1]);
        }
    }

    /** Ampel-Status gesamt (schlechtester Quadrant-Status) */
    public function getSightStatusAttribute(): string
    {
        $rank = ['gray' => 0, 'green' => 1, 'yellow' => 2, 'red' => 3];
        $worst = 'gray';
        foreach (['I', 'II', 'III', 'IV'] as $q) {
            $s = $this->getSightStatusForQuadrant($q);
            if (($rank[$s] ?? 0) > ($rank[$worst] ?? 0)) {
                $worst = $s;
            }
        }

        return $worst;
    }
}
