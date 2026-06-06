# Exam Organization System - Implementation Plan (Phase 2)

> **STATUS (2026-05-11): WEITGEHEND IMPLEMENTIERT**
> Phasen 1–5 abgeschlossen. Phase 6 (Notifications) teilweise. Phase 7 (Testing) teilweise.
> Vorhandene Klassen (Code-Scan bestätigt):
> - Services: `ExamCertificateService`, `ExamSessionService`, `ExamAssessmentService`, `ExamRegistrationService`
> - Resources: `ExamType`, `ExamSession`, `ExamRegistration`, `ExamAssessment`, `ExamCertificate`
> - Pages: `CandidateDashboard`, `ExaminerDashboard`, `ExamOrganizationManagerDashboard`

**Version:** 1.0
**Created:** 2025-10-18
**Scope:** Prüfungsorganisation (Exam Organization)

## Executive Summary

This plan outlines the implementation of a comprehensive Exam Organization system for RailSky. The system manages exam registrations, scheduling, execution, assessments, and certificate generation with optional integration to Training Management.

**Key Architecture Decisions:**
- **Hybrid Integration:** Works standalone OR integrates with Training Management if available
- **Multi-Tenancy:** Each tenant has separate PostgreSQL database (no tenant_id in queries)
- **Visual Certificate Builder:** Drag-and-drop layout editor for exam certificates
- **Dual Examiner Support:** Internal employees AND external examiners with different workflows
- **Advanced Scheduling:** Optional calendar integration, availability checks, conflict detection
- **Configurable Features:** Tenant-admin can enable/disable calendar integration and conflict checks
- **Conflict Rules:** Trainers cannot be examiners for their own trainees

**Estimated Total Time:** 55-75 hours

---

## Phase 1: Database Schema & Migrations (10-14 hours)

### 1.1 Exam Types & Sequences
**Migration:** `create_exam_types_table.php`

```php
// Exam types (e.g., "Triebfahrzeugführerprüfung", "Sicherheitsprüfung")
Schema::create('exam_types', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('code')->unique(); // e.g., "TF-EXAM"
    $table->text('description')->nullable();
    $table->boolean('requires_training_completion')->default(false); // Link to Training Management
    $table->json('required_training_content_types')->nullable(); // Array of training content type IDs
    $table->integer('min_completed_learning_units')->nullable(); // Minimum units to qualify
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();
});

// Exam part sequences (e.g., "Sim Prüfung", "Erstversuch", "1. Wiederholung", "2. Wiederholung")
Schema::create('exam_part_sequences', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('exam_type_id');
    $table->string('name'); // e.g., "Erstversuch", "1. Wiederholung"
    $table->integer('sequence')->default(0); // Order: 0=Sim, 1=Erstversuch, 2=1.Wdh, etc.
    $table->boolean('is_retake')->default(false); // Is this a retry attempt?
    $table->unsignedBigInteger('prerequisite_part_id')->nullable(); // Must fail this part first
    $table->integer('max_attempts')->nullable(); // Max times this part can be attempted
    $table->integer('days_between_attempts')->nullable(); // Cooling-off period
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('exam_type_id')->references('id')->on('exam_types')->cascadeOnDelete();
    $table->foreign('prerequisite_part_id')->references('id')->on('exam_part_sequences')->nullOnDelete();
});
```

### 1.2 Exam Registration Forms
**Migration:** `create_exam_registration_forms_table.php`

```php
// Dynamic registration forms (similar to feedback forms)
Schema::create('exam_registration_forms', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('exam_type_id');
    $table->string('name');
    $table->text('description')->nullable();
    $table->json('schema'); // Field definitions (type, label, required, validation, file_upload, etc.)
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('exam_type_id')->references('id')->on('exam_types')->cascadeOnDelete();
});

// Example schema structure:
/*
[
    {
        "key": "motivation",
        "type": "textarea",
        "label": "Motivation für die Prüfung",
        "required": true,
        "rows": 5
    },
    {
        "key": "medical_certificate",
        "type": "file",
        "label": "Ärztliches Attest",
        "required": true,
        "allowed_extensions": ["pdf", "jpg", "png"],
        "max_size_mb": 5
    },
    {
        "key": "preferred_exam_date",
        "type": "date",
        "label": "Wunsch-Prüfungstermin",
        "required": false,
        "min_date": "today+14"
    }
]
*/
```

### 1.3 Exam Registrations
**Migration:** `create_exam_registrations_table.php`

```php
Schema::create('exam_registrations', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('exam_type_id');
    $table->unsignedBigInteger('exam_part_sequence_id'); // Which part they're registering for
    $table->unsignedBigInteger('candidate_employee_id'); // The exam candidate
    $table->unsignedBigInteger('training_assignment_id')->nullable(); // Optional link to training
    $table->json('form_responses'); // Responses from registration form
    $table->json('uploaded_files')->nullable(); // File paths for uploaded documents
    $table->enum('status', [
        'pending_approval',
        'approved',
        'rejected',
        'scheduled',
        'completed',
        'cancelled'
    ])->default('pending_approval');
    $table->unsignedBigInteger('reviewed_by_user_id')->nullable(); // Exam organization manager
    $table->timestamp('reviewed_at')->nullable();
    $table->text('rejection_reason')->nullable(); // Required if rejected
    $table->text('approval_notes')->nullable();
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('exam_type_id')->references('id')->on('exam_types')->cascadeOnDelete();
    $table->foreign('exam_part_sequence_id')->references('id')->on('exam_part_sequences')->cascadeOnDelete();
    $table->foreign('candidate_employee_id')->references('id')->on('employees')->cascadeOnDelete();
    $table->foreign('training_assignment_id')->references('id')->on('training_assignments')->nullOnDelete();
    $table->foreign('reviewed_by_user_id')->references('id')->on('users')->nullOnDelete();
});
```

### 1.4 External Examiners
**Migration:** `create_external_examiners_table.php`

```php
Schema::create('external_examiners', function (Blueprint $table) {
    $table->id();
    $table->string('first_name');
    $table->string('last_name');
    $table->string('email')->unique();
    $table->string('phone')->nullable();
    $table->string('company')->nullable();
    $table->string('qualification')->nullable(); // e.g., "Zertifizierter TF-Prüfer"
    $table->text('notes')->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();
});

// Link external examiners to exam types they can examine
Schema::create('external_examiner_qualifications', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('external_examiner_id');
    $table->unsignedBigInteger('exam_type_id');
    $table->date('qualified_since');
    $table->date('qualification_expires')->nullable();
    $table->timestamps();

    $table->foreign('external_examiner_id')->references('id')->on('external_examiners')->cascadeOnDelete();
    $table->foreign('exam_type_id')->references('id')->on('exam_types')->cascadeOnDelete();

    $table->unique(['external_examiner_id', 'exam_type_id'], 'examiner_exam_type_unique');
});
```

### 1.5 Exam Scheduling
**Migration:** `create_exam_schedules_table.php`

