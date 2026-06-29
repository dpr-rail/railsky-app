<?php

namespace App\Services;

use App\Models\InfElement;
use App\Models\InfLine;
use App\Models\InfVehicleType;
use Carbon\Carbon;

/**
 * Orchestrates travel time calculation (Fahrzeitrechnung).
 * Extracts infrastructure profiles, runs physics simulation, returns results for display.
 * No database persistence of results — calculation is synchronous and stateless.
 */
class InfFahrzeitberechnungService
{
    public function __construct(
        private readonly InfStreckenprofilService $profilService,
        private readonly InfPhysicsEngineService $physicsEngine,
    ) {}

    /**
     * Calculate travel times for a route segment.
     *
     * Returns trace, mrsp, gradient, curves, segments, and summary arrays.
     * $direction: 'ascending'|'descending'
     */
    public function calculate(
        InfLine $line,
        string $direction,
        float $km_from,
        float $km_to,
        InfVehicleType $vehicle,
        float $allowancePercent = 3.0,
        int $engineeringAllowanceS = 0,
        bool $includeRestrictions = true,
        ?Carbon $date = null
    ): array {
        $date ??= Carbon::today();

        // 1. Extract infrastructure profiles
        $gradients = $this->profilService->buildGradientProfile($line, $direction);
        $curves = $this->profilService->buildCurveProfile($line);
        $permanentSpeeds = $this->profilService->buildPermanentSpeedProfile($line, $direction, $vehicle->max_speed_kmh);
        $laRestrictions = $includeRestrictions ? $this->profilService->buildLaProfile($line, $direction, $date) : [];
        $elevation = $this->profilService->buildElevationFromGradients($gradients);
        $speedElements = $this->profilService->buildSpeedElements($line, $direction, min($km_from, $km_to), max($km_from, $km_to));
        $mrsp = $this->profilService->buildMrsp($line, $direction, $vehicle->max_speed_kmh, $date, $includeRestrictions);

        // If MRSP is empty (no speed data in infrastructure), use vehicle max
        if (empty($mrsp)) {
            $mrsp = [['km' => $km_from, 'speed_kmh' => $vehicle->max_speed_kmh]];
        }

        // 2. Run physics simulation
        $trace = $this->physicsEngine->simulate(
            $vehicle,
            $mrsp,
            $gradients,
            $curves,
            $km_from,
            $km_to,
            $direction
        );

        // 3. Extract total time from trace
        $totalNetS = empty($trace) ? 0.0 : (float) end($trace)['time_s'];

        // 4. Build segment from single route (from → to)
        // For multi-stop integration (Phase 2), this can be extended per operational point
        $totalMin = $this->applyAllowances($totalNetS, $allowancePercent, $engineeringAllowanceS);

        $segments = [
            [
                'from_km' => $km_from,
                'to_km' => $km_to,
                'net_s' => round($totalNetS, 1),
                'net_min' => (int) ceil($totalNetS / 60.0),
                'total_min' => $totalMin,
            ],
        ];

        // 5. Max speed achieved
        $maxSpeedKmh = empty($trace) ? 0 : max(array_column($trace, 'v_kmh'));

        return [
            'trace' => $trace,
            'mrsp' => $mrsp,
            'permanent_speeds' => $permanentSpeeds,
            'la_restrictions' => $laRestrictions,
            'elevation' => $elevation,
            'gradient' => $gradients,
            'curves' => $curves,
            'km_from' => $km_from,
            'km_to' => $km_to,
            'speed_elements' => $speedElements,
            'segments' => $segments,
            'summary' => [
                'total_distance_km' => round(abs($km_to - $km_from), 3),
                'total_net_min' => (int) ceil($totalNetS / 60.0),
                'total_min' => $totalMin,
                'max_speed_kmh' => round($maxSpeedKmh, 1),
                'simulated_at' => now()->toIso8601String(),
            ],
        ];
    }

    /**
     * Apply Regelzeitbeigabe (standard allowance) and engineering allowance.
     * Returns total travel time in whole minutes (rounded up).
     */
    public function applyAllowances(float $netSeconds, float $allowancePercent, int $engineeringAllowanceS): int
    {
        $withAllowance = $netSeconds * (1 + $allowancePercent / 100.0) + $engineeringAllowanceS;

        return (int) ceil($withAllowance / 60.0);
    }

