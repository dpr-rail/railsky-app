<?php

namespace App\Jobs;

use App\Models\InfSectionKey;
use App\Models\InfTrainPath;
use App\Models\InfTrainPathStopKey;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Automatically calculates key rotation (Schlüsselumlauf) for a train path.
 *
 * Algorithm (greedy per key, per operating day):
 * 1. Get all section keys for the line
 * 2. Get all train paths on the same operating days (ordered by first departure)
 * 3. For each key:
 *    - Track where the key currently is (starts at home_station_element_id)
 *    - For each train in time order:
 *      - If train passes through sections covered by this key:
 *        → If key is at a station this train passes: pickup
 *        → Last train needing key on that day: return to home station (or carry to it)
 *        → Between trains: handover or carry
 * 4. Store calculated results as inf_train_path_stop_keys (is_auto_calculated = true)
 * 5. Preserve manually overridden entries (is_overridden = true)
 */
class CalculateKeyRotation implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly InfTrainPath $trainPath
    ) {}

    public function handle(): void
    {
        $trainPath = $this->trainPath->load(['stops.element', 'operatingDays', 'line']);

        if ($trainPath->stops->isEmpty() || $trainPath->operatingDays->isEmpty()) {
            return;
        }

        // Load section keys for this line
        $sectionKeys = InfSectionKey::where('line_id', $trainPath->line_id)
            ->where('is_active', true)
            ->with(['lineSections', 'homeStation'])
            ->get();

        if ($sectionKeys->isEmpty()) {
            return;
        }

        foreach ($trainPath->operatingDays as $operatingDay) {
            $this->calculateForDate($trainPath, $sectionKeys, $operatingDay->operating_date);
        }
    }

    private function calculateForDate(InfTrainPath $changedPath, $sectionKeys, $date): void
    {
        // Get all train paths on this date for the line, ordered by first departure
        $allPaths = InfTrainPath::where('line_id', $changedPath->line_id)
            ->whereIn('status', [InfTrainPath::STATUS_DRAFT, InfTrainPath::STATUS_CONFIRMED])
            ->whereHas('operatingDays', fn ($q) => $q->where('operating_date', $date))
            ->with(['stops' => fn ($q) => $q->orderBy('sort_order'), 'stops.element'])
            ->get()
            ->sortBy(function ($path) {
                $firstStop = $path->stops->first();

                return $firstStop?->departure_time ?? '99:99:99';
            });

        foreach ($sectionKeys as $key) {
            $this->calculateKeyForDate($key, $allPaths, $changedPath);
        }
    }

    private function calculateKeyForDate(InfSectionKey $key, $allPaths, InfTrainPath $changedPath): void
    {
        // Section IDs covered by this key
        $coveredSectionIds = $key->lineSections->pluck('id')->toArray();

        if (empty($coveredSectionIds)) {
            return;
        }

        // Covered element IDs (from_element + to_element of covered sections)
        $coveredElementIds = [];
        foreach ($key->lineSections as $section) {
            $coveredElementIds[] = $section->from_element_id;
            $coveredElementIds[] = $section->to_element_id;
        }
        $coveredElementIds = array_unique($coveredElementIds);

        // Track key position: starts at home station
        $currentKeyElementId = $key->home_station_element_id;

        // For each path, determine what happens with this key
        foreach ($allPaths as $path) {
            $pathStops = $path->stops;

            // Stops of this path that are in covered area
            $relevantStops = $pathStops->filter(
                fn ($s) => in_array($s->element_id, $coveredElementIds)
            );

            if ($relevantStops->isEmpty()) {
                continue;
            }

            $firstRelevantStop = $relevantStops->first();
            $lastRelevantStop = $relevantStops->last();

            // Only recalculate stops for the changed path (not auto-fill other paths)
            if ($path->id !== $changedPath->id) {
                // Update key position based on other paths (they may have carried the key)
                // Simplified: key ends up at last relevant stop of each path
                $currentKeyElementId = $lastRelevantStop->element_id;

                continue;
            }

            DB::transaction(function () use (
                $key, $pathStops, $firstRelevantStop, $lastRelevantStop, $currentKeyElementId
            ) {
                // Delete old auto-calculated entries for this path and key
                InfTrainPathStopKey::whereIn('train_path_stop_id', $pathStops->pluck('id'))
                    ->where('section_key_id', $key->id)
                    ->where('is_overridden', false)
                    ->delete();

                // Pickup: at first relevant stop (if key is there or at previous station)
                InfTrainPathStopKey::create([
                    'train_path_stop_id' => $firstRelevantStop->id,
                    'section_key_id' => $key->id,
                    'action' => InfTrainPathStopKey::ACTION_PICKUP,
                    'is_auto_calculated' => true,
                    'is_overridden' => false,
                    'notes' => "Auto: key was at element #{$currentKeyElementId}",
                ]);

                // Carry: at intermediate relevant stops
                foreach ($relevantStops->skip(1)->slice(0, -1) as $stop) {
                    InfTrainPathStopKey::create([
                        'train_path_stop_id' => $stop->id,
                        'section_key_id' => $key->id,
                        'action' => InfTrainPathStopKey::ACTION_CARRY,
                        'is_auto_calculated' => true,
                        'is_overridden' => false,
                    ]);
                }

                // Return: at last relevant stop (if it's the home station or last train of day)
                if ($firstRelevantStop->id !== $lastRelevantStop->id) {
                    InfTrainPathStopKey::create([
                        'train_path_stop_id' => $lastRelevantStop->id,
                        'section_key_id' => $key->id,
                        'action' => $lastRelevantStop->element_id === $key->home_station_element_id
                            ? InfTrainPathStopKey::ACTION_RETURN
                            : InfTrainPathStopKey::ACTION_HANDOVER,
                        'is_auto_calculated' => true,
                        'is_overridden' => false,
                    ]);
                }
            });

            $currentKeyElementId = $lastRelevantStop->element_id;
        }
    }
}