```php
Schema::create('exam_schedules', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('exam_registration_id');
    $table->dateTime('scheduled_at'); // Exam date & time
    $table->integer('duration_minutes')->nullable(); // Expected duration
    $table->string('location')->nullable(); // Room/Location
    $table->json('resources')->nullable(); // Materials, equipment needed
    $table->text('notes')->nullable();
    $table->enum('status', ['scheduled', 'in_progress', 'completed', 'cancelled'])->default('scheduled');
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('exam_registration_id')->references('id')->on('exam_registrations')->cascadeOnDelete();
});

// Examiners assigned to this exam
Schema::create('exam_schedule_examiners', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('exam_schedule_id');
    $table->unsignedBigInteger('employee_id')->nullable(); // Internal examiner
    $table->unsignedBigInteger('external_examiner_id')->nullable(); // External examiner
    $table->enum('role', ['lead_examiner', 'co_examiner', 'observer'])->default('co_examiner');
    $table->boolean('is_available')->default(true); // Availability confirmed
    $table->timestamp('confirmed_at')->nullable();
    $table->timestamps();

    $table->foreign('exam_schedule_id')->references('id')->on('exam_schedules')->cascadeOnDelete();
    $table->foreign('employee_id')->references('id')->on('employees')->cascadeOnDelete();
    $table->foreign('external_examiner_id')->references('id')->on('external_examiners')->cascadeOnDelete();

    // Must have either employee_id OR external_examiner_id
    $table->check('(employee_id IS NOT NULL AND external_examiner_id IS NULL) OR (employee_id IS NULL AND external_examiner_id IS NOT NULL)');
});
```

### 1.6 Examiner Availability (Optional Feature)
**Migration:** `create_examiner_availability_table.php`

```php
// Can be disabled by tenant-admin
Schema::create('examiner_availability', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('employee_id')->nullable(); // Internal
    $table->unsignedBigInteger('external_examiner_id')->nullable(); // External
    $table->dateTime('available_from');
    $table->dateTime('available_until');
    $table->boolean('is_recurring')->default(false); // Weekly recurring slot
    $table->enum('recurrence_pattern', ['weekly', 'biweekly', 'monthly'])->nullable();
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('employee_id')->references('id')->on('employees')->cascadeOnDelete();
    $table->foreign('external_examiner_id')->references('id')->on('external_examiners')->cascadeOnDelete();

    $table->check('(employee_id IS NOT NULL AND external_examiner_id IS NULL) OR (employee_id IS NULL AND external_examiner_id IS NOT NULL)');
});
```

### 1.7 Exam Assessment Forms (Niederschrift)
**Migration:** `create_exam_assessment_forms_table.php`

```php
// Dynamic assessment forms (like registration forms)
Schema::create('exam_assessment_forms', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('exam_type_id');
    $table->string('name'); // e.g., "TF-Prüfung Niederschrift"
    $table->text('description')->nullable();
    $table->json('schema'); // Field definitions with sections
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('exam_type_id')->references('id')->on('exam_types')->cascadeOnDelete();
});

// Example schema structure:
/*
[
    {
        "section": "Allgemeine Angaben",
        "fields": [
            {
                "key": "exam_location",
                "type": "text",
                "label": "Prüfungsort",
                "required": true
            },
            {
                "key": "weather_conditions",
                "type": "select",
                "label": "Wetterbedingungen",
                "options": ["Sonnig", "Bewölkt", "Regen", "Schnee"]
            }
        ]
    },
    {
        "section": "Theoretische Prüfung",
        "fields": [
            {
                "key": "theory_score",
                "type": "number",
                "label": "Erreichte Punktzahl",
                "required": true,
                "min": 0,
                "max": 100
            },
            {
                "key": "theory_passed",
                "type": "checkbox",
                "label": "Bestanden",
                "required": true
            }
        ]
    },
    {
        "section": "Praktische Prüfung",
        "fields": [
            {
                "key": "practical_performance",
                "type": "likert",
                "label": "Gesamtleistung",
                "options": ["1", "2", "3", "4", "5"],
                "required": true
            }
        ]
    },
    {
        "section": "Gesamtbewertung",
        "fields": [
            {
                "key": "overall_result",
                "type": "radio",
                "label": "Gesamtergebnis",
                "options": ["Bestanden", "Nicht bestanden"],
                "required": true
            },
            {
                "key": "examiner_notes",
                "type": "textarea",
                "label": "Bemerkungen",
                "rows": 5
            }
        ]
    }
]
*/
```

### 1.8 Exam Assessments
**Migration:** `create_exam_assessments_table.php`

```php
Schema::create('exam_assessments', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('exam_schedule_id');
    $table->unsignedBigInteger('exam_assessment_form_id');
    $table->unsignedBigInteger('created_by_examiner_id'); // Who created the assessment (employee or external)
    $table->boolean('is_external_examiner')->default(false); // Track if creator is external
    $table->json('responses'); // Form responses
    $table->enum('overall_result', ['passed', 'failed', 'pending'])->default('pending');
    $table->enum('status', [
        'draft',
        'pending_co_examiner_approval',
        'co_examiner_approved',
        'co_examiner_rejected',
        'pending_manager_approval',
        'manager_approved',
        'manager_rejected',
        'finalized'
    ])->default('draft');
    $table->text('notes')->nullable();
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('exam_schedule_id')->references('id')->on('exam_schedules')->cascadeOnDelete();
    $table->foreign('exam_assessment_form_id')->references('id')->on('exam_assessment_forms')->cascadeOnDelete();
});

// Track approvals/rejections
Schema::create('exam_assessment_approvals', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('exam_assessment_id');
    $table->unsignedBigInteger('examiner_id')->nullable(); // Internal examiner
    $table->unsignedBigInteger('external_examiner_id')->nullable(); // External examiner
    $table->unsignedBigInteger('user_id')->nullable(); // For manager approval
    $table->enum('role', ['co_examiner', 'exam_organization_manager']); // Who is approving
    $table->enum('decision', ['approved', 'rejected']);
    $table->text('reason')->nullable(); // Required if rejected
    $table->timestamp('decided_at');
    $table->timestamps();

    $table->foreign('exam_assessment_id')->references('id')->on('exam_assessments')->cascadeOnDelete();
    $table->foreign('examiner_id')->references('id')->on('employees')->nullOnDelete();
    $table->foreign('external_examiner_id')->references('id')->on('external_examiners')->nullOnDelete();
    $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
});
```

### 1.9 Exam Certificates
**Migration:** `create_exam_certificates_table.php`

