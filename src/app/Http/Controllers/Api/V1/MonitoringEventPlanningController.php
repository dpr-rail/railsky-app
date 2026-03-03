<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeMonitoring;
use App\Models\EmployeeMonitoringEventExecution;
use App\Models\FunctionMonitoringEventTypePermission;
use App\Models\MonitoringEvent;
use App\Notifications\EventPlannedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Tag(
 *     name="Monitoring Event Planning",
 *     description="API endpoints for planning monitoring events based on function permissions"
 * )
 */
class MonitoringEventPlanningController extends Controller
{
    /**
     * Get employees that the current user can plan events for
     *
     * @OA\Get(
     *     path="/api/v1/personnel/monitoring/plannable-employees",
     *     tags={"Monitoring Event Planning"},
     *     summary="Get employees that current user can plan events for",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="List of employees with matching functions"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="User not linked to employee"
     *     )
     * )
     */
    public function getPlannableEmployees(Request $request)
    {
        $user = $request->user();

        if (! $user->employee_id) {
            return response()->json([
                'message' => 'User not linked to an employee',
            ], 401);
        }

        $currentEmployee = Employee::find($user->employee_id);
        if (! $currentEmployee) {
            return response()->json([
                'message' => 'Employee not found',
            ], 404);
        }

        // Get function IDs for current employee
        $functionIds = $currentEmployee->functionAssignments()
            ->pluck('employee_function_id')
            ->toArray();

        if (empty($functionIds)) {
            return response()->json([
                'data' => [],
                'message' => 'No functions assigned to current employee',
            ]);
        }

        // Find all employees with the same functions
        $plannableEmployees = Employee::whereHas('functionAssignments', function ($query) use ($functionIds) {
            $query->whereIn('employee_function_id', $functionIds);
        })
            ->where('id', '!=', $currentEmployee->id) // Exclude self (self-planning handled separately)
            ->with(['operationalDivision', 'deploymentLocation', 'functionAssignments.employeeFunction'])
            ->get();

        return response()->json([
            'data' => $plannableEmployees,
            'self' => $currentEmployee,
        ]);
    }

    /**
     * Get monitoring events that can be planned by current user
     *
     * @OA\Get(
     *     path="/api/v1/personnel/monitoring/plannable-events",
     *     tags={"Monitoring Event Planning"},
     *     summary="Get monitoring events that current user can plan",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="List of plannable monitoring events"
     *     )
     * )
     */
    public function getPlannableEvents(Request $request)
    {
        $user = $request->user();

        if (! $user->employee_id) {
            return response()->json([
                'message' => 'User not linked to an employee',
            ], 401);
        }

        $employee = Employee::find($user->employee_id);
        if (! $employee) {
            return response()->json([
                'message' => 'Employee not found',
            ], 404);
        }

        // Get function IDs for this employee
        $functionIds = $employee->functionAssignments()
            ->pluck('employee_function_id')
            ->toArray();

        if (empty($functionIds)) {
            return response()->json([
                'data' => [],
                'message' => 'No functions assigned',
            ]);
        }

        // Get event types where user can plan (can_plan = true)
        $plannableEventTypeIds = FunctionMonitoringEventTypePermission::whereIn('employee_function_id', $functionIds)
            ->where('can_plan', true)
            ->pluck('monitoring_event_type_id')
            ->toArray();

        if (empty($plannableEventTypeIds)) {
            return response()->json([
                'data' => [],
                'message' => 'No planning permissions assigned',
            ]);
        }

        // Get monitoring events of these types
        $plannableEvents = MonitoringEvent::whereIn('monitoring_event_type_id', $plannableEventTypeIds)
            ->with(['monitoringEventType'])
            ->get();

        return response()->json([
            'data' => $plannableEvents,
        ]);
    }

