<?php

namespace App\Services;

use App\Models\InfElement;
use App\Models\InfLine;
use App\Models\InfTravelTime;
use App\Models\InfVehicleType;

/**
 * Resolves the travel time (in minutes) between two adjacent operational points on a line,
 * branching on the line's configured travel_time_calculation_method:
 *
 *  - fixed_template: looks up the fixed InfTravelTime template (existing behaviour),
 *    falling back to a hardcoded 5-minute default when no template exists.
 *  - physics_calculation: runs the physics simulation (InfFahrzeitberechnungService) for the
 *    given vehicle, falling back to the fixed_template behaviour when no vehicle or km
 *    positions are available (e.g. a Reservail-imported train path without a vehicle).
 *
 * Reused by the calculate_stops action, the inline Haltetabelle warning, the persisted
 * InfTravelTimeValidationService check, and (indirectly, via InfFahrzeitberechnungService
 * directly) the Bildfahrplan curve rendering.
 */
class InfTravelTimeResolverService
{
    /**
     * Hardcoded fallback when neither a physics calculation nor a matching InfTravelTime
     * template is available. Matches the value historically hardcoded in calculate_stops.
     */
    private const DEFAULT_FALLBACK_MINUTES = 5;

    public function __construct(
        private readonly InfFahrzeitberechnungService $fahrzeitberechnungService,
    ) {}

    public function resolveSegmentMinutes(
        InfLine $line,
        InfElement $from,
        InfElement $to,
        string $direction,
        ?InfVehicleType $vehicle,
    ): int {
        if ($line->usesPhysicsCalculation()
            && $vehicle
            && $from->km_from !== null
            && $to->km_from !== null
        ) {
            $result = $this->fahrzeitberechnungService->calculate(
                $line,
                $direction,
                (float) $from->km_from,
                (float) $to->km_from,
                $vehicle,
                (float) $line->default_allowance_percent,
                (int) $line->default_engineering_allowance_s,
            );

            return (int) $result['summary']['total_min'];
        }

        return $this->resolveFromFixedTemplate($from->id, $to->id);
    }

    /**
     * Whether a call for this line with the given vehicle would fall back to the fixed
     * template (i.e. physics_calculation is selected but no vehicle is available). Used by
     * callers to surface a single warning instead of one per segment.
     */
    public function usesFixedTemplateFallback(InfLine $line, ?InfVehicleType $vehicle): bool
    {
        return $line->usesPhysicsCalculation() && ! $vehicle;
    }

    private function resolveFromFixedTemplate(int $fromElementId, int $toElementId): int
    {
        $tt = InfTravelTime::findBetween($fromElementId, $toElementId)
            ?? InfTravelTime::findBetween($toElementId, $fromElementId);

        return $tt ? $tt->travel_time_minutes : self::DEFAULT_FALLBACK_MINUTES;
    }
}