```php
// Certificate templates with visual layout builder
Schema::create('exam_certificate_templates', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('exam_type_id')->nullable(); // Can be type-specific or global
    $table->string('name');
    $table->text('description')->nullable();
    $table->json('layout'); // Visual layout definition (grid-based)
    $table->boolean('is_default')->default(false);
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('exam_type_id')->references('id')->on('exam_types')->nullOnDelete();
});

// Example layout structure:
/*
{
    "page": {
        "size": "A4",
        "orientation": "portrait",
        "margins": {"top": 20, "right": 20, "bottom": 20, "left": 20}
    },
    "elements": [
        {
            "type": "image",
            "x": 50,
            "y": 20,
            "width": 100,
            "height": 50,
            "source": "logo",
            "alignment": "center"
        },
        {
            "type": "text",
            "x": 0,
            "y": 80,
            "width": "100%",
            "content": "Prüfungsbescheinigung",
            "fontSize": 24,
            "fontWeight": "bold",
            "alignment": "center",
            "color": "#000000"
        },
        {
            "type": "text",
            "x": 0,
            "y": 120,
            "width": "100%",
            "content": "Hiermit wird bescheinigt, dass",
            "fontSize": 12,
            "alignment": "center"
        },
        {
            "type": "placeholder",
            "x": 0,
            "y": 140,
            "width": "100%",
            "field": "candidate_name",
            "fontSize": 16,
            "fontWeight": "bold",
            "alignment": "center"
        },
        {
            "type": "placeholder",
            "x": 50,
            "y": 180,
            "width": "80%",
            "field": "exam_type_name",
            "fontSize": 14
        },
        {
            "type": "table",
            "x": 50,
            "y": 220,
            "width": "80%",
            "source": "exam_parts",
            "columns": [
                {"header": "Prüfungsteil", "field": "part_name", "width": "50%"},
                {"header": "Datum", "field": "date", "width": "25%"},
                {"header": "Ergebnis", "field": "result", "width": "25%"}
            ]
        },
        {
            "type": "signature",
            "x": 50,
            "y": 600,
            "width": 200,
            "height": 80,
            "label": "Unterschrift Prüfer",
            "field": "examiner_signature"
        }
    ]
}
*/

// Generated certificates
Schema::create('exam_certificates', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('candidate_employee_id');
    $table->unsignedBigInteger('exam_type_id');
    $table->unsignedBigInteger('certificate_template_id');
    $table->string('certificate_number')->unique(); // Auto-generated unique number
    $table->json('exam_assessment_ids'); // Array of assessment IDs included in this certificate
    $table->json('certificate_data'); // Rendered data for placeholders
    $table->string('pdf_path')->nullable(); // Path to generated PDF
    $table->unsignedBigInteger('created_by_user_id');
    $table->timestamp('issued_at');
    $table->boolean('is_revoked')->default(false);
    $table->text('revocation_reason')->nullable();
    $table->timestamp('revoked_at')->nullable();
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('candidate_employee_id')->references('id')->on('employees')->cascadeOnDelete();
    $table->foreign('exam_type_id')->references('id')->on('exam_types')->cascadeOnDelete();
    $table->foreign('certificate_template_id')->references('id')->on('exam_certificate_templates')->cascadeOnDelete();
    $table->foreign('created_by_user_id')->references('id')->on('users')->cascadeOnDelete();
});
```

### 1.10 Tenant Configuration
**Migration:** `add_exam_organization_settings_to_system_settings.php`

```php
// Add exam organization settings to existing system_settings table
Schema::table('system_settings', function (Blueprint $table) {
    $table->boolean('exam_calendar_integration_enabled')->default(false);
    $table->boolean('exam_availability_check_enabled')->default(false);
    $table->boolean('exam_conflict_detection_enabled')->default(true); // Trainer-Examiner conflict
    $table->boolean('exam_auto_notifications_enabled')->default(true);
    $table->integer('exam_min_days_before_schedule')->default(14); // Minimum days between registration and exam
});
```

---

## Phase 2: Roles, Permissions & Seeders (3-5 hours)

### 2.1 Role & Permission Seeder
**File:** `database/seeders/ExamOrganizationRolesAndPermissionsSeeder.php`

```php
class ExamOrganizationRolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Exam Organization Permissions
        $permissions = [
            // Exam Candidate
            'register_for_exam',
            'view_own_exam_registrations',
            'view_own_exam_results',
            'download_own_exam_certificates',

            // Examiner (Internal Employee)
            'view_assigned_exams',
            'create_exam_assessment',
            'approve_exam_assessment',
            'reject_exam_assessment',
            'manage_examiner_availability',

            // Exam Organization Manager
            'manage_exam_types',
            'manage_exam_sequences',
            'manage_registration_forms',
            'manage_assessment_forms',
            'approve_exam_registration',
            'reject_exam_registration',
            'schedule_exams',
            'assign_examiners',
            'manage_external_examiners',
            'view_all_exams',
            'finalize_exam_assessment',
            'generate_exam_certificate',
            'revoke_exam_certificate',
            'manage_certificate_templates',

            // Configuration (Tenant Admin)
            'configure_exam_organization_settings',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Create Roles
        $examOrgManagerRole = Role::create(['name' => 'ExamOrganizationManager']);
        $examOrgManagerRole->givePermissionTo([
            'manage_exam_types',
            'manage_exam_sequences',
            'manage_registration_forms',
            'manage_assessment_forms',
            'approve_exam_registration',
            'reject_exam_registration',
            'schedule_exams',
            'assign_examiners',
            'manage_external_examiners',
            'view_all_exams',
            'finalize_exam_assessment',
            'generate_exam_certificate',
            'revoke_exam_certificate',
            'manage_certificate_templates',
        ]);

        $examinerRole = Role::create(['name' => 'Examiner']);
        $examinerRole->givePermissionTo([
            'view_assigned_exams',
            'create_exam_assessment',
            'approve_exam_assessment',
            'reject_exam_assessment',
            'manage_examiner_availability',
        ]);

        // Exam Candidate permissions added to existing Trainee role
        $traineeRole = Role::findByName('Trainee');
        $traineeRole->givePermissionTo([
            'register_for_exam',
            'view_own_exam_registrations',
            'view_own_exam_results',
            'download_own_exam_certificates',
        ]);
    }
}
```

---

## Phase 3: Services & Business Logic (10-14 hours)

### 3.1 Exam Eligibility Service
**File:** `app/Services/ExamEligibilityService.php`

