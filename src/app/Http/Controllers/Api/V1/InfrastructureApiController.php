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

    public function lines(Request $request): JsonResponse
    {
        $lines = $this->getLinesForUser($request->user());

        return response()->json(['data' => $lines->values()]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Elements
    // ─────────────────────────────────────────────────────────────────────────

    public function elements(Request $request): JsonResponse
    {
        $query = InfElement::with(['elementType', 'line', 'parent'])
            ->withoutTrashed();

        if ($request->filled('line_id')) {
            $query->where('line_id', $request->integer('line_id'));
        }

        return response()->json(['data' => $query->get()->map(fn ($e) => $this->formatElement($e))]);
    }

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

    public function inspections(Request $request): JsonResponse
    {
        $inspections = $this->getInspectionsForUser($request->user());

        return response()->json(['data' => $inspections->values()]);
    }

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
