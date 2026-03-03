<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\EmployeeMonitoringEventExecution;
use App\Models\MonitoringEvent;
use Illuminate\Http\Request;

class MonitoringEventController extends Controller
{
    /**
     * Get monitoring event templates that are used by employee executions
     *
     * Returns only templates that have at least one execution assigned to the tenant
     */
    public function index(Request $request)
    {
        $tenantId = $request->header('X-Tenant');
        $updatedSince = $request->query('updated_since');

        // Get all monitoring_event_ids from executions for this tenant
        // Note: tenant_id filtering is automatic via database connection
        $relevantEventIds = EmployeeMonitoringEventExecution::query()
            ->whereHas('employeeMonitoring.employee')
            ->whereNotNull('monitoring_event_id')
            ->distinct()
            ->pluck('monitoring_event_id');

        // Query MonitoringEvents with all fields including evaluation_criteria
        $query = MonitoringEvent::query()
            ->whereIn('id', $relevantEventIds)
            ->select([
                'id',
                'monitoring_cycle_id',
                'monitoring_event_type_id',
                'name',
                'description',
                'is_mandatory',
                'evaluation_criteria',  // JSON field with criteria
                'instructions',
                'observation_templates',
                'recommendation_templates',
                'required_documentation',
                'due_after_days',
                'due_before_days',
                'duration_minutes',
                'allows_early_completion',
                'reminder_days_before',
                'scheduling_type',
                'created_at',
                'updated_at',
            ]);

        if ($updatedSince) {
            $query->where('updated_at', '>', $updatedSince);
        }

        $events = $query->get();

        return response()->json([
            'data' => $events,
            'count' => $events->count(),
        ]);
    }