```php
class ExamEligibilityService
{
    /**
     * Check if candidate can register for exam part
     */
    public function canRegisterForPart(
        Employee $candidate,
        ExamPartSequence $partSequence
    ): array {
        $examType = $partSequence->examType;
        $errors = [];

        // Check if training completion is required
        if ($examType->requires_training_completion) {
            $trainingCheck = $this->checkTrainingRequirements($candidate, $examType);
            if (!$trainingCheck['eligible']) {
                $errors[] = $trainingCheck['message'];
            }
        }

        // Check if prerequisite part was failed (for retakes)
        if ($partSequence->is_retake && $partSequence->prerequisite_part_id) {
            $prerequisiteCheck = $this->checkPrerequisiteFailure($candidate, $partSequence);
            if (!$prerequisiteCheck['eligible']) {
                $errors[] = $prerequisiteCheck['message'];
            }
        }

        // Check max attempts
        if ($partSequence->max_attempts) {
            $attemptsCheck = $this->checkMaxAttempts($candidate, $partSequence);
            if (!$attemptsCheck['eligible']) {
                $errors[] = $attemptsCheck['message'];
            }
        }

        // Check cooling-off period
        if ($partSequence->days_between_attempts) {
            $coolingOffCheck = $this->checkCoolingOffPeriod($candidate, $partSequence);
            if (!$coolingOffCheck['eligible']) {
                $errors[] = $coolingOffCheck['message'];
            }
        }

        // Check for existing pending/approved registrations
        $existingRegistration = ExamRegistration::where('candidate_employee_id', $candidate->id)
            ->where('exam_part_sequence_id', $partSequence->id)
            ->whereIn('status', ['pending_approval', 'approved', 'scheduled'])
            ->exists();

        if ($existingRegistration) {
            $errors[] = 'Sie haben bereits eine aktive Anmeldung für diesen Prüfungsteil.';
        }

        return [
            'eligible' => empty($errors),
            'errors' => $errors,
        ];
    }

    protected function checkTrainingRequirements(Employee $candidate, ExamType $examType): array
    {
        // Find active or completed training assignment
        $assignment = TrainingAssignment::where('employee_id', $candidate->id)
            ->whereIn('status', ['active', 'completed'])
            ->first();

        if (!$assignment) {
            return [
                'eligible' => false,
                'message' => 'Kein aktiver Ausbildungsplan gefunden.',
            ];
        }

        // Check if minimum learning units completed
        if ($examType->min_completed_learning_units) {
            $progressService = app(TrainingProgressService::class);
            $progress = $progressService->calculateAssignmentProgress($assignment);

            if ($progress['completed'] < $examType->min_completed_learning_units) {
                return [
                    'eligible' => false,
                    'message' => sprintf(
                        'Mindestens %d Lerneinheiten müssen abgeschlossen sein (aktuell: %d).',
                        $examType->min_completed_learning_units,
                        $progress['completed']
                    ),
                ];
            }
        }

        // Check if required training content types are completed
        if ($examType->required_training_content_types) {
            foreach ($examType->required_training_content_types as $contentTypeId) {
                $completed = $assignment->contentItems()
                    ->where('training_content_type_id', $contentTypeId)
                    ->whereHas('learningRecords', fn($q) => $q->where('status', 'confirmed'))
                    ->exists();

                if (!$completed) {
                    $contentType = TrainingContentType::find($contentTypeId);
                    return [
                        'eligible' => false,
                        'message' => sprintf(
                            'Lerninhalt "%s" muss abgeschlossen sein.',
                            $contentType->name
                        ),
                    ];
                }
            }
        }

        return ['eligible' => true];
    }

    protected function checkPrerequisiteFailure(Employee $candidate, ExamPartSequence $partSequence): array
    {
        // Must have failed the prerequisite part
        $prerequisiteFailed = ExamRegistration::where('candidate_employee_id', $candidate->id)
            ->where('exam_part_sequence_id', $partSequence->prerequisite_part_id)
            ->where('status', 'completed')
            ->whereHas('examSchedule.assessment', fn($q) => $q->where('overall_result', 'failed'))
            ->exists();

        if (!$prerequisiteFailed) {
            $prerequisite = ExamPartSequence::find($partSequence->prerequisite_part_id);
            return [
                'eligible' => false,
                'message' => sprintf(
                    'Sie können sich nur für "%s" anmelden, wenn Sie "%s" nicht bestanden haben.',
                    $partSequence->name,
                    $prerequisite->name
                ),
            ];
        }

        return ['eligible' => true];
    }

    protected function checkMaxAttempts(Employee $candidate, ExamPartSequence $partSequence): array
    {
        $attempts = ExamRegistration::where('candidate_employee_id', $candidate->id)
            ->where('exam_part_sequence_id', $partSequence->id)
            ->where('status', 'completed')
            ->count();

        if ($attempts >= $partSequence->max_attempts) {
            return [
                'eligible' => false,
                'message' => sprintf(
                    'Maximale Anzahl von Versuchen (%d) erreicht.',
                    $partSequence->max_attempts
                ),
            ];
        }

        return ['eligible' => true];
    }

    protected function checkCoolingOffPeriod(Employee $candidate, ExamPartSequence $partSequence): array
    {
        $lastAttempt = ExamRegistration::where('candidate_employee_id', $candidate->id)
            ->where('exam_part_sequence_id', $partSequence->id)
            ->where('status', 'completed')
            ->orderBy('created_at', 'desc')
            ->first();

        if ($lastAttempt) {
            $nextAllowedDate = $lastAttempt->created_at->addDays($partSequence->days_between_attempts);
            if (now()->lessThan($nextAllowedDate)) {
                return [
                    'eligible' => false,
                    'message' => sprintf(
                        'Sie können sich erst wieder ab %s anmelden (Wartezeit: %d Tage).',
                        $nextAllowedDate->format('d.m.Y'),
                        $partSequence->days_between_attempts
                    ),
                ];
            }
        }

        return ['eligible' => true];
    }

    /**
     * Get next available exam part for candidate
     */
    public function getNextAvailablePart(Employee $candidate, ExamType $examType): ?ExamPartSequence
    {
        $parts = $examType->partSequences()->orderBy('sequence')->get();

        foreach ($parts as $part) {
            $eligibility = $this->canRegisterForPart($candidate, $part);
            if ($eligibility['eligible']) {
                return $part;
            }
        }

        return null;
    }
}
```

### 3.2 Exam Conflict Detection Service
**File:** `app/Services/ExamConflictDetectionService.php`

