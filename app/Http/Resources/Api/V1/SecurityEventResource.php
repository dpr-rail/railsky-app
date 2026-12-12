<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SecurityEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SecurityEventResource extends JsonResource
{
    /**
     * Transform the security event with all related data for Flutter app
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_number' => $this->event_number,
            'title' => $this->title,
            'description' => $this->description,

            // Event classification
            'event_type_id' => $this->event_type_id,
            'event_type' => $this->whenLoaded('eventType', function () {
                return [
                    'id' => $this->eventType->id,
                    'name' => $this->eventType->name,
                    'code' => $this->eventType->code,
                    'requires_immediate_notification' => $this->eventType->requires_immediate_notification,
                ];
            }),

            'severity_level_id' => $this->severity_level_id,
            'severity_level' => $this->whenLoaded('severityLevel', function () {
                return [
                    'id' => $this->severityLevel->id,
                    'name' => $this->severityLevel->name,
                    'level' => $this->severityLevel->level,
                    'requires_immediate_escalation' => $this->severityLevel->requires_immediate_escalation,
                ];
            }),

            'event_status_id' => $this->event_status_id,
            'event_status' => $this->whenLoaded('eventStatus', function () {
                return [
                    'id' => $this->eventStatus->id,
                    'name' => $this->eventStatus->name,
                    'is_final_status' => $this->eventStatus->is_final_status,
                ];
            }),

            // Event details
            'occurrence_date' => $this->occurrence_date?->toDateString(),
            'occurrence_time' => $this->occurrence_time?->toIso8601String(),
            'location' => $this->location,

            // CSM Classification
            'csm_classification' => $this->csm_classification,
            'csm_classification_label' => SecurityEvent::CSM_CLASSIFICATIONS[$this->csm_classification] ?? null,

            // Responsible persons
            'reported_by_employee_id' => $this->reported_by_employee_id,
            'reported_by_employee' => $this->whenLoaded('reportedByEmployee', function () {
                return [
                    'id' => $this->reportedByEmployee->id,
                    'first_name' => $this->reportedByEmployee->first_name,
                    'last_name' => $this->reportedByEmployee->last_name,
                    'employee_number' => $this->reportedByEmployee->employee_number,
                ];
            }),

            'assigned_to_employee_id' => $this->assigned_to_employee_id,
            'assigned_to_employee' => $this->whenLoaded('assignedToEmployee', function () {
                return [
                    'id' => $this->assignedToEmployee->id,
                    'first_name' => $this->assignedToEmployee->first_name,
                    'last_name' => $this->assignedToEmployee->last_name,
                    'employee_number' => $this->assignedToEmployee->employee_number,
                ];
            }),

            // Involved persons
            'involved_persons' => $this->whenLoaded('involvedPersons', function () {
                return $this->involvedPersons->map(function ($person) {
                    return [
                        'id' => $person->id,
                        'employee_id' => $person->employee_id,
                        'employee' => [
                            'id' => $person->employee->id,
                            'first_name' => $person->employee->first_name,
                            'last_name' => $person->employee->last_name,
                            'employee_number' => $person->employee->employee_number,
                        ],
                        'involvement_type' => $person->involvement_type,
                        'involvement_type_label' => $person->getInvolvementTypeLabel(),
                        'responsibility_level' => $person->responsibility_level,
                        'responsibility_level_label' => $person->getResponsibilityLevelLabel(),
                        'role_description' => $person->role_description,
                        'actions_taken' => $person->actions_taken,
                        'statement' => $person->statement,
                        'statement_verified' => $person->statement_verified,
                        'statement_date' => $person->statement_date?->toIso8601String(),
                        'notes' => $person->notes,
                    ];
                });
            }),

            // Actions and investigation
            'immediate_actions_taken' => $this->immediate_actions_taken,
            'investigation_findings' => $this->investigation_findings,
            'corrective_actions' => $this->corrective_actions,
            'preventive_actions' => $this->preventive_actions,

            // Follow-up
            'follow_up_required' => $this->follow_up_required,
            'follow_up_date' => $this->follow_up_date?->toDateString(),
            'is_overdue_for_follow_up' => $this->isOverdueForFollowUp(),

            // Closure
            'closed_at' => $this->closed_at?->toIso8601String(),
            'closed_by_employee_id' => $this->closed_by_employee_id,
            'closed_by_employee' => $this->whenLoaded('closedByEmployee', function () {
                return [
                    'id' => $this->closedByEmployee->id,
                    'first_name' => $this->closedByEmployee->first_name,
                    'last_name' => $this->closedByEmployee->last_name,
                ];
            }),

            // Additional data
            'attachments' => $this->attachments,
            'witness_statements' => $this->witness_statements,
            'investigation_notes' => $this->investigation_notes,

            // Flags
            'requires_immediate_attention' => $this->requiresImmediateAttention(),

            // Timestamps
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
