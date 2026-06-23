<?php

namespace App\Services;

use App\Models\InfLine;
use App\Models\InfSpeedRestriction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Extracts gradient profile, MRSP and curve profile from existing EAV infrastructure data.
 * Reuses SpeedChartPdfService::buildSpeedMap() for VzG-based speed data.
 */
class InfStreckenprofilService
{
    public function __construct(
        private readonly SpeedChartPdfService $speedChartService
    ) {}

    /**
     * Build gradient profile for a line.
     * Reads gradient_change elements (type 40) and their EAV attributes.
     *
     * @return array [{km_start, km_end, gradient_permille}] sorted ascending by km_start
     */
    public function buildGradientProfile(InfLine $line, string $direction = 'ascending'): array
    {
        $gradientTypeId = $this->getElementTypeId('gradient_change');

        if (! $gradientTypeId) {
            return [];
        }

        // Load all gradient_change elements on this line with their attribute values
        $elements = DB::table('inf_elements as e')
            ->where('e.line_id', $line->id)
            ->where('e.element_type_id', $gradientTypeId)
            ->where('e.state', 'operational')
            ->whereNull('e.deleted_at')
            ->select('e.id', 'e.km_from')
            ->orderBy('e.km_from')
            ->get();

        if ($elements->isEmpty()) {
            return [];
        }

        $elementIds = $elements->pluck('id');

        // Load gradient_start_permille and length_m attributes for all elements at once
        $attributes = DB::table('inf_element_attribute_values as av')
            ->join('inf_element_type_attributes as a', 'av.attribute_id', '=', 'a.id')
            ->whereIn('av.element_id', $elementIds)
            ->whereIn('a.attribute_code', ['gradient_start_permille', 'length_m'])
            ->select('av.element_id', 'a.attribute_code', 'av.value_decimal')
            ->get()
            ->groupBy('element_id');

        $segments = [];

        foreach ($elements as $element) {
            $attrs = $attributes->get($element->id, collect());
            $gradientPermille = $attrs->firstWhere('attribute_code', 'gradient_start_permille')?->value_decimal;
            $lengthM = $attrs->firstWhere('attribute_code', 'length_m')?->value_decimal;

            if ($gradientPermille === null) {
                continue;
            }

            $kmStart = (float) $element->km_from;
            $kmEnd = $lengthM ? $kmStart + ((float) $lengthM / 1000.0) : $kmStart;

            $segments[] = [
                'km_start' => $kmStart,
                'km_end' => $kmEnd,
                'gradient_permille' => (float) $gradientPermille,
            ];
        }

        return $segments;
    }

