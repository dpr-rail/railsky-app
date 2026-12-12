<?php

namespace App\Services;

use App\Models\DeploymentLocationRouteRequirement;
use App\Models\Employee;
use App\Models\TrainingAssignment;
use App\Models\TrainingAssignmentContentItem;
use App\Models\TrainingAssignmentRouteLocationItem;
use App\Models\TrainingContentRequirement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TrainingAssignmentService
{
    /**
     * Create a new training assignment with automatic pre-filling based on requirements
     */
    public function createAssignment(array $data): TrainingAssignment
    {
        return DB::transaction(function () use ($data) {
            // Create the assignment
            $assignment = TrainingAssignment::create([
                'employee_id' => $data['employee_id'],
                'target_function_id' => $data['target_function_id'],
                'training_manager_id' => $data['training_manager_id'],
                'professional_experience_type_id' => $data['professional_experience_type_id'],
                'start_date' => $data['start_date'],
                'expected_completion_date' => $data['expected_completion_date'] ?? null,
                'status' => $data['status'] ?? 'draft',
                'notes' => $data['notes'] ?? null,
            ]);

            // Auto-fill training content items based on requirements
            $this->autoFillContentItems($assignment);

            // Auto-fill route/location items based on deployment locations
            if (isset($data['deployment_location_ids']) && is_array($data['deployment_location_ids'])) {
                $this->autoFillRouteLocationItems($assignment, $data['deployment_location_ids']);
            }

            return $assignment->fresh(['contentItems', 'routeLocationItems']);
        });
    }

    /**
     * Auto-fill training content items based on requirements
     */
    protected function autoFillContentItems(TrainingAssignment $assignment): void
    {
        $requirements = TrainingContentRequirement::where(
            'professional_experience_type_id',
            $assignment->professional_experience_type_id
        )->with('trainingContentType')->get();

        foreach ($requirements as $requirement) {
            if ($requirement->trainingContentType->is_active) {
                TrainingAssignmentContentItem::create([
                    'training_assignment_id' => $assignment->id,
                    'training_content_type_id' => $requirement->training_content_type_id,
                    'required_repetitions' => $requirement->required_repetitions,
                    'completed_repetitions' => 0,
                ]);
            }
        }
    }

    /**
     * Merge deployment location requirements by (route/location, section, learning unit type): if
     * multiple deployment locations require the same combination, it only needs to be satisfied
     * once, at the stricter (higher) repetition count — never summed.
     *
     * A route-level requirement expands into one merged entry per Abschnitt when the route has
     * sections defined (the same required_repetitions/applies_to_return_trip apply independently
     * to each section), or a single whole-route entry (section id null) when it has none. Location
     * requirements never expand — locations don't have sections.
     *
     * @param  int[]  $deploymentLocationIds
     * @return array<string, array{deployment_location_id: int, training_route_id: ?int, training_route_section_id: ?int, training_location_id: ?int, learning_unit_type_id: int, required_repetitions: int, applies_to_return_trip: bool}>
     */
    public function getMergedRouteLocationRequirements(int $experienceTypeId, array $deploymentLocationIds): array
    {
        $merged = [];

        foreach ($deploymentLocationIds as $deploymentLocationId) {
            $routeRequirements = DeploymentLocationRouteRequirement::where('deployment_location_id', $deploymentLocationId)
                ->where('professional_experience_type_id', $experienceTypeId)
                ->with(['learningRequirements', 'trainingRoute.sections'])
                ->get();

            foreach ($routeRequirements as $req) {
                $sectionIds = ($req->training_route_id && $req->trainingRoute && $req->trainingRoute->sections->isNotEmpty())
                    ? $req->trainingRoute->sections->pluck('id')->all()
                    : [null];

                foreach ($req->learningRequirements as $learningReq) {
                    foreach ($sectionIds as $sectionId) {
                        $key = ($req->training_route_id ? 'route_'.$req->training_route_id : 'location_'.$req->training_location_id)
                            .'_sec_'.($sectionId ?? 'none')
                            .'_'.$learningReq->learning_unit_type_id;

                        $existing = $merged[$key] ?? null;

                        $merged[$key] = [
                            'deployment_location_id' => $existing['deployment_location_id'] ?? $deploymentLocationId,
                            'training_route_id' => $req->training_route_id,
                            'training_route_section_id' => $sectionId,
                            'training_location_id' => $req->training_location_id,
                            'learning_unit_type_id' => $learningReq->learning_unit_type_id,
                            'required_repetitions' => max($existing['required_repetitions'] ?? 0, $learningReq->required_repetitions),
                            'applies_to_return_trip' => ($existing['applies_to_return_trip'] ?? false) || $learningReq->applies_to_return_trip,
                        ];
                    }
                }
            }
        }

        return $merged;
    }

    /**
     * Auto-fill route/location items based on deployment locations
     */
    protected function autoFillRouteLocationItems(TrainingAssignment $assignment, array $deploymentLocationIds): void
    {
        $merged = $this->getMergedRouteLocationRequirements($assignment->professional_experience_type_id, $deploymentLocationIds);

        foreach ($merged as $item) {
            TrainingAssignmentRouteLocationItem::create([
                'training_assignment_id' => $assignment->id,
                'deployment_location_id' => $item['deployment_location_id'],
                'training_route_id' => $item['training_route_id'],
                'training_route_section_id' => $item['training_route_section_id'],
                'training_location_id' => $item['training_location_id'],
                'learning_unit_type_id' => $item['learning_unit_type_id'],
                'required_repetitions' => $item['required_repetitions'],
                'completed_repetitions_outbound' => 0,
                'completed_repetitions_return' => 0,
                'applies_to_return_trip' => $item['applies_to_return_trip'],
            ]);
        }
    }

    /**
     * Add deployment locations to an existing assignment after creation. Merges the new
     * locations' requirements together with whatever is already on the assignment (same
     * max-wins rule as at creation time): existing items are only ever bumped up if a newly
     * added location demands more, never removed or reduced. New (route/location, learning
     * type) combinations not yet present are added as new items.
     */
    public function addDeploymentLocations(TrainingAssignment $assignment, array $newDeploymentLocationIds): void
    {
        DB::transaction(function () use ($assignment, $newDeploymentLocationIds) {
            $existingLocationIds = $assignment->routeLocationItems()
                ->whereNotNull('deployment_location_id')
                ->distinct()
                ->pluck('deployment_location_id')
                ->all();

            $allLocationIds = array_values(array_unique(array_merge($existingLocationIds, $newDeploymentLocationIds)));

            $merged = $this->getMergedRouteLocationRequirements($assignment->professional_experience_type_id, $allLocationIds);

            foreach ($merged as $item) {
                $existing = TrainingAssignmentRouteLocationItem::where('training_assignment_id', $assignment->id)
                    ->where('learning_unit_type_id', $item['learning_unit_type_id'])
                    ->where(
                        $item['training_route_id'] ? 'training_route_id' : 'training_location_id',
                        $item['training_route_id'] ?: $item['training_location_id']
                    )
                    ->where('training_route_section_id', $item['training_route_section_id'])
                    ->first();

                if ($existing) {
                    $existing->update([
                        'required_repetitions' => max($existing->required_repetitions, $item['required_repetitions']),
                        'applies_to_return_trip' => $existing->applies_to_return_trip || $item['applies_to_return_trip'],
                    ]);

                    continue;
                }

                TrainingAssignmentRouteLocationItem::create([
                    'training_assignment_id' => $assignment->id,
                    'deployment_location_id' => $item['deployment_location_id'],
                    'training_route_id' => $item['training_route_id'],
                    'training_route_section_id' => $item['training_route_section_id'],
                    'training_location_id' => $item['training_location_id'],
                    'learning_unit_type_id' => $item['learning_unit_type_id'],
                    'required_repetitions' => $item['required_repetitions'],
                    'completed_repetitions_outbound' => 0,
                    'completed_repetitions_return' => 0,
                    'applies_to_return_trip' => $item['applies_to_return_trip'],
                ]);
            }
        });
    }

    /**
     * Modify assignment items (add, remove, or change repetitions)
     */
    public function modifyAssignmentItems(
        TrainingAssignment $assignment,
        array $modifications,
        ?string $justification = null
    ): void {
        DB::transaction(function () use ($assignment, $modifications, $justification) {
            // Handle content item modifications
            if (isset($modifications['content_items'])) {
                $this->modifyContentItems($assignment, $modifications['content_items'], $justification);
            }

            // Handle route/location item modifications
            if (isset($modifications['route_location_items'])) {
                $this->modifyRouteLocationItems($assignment, $modifications['route_location_items'], $justification);
            }

            // Handle removal of route/location items (always requires a justification, enforced by the caller)
            if (isset($modifications['remove_route_location_item_ids'])) {
                TrainingAssignmentRouteLocationItem::whereIn('id', $modifications['remove_route_location_item_ids'])
                    ->where('training_assignment_id', $assignment->id)
                    ->delete();
            }

            // Update assignment justification if provided
            if ($justification) {
                $assignment->update(['justification_for_reduction' => $justification]);
            }
        });
    }

    /**
     * Modify content items
     */
    protected function modifyContentItems(TrainingAssignment $assignment, array $items, ?string $justification): void
    {
        foreach ($items as $itemData) {
            if (isset($itemData['id'])) {
                // Update existing item
                $item = TrainingAssignmentContentItem::findOrFail($itemData['id']);
                $item->update([
                    'required_repetitions' => $itemData['required_repetitions'],
                    'modification_reason' => $justification,
                ]);
            } else {
                // Add new item
                TrainingAssignmentContentItem::create([
                    'training_assignment_id' => $assignment->id,
                    'training_content_type_id' => $itemData['training_content_type_id'],
                    'required_repetitions' => $itemData['required_repetitions'],
                    'completed_repetitions' => 0,
                    'modification_reason' => $justification,
                ]);
            }
        }
    }

    /**
     * Modify route/location items
     */
    protected function modifyRouteLocationItems(TrainingAssignment $assignment, array $items, ?string $justification): void
    {
        foreach ($items as $itemData) {
            if (isset($itemData['id'])) {
                // Update existing item
                $item = TrainingAssignmentRouteLocationItem::findOrFail($itemData['id']);
                $item->update([
                    'required_repetitions' => $itemData['required_repetitions'],
                    'applies_to_return_trip' => $itemData['applies_to_return_trip'] ?? $item->applies_to_return_trip,
                    'modification_reason' => $justification,
                ]);
            } else {
                // Add new item
                TrainingAssignmentRouteLocationItem::create([
                    'training_assignment_id' => $assignment->id,
                    'deployment_location_id' => $itemData['deployment_location_id'],
                    'training_route_id' => $itemData['training_route_id'] ?? null,
                    'training_route_section_id' => $itemData['training_route_section_id'] ?? null,
                    'training_location_id' => $itemData['training_location_id'] ?? null,
                    'learning_unit_type_id' => $itemData['learning_unit_type_id'],
                    'required_repetitions' => $itemData['required_repetitions'],
                    'completed_repetitions_outbound' => 0,
                    'completed_repetitions_return' => 0,
                    'applies_to_return_trip' => $itemData['applies_to_return_trip'] ?? false,
                    'modification_reason' => $justification,
                ]);
            }
        }
    }

    /**
     * Provision user account for trainee if not exists
     */
    public function provisionTraineeUser(Employee $employee): void
    {
        if ($employee->user_id) {
            return; // User already exists
        }

        if (! $employee->email) {
            throw new \Exception('Employee must have an email address to provision user account.');
        }

        $user = User::create([
            'name' => $employee->full_name,
            'email' => $employee->email,
            'password' => bcrypt(Str::random(16)),
            'employee_id' => $employee->id,
            'must_change_password' => true,
        ]);

        // Assign Trainee role
        $user->assignRole('Trainee');

        // Update employee with user_id
        $employee->update(['user_id' => $user->id]);

        // Send welcome email with password reset link
        // $user->notify(new \App\Notifications\TraineeAccountCreated());
    }
}