```php
class ExamConflictDetectionService
{
    /**
     * Check if examiner can be assigned to exam (conflict detection)
     */
    public function canAssignExaminer(
        ExamSchedule $examSchedule,
        ?int $employeeId = null,
        ?int $externalExaminerId = null
    ): array {
        $settings = SystemSetting::first();
        $conflicts = [];

        // Only check if conflict detection is enabled
        if (!$settings->exam_conflict_detection_enabled) {
            return ['allowed' => true, 'conflicts' => []];
        }

        $candidate = $examSchedule->examRegistration->candidate;

        // Internal examiner checks
        if ($employeeId) {
            $employee = Employee::find($employeeId);

            // Check if examiner was trainer for this candidate
            $wasTrainer = $this->wasTrainerForCandidate($employee, $candidate);
            if ($wasTrainer) {
                $conflicts[] = sprintf(
                    '%s war Ausbilder für %s und darf daher nicht als Prüfer eingesetzt werden.',
                    $employee->full_name,
                    $candidate->full_name
                );
            }

            // Check availability (if enabled)
            if ($settings->exam_availability_check_enabled) {
                $isAvailable = $this->checkEmployeeAvailability($employee, $examSchedule->scheduled_at);
                if (!$isAvailable) {
                    $conflicts[] = sprintf(
                        '%s hat keine Verfügbarkeit für %s eingetragen.',
                        $employee->full_name,
                        $examSchedule->scheduled_at->format('d.m.Y H:i')
                    );
                }
            }

            // Check for scheduling conflicts (other exams at same time)
            $hasConflict = $this->checkSchedulingConflict($employeeId, null, $examSchedule);
            if ($hasConflict) {
                $conflicts[] = sprintf(
                    '%s ist bereits für eine andere Prüfung zur selben Zeit eingeplant.',
                    $employee->full_name
                );
            }
        }

        // External examiner checks
        if ($externalExaminerId) {
            $examiner = ExternalExaminer::find($externalExaminerId);

            // Check qualification for exam type
            $isQualified = $this->checkExternalExaminerQualification(
                $examiner,
                $examSchedule->examRegistration->examType
            );

            if (!$isQualified) {
                $conflicts[] = sprintf(
                    '%s ist nicht für diese Prüfungsart qualifiziert.',
                    $examiner->first_name . ' ' . $examiner->last_name
                );
            }

            // Check availability
            if ($settings->exam_availability_check_enabled) {
                $isAvailable = $this->checkExternalExaminerAvailability($examiner, $examSchedule->scheduled_at);
                if (!$isAvailable) {
                    $conflicts[] = sprintf(
                        '%s %s hat keine Verfügbarkeit für %s eingetragen.',
                        $examiner->first_name,
                        $examiner->last_name,
                        $examSchedule->scheduled_at->format('d.m.Y H:i')
                    );
                }
            }

            // Check scheduling conflict
            $hasConflict = $this->checkSchedulingConflict(null, $externalExaminerId, $examSchedule);
            if ($hasConflict) {
                $conflicts[] = sprintf(
                    '%s %s ist bereits für eine andere Prüfung zur selben Zeit eingeplant.',
                    $examiner->first_name,
                    $examiner->last_name
                );
            }
        }

        return [
            'allowed' => empty($conflicts),
            'conflicts' => $conflicts,
        ];
    }

    protected function wasTrainerForCandidate(Employee $trainer, Employee $candidate): bool
    {
        // Check if trainer confirmed any learning records for this candidate
        $wasContentTrainer = TrainingContentLearningRecord::where('trainee_employee_id', $candidate->id)
            ->where('trainer_employee_id', $trainer->id)
            ->where('status', 'confirmed')
            ->exists();

        if ($wasContentTrainer) {
            return true;
        }

        $wasRouteTrainer = TrainingRouteLocationLearningRecord::where('trainee_employee_id', $candidate->id)
            ->where('trainer_employee_id', $trainer->id)
            ->where('status', 'confirmed')
            ->exists();

        return $wasRouteTrainer;
    }

    protected function checkEmployeeAvailability(Employee $employee, Carbon $scheduledAt): bool
    {
        return ExaminerAvailability::where('employee_id', $employee->id)
            ->where('available_from', '<=', $scheduledAt)
            ->where('available_until', '>=', $scheduledAt)
            ->exists();
    }

    protected function checkExternalExaminerAvailability(ExternalExaminer $examiner, Carbon $scheduledAt): bool
    {
        return ExaminerAvailability::where('external_examiner_id', $examiner->id)
            ->where('available_from', '<=', $scheduledAt)
            ->where('available_until', '>=', $scheduledAt)
            ->exists();
    }

    protected function checkExternalExaminerQualification(
        ExternalExaminer $examiner,
        ExamType $examType
    ): bool {
        return ExternalExaminerQualification::where('external_examiner_id', $examiner->id)
            ->where('exam_type_id', $examType->id)
            ->where(function ($q) {
                $q->whereNull('qualification_expires')
                    ->orWhere('qualification_expires', '>=', now());
            })
            ->exists();
    }

    protected function checkSchedulingConflict(
        ?int $employeeId,
        ?int $externalExaminerId,
        ExamSchedule $currentSchedule
    ): bool {
        $query = ExamScheduleExaminer::whereHas('examSchedule', function ($q) use ($currentSchedule) {
            $q->where('id', '!=', $currentSchedule->id)
                ->where('scheduled_at', $currentSchedule->scheduled_at)
                ->whereIn('status', ['scheduled', 'in_progress']);
        });

        if ($employeeId) {
            $query->where('employee_id', $employeeId);
        }

        if ($externalExaminerId) {
            $query->where('external_examiner_id', $externalExaminerId);
        }

        return $query->exists();
    }
}
```

### 3.3 Certificate Generation Service
**File:** `app/Services/ExamCertificateGenerationService.php`

```php
use Barryvdh\DomPDF\Facade\Pdf;

class ExamCertificateGenerationService
{
    /**
     * Generate certificate from multiple exam assessments
     */
    public function generateCertificate(
        Employee $candidate,
        ExamType $examType,
        ExamCertificateTemplate $template,
        array $assessmentIds,
        User $createdBy
    ): ExamCertificate {
        // Validate all assessments are finalized and passed
        $assessments = ExamAssessment::whereIn('id', $assessmentIds)
            ->where('status', 'finalized')
            ->where('overall_result', 'passed')
            ->get();

        if ($assessments->count() !== count($assessmentIds)) {
            throw new \Exception('Nicht alle Prüfungen sind abgeschlossen oder bestanden.');
        }

        // Generate unique certificate number
        $certificateNumber = $this->generateCertificateNumber($examType);

        // Prepare data for placeholders
        $certificateData = $this->prepareCertificateData($candidate, $examType, $assessments);

        // Create certificate record
        $certificate = ExamCertificate::create([
            'candidate_employee_id' => $candidate->id,
            'exam_type_id' => $examType->id,
            'certificate_template_id' => $template->id,
            'certificate_number' => $certificateNumber,
            'exam_assessment_ids' => $assessmentIds,
            'certificate_data' => $certificateData,
            'created_by_user_id' => $createdBy->id,
            'issued_at' => now(),
        ]);

        // Generate PDF
        $pdfPath = $this->renderCertificatePdf($certificate, $template);
        $certificate->update(['pdf_path' => $pdfPath]);

        return $certificate;
    }

    protected function generateCertificateNumber(ExamType $examType): string
    {
        $year = now()->year;
        $typePrefix = strtoupper(substr($examType->code, 0, 3));

        // Get next sequential number for this year
        $lastNumber = ExamCertificate::where('certificate_number', 'LIKE', "{$typePrefix}-{$year}-%")
            ->orderBy('certificate_number', 'desc')
            ->value('certificate_number');

        $nextNumber = 1;
        if ($lastNumber) {
            $parts = explode('-', $lastNumber);
            $nextNumber = intval($parts[2] ?? 0) + 1;
        }

        return sprintf('%s-%d-%04d', $typePrefix, $year, $nextNumber);
    }

    protected function prepareCertificateData(
        Employee $candidate,
        ExamType $examType,
        Collection $assessments
    ): array {
        $examParts = [];
        foreach ($assessments as $assessment) {
            $schedule = $assessment->examSchedule;
            $examParts[] = [
                'part_name' => $schedule->examRegistration->examPartSequence->name,
                'date' => $schedule->scheduled_at->format('d.m.Y'),
                'result' => $assessment->overall_result === 'passed' ? 'Bestanden' : 'Nicht bestanden',
            ];
        }

        return [
            'candidate_name' => $candidate->full_name,
            'candidate_birth_date' => $candidate->date_of_birth?->format('d.m.Y'),
            'exam_type_name' => $examType->name,
            'exam_parts' => $examParts,
            'issue_date' => now()->format('d.m.Y'),
            'examiner_signatures' => $this->getExaminerSignatures($assessments),
        ];
    }

    protected function getExaminerSignatures(Collection $assessments): array
    {
        $signatures = [];
        foreach ($assessments as $assessment) {
            $examiners = $assessment->examSchedule->examiners;
            foreach ($examiners as $examiner) {
                if ($examiner->employee_id) {
                    $signatures[] = $examiner->employee->full_name;
                } else {
                    $examiner_external = $examiner->externalExaminer;
                    $signatures[] = $examiner_external->first_name . ' ' . $examiner_external->last_name;
                }
            }
        }

        return array_unique($signatures);
    }

    protected function renderCertificatePdf(
        ExamCertificate $certificate,
        ExamCertificateTemplate $template
    ): string {
        // Render HTML from template layout
        $html = $this->renderLayoutToHtml($template->layout, $certificate->certificate_data);

        // Generate PDF
        $pdf = Pdf::loadHTML($html)
            ->setPaper($template->layout['page']['size'], $template->layout['page']['orientation']);

        // Save to storage
        $filename = 'certificates/' . $certificate->certificate_number . '.pdf';
        Storage::disk('local')->put($filename, $pdf->output());

        return $filename;
    }

    protected function renderLayoutToHtml(array $layout, array $data): string
    {
        $html = '<html><head><style>
            body { font-family: Arial, sans-serif; }
            .certificate { position: relative; }
            .element { position: absolute; }
            table { border-collapse: collapse; width: 100%; }
            table th, table td { border: 1px solid #000; padding: 8px; text-align: left; }
        </style></head><body><div class="certificate">';

        foreach ($layout['elements'] as $element) {
            $html .= $this->renderElement($element, $data);
        }

        $html .= '</div></body></html>';

        return $html;
    }

    protected function renderElement(array $element, array $data): string
    {
        $style = sprintf(
            'left: %dpx; top: %dpx; width: %s;',
            $element['x'],
            $element['y'],
            is_numeric($element['width']) ? $element['width'] . 'px' : $element['width']
        );

        if (isset($element['fontSize'])) {
            $style .= sprintf(' font-size: %dpx;', $element['fontSize']);
        }

        if (isset($element['fontWeight'])) {
            $style .= sprintf(' font-weight: %s;', $element['fontWeight']);
        }

        if (isset($element['alignment'])) {
            $style .= sprintf(' text-align: %s;', $element['alignment']);
        }

        if (isset($element['color'])) {
            $style .= sprintf(' color: %s;', $element['color']);
        }

        switch ($element['type']) {
            case 'text':
                return sprintf(
                    '<div class="element" style="%s">%s</div>',
                    $style,
                    $element['content']
                );

            case 'placeholder':
                $value = data_get($data, $element['field'], '');
                return sprintf(
                    '<div class="element" style="%s">%s</div>',
                    $style,
                    $value
                );

            case 'image':
                $src = $element['source'] === 'logo'
                    ? asset('images/logo.png')
                    : $element['source'];

                return sprintf(
                    '<div class="element" style="%s"><img src="%s" width="%d" height="%d" /></div>',
                    $style,
                    $src,
                    $element['width'],
                    $element['height']
                );

            case 'table':
                $tableData = data_get($data, $element['source'], []);
                return $this->renderTable($element, $tableData, $style);

            case 'signature':
                $signature = data_get($data, $element['field'], '');
                return sprintf(
                    '<div class="element" style="%s"><p>%s</p><div style="border-top: 1px solid #000; margin-top: 60px;">%s</div></div>',
                    $style,
                    $element['label'],
                    $signature
                );

            default:
                return '';
        }
    }

    protected function renderTable(array $element, array $data, string $baseStyle): string
    {
        $html = sprintf('<div class="element" style="%s"><table>', $baseStyle);

        // Header
        $html .= '<thead><tr>';
        foreach ($element['columns'] as $column) {
            $html .= sprintf('<th>%s</th>', $column['header']);
        }
        $html .= '</tr></thead>';

        // Body
        $html .= '<tbody>';
        foreach ($data as $row) {
            $html .= '<tr>';
            foreach ($element['columns'] as $column) {
                $html .= sprintf('<td>%s</td>', $row[$column['field']] ?? '');
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table></div>';

        return $html;
    }
}
```