    /**
     * Build Most Restrictive Speed Profile (MRSP) for a train path.
     * Combines VzG speed data, active La restrictions and vehicle max speed.
     *
     * @return array [{km, speed_kmh}] sorted in travel direction order
     */
    public function buildMrsp(
        InfLine $line,
        string $direction,
        int $vehicleMaxSpeedKmh,
        ?Carbon $date = null,
        bool $includeRestrictions = true
    ): array {
        $date ??= Carbon::today();

        // Step 1: Get base VzG speed map (reuse existing service)
        $speedMap = $this->speedChartService->buildSpeedMap($line, $direction);

        // Convert to [{km, speed_kmh}] format
        $mrsp = array_map(fn ($entry) => [
            'km' => (float) $entry['km'],
            'speed_kmh' => min((int) $entry['speed'], $vehicleMaxSpeedKmh),
        ], $speedMap);

        // Step 2: Apply La restrictions if requested
        if ($includeRestrictions) {
            $restrictions = InfSpeedRestriction::where('line_id', $line->id)
                ->where('status', InfSpeedRestriction::STATUS_ACTIVE)
                ->where(function ($q) use ($date) {
                    $q->whereNull('valid_from')->orWhere('valid_from', '<=', $date);
                })
                ->where(function ($q) use ($date) {
                    $q->whereNull('valid_to')->orWhere('valid_to', '>=', $date);
                })
                ->whereIn('direction', [$direction, 'both'])
                ->whereNotNull('km_from')
                ->whereNotNull('km_to')
                ->whereNotNull('speed_kmh')
                ->get();

            foreach ($restrictions as $la) {
                $laKmLow = (float) $la->km_from; // geographically lower km
                $laKmHigh = (float) $la->km_to; // geographically higher km
                $laSpeed = min((int) $la->speed_kmh, $vehicleMaxSpeedKmh);

                // For descending travel the train enters the La zone at the higher km.
                $laEntry = $direction === 'ascending' ? $laKmLow : $laKmHigh;
                $laExit = $direction === 'ascending' ? $laKmHigh : $laKmLow;

                $mrsp[] = ['km' => $laEntry, 'speed_kmh' => $laSpeed];
                $mrspSpeedAfter = $this->getMrspSpeedAt($mrsp, $laExit, $direction, $vehicleMaxSpeedKmh);
                $mrsp[] = ['km' => $laExit, 'speed_kmh' => $mrspSpeedAfter];
            }
        }

        // Step 3: Sort by km in travel direction
        usort($mrsp, function ($a, $b) use ($direction) {
            return $direction === 'ascending'
                ? $a['km'] <=> $b['km']
                : $b['km'] <=> $a['km'];
        });

        // Step 4: De-duplicate and ensure minimum speed constraint from vehicle max
        $deduped = [];
        $lastKm = null;

        foreach ($mrsp as $point) {
            if ($lastKm !== null && abs($point['km'] - $lastKm) < 0.001) {
                // Same km: keep the lower speed
                $deduped[count($deduped) - 1]['speed_kmh'] = min(
                    $deduped[count($deduped) - 1]['speed_kmh'],
                    $point['speed_kmh']
                );
            } else {
                $deduped[] = [
                    'km' => $point['km'],
                    'speed_kmh' => min($point['speed_kmh'], $vehicleMaxSpeedKmh),
                ];
                $lastKm = $point['km'];
            }
        }

        return $deduped;
    }

    /**
     * Build permanent speed profile (VzG only, capped at vehicle max).
     * Returns [{km, speed_kmh}] sorted in travel direction — same points as MRSP base without La overlay.
     */
    public function buildPermanentSpeedProfile(InfLine $line, string $direction, int $vehicleMaxSpeedKmh): array
    {
        $speedMap = $this->speedChartService->buildSpeedMap($line, $direction);

        return array_values(array_map(fn ($entry) => [
            'km' => (float) $entry['km'],
            'speed_kmh' => min((int) $entry['speed'], $vehicleMaxSpeedKmh),
        ], $speedMap));
    }

    /**
     * Build La restriction profile (active speed reductions for a date/direction).
     * Returns [{km_from, km_to, speed_kmh}].
     */
    public function buildLaProfile(InfLine $line, string $direction, ?Carbon $date = null): array
    {
        $date ??= Carbon::today();

        $restrictions = InfSpeedRestriction::where('line_id', $line->id)
            ->where('status', InfSpeedRestriction::STATUS_ACTIVE)
            ->where(function ($q) use ($date) {
                $q->whereNull('valid_from')->orWhere('valid_from', '<=', $date);
            })
            ->where(function ($q) use ($date) {
                $q->whereNull('valid_to')->orWhere('valid_to', '>=', $date);
            })
            ->whereIn('direction', [$direction, 'both'])
            ->whereNotNull('km_from')
            ->whereNotNull('km_to')
            ->whereNotNull('speed_kmh')
            ->get();

        return array_values($restrictions->map(fn ($r) => [
            'km_from' => (float) $r->km_from,
            'km_to' => (float) $r->km_to,
            'speed_kmh' => (int) $r->speed_kmh,
        ])->toArray());
    }