    /**
     * Build chart data suitable for Plotly.js from a calculation result.
     * Downsamples the trace to at most $maxPoints for browser performance.
     * Returns: trace [{km, v_kmh}], mrsp [{km, speed_kmh}], gradient [{km, permille, km_end}].
     */
    public function buildChartData(array $result, int $maxPoints = 1000): array
    {
        $trace = $result['trace'] ?? [];
        $mrsp = $result['mrsp'] ?? [];
        $gradient = $result['gradient'] ?? [];
        $kmFrom = $result['km_from'] ?? null;
        $kmTo = $result['km_to'] ?? null;

        // Downsample trace
        $sampledTrace = $this->downsample($trace, $maxPoints);

        // Clip helpers — for the section km range
        $kmMin = ($kmFrom !== null && $kmTo !== null) ? min($kmFrom, $kmTo) : null;
        $kmMax = ($kmFrom !== null && $kmTo !== null) ? max($kmFrom, $kmTo) : null;

        // permanent_speeds clipping is done below after $descending is computed.
        $permSpeeds = $result['permanent_speeds'] ?? [];

        // Clip La restrictions — keep only those overlapping the section, clip endpoints
        $laRestrictions = $result['la_restrictions'] ?? [];
        if ($kmMin !== null) {
            $laRestrictions = array_values(array_filter(
                $laRestrictions,
                fn ($r) => $r['km_from'] < $kmMax && $r['km_to'] > $kmMin
            ));
            $laRestrictions = array_map(fn ($r) => [
                'km_from' => max($r['km_from'], $kmMin),
                'km_to' => min($r['km_to'], $kmMax),
                'speed_kmh' => $r['speed_kmh'],
            ], $laRestrictions);
        }

        // Clip gradient segments — keep only those overlapping the section
        if ($kmMin !== null) {
            $gradient = array_values(array_filter(
                $gradient,
                fn ($s) => $s['km_start'] < $kmMax && $s['km_end'] > $kmMin
            ));
            $gradient = array_map(fn ($s) => array_merge($s, [
                'km_start' => max($s['km_start'], $kmMin),
                'km_end' => min($s['km_end'], $kmMax),
            ]), $gradient);
        }

        // Clip elevation points to section range
        $elevation = $result['elevation'] ?? [];
        if ($kmMin !== null) {
            $elevation = array_values(array_filter(
                $elevation,
                fn ($p) => $p['km'] >= $kmMin && $p['km'] <= $kmMax
            ));
        }

        $descending = $kmFrom !== null && $kmTo !== null && $kmFrom > $kmTo;

        // Re-clip permanent speeds with direction-aware logic (after $descending is known).
        // Previous clipping above only handled ascending correctly.
        if ($kmMin !== null) {
            // Normalize to geographic ascending order for analysis
            $geoSorted = $permSpeeds;
            usort($geoSorted, fn ($a, $b) => $a['km'] <=> $b['km']);

            // Clip to [kmMin, kmMax]
            $filtered = array_values(array_filter($geoSorted, fn ($p) => $p['km'] >= $kmMin && $p['km'] <= $kmMax));

            // Speed applicable at kmMin: last change at km ≤ kmMin (= ascending start / descending end)
            $speedAtKmMin = null;
            foreach ($geoSorted as $p) {
                if ($p['km'] <= $kmMin) {
                    $speedAtKmMin = $p['speed_kmh'];
                } else {
                    break;
                }
            }

            // Speed applicable at kmMax from above: first change at km > kmMax in geographic ascending order.
            // For descending: this is the last speed change passed before reaching the route start at kmMax.
            $speedAboveKmMax = null;
            foreach ($geoSorted as $p) {
                if ($p['km'] > $kmMax) {
                    $speedAboveKmMax = $p['speed_kmh'];
                    break;
                }
            }

            if (! $descending) {
                // Ascending: route starts at kmMin, ends at kmMax
                // Start: synthetic at kmMin from last change below kmMin
                if ($speedAtKmMin !== null && (empty($filtered) || $filtered[0]['km'] > $kmMin)) {
                    array_unshift($filtered, ['km' => $kmMin, 'speed_kmh' => $speedAtKmMin]);
                }
                // End: extend last in-range change to kmMax so the step covers the full route
                if (! empty($filtered) && end($filtered)['km'] < $kmMax) {
                    $filtered[] = ['km' => $kmMax, 'speed_kmh' => end($filtered)['speed_kmh']];
                }
            } else {
                // Descending: route starts at kmMax (geographically high), ends at kmMin
                // Start: synthetic at kmMax from nearest change above kmMax (or extend last in-range)
                $startSpeed = $speedAboveKmMax ?? (! empty($filtered) ? end($filtered)['speed_kmh'] : null);
                if ($startSpeed !== null && (empty($filtered) || end($filtered)['km'] < $kmMax)) {
                    $filtered[] = ['km' => $kmMax, 'speed_kmh' => $startSpeed];
                }
                // End: extend first (lowest km) in-range change to kmMin so the step covers the full route
                if (! empty($filtered) && $filtered[0]['km'] > $kmMin) {
                    array_unshift($filtered, ['km' => $kmMin, 'speed_kmh' => $filtered[0]['speed_kmh']]);
                }
            }

            $permSpeeds = $filtered; // ascending km order; array_reverse for descending below
        }

        // Descending direction: reverse all ascending-ordered arrays so they match the reversed x-axis.
        // Gradient sign is also inverted (uphill ascending = downhill descending).
        if ($descending) {
            $permSpeeds = array_reverse($permSpeeds);
            $elevation = array_reverse($elevation);
            $gradient = array_map(
                fn ($s) => array_merge($s, ['gradient_permille' => -$s['gradient_permille']]),
                array_reverse($gradient)
            );
        }

        return [
            'trace' => array_values(array_map(fn ($p) => [
                'km' => $p['km'],
                'v_kmh' => $p['v_kmh'],
                'phase' => $p['phase'],
            ], $sampledTrace)),
            'mrsp' => array_values(array_map(fn ($p) => [
                'km' => $p['km'],
                'speed_kmh' => $p['speed_kmh'],
            ], $mrsp)),
            'permanent_speeds' => array_values(array_map(fn ($p) => [
                'km' => $p['km'],
                'speed_kmh' => $p['speed_kmh'],
            ], $permSpeeds)),
            'la_restrictions' => array_values(array_map(fn ($r) => [
                'km_from' => $r['km_from'],
                'km_to' => $r['km_to'],
                'speed_kmh' => $r['speed_kmh'],
            ], $laRestrictions)),
            'gradient' => array_values(array_map(fn ($s) => [
                'km' => $s['km_start'],
                'km_end' => $s['km_end'],
                'permille' => $s['gradient_permille'],
            ], $gradient)),
            'elevation' => array_values(array_map(fn ($p) => [
                'km' => $p['km'],
                'elevation_m' => $p['elevation_m'],
            ], $elevation)),
            'km_from' => $kmFrom,
            'km_to' => $kmTo,
        ];
    }

