<?php

namespace App\Services;

use App\Models\InfVehicleType;

/**
 * Physics engine for railway travel time calculation (Fahrzeitrechnung).
 * Implements point-mass model with Davis resistance formula.
 * No database access — purely computational, fully unit-testable.
 *
 * Physics conventions (German railway standard):
 *   W_davis    = A + B·v + C·v²              [kN, v in km/h]
 *   W_gradient = mass_t × g × gradient‰/1000 [kN, positive = uphill]
 *   W_curve    = mass_t × g × 6.3/radius_m   [kN, Sauthoff formula]
 *   F_net      = F_traction - W_total         [kN]
 *   a          = F_net×1000 / m_eff           [m/s²]
 *   m_eff      = mass_t × (1+factor%/100) × 1000  [kg]
 */
class InfPhysicsEngineService
{
    private const STEP_M = 5.0;   // Euler integration step [m]
    private const G = 9.81;       // Gravitational acceleration [m/s²]
    private const KMH_TO_MS = 1 / 3.6;
    private const MS_TO_KMH = 3.6;

    /**
     * Curve resistance via Sauthoff formula [kN].
     */
    public function curveResistanceKn(float $mass_t, float $radius_m): float
    {
        if ($radius_m <= 0) {
            return 0.0;
        }

        return $mass_t * self::G * 6.3 / $radius_m;
    }

    /**
     * Gradient resistance [kN]. Positive = uphill resistance, negative = downhill acceleration.
     */
    public function gradientResistanceKn(float $mass_t, float $gradient_permille): float
    {
        return $mass_t * self::G * $gradient_permille / 1000.0;
    }

    /**
     * Minimum braking distance to decelerate from v_current to v_target [m].
     * Both speeds in m/s. Returns 0 if already at or below target.
     */
    public function brakingDistanceM(float $v_current_ms, float $v_target_ms, float $deceleration_mss): float
    {
        if ($v_current_ms <= $v_target_ms || $deceleration_mss <= 0) {
            return 0.0;
        }

        return ($v_current_ms ** 2 - $v_target_ms ** 2) / (2.0 * $deceleration_mss);
    }

    /**
     * Run a full travel time simulation.
     *
     * @param  InfVehicleType  $vehicle
     * @param  array  $mrsp   [{km, speed_kmh}] sorted in travel direction
     * @param  array  $gradients  [{km_start, km_end, gradient_permille}]
     * @param  array  $curves     [{km_start, km_end, radius_m}]
     * @param  float  $km_from    Start position [km]
     * @param  float  $km_to      End position [km]
     * @param  string  $direction 'ascending'|'descending'
     * @return array  Simulation trace: [{distance_m, km, v_kmh, a_mss, f_traction_kn, w_total_kn, time_s, phase}]
     */
    public function simulate(
        InfVehicleType $vehicle,
        array $mrsp,
        array $gradients,
        array $curves,
        float $km_from,
        float $km_to,
        string $direction = 'ascending'
    ): array {
        $trace = [];
        $distanceTotal = abs($km_to - $km_from) * 1000.0; // convert to meters
        $stepM = self::STEP_M;

        $v_ms = 0.0;       // current speed [m/s]
        $time_s = 0.0;     // elapsed time [s]
        $dist_m = 0.0;     // distance travelled [m]

        $effectiveMassKg = $vehicle->getEffectiveMassKg();
        $decelMss = $vehicle->service_brake_deceleration_mss;
        $vehicleMaxMs = $vehicle->max_speed_kmh * self::KMH_TO_MS;

        while ($dist_m < $distanceTotal) {
            $remainingM = $distanceTotal - $dist_m;
            $step = min($stepM, $remainingM);

            // Current km position
            $km = ($direction === 'ascending')
                ? $km_from + $dist_m / 1000.0
                : $km_from - $dist_m / 1000.0;

            // Speed limit at current position (with look-ahead braking)
            $limitMs = $this->getEffectiveSpeedLimitAt($km, $v_ms, $vehicle, $mrsp, $direction, $distanceTotal, $dist_m);
            $limitMs = min($limitMs, $vehicleMaxMs);

            // Resistance forces
            $gradient = $this->getGradientAt($km, $gradients, $direction);
            $radius   = $this->getCurveRadiusAt($km, $curves);
            $wDavis   = $vehicle->getDavisResistanceKn($v_ms * self::MS_TO_KMH);
            $wGrad    = $this->gradientResistanceKn($vehicle->mass_t, $gradient);
            $wCurve   = $radius !== null ? $this->curveResistanceKn($vehicle->mass_t, $radius) : 0.0;
            $wTotal   = $wDavis + $wGrad + $wCurve;

            // Determine phase and traction
            if ($v_ms < $limitMs - 0.1) {
                // Accelerate
                $fTraction = $vehicle->getTractionForceKn(max($v_ms * self::MS_TO_KMH, 0.1));
                $phase = 'accelerate';
            } elseif ($v_ms > $limitMs + 0.1) {
                // Brake
                $fTraction = 0.0;
                $phase = 'brake';
            } else {
                // Cruise: traction = resistance (maintain speed)
                $fTraction = max(0.0, $wTotal);
                $phase = 'cruise';
            }

            $fNet = $fTraction - $wTotal;                          // [kN]
            $a_mss = ($fNet * 1000.0) / $effectiveMassKg;         // [m/s²]

            // For braking: use fixed deceleration instead of traction-based
            if ($phase === 'brake') {
                $a_mss = -$decelMss;
            }

            // Clamp acceleration to avoid super-deceleration
            $a_mss = max(-$decelMss * 1.5, $a_mss);

            // Euler integration over step
            // v² = v₀² + 2·a·s  →  v_new = sqrt(max(0, v²+2a·s))
            $v_new_squared = $v_ms ** 2 + 2.0 * $a_mss * $step;
            $v_new = $v_new_squared > 0 ? sqrt($v_new_squared) : 0.0;

            // Never exceed limit
            $v_new = min($v_new, $limitMs, $vehicleMaxMs);
            $v_new = max(0.0, $v_new);

            // Time for this step (average speed)
            $vAvg = ($v_ms + $v_new) / 2.0;
            $dt = ($vAvg > 0) ? $step / $vAvg : 0.0;

            $trace[] = [
                'distance_m'    => round($dist_m, 1),
                'km'            => round($km, 4),
                'v_kmh'         => round($v_ms * self::MS_TO_KMH, 1),
                'a_mss'         => round($a_mss, 3),
                'f_traction_kn' => round($fTraction, 2),
                'w_total_kn'    => round($wTotal, 2),
                'time_s'        => round($time_s, 1),
                'phase'         => $phase,
            ];

            $dist_m  += $step;
            $time_s  += $dt;
            $v_ms     = $v_new;
        }

        // Final point
        $kmFinal = ($direction === 'ascending') ? $km_to : ($km_from - ($distanceTotal / 1000.0));
        $trace[] = [
            'distance_m'    => round($distanceTotal, 1),
            'km'            => round($kmFinal, 4),
            'v_kmh'         => round($v_ms * self::MS_TO_KMH, 1),
            'a_mss'         => 0.0,
            'f_traction_kn' => 0.0,
            'w_total_kn'    => 0.0,
            'time_s'        => round($time_s, 1),
            'phase'         => 'cruise',
        ];

        return $trace;
    }

