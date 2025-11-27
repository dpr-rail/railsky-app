<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\EmployeeCompleteResource;
use App\Models\Employee;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/v1/personnel/employees",
     *     tags={"Personnel"},
     *     summary="Get a list of all active employees",
     *     description="Returns a complete list of all active employees with their related data, such as contacts, qualifications, and medical examinations.",
     *     security={{"sanctum":{}}},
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
     *                 @OA\Items(ref="#/components/schemas/EmployeeCompleteResource")
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated"
     *     )
     * )
     */
    public function index(Request $request)
    {
        $request->validate([
            'updated_since' => 'sometimes|date',
        ]);

        $since = $request->input('updated_since');

        $query = Employee::query();

        // Delta sync: only get updated employees
        if ($since) {
            $query->where('updated_at', '>', $since);
        }

        // Load all relationships for complete offline data
        $employees = $query->with([
            'divisionAssignments',
            'functionAssignments',
            'qualifications',
            'medicalExaminations',
            'languageSkills',
            'monitorings',
            'suspensions',
            'drivingLicenses',
            'additionalCertificates',
            'actionPlans',
            'actionPlanTasks',
            'securityEvents',
        ])->get();

        \Log::info('EmployeeController: Returned '.$employees->count().' employees'.($since ? ' updated since '.$since : ''));

        return response()->json(['data' => EmployeeCompleteResource::collection($employees)]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/personnel/employees/{id}",
     *     tags={"Personnel"},
     *     summary="Get a specific employee by ID",
     *     description="Returns a single employee with all related data.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="The ID of the employee",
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
     *             @OA\Property(property="data", ref="#/components/schemas/Employee")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Employee not found")
     * )
     */
    public function show($id)
    {
        $employee = Employee::with([
            'divisionAssignments',
            'functionAssignments',
            'qualifications',
            'medicalExaminations',
            'languageSkills',
            'monitorings',
            'suspensions',
            'drivingLicenses',
            'additionalCertificates',
            'actionPlans',
            'actionPlanTasks',
            'securityEvents',
        ])->find($id);

        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        return response()->json(['data' => new EmployeeCompleteResource($employee)]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/personnel/employees",
     *     tags={"Personnel"},
     *     summary="Create a new employee",
     *     description="Creates a new employee record.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         description="Employee data",
     *
     *         @OA\JsonContent(ref="#/components/schemas/Employee")
     *     ),
     *
     *     @OA\Response(
     *         response=201,
     *         description="Employee created successfully",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="data", ref="#/components/schemas/Employee"),
     *             @OA\Property(property="message", type="string", example="Employee created successfully")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'personnel_number' => 'required|string|max:50',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'date_of_birth' => 'required|date',
            'place_of_birth' => 'nullable|string|max:255',
            'nationality_id' => 'nullable|integer|exists:nationalities,id',
            'gender' => 'nullable|in:male,female,diverse',
            'marital_status' => 'nullable|in:single,married,divorced,widowed',
            'hire_date' => 'required|date',
            'termination_date' => 'nullable|date',
            'employment_status' => 'nullable|in:active,inactive,terminated',
            'supervisor_id' => 'nullable|integer|exists:employees,id',
        ]);

        $validated['tenant_id'] = auth()->user()->tenant_id;

        $employee = Employee::create($validated);

        return response()->json([
            'data' => new EmployeeCompleteResource($employee),
            'message' => 'Employee created successfully',
        ], 201);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/personnel/employees/{id}",
     *     tags={"Personnel"},
     *     summary="Update an existing employee",
     *     description="Updates an existing employee record.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="The ID of the employee",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\RequestBody(
     *         required=true,
     *         description="Employee data to update",
     *
     *         @OA\JsonContent(ref="#/components/schemas/Employee")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Employee updated successfully",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="data", ref="#/components/schemas/Employee"),
     *             @OA\Property(property="message", type="string", example="Employee updated successfully")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Employee not found"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function update(Request $request, $id)
    {
        $employee = Employee::find($id);

        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        $validated = $request->validate([
            'personnel_number' => 'sometimes|string|max:50',
            'first_name' => 'sometimes|string|max:255',
            'last_name' => 'sometimes|string|max:255',
            'date_of_birth' => 'sometimes|date',
            'place_of_birth' => 'nullable|string|max:255',
            'nationality_id' => 'nullable|integer|exists:nationalities,id',
            'gender' => 'nullable|in:male,female,diverse',
            'marital_status' => 'nullable|in:single,married,divorced,widowed',
            'hire_date' => 'sometimes|date',
            'termination_date' => 'nullable|date',
            'employment_status' => 'nullable|in:active,inactive,terminated',
            'supervisor_id' => 'nullable|integer|exists:employees,id',
        ]);

        $employee->update($validated);

        return response()->json([
            'data' => new EmployeeCompleteResource($employee),
            'message' => 'Employee updated successfully',
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/personnel/employees/by-email/{email}",
     *     tags={"Personnel"},
     *     summary="Get employee by email address",
     *     description="Returns a single employee identified by email address.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="email",
     *         in="path",
     *         required=true,
     *         description="The email address of the employee",
     *
     *         @OA\Schema(type="string", format="email", example="john.doe@example.com")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="data", ref="#/components/schemas/Employee")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Employee not found")
     * )
     */
    public function showByEmail($email)
    {
        // URL decode the email parameter
        $email = urldecode($email);

        $employee = Employee::with([
            'divisionAssignments',
            'functionAssignments',
            'qualifications',
            'medicalExaminations',
            'languageSkills',
            'monitorings',
            'suspensions',
            'drivingLicenses',
            'additionalCertificates',
            'actionPlans',
            'actionPlanTasks',
            'securityEvents',
        ])->where('email', $email)->first();

        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        return response()->json(['data' => new EmployeeCompleteResource($employee)]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/personnel/employees/by-personnel-number/{personnelNumber}",
     *     tags={"Personnel"},
     *     summary="Get employee by personnel number",
     *     description="Returns a single employee identified by personnel number.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="personnelNumber",
     *         in="path",
     *         required=true,
     *         description="The personnel number of the employee",
     *
     *         @OA\Schema(type="string", example="EMP-001")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="data", ref="#/components/schemas/Employee")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Employee not found")
     * )
     */
    public function showByPersonnelNumber($personnelNumber)
    {
        $employee = Employee::with([
            'divisionAssignments',
            'functionAssignments',
            'qualifications',
            'medicalExaminations',
            'languageSkills',
            'monitorings',
            'suspensions',
            'drivingLicenses',
            'additionalCertificates',
            'actionPlans',
            'actionPlanTasks',
            'securityEvents',
        ])->where('employee_number', $personnelNumber)->first();

        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        return response()->json(['data' => new EmployeeCompleteResource($employee)]);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/personnel/employees/by-email/{email}",
     *     tags={"Personnel"},
     *     summary="Update employee by email address",
     *     description="Updates an employee identified by email address.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="email",
     *         in="path",
     *         required=true,
     *         description="The email address of the employee",
     *
     *         @OA\Schema(type="string", format="email")
     *     ),
     *
     *     @OA\RequestBody(
     *         required=true,
     *         description="Employee data to update",
     *
     *         @OA\JsonContent(ref="#/components/schemas/Employee")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Employee updated successfully",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="data", ref="#/components/schemas/Employee"),
     *             @OA\Property(property="message", type="string", example="Employee updated successfully")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Employee not found"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function updateByEmail(Request $request, $email)
    {
        // URL decode the email parameter
        $email = urldecode($email);

        $employee = Employee::where('email', $email)->first();

        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        $validated = $request->validate([
            'personnel_number' => 'sometimes|string|max:50',
            'first_name' => 'sometimes|string|max:255',
            'last_name' => 'sometimes|string|max:255',
            'date_of_birth' => 'sometimes|date',
            'place_of_birth' => 'nullable|string|max:255',
            'nationality_id' => 'nullable|integer|exists:nationalities,id',
            'gender' => 'nullable|in:male,female,diverse',
            'marital_status' => 'nullable|in:single,married,divorced,widowed',
            'hire_date' => 'sometimes|date',
            'termination_date' => 'nullable|date',
            'employment_status' => 'nullable|in:active,inactive,terminated',
            'supervisor_id' => 'nullable|integer|exists:employees,id',
        ]);

        $employee->update($validated);

        return response()->json([
            'data' => new EmployeeCompleteResource($employee),
            'message' => 'Employee updated successfully',
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/personnel/employees/by-personnel-number/{personnelNumber}",
     *     tags={"Personnel"},
     *     summary="Update employee by personnel number",
     *     description="Updates an employee identified by personnel number.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="personnelNumber",
     *         in="path",
     *         required=true,
     *         description="The personnel number of the employee",
     *
     *         @OA\Schema(type="string")
     *     ),
     *
     *     @OA\RequestBody(
     *         required=true,
     *         description="Employee data to update",
     *
     *         @OA\JsonContent(ref="#/components/schemas/Employee")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Employee updated successfully",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="data", ref="#/components/schemas/Employee"),
     *             @OA\Property(property="message", type="string", example="Employee updated successfully")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Employee not found"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function updateByPersonnelNumber(Request $request, $personnelNumber)
    {
        $employee = Employee::where('employee_number', $personnelNumber)->first();

        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        $validated = $request->validate([
            'personnel_number' => 'sometimes|string|max:50',
            'first_name' => 'sometimes|string|max:255',
            'last_name' => 'sometimes|string|max:255',
            'date_of_birth' => 'sometimes|date',
            'place_of_birth' => 'nullable|string|max:255',
            'nationality_id' => 'nullable|integer|exists:nationalities,id',
            'gender' => 'nullable|in:male,female,diverse',
            'marital_status' => 'nullable|in:single,married,divorced,widowed',
            'hire_date' => 'sometimes|date',
            'termination_date' => 'nullable|date',
            'employment_status' => 'nullable|in:active,inactive,terminated',
            'supervisor_id' => 'nullable|integer|exists:employees,id',
        ]);

        $employee->update($validated);

        return response()->json([
            'data' => new EmployeeCompleteResource($employee),
            'message' => 'Employee updated successfully',
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/personnel/employees/by-email/{email}",
     *     tags={"Personnel"},
     *     summary="Delete employee by email address",
     *     description="Soft deletes an employee identified by email address.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="email",
     *         in="path",
     *         required=true,
     *         description="The email address of the employee",
     *
     *         @OA\Schema(type="string", format="email")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Employee deleted successfully",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="message", type="string", example="Employee deleted successfully")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Employee not found")
     * )
     */
    public function destroyByEmail($email)
    {
        // URL decode the email parameter
        $email = urldecode($email);

        $employee = Employee::where('email', $email)->first();

        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        $employee->delete();

        return response()->json(['message' => 'Employee deleted successfully']);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/personnel/employees/by-personnel-number/{personnelNumber}",
     *     tags={"Personnel"},
     *     summary="Delete employee by personnel number",
     *     description="Soft deletes an employee identified by personnel number.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="personnelNumber",
     *         in="path",
     *         required=true,
     *         description="The personnel number of the employee",
     *
     *         @OA\Schema(type="string")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Employee deleted successfully",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="message", type="string", example="Employee deleted successfully")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Employee not found")
     * )
     */
    public function destroyByPersonnelNumber($personnelNumber)
    {
        $employee = Employee::where('employee_number', $personnelNumber)->first();

        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        $employee->delete();

        return response()->json(['message' => 'Employee deleted successfully']);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/personnel/employees/{id}",
     *     tags={"Personnel"},
     *     summary="Delete an employee",
     *     description="Soft deletes an employee record.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="The ID of the employee",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Employee deleted successfully",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="message", type="string", example="Employee deleted successfully")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Employee not found")
     * )
     */
    public function destroy($id)
    {
        $employee = Employee::find($id);

        if (! $employee) {
            return response()->json(['error' => 'Employee not found'], 404);
        }

        $employee->delete();

        return response()->json(['message' => 'Employee deleted successfully']);
    }
}