    /**
     * Plan a monitoring event for an employee
     *
     * @OA\Post(
     *     path="/api/v1/personnel/monitoring/plan-event",
     *     tags={"Monitoring Event Planning"},
     *     summary="Plan a monitoring event for an employee",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="employee_id", type="integer", example=1),
     *             @OA\Property(property="monitoring_event_id", type="integer", example=1),
     *             @OA\Property(property="planned_date", type="string", format="date-time", example="2025-12-01 10:00:00"),
     *             @OA\Property(property="notes", type="string", example="Optional planning notes")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=201,
     *         description="Event successfully planned"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Permission denied"
     *     )
     * )
     */
    public function planEvent(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
            'monitoring_event_id' => 'required|integer|exists:monitoring_events,id',
            'planned_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $user = $request->user();

        if (! $user->employee_id) {
            return response()->json([
                'message' => 'User not linked to an employee',
            ], 401);
        }

        $currentEmployee = Employee::find($user->employee_id);
        $targetEmployee = Employee::findOrFail($request->employee_id);
        $monitoringEvent = MonitoringEvent::findOrFail($request->monitoring_event_id);

        // Get current employee's functions
        $currentFunctionIds = $currentEmployee->functionAssignments()
            ->pluck('employee_function_id')
            ->toArray();

        if (empty($currentFunctionIds)) {
            return response()->json([
                'message' => 'No functions assigned to current employee',
            ], 403);
        }

        // Check if user has can_plan permission for this event type
        $hasPermission = FunctionMonitoringEventTypePermission::whereIn('employee_function_id', $currentFunctionIds)
            ->where('monitoring_event_type_id', $monitoringEvent->monitoring_event_type_id)
            ->where('can_plan', true)
            ->exists();

        if (! $hasPermission) {
            return response()->json([
                'message' => 'No permission to plan this event type',
            ], 403);
        }

        // If planning for someone else, check can_plan_for_others permission
        if ($targetEmployee->id !== $currentEmployee->id) {
            $canPlanForOthers = FunctionMonitoringEventTypePermission::whereIn('employee_function_id', $currentFunctionIds)
                ->where('monitoring_event_type_id', $monitoringEvent->monitoring_event_type_id)
                ->where('can_plan_for_others', true)
                ->exists();

            if (! $canPlanForOthers) {
                return response()->json([
                    'message' => 'No permission to plan events for other employees',
                ], 403);
            }

            // Check if target employee has matching function
            $targetFunctionIds = $targetEmployee->functionAssignments()
                ->pluck('employee_function_id')
                ->toArray();

            $hasMatchingFunction = ! empty(array_intersect($currentFunctionIds, $targetFunctionIds));

            if (! $hasMatchingFunction) {
                return response()->json([
                    'message' => 'Target employee does not have matching function',
                ], 403);
            }
        }

        DB::beginTransaction();
        try {
            // Get or create EmployeeMonitoring record
            $employeeMonitoring = EmployeeMonitoring::firstOrCreate([
                'employee_id' => $targetEmployee->id,
            ], [
                'status' => 'active',
                'notes' => 'Auto-created via event planning',
            ]);

            // Create EmployeeMonitoringEventExecution
            $execution = EmployeeMonitoringEventExecution::create([
                'employee_monitoring_id' => $employeeMonitoring->id,
                'monitoring_event_id' => $monitoringEvent->id,
                'planned_date' => $request->planned_date,
                'status' => 'scheduled',
                'notes' => $request->notes,
                'executor_employee_id' => $currentEmployee->id,
            ]);

            DB::commit();

            // Send notification to target employee's user (if linked)
            if ($targetEmployee->user) {
                $targetEmployee->user->notify(
                    new EventPlannedNotification($execution, $currentEmployee)
                );
            }

            Log::info('Event planned', [
                'planner_employee_id' => $currentEmployee->id,
                'target_employee_id' => $targetEmployee->id,
                'monitoring_event_id' => $monitoringEvent->id,
                'execution_id' => $execution->id,
            ]);

            return response()->json([
                'message' => 'Event successfully planned',
                'data' => $execution->load(['monitoringEvent', 'employeeMonitoring.employee']),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to plan event', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
            ]);

            return response()->json([
                'message' => 'Failed to plan event',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get planned events by current user
     *
     * @OA\Get(
     *     path="/api/v1/personnel/monitoring/my-planned-events",
     *     tags={"Monitoring Event Planning"},
     *     summary="Get events planned by current user",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="List of events planned by current user"
     *     )
     * )
     */
    public function getMyPlannedEvents(Request $request)
    {
        $user = $request->user();

        if (! $user->employee_id) {
            return response()->json([
                'data' => [],
                'message' => 'User not linked to an employee',
            ]);
        }

        $plannedEvents = EmployeeMonitoringEventExecution::where('executor_employee_id', $user->employee_id)
            ->whereIn('status', ['allocated', 'scheduled'])
            ->with([
                'monitoringEvent.monitoringEventType',
                'employeeMonitoring.employee',
            ])
            ->orderBy('planned_date', 'asc')
            ->get();

        return response()->json([
            'data' => $plannedEvents,
        ]);
    }

    /**
     * Get unplanned (allocated) event executions
     *
     * @OA\Get(
     *     path="/api/v1/personnel/monitoring/unplanned-events",
     *     tags={"Monitoring Event Planning"},
     *     summary="Get allocated events without planned date",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="List of unplanned event executions"
     *     )
     * )
     */
    public function getUnplannedEvents(Request $request)
    {
        $user = $request->user();

        if (! $user->employee_id) {
            return response()->json([
                'message' => 'User not linked to an employee',
            ], 401);
        }

        $employee = Employee::find($user->employee_id);
        if (! $employee) {
            return response()->json([
                'message' => 'Employee not found',
            ], 404);
        }

        // Get function IDs for this employee
        $functionIds = $employee->functionAssignments()
            ->pluck('employee_function_id')
            ->toArray();

        if (empty($functionIds)) {
            return response()->json([
                'data' => [],
                'message' => 'No functions assigned',
            ]);
        }

        // Get event types where user can plan (can_plan = true)
        $plannableEventTypeIds = FunctionMonitoringEventTypePermission::whereIn('employee_function_id', $functionIds)
            ->where('can_plan', true)
            ->pluck('monitoring_event_type_id')
            ->toArray();

        if (empty($plannableEventTypeIds)) {
            return response()->json([
                'data' => [],
                'message' => 'No planning permissions assigned',
            ]);
        }

        // Get allocated events (without planned_date) for employees with matching functions
        // that match the event types user can plan
        $unplannedEvents = EmployeeMonitoringEventExecution::query()
            ->whereNull('planned_date')
            ->where('status', 'allocated')
            ->whereHas('monitoringEvent', function ($query) use ($plannableEventTypeIds) {
                $query->whereIn('monitoring_event_type_id', $plannableEventTypeIds);
            })
            ->whereHas('employeeMonitoring.employee.functionAssignments', function ($query) use ($functionIds) {
                $query->whereIn('employee_function_id', $functionIds);
            })
            ->with([
                'monitoringEvent.monitoringEventType',
                'employeeMonitoring.employee.operationalDivision',
                'employeeMonitoring.employee.deploymentLocation',
            ])
            ->orderBy('due_date', 'asc')
            ->get();

        return response()->json([
            'data' => $unplannedEvents,
        ]);
    }

    /**
     * Get suitable executors for an event execution
     *
     * @OA\Get(
     *     path="/api/v1/personnel/monitoring/suitable-executors/{id}",
     *     tags={"Monitoring Event Planning"},
     *     summary="Get employees suitable to execute a specific event",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Employee Monitoring Event Execution ID",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="List of suitable executors"
     *     )
     * )
     */
    public function getSuitableExecutors(Request $request, $id)
    {
        $user = $request->user();

        if (! $user->employee_id) {
            return response()->json([
                'message' => 'User not linked to an employee',
            ], 401);
        }

        $currentEmployee = Employee::find($user->employee_id);
        $execution = EmployeeMonitoringEventExecution::with([
            'monitoringEvent.monitoringEventType',
            'employeeMonitoring.employee',
        ])->findOrFail($id);

        // Get target employee
        $targetEmployee = $execution->employeeMonitoring->employee;

        // Get the event type to find who can execute it
        $eventTypeId = $execution->monitoringEvent->monitoring_event_type_id;

        // Get current employee's function IDs
        $currentFunctionIds = $currentEmployee->functionAssignments()
            ->pluck('employee_function_id')
            ->toArray();

        // Get function IDs that have can_execute permission for this event type
        $executorFunctionIds = \App\Models\FunctionMonitoringEventTypePermission::where('monitoring_event_type_id', $eventTypeId)
            ->where('can_execute', true)
            ->pluck('employee_function_id')
            ->toArray();

        if (empty($executorFunctionIds)) {
            return response()->json([
                'data' => [],
                'message' => 'No functions are configured to execute this event type',
            ]);
        }

        // Check if current employee can plan for others
        $canPlanForOthers = FunctionMonitoringEventTypePermission::whereIn('employee_function_id', $currentFunctionIds)
            ->where('monitoring_event_type_id', $eventTypeId)
            ->where('can_plan_for_others', true)
            ->exists();

        // Get all employees with functions that can execute this event type
        $allExecutors = Employee::whereHas('functionAssignments', function ($query) use ($executorFunctionIds) {
            $query->whereIn('employee_function_id', $executorFunctionIds);
        })
            ->with(['operationalDivision', 'deploymentLocation'])
            ->where('id', '!=', $targetEmployee->id) // Exclude target employee (can't execute own event)
            ->get();

        // Filter executors based on can_plan_for_others permission
        $suitableExecutors = $allExecutors;
        if (! $canPlanForOthers) {
            // Only return current employee if they can execute
            $suitableExecutors = $allExecutors->filter(function ($executor) use ($currentEmployee) {
                return $executor->id === $currentEmployee->id;
            })->values();
        }

        return response()->json([
            'data' => $suitableExecutors,
            'current_employee_id' => $currentEmployee->id,
            'can_plan_for_others' => $canPlanForOthers,
        ]);
    }

    /**
     * Schedule a planned date for an allocated event execution
     *
     * @OA\Post(
     *     path="/api/v1/personnel/monitoring/schedule-event/{id}",
     *     tags={"Monitoring Event Planning"},
     *     summary="Schedule a planned date for an allocated event",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Employee Monitoring Event Execution ID",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="planned_date", type="string", format="date-time", example="2025-12-01 10:00:00"),
     *             @OA\Property(property="executor_employee_id", type="integer", example=5, description="Optional: ID of employee who will execute the event. Defaults to current employee."),
     *             @OA\Property(property="notes", type="string", example="Optional planning notes")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Event successfully scheduled"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Permission denied"
     *     )
     * )
     */
    public function scheduleEvent(Request $request, $id)
    {
        $request->validate([
            'planned_date' => 'required|date',
            'executor_employee_id' => 'nullable|integer|exists:employees,id',
            'notes' => 'nullable|string',
        ]);

        $user = $request->user();

        if (! $user->employee_id) {
            return response()->json([
                'message' => 'User not linked to an employee',
            ], 401);
        }

        $currentEmployee = Employee::find($user->employee_id);
        $execution = EmployeeMonitoringEventExecution::with([
            'monitoringEvent.monitoringEventType',
            'employeeMonitoring.employee',
        ])->findOrFail($id);

        // Get current employee's functions
        $currentFunctionIds = $currentEmployee->functionAssignments()
            ->pluck('employee_function_id')
            ->toArray();

        if (empty($currentFunctionIds)) {
            return response()->json([
                'message' => 'No functions assigned to current employee',
            ], 403);
        }

        // Check if user has can_plan permission for this event type
        $hasPermission = FunctionMonitoringEventTypePermission::whereIn('employee_function_id', $currentFunctionIds)
            ->where('monitoring_event_type_id', $execution->monitoringEvent->monitoring_event_type_id)
            ->where('can_plan', true)
            ->exists();

        if (! $hasPermission) {
            return response()->json([
                'message' => 'No permission to plan this event type',
            ], 403);
        }

        // Check if target employee has matching function
        $targetEmployee = $execution->employeeMonitoring->employee;
        $targetFunctionIds = $targetEmployee->functionAssignments()
            ->pluck('employee_function_id')
            ->toArray();

        $hasMatchingFunction = ! empty(array_intersect($currentFunctionIds, $targetFunctionIds));

        if (! $hasMatchingFunction) {
            return response()->json([
                'message' => 'Target employee does not have matching function',
            ], 403);
        }

        // Determine executor: provided executor_employee_id or null (not assigned yet)
        $executorEmployeeId = $request->input('executor_employee_id', null);

        // If executor is provided and different from current employee, validate permissions
        if ($executorEmployeeId !== null && $executorEmployeeId !== $currentEmployee->id) {
            $executorEmployee = Employee::find($executorEmployeeId);

            if (! $executorEmployee) {
                return response()->json([
                    'message' => 'Executor employee not found',
                ], 404);
            }

            // Check if executor has matching function with target employee
            $executorFunctionIds = $executorEmployee->functionAssignments()
                ->pluck('employee_function_id')
                ->toArray();

            $executorHasMatchingFunction = ! empty(array_intersect($executorFunctionIds, $targetFunctionIds));

            if (! $executorHasMatchingFunction) {
                return response()->json([
                    'message' => 'Executor does not have matching function with target employee',
                ], 403);
            }

            // Check if current employee can assign to others (can_plan_for_others permission)
            $canAssignToOthers = FunctionMonitoringEventTypePermission::whereIn('employee_function_id', $currentFunctionIds)
                ->where('monitoring_event_type_id', $execution->monitoringEvent->monitoring_event_type_id)
                ->where('can_plan_for_others', true)
                ->exists();

            if (! $canAssignToOthers) {
                return response()->json([
                    'message' => 'No permission to assign events to other executors',
                ], 403);
            }
        }

        // Update execution with planned date and executor
        $execution->planned_date = $request->planned_date;
        $execution->status = 'scheduled';
        $execution->executor_employee_id = $executorEmployeeId;

        if ($request->notes) {
            $execution->notes = $execution->notes
                ? $execution->notes."\n\n[Planung] ".$request->notes
                : '[Planung] '.$request->notes;
        }

        $execution->save();

        // Send notification to target employee's user (if linked)
        if ($targetEmployee->user) {
            $targetEmployee->user->notify(
                new EventPlannedNotification($execution, $currentEmployee)
            );
        }

        // If executor is different, also notify executor
        if ($executorEmployeeId !== $currentEmployee->id && $executorEmployeeId !== $targetEmployee->id) {
            $executorEmployee = Employee::find($executorEmployeeId);
            if ($executorEmployee && $executorEmployee->user) {
                $executorEmployee->user->notify(
                    new EventPlannedNotification($execution, $currentEmployee)
                );
            }
        }

        Log::info('Event scheduled', [
            'planner_employee_id' => $currentEmployee->id,
            'executor_employee_id' => $executorEmployeeId,
            'execution_id' => $execution->id,
            'planned_date' => $request->planned_date,
        ]);

        return response()->json([
            'message' => 'Event successfully scheduled',
            'data' => $execution->load([
                'monitoringEvent.monitoringEventType',
                'employeeMonitoring.employee',
                'executorEmployee',
            ]),
        ]);
    }

    /**
     * Unschedule (remove planned date from) a scheduled event execution
     *
     * @OA\Post(
     *     path="/api/v1/personnel/monitoring/unschedule-event/{id}",
     *     tags={"Monitoring Event Planning"},
     *     summary="Remove planned date from a scheduled event (revert to allocated)",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Employee Monitoring Event Execution ID",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Event successfully unscheduled"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Permission denied"
     *     )
     * )
     */
    public function unscheduleEvent(Request $request, $id)
    {
        $user = $request->user();

        if (! $user->employee_id) {
            return response()->json([
                'message' => 'User not linked to an employee',
            ], 401);
        }

        $currentEmployee = Employee::find($user->employee_id);
        $execution = EmployeeMonitoringEventExecution::with([
            'monitoringEvent.monitoringEventType',
            'employeeMonitoring.employee',
        ])->findOrFail($id);

        // Only allow unscheduling if status is 'scheduled' and not yet started/completed
        if ($execution->status !== 'scheduled') {
            return response()->json([
                'message' => 'Only scheduled events can be unscheduled',
            ], 400);
        }

        // Get current employee's functions
        $currentFunctionIds = $currentEmployee->functionAssignments()
            ->pluck('employee_function_id')
            ->toArray();

        if (empty($currentFunctionIds)) {
            return response()->json([
                'message' => 'No functions assigned to current employee',
            ], 403);
        }

        // Check if user has can_plan permission for this event type
        $hasPermission = FunctionMonitoringEventTypePermission::whereIn('employee_function_id', $currentFunctionIds)
            ->where('monitoring_event_type_id', $execution->monitoringEvent->monitoring_event_type_id)
            ->where('can_plan', true)
            ->exists();

        if (! $hasPermission) {
            return response()->json([
                'message' => 'No permission to unschedule this event type',
            ], 403);
        }

        // Revert to allocated status and clear planned_date
        $execution->status = EmployeeMonitoringEventExecution::STATUS_ALLOCATED;
        $execution->planned_date = null;
        $execution->executor_employee_id = null;
        $execution->notes = $execution->notes
            ? $execution->notes."\n\n[Planung aufgehoben] von ".$currentEmployee->full_name
            : '[Planung aufgehoben] von '.$currentEmployee->full_name;
        $execution->save();

        Log::info('Event unscheduled', [
            'employee_id' => $currentEmployee->id,
            'execution_id' => $execution->id,
        ]);

        return response()->json([
            'message' => 'Event successfully unscheduled',
            'data' => $execution->load([
                'monitoringEvent.monitoringEventType',
                'employeeMonitoring.employee',
            ]),
        ]);
    }
}