---

## Phase 4: Filament Resources (12-16 hours)

### 4.1 Exam Type Resource
**File:** `app/Filament/Admin/Resources/ExamTypeResource.php`

```php
use App\Filament\Concerns\HasSubscriptionAccess;

class ExamTypeResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = ExamType::class;
    protected static ?string $requiredModule = 'personnel_module';
    protected static ?string $requiredFeature = 'exam_organization';
    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $navigationGroup = 'Exam Organization';

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Forms\Components\Section::make('Basic Information')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\TextInput::make('code')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(50)
                        ->alphaNum(),

                    Forms\Components\Textarea::make('description')
                        ->rows(3),

                    Forms\Components\Toggle::make('is_active')
                        ->default(true),
                ])
                ->columns(2),

            Forms\Components\Section::make('Training Requirements (Optional)')
                ->description('Verknüpfung mit Ausbildungsmanagement')
                ->schema([
                    Forms\Components\Toggle::make('requires_training_completion')
                        ->label('Ausbildung erforderlich')
                        ->live(),

                    Forms\Components\Select::make('required_training_content_types')
                        ->label('Erforderliche Lerninhalte')
                        ->multiple()
                        ->relationship('requiredTrainingContentTypes', 'name')
                        ->preload()
                        ->searchable()
                        ->visible(fn ($get) => $get('requires_training_completion')),

                    Forms\Components\TextInput::make('min_completed_learning_units')
                        ->label('Mindestanzahl abgeschlossener Lerneinheiten')
                        ->numeric()
                        ->minValue(0)
                        ->visible(fn ($get) => $get('requires_training_completion')),
                ])
                ->columns(2)
                ->collapsed(),

            Forms\Components\Section::make('Exam Part Sequences')
                ->description('Definieren Sie die Prüfungsabfolge (z.B. Sim, Erstversuch, Wiederholungen)')
                ->schema([
                    Forms\Components\Repeater::make('partSequences')
                        ->relationship('partSequences')
                        ->schema([
                            Forms\Components\TextInput::make('name')
                                ->required()
                                ->label('Name (z.B. "Erstversuch")'),

                            Forms\Components\TextInput::make('sequence')
                                ->numeric()
                                ->default(0)
                                ->label('Reihenfolge'),

                            Forms\Components\Toggle::make('is_retake')
                                ->label('Ist Wiederholung')
                                ->live(),

                            Forms\Components\Select::make('prerequisite_part_id')
                                ->label('Voraussetzung (vorherigen Teil nicht bestanden)')
                                ->relationship('prerequisitePart', 'name')
                                ->visible(fn ($get) => $get('is_retake')),

                            Forms\Components\TextInput::make('max_attempts')
                                ->label('Max. Versuche')
                                ->numeric()
                                ->minValue(1),

                            Forms\Components\TextInput::make('days_between_attempts')
                                ->label('Tage zwischen Versuchen')
                                ->numeric()
                                ->minValue(0)
                                ->helperText('Wartezeit nach fehlgeschlagenem Versuch'),
                        ])
                        ->columns(3)
                        ->defaultItems(0)
                        ->orderColumn('sequence')
                        ->collapsible(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('code')
                    ->searchable()
                    ->badge(),

                Tables\Columns\TextColumn::make('partSequences_count')
                    ->counts('partSequences')
                    ->label('Prüfungsteile'),

                Tables\Columns\IconColumn::make('requires_training_completion')
                    ->boolean()
                    ->label('Training erforderlich'),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
            ]);
    }
}
```

### 4.2 Exam Registration Resource
**File:** `app/Filament/Admin/Resources/ExamRegistrationResource.php`