    /**
     * Start a monitoring event execution (change status to in_progress)
     *
     * @param  int  $id  Execution ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function start(Request $request, $id)
    {
        $validated = $request->validate([
            'executed_at' => 'required|date',
        ]);

        $execution = EmployeeMonitoringEventExecution::findOrFail($id);

        // Only allow starting scheduled or allocated events
        if (! in_array($execution->status, ['scheduled', 'allocated'])) {
            return response()->json([
                'error' => 'Only scheduled or allocated executions can be started',
                'current_status' => $execution->status,
            ], 400);
        }

        $execution->status = 'in_progress';
        $execution->executed_at = $validated['executed_at'];
        $execution->save();

        \Log::info('Monitoring event execution started', [
            'execution_id' => $id,
            'executed_at' => $validated['executed_at'],
        ]);

        return response()->json([
            'message' => 'Event execution started successfully',
            'data' => $execution->load(['monitoringEvent', 'employeeMonitoring.employee']),
        ]);
    }

    /**
     * Update a monitoring event execution draft (in-progress)
     *
     * @param  int  $id  Execution ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateDraft(Request $request, $id)
    {
        $validated = $request->validate([
            'observations' => 'nullable|string',
            'recommendations' => 'nullable|string',
            'notes' => 'nullable|string',
            'is_critical' => 'nullable|boolean',
            'requires_follow_up' => 'nullable|boolean',
            'follow_up_date' => 'nullable|date',
            'planned_date' => 'nullable|date',
            'criteria_results' => 'nullable|array',
        ]);

        $execution = EmployeeMonitoringEventExecution::findOrFail($id);

        // Auto-start event if it's scheduled or allocated (first draft save = start)
        if (in_array($execution->status, ['scheduled', 'allocated'])) {
            $execution->status = 'in_progress';
            $execution->executed_at = $execution->executed_at ?? now();
            \Log::info('Auto-started event execution via draft save', [
                'execution_id' => $id,
            ]);
        }

        // Only allow draft updates for in-progress or newly started events
        if ($execution->status !== 'in_progress') {
            return response()->json([
                'error' => 'Only in-progress executions can be updated as draft',
                'current_status' => $execution->status,
            ], 400);
        }

        // Update fields (only provided values)
        if (isset($validated['observations'])) {
            $execution->observations = $validated['observations'];
        }
        if (isset($validated['recommendations'])) {
            $execution->recommendations = $validated['recommendations'];
        }
        if (isset($validated['notes'])) {
            $execution->notes = $validated['notes'];
        }
        if (isset($validated['is_critical'])) {
            $execution->is_critical = $validated['is_critical'];
        }
        if (isset($validated['requires_follow_up'])) {
            $execution->requires_follow_up = $validated['requires_follow_up'];
        }
        if (isset($validated['follow_up_date'])) {
            $execution->follow_up_date = $validated['follow_up_date'];
        }
        if (isset($validated['planned_date'])) {
            $execution->planned_date = $validated['planned_date'];
        }

        // Save criteria results as separate rows (merge with existing)
        if (isset($validated['criteria_results']) && is_array($validated['criteria_results'])) {
            foreach ($validated['criteria_results'] as $criteriaCode => $criteriaData) {
                // Skip numeric keys (indicates it's a list not a map)
                if (is_numeric($criteriaCode)) {
                    $criteriaCode = $criteriaData['criteria_code'] ?? null;
                    if (! $criteriaCode) {
                        continue;
                    }
                }

                // Update or create criteria result
                \App\Models\MonitoringEventCriteriaResult::updateOrCreate(
                    [
                        'employee_monitoring_event_execution_id' => $execution->id,
                        'criteria_code' => $criteriaCode,
                    ],
                    [
                        'criteria_name' => $criteriaData['criteria_name'] ?? $criteriaCode,
                        'criteria_type' => $criteriaData['criteria_type'] ?? 'score',
                        'score' => $criteriaData['score'] ?? null,
                        'max_score' => $criteriaData['max_score'] ?? null,
                        'text_value' => $criteriaData['text_value'] ?? null,
                        'timestamp_value' => $criteriaData['timestamp_value'] ?? null,
                        'boolean_value' => $criteriaData['boolean_value'] ?? null,
                        'note_value' => $criteriaData['note_value'] ?? null,
                        'additional_data' => $criteriaData['additional_data'] ?? null,
                    ]
                );
            }
        }

        $execution->save();

        \Log::info('Monitoring event execution draft updated', [
            'execution_id' => $id,
            'fields_updated' => array_keys($validated),
        ]);

        return response()->json([
            'message' => 'Draft updated successfully',
            'data' => $execution->load(['monitoringEvent', 'employeeMonitoring.employee', 'criteriaResults']),
        ]);
    }

    /**
     * Complete a monitoring event execution
     *
     * @param  int  $id  Execution ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function complete(Request $request, $id)
    {
        $validated = $request->validate([
            'executor_employee_id' => 'required|integer|exists:employees,id',
            'observations' => 'nullable|string',
            'recommendations' => 'nullable|string',
            'notes' => 'nullable|string',
            'is_critical' => 'nullable|boolean',
            'requires_follow_up' => 'nullable|boolean',
            'follow_up_date' => 'nullable|date',
            'overall_score' => 'nullable|numeric|min:0|max:100',
            'completed_at' => 'required|date',
            'signature_encrypted' => 'nullable|string',
            'signature_hmac' => 'nullable|string',
            'signature_timestamp' => 'nullable|date',
            'criteria_results' => 'nullable|array',
        ]);

        $execution = EmployeeMonitoringEventExecution::findOrFail($id);

        // Update execution with completion data
        $execution->executor_employee_id = $validated['executor_employee_id'];
        $execution->observations = $validated['observations'] ?? null;
        $execution->recommendations = $validated['recommendations'] ?? null;
        $execution->notes = $validated['notes'] ?? null;
        $execution->is_critical = $validated['is_critical'] ?? false;
        $execution->requires_follow_up = $validated['requires_follow_up'] ?? false;
        $execution->follow_up_date = $validated['follow_up_date'] ?? null;
        $execution->overall_score = $validated['overall_score'] ?? null;
        $execution->status = 'completed';
        $execution->completed_at = $validated['completed_at'];
        $execution->signature_encrypted = $validated['signature_encrypted'] ?? null;
        $execution->signature_hmac = $validated['signature_hmac'] ?? null;
        $execution->signature_timestamp = $validated['signature_timestamp'] ?? null;

        $execution->save();

        // Store criteria results as separate rows
        if (isset($validated['criteria_results']) && is_array($validated['criteria_results'])) {
            foreach ($validated['criteria_results'] as $criteriaCode => $criteriaData) {
                // Skip numeric keys (indicates it's a list not a map)
                if (is_numeric($criteriaCode)) {
                    $criteriaCode = $criteriaData['criteria_code'] ?? null;
                    if (! $criteriaCode) {
                        continue;
                    }
                }

                \App\Models\MonitoringEventCriteriaResult::updateOrCreate(
                    [
                        'employee_monitoring_event_execution_id' => $execution->id,
                        'criteria_code' => $criteriaCode,
                    ],
                    [
                        'criteria_name' => $criteriaData['criteria_name'] ?? $criteriaCode,
                        'criteria_type' => $criteriaData['criteria_type'] ?? 'score',
                        'score' => $criteriaData['score'] ?? null,
                        'max_score' => $criteriaData['max_score'] ?? null,
                        'text_value' => $criteriaData['text_value'] ?? null,
                        'timestamp_value' => $criteriaData['timestamp_value'] ?? null,
                        'boolean_value' => $criteriaData['boolean_value'] ?? null,
                        'note_value' => $criteriaData['note_value'] ?? null,
                        'additional_data' => $criteriaData['additional_data'] ?? null,
                    ]
                );
            }
        }

        \Log::info('Monitoring event execution completed', [
            'execution_id' => $id,
            'executor_employee_id' => $validated['executor_employee_id'],
            'is_critical' => $validated['is_critical'] ?? false,
            'requires_follow_up' => $validated['requires_follow_up'] ?? false,
            'overall_score' => $validated['overall_score'] ?? null,
        ]);

        return response()->json([
            'message' => 'Event execution completed successfully',
            'data' => $execution->load(['monitoringEvent', 'employeeMonitoring.employee', 'criteriaResults']),
        ]);
    }
}