    /**
     * Determine the effective speed limit at a km position, considering look-ahead braking.
     * If the next MRSP reduction requires braking that must start before current position, reduce current limit.
     */
    protected function getEffectiveSpeedLimitAt(
        float $km,
        float $v_ms,
        InfVehicleType $vehicle,
        array $mrsp,
        string $direction,
        float $totalDistM,
        float $currentDistM
    ): float {
        $decelMss = $vehicle->service_brake_deceleration_mss;
        $currentLimitMs = $this->getMrspSpeedAtKm($mrsp, $km, $direction) * self::KMH_TO_MS;

        // Scan ahead for speed reductions that require early braking
        foreach ($mrsp as $point) {
            $pointKm = (float) $point['km'];
            $pointSpeedMs = (float) $point['speed_kmh'] * self::KMH_TO_MS;

            // Only consider points ahead of current position
            $isAhead = ($direction === 'ascending')
                ? $pointKm > $km
                : $pointKm < $km;

            if (! $isAhead) {
                continue;
            }

            // Only consider speed reductions
            if ($pointSpeedMs >= $currentLimitMs) {
                continue;
            }

            // Distance to that point
            $distToPointM = abs($pointKm - $km) * 1000.0;

            // Required braking distance from current speed to target speed
            $brakingDistM = $this->brakingDistanceM($v_ms, $pointSpeedMs, $decelMss);

            // If we need to start braking now (or already past braking point)
            if ($brakingDistM >= $distToPointM) {
                // Calculate what speed we should be at to reach target by braking
                // v² = v_target² + 2·a·dist  →  v = sqrt(v_target² + 2·a·dist)
                $targetSpeedMs = sqrt($pointSpeedMs ** 2 + 2.0 * $decelMss * $distToPointM);
                $currentLimitMs = min($currentLimitMs, $targetSpeedMs);
            }
        }

        return max(0.0, $currentLimitMs);
    }

    /**
     * Get MRSP speed [km/h] at a given km position.
     * Uses the last MRSP point at or before the km position.
     */
    protected function getMrspSpeedAtKm(array $mrsp, float $km, string $direction): float
    {
        if (empty($mrsp)) {
            return 0.0;
        }

        $lastSpeed = (float) $mrsp[0]['speed_kmh'];

        foreach ($mrsp as $point) {
            $pointKm = (float) $point['km'];

            if ($direction === 'ascending') {
                if ($pointKm <= $km) {
                    $lastSpeed = (float) $point['speed_kmh'];
                } else {
                    break;
                }
            } else {
                // descending: MRSP is sorted descending by km
                if ($pointKm >= $km) {
                    $lastSpeed = (float) $point['speed_kmh'];
                } else {
                    break;
                }
            }
        }

        return $lastSpeed;
    }

    /**
     * Get gradient [‰] at a given km position.
     * Direction-aware: descending inverts the gradient sign.
     */
    protected function getGradientAt(float $km, array $gradients, string $direction): float
    {
        foreach ($gradients as $seg) {
            $start = (float) $seg['km_start'];
            $end   = (float) $seg['km_end'];

            if ($km >= min($start, $end) && $km <= max($start, $end)) {
                $gradient = (float) $seg['gradient_permille'];

                // For descending direction, invert the gradient
                // (what was uphill going ascending becomes downhill going descending)
                return ($direction === 'descending') ? -$gradient : $gradient;
            }
        }

        return 0.0;
    }

    /**
     * Get curve radius [m] at a given km position, or null if no curve.
     */
    protected function getCurveRadiusAt(float $km, array $curves): ?float
    {
        foreach ($curves as $seg) {
            $start = (float) $seg['km_start'];
            $end   = (float) $seg['km_end'];

            if ($km >= min($start, $end) && $km <= max($start, $end)) {
                $radius = (float) $seg['radius_m'];

                return $radius > 0 ? $radius : null;
            }
        }

        return null;
    }
}
