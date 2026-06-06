<?php

namespace App\Services;

use App\Models\InfInspectionChecklist;
use App\Models\InfInspectionCycle;
use App\Models\InfInspectionExecution;
use Illuminate\Support\Facades\Log;

/**
 * Service to auto-generate inspection executions for infrastructure elements.
 *
 * Window-based logic:
 * - Determines the cycle start date for each element
 * - For each event in the cycle, calculates concrete window dates:
 *   window_start_date = cycle_start + window_start_month
 *   window_end_date   = cycle_start + window_end_month
 * - Generates executions for events whose window is approaching (within warning_days_before)
 * - planned_date is set to the midpoint of the window (for sorting/display)
 */
class InfInspectionGeneratorService
{
    /**
     * Generate due inspections for all active cycles.
     *
     * @return array{generated: int, skipped: int}
     */
    public function generateDueInspections(): array
    {
        $generated = 0;
        $skipped = 0;

        $cycles = InfInspectionCycle::active()
            ->with(['events', 'elementType'])
            ->get();

        foreach ($cycles as $cycle) {
            $result = $this->generateForCycle($cycle);
            $generated += $result['generated'];
            $skipped += $result['skipped'];
        }

        Log::info('Inspection generation complete', [
            'generated' => $generated,
            'skipped' => $skipped,
        ]);

        return ['generated' => $generated, 'skipped' => $skipped];
    }

    /**
     * Generate inspection executions for all elements in a cycle.
     *
     * Generates all events whose window is within the warning period.
     *
     * @return array{generated: int, skipped: int}
     */
    public function generateForCycle(InfInspectionCycle $cycle): array
    {
        $generated = 0;
        $skipped = 0;

        if ($cycle->events->isEmpty()) {
            return ['generated' => $generated, 'skipped' => $skipped];
        }

        $checklist = InfInspectionChecklist::where('element_type_id', $cycle->element_type_id)
            ->active()
            ->orderBy('sort_order')
            ->first();

        $elements = $cycle->getTargetElements();

        foreach ($elements as $element) {
            $pendingEvents = $cycle->getPendingEventsForElement($element);

            foreach ($pendingEvents as $item) {
                // Only generate if window start is within warning period
                if ($item['window_start_date']->isAfter(now()->addDays($cycle->warning_days_before))) {
                    $skipped++;

                    continue;
                }

                InfInspectionExecution::create([
                    'element_id' => $element->id,
                    'inspection_event_id' => $item['event']->id,
                    'inspection_cycle_id' => $cycle->id,
                    'checklist_id' => $checklist?->id,
                    'planned_date' => $item['planned_date']->toDateString(),
                    'window_start_date' => $item['window_start_date']->toDateString(),
                    'window_end_date' => $item['window_end_date']->toDateString(),
                    'status' => InfInspectionExecution::STATUS_SCHEDULED,
                ]);

                $generated++;
            }
        }

        return ['generated' => $generated, 'skipped' => $skipped];
    }
}
