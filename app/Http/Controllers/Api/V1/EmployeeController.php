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
}
