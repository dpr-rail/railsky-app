<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Vehicle Type Model — Physics parameters for Fahrzeitrechnung.
 * Infrastructure module, feature: inf_timetable_management.
 */
class InfVehicleType extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inf_vehicle_types';

    protected $fillable = [
        'code',
        'name',
        'name_de',
        'manufacturer',
        'vehicle_category',
        'mass_t',
        'rotating_mass_factor_percent',
        'max_speed_kmh',
        'power_kw',
        'davis_a',
        'davis_b',
        'davis_c',
        'service_brake_deceleration_mss',
        'emergency_brake_deceleration_mss',
        'traction_curve_data',
        'notes',
        'is_active',
        'source',
    ];

    protected $casts = [
        'mass_t' => 'float',
        'rotating_mass_factor_percent' => 'float',
        'max_speed_kmh' => 'integer',
        'power_kw' => 'integer',
        'davis_a' => 'float',
        'davis_b' => 'float',
        'davis_c' => 'float',
        'service_brake_deceleration_mss' => 'float',
        'emergency_brake_deceleration_mss' => 'float',
        'traction_curve_data' => 'array',
        'is_active' => 'boolean',
    ];

    public function getDisplayNameAttribute(): string
    {
        return app()->getLocale() === 'de' && $this->name_de
            ? $this->name_de
            : $this->name;
    }

    /**
     * Get traction force [kN] at a given speed using linear interpolation of the traction curve.
     * Clamped by power limit if power_kw is set.
     *
     * @param  float  $v_kmh  Speed in km/h
     */
    public function getTractionForceKn(float $v_kmh): float
    {
        $curve = $this->traction_curve_data;

        if (empty($curve) || count($curve) < 2) {
            // No curve: approximate from power and max speed
            if ($this->power_kw && $v_kmh > 0) {
                return ($this->power_kw * 3.6) / $v_kmh;
            }

            return 0.0;
        }

        // Sort by speed ascending
        usort($curve, fn ($a, $b) => $a['v_kmh'] <=> $b['v_kmh']);

        // Below first point: return max effort
        if ($v_kmh <= $curve[0]['v_kmh']) {
            return (float) $curve[0]['f_kn'];
        }

        // Above last point: hold last value (constant speed range)
        $last = end($curve);
        if ($v_kmh >= $last['v_kmh']) {
            return (float) $last['f_kn'];
        }

        // Linear interpolation
        foreach ($curve as $i => $point) {
            if ($i === 0) {
                continue;
            }

            $prev = $curve[$i - 1];

            if ($v_kmh >= $prev['v_kmh'] && $v_kmh <= $point['v_kmh']) {
                $ratio = ($v_kmh - $prev['v_kmh']) / ($point['v_kmh'] - $prev['v_kmh']);

                $interpolated = $prev['f_kn'] + $ratio * ($point['f_kn'] - $prev['f_kn']);

                // Apply power limit: P = F × v  →  F_max = P / v (converting km/h to m/s)
                if ($this->power_kw && $v_kmh > 0) {
                    $powerLimitKn = ($this->power_kw * 3.6) / $v_kmh;
                    $interpolated = min($interpolated, $powerLimitKn);
                }

                return max(0.0, $interpolated);
            }
        }

        return 0.0;
    }

    /**
     * Get Davis rolling resistance [kN] at a given speed.
     * Formula: W = A + B*v + C*v²  [v in km/h]
     */
    public function getDavisResistanceKn(float $v_kmh): float
    {
        return $this->davis_a
            + $this->davis_b * $v_kmh
            + $this->davis_c * $v_kmh * $v_kmh;
    }

    /**
     * Get effective mass in kg including rotational inertia supplement (Drehmassenzuschlag).
     */
    public function getEffectiveMassKg(): float
    {
        return $this->mass_t * (1 + $this->rotating_mass_factor_percent / 100) * 1000;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