    /**
     * Build curve resistance profile for a line.
     * Reads curve_start elements (type 41) with radius_m and length_m attributes.
     *
     * @return array [{km_start, km_end, radius_m}]
     */
    public function buildCurveProfile(InfLine $line): array
    {
        $curveTypeId = $this->getElementTypeId('curve_start');

        if (! $curveTypeId) {
            return [];
        }

        $elements = DB::table('inf_elements as e')
            ->where('e.line_id', $line->id)
            ->where('e.element_type_id', $curveTypeId)
            ->where('e.state', 'operational')
            ->whereNull('e.deleted_at')
            ->select('e.id', 'e.km_from')
            ->orderBy('e.km_from')
            ->get();

        if ($elements->isEmpty()) {
            return [];
        }

        $elementIds = $elements->pluck('id');

        $attributes = DB::table('inf_element_attribute_values as av')
            ->join('inf_element_type_attributes as a', 'av.attribute_id', '=', 'a.id')
            ->whereIn('av.element_id', $elementIds)
            ->whereIn('a.attribute_code', ['radius_m', 'length_m'])
            ->select('av.element_id', 'a.attribute_code', 'av.value_decimal')
            ->get()
            ->groupBy('element_id');

        $segments = [];

        foreach ($elements as $element) {
            $attrs = $attributes->get($element->id, collect());
            $radiusM = $attrs->firstWhere('attribute_code', 'radius_m')?->value_decimal;
            $lengthM = $attrs->firstWhere('attribute_code', 'length_m')?->value_decimal;

            if ($radiusM === null || (float) $radiusM <= 0) {
                continue;
            }

            $kmStart = (float) $element->km_from;
            $kmEnd = $lengthM ? $kmStart + ((float) $lengthM / 1000.0) : $kmStart + 0.1;

            $segments[] = [
                'km_start' => $kmStart,
                'km_end' => $kmEnd,
                'radius_m' => (float) $radiusM,
            ];
        }

        return $segments;
    }

    /**
     * Return the base VzG speed map without La restrictions applied.
     * Used to render permanent speeds separately in charts.
     *
     * @return array [{km, speed_kmh}]
     */
    public function getBaseSpeedMap(InfLine $line, string $direction, int $vehicleMaxSpeedKmh): array
    {
        $speedMap = $this->speedChartService->buildSpeedMap($line, $direction);

        return array_values(array_map(fn ($entry) => [
            'km' => (float) $entry['km'],
            'speed_kmh' => min((int) $entry['speed'], $vehicleMaxSpeedKmh),
        ], $speedMap));
    }

    /**
     * Return active La (temporary speed restrictions) as a flat list for chart rendering.
     *
     * @return array [{km_from, km_to, speed_kmh}]
     */
    public function getActiveRestrictions(
        InfLine $line,
        string $direction,
        int $vehicleMaxSpeedKmh,
        ?Carbon $date = null
    ): array {
        $date ??= Carbon::today();

        return InfSpeedRestriction::where('line_id', $line->id)
            ->where('status', InfSpeedRestriction::STATUS_ACTIVE)
            ->where(function ($q) use ($date) {
                $q->whereNull('valid_from')->orWhere('valid_from', '<=', $date);
            })
            ->where(function ($q) use ($date) {
                $q->whereNull('valid_to')->orWhere('valid_to', '>=', $date);
            })
            ->whereIn('direction', [$direction, 'both'])
            ->whereNotNull('km_from')
            ->whereNotNull('km_to')
            ->whereNotNull('speed_kmh')
            ->orderBy('km_from')
            ->get()
            ->map(fn ($la) => [
                'km_from' => (float) $la->km_from,
                'km_to' => (float) $la->km_to,
                'speed_kmh' => min((int) $la->speed_kmh, $vehicleMaxSpeedKmh),
            ])
            ->values()
            ->toArray();
    }

