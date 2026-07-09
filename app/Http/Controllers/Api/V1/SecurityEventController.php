<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\SecurityEventResource;
use App\Models\SecurityEvent;
use Illuminate\Http\Request;

class SecurityEventController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/v1/security-events",
     *     summary="List Security Events",
     *     description="Get a list of security events (CSM/ASLP) that the authenticated user is authorized to see.",
     *     operationId="listSecurityEvents",
     *     tags={"Security Events"},
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="status_id", in="query", description="Filter by status", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="severity_level_id", in="query", description="Filter by severity", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="assigned_to_me", in="query", description="Show only events assigned to me", @OA\Schema(type="boolean")),
     *
     *     @OA\Response(response=200, description="Successful operation"),
     *     @OA\Response(response=403, description="No active subscription")
     * )
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = SecurityEvent::with([
            'eventType',
            'severityLevel',
            'eventStatus',
            'reportedByEmployee',
            'assignedToEmployee',
            'closedByEmployee',
            'involvedPersons.employee',
        ]);

        // Apply authorization filters
        if (! $user->hasRole('tenant_admin')) {
            $query->where(function ($q) use ($user) {
                $q->where('reported_by_employee_id', $user->employee_id)
                    ->orWhere('assigned_to_employee_id', $user->employee_id);
            });
        }

        // Optional filters
        if ($request->has('status_id')) {
            $query->where('event_status_id', $request->status_id);
        }

        if ($request->has('severity_level_id')) {
            $query->where('severity_level_id', $request->severity_level_id);
        }

        if ($request->has('assigned_to_me') && $request->assigned_to_me) {
            $query->where('assigned_to_employee_id', $user->employee_id);
        }

        if ($request->has('requires_attention') && $request->requires_attention) {
            $query->whereHas('severityLevel', function ($q) {
                $q->where('requires_immediate_escalation', true);
            });
        }

        return SecurityEventResource::collection(
            $query->orderBy('occurrence_date', 'desc')->paginate(50)
        );
    }

    /**
     * @OA\Get(
     *     path="/api/v1/security-events/{id}",
     *     summary="Get Security Event Details",
     *     description="Retrieve detailed information about a specific security event including involved persons.",
     *     operationId="getSecurityEvent",
     *     tags={"Security Events"},
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, description="Security Event ID", @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Successful operation"),
     *     @OA\Response(response=403, description="Unauthorized or no subscription"),
     *     @OA\Response(response=404, description="Security event not found")
     * )
     */
    public function show(Request $request, SecurityEvent $securityEvent)
    {
        $user = $request->user();

        // Check authorization
        if (! $user->hasRole('tenant_admin')) {
            if ($securityEvent->reported_by_employee_id !== $user->employee_id &&
                $securityEvent->assigned_to_employee_id !== $user->employee_id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        }

        $securityEvent->load([
            'eventType',
            'severityLevel',
            'eventStatus',
            'reportedByEmployee',
            'assignedToEmployee',
            'closedByEmployee',
            'involvedPersons.employee',
        ]);

        return new SecurityEventResource($securityEvent);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/security-events",
     *     summary="Create Security Event",
     *     description="Create a new security event (CSM/ASLP incident report).",
     *     operationId="createSecurityEvent",
     *     tags={"Security Events"},
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"title","description","event_type_id","severity_level_id","occurrence_date","location"},
     *
     *         @OA\Property(property="title", type="string"),
     *         @OA\Property(property="description", type="string"),
     *         @OA\Property(property="event_type_id", type="integer"),
     *         @OA\Property(property="severity_level_id", type="integer"),
     *         @OA\Property(property="occurrence_date", type="string", format="date"),
     *         @OA\Property(property="location", type="string"),
     *         @OA\Property(property="csm_classification", type="string")
     *     )),
     *
     *     @OA\Response(response=201, description="Security event created"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'event_type_id' => 'required|exists:event_types,id',
            'severity_level_id' => 'required|exists:severity_levels,id',
            'occurrence_date' => 'required|date',
            'occurrence_time' => 'nullable|date_format:H:i:s',
            'location' => 'required|string|max:255',
            'immediate_actions_taken' => 'nullable|string',
            'csm_classification' => 'nullable|in:'.implode(',', array_keys(SecurityEvent::CSM_CLASSIFICATIONS)),
            'involved_persons' => 'nullable|array',
            'involved_persons.*.employee_id' => 'required|exists:employees,id',
            'involved_persons.*.involvement_type' => 'required|string',
            'involved_persons.*.responsibility_level' => 'nullable|string',
            'involved_persons.*.role_description' => 'nullable|string',
            'involved_persons.*.statement' => 'nullable|string',
        ]);

        $user = $request->user();

        // Create security event
        $securityEvent = SecurityEvent::create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'event_type_id' => $validated['event_type_id'],
            'severity_level_id' => $validated['severity_level_id'],
            'occurrence_date' => $validated['occurrence_date'],
            'occurrence_time' => $validated['occurrence_time'] ?? null,
            'location' => $validated['location'],
            'reported_by_employee_id' => $user->employee_id,
            'immediate_actions_taken' => $validated['immediate_actions_taken'] ?? null,
            'csm_classification' => $validated['csm_classification'] ?? 'not_classified',
            'event_status_id' => 1, // Default status: 'Open' or similar
        ]);

        // Add involved persons
        if (isset($validated['involved_persons'])) {
            foreach ($validated['involved_persons'] as $person) {
                $securityEvent->involvedPersons()->create([
                    'employee_id' => $person['employee_id'],
                    'involvement_type' => $person['involvement_type'],
                    'responsibility_level' => $person['responsibility_level'] ?? 'unknown',
                    'role_description' => $person['role_description'] ?? null,
                    'statement' => $person['statement'] ?? null,
                    'statement_date' => now(),
                ]);
            }
        }

        $securityEvent->load([
            'eventType',
            'severityLevel',
            'eventStatus',
            'reportedByEmployee',
            'involvedPersons.employee',
        ]);

        return new SecurityEventResource($securityEvent);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/security-events/{id}",
     *     summary="Update Security Event",
     *     description="Update investigation findings and corrective actions for a security event.",
     *     operationId="updateSecurityEvent",
     *     tags={"Security Events"},
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *
     *         @OA\Property(property="investigation_findings", type="string"),
     *         @OA\Property(property="corrective_actions", type="string"),
     *         @OA\Property(property="event_status_id", type="integer")
     *     )),
     *
     *     @OA\Response(response=200, description="Security event updated"),
     *     @OA\Response(response=403, description="Unauthorized")
     * )
     */
    public function update(Request $request, SecurityEvent $securityEvent)
    {
        $user = $request->user();

        // Check authorization
        if (! $user->hasRole('tenant_admin')) {
            if ($securityEvent->assigned_to_employee_id !== $user->employee_id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        }

        $validated = $request->validate([
            'investigation_findings' => 'nullable|string',
            'corrective_actions' => 'nullable|string',
            'preventive_actions' => 'nullable|string',
            'event_status_id' => 'nullable|exists:event_statuses,id',
            'follow_up_required' => 'nullable|boolean',
            'follow_up_date' => 'nullable|date',
        ]);

        $securityEvent->update($validated);

        $securityEvent->load([
            'eventType',
            'severityLevel',
            'eventStatus',
            'reportedByEmployee',
            'assignedToEmployee',
            'involvedPersons.employee',
        ]);

        return new SecurityEventResource($securityEvent);
    }
}
