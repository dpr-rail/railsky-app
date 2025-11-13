<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class GenericPersonnelController extends Controller
{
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
     *                 @OA\Items(type="object", description="The structure of the object depends on the modelName requested.")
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

        $query = DB::table($modelName);

        if ($since) {
            $query->where('updated_at', '>', $since);
        }

        return response()->json(['data' => $query->get()]);
    }
}