    /**
     * Return the speed-defining elements within a km section, in travel direction order.
     * Only entries where the speed actually changes are included.
     *
     * @return array [{km, element_name, element_type, speed_kmh, notes}]
     */
    public function buildSpeedElements(InfLine $line, string $direction, float $kmMin, float $kmMax): array
    {
        $rawEntries = $this->speedChartService->generateEntriesForLine($line);

        // Build element_id → human-readable type name map from raw entries
        $typeNameMap = [];
        foreach ($rawEntries as $entry) {
            if (isset($entry['element_id'])) {
                $typeNameMap[$entry['element_id']] = $entry['element_type'];
            }
        }

        $processed = $this->speedChartService->processEntriesForVzg($rawEntries, $direction);

        $result = [];
        foreach ($processed as $row) {
            if (! ($row['speed_changed'] ?? false)) {
                continue;
            }
            $km = (float) ($row['km'] ?? 0);
            if ($km < $kmMin || $km > $kmMax) {
                continue;
            }

            $result[] = [
                'km' => $km,
                'element_name' => $row['element_name'] ?? ($row['element_code'] ?? ''),
                'element_type' => $typeNameMap[$row['element_id'] ?? null] ?? $row['element_type'],
                'speed_kmh' => (int) $row['speed'],
                'notes' => $row['notes'] ?? null,
            ];
        }

        return $result;
    }

    /**
     * Derive elevation profile from gradient segments.
     * Integrates gradient_permille × length_m for each segment; starts at $startElevation (default 0).
     * Works for any line regardless of whether measured elevation data is stored.
     *
     * Input: same array returned by buildGradientProfile() [{km_start, km_end, gradient_permille}]
     * Output: [{km, elevation_m}] one point per segment boundary, sorted ascending by km.
     */
    public function buildElevationFromGradients(array $gradients, float $startElevation = 0.0): array
    {
        if (empty($gradients)) {
            return [];
        }

        // Ensure ascending order (gradient profile is already sorted, but be safe)
        usort($gradients, fn ($a, $b) => $a['km_start'] <=> $b['km_start']);

        $points = [];
        $elevation = $startElevation;

        foreach ($gradients as $seg) {
            $kmStart = (float) $seg['km_start'];
            $kmEnd = (float) $seg['km_end'];
            $permille = (float) $seg['gradient_permille'];
            $lengthM = ($kmEnd - $kmStart) * 1000.0;

            $points[] = ['km' => $kmStart, 'elevation_m' => round($elevation, 2)];

            $elevation += ($permille / 1000.0) * $lengthM;
        }

        // Final endpoint of last segment
        $last = end($gradients);
        $points[] = ['km' => (float) $last['km_end'], 'elevation_m' => round($elevation, 2)];

        return $points;
    }

    /**
     * Get MRSP speed [km/h] at a specific km position.
     * Scans the already-built MRSP array to find the applicable speed.
     */
    public function getMrspSpeedAt(array $mrsp, float $km, string $direction, int $fallback = 100): int
    {
        if (empty($mrsp)) {
            return $fallback;
        }

        $lastSpeed = (int) $mrsp[0]['speed_kmh'];

        foreach ($mrsp as $point) {
            $pointKm = (float) $point['km'];

            if ($direction === 'ascending') {
                if ($pointKm <= $km) {
                    $lastSpeed = (int) $point['speed_kmh'];
                } else {
                    break;
                }
            } else {
                if ($pointKm >= $km) {
                    $lastSpeed = (int) $point['speed_kmh'];
                } else {
                    break;
                }
            }
        }

        return min($lastSpeed, $fallback);
    }

    /**
     * Look up an element type ID by code (cached per request).
     */
    private function getElementTypeId(string $code): ?int
    {
        static $cache = [];

        if (! isset($cache[$code])) {
            $cache[$code] = DB::table('inf_element_types')
                ->where('code', $code)
                ->value('id');
        }

        return $cache[$code];
    }
}