```php
class ExamRegistrationResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = ExamRegistration::class;
    protected static ?string $requiredModule = 'personnel_module';
    protected static ?string $requiredFeature = 'exam_organization';
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationGroup = 'Exam Organization';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('candidate.full_name')
                    ->label('Kandidat')
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('examType.name')
                    ->label('Prüfungstyp')
                    ->searchable(),

                Tables\Columns\TextColumn::make('examPartSequence.name')
                    ->label('Prüfungsteil'),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'warning' => 'pending_approval',
                        'success' => 'approved',
                        'danger' => 'rejected',
                        'info' => 'scheduled',
                        'primary' => 'completed',
                        'gray' => 'cancelled',
                    ])
                    ->formatStateUsing(fn ($state) => match($state) {
                        'pending_approval' => 'Wartet auf Genehmigung',
                        'approved' => 'Genehmigt',
                        'rejected' => 'Abgelehnt',
                        'scheduled' => 'Eingeplant',
                        'completed' => 'Abgeschlossen',
                        'cancelled' => 'Abgebrochen',
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Angemeldet am')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending_approval' => 'Wartet auf Genehmigung',
                        'approved' => 'Genehmigt',
                        'rejected' => 'Abgelehnt',
                        'scheduled' => 'Eingeplant',
                        'completed' => 'Abgeschlossen',
                        'cancelled' => 'Abgebrochen',
                    ]),

                Tables\Filters\SelectFilter::make('exam_type_id')
                    ->relationship('examType', 'name')
                    ->label('Prüfungstyp'),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\Action::make('approve')
                    ->label('Genehmigen')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => $record->status === 'pending_approval')
                    ->requiresConfirmation()
                    ->form([
                        Forms\Components\Textarea::make('approval_notes')
                            ->label('Notizen zur Genehmigung')
                            ->rows(3),
                    ])
                    ->action(function ($record, array $data) {
                        $record->update([
                            'status' => 'approved',
                            'reviewed_by_user_id' => auth()->id(),
                            'reviewed_at' => now(),
                            'approval_notes' => $data['approval_notes'] ?? null,
                        ]);

                        // Notify candidate
                        $record->candidate->user?->notify(new ExamRegistrationApproved($record));

                        Notification::make()
                            ->success()
                            ->title('Anmeldung genehmigt')
                            ->send();
                    }),

                Actions\Action::make('reject')
                    ->label('Ablehnen')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn ($record) => $record->status === 'pending_approval')
                    ->requiresConfirmation()
                    ->form([
                        Forms\Components\Textarea::make('rejection_reason')
                            ->label('Begründung für Ablehnung')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function ($record, array $data) {
                        $record->update([
                            'status' => 'rejected',
                            'reviewed_by_user_id' => auth()->id(),
                            'reviewed_at' => now(),
                            'rejection_reason' => $data['rejection_reason'],
                        ]);

                        // Notify candidate
                        $record->candidate->user?->notify(new ExamRegistrationRejected($record));

                        Notification::make()
                            ->success()
                            ->title('Anmeldung abgelehnt')
                            ->send();
                    }),

                Actions\Action::make('schedule')
                    ->label('Einplanen')
                    ->icon('heroicon-o-calendar')
                    ->color('primary')
                    ->visible(fn ($record) => $record->status === 'approved')
                    ->url(fn ($record) => route('filament.admin.resources.exam-schedules.create', ['registration' => $record->id])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExamRegistrations::route('/'),
            'view' => Pages\ViewExamRegistration::route('/{record}'),
        ];
    }
}
```

### 4.3 Exam Schedule Resource
**File:** `app/Filament/Admin/Resources/ExamScheduleResource.php`

```php
class ExamScheduleResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = ExamSchedule::class;
    protected static ?string $requiredModule = 'personnel_module';
    protected static ?string $requiredFeature = 'exam_organization';
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationGroup = 'Exam Organization';

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Forms\Components\Section::make('Exam Details')
                ->schema([
                    Forms\Components\Select::make('exam_registration_id')
                        ->label('Prüfungsanmeldung')
                        ->relationship('examRegistration', 'id', fn($query) => $query->where('status', 'approved'))
                        ->getOptionLabelFromRecordUsing(function ($record) {
                            return sprintf(
                                '%s - %s (%s)',
                                $record->candidate->full_name,
                                $record->examType->name,
                                $record->examPartSequence->name
                            );
                        })
                        ->searchable()
                        ->required()
                        ->disabled(fn ($record) => $record !== null),

                    Forms\Components\DateTimePicker::make('scheduled_at')
                        ->label('Prüfungstermin')
                        ->required()
                        ->minDate(fn () => now()->addDays(SystemSetting::first()->exam_min_days_before_schedule ?? 14))
                        ->seconds(false),

                    Forms\Components\TextInput::make('duration_minutes')
                        ->label('Dauer (Minuten)')
                        ->numeric()
                        ->minValue(15)
                        ->default(120),

                    Forms\Components\TextInput::make('location')
                        ->label('Ort/Raum')
                        ->maxLength(255),

                    Forms\Components\KeyValue::make('resources')
                        ->label('Benötigte Ressourcen/Materialien')
                        ->keyLabel('Ressource')
                        ->valueLabel('Menge/Beschreibung')
                        ->reorderable(),

                    Forms\Components\Textarea::make('notes')
                        ->label('Notizen')
                        ->rows(3),

                    Forms\Components\Select::make('status')
                        ->options([
                            'scheduled' => 'Eingeplant',
                            'in_progress' => 'Läuft',
                            'completed' => 'Abgeschlossen',
                            'cancelled' => 'Abgesagt',
                        ])
                        ->default('scheduled')
                        ->required(),
                ])
                ->columns(2),

            Forms\Components\Section::make('Examiners')
                ->description('Prüfer zuweisen (Konflikte werden automatisch geprüft)')
                ->schema([
                    Forms\Components\Repeater::make('examiners')
                        ->relationship('examiners')
                        ->schema([
                            Forms\Components\Select::make('examiner_type')
                                ->label('Typ')
                                ->options([
                                    'internal' => 'Interner Mitarbeiter',
                                    'external' => 'Externer Prüfer',
                                ])
                                ->required()
                                ->live(),

                            Forms\Components\Select::make('employee_id')
                                ->label('Mitarbeiter')
                                ->relationship('employee', 'id')
                                ->getOptionLabelFromRecordUsing(fn ($record) => $record->full_name)
                                ->searchable()
                                ->visible(fn ($get) => $get('examiner_type') === 'internal')
                                ->live()
                                ->afterStateUpdated(function ($state, $set, $get, $livewire) {
                                    if ($state && $livewire->record) {
                                        $conflictService = app(ExamConflictDetectionService::class);
                                        $check = $conflictService->canAssignExaminer(
                                            $livewire->record,
                                            $state,
                                            null
                                        );

                                        if (!$check['allowed']) {
                                            Notification::make()
                                                ->danger()
                                                ->title('Konflikt erkannt!')
                                                ->body(implode(' ', $check['conflicts']))
                                                ->persistent()
                                                ->send();
                                        }
                                    }
                                }),

                            Forms\Components\Select::make('external_examiner_id')
                                ->label('Externer Prüfer')
                                ->relationship('externalExaminer', 'id')
                                ->getOptionLabelFromRecordUsing(fn ($record) => $record->first_name . ' ' . $record->last_name)
                                ->searchable()
                                ->visible(fn ($get) => $get('examiner_type') === 'external')
                                ->live()
                                ->afterStateUpdated(function ($state, $set, $get, $livewire) {
                                    if ($state && $livewire->record) {
                                        $conflictService = app(ExamConflictDetectionService::class);
                                        $check = $conflictService->canAssignExaminer(
                                            $livewire->record,
                                            null,
                                            $state
                                        );

                                        if (!$check['allowed']) {
                                            Notification::make()
                                                ->danger()
                                                ->title('Konflikt erkannt!')
                                                ->body(implode(' ', $check['conflicts']))
                                                ->persistent()
                                                ->send();
                                        }
                                    }
                                }),

                            Forms\Components\Select::make('role')
                                ->label('Rolle')
                                ->options([
                                    'lead_examiner' => 'Hauptprüfer',
                                    'co_examiner' => 'Co-Prüfer',
                                    'observer' => 'Beobachter',
                                ])
                                ->default('co_examiner')
                                ->required(),

                            Forms\Components\Toggle::make('is_available')
                                ->label('Verfügbarkeit bestätigt')
                                ->default(false),
                        ])
                        ->columns(4)
                        ->defaultItems(2)
                        ->addActionLabel('Prüfer hinzufügen'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('examRegistration.candidate.full_name')
                    ->label('Kandidat')
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('examRegistration.examType.name')
                    ->label('Prüfungstyp'),

                Tables\Columns\TextColumn::make('scheduled_at')
                    ->label('Termin')
                    ->dateTime()
                    ->sortable(),

                Tables\Columns\TextColumn::make('location')
                    ->label('Ort'),

                Tables\Columns\TextColumn::make('examiners_count')
                    ->counts('examiners')
                    ->label('Prüfer'),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'info' => 'scheduled',
                        'warning' => 'in_progress',
                        'success' => 'completed',
                        'danger' => 'cancelled',
                    ])
                    ->formatStateUsing(fn ($state) => match($state) {
                        'scheduled' => 'Eingeplant',
                        'in_progress' => 'Läuft',
                        'completed' => 'Abgeschlossen',
                        'cancelled' => 'Abgesagt',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status'),
                Tables\Filters\Filter::make('scheduled_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label('Von'),
                        Forms\Components\DatePicker::make('until')
                            ->label('Bis'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['from'], fn ($q, $date) => $q->whereDate('scheduled_at', '>=', $date))
                            ->when($data['until'], fn ($q, $date) => $q->whereDate('scheduled_at', '<=', $date));
                    }),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\Action::make('create_assessment')
                    ->label('Niederschrift erstellen')
                    ->icon('heroicon-o-document-text')
                    ->color('primary')
                    ->visible(fn ($record) => $record->status === 'completed' && !$record->assessment)
                    ->url(fn ($record) => route('filament.admin.resources.exam-assessments.create', ['schedule' => $record->id])),
            ]);
    }
}
```

