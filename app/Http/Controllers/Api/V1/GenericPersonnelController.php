<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\AuthorizesPersonnelTables;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeMonitoringEventExecution;
use App\Models\FunctionMonitoringEventTypePermission;
use App\Models\MonitoringEvent;
use Illuminate\Support\Facades\DB;

class GenericPersonnelController extends Controller
{
    use AuthorizesPersonnelTables;

    /**
     * @OA\Get(
     *     path="/api/v1/personnel/{modelName}",
     *     tags={"Personnel"},
     *     summary="Get list of personnel-related records",
     *     description="Fetches a list of records for a given personnel-related model. This is a generic endpoint used for various data types.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="modelName",
     *         in="path",
     *         required=true,
     *         description="The name of the model to retrieve.",
     *
     *         @OA\Schema(
     *             type="string",
     *             enum={
     *                 "employee-qualifications",
     *                 "driving-licenses",
     *                 "language-skills",
     *                 "additional-certificates",
     *                 "medical-examinations",
     *                 "function-assignments",
     *                 "division-assignments",
     *                 "suspensions",
     *                 "employee-monitorings",
     *                 "monitoring-events",
     *                 "action-plans",
     *                 "action-plan-tasks",
     *                 "security-events",
     *                 "security-event-involved-persons"
     *             }
     *         )
     *     ),
     *
     *     @OA\Parameter(
     *         name="updated_since",
     *         in="query",
     *         required=false,
     *         description="Fetch records updated since this timestamp (for delta sync). Format: Y-m-d H:i:s",
     *
     *         @OA\Schema(type="string", format="date-time")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *
     *                 @OA\Items(
     *                     oneOf={
     *
     *                         @OA\Schema(ref="#/components/schemas/EmployeeQualification"),
     *                         @OA\Schema(ref="#/components/schemas/DrivingLicense"),
     *                         @OA\Schema(ref="#/components/schemas/AdditionalCertificate"),
     *                         @OA\Schema(ref="#/components/schemas/MedicalExamination"),
     *                         @OA\Schema(ref="#/components/schemas/EmployeeMonitoring"),
     *                         @OA\Schema(ref="#/components/schemas/EmployeeSuspension"),
     *                         @OA\Schema(ref="#/components/schemas/SecurityEvent"),
     *                         @OA\Schema(ref="#/components/schemas/ActionPlan"),
     *                         @OA\Schema(ref="#/components/schemas/ActionPlanTask")
     *                     },
     *                     description="The structure depends on the modelName. See schemas for details."
     *                 )
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Not Found - If the modelName is invalid."
     *     )
     * )
     */
    public function index($modelName)
    {
        request()->validate([
            'updated_since' => 'sometimes|date',
        ]);

        $since = request()->date('updated_since');

        // Special handling for monitoring event executions (function-based filtering)
        if ($modelName === 'employee_monitoring_event_executions') {
            return $this->getMonitoringEventExecutions($since);
        }

        $query = $this->scopeToUser(DB::table($modelName), $modelName, 'view');

        if ($since) {
            $query->where('updated_at', '>', $since);
        }

        return response()->json(['data' => $query->get()]);
    }

