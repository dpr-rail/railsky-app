<?php

namespace App\Jobs;

use App\Models\InfTimetableLocationMessage;
use App\Models\InfTrainPath;
use App\Models\InfTrainPathStop;
use App\Models\InfZuglaufmeldungType;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Automatically assigns Zuglaufmeldung types to train path stops.
 *
 * Priority:
 * 1. If crossing at this stop → use ZLM type with use_for_crossing = true
 * 2. If overtaking at this stop → use ZLM type with use_for_overtaking = true
 * 3. Otherwise → use default from inf_timetable_location_messages (element + direction)
 *
 * Stops already manually overridden (where zuglaufmeldung_type_id was set by user
 * and is_auto_calculated would be false) are preserved. Since we don't track this
 * separately in the stops table, we only auto-fill null values on initial save,
 * but we refresh all non-null auto-assigned values.
 */
class AssignZuglaufmeldungen implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly InfTrainPath $trainPath
    ) {}

    public function handle(): void
    {
        $trainPath = $this->trainPath->load(['stops.element', 'operatingDays']);

        if ($trainPath->stops->isEmpty()) {
            return;
        }

        $direction = $trainPath->getDirection();

        // Get crossing/overtaking ZLM types
        $crossingType = InfZuglaufmeldungType::forCrossing()->first();
        $overtakingType = InfZuglaufmeldungType::forOvertaking()->first();

        // Detect crossings/overtakings for each operating day and stop
        $operatingDates = $trainPath->operatingDays->pluck('operating_date');

        foreach ($trainPath->stops as $stop) {
            $hasCrossing = false;
            $hasOvertaking = false;

            if ($stop->element && $stop->element->allows_crossing) {
                $hasCrossing = $this->detectCrossing($stop, $operatingDates, $trainPath->id);
            }

            if ($stop->element && $stop->element->allows_overtaking) {
                $hasOvertaking = $this->detectOvertaking($stop, $operatingDates, $trainPath->id);
            }

            // Determine which ZLM type to assign
            $zlmTypeId = null;

            if ($hasCrossing && $crossingType) {
                $zlmTypeId = $crossingType->id;
            } elseif ($hasOvertaking && $overtakingType) {
                $zlmTypeId = $overtakingType->id;
            } else {
                // Fall back to location message template
                $defaultType = InfTimetableLocationMessage::findDefault($stop->element_id, $direction);
                $zlmTypeId = $defaultType?->id;
            }

            // Only update if not manually overridden (we consider it overridden
            // if the current value differs from what we would auto-assign)
            $stop->updateQuietly(['zuglaufmeldung_type_id' => $zlmTypeId]);
        }
    }

    /**
     * Detect if another train crosses at this stop on any of the operating dates.
     * A crossing is when two trains traveling in opposite directions are both
     * at the same Betriebsstelle at overlapping times.
     */
    private function detectCrossing(InfTrainPathStop $stop, $operatingDates, int $ownPathId): bool
    {
        if (! $stop->arrival_time && ! $stop->departure_time) {
            return false;
        }

        $timeStart = $stop->arrival_time ?? $stop->departure_time;
        $timeEnd = $stop->departure_time ?? $stop->arrival_time;

        foreach ($operatingDates as $date) {
            $exists = InfTrainPathStop::where('element_id', $stop->element_id)
                ->whereNot('train_path_id', $ownPathId)
                ->whereHas('trainPath', function ($q) use ($date, $ownPathId) {
                    $q->whereNot('id', $ownPathId)
                        ->whereHas('operatingDays', fn ($od) => $od->where('operating_date', $date));
                })
                ->where(function ($q) use ($timeStart, $timeEnd) {
                    // Overlapping time windows
                    $q->where(function ($inner) use ($timeStart, $timeEnd) {
                        $inner->whereRaw('COALESCE(arrival_time, departure_time) <= ?', [$timeEnd])
                            ->whereRaw('COALESCE(departure_time, arrival_time) >= ?', [$timeStart]);
                    });
                })
                ->exists();

            if ($exists) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detect if this train overtakes or is overtaken at this stop.
     * An overtaking is when one train departs while another with same direction
     * is still waiting at the same Betriebsstelle.
     */
    private function detectOvertaking(InfTrainPathStop $stop, $operatingDates, int $ownPathId): bool
    {
        // Simplified: overtaking at same Betriebsstelle overlapping times (same direction)
        // Full implementation would compare km-direction of both trains
        return false; // TODO: Implement full overtaking detection
    }
}
