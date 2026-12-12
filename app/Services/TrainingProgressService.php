<?php

namespace App\Services;

use App\Models\TrainingAssignment;
use App\Models\TrainingAssignmentContentItem;
use App\Models\TrainingAssignmentRouteLocationItem;
use App\Models\TrainingManagerFunctionAssignment;
use Illuminate\Database\Eloquent\Collection;

class TrainingProgressService
{
    /**
     * Calculate overall progress for a training assignment
     */
    public function calculateAssignmentProgress(TrainingAssignment $assignment): array
    {
        $contentProgress = $this->calculateContentProgress($assignment);
        $routeLocationProgress = $this->calculateRouteLocationProgress($assignment);

        $totalRequired = $contentProgress['total_required'] + $routeLocationProgress['total_required'];
        $totalCompleted = $contentProgress['total_completed'] + $routeLocationProgress['total_completed'];

        $overallPercentage = $totalRequired > 0
            ? min(100, (int) (($totalCompleted / $totalRequired) * 100))
            : 100;

        return [
            'overall_percentage' => $overallPercentage,
            'total_required' => $totalRequired,
            'total_completed' => $totalCompleted,
            'content_progress' => $contentProgress,
            'route_location_progress' => $routeLocationProgress,
            'is_completed' => $overallPercentage === 100,
        ];
    }

    /**
     * Calculate progress for content items
     */
    public function calculateContentProgress(TrainingAssignment $assignment): array
    {
        $items = $assignment->contentItems;

        $totalRequired = $items->sum('required_repetitions');
        $totalCompleted = $items->sum('completed_repetitions');

        $percentage = $totalRequired > 0
            ? min(100, (int) (($totalCompleted / $totalRequired) * 100))
            : 100;

        return [
            'total_required' => $totalRequired,
            'total_completed' => $totalCompleted,
            'percentage' => $percentage,
            'items_count' => $items->count(),
            'completed_items_count' => $items->filter(fn ($item) => $item->isCompleted())->count(),
        ];
    }

    /**
     * Calculate progress for route/location items
     */
    public function calculateRouteLocationProgress(TrainingAssignment $assignment): array
    {
        $items = $assignment->routeLocationItems;

        $totalRequired = $items->sum(fn ($item) => $item->totalRequiredSlots());
        $totalCompleted = $items->sum(fn ($item) => $item->totalCompletedSlots());

        $percentage = $totalRequired > 0
            ? min(100, (int) (($totalCompleted / $totalRequired) * 100))
            : 100;

        return [
            'total_required' => $totalRequired,
            'total_completed' => $totalCompleted,
            'percentage' => $percentage,
            'items_count' => $items->count(),
            'completed_items_count' => $items->filter(fn ($item) => $item->isCompleted())->count(),
        ];
    }

    /**
     * Get progress for a specific content item
     */
    public function getContentItemProgress(TrainingAssignmentContentItem $item): array
    {
        return [
            'required' => $item->required_repetitions,
            'completed' => $item->completed_repetitions,
            'remaining' => max(0, $item->required_repetitions - $item->completed_repetitions),
            'percentage' => $item->completionPercentage(),
            'is_completed' => $item->isCompleted(),
        ];
    }

    /**
     * Get progress for a specific route/location item
     */
    public function getRouteLocationItemProgress(TrainingAssignmentRouteLocationItem $item): array
    {
        return [
            'required' => $item->totalRequiredSlots(),
            'completed' => $item->totalCompletedSlots(),
            'remaining' => max(0, $item->totalRequiredSlots() - $item->totalCompletedSlots()),
            'percentage' => $item->completionPercentage(),
            'is_completed' => $item->isCompleted(),
            'completed_outbound' => $item->completed_repetitions_outbound,
            'completed_return' => $item->applies_to_return_trip ? $item->completed_repetitions_return : null,
        ];
    }

    /**
     * Increment completion count for a content item (when learning record is confirmed)
     */
    public function incrementContentItemCompletion(TrainingAssignmentContentItem $item): void
    {
        $item->increment('completed_repetitions');

        // Check if assignment should be auto-completed
        $this->checkAndCompleteAssignment($item->trainingAssignment);
    }

    /**
     * Increment completion count for a route/location item, crediting the direction the
     * confirmed session was actually recorded for. A return-trip session only counts toward
     * the return counter when the item actually requires return-trip tracking; otherwise every
     * session (regardless of the is_return_trip flag) counts as outbound.
     */
    public function incrementRouteLocationItemCompletion(TrainingAssignmentRouteLocationItem $item, bool $isReturnTrip): void
    {
        $column = ($item->applies_to_return_trip && $isReturnTrip)
            ? 'completed_repetitions_return'
            : 'completed_repetitions_outbound';

        $item->increment($column);

        // Check if assignment should be auto-completed
        $this->checkAndCompleteAssignment($item->trainingAssignment);
    }