    /**
     * Get monitoring event executions filtered by user's employee functions
     *
     * Returns events where:
     * - User is linked to an employee
     * - Employee has functions assigned
     * - Those functions have permissions to view the event's type
     */
    protected function getMonitoringEventExecutions($since = null)
    {
        $user = auth()->user();

        // User must be linked to an employee
        if (! $user || ! $user->employee_id) {
            \Log::info('API: User has no employee_id, returning empty monitoring events');

            return response()->json(['data' => []]);
        }

        $employee = Employee::find($user->employee_id);
        if (! $employee) {
            return response()->json(['data' => []]);
        }

        // Get employee's function IDs
        $functionIds = $employee->functionAssignments()
            ->pluck('employee_function_id')
            ->toArray();

        \Log::info('API: Employee function IDs', ['employee_id' => $employee->id, 'function_ids' => $functionIds]);

        if (empty($functionIds)) {
            \Log::info('API: Employee has no functions, returning empty monitoring events');

            return response()->json(['data' => []]);
        }

        // Get event type IDs that these functions have permission to view
        $allowedEventTypeIds = FunctionMonitoringEventTypePermission::whereIn('employee_function_id', $functionIds)
            ->where('can_view', true)
            ->pluck('monitoring_event_type_id')
            ->toArray();

        \Log::info('API: Allowed event type IDs', ['event_type_ids' => $allowedEventTypeIds]);

        if (empty($allowedEventTypeIds)) {
            \Log::info('API: No event type permissions for employee functions, returning empty monitoring events');

            return response()->json(['data' => []]);
        }

        // Get monitoring events of allowed types
        $allowedMonitoringEventIds = MonitoringEvent::whereIn('monitoring_event_type_id', $allowedEventTypeIds)
            ->pluck('id')
            ->toArray();

        \Log::info('API: Allowed monitoring event IDs', ['monitoring_event_ids' => $allowedMonitoringEventIds]);

        // Query executions with icon from monitoring_event_types
        // NOTE: We include completed events so the mobile app can see the full history
        $query = EmployeeMonitoringEventExecution::query()
            ->select('employee_monitoring_event_executions.*', 'monitoring_event_types.icon as event_type_icon')
            ->leftJoin('monitoring_events', 'employee_monitoring_event_executions.monitoring_event_id', '=', 'monitoring_events.id')
            ->leftJoin('monitoring_event_types', 'monitoring_events.monitoring_event_type_id', '=', 'monitoring_event_types.id')
            ->whereIn('employee_monitoring_event_executions.monitoring_event_id', $allowedMonitoringEventIds)
            ->with('criteriaResults'); // Load criteria results for each execution

        if ($since) {
            $query->where('employee_monitoring_event_executions.updated_at', '>', $since);
        }

        $executions = $query->get();

        \Log::info('API: Returned '.$executions->count().' monitoring event executions for employee '.$employee->id);

        // Log criteria_results for debugging
        if ($executions->count() > 0) {
            $firstExec = $executions->first();
            \Log::info('API: First execution has criteriaResults', [
                'execution_id' => $firstExec->id,
                'has_criteria_results' => $firstExec->criteriaResults !== null,
                'criteria_count' => $firstExec->criteriaResults ? $firstExec->criteriaResults->count() : 0,
            ]);
        }

        return response()->json(['data' => $executions]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/personnel/{modelName}/{id}",
     *     tags={"Personnel"},
     *     summary="Get a specific personnel record by ID",
     *     description="Fetches a single record for a given personnel-related model by its ID.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="modelName",
     *         in="path",
     *         required=true,
     *         description="The name of the model to retrieve.",
     *
     *         @OA\Schema(
     *             type="string",
     *             enum={
     *                 "employee-qualifications",
     *                 "driving-licenses",
     *                 "language-skills",
     *                 "additional-certificates",
     *                 "medical-examinations",
     *                 "function-assignments",
     *                 "division-assignments",
     *                 "suspensions",
     *                 "employee-monitorings",
     *                 "monitoring-events",
     *                 "action-plans",
     *                 "action-plan-tasks",
     *                 "security-events",
     *                 "security-event-involved-persons"
     *             }
     *         )
     *     ),
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="The ID of the record to retrieve.",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(
     *                 property="data",
     *                 oneOf={
     *
     *                     @OA\Schema(ref="#/components/schemas/EmployeeQualification"),
     *                     @OA\Schema(ref="#/components/schemas/DrivingLicense"),
     *                     @OA\Schema(ref="#/components/schemas/AdditionalCertificate"),
     *                     @OA\Schema(ref="#/components/schemas/MedicalExamination"),
     *                     @OA\Schema(ref="#/components/schemas/EmployeeMonitoring"),
     *                     @OA\Schema(ref="#/components/schemas/EmployeeSuspension"),
     *                     @OA\Schema(ref="#/components/schemas/SecurityEvent"),
     *                     @OA\Schema(ref="#/components/schemas/ActionPlan"),
     *                     @OA\Schema(ref="#/components/schemas/ActionPlanTask")
     *                 },
     *                 description="The structure depends on the modelName. See schemas for details."
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    // Route parameters are passed positionally: the URI segment {id} comes before the
    // ->defaults('modelName') value, so $id must be the first argument.
    public function show($id, $modelName)
    {
        $record = $this->scopeToUser(DB::table($modelName), $modelName, 'view')->where('id', $id)->first();

        if (! $record) {
            return response()->json(['error' => 'Record not found'], 404);
        }

        return response()->json(['data' => $record]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/personnel/{modelName}",
     *     tags={"Personnel"},
     *     summary="Create a new personnel record",
     *     description="Creates a new record for a given personnel-related model.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="modelName",
     *         in="path",
     *         required=true,
     *         description="The name of the model to create.",
     *
     *         @OA\Schema(
     *             type="string",
     *             enum={
     *                 "employee-qualifications",
     *                 "driving-licenses",
     *                 "language-skills",
     *                 "additional-certificates",
     *                 "medical-examinations",
     *                 "function-assignments",
     *                 "division-assignments",
     *                 "suspensions",
     *                 "employee-monitorings",
     *                 "monitoring-events",
     *                 "action-plans",
     *                 "action-plan-tasks",
     *                 "security-events",
     *                 "security-event-involved-persons"
     *             }
     *         )
     *     ),
     *
     *     @OA\RequestBody(
     *         required=true,
     *         description="The data for the new record. Fields depend on the modelName. See schemas for field details.",
     *
     *         @OA\JsonContent(
     *             oneOf={
     *
     *                 @OA\Schema(ref="#/components/schemas/EmployeeQualification"),
     *                 @OA\Schema(ref="#/components/schemas/DrivingLicense"),
     *                 @OA\Schema(ref="#/components/schemas/AdditionalCertificate"),
     *                 @OA\Schema(ref="#/components/schemas/MedicalExamination"),
     *                 @OA\Schema(ref="#/components/schemas/EmployeeMonitoring"),
     *                 @OA\Schema(ref="#/components/schemas/EmployeeSuspension"),
     *                 @OA\Schema(ref="#/components/schemas/SecurityEvent"),
     *                 @OA\Schema(ref="#/components/schemas/ActionPlan"),
     *                 @OA\Schema(ref="#/components/schemas/ActionPlanTask")
     *             }
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=201,
     *         description="Record created successfully",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="data", type="object"),
     *             @OA\Property(property="message", type="string", example="Record created successfully")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function store($modelName)
    {
        // Only real, non-protected columns
        $data = $this->writableData($modelName);

        if (! $this->canManage($modelName, 'create') && ! $this->canManage($modelName, 'update')) {
            // Self-service: the new row must belong to the user's own employee record.
            if (! $this->ownsRow($modelName, $data)) {
                return response()->json(['error' => 'Forbidden: you may only create records for yourself.'], 403);
            }
        }

        // Add timestamps
        $data['created_at'] = now();
        $data['updated_at'] = now();

        $id = DB::table($modelName)->insertGetId($data);

        $record = DB::table($modelName)->find($id);

        return response()->json([
            'data' => $record,
            'message' => 'Record created successfully',
        ], 201);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/personnel/{modelName}/{id}",
     *     tags={"Personnel"},
     *     summary="Update an existing personnel record",
     *     description="Updates an existing record for a given personnel-related model.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="modelName",
     *         in="path",
     *         required=true,
     *         description="The name of the model to update.",
     *
     *         @OA\Schema(
     *             type="string",
     *             enum={
     *                 "employee-qualifications",
     *                 "driving-licenses",
     *                 "language-skills",
     *                 "additional-certificates",
     *                 "medical-examinations",
     *                 "function-assignments",
     *                 "division-assignments",
     *                 "suspensions",
     *                 "employee-monitorings",
     *                 "monitoring-events",
     *                 "action-plans",
     *                 "action-plan-tasks",
     *                 "security-events",
     *                 "security-event-involved-persons"
     *             }
     *         )
     *     ),
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="The ID of the record to update.",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\RequestBody(
     *         required=true,
     *         description="The data to update. Fields depend on the modelName. See schemas for field details.",
     *
     *         @OA\JsonContent(
     *             oneOf={
     *
     *                 @OA\Schema(ref="#/components/schemas/EmployeeQualification"),
     *                 @OA\Schema(ref="#/components/schemas/DrivingLicense"),
     *                 @OA\Schema(ref="#/components/schemas/AdditionalCertificate"),
     *                 @OA\Schema(ref="#/components/schemas/MedicalExamination"),
     *                 @OA\Schema(ref="#/components/schemas/EmployeeMonitoring"),
     *                 @OA\Schema(ref="#/components/schemas/EmployeeSuspension"),
     *                 @OA\Schema(ref="#/components/schemas/SecurityEvent"),
     *                 @OA\Schema(ref="#/components/schemas/ActionPlan"),
     *                 @OA\Schema(ref="#/components/schemas/ActionPlanTask")
     *             }
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Record updated successfully",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(
     *                 property="data",
     *                 oneOf={
     *
     *                     @OA\Schema(ref="#/components/schemas/EmployeeQualification"),
     *                     @OA\Schema(ref="#/components/schemas/DrivingLicense"),
     *                     @OA\Schema(ref="#/components/schemas/AdditionalCertificate"),
     *                     @OA\Schema(ref="#/components/schemas/MedicalExamination"),
     *                     @OA\Schema(ref="#/components/schemas/EmployeeMonitoring"),
     *                     @OA\Schema(ref="#/components/schemas/EmployeeSuspension"),
     *                     @OA\Schema(ref="#/components/schemas/SecurityEvent"),
     *                     @OA\Schema(ref="#/components/schemas/ActionPlan"),
     *                     @OA\Schema(ref="#/components/schemas/ActionPlanTask")
     *                 }
     *             ),
     *
     *             @OA\Property(property="message", type="string", example="Record updated successfully")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Not Found"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    // Route parameters are passed positionally: the URI segment {id} comes before the
    // ->defaults('modelName') value, so $id must be the first argument.
    public function update($id, $modelName)
    {
        $record = $this->scopeToUser(DB::table($modelName), $modelName, 'update')->where('id', $id)->first();

        if (! $record) {
            return response()->json(['error' => 'Record not found'], 404);
        }

        // Only real, non-protected columns
        $data = $this->writableData($modelName);

        if (! $this->canManage($modelName, 'update')) {
            // Self-service: the row has to stay the user's own.
            if (! $this->ownsRow($modelName, array_merge((array) $record, $data))) {
                return response()->json(['error' => 'Forbidden: you may only change your own records.'], 403);
            }
        }

        $data['updated_at'] = now();

        DB::table($modelName)->where('id', $id)->update($data);

        $updatedRecord = DB::table($modelName)->find($id);

        return response()->json([
            'data' => $updatedRecord,
            'message' => 'Record updated successfully',
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/personnel/{modelName}/{id}",
     *     tags={"Personnel"},
     *     summary="Delete a personnel record",
     *     description="Deletes a record for a given personnel-related model. Performs soft delete if available.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="modelName",
     *         in="path",
     *         required=true,
     *         description="The name of the model to delete from.",
     *
     *         @OA\Schema(
     *             type="string",
     *             enum={
     *                 "employee-qualifications",
     *                 "driving-licenses",
     *                 "language-skills",
     *                 "additional-certificates",
     *                 "medical-examinations",
     *                 "function-assignments",
     *                 "division-assignments",
     *                 "suspensions",
     *                 "employee-monitorings",
     *                 "monitoring-events",
     *                 "action-plans",
     *                 "action-plan-tasks",
     *                 "security-events",
     *                 "security-event-involved-persons"
     *             }
     *         )
     *     ),
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="The ID of the record to delete.",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Record deleted successfully",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="message", type="string", example="Record deleted successfully")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    // Route parameters are passed positionally: the URI segment {id} comes before the
    // ->defaults('modelName') value, so $id must be the first argument.
    public function destroy($id, $modelName)
    {
        if (! $this->canManage($modelName, 'delete')) {
            return response()->json(['error' => 'Forbidden: deleting records requires management rights.'], 403);
        }

        $record = DB::table($modelName)->find($id);

        if (! $record) {
            return response()->json(['error' => 'Record not found'], 404);
        }

        // Check if table has deleted_at column (soft delete)
        $columns = DB::getSchemaBuilder()->getColumnListing($modelName);

        if (in_array('deleted_at', $columns)) {
            // Soft delete
            DB::table($modelName)->where('id', $id)->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            // Hard delete
            DB::table($modelName)->where('id', $id)->delete();
        }

        return response()->json(['message' => 'Record deleted successfully']);
    }
}
