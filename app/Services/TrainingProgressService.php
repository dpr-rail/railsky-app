<?php

namespace App\Services;

use App\Models\TrainingAssignment;
use App\Models\TrainingAssignmentContentItem;
use App\Models\TrainingAssignmentRouteLocationItem;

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
            'required' => $item->required_repetitions,
            'completed' => $item->completed_repetitions,
            'remaining' => max(0, $item->required_repetitions - $item->completed_repetitions),
            'percentage' => $item->completionPercentage(),
            'is_completed' => $item->isCompleted(),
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
     * Increment completion count for a route/location item
     */
    public function incrementRouteLocationItemCompletion(TrainingAssignmentRouteLocationItem $item): void
    {
        $item->increment('completed_repetitions');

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
     * Get assignments by training manager's assigned functions
     */
    public function getAssignmentsByTrainingManagerFunctions(int $userId): \Illuminate\Database\Eloquent\Collection
    {
        // Get function IDs assigned to this training manager
        $functionIds = \App\Models\TrainingManagerFunctionAssignment::where('user_id', $userId)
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
