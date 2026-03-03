<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 *     schema="EmployeeCompleteResource",
 *     title="Employee Complete Resource",
 *     description="A complete representation of an employee with all related data.",
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="tenant_id", type="string", example="tenant1"),
 *     @OA\Property(property="first_name", type="string", example="John"),
 *     @OA\Property(property="last_name", type="string", example="Doe"),
 *     @OA\Property(property="date_of_birth", type="string", format="date", example="1990-01-01"),
 *     @OA\Property(property="place_of_birth", type="string", example="Berlin"),
 *     @OA\Property(property="nationality", type="string", example="German"),
 *     @OA\Property(property="gender", type="string", example="male"),
 *     @OA\Property(property="employee_number", type="string", example="E12345"),
 *     @OA\Property(property="hire_date", type="string", format="date", example="2020-01-01"),
 *     @OA\Property(property="termination_date", type="string", format="date", nullable=true, example=null),
 *     @OA\Property(property="employment_status", type="string", example="active"),
 *     @OA\Property(property="photo_path", type="string", nullable=true, example=null),
 *     @OA\Property(property="contacts", type="array", @OA\Items(type="object"), description="Employee contact information"),
 *     @OA\Property(
 *         property="division_assignments",
 *         type="array",
 *
 *         @OA\Items(ref="#/components/schemas/EmployeeDivisionAssignment"),
 *         description="Division/operating unit assignments"
 *     ),
 *
 *     @OA\Property(
 *         property="function_assignments",
 *         type="array",
 *
 *         @OA\Items(ref="#/components/schemas/EmployeeFunctionAssignment"),
 *         description="Function/role assignments"
 *     ),
 *
 *     @OA\Property(
 *         property="qualifications",
 *         type="array",
 *
 *         @OA\Items(ref="#/components/schemas/EmployeeQualification"),
 *         description="Employee qualifications and certifications"
 *     ),
 *
 *     @OA\Property(
 *         property="medical_examinations",
 *         type="array",
 *
 *         @OA\Items(ref="#/components/schemas/MedicalExamination"),
 *         description="Medical examination records"
 *     ),
 *
 *     @OA\Property(property="psychological_examinations", type="array", @OA\Items(type="object"), description="Psychological examination records"),
 *     @OA\Property(
 *         property="language_skills",
 *         type="array",
 *
 *         @OA\Items(ref="#/components/schemas/LanguageSkill"),
 *         description="Language proficiency records"
 *     ),
 *
 *     @OA\Property(
 *         property="monitorings",
 *         type="array",
 *
 *         @OA\Items(ref="#/components/schemas/EmployeeMonitoring"),
 *         description="Employee monitoring/observation records"
 *     ),
 *
 *     @OA\Property(property="monitoring_events", type="array", @OA\Items(type="object"), description="Monitoring event executions"),
 *     @OA\Property(
 *         property="suspensions",
 *         type="array",
 *
 *         @OA\Items(ref="#/components/schemas/EmployeeSuspension"),
 *         description="Employee suspensions/blockings"
 *     ),
 *
 *     @OA\Property(
 *         property="driving_licenses",
 *         type="array",
 *
 *         @OA\Items(ref="#/components/schemas/DrivingLicense"),
 *         description="Train driver licenses"
 *     ),
 *
 *     @OA\Property(
 *         property="additional_certificates",
 *         type="array",
 *
 *         @OA\Items(ref="#/components/schemas/AdditionalCertificate"),
 *         description="Additional certificates (Zusatzbescheinigungen)"
 *     ),
 *
 *     @OA\Property(
 *         property="action_plans",
 *         type="array",
 *
 *         @OA\Items(ref="#/components/schemas/ActionPlan"),
 *         description="Action plans for suspension resolution"
 *     ),
 *
 *     @OA\Property(
 *         property="action_plan_tasks",
 *         type="array",
 *
 *         @OA\Items(ref="#/components/schemas/ActionPlanTask"),
 *         description="Tasks within action plans"
 *     ),
 *
 *     @OA\Property(
 *         property="security_events",
 *         type="array",
 *
 *         @OA\Items(ref="#/components/schemas/SecurityEvent"),
 *         description="Security-relevant events (CSM ASLP)"
 *     ),
 *
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class EmployeeCompleteResource extends JsonResource
{
    /**
     * Transform the employee with ALL related data for Flutter app sync
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            // tenant_id not needed - all data is already in tenant context

            // Basic info
            'employee_number' => $this->employee_number,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'title' => $this->title,
            'gender' => $this->gender,

            // Birth info
            'date_of_birth' => $this->birth_date,
            'place_of_birth' => $this->birth_place,
            'nationality' => $this->nationality,

            // Contact info
            'email' => $this->email,
            'phone' => $this->phone,
            'mobile' => $this->mobile,
            'emergency_contact' => $this->emergency_contact,
            'emergency_phone' => $this->emergency_phone,

            // Address
            'street' => $this->street,
            'house_number' => $this->house_number,
            'postal_code' => $this->postal_code,
            'city' => $this->city,
            'country' => $this->country,

            // Employment info
            'hire_date' => $this->entry_date,
            'termination_date' => $this->exit_date,
            'employment_type' => $this->employment_type,
            'contract_type' => $this->contract_type,
            'contract_end_date' => $this->contract_end_date,
            'weekly_hours' => $this->weekly_hours,
            'vacation_days' => $this->vacation_days,
            'department' => $this->department,
            'position' => $this->position,
            'employment_status' => $this->status,

            // Banking & Tax
            'bank_name' => $this->bank_name,
            'iban' => $this->iban,
            'bic' => $this->bic,
            'social_security_number' => $this->social_security_number,
            'tax_id' => $this->tax_id,
            'tax_class' => $this->tax_class,
            'health_insurance' => $this->health_insurance,
            'pension_insurance_number' => $this->pension_insurance_number,

            // IDs
            'user_id' => $this->user_id,
            'operational_division_id' => $this->operational_division_id,
            'operating_unit_name' => $this->operationalDivision?->name,
            'deployment_location_id' => $this->deployment_location_id,
            'division_name' => $this->deploymentLocation?->name,
            'supervisor_id' => $this->supervisor_id,

            // Photo (Base64 encoded for offline storage in Flutter app)
            'photo_path' => $this->passport_photo,
            'photo_base64' => $this->getPhotoBase64(),

            // Notes & Metadata
            'notes' => $this->notes,
            'metadata' => $this->metadata,

            // Relationships (with complete data for offline use)
            'division_assignments' => $this->whenLoaded('divisionAssignments'),
            'function_assignments' => $this->whenLoaded('functionAssignments'),
            'qualifications' => $this->whenLoaded('qualifications'),
            'medical_examinations' => $this->whenLoaded('medicalExaminations'),
            'language_skills' => $this->whenLoaded('languageSkills'),
            'monitorings' => $this->whenLoaded('monitorings'),
            'suspensions' => $this->whenLoaded('suspensions'),
            'driving_licenses' => $this->whenLoaded('drivingLicenses'),
            'additional_certificates' => $this->whenLoaded('additionalCertificates'),
            'action_plans' => $this->whenLoaded('actionPlans'),
            'action_plan_tasks' => $this->whenLoaded('actionPlanTasks'),
            'security_events' => $this->whenLoaded('securityEvents'),

            // Timestamps
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Get employee photo as Base64 encoded string
     */
    protected function getPhotoBase64(): ?string
    {
        if (! $this->passport_photo) {
            return null;
        }

        // Build full path to photo file
        $photoPath = storage_path('app/public/'.$this->passport_photo);

        // Check if file exists
        if (! file_exists($photoPath)) {
            return null;
        }

        // Read file and encode as base64
        $imageData = file_get_contents($photoPath);
        if ($imageData === false) {
            return null;
        }

        // Get MIME type
        $mimeType = mime_content_type($photoPath);

        // Return as data URI (e.g., "data:image/jpeg;base64,/9j/4AAQ...")
        return 'data:'.$mimeType.';base64,'.base64_encode($imageData);
    }
}