    /**
     * Check if all items are completed and auto-complete assignment
     */
    protected function checkAndCompleteAssignment(TrainingAssignment $assignment): void
    {
        $progress = $this->calculateAssignmentProgress($assignment);

        if ($progress['is_completed'] && $assignment->status === 'active') {
            $assignment->update([
                'status' => 'completed',
                'actual_completion_date' => now(),
            ]);
        }
    }

    /**
     * Build the route/location progress matrix for the mobile "Baumansicht" screen: one node per
     * Strecke/Ort, grouped by learning unit type, with one column per Abschnitt (or a single "Gesamt"
     * column when the route has no sections). Outbound and return-trip sessions are tracked as two
     * independent slot pools (outbound_slots/return_slots), each sized required_repetitions —
     * return_slots is empty when the item doesn't require return-trip tracking. Slots are filled
     * oldest-first with the matching-direction learning record if one exists.
     */
    public function buildRouteLocationMatrix(TrainingAssignment $assignment): array
    {
        $items = $assignment->routeLocationItems()
            ->with([
                'trainingRoute',
                'trainingRouteSection',
                'trainingLocation',
                'learningUnitType',
                'learningRecords' => fn ($query) => $query->orderBy('created_at'),
            ])
            ->get();

        $nodes = [];

        foreach ($items as $item) {
            $isRoute = $item->training_route_id !== null;
            $nodeKey = $isRoute ? "route_{$item->training_route_id}" : "location_{$item->training_location_id}";

            $nodes[$nodeKey] ??= [
                'key' => $nodeKey,
                'label' => $isRoute ? ($item->trainingRoute->name ?? '') : ($item->trainingLocation->name ?? ''),
                'total_required' => 0,
                'total_completed' => 0,
                'learning_unit_types' => [],
            ];

            $nodes[$nodeKey]['total_required'] += $item->totalRequiredSlots();
            $nodes[$nodeKey]['total_completed'] += $item->totalCompletedSlots();

            $lutId = $item->learning_unit_type_id;
            $nodes[$nodeKey]['learning_unit_types'][$lutId] ??= [
                'learning_unit_type_id' => $lutId,
                'name' => $item->learningUnitType->name ?? '',
                'sections' => [],
            ];

            $outboundRecords = $item->learningRecords->where('is_return_trip', false)->values();
            $returnRecords = $item->learningRecords->where('is_return_trip', true)->values();

            $buildSlots = function ($records) use ($item) {
                $slots = [];
                for ($i = 0; $i < $item->required_repetitions; $i++) {
                    $record = $records->get($i);
                    $slots[] = [
                        'slot_index' => $i,
                        'record' => $record ? [
                            'id' => $record->id,
                            'status' => $record->status,
                            'train_number' => $record->train_number,
                            'trainer_name' => $record->trainer_name,
                            'completed_date' => optional($record->completed_date)->toDateString(),
                            'is_return_trip' => $record->is_return_trip,
                            'rejection_reason' => $record->rejection_reason,
                        ] : null,
                    ];
                }

                return $slots;
            };

            $nodes[$nodeKey]['learning_unit_types'][$lutId]['sections'][] = [
                'assignment_route_location_item_id' => $item->id,
                'section_id' => $item->training_route_section_id,
                'section_name' => $item->trainingRouteSection->name ?? ($isRoute ? 'Gesamt' : null),
                'section_sequence' => $item->trainingRouteSection->sequence ?? 0,
                'required_repetitions' => $item->required_repetitions,
                'applies_to_return_trip' => $item->applies_to_return_trip,
                'outbound_slots' => $buildSlots($outboundRecords),
                'return_slots' => $item->applies_to_return_trip ? $buildSlots($returnRecords) : [],
            ];
        }

        return array_values(array_map(function ($node) {
            $node['learning_unit_types'] = array_values($node['learning_unit_types']);

            return $node;
        }, $nodes));
    }

    /**
     * Get assignments by training manager's assigned functions
     */
    public function getAssignmentsByTrainingManagerFunctions(int $userId): Collection
    {
        // Get function IDs assigned to this training manager
        $functionIds = TrainingManagerFunctionAssignment::where('user_id', $userId)
            ->pluck('employee_function_id')
            ->toArray();

        if (empty($functionIds)) {
            return (new TrainingAssignment)->newCollection();
        }

        // Get assignments for these functions
        return TrainingAssignment::whereIn('target_function_id', $functionIds)
            ->with(['employee', 'targetFunction', 'professionalExperienceType'])
            ->get();
    }
}
