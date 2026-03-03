<?php

namespace App\Services;

use App\Models\DeploymentLocationRouteRequirement;
use App\Models\Employee;
use App\Models\RouteLocationLearningRequirement;
use App\Models\TrainingAssignment;
use App\Models\TrainingAssignmentContentItem;
use App\Models\TrainingAssignmentRouteLocationItem;
use App\Models\TrainingContentRequirement;
use Illuminate\Support\Facades\DB;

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
     * Auto-fill route/location items based on deployment locations
     */
    protected function autoFillRouteLocationItems(TrainingAssignment $assignment, array $deploymentLocationIds): void
    {
        $experienceTypeId = $assignment->professional_experience_type_id;

        foreach ($deploymentLocationIds as $deploymentLocationId) {
            // Get route/location requirements for this deployment location
            $routeRequirements = DeploymentLocationRouteRequirement::where('deployment_location_id', $deploymentLocationId)
                ->where('professional_experience_type_id', $experienceTypeId)
                ->get();

            foreach ($routeRequirements as $req) {
                // Get learning unit requirements for this route/location
                $learningRequirements = RouteLocationLearningRequirement::where('deployment_location_id', $deploymentLocationId)
                    ->where('professional_experience_type_id', $experienceTypeId)
                    ->where(function ($query) use ($req) {
                        if ($req->training_route_id) {
                            $query->where('training_route_id', $req->training_route_id);
                        } else {
                            $query->where('training_location_id', $req->training_location_id);
                        }
                    })
                    ->get();

                foreach ($learningRequirements as $learningReq) {
                    TrainingAssignmentRouteLocationItem::create([
                        'training_assignment_id' => $assignment->id,
                        'deployment_location_id' => $deploymentLocationId,
                        'training_route_id' => $learningReq->training_route_id,
                        'training_route_section_id' => null,
                        'training_location_id' => $learningReq->training_location_id,
                        'learning_unit_type_id' => $learningReq->learning_unit_type_id,
                        'required_repetitions' => $learningReq->required_repetitions,
                        'completed_repetitions' => 0,
                        'applies_to_return_trip' => $learningReq->applies_to_return_trip,
                    ]);
                }
            }
        }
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
                    'completed_repetitions' => 0,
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

        $user = \App\Models\User::create([
            'name' => $employee->full_name,
            'email' => $employee->email,
            'password' => bcrypt(\Illuminate\Support\Str::random(16)),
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
