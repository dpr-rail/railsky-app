<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InfElement;
use App\Services\OccupancyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Occupancy reports of external systems (track sensors etc.) for service facilities and tracks.
 * Module: Infrastructure — authenticated by integration client token (IntegrationClientAuth).
 */
class OccupancyApiController extends Controller
{
    public function __construct(private readonly OccupancyService $service) {}

    /**
     * @OA\Post(
     *     path="/api/v1/service-facilities/occupancy",
     *     summary="Report occupancy of one or several elements (Infrastructure)",
     *     tags={"Infrastructure"},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         example={"reports":{{"external_ref":"sensor-gleis-3","state":"partial","occupied_percent":40,"measured_at":"2026-12-01T10:15:00Z"}}}
     *     )),
     *
     *     @OA\Response(response=200, description="Per report: accepted or error"),
     *     @OA\Response(response=401, description="Invalid token")
     * )
     *
     * Accepts a single report or {"reports": [...]}. Each report: element_id | external_ref | code,
     * state (free|partial|occupied), occupied_length_m?, occupied_percent?, measured_at?, source?.
     */
    public function store(Request $request): JsonResponse
    {
        $client = $request->attributes->get('integration_client');
        $reports = $request->has('reports') ? (array) $request->input('reports') : [$request->all()];

        if (count($reports) > 500) {
            return response()->json(['error' => 'At most 500 reports per request.'], 422);
        }

        $results = [];
        $ok = 0;
        foreach (array_values($reports) as $i => $report) {
            try {
                $row = $this->service->record(is_array($report) ? $report : [], $client);
                $results[] = ['index' => $i, 'status' => 'accepted', 'element_id' => $row->element_id, 'id' => $row->id];
                $ok++;
            } catch (ValidationException $e) {
                $results[] = ['index' => $i, 'status' => 'error', 'errors' => $e->errors()];
            }
        }

        return response()->json(['accepted' => $ok, 'failed' => count($reports) - $ok, 'results' => $results], $ok === 0 && $reports ? 422 : 200);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/service-facilities/occupancy",
     *     summary="Current occupancy of service facilities (Infrastructure)",
     *     tags={"Infrastructure"},
     *
     *     @OA\Response(response=200, description="Current occupancy per service facility")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = InfElement::serviceFacilities()->orderBy('id');
        if ($request->filled('element_id')) {
            $query->where('id', $request->integer('element_id'));
        }
        if ($request->filled('external_ref')) {
            $query->where('external_ref', $request->input('external_ref'));
        }

        return response()->json(['data' => $query->get(['id', 'code', 'name', 'external_ref', 'current_occupancy_state as state', 'current_occupied_length_m as occupied_length_m', 'current_occupied_percent as occupied_percent', 'occupancy_updated_at as measured_at'])]);
    }
}
