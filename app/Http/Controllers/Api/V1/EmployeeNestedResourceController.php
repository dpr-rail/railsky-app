<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\AuthorizesPersonnelTables;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Controller for nested employee resources (e.g., /employees/{employeeId}/qualifications/{id})
 */
class EmployeeNestedResourceController extends Controller
{
    use AuthorizesPersonnelTables;

    /**
     * Mapping of resource names to table names and model names
     */
    protected array $resourceMap = [
        'qualifications' => 'employee_qualifications',
        'division-assignments' => 'employee_division_assignments',
        'function-assignments' => 'employee_function_assignments',
        'medical-examinations' => 'medical_examinations',
        'language-skills' => 'language_skills',
        'suspensions' => 'employee_suspensions',
        'monitorings' => 'employee_monitorings',
        'driving-licenses' => 'driving_licenses',
        'additional-certificates' => 'additional_certificates',
        'action-plans' => 'employee_action_plans',
    ];

    /**
     * Permission check for one employee's nested records. Management permission
     * covers everything; an employee without it may only read their own records
     * on tables that allow self-service.
     */
    private function denyEmployeeAccess(string $table, string $action, int $employeeId): ?JsonResponse
    {
        if ($this->canManage($table, $action)) {
            return null;
        }
        if ($action === 'view' && isset(self::OWNER_COLUMNS[$table]) && (int) auth()->user()?->employee_id === $employeeId) {
            return null;
        }

        return response()->json(['error' => 'Forbidden'], 403);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/personnel/employees/{employeeId}/{resourceType}",
     *     tags={"Personnel - Nested Resources"},
     *     summary="Get all related resources for an employee",
     *     description="Fetches all records of a specific type (qualifications, assignments, etc.) for a given employee.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="employeeId",
     *         in="path",
     *         required=true,
     *         description="The ID of the employee",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\Parameter(
     *         name="resourceType",
     *         in="path",
     *         required=true,
     *         description="The type of resource to retrieve",
     *
     *         @OA\Schema(
     *             type="string",
     *             enum={
     *                 "qualifications",
     *                 "division-assignments",
     *                 "function-assignments",
     *                 "medical-examinations",
     *                 "language-skills",
     *                 "suspensions",
     *                 "monitorings",
     *                 "driving-licenses",
     *                 "additional-certificates",
     *                 "action-plans",
     *                 "security-events"
     *             }
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Employee or resource type not found")
     * )
     */
    public function index($employeeId, $resourceType)
    {
        $employee = Employee::find($employeeId);
        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        $tableName = $this->resourceMap[$resourceType] ?? null;
        if (! $tableName) {
            return response()->json(['error' => 'Invalid resource type'], 404);
        }

        if ($denied = $this->denyEmployeeAccess($tableName, 'view', $employee->id)) {
            return $denied;
        }

        $records = DB::table($tableName)
            ->where('employee_id', $employeeId)
            ->get();

        return response()->json(['data' => $records]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/personnel/employees/{employeeId}/{resourceType}/{id}",
     *     tags={"Personnel - Nested Resources"},
     *     summary="Get a specific related resource for an employee",
     *     description="Fetches a single record of a specific type for a given employee.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="employeeId",
     *         in="path",
     *         required=true,
     *         description="The ID of the employee",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\Parameter(
     *         name="resourceType",
     *         in="path",
     *         required=true,
     *         description="The type of resource",
     *
     *         @OA\Schema(
     *             type="string",
     *             enum={
     *                 "qualifications",
     *                 "division-assignments",
     *                 "function-assignments",
     *                 "medical-examinations",
     *                 "language-skills",
     *                 "suspensions",
     *                 "monitorings",
     *                 "driving-licenses",
     *                 "additional-certificates",
     *                 "action-plans",
     *                 "security-events"
     *             }
     *         )
     *     ),
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="The ID of the resource record",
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
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function show($employeeId, $resourceType, $id)
    {
        $employee = Employee::find($employeeId);
        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        $tableName = $this->resourceMap[$resourceType] ?? null;
        if (! $tableName) {
            return response()->json(['error' => 'Invalid resource type'], 404);
        }

        if ($denied = $this->denyEmployeeAccess($tableName, 'view', $employee->id)) {
            return $denied;
        }

        $record = DB::table($tableName)
            ->where('id', $id)
            ->where('employee_id', $employeeId)
            ->first();

        if (! $record) {
            return response()->json(['error' => 'Record not found'], 404);
        }

        return response()->json(['data' => $record]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/personnel/employees/{employeeId}/{resourceType}",
     *     tags={"Personnel - Nested Resources"},
     *     summary="Create a new related resource for an employee",
     *     description="Creates a new record of a specific type for a given employee.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="employeeId",
     *         in="path",
     *         required=true,
     *         description="The ID of the employee",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\Parameter(
     *         name="resourceType",
     *         in="path",
     *         required=true,
     *         description="The type of resource to create",
     *
     *         @OA\Schema(
     *             type="string",
     *             enum={
     *                 "qualifications",
     *                 "division-assignments",
     *                 "function-assignments",
     *                 "medical-examinations",
     *                 "language-skills",
     *                 "suspensions",
     *                 "monitorings",
     *                 "driving-licenses",
     *                 "additional-certificates",
     *                 "action-plans",
     *                 "security-events"
     *             }
     *         )
     *     ),
     *
     *     @OA\RequestBody(
     *         required=true,
     *         description="Resource data (employee_id will be set automatically)",
     *
     *         @OA\JsonContent(type="object")
     *     ),
     *
     *     @OA\Response(
     *         response=201,
     *         description="Resource created successfully",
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
     *     @OA\Response(response=404, description="Employee not found")
     * )
     */
    public function store($employeeId, $resourceType)
    {
        $employee = Employee::find($employeeId);
        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        $tableName = $this->resourceMap[$resourceType] ?? null;
        if (! $tableName) {
            return response()->json(['error' => 'Invalid resource type'], 404);
        }

        if ($denied = $this->denyEmployeeAccess($tableName, 'create', $employee->id)) {
            return $denied;
        }

        // Strip protected fields that must not come from user input
        $data = array_diff_key($this->writableData($tableName), ['employee_id' => 1]);
        $data['employee_id'] = $employeeId;
        $data['created_at'] = now();
        $data['updated_at'] = now();

        $id = DB::table($tableName)->insertGetId($data);
        $record = DB::table($tableName)->find($id);

        return response()->json([
            'data' => $record,
            'message' => 'Record created successfully',
        ], 201);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/personnel/employees/{employeeId}/{resourceType}/{id}",
     *     tags={"Personnel - Nested Resources"},
     *     summary="Update a related resource for an employee",
     *     description="Updates an existing record of a specific type for a given employee.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="employeeId",
     *         in="path",
     *         required=true,
     *         description="The ID of the employee",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\Parameter(
     *         name="resourceType",
     *         in="path",
     *         required=true,
     *         description="The type of resource",
     *
     *         @OA\Schema(
     *             type="string",
     *             enum={
     *                 "qualifications",
     *                 "division-assignments",
     *                 "function-assignments",
     *                 "medical-examinations",
     *                 "language-skills",
     *                 "suspensions",
     *                 "monitorings",
     *                 "driving-licenses",
     *                 "additional-certificates",
     *                 "action-plans",
     *                 "security-events"
     *             }
     *         )
     *     ),
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="The ID of the resource record",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\RequestBody(
     *         required=true,
     *         description="Resource data to update",
     *
     *         @OA\JsonContent(type="object")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Resource updated successfully",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="data", type="object"),
     *             @OA\Property(property="message", type="string", example="Record updated successfully")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function update($employeeId, $resourceType, $id)
    {
        $employee = Employee::find($employeeId);
        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        $tableName = $this->resourceMap[$resourceType] ?? null;
        if (! $tableName) {
            return response()->json(['error' => 'Invalid resource type'], 404);
        }

        if ($denied = $this->denyEmployeeAccess($tableName, 'update', $employee->id)) {
            return $denied;
        }

        $record = DB::table($tableName)
            ->where('id', $id)
            ->where('employee_id', $employeeId)
            ->first();

        if (! $record) {
            return response()->json(['error' => 'Record not found'], 404);
        }

        // Strip protected fields that must not come from user input
        $data = array_diff_key($this->writableData($tableName), ['employee_id' => 1]);
        $data['updated_at'] = now();

        DB::table($tableName)->where('id', $id)->update($data);
        $updatedRecord = DB::table($tableName)->find($id);

        return response()->json([
            'data' => $updatedRecord,
            'message' => 'Record updated successfully',
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/personnel/employees/{employeeId}/{resourceType}/{id}",
     *     tags={"Personnel - Nested Resources"},
     *     summary="Delete a related resource for an employee",
     *     description="Deletes a record of a specific type for a given employee.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="employeeId",
     *         in="path",
     *         required=true,
     *         description="The ID of the employee",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\Parameter(
     *         name="resourceType",
     *         in="path",
     *         required=true,
     *         description="The type of resource",
     *
     *         @OA\Schema(
     *             type="string",
     *             enum={
     *                 "qualifications",
     *                 "division-assignments",
     *                 "function-assignments",
     *                 "medical-examinations",
     *                 "language-skills",
     *                 "suspensions",
     *                 "monitorings",
     *                 "driving-licenses",
     *                 "additional-certificates",
     *                 "action-plans",
     *                 "security-events"
     *             }
     *         )
     *     ),
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="The ID of the resource record",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Resource deleted successfully",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="message", type="string", example="Record deleted successfully")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function destroy($employeeId, $resourceType, $id)
    {
        $employee = Employee::find($employeeId);
        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        $tableName = $this->resourceMap[$resourceType] ?? null;
        if (! $tableName) {
            return response()->json(['error' => 'Invalid resource type'], 404);
        }

        if ($denied = $this->denyEmployeeAccess($tableName, 'delete', $employee->id)) {
            return $denied;
        }

        $record = DB::table($tableName)
            ->where('id', $id)
            ->where('employee_id', $employeeId)
            ->first();

        if (! $record) {
            return response()->json(['error' => 'Record not found'], 404);
        }

        // Check if table has deleted_at column (soft delete)
        $columns = DB::getSchemaBuilder()->getColumnListing($tableName);

        if (in_array('deleted_at', $columns)) {
            // Soft delete
            DB::table($tableName)->where('id', $id)->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            // Hard delete
            DB::table($tableName)->where('id', $id)->delete();
        }

        return response()->json(['message' => 'Record deleted successfully']);
    }

    // ========== BY EMAIL Methods ==========

    /**
     * @OA\Get(
     *     path="/api/v1/personnel/employees/by-email/{email}/{resourceType}",
     *     tags={"Personnel - Nested Resources"},
     *     summary="Get all related resources for an employee (by email)",
     *     description="Fetches all records of a specific type for an employee identified by email.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="email", in="path", required=true, @OA\Schema(type="string", format="email")),
     *     @OA\Parameter(
     *         name="resourceType",
     *         in="path",
     *         required=true,
     *
     *         @OA\Schema(type="string", enum={
     *             "qualifications", "division-assignments", "function-assignments",
     *             "medical-examinations", "language-skills", "suspensions",
     *             "monitorings", "driving-licenses", "additional-certificates",
     *             "action-plans", "security-events"
     *         })
     *     ),
     *
     *     @OA\Response(response=200, description="Successful operation"),
     *     @OA\Response(response=404, description="Employee not found")
     * )
     */
    public function indexByEmail($email, $resourceType)
    {
        // URL decode the email parameter
        $email = urldecode($email);

        $employee = Employee::where('email', $email)->first();
        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        return $this->index($employee->id, $resourceType);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/personnel/employees/by-email/{email}/{resourceType}/{id}",
     *     tags={"Personnel - Nested Resources"},
     *     summary="Get a specific related resource for an employee (by email)",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="email", in="path", required=true, @OA\Schema(type="string", format="email")),
     *     @OA\Parameter(name="resourceType", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Successful operation")
     * )
     */
    public function showByEmail($email, $resourceType, $id)
    {
        $email = urldecode($email);
        $employee = Employee::where('email', $email)->first();
        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        return $this->show($employee->id, $resourceType, $id);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/personnel/employees/by-email/{email}/{resourceType}",
     *     tags={"Personnel - Nested Resources"},
     *     summary="Create a new related resource for an employee (by email)",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="email", in="path", required=true, @OA\Schema(type="string", format="email")),
     *     @OA\Parameter(name="resourceType", in="path", required=true, @OA\Schema(type="string")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(type="object")),
     *
     *     @OA\Response(response=201, description="Created successfully")
     * )
     */
    public function storeByEmail($email, $resourceType)
    {
        $email = urldecode($email);
        $employee = Employee::where('email', $email)->first();
        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        return $this->store($employee->id, $resourceType);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/personnel/employees/by-email/{email}/{resourceType}/{id}",
     *     tags={"Personnel - Nested Resources"},
     *     summary="Update a related resource for an employee (by email)",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="email", in="path", required=true, @OA\Schema(type="string", format="email")),
     *     @OA\Parameter(name="resourceType", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(type="object")),
     *
     *     @OA\Response(response=200, description="Updated successfully")
     * )
     */
    public function updateByEmail($email, $resourceType, $id)
    {
        $email = urldecode($email);
        $employee = Employee::where('email', $email)->first();
        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        return $this->update($employee->id, $resourceType, $id);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/personnel/employees/by-email/{email}/{resourceType}/{id}",
     *     tags={"Personnel - Nested Resources"},
     *     summary="Delete a related resource for an employee (by email)",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="email", in="path", required=true, @OA\Schema(type="string", format="email")),
     *     @OA\Parameter(name="resourceType", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Deleted successfully")
     * )
     */
    public function destroyByEmail($email, $resourceType, $id)
    {
        $email = urldecode($email);
        $employee = Employee::where('email', $email)->first();
        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        return $this->destroy($employee->id, $resourceType, $id);
    }

    // ========== BY PERSONNEL NUMBER Methods ==========

    /**
     * @OA\Get(
     *     path="/api/v1/personnel/employees/by-personnel-number/{personnelNumber}/{resourceType}",
     *     tags={"Personnel - Nested Resources"},
     *     summary="Get all related resources for an employee (by personnel number)",
     *     description="Fetches all records of a specific type for an employee identified by personnel number.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="personnelNumber", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(
     *         name="resourceType",
     *         in="path",
     *         required=true,
     *
     *         @OA\Schema(type="string", enum={
     *             "qualifications", "division-assignments", "function-assignments",
     *             "medical-examinations", "language-skills", "suspensions",
     *             "monitorings", "driving-licenses", "additional-certificates",
     *             "action-plans", "security-events"
     *         })
     *     ),
     *
     *     @OA\Response(response=200, description="Successful operation"),
     *     @OA\Response(response=404, description="Employee not found")
     * )
     */
    public function indexByPersonnelNumber($personnelNumber, $resourceType)
    {
        $employee = Employee::where('employee_number', $personnelNumber)->first();
        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        return $this->index($employee->id, $resourceType);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/personnel/employees/by-personnel-number/{personnelNumber}/{resourceType}/{id}",
     *     tags={"Personnel - Nested Resources"},
     *     summary="Get a specific related resource for an employee (by personnel number)",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="personnelNumber", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="resourceType", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Successful operation")
     * )
     */
    public function showByPersonnelNumber($personnelNumber, $resourceType, $id)
    {
        $employee = Employee::where('employee_number', $personnelNumber)->first();
        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        return $this->show($employee->id, $resourceType, $id);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/personnel/employees/by-personnel-number/{personnelNumber}/{resourceType}",
     *     tags={"Personnel - Nested Resources"},
     *     summary="Create a new related resource for an employee (by personnel number)",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="personnelNumber", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="resourceType", in="path", required=true, @OA\Schema(type="string")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(type="object")),
     *
     *     @OA\Response(response=201, description="Created successfully")
     * )
     */
    public function storeByPersonnelNumber($personnelNumber, $resourceType)
    {
        $employee = Employee::where('employee_number', $personnelNumber)->first();
        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        return $this->store($employee->id, $resourceType);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/personnel/employees/by-personnel-number/{personnelNumber}/{resourceType}/{id}",
     *     tags={"Personnel - Nested Resources"},
     *     summary="Update a related resource for an employee (by personnel number)",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="personnelNumber", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="resourceType", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(type="object")),
     *
     *     @OA\Response(response=200, description="Updated successfully")
     * )
     */
    public function updateByPersonnelNumber($personnelNumber, $resourceType, $id)
    {
        $employee = Employee::where('employee_number', $personnelNumber)->first();
        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        return $this->update($employee->id, $resourceType, $id);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/personnel/employees/by-personnel-number/{personnelNumber}/{resourceType}/{id}",
     *     tags={"Personnel - Nested Resources"},
     *     summary="Delete a related resource for an employee (by personnel number)",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="personnelNumber", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="resourceType", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Deleted successfully")
     * )
     */
    public function destroyByPersonnelNumber($personnelNumber, $resourceType, $id)
    {
        $employee = Employee::where('employee_number', $personnelNumber)->first();
        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        return $this->destroy($employee->id, $resourceType, $id);
    }
}