*(Continue with more resources: ExternalExaminerResource, ExamAssessmentResource, ExamCertificateTemplateResource...)*

---

## Phase 5: Custom Pages (12-18 hours)

### 5.1 Candidate Exam Registration Page
**File:** `app/Filament/Admin/Pages/ExamRegistrationPortal.php`

For candidates to register for exams, see eligible exam parts, upload documents, etc.

### 5.2 Examiner Dashboard
**File:** `app/Filament/Admin/Pages/ExaminerDashboard.php`

For examiners to see their assigned exams, pending assessments, availability calendar.

### 5.3 Visual Certificate Builder
**File:** `app/Filament/Admin/Pages/CertificateTemplateBuilder.php`

Drag-and-drop interface to design certificate layouts (similar to form builder but for PDF layout).

### 5.4 Exam Calendar View
**File:** `app/Filament/Admin/Pages/ExamCalendar.php`

Monthly/weekly calendar view showing scheduled exams, examiner availability, conflicts.

---

## Phase 6: Notifications & Workflows (6-8 hours)

### 6.1 Notifications
- `ExamRegistrationApproved`
- `ExamRegistrationRejected`
- `ExamScheduled`
- `ExamReminder` (1 day before)
- `AssessmentNeedsApproval`
- `CertificateIssued`

### 6.2 Email Templates
- Registration approval/rejection
- Exam scheduling confirmation
- Assessment approval workflow
- Certificate issuance

---

## Phase 7: Testing & Documentation (8-10 hours)

### 7.1 Pest Tests
- Exam eligibility checks
- Conflict detection (trainer-examiner)
- Certificate generation
- Approval workflows

### 7.2 Configuration & Deployment
- BillableItem setup
- Config subscription mapping
- Migrations
- Seeders

---

## Time Estimate Breakdown

| Phase | Task | Hours |
|-------|------|-------|
| 1 | Database Schema & Migrations (10 migrations) | 10-14 |
| 2 | Roles, Permissions & Seeders | 3-5 |
| 3 | Services & Business Logic (3 services) | 10-14 |
| 4 | Filament Resources (6 resources) | 12-16 |
| 5 | Custom Pages (4 complex pages) | 12-18 |
| 6 | Notifications & Workflows | 6-8 |
| 7 | Testing & Documentation | 8-10 |
| **TOTAL** | **55-75 hours** |

---

## Success Criteria

1. ✅ Candidates can register for eligible exam parts based on training completion
2. ✅ Tenant-admin can configure exam types, sequences, and retake rules
3. ✅ Conflict detection prevents trainers from examining their trainees
4. ✅ Optional calendar integration and availability checks
5. ✅ Internal and external examiners supported
6. ✅ Multi-step assessment approval workflow
7. ✅ Visual certificate builder with drag-and-drop layout
8. ✅ PDF certificates generated from multiple exam parts
9. ✅ All features can be toggled on/off by tenant-admin
10. ✅ Hybrid integration with Training Management (optional)

---

## Configuration

**BillableItem SQL:**

```sql
INSERT INTO billable_items (
    name, code, item_type, price_monthly, price_yearly,
    description, is_active, trial_days,
    stripe_product_id, stripe_price_id_monthly, stripe_price_id_yearly
) VALUES (
    'Exam Organization',
    'exam_organization',
    'feature',
    30.00,
    300.00,
    'Vollständiges Prüfungsorganisations-System mit Anmeldungen, Planung, Bewertungen, visuellen Bescheinigungen und optionaler Kalenderintegration',
    true,
    30,
    'prod_ExamOrg', -- Replace with Stripe Product ID
    'price_ExamOrgMonthly', -- Replace
    'price_ExamOrgYearly' -- Replace
);
```

**Config Update (`config/resource_subscriptions.php`):**

```php
'resources' => [
    'ExamTypeResource' => [
        'module' => 'personnel_module',
        'feature' => 'exam_organization',
    ],
    'ExamRegistrationResource' => [
        'module' => 'personnel_module',
        'feature' => 'exam_organization',
    ],
    // ... all other exam resources
],

'pages' => [
    'ExamRegistrationPortal' => [
        'module' => 'personnel_module',
        'feature' => 'exam_organization',
    ],
    'ExaminerDashboard' => [
        'module' => 'personnel_module',
        'feature' => 'exam_organization',
    ],
    'CertificateTemplateBuilder' => [
        'module' => 'personnel_module',
        'feature' => 'exam_organization',
    ],
    'ExamCalendar' => [
        'module' => 'personnel_module',
        'feature' => 'exam_organization',
    ],
],
```

---

**Plan saved to:** `/home/daniel/railsky-app/EXAM_ORGANIZATION_IMPLEMENTATION_PLAN.md`

**Ready for implementation:** ✅
**Estimated total time:** 55-75 hours
**Billable as:** `exam_organization` feature (€30/mo or €300/yr)