    /**
     * Build a human-readable segment table for display.
     * Returns [{from_label, to_label, distance_km, net_min, allowance_min, total_min}].
     */
    public function buildSegmentTable(array $result, ?InfElement $fromElement = null, ?InfElement $toElement = null): array
    {
        $rows = [];

        foreach ($result['segments'] as $seg) {
            $allowanceMin = $seg['total_min'] - $seg['net_min'];
            $rows[] = [
                'from_label' => $fromElement ? $fromElement->name : number_format($seg['from_km'], 3).' km',
                'to_label' => $toElement ? $toElement->name : number_format($seg['to_km'], 3).' km',
                'distance_km' => round(abs($seg['to_km'] - $seg['from_km']), 3),
                'net_min' => $seg['net_min'],
                'allowance_min' => max(0, $allowanceMin),
                'total_min' => $seg['total_min'],
            ];
        }

        return $rows;
    }

    /**
     * Downsample an array to at most $maxPoints while keeping first and last.
     */
    private function downsample(array $items, int $maxPoints): array
    {
        $count = count($items);

        if ($count <= $maxPoints) {
            return $items;
        }

        $step = (int) ceil($count / $maxPoints);
        $result = [];

        for ($i = 0; $i < $count; $i += $step) {
            $result[] = $items[$i];
        }

        // Always include last point
        $lastItem = end($items);
        if (end($result) !== $lastItem) {
            $result[] = $lastItem;
        }

        return $result;
    }
}
