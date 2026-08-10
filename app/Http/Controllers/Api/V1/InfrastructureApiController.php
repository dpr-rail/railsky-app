<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InfDefect;
use App\Models\InfElement;
use App\Models\InfInspectionChecklistItem;
use App\Models\InfInspectionChecklistResult;
use App\Models\InfInspectionCriteriaResult;
use App\Models\InfInspectionExecution;
use App\Models\InfLine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InfrastructureApiController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    // Sync
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/api/v1/infrastructure/sync/initial",
     *     tags={"Infrastructure"},
     *     summary="Initial full sync of infrastructure data",
     *     description="Returns the complete set of lines, elements, inspections, and open defects for offline use by the mobile app.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="lines", type="array", @OA\Items(type="object")),
     *             @OA\Property(property="elements", type="array", @OA\Items(type="object")),
     *             @OA\Property(property="inspections", type="array", @OA\Items(type="object")),
     *             @OA\Property(property="defects", type="array", @OA\Items(type="object")),
     *             @OA\Property(property="sync_timestamp", type="string", format="date-time")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function syncInitial(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'lines' => $this->getLinesForUser($user)->values(),
            'elements' => $this->getElementsForUser($user)->values(),
            'inspections' => $this->getInspectionsForUser($user)->values(),
            'defects' => $this->getDefectsForUser($user)->values(),
            'sync_timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/infrastructure/sync/delta",
     *     tags={"Infrastructure"},
     *     summary="Delta sync of infrastructure data",
     *     description="Returns lines, elements, inspections, and defects updated since the given timestamp.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="since",
     *         in="query",
     *         required=true,
     *         description="Fetch records updated since this timestamp",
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
     *             @OA\Property(property="lines", type="array", @OA\Items(type="object")),
     *             @OA\Property(property="elements", type="array", @OA\Items(type="object")),
     *             @OA\Property(property="inspections", type="array", @OA\Items(type="object")),
     *             @OA\Property(property="defects", type="array", @OA\Items(type="object")),
     *             @OA\Property(property="sync_timestamp", type="string", format="date-time")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function syncDelta(Request $request): JsonResponse
    {
        $request->validate(['since' => 'required|date']);
        $since = $request->input('since');
        $user = $request->user();

        return response()->json([
            'lines' => $this->getLinesForUser($user)->where('updated_at', '>=', $since)->values(),
            'elements' => $this->getElementsForUser($user)->where('updated_at', '>=', $since)->values(),
            'inspections' => $this->getInspectionsForUser($user)->where('updated_at', '>=', $since)->values(),
            'defects' => $this->getDefectsForUser($user)->where('updated_at', '>=', $since)->values(),
            'sync_timestamp' => now()->toIso8601String(),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Lines
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/api/v1/infrastructure/lines",
     *     tags={"Infrastructure"},
     *     summary="Get a list of all infrastructure lines",
     *     description="Returns all lines (Strecken) with their basic attributes.",
     *     security={{"sanctum":{}}},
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
     *                     type="object",
     *
     *                     @OA\Property(property="id", type="integer"),
     *                     @OA\Property(property="code", type="string"),
     *                     @OA\Property(property="name", type="string"),
     *                     @OA\Property(property="description", type="string", nullable=true),
     *                     @OA\Property(property="length_km", type="number", format="float", nullable=true),
     *                     @OA\Property(property="updated_at", type="string", format="date-time")
     *                 )
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function lines(Request $request): JsonResponse
    {
        $lines = $this->getLinesForUser($request->user());

        return response()->json(['data' => $lines->values()]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Elements
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/api/v1/infrastructure/elements",
     *     tags={"Infrastructure"},
     *     summary="Get a list of infrastructure elements",
     *     description="Returns infrastructure elements (Anlagen), optionally filtered by line.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="line_id",
     *         in="query",
     *         required=false,
     *         description="Filter elements by line ID",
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
     *                 type="array",
     *
     *                 @OA\Items(
     *                     type="object",
     *
     *                     @OA\Property(property="id", type="integer"),
     *                     @OA\Property(property="line_id", type="integer", nullable=true),
     *                     @OA\Property(property="parent_id", type="integer", nullable=true),
     *                     @OA\Property(property="element_type_id", type="integer", nullable=true),
     *                     @OA\Property(property="element_type_code", type="string", nullable=true),
     *                     @OA\Property(property="element_type_name", type="string", nullable=true),
     *                     @OA\Property(property="code", type="string"),
     *                     @OA\Property(property="name", type="string"),
     *                     @OA\Property(property="km_from", type="number", format="float", nullable=true),
     *                     @OA\Property(property="km_to", type="number", format="float", nullable=true),
     *                     @OA\Property(property="latitude", type="number", format="float", nullable=true),
     *                     @OA\Property(property="longitude", type="number", format="float", nullable=true),
     *                     @OA\Property(property="state", type="string", nullable=true),
     *                     @OA\Property(property="updated_at", type="string", format="date-time")
     *                 )
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function elements(Request $request): JsonResponse
    {
        $query = InfElement::with(['elementType', 'line', 'parent'])
            ->withoutTrashed();

        if ($request->filled('line_id')) {
            $query->where('line_id', $request->integer('line_id'));
        }

        return response()->json(['data' => $query->get()->map(fn ($e) => $this->formatElement($e))]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/infrastructure/elements/{id}",
     *     tags={"Infrastructure"},
     *     summary="Get a specific infrastructure element by ID",
     *     description="Returns a single element with its type, line, parent, children, and open defects.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="The ID of the element",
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
     *     @OA\Response(response=404, description="Element not found")
     * )
     */
    public function elementDetail(int $id): JsonResponse
    {
        $element = InfElement::with([
            'elementType',
            'line',
            'parent',
            'children.elementType',
            'defects' => fn ($q) => $q->whereIn('status', [InfDefect::STATUS_OPEN, InfDefect::STATUS_IN_PROGRESS]),
        ])->withoutTrashed()->findOrFail($id);

        return response()->json(['data' => $element]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Inspections
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/api/v1/infrastructure/inspections",
     *     tags={"Infrastructure"},
     *     summary="Get scheduled and in-progress inspections",
     *     description="Returns inspection executions that are still scheduled or in progress, ordered by planned date.",
     *     security={{"sanctum":{}}},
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
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function inspections(Request $request): JsonResponse
    {
        $inspections = $this->getInspectionsForUser($request->user());

        return response()->json(['data' => $inspections->values()]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/infrastructure/inspections/{id}/execute",
     *     tags={"Infrastructure"},
     *     summary="Record the execution of an inspection",
     *     description="Updates an inspection execution with its status, result, and per-criteria results.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="The ID of the inspection execution",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             type="object",
     *             required={"status"},
     *
     *             @OA\Property(property="status", type="string", enum={"in_progress", "completed"}),
     *             @OA\Property(property="result", type="string", enum={"passed", "failed", "conditional"}, nullable=true),
     *             @OA\Property(property="observations", type="string", maxLength=2000, nullable=true),
     *             @OA\Property(property="notes", type="string", maxLength=2000, nullable=true),
     *             @OA\Property(property="signature_data", type="string", nullable=true),
     *             @OA\Property(property="overall_score", type="number", format="float", minimum=0, maximum=100, nullable=true),
     *             @OA\Property(
     *                 property="criteria_results",
     *                 type="array",
     *                 nullable=true,
     *
     *                 @OA\Items(
     *                     type="object",
     *
     *                     @OA\Property(property="criteria_id", type="integer"),
     *                     @OA\Property(property="value", type="string"),
     *                     @OA\Property(property="passed", type="boolean", nullable=true),
     *                     @OA\Property(property="notes", type="string", maxLength=500, nullable=true)
     *                 )
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Execution updated",
     *
     *         @OA\JsonContent(type="object", @OA\Property(property="data", type="object"))
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Inspection execution not found"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function executeInspection(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:in_progress,completed',
            'result' => 'nullable|in:passed,failed,conditional',
            'observations' => 'nullable|string|max:2000',
            'notes' => 'nullable|string|max:2000',
            'signature_data' => 'nullable|string',
            'overall_score' => 'nullable|numeric|min:0|max:100',
            'criteria_results' => 'nullable|array',
            'criteria_results.*.criteria_id' => 'required_with:criteria_results|integer',
            'criteria_results.*.value' => 'required_with:criteria_results|string',
            'criteria_results.*.passed' => 'nullable|boolean',
            'criteria_results.*.notes' => 'nullable|string|max:500',
        ]);

        $execution = InfInspectionExecution::findOrFail($id);

        DB::transaction(function () use ($execution, $validated, $request) {
            $execution->update([
                'status' => $validated['status'],
                'result' => $validated['result'] ?? null,
                'observations' => $validated['observations'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'signature_data' => $validated['signature_data'] ?? null,
                'overall_score' => $validated['overall_score'] ?? null,
                'executor_id' => $request->user()->id,
                'executed_at' => $execution->executed_at ?? now(),
                'completed_at' => $validated['status'] === InfInspectionExecution::STATUS_COMPLETED ? now() : null,
            ]);

            foreach ($validated['criteria_results'] ?? [] as $cr) {
                InfInspectionCriteriaResult::updateOrCreate(
                    [
                        'inspection_execution_id' => $execution->id,
                        'inspection_criteria_id' => $cr['criteria_id'],
                    ],
                    [
                        'value' => $cr['value'],
                        'passed' => $cr['passed'] ?? null,
                        'notes' => $cr['notes'] ?? null,
                    ]
                );
            }
        });

        return response()->json(['data' => $execution->fresh(['criteriaResults', 'element'])]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Defects
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/api/v1/infrastructure/defects",
     *     tags={"Infrastructure"},
     *     summary="Get a list of defects",
     *     description="Returns defects, optionally filtered by status and/or line, ordered by creation date descending.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         required=false,
     *         description="Filter by defect status",
     *
     *         @OA\Schema(type="string", enum={"open", "in_progress", "resolved", "verified"})
     *     ),
     *
     *     @OA\Parameter(
     *         name="line_id",
     *         in="query",
     *         required=false,
     *         description="Filter defects by line ID",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *
     *         @OA\JsonContent(type="object", @OA\Property(property="data", type="array", @OA\Items(type="object")))
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function defects(Request $request): JsonResponse
    {
        $query = InfDefect::with(['element', 'line', 'reportedBy'])
            ->withoutTrashed()
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('line_id')) {
            $query->where('line_id', $request->integer('line_id'));
        }

        return response()->json(['data' => $query->get()]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/infrastructure/defects",
     *     tags={"Infrastructure"},
     *     summary="Report a new defect",
     *     description="Creates a new defect (Mangel), optionally linked to an element, line, or inspection execution.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             type="object",
     *             required={"title", "severity"},
     *
     *             @OA\Property(property="element_id", type="integer", nullable=true),
     *             @OA\Property(property="line_id", type="integer", nullable=true),
     *             @OA\Property(property="inspection_execution_id", type="integer", nullable=true),
     *             @OA\Property(property="title", type="string", maxLength=255),
     *             @OA\Property(property="description", type="string", maxLength=2000, nullable=true),
     *             @OA\Property(property="severity", type="string", enum={"critical", "major", "minor"}),
     *             @OA\Property(property="km_location", type="number", format="float", nullable=true),
     *             @OA\Property(property="latitude", type="number", format="float", minimum=-90, maximum=90, nullable=true),
     *             @OA\Property(property="longitude", type="number", format="float", minimum=-180, maximum=180, nullable=true),
     *             @OA\Property(property="photos", type="array", nullable=true, @OA\Items(type="string")),
     *             @OA\Property(property="due_date", type="string", format="date", nullable=true)
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=201,
     *         description="Defect created",
     *
     *         @OA\JsonContent(type="object", @OA\Property(property="data", type="object"))
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function createDefect(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'element_id' => 'nullable|integer|exists:inf_elements,id',
            'line_id' => 'nullable|integer|exists:inf_lines,id',
            'inspection_execution_id' => 'nullable|integer|exists:inf_inspection_executions,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'severity' => 'required|in:critical,major,minor',
            'km_location' => 'nullable|numeric',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'photos' => 'nullable|array',
            'photos.*' => 'nullable|string',
            'due_date' => 'nullable|date',
        ]);

        $defect = InfDefect::create([
            ...$validated,
            'status' => InfDefect::STATUS_OPEN,
            'reported_by_id' => $request->user()->id,
        ]);

        return response()->json(['data' => $defect->load(['element', 'line'])], 201);
    }

    /**
     * @OA\Patch(
     *     path="/api/v1/infrastructure/defects/{id}",
     *     tags={"Infrastructure"},
     *     summary="Update a defect",
     *     description="Updates the status, notes, severity, due date, photos, or location of an existing defect.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="The ID of the defect",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="status", type="string", enum={"open", "in_progress", "resolved", "verified"}, nullable=true),
     *             @OA\Property(property="user_notes", type="string", maxLength=2000, nullable=true),
     *             @OA\Property(property="severity", type="string", enum={"critical", "major", "minor"}, nullable=true),
     *             @OA\Property(property="due_date", type="string", format="date", nullable=true),
     *             @OA\Property(property="photos", type="array", nullable=true, @OA\Items(type="string")),
     *             @OA\Property(property="latitude", type="number", format="float", minimum=-90, maximum=90, nullable=true),
     *             @OA\Property(property="longitude", type="number", format="float", minimum=-180, maximum=180, nullable=true)
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Defect updated",
     *
     *         @OA\JsonContent(type="object", @OA\Property(property="data", type="object"))
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Defect not found"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function updateDefect(Request $request, int $id): JsonResponse
    {
        $defect = InfDefect::findOrFail($id);

        $validated = $request->validate([
            'status' => 'nullable|in:open,in_progress,resolved,verified',
            'user_notes' => 'nullable|string|max:2000',
            'severity' => 'nullable|in:critical,major,minor',
            'due_date' => 'nullable|date',
            'photos' => 'nullable|array',
            'photos.*' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        if (($validated['status'] ?? null) === InfDefect::STATUS_RESOLVED) {
            $validated['resolved_at'] = now();
            $validated['resolved_by_id'] = $request->user()->id;
        }

        $defect->update($validated);

        return response()->json(['data' => $defect->fresh(['element', 'line'])]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Checklist
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/api/v1/infrastructure/executions/{id}/checklist",
     *     tags={"Infrastructure"},
     *     summary="Get the checklist for an inspection execution",
     *     description="Returns the parent and child checklist sections (grouped by element type) for the given inspection execution, including any existing results and measurement history.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="The ID of the inspection execution",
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
     *                 type="object",
     *
     *                 @OA\Property(property="execution_id", type="integer"),
     *                 @OA\Property(property="element", type="object"),
     *                 @OA\Property(property="sections", type="array", @OA\Items(type="object"))
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Inspection execution not found")
     * )
     */
    public function executionChecklist(int $id): JsonResponse
    {
        $execution = InfInspectionExecution::with([
            'element.children.elementType.inspectionChecklists.items',
            'checklist.items.inspectionEvents',
            'checklistResults',
        ])->withoutTrashed()->findOrFail($id);

        $element = $execution->element;
        $eventId = $execution->inspection_event_id;
        $sections = [];

        // Parent section
        $parentChecklist = $execution->checklist;
        if ($parentChecklist) {
            $items = $parentChecklist->items->filter(fn ($item) => $item->inspectionEvents->isEmpty()
                || $item->inspectionEvents->contains('id', $eventId)
            );

            $sections[] = [
                'type' => 'parent',
                'element' => ['id' => $element->id, 'name' => $element->name, 'code' => $element->code],
                'checklist' => ['id' => $parentChecklist->id, 'name' => $parentChecklist->name],
                'items' => $items->map(fn ($item) => $this->formatChecklistItem($item, $element->id, $execution)),
            ];
        }

        // Child sections grouped by element type
        if ($element->children->isNotEmpty()) {
            $childrenByType = $element->children->groupBy('element_type_id');

            foreach ($childrenByType as $typeId => $childrenOfType) {
                $firstChild = $childrenOfType->first();
                $childChecklist = $firstChild->elementType->inspectionChecklists->first();

                if (! $childChecklist) {
                    continue;
                }

                $items = $childChecklist->items->filter(fn ($item) => $item->inspectionEvents->isEmpty()
                    || $item->inspectionEvents->contains('id', $eventId)
                );

                if ($items->isEmpty()) {
                    continue;
                }

                $sections[] = [
                    'type' => 'children',
                    'element_type' => [
                        'id' => $firstChild->elementType->id,
                        'name' => $firstChild->elementType->name_de,
                    ],
                    'checklist' => ['id' => $childChecklist->id, 'name' => $childChecklist->name],
                    'instances' => $childrenOfType->map(fn ($child) => [
                        'element' => ['id' => $child->id, 'name' => $child->name, 'code' => $child->code],
                        'items' => $items->map(fn ($item) => $this->formatChecklistItem($item, $child->id, $execution)),
                    ])->values(),
                ];
            }
        }

        return response()->json([
            'data' => [
                'execution_id' => $execution->id,
                'element' => ['id' => $element->id, 'name' => $element->name, 'code' => $element->code],
                'sections' => $sections,
            ],
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/infrastructure/executions/{id}/checklist/results",
     *     tags={"Infrastructure"},
     *     summary="Save checklist results for an inspection execution",
     *     description="Stores or updates the results for one or more checklist items on the given inspection execution.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="The ID of the inspection execution",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             type="object",
     *             required={"results"},
     *
     *             @OA\Property(
     *                 property="results",
     *                 type="array",
     *
     *                 @OA\Items(
     *                     type="object",
     *                     required={"checklist_item_id", "element_id"},
     *
     *                     @OA\Property(property="checklist_item_id", type="integer"),
     *                     @OA\Property(property="element_id", type="integer"),
     *                     @OA\Property(property="result", type="string", enum={"ok", "nok", "not_applicable"}, nullable=true),
     *                     @OA\Property(property="measurement_value", type="number", format="float", nullable=true),
     *                     @OA\Property(property="comment", type="string", maxLength=2000, nullable=true),
     *                     @OA\Property(property="photos", type="array", nullable=true, @OA\Items(type="string")),
     *                     @OA\Property(property="documents", type="array", nullable=true, @OA\Items(type="string"))
     *                 )
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Results saved",
     *
     *         @OA\JsonContent(type="object", @OA\Property(property="data", type="object"))
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Inspection execution not found"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function saveChecklistResults(Request $request, int $id): JsonResponse
    {
        $execution = InfInspectionExecution::withoutTrashed()->findOrFail($id);

        $validated = $request->validate([
            'results' => 'required|array',
            'results.*.checklist_item_id' => 'required|integer|exists:inf_inspection_checklist_items,id',
            'results.*.element_id' => 'required|integer|exists:inf_elements,id',
            'results.*.result' => 'nullable|in:ok,nok,not_applicable',
            'results.*.measurement_value' => 'nullable|numeric',
            'results.*.comment' => 'nullable|string|max:2000',
            'results.*.photos' => 'nullable|array',
            'results.*.documents' => 'nullable|array',
        ]);

        DB::transaction(function () use ($execution, $validated) {
            foreach ($validated['results'] as $entry) {
                $item = InfInspectionChecklistItem::findOrFail($entry['checklist_item_id']);

                $measStatus = null;
                if ($item->item_type === InfInspectionChecklistItem::TYPE_MEASUREMENT
                    && isset($entry['measurement_value'])) {
                    $measStatus = $item->computeMeasurementStatus((float) $entry['measurement_value']);
                }

                InfInspectionChecklistResult::updateOrCreate(
                    [
                        'inspection_execution_id' => $execution->id,
                        'checklist_item_id' => $entry['checklist_item_id'],
                        'element_id' => $entry['element_id'],
                    ],
                    [
                        'result' => $entry['result'] ?? null,
                        'measurement_value' => $entry['measurement_value'] ?? null,
                        'measurement_status' => $measStatus,
                        'comment' => $entry['comment'] ?? null,
                        'photos' => $entry['photos'] ?? null,
                        'documents' => $entry['documents'] ?? null,
                    ]
                );
            }
        });

        return response()->json(['data' => $execution->fresh(['checklistResults'])]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/infrastructure/executions/{id}/complete",
     *     tags={"Infrastructure"},
     *     summary="Complete an inspection execution",
     *     description="Finalizes an inspection execution. If checklist findings require a defect decision and none was supplied, responds with HTTP 422 and the list of findings that need a decision instead of completing.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="The ID of the inspection execution",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\RequestBody(
     *         required=false,
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(
     *                 property="defect_decisions",
     *                 type="array",
     *                 nullable=true,
     *
     *                 @OA\Items(
     *                     type="object",
     *                     required={"result_id", "create_defect"},
     *
     *                     @OA\Property(property="result_id", type="integer"),
     *                     @OA\Property(property="create_defect", type="boolean"),
     *                     @OA\Property(property="title", type="string", maxLength=255, nullable=true),
     *                     @OA\Property(property="severity", type="string", enum={"critical", "major", "minor"}, nullable=true),
     *                     @OA\Property(property="due_date", type="string", format="date", nullable=true),
     *                     @OA\Property(property="reason", type="string", maxLength=2000, nullable=true)
     *                 )
     *             ),
     *             @OA\Property(property="result", type="string", enum={"passed", "failed", "conditional"}, nullable=true),
     *             @OA\Property(property="observations", type="string", maxLength=2000, nullable=true),
     *             @OA\Property(property="notes", type="string", maxLength=2000, nullable=true),
     *             @OA\Property(property="overall_score", type="number", format="float", minimum=0, maximum=100, nullable=true)
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Execution completed",
     *
     *         @OA\JsonContent(type="object", @OA\Property(property="data", type="object"))
     *     ),
     *
     *     @OA\Response(
     *         response=422,
     *         description="Validation error, or defect decisions are required before the execution can be completed",
     *
     *         @OA\JsonContent(
     *             type="object",
     *
     *             @OA\Property(property="requires_defect_decisions", type="boolean", example=true),
     *             @OA\Property(property="findings", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Inspection execution not found")
     * )
     */
    public function completeExecution(Request $request, int $id): JsonResponse
    {
        $execution = InfInspectionExecution::with(['element', 'checklistResults.checklistItem'])->withoutTrashed()->findOrFail($id);

        $validated = $request->validate([
            'defect_decisions' => 'nullable|array',
            'defect_decisions.*.result_id' => 'required_with:defect_decisions|integer|exists:inf_inspection_checklist_results,id',
            'defect_decisions.*.create_defect' => 'required_with:defect_decisions|boolean',
            'defect_decisions.*.title' => 'nullable|string|max:255',
            'defect_decisions.*.severity' => 'nullable|in:critical,major,minor',
            'defect_decisions.*.due_date' => 'nullable|date',
            'defect_decisions.*.reason' => 'nullable|string|max:2000',
            'result' => 'nullable|in:passed,failed,conditional',
            'observations' => 'nullable|string|max:2000',
            'notes' => 'nullable|string|max:2000',
            'overall_score' => 'nullable|numeric|min:0|max:100',
        ]);

        // Collect findings that require decisions
        $findings = $execution->checklistResults->filter(fn ($r) => $r->result === InfInspectionChecklistResult::RESULT_NOK
            || in_array($r->measurement_status, [
                InfInspectionChecklistResult::STATUS_SR100,
                InfInspectionChecklistResult::STATUS_SRLIM,
            ])
        );

        if ($findings->isNotEmpty() && ! $request->has('defect_decisions')) {
            return response()->json([
                'requires_defect_decisions' => true,
                'findings' => $findings->map(fn ($f) => [
                    'result_id' => $f->id,
                    'element_id' => $f->element_id,
                    'item_name' => $f->checklistItem->name,
                    'status' => $f->result ?? $f->measurement_status,
                    'suggested_title' => $this->buildDefectTitle($f),
                    'suggested_severity' => $f->measurement_status === InfInspectionChecklistResult::STATUS_SRLIM
                        ? 'critical' : 'major',
                    'comment' => $f->comment,
                    'photos' => $f->photos ?? [],
                ])->values()->toArray(),
            ], 422);
        }

        DB::transaction(function () use ($execution, $validated, $request) {
            // Process defect decisions
            $decisions = collect($validated['defect_decisions'] ?? []);
            $createdDefects = [];

            foreach ($decisions as $decision) {
                $result = InfInspectionChecklistResult::find($decision['result_id']);
                if (! $result) {
                    continue;
                }

                if ($decision['create_defect'] && $result->auto_defect_id === null) {
                    $defect = InfDefect::create([
                        'element_id' => $execution->element_id,
                        'line_id' => $execution->element->line_id,
                        'inspection_execution_id' => $execution->id,
                        'title' => $decision['title'] ?? $this->buildDefectTitle($result),
                        'severity' => $decision['severity'] ?? 'major',
                        'due_date' => $decision['due_date'] ?? null,
                        'description' => $result->comment,
                        'photos' => $result->photos,
                        'status' => InfDefect::STATUS_OPEN,
                        'reported_by_id' => $request->user()->id,
                    ]);
                    $result->update(['auto_defect_id' => $defect->id]);
                    $createdDefects[] = $defect;
                } elseif (! $decision['create_defect']) {
                    $result->update(['defect_declined_reason' => $decision['reason'] ?? null]);
                }
            }

            $execution->update([
                'status' => InfInspectionExecution::STATUS_COMPLETED,
                'completed_at' => now(),
                'executed_at' => $execution->executed_at ?? now(),
                'executor_id' => $request->user()->id,
                'result' => $validated['result'] ?? null,
                'observations' => $validated['observations'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'overall_score' => $validated['overall_score'] ?? null,
            ]);
        });

        return response()->json([
            'data' => $execution->fresh(['checklistResults', 'element']),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function getLinesForUser($user): \Illuminate\Support\Collection
    {
        return InfLine::withoutTrashed()
            ->select(['id', 'code', 'name', 'description', 'length_km', 'updated_at'])
            ->get();
    }

    private function getElementsForUser($user): \Illuminate\Support\Collection
    {
        return InfElement::with('elementType')
            ->withoutTrashed()
            ->get()
            ->map(fn ($e) => $this->formatElement($e));
    }

    private function formatElement(InfElement $element): array
    {
        return [
            'id' => $element->id,
            'line_id' => $element->line_id,
            'parent_id' => $element->parent_id,
            'element_type_id' => $element->element_type_id,
            'element_type_code' => $element->elementType?->code,
            'element_type_name' => $element->elementType?->name_de,
            'code' => $element->code,
            'name' => $element->name,
            'km_from' => $element->km_from ? (float) $element->km_from : null,
            'km_to' => $element->km_to ? (float) $element->km_to : null,
            'latitude' => $element->latitude ? (float) $element->latitude : null,
            'longitude' => $element->longitude ? (float) $element->longitude : null,
            'state' => $element->state,
            'updated_at' => $element->updated_at,
        ];
    }

    private function getInspectionsForUser($user): \Illuminate\Support\Collection
    {
        return InfInspectionExecution::with(['element', 'inspectionEvent'])
            ->withoutTrashed()
            ->whereIn('status', [
                InfInspectionExecution::STATUS_SCHEDULED,
                InfInspectionExecution::STATUS_IN_PROGRESS,
            ])
            ->orderBy('planned_date')
            ->get();
    }

    private function getDefectsForUser($user): \Illuminate\Support\Collection
    {
        return InfDefect::with(['element', 'line'])
            ->withoutTrashed()
            ->whereIn('status', [InfDefect::STATUS_OPEN, InfDefect::STATUS_IN_PROGRESS])
            ->orderByDesc('created_at')
            ->get();
    }

    private function formatChecklistItem(InfInspectionChecklistItem $item, int $elementId, InfInspectionExecution $execution): array
    {
        $existing = $execution->checklistResults
            ->where('checklist_item_id', $item->id)
            ->where('element_id', $elementId)
            ->first();

        $history = InfInspectionChecklistResult::whereHas('inspectionExecution',
            fn ($q) => $q->where('element_id', $elementId)->where('id', '!=', $execution->id)
        )
            ->where('checklist_item_id', $item->id)
            ->whereNotNull('measurement_value')
            ->orderByDesc('created_at')
            ->limit(5)
            ->with('inspectionExecution')
            ->get()
            ->map(fn ($r) => [
                'date' => $r->inspectionExecution->executed_at?->toDateString(),
                'value' => $r->measurement_value,
                'status' => $r->measurement_status,
            ]);

        return [
            'id' => $item->id,
            'code' => $item->code,
            'name' => $item->name,
            'description' => $item->description,
            'item_type' => $item->item_type,
            'is_required' => $item->is_required,
            'allows_comment' => $item->allows_comment,
            'allows_photo' => $item->allows_photo,
            'allows_document' => $item->allows_document,
            'unit' => $item->unit === 'custom' ? $item->unit_label : $item->unit,
            'decimal_places' => $item->decimal_places,
            'sr100_lower' => $item->sr100_lower ? (float) $item->sr100_lower : null,
            'sr100_upper' => $item->sr100_upper ? (float) $item->sr100_upper : null,
            'srlim_lower' => $item->srlim_lower ? (float) $item->srlim_lower : null,
            'srlim_upper' => $item->srlim_upper ? (float) $item->srlim_upper : null,
            'existing_result' => $existing ? [
                'id' => $existing->id,
                'result' => $existing->result,
                'measurement_value' => $existing->measurement_value ? (float) $existing->measurement_value : null,
                'measurement_status' => $existing->measurement_status,
                'comment' => $existing->comment,
                'photos' => $existing->photos ?? [],
            ] : null,
            'history' => $item->item_type === InfInspectionChecklistItem::TYPE_MEASUREMENT
                ? $history->values()
                : [],
        ];
    }

    private function buildDefectTitle(InfInspectionChecklistResult $result): string
    {
        $item = $result->checklistItem;
        if ($result->result === InfInspectionChecklistResult::RESULT_NOK) {
            return 'NOK: '.$item->name;
        }
        if ($result->measurement_status === InfInspectionChecklistResult::STATUS_SRLIM) {
            return 'SRLIM-Überschreitung: '.$item->name;
        }

        return 'SR100-Überschreitung: '.$item->name;
    }
}
