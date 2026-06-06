<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Verkehrszählung (Anlage 14 BÜV NE)
 *
 * Ki = (M×0,5 + PKW×1 + LKW×2 + Lkz×3,5) × 1,1
 * K  = (K1 + K2 + K3) / 3
 *
 * Module: Infrastructure | Feature: inf_level_crossing
 */
class InfLevelCrossingTrafficCount extends Model
{
    use HasFactory;

    protected $table = 'inf_level_crossing_traffic_counts';

    protected $fillable = [
        'inf_level_crossing_id',
        'count_day',
        'count_date',
        'weekday',
        'counter_name',
        'hourly_counts',
        'total_motorcycles',
        'total_cars',
        'total_trucks',
        'total_truck_trains',
        'pcu_sum',
        'k_daily',
        'notes',
    ];

    protected $casts = [
        'count_date' => 'date',
        'hourly_counts' => 'array',
        'pcu_sum' => 'decimal:1',
        'k_daily' => 'decimal:1',
    ];

    /** Berechne PCU-Summe und K-Tageswert aus den Fahrzeugsummen */
    public function recalculate(): void
    {
        $m = (int) $this->total_motorcycles;
        $pkw = (int) $this->total_cars;
        $lkw = (int) $this->total_trucks;
        $lkz = (int) $this->total_truck_trains;

        // PKW-Einheiten: M×0,5 + PKW×1 + LKW×2 + Lkz×3,5
        $pcu = ($m * 0.5) + ($pkw * 1.0) + ($lkw * 2.0) + ($lkz * 3.5);

        // K-Wert: pcu × 1,1 (Korrekturfaktor)
        $this->pcu_sum = round($pcu, 1);
        $this->k_daily = round($pcu * 1.1, 1);
    }

    /** Berechne Tagessummen aus stündlichen Zählwerten */
    public function recalculateTotalsFromHourly(): void
    {
        $hourly = $this->hourly_counts ?? [];
        $m = 0;
        $pkw = 0;
        $lkw = 0;
        $lkz = 0;

        foreach ($hourly as $slot) {
            $m += (int) ($slot['motorcycles'] ?? 0);
            $pkw += (int) ($slot['cars'] ?? 0);
            $lkw += (int) ($slot['trucks'] ?? 0);
            $lkz += (int) ($slot['truck_trains'] ?? 0);
        }

        $this->total_motorcycles = $m;
        $this->total_cars = $pkw;
        $this->total_trucks = $lkw;
        $this->total_truck_trains = $lkz;

        $this->recalculate();
    }

    public function levelCrossing(): BelongsTo
    {
        return $this->belongsTo(InfLevelCrossing::class, 'inf_level_crossing_id');
    }

    public function getWeekdayLabelAttribute(): string
    {
        $days = ['', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'];

        return $days[$this->weekday] ?? '';
    }
}
