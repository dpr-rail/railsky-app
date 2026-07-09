<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ActionPlanTaskType;
use App\Models\EventType;
use App\Models\MedicalExaminationType;
use App\Models\MonitoringEventType;
use App\Models\Nationality;
use App\Models\QualificationType;

class PersonnelLookupController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/v1/personnel/lookup/qualification-types",
     *     tags={"Personnel Lookups"},
     *     summary="Get all qualification types",
     *     description="Fetches a list of all available qualification types for personnel management.",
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
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="Triebfahrzeugführer"),
     *                     @OA\Property(property="name_de", type="string", example="Triebfahrzeugführer"),
     *                     @OA\Property(property="name_en", type="string", example="Train Driver"),
     *                     @OA\Property(property="requires_renewal", type="boolean", example=true),
     *                     @OA\Property(property="validity_period_months", type="integer", example=36),
     *                     @OA\Property(property="additional_certificate_section", type="string", enum={"vehicles", "infrastructure"}, example="vehicles")
     *                 )
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function qualificationTypes()
    {
        $data = QualificationType::all();

        return response()->json(['data' => $data]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/personnel/lookup/medical-examination-types",
     *     tags={"Personnel Lookups"},
     *     summary="Get all medical examination types",
     *     description="Fetches a list of all available medical examination types.",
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
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="Arbeitsmedizinische Untersuchung"),
     *                     @OA\Property(property="name_de", type="string", example="Arbeitsmedizinische Untersuchung"),
     *                     @OA\Property(property="name_en", type="string", example="Occupational Health Examination"),
     *                     @OA\Property(property="base_validity_years", type="integer", example=3)
     *                 )
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function medicalExaminationTypes()
    {
        $data = MedicalExaminationType::all();

        return response()->json(['data' => $data]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/personnel/lookup/monitoring-event-types",
     *     tags={"Personnel Lookups"},
     *     summary="Get all monitoring event types",
     *     description="Fetches a list of all available monitoring event types.",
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
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="Jährliches Gespräch"),
     *                     @OA\Property(property="name_de", type="string", example="Jährliches Gespräch"),
     *                     @OA\Property(property="name_en", type="string", example="Annual Review"),
     *                     @OA\Property(property="category", type="string", enum={"formal", "informal"}, example="formal"),
     *                     @OA\Property(property="visible_to_monitored", type="boolean", example=true)
     *                 )
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function monitoringEventTypes()
    {
        $data = MonitoringEventType::all();

        return response()->json(['data' => $data]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/personnel/lookup/event-types",
     *     tags={"Personnel Lookups"},
     *     summary="Get all CSM ASLP event types",
     *     description="Fetches a list of all available CSM ASLP event types for security event management.",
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
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="Unfall"),
     *                     @OA\Property(property="name_de", type="string", example="Unfall"),
     *                     @OA\Property(property="name_en", type="string", example="Accident")
     *                 )
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function eventTypes()
    {
        $data = EventType::all();

        return response()->json(['data' => $data]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/personnel/lookup/action-plan-task-types",
     *     tags={"Personnel Lookups"},
     *     summary="Get all action plan task types",
     *     description="Fetches a list of all available action plan task types.",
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
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="Schulung"),
     *                     @OA\Property(property="name_de", type="string", example="Schulung"),
     *                     @OA\Property(property="name_en", type="string", example="Training")
     *                 )
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function actionPlanTaskTypes()
    {
        $data = ActionPlanTaskType::all();

        return response()->json(['data' => $data]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/personnel/lookup/nationalities",
     *     tags={"Personnel Lookups"},
     *     summary="Get all nationalities",
     *     description="Fetches a list of all available nationalities.",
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
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="Deutsch"),
     *                     @OA\Property(property="name_de", type="string", example="Deutsch"),
     *                     @OA\Property(property="name_en", type="string", example="German"),
     *                     @OA\Property(property="iso_code", type="string", example="DE")
     *                 )
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function nationalities()
    {
        $data = Nationality::all();

        return response()->json(['data' => $data]);
    }

    // ========== CREATE Methods (POST) ==========

    /**
     * @OA\Post(
     *     path="/api/v1/personnel/lookup/qualification-types",
     *     tags={"Personnel Lookups"},
     *     summary="Create a new qualification type",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"name"},
     *
     *             @OA\Property(property="name", type="string", example="Triebfahrzeugführer"),
     *             @OA\Property(property="name_de", type="string", example="Triebfahrzeugführer"),
     *             @OA\Property(property="name_en", type="string", example="Train Driver"),
     *             @OA\Property(property="requires_renewal", type="boolean", example=true),
     *             @OA\Property(property="validity_period_months", type="integer", example=36)
     *         )
     *     ),
     *
     *     @OA\Response(response=201, description="Created successfully"),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function storeQualificationType()
    {
        $data = request()->validate([
            'name' => 'required|string|max:255',
            'name_de' => 'nullable|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'requires_renewal' => 'nullable|boolean',
            'validity_period_months' => 'nullable|integer',
        ]);

        $record = QualificationType::create($data);

        return response()->json([
            'data' => $record,
            'message' => 'Qualification type created successfully',
        ], 201);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/personnel/lookup/medical-examination-types",
     *     tags={"Personnel Lookups"},
     *     summary="Create a new medical examination type",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(required={"name"})),
     *
     *     @OA\Response(response=201, description="Created successfully")
     * )
     */
    public function storeMedicalExaminationType()
    {
        $data = request()->validate(['name' => 'required|string|max:255']);
        $record = MedicalExaminationType::create($data);

        return response()->json(['data' => $record, 'message' => 'Created successfully'], 201);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/personnel/lookup/monitoring-event-types",
     *     tags={"Personnel Lookups"},
     *     summary="Create a new monitoring event type",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(required={"name"})),
     *
     *     @OA\Response(response=201, description="Created successfully")
     * )
     */
    public function storeMonitoringEventType()
    {
        $data = request()->validate(['name' => 'required|string|max:255']);
        $record = MonitoringEventType::create($data);

        return response()->json(['data' => $record, 'message' => 'Created successfully'], 201);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/personnel/lookup/event-types",
     *     tags={"Personnel Lookups"},
     *     summary="Create a new CSM ASLP event type",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(required={"name"})),
     *
     *     @OA\Response(response=201, description="Created successfully")
     * )
     */
    public function storeEventType()
    {
        $data = request()->validate(['name' => 'required|string|max:255']);
        $record = EventType::create($data);

        return response()->json(['data' => $record, 'message' => 'Created successfully'], 201);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/personnel/lookup/action-plan-task-types",
     *     tags={"Personnel Lookups"},
     *     summary="Create a new action plan task type",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(required={"name"})),
     *
     *     @OA\Response(response=201, description="Created successfully")
     * )
     */
    public function storeActionPlanTaskType()
    {
        $data = request()->validate(['name' => 'required|string|max:255']);
        $record = ActionPlanTaskType::create($data);

        return response()->json(['data' => $record, 'message' => 'Created successfully'], 201);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/personnel/lookup/nationalities",
     *     tags={"Personnel Lookups"},
     *     summary="Create a new nationality",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(required={"name"})),
     *
     *     @OA\Response(response=201, description="Created successfully")
     * )
     */
    public function storeNationality()
    {
        $data = request()->validate(['name' => 'required|string|max:255']);
        $record = Nationality::create($data);

        return response()->json(['data' => $record, 'message' => 'Created successfully'], 201);
    }

    // ========== UPDATE Methods (PUT) ==========

    /**
     * @OA\Put(
     *     path="/api/v1/personnel/lookup/qualification-types/{id}",
     *     tags={"Personnel Lookups"},
     *     summary="Update a qualification type",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent()),
     *
     *     @OA\Response(response=200, description="Updated successfully"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function updateQualificationType($id)
    {
        $record = QualificationType::find($id);
        if (! $record) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $record->update(request()->validate(['name' => 'required|string|max:255']));

        return response()->json(['data' => $record, 'message' => 'Updated successfully']);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/personnel/lookup/medical-examination-types/{id}",
     *     tags={"Personnel Lookups"},
     *     summary="Update a medical examination type",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Updated successfully")
     * )
     */
    public function updateMedicalExaminationType($id)
    {
        $record = MedicalExaminationType::find($id);
        if (! $record) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $record->update(request()->validate(['name' => 'required|string|max:255']));

        return response()->json(['data' => $record, 'message' => 'Updated successfully']);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/personnel/lookup/monitoring-event-types/{id}",
     *     tags={"Personnel Lookups"},
     *     summary="Update a monitoring event type",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Updated successfully")
     * )
     */
    public function updateMonitoringEventType($id)
    {
        $record = MonitoringEventType::find($id);
        if (! $record) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $record->update(request()->validate(['name' => 'required|string|max:255']));

        return response()->json(['data' => $record, 'message' => 'Updated successfully']);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/personnel/lookup/event-types/{id}",
     *     tags={"Personnel Lookups"},
     *     summary="Update a CSM ASLP event type",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Updated successfully")
     * )
     */
    public function updateEventType($id)
    {
        $record = EventType::find($id);
        if (! $record) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $record->update(request()->validate(['name' => 'required|string|max:255']));

        return response()->json(['data' => $record, 'message' => 'Updated successfully']);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/personnel/lookup/action-plan-task-types/{id}",
     *     tags={"Personnel Lookups"},
     *     summary="Update an action plan task type",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Updated successfully")
     * )
     */
    public function updateActionPlanTaskType($id)
    {
        $record = ActionPlanTaskType::find($id);
        if (! $record) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $record->update(request()->validate(['name' => 'required|string|max:255']));

        return response()->json(['data' => $record, 'message' => 'Updated successfully']);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/personnel/lookup/nationalities/{id}",
     *     tags={"Personnel Lookups"},
     *     summary="Update a nationality",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Updated successfully")
     * )
     */
    public function updateNationality($id)
    {
        $record = Nationality::find($id);
        if (! $record) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $record->update(request()->validate(['name' => 'required|string|max:255']));

        return response()->json(['data' => $record, 'message' => 'Updated successfully']);
    }

    // ========== DELETE Methods ==========

    /**
     * @OA\Delete(
     *     path="/api/v1/personnel/lookup/qualification-types/{id}",
     *     tags={"Personnel Lookups"},
     *     summary="Delete a qualification type",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Deleted successfully"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function destroyQualificationType($id)
    {
        $record = QualificationType::find($id);
        if (! $record) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $record->delete();

        return response()->json(['message' => 'Deleted successfully']);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/personnel/lookup/medical-examination-types/{id}",
     *     tags={"Personnel Lookups"},
     *     summary="Delete a medical examination type",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Deleted successfully")
     * )
     */
    public function destroyMedicalExaminationType($id)
    {
        $record = MedicalExaminationType::find($id);
        if (! $record) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $record->delete();

        return response()->json(['message' => 'Deleted successfully']);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/personnel/lookup/monitoring-event-types/{id}",
     *     tags={"Personnel Lookups"},
     *     summary="Delete a monitoring event type",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Deleted successfully")
     * )
     */
    public function destroyMonitoringEventType($id)
    {
        $record = MonitoringEventType::find($id);
        if (! $record) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $record->delete();

        return response()->json(['message' => 'Deleted successfully']);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/personnel/lookup/event-types/{id}",
     *     tags={"Personnel Lookups"},
     *     summary="Delete a CSM ASLP event type",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Deleted successfully")
     * )
     */
    public function destroyEventType($id)
    {
        $record = EventType::find($id);
        if (! $record) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $record->delete();

        return response()->json(['message' => 'Deleted successfully']);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/personnel/lookup/action-plan-task-types/{id}",
     *     tags={"Personnel Lookups"},
     *     summary="Delete an action plan task type",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Deleted successfully")
     * )
     */
    public function destroyActionPlanTaskType($id)
    {
        $record = ActionPlanTaskType::find($id);
        if (! $record) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $record->delete();

        return response()->json(['message' => 'Deleted successfully']);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/personnel/lookup/nationalities/{id}",
     *     tags={"Personnel Lookups"},
     *     summary="Delete a nationality",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Deleted successfully")
     * )
     */
    public function destroyNationality($id)
    {
        $record = Nationality::find($id);
        if (! $record) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $record->delete();

        return response()->json(['message' => 'Deleted successfully']);
    }
}
