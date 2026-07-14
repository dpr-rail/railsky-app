# Training Management System - Implementation Plan (Phase 1)

> **STATUS (2026-05-11): WEITGEHEND IMPLEMENTIERT**
> Phasen 1–6 abgeschlossen. Phase 7 (Testing) teilweise (27 Pest-Tests vorhanden, Coverage unvollständig).
> Vorhandene Klassen (Code-Scan bestätigt):
> - Models: `TrainingAssignment`, `TrainingRoute`, `TrainingLocation`, `TrainingFeedbackForm`, `TrainingFeedbackResponse`, `LearningUnitType`, `ProfessionalExperienceType`
> - Services: `TrainingAssignmentService`, `TrainingProgressService`, `TrainingFeedbackService`
> - Resources: `TrainingAssignment`, `TrainingLocation`, `TrainingRoute`, `TrainingContentType`, `TrainingFeedbackForm`, `LearningUnitType`
> - Pages: `TraineeDashboard`, `TrainerDashboard`, `TrainingManagerDashboard`

**Version:** 1.0
**Created:** 2025-10-18
**Scope:** Ausbildungsmanagement only (not Prüfungsorganisation)

## Executive Summary

This plan outlines the implementation of a comprehensive Training Management system for RailSky. The system manages training assignments, route/location knowledge, learning units, and progress tracking with automatic user provisioning.

**Key Architecture Decisions:**
- **Multi-Tenancy:** Each tenant has separate PostgreSQL database (no tenant_id in queries)
- **Trainee Representation:** Employee with active TrainingAssignment
- **Auto User Provisioning:** User accounts created automatically when TrainingAssignment is created
- **Trainer Identification:** Automatic via TF function + manual permission assignment
- **Roles:** TrainingManager (role), Trainee (role), Trainer (permission)

**Estimated Total Time:** 45-65 hours

---

## Phase 1: Database Schema & Migrations (8-12 hours)

### 1.1 Training Content Types
**Migration:** `create_training_content_types_table.php`

```php
Schema::create('training_content_types', function (Blueprint $table) {
    $table->id();
    $table->string('name'); // e.g., "Sicherheitsunterweisung", "Fahrzeugkunde"
    $table->text('description')->nullable();
    $table->enum('duration_unit', ['hours', 'shifts', 'days', 'count', 'kilometers', 'other']);
    $table->decimal('default_duration', 10, 2)->nullable(); // Default amount
    $table->boolean('requires_trainee_feedback')->default(false);
    $table->boolean('requires_trainer_feedback')->default(false);
    $table->unsignedBigInteger('trainee_feedback_form_id')->nullable();
    $table->unsignedBigInteger('trainer_feedback_form_id')->nullable();
    $table->boolean('trainee_can_see_trainer_feedback')->default(false);
    $table->boolean('trainer_must_confirm_trainee_feedback')->default(false);
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('trainee_feedback_form_id')->references('id')->on('feedback_forms')->nullOnDelete();
    $table->foreign('trainer_feedback_form_id')->references('id')->on('feedback_forms')->nullOnDelete();
});
```

### 1.2 Routes & Locations
**Migration:** `create_training_routes_and_locations_table.php`

```php
// Routes
Schema::create('training_routes', function (Blueprint $table) {
    $table->id();
    $table->string('code')->unique(); // e.g., "R-001"
    $table->string('name'); // e.g., "Hamburg Hbf - Lübeck Hbf"
    $table->text('description')->nullable();
    $table->boolean('has_sections')->default(false);
    $table->json('metadata')->nullable(); // Flexible key-value pairs (at least 5 fields)
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();
});

// Route Sections
Schema::create('training_route_sections', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('route_id');
    $table->string('name'); // e.g., "Abschnitt A: Hamburg Hbf - Hamburg-Wandsbek"
    $table->integer('sequence')->default(0); // Order of sections
    $table->decimal('distance_km', 10, 2)->nullable();
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('route_id')->references('id')->on('training_routes')->cascadeOnDelete();
});

// Locations
Schema::create('training_locations', function (Blueprint $table) {
    $table->id();
    $table->string('code')->unique(); // e.g., "L-HH-001"
    $table->string('name'); // e.g., "Betriebswerk Hamburg"
    $table->text('description')->nullable();
    $table->json('metadata')->nullable(); // Flexible key-value pairs
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();
});
```

### 1.3 Deployment Locations & Requirements
**Migration:** `create_training_deployment_requirements_table.php`

```php
// Link deployment locations to required routes/locations
Schema::create('deployment_location_route_requirements', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('deployment_location_id'); // From existing deployment_locations
    $table->unsignedBigInteger('training_route_id')->nullable();
    $table->unsignedBigInteger('training_location_id')->nullable();
    $table->timestamps();

    $table->foreign('deployment_location_id')->references('id')->on('deployment_locations')->cascadeOnDelete();
    $table->foreign('training_route_id')->references('id')->on('training_routes')->cascadeOnDelete();
    $table->foreign('training_location_id')->references('id')->on('training_locations')->cascadeOnDelete();

    // Either route OR location must be set
    $table->check('(training_route_id IS NOT NULL AND training_location_id IS NULL) OR (training_route_id IS NULL AND training_location_id IS NOT NULL)');
});
```

### 1.4 Experience Types
**Migration:** `create_training_experience_types_table.php`

```php
Schema::create('training_experience_types', function (Blueprint $table) {
    $table->id();
    $table->string('name'); // e.g., "Neuling", "Berufserfahren (andere Bahn)", "Tf mit >5 Jahren"
    $table->text('description')->nullable();
    $table->integer('priority')->default(0); // Lower = less experience
    $table->timestamps();
    $table->softDeletes();
});
```

### 1.5 Learning Unit Types
**Migration:** `create_learning_unit_types_table.php`

```php
Schema::create('learning_unit_types', function (Blueprint $table) {
    $table->id();
    $table->string('name'); // e.g., "Selbstfahren", "Video anschauen", "Bei Dunkelheit fahren"
    $table->text('description')->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();
});
```

### 1.6 Learning Requirements
**Migration:** `create_learning_requirements_table.php`

```php
// Requirements for training content by experience type
Schema::create('training_content_requirements', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('training_content_type_id');
    $table->unsignedBigInteger('experience_type_id');
    $table->integer('required_repetitions')->default(1);
    $table->timestamps();

    $table->foreign('training_content_type_id')->references('id')->on('training_content_types')->cascadeOnDelete();
    $table->foreign('experience_type_id')->references('id')->on('training_experience_types')->cascadeOnDelete();

    $table->unique(['training_content_type_id', 'experience_type_id'], 'content_experience_unique');
});

// Requirements for route/location knowledge by experience type and learning unit type
Schema::create('route_location_learning_requirements', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('training_route_id')->nullable();
    $table->unsignedBigInteger('training_location_id')->nullable();
    $table->unsignedBigInteger('deployment_location_id')->nullable(); // If specific to deployment location
    $table->unsignedBigInteger('experience_type_id');
    $table->unsignedBigInteger('learning_unit_type_id');
    $table->integer('required_repetitions')->default(1);
    $table->boolean('applies_to_both_directions')->default(true); // For routes
    $table->timestamps();

    $table->foreign('training_route_id')->references('id')->on('training_routes')->cascadeOnDelete();
    $table->foreign('training_location_id')->references('id')->on('training_locations')->cascadeOnDelete();
    $table->foreign('deployment_location_id')->references('id')->on('deployment_locations')->cascadeOnDelete();
    $table->foreign('experience_type_id')->references('id')->on('training_experience_types')->cascadeOnDelete();
    $table->foreign('learning_unit_type_id')->references('id')->on('learning_unit_types')->cascadeOnDelete();

    // Either route OR location must be set
    $table->check('(training_route_id IS NOT NULL AND training_location_id IS NULL) OR (training_route_id IS NULL AND training_location_id IS NOT NULL)');
});
```

### 1.7 Training Assignments
**Migration:** `create_training_assignments_table.php`

```php
Schema::create('training_assignments', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('employee_id'); // The trainee
    $table->unsignedBigInteger('training_manager_id'); // Employee who created assignment
    $table->unsignedBigInteger('experience_type_id'); // Determines auto-populated requirements
    $table->date('start_date');
    $table->date('target_completion_date')->nullable();
    $table->date('actual_completion_date')->nullable();
    $table->enum('status', ['draft', 'active', 'completed', 'cancelled'])->default('draft');
    $table->text('notes')->nullable();
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('employee_id')->references('id')->on('employees')->cascadeOnDelete();
    $table->foreign('training_manager_id')->references('id')->on('employees')->cascadeOnDelete();
    $table->foreign('experience_type_id')->references('id')->on('training_experience_types')->cascadeOnDelete();
});
```

### 1.8 Training Assignment Items
**Migration:** `create_training_assignment_items_table.php`

```php
// Content-based learning items
Schema::create('training_assignment_content_items', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('training_assignment_id');
    $table->unsignedBigInteger('training_content_type_id');
    $table->integer('required_repetitions'); // Auto-populated, can be adjusted by manager
    $table->text('adjustment_reason')->nullable(); // Required if reduced from default
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('training_assignment_id')->references('id')->on('training_assignments')->cascadeOnDelete();
    $table->foreign('training_content_type_id')->references('id')->on('training_content_types')->cascadeOnDelete();
});

// Route/Location knowledge items
Schema::create('training_assignment_route_location_items', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('training_assignment_id');
    $table->unsignedBigInteger('training_route_id')->nullable();
    $table->unsignedBigInteger('training_location_id')->nullable();
    $table->unsignedBigInteger('deployment_location_id')->nullable(); // Why this route/location is assigned
    $table->unsignedBigInteger('learning_unit_type_id');
    $table->unsignedBigInteger('route_section_id')->nullable(); // If route has sections
    $table->enum('direction', ['forward', 'backward'])->nullable(); // For routes
    $table->integer('required_repetitions'); // Auto-populated, can be adjusted
    $table->text('adjustment_reason')->nullable();
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('training_assignment_id')->references('id')->on('training_assignments')->cascadeOnDelete();
    $table->foreign('training_route_id')->references('id')->on('training_routes')->cascadeOnDelete();
    $table->foreign('training_location_id')->references('id')->on('training_locations')->cascadeOnDelete();
    $table->foreign('deployment_location_id')->references('id')->on('deployment_locations')->cascadeOnDelete();
    $table->foreign('learning_unit_type_id')->references('id')->on('learning_unit_types')->cascadeOnDelete();
    $table->foreign('route_section_id')->references('id')->on('training_route_sections')->cascadeOnDelete();

    $table->check('(training_route_id IS NOT NULL AND training_location_id IS NULL) OR (training_route_id IS NULL AND training_location_id IS NOT NULL)');
});
```

### 1.9 Learning Records
**Migration:** `create_learning_records_table.php`

```php
// Content learning records
Schema::create('training_content_learning_records', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('assignment_content_item_id');
    $table->unsignedBigInteger('trainee_employee_id'); // For quick lookup
    $table->unsignedBigInteger('trainer_employee_id')->nullable(); // Internal trainer
    $table->string('external_trainer_name')->nullable();
    $table->string('external_trainer_company')->nullable();
    $table->text('external_trainer_signature')->nullable(); // Base64 encoded signature
    $table->date('learning_date');
    $table->time('start_time')->nullable();
    $table->time('end_time')->nullable();
    $table->decimal('duration_value', 10, 2)->nullable();
    $table->enum('status', ['pending_trainer_confirmation', 'confirmed', 'rejected'])->default('pending_trainer_confirmation');
    $table->text('trainee_notes')->nullable();
    $table->text('trainer_notes')->nullable();
    $table->timestamp('trainer_confirmed_at')->nullable();
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('assignment_content_item_id')->references('id')->on('training_assignment_content_items')->cascadeOnDelete();
    $table->foreign('trainee_employee_id')->references('id')->on('employees')->cascadeOnDelete();
    $table->foreign('trainer_employee_id')->references('id')->on('employees')->nullOnDelete();
});

// Route/Location learning records
Schema::create('training_route_location_learning_records', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('assignment_route_location_item_id');
    $table->unsignedBigInteger('trainee_employee_id');
    $table->unsignedBigInteger('trainer_employee_id')->nullable();
    $table->string('external_trainer_name')->nullable();
    $table->string('external_trainer_company')->nullable();
    $table->text('external_trainer_signature')->nullable();
    $table->date('learning_date');
    $table->time('start_time')->nullable();
    $table->time('end_time')->nullable();
    $table->enum('status', ['pending_trainer_confirmation', 'confirmed', 'rejected'])->default('pending_trainer_confirmation');
    $table->text('trainee_notes')->nullable();
    $table->text('trainer_notes')->nullable();
    $table->timestamp('trainer_confirmed_at')->nullable();
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('assignment_route_location_item_id', 'fk_route_location_item')->references('id')->on('training_assignment_route_location_items')->cascadeOnDelete();
    $table->foreign('trainee_employee_id')->references('id')->on('employees')->cascadeOnDelete();
    $table->foreign('trainer_employee_id')->references('id')->on('employees')->nullOnDelete();
});
```

### 1.10 Feedback Forms
**Migration:** `create_feedback_forms_table.php`

```php
Schema::create('feedback_forms', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->text('description')->nullable();
    $table->json('schema'); // Field definitions (type, label, required, options, bad_result_criteria)
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();
});

// Example schema structure:
/*
[
    {
        "key": "technical_competence",
        "type": "likert",
        "label": "Technische Kompetenz",
        "required": true,
        "options": ["1", "2", "3", "4", "5"],
        "bad_result": ["1", "2"]
    },
    {
        "key": "safety_awareness",
        "type": "checkbox",
        "label": "Sicherheitsregeln beachtet",
        "required": true,
        "bad_result": false
    },
    {
        "key": "comments",
        "type": "text",
        "label": "Bemerkungen",
        "required": false
    }
]
*/

Schema::create('feedback_submissions', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('feedback_form_id');
    $table->unsignedBigInteger('learning_record_id'); // Polymorphic would be better but simpler this way
    $table->enum('learning_record_type', ['content', 'route_location']);
    $table->enum('submitted_by_role', ['trainee', 'trainer']);
    $table->unsignedBigInteger('submitted_by_employee_id');
    $table->json('responses'); // Key-value pairs matching schema
    $table->boolean('has_bad_results')->default(false); // Auto-calculated
    $table->timestamp('confirmed_at')->nullable(); // If other party needs to confirm
    $table->unsignedBigInteger('confirmed_by_employee_id')->nullable();
    $table->timestamps();
    $table->softDeletes();

    $table->foreign('feedback_form_id')->references('id')->on('feedback_forms')->cascadeOnDelete();
    $table->foreign('submitted_by_employee_id')->references('id')->on('employees')->cascadeOnDelete();
    $table->foreign('confirmed_by_employee_id')->references('id')->on('employees')->nullOnDelete();
});
```

### 1.11 User Auto-Provisioning
**Observer:** `TrainingAssignmentObserver.php`

```php
class TrainingAssignmentObserver
{
    public function created(TrainingAssignment $assignment): void
    {
        // Auto-create user account for trainee if not exists
        $trainee = $assignment->employee;

        if (!$trainee->user) {
            $user = User::create([
                'name' => $trainee->full_name,
                'email' => $trainee->email ?? $trainee->id . '@temp.railsky.local', // Temp email if none
                'password' => Hash::make(Str::random(16)), // Random password, must be changed
                'employee_id' => $trainee->id,
                'must_change_password' => true,
            ]);

            // Assign Trainee role
            $user->assignRole('Trainee');

            // Send welcome email with password reset link
            $user->notify(new TraineeAccountCreated($assignment));
        } else {
            // Ensure user has Trainee role
            if (!$assignment->employee->user->hasRole('Trainee')) {
                $assignment->employee->user->assignRole('Trainee');
            }
        }

        // Auto-create user for training manager if not exists
        $manager = $assignment->trainingManager;
        if (!$manager->user) {
            $user = User::create([
                'name' => $manager->full_name,
                'email' => $manager->email ?? $manager->id . '@temp.railsky.local',
                'password' => Hash::make(Str::random(16)),
                'employee_id' => $manager->id,
                'must_change_password' => true,
            ]);

            $user->assignRole('TrainingManager');
            $user->notify(new TrainingManagerAccountCreated());
        } else {
            if (!$manager->user->hasRole('TrainingManager')) {
                $manager->user->assignRole('TrainingManager');
            }
        }
    }
}
```

---

## Phase 2: Roles, Permissions & Seeders (4-6 hours)

### 2.1 Role & Permission Seeder
**File:** `database/seeders/TrainingRolesAndPermissionsSeeder.php`

```php
class TrainingRolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Training Management Permissions
        $permissions = [
            // Training Manager
            'manage_training_assignments',
            'create_training_assignments',
            'edit_training_assignments',
            'delete_training_assignments',
            'manage_learning_requirements',
            'view_all_trainee_progress',

            // Trainee
            'view_own_training_assignment',
            'record_own_learning',
            'submit_trainee_feedback',
            'view_own_progress',

            // Trainer
            'confirm_learning_records',
            'submit_trainer_feedback',
            'view_assigned_trainees',

            // Configuration (Tenant Admin / Training Manager)
            'manage_training_content_types',
            'manage_training_routes',
            'manage_training_locations',
            'manage_experience_types',
            'manage_learning_unit_types',
            'manage_learning_requirements',
            'manage_feedback_forms',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Create Roles
        $trainingManagerRole = Role::create(['name' => 'TrainingManager']);
        $trainingManagerRole->givePermissionTo([
            'manage_training_assignments',
            'create_training_assignments',
            'edit_training_assignments',
            'delete_training_assignments',
            'manage_learning_requirements',
            'view_all_trainee_progress',
            'manage_training_content_types',
            'manage_training_routes',
            'manage_training_locations',
            'manage_experience_types',
            'manage_learning_unit_types',
            'manage_learning_requirements',
            'manage_feedback_forms',
            'view_assigned_trainees',
        ]);

        $traineeRole = Role::create(['name' => 'Trainee']);
        $traineeRole->givePermissionTo([
            'view_own_training_assignment',
            'record_own_learning',
            'submit_trainee_feedback',
            'view_own_progress',
        ]);

        // Trainer is a permission, not a role (assigned to TF employees or manually)
        // Auto-assigned to employees with TF function via EmployeeFunctionAssignmentObserver
    }
}
```

### 2.2 Employee Function Observer (Auto Trainer Permission)
**File:** `app/Observers/EmployeeFunctionAssignmentObserver.php`

```php
class EmployeeFunctionAssignmentObserver
{
    public function created(EmployeeFunctionAssignment $assignment): void
    {
        // Check if this is a TF (Triebfahrzeugführer) function
        if ($assignment->employeeFunction->is_driver_function) {
            $employee = $assignment->employee;

            if ($employee->user) {
                // Grant Trainer permissions
                $employee->user->givePermissionTo([
                    'confirm_learning_records',
                    'submit_trainer_feedback',
                    'view_assigned_trainees',
                ]);
            }
        }
    }

    public function deleted(EmployeeFunctionAssignment $assignment): void
    {
        // Revoke Trainer permissions if no longer TF
        if ($assignment->employeeFunction->is_driver_function) {
            $employee = $assignment->employee;

            // Check if employee still has any TF function assignments
            $stillHasTFFunction = EmployeeFunctionAssignment::where('employee_id', $employee->id)
                ->whereHas('employeeFunction', fn($q) => $q->where('is_driver_function', true))
                ->exists();

            if (!$stillHasTFFunction && $employee->user) {
                // Only revoke if not manually assigned
                if (!$employee->user->hasDirectPermission('confirm_learning_records')) {
                    $employee->user->revokePermissionTo([
                        'confirm_learning_records',
                        'submit_trainer_feedback',
                        'view_assigned_trainees',
                    ]);
                }
            }
        }
    }
}
```

---

## Phase 3: Filament Resources (12-18 hours)

### 3.1 Training Content Type Resource
**File:** `app/Filament/Admin/Resources/TrainingContentTypeResource.php`

```php
use App\Filament\Concerns\HasSubscriptionAccess;

class TrainingContentTypeResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = TrainingContentType::class;
    protected static ?string $requiredModule = 'personnel_module';
    protected static ?string $requiredFeature = 'training_management';
    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $navigationGroup = 'Training Management';

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Forms\Components\Section::make('Basic Information')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\Textarea::make('description')
                        ->rows(3),

                    Forms\Components\Select::make('duration_unit')
                        ->required()
                        ->options([
                            'hours' => 'Stunden',
                            'shifts' => 'Schichten',
                            'days' => 'Tage',
                            'count' => 'Anzahl',
                            'kilometers' => 'Kilometer',
                            'other' => 'Andere',
                        ]),

                    Forms\Components\TextInput::make('default_duration')
                        ->numeric()
                        ->step(0.01)
                        ->label('Default Duration/Amount'),

                    Forms\Components\Toggle::make('is_active')
                        ->default(true),
                ])
                ->columns(2),

            Forms\Components\Section::make('Feedback Settings')
                ->schema([
                    Forms\Components\Toggle::make('requires_trainee_feedback')
                        ->live()
                        ->label('Azubi muss Feedback geben'),

                    Forms\Components\Select::make('trainee_feedback_form_id')
                        ->label('Azubi Feedback-Formular')
                        ->relationship('traineeFeedbackForm', 'name')
                        ->searchable()
                        ->preload()
                        ->visible(fn ($get) => $get('requires_trainee_feedback')),

                    Forms\Components\Toggle::make('requires_trainer_feedback')
                        ->live()
                        ->label('Ausbilder muss Feedback geben'),

                    Forms\Components\Select::make('trainer_feedback_form_id')
                        ->label('Ausbilder Feedback-Formular')
                        ->relationship('trainerFeedbackForm', 'name')
                        ->searchable()
                        ->preload()
                        ->visible(fn ($get) => $get('requires_trainer_feedback')),

                    Forms\Components\Toggle::make('trainee_can_see_trainer_feedback')
                        ->label('Azubi kann Ausbilder-Feedback sehen'),

                    Forms\Components\Toggle::make('trainer_must_confirm_trainee_feedback')
                        ->label('Ausbilder muss Azubi-Feedback bestätigen'),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('duration_unit')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match($state) {
                        'hours' => 'Stunden',
                        'shifts' => 'Schichten',
                        'days' => 'Tage',
                        'count' => 'Anzahl',
                        'kilometers' => 'Kilometer',
                        'other' => 'Andere',
                    }),

                Tables\Columns\TextColumn::make('default_duration')
                    ->label('Default'),

                Tables\Columns\IconColumn::make('requires_trainee_feedback')
                    ->boolean()
                    ->label('Azubi FB'),

                Tables\Columns\IconColumn::make('requires_trainer_feedback')
                    ->boolean()
                    ->label('Trainer FB'),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\TernaryFilter::make('is_active'),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ]);
    }
}
```

### 3.2 Training Route Resource
**File:** `app/Filament/Admin/Resources/TrainingRouteResource.php`

```php
class TrainingRouteResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = TrainingRoute::class;
    protected static ?string $requiredModule = 'personnel_module';
    protected static ?string $requiredFeature = 'training_management';
    protected static ?string $navigationIcon = 'heroicon-o-map';
    protected static ?string $navigationGroup = 'Training Management';

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Forms\Components\Section::make('Basic Information')
                ->schema([
                    Forms\Components\TextInput::make('code')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->label('Route Code'),

                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->label('Route Name'),

                    Forms\Components\Textarea::make('description')
                        ->rows(3),

                    Forms\Components\Toggle::make('has_sections')
                        ->label('Hat Abschnitte')
                        ->live(),

                    Forms\Components\Toggle::make('is_active')
                        ->default(true),
                ])
                ->columns(2),

            Forms\Components\Section::make('Metadata (Optional)')
                ->description('Bis zu 5 zusätzliche Felder können definiert werden')
                ->schema([
                    Forms\Components\KeyValue::make('metadata')
                        ->keyLabel('Feld-Name')
                        ->valueLabel('Wert')
                        ->addActionLabel('Feld hinzufügen')
                        ->reorderable(),
                ]),

            Forms\Components\Section::make('Abschnitte')
                ->visible(fn ($get) => $get('has_sections'))
                ->schema([
                    Forms\Components\Repeater::make('sections')
                        ->relationship('sections')
                        ->schema([
                            Forms\Components\TextInput::make('name')
                                ->required()
                                ->label('Abschnitts-Name'),

                            Forms\Components\TextInput::make('sequence')
                                ->numeric()
                                ->default(0)
                                ->label('Reihenfolge'),

                            Forms\Components\TextInput::make('distance_km')
                                ->numeric()
                                ->step(0.01)
                                ->suffix('km')
                                ->label('Distanz'),
                        ])
                        ->columns(3)
                        ->defaultItems(0)
                        ->orderColumn('sequence'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('sections_count')
                    ->counts('sections')
                    ->label('Abschnitte'),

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

### 3.3 Training Assignment Resource
**File:** `app/Filament/Admin/Resources/TrainingAssignmentResource.php`

```php
class TrainingAssignmentResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = TrainingAssignment::class;
    protected static ?string $requiredModule = 'personnel_module';
    protected static ?string $requiredFeature = 'training_management';
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationGroup = 'Training Management';

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Forms\Components\Section::make('Assignment Details')
                ->schema([
                    Forms\Components\Select::make('employee_id')
                        ->label('Auszubildender')
                        ->relationship('employee', 'id')
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->full_name)
                        ->searchable(['first_name', 'last_name'])
                        ->required()
                        ->live()
                        ->afterStateUpdated(function ($state, $set) {
                            // Check if employee already has user account
                            $employee = Employee::find($state);
                            if ($employee && !$employee->user) {
                                Notification::make()
                                    ->info()
                                    ->title('User-Account wird erstellt')
                                    ->body('Für diesen Mitarbeiter wird automatisch ein User-Account erstellt.')
                                    ->send();
                            }
                        }),

                    Forms\Components\Select::make('experience_type_id')
                        ->label('Berufserfahrung')
                        ->relationship('experienceType', 'name')
                        ->required()
                        ->live()
                        ->afterStateUpdated(function ($state, $set, $get) {
                            // Auto-populate learning requirements when experience type changes
                            // This will be handled in custom page action
                        }),

                    Forms\Components\DatePicker::make('start_date')
                        ->required()
                        ->default(now()),

                    Forms\Components\DatePicker::make('target_completion_date')
                        ->label('Geplantes Ende'),

                    Forms\Components\Select::make('status')
                        ->options([
                            'draft' => 'Entwurf',
                            'active' => 'Aktiv',
                            'completed' => 'Abgeschlossen',
                            'cancelled' => 'Abgebrochen',
                        ])
                        ->default('draft')
                        ->required(),

                    Forms\Components\Textarea::make('notes')
                        ->rows(3),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label('Auszubildender')
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('experienceType.name')
                    ->label('Berufserfahrung')
                    ->badge(),

                Tables\Columns\TextColumn::make('start_date')
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('target_completion_date')
                    ->date()
                    ->label('Ziel')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'warning' => 'draft',
                        'success' => 'active',
                        'primary' => 'completed',
                        'danger' => 'cancelled',
                    ])
                    ->formatStateUsing(fn ($state) => match($state) {
                        'draft' => 'Entwurf',
                        'active' => 'Aktiv',
                        'completed' => 'Abgeschlossen',
                        'cancelled' => 'Abgebrochen',
                    }),

                // Progress indicator
                Tables\Columns\TextColumn::make('progress')
                    ->label('Fortschritt')
                    ->formatStateUsing(function ($record) {
                        $total = $record->contentItems()->sum('required_repetitions') +
                                 $record->routeLocationItems()->sum('required_repetitions');

                        $completed = $record->contentItems()
                            ->whereHas('learningRecords', fn($q) => $q->where('status', 'confirmed'))
                            ->count() +
                            $record->routeLocationItems()
                            ->whereHas('learningRecords', fn($q) => $q->where('status', 'confirmed'))
                            ->count();

                        return $total > 0 ? round(($completed / $total) * 100) . '%' : '0%';
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Entwurf',
                        'active' => 'Aktiv',
                        'completed' => 'Abgeschlossen',
                        'cancelled' => 'Abgebrochen',
                    ]),

                Tables\Filters\SelectFilter::make('experience_type_id')
                    ->relationship('experienceType', 'name')
                    ->label('Berufserfahrung'),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTrainingAssignments::route('/'),
            'create' => Pages\CreateTrainingAssignment::route('/create'),
            'view' => Pages\ViewTrainingAssignment::route('/{record}'),
            'edit' => Pages\EditTrainingAssignment::route('/{record}/edit'),
            'manage-content' => Pages\ManageAssignmentContent::route('/{record}/content'),
            'manage-routes' => Pages\ManageAssignmentRoutes::route('/{record}/routes'),
        ];
    }
}
```

---

## Phase 4: Custom Pages (14-20 hours)

### 4.1 Manage Learning Requirements Page
**File:** `app/Filament/Admin/Pages/ManageLearningRequirements.php`

This page allows Training Managers to configure learning requirements by experience type.

**Key Features:**
- Tabbed interface: Training Content | Routes | Locations
- Matrix view: Content Type × Experience Type = Required Repetitions
- Bulk editing capabilities
- Visual indicators for configured vs unconfigured combinations

### 4.2 Trainee Dashboard Page
**File:** `app/Filament/Admin/Pages/TraineeDashboard.php`

```php
use App\Filament\Concerns\HasSubscriptionAccess;

class TraineeDashboard extends Page
{
    use HasSubscriptionAccess;

    protected static ?string $requiredModule = 'personnel_module';
    protected static ?string $requiredFeature = 'training_management';
    protected static string $view = 'filament.admin.pages.trainee-dashboard';
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationGroup = 'Training Management';
    protected static ?string $title = 'Mein Ausbildungsplan';

    public TrainingAssignment $assignment;

    public static function canAccess(): bool
    {
        // Only trainees can access
        return parent::canAccess() && auth()->user()->hasRole('Trainee');
    }

    public function mount(): void
    {
        // Get active assignment for logged-in trainee
        $this->assignment = TrainingAssignment::where('employee_id', auth()->user()->employee_id)
            ->where('status', 'active')
            ->firstOrFail();
    }

    protected function getHeaderWidgets(): array
    {
        return [
            TraineeProgressOverviewWidget::class,
        ];
    }

    // Actions for recording learning
    protected function getActions(): array
    {
        return [
            Actions\Action::make('record_content_learning')
                ->label('Lerninhalt erfassen')
                ->icon('heroicon-o-plus-circle')
                ->color('success')
                ->modalHeading('Lerninhalt-Durchführung erfassen')
                ->form($this->getContentLearningForm())
                ->action(function (array $data) {
                    $this->recordContentLearning($data);
                }),

            Actions\Action::make('record_route_learning')
                ->label('Streckenfahrt erfassen')
                ->icon('heroicon-o-map')
                ->color('primary')
                ->modalHeading('Streckenfahrt erfassen')
                ->form($this->getRouteLearningForm())
                ->action(function (array $data) {
                    $this->recordRouteLearning($data);
                }),
        ];
    }

    protected function getContentLearningForm(): array
    {
        return [
            Forms\Components\Select::make('assignment_content_item_id')
                ->label('Lerninhalt')
                ->options(
                    $this->assignment->contentItems()
                        ->with('contentType')
                        ->get()
                        ->mapWithKeys(fn ($item) => [
                            $item->id => $item->contentType->name . ' (' . $this->getProgress($item) . '/' . $item->required_repetitions . ')'
                        ])
                )
                ->required()
                ->searchable(),

            Forms\Components\DatePicker::make('learning_date')
                ->label('Lerndatum')
                ->required()
                ->default(now())
                ->maxDate(now()),

            Forms\Components\TimePicker::make('start_time')
                ->label('Start-Zeit'),

            Forms\Components\TimePicker::make('end_time')
                ->label('End-Zeit'),

            Forms\Components\TextInput::make('duration_value')
                ->label('Dauer/Menge')
                ->numeric()
                ->step(0.01),

            Forms\Components\Select::make('trainer_type')
                ->label('Ausbilder-Typ')
                ->options([
                    'internal' => 'Interner Mitarbeiter',
                    'external' => 'Externer Ausbilder',
                ])
                ->required()
                ->live(),

            Forms\Components\Select::make('trainer_employee_id')
                ->label('Ausbilder')
                ->relationship('employee', 'id', fn ($query) => $query->whereHas('user', fn($q) => $q->permission('confirm_learning_records')))
                ->getOptionLabelFromRecordUsing(fn ($record) => $record->full_name)
                ->searchable()
                ->visible(fn ($get) => $get('trainer_type') === 'internal'),

            Forms\Components\TextInput::make('external_trainer_name')
                ->label('Name des Ausbilders')
                ->visible(fn ($get) => $get('trainer_type') === 'external')
                ->requiredWith('trainer_type'),

            Forms\Components\TextInput::make('external_trainer_company')
                ->label('Firma')
                ->visible(fn ($get) => $get('trainer_type') === 'external'),

            Forms\Components\Textarea::make('trainee_notes')
                ->label('Notizen')
                ->rows(3),
        ];
    }

    protected function recordContentLearning(array $data): void
    {
        $record = TrainingContentLearningRecord::create([
            'assignment_content_item_id' => $data['assignment_content_item_id'],
            'trainee_employee_id' => auth()->user()->employee_id,
            'trainer_employee_id' => $data['trainer_employee_id'] ?? null,
            'external_trainer_name' => $data['external_trainer_name'] ?? null,
            'external_trainer_company' => $data['external_trainer_company'] ?? null,
            'learning_date' => $data['learning_date'],
            'start_time' => $data['start_time'] ?? null,
            'end_time' => $data['end_time'] ?? null,
            'duration_value' => $data['duration_value'] ?? null,
            'trainee_notes' => $data['trainee_notes'] ?? null,
            'status' => 'pending_trainer_confirmation',
        ]);

        // Notify trainer if internal
        if ($record->trainer_employee_id) {
            $record->trainer->user?->notify(new LearningRecordNeedsConfirmation($record));
        }

        Notification::make()
            ->success()
            ->title('Lerninhalt erfasst')
            ->body('Der Ausbilder muss die Durchführung noch bestätigen.')
            ->send();
    }

    protected function getProgress($item): int
    {
        return $item->learningRecords()->where('status', 'confirmed')->count();
    }
}
```

### 4.3 Route Knowledge Matrix Page
**File:** `app/Filament/Admin/Pages/RouteKnowledgeMatrix.php`

This is a complex custom page that displays a matrix view:

**Layout:**
```
Left Column          | Learning Unit Type 1 | Learning Unit Type 2 | ... | Section A | Section B | ...
---------------------|----------------------|----------------------|-----|-----------|-----------|-----
Route 1 (Forward)    | [2/3]                | [1/2]                | ... | [✓]       | [✓]       | ...
Route 1 (Backward)   | [1/3]                | [0/2]                | ... | [✗]       | [✓]       | ...
Route 2 (Forward)    | [0/5]                | [0/1]                | ... | [✓]       | [✗]       | ...
Location 1           | [3/3]                | [2/2]                | ... | N/A       | N/A       | ...
```

**Features:**
- Click on cell to record learning for that combination
- Color coding: Green (complete), Yellow (in progress), Red (not started)
- Signature pad for external trainers
- Real-time progress updates

### 4.4 Training Manager Dashboard
**File:** `app/Filament/Admin/Pages/TrainingManagerDashboard.php`

**Features:**
- Overview widget: Total assignments, active trainees, completion rate
- List of trainees with progress bars
- Filter by deployment location, experience type, status
- Quick actions: View details, Send message, Mark complete

---

## Phase 5: Form Builder for Feedback (8-12 hours)

### 5.1 Feedback Form Builder Resource
**File:** `app/Filament/Admin/Resources/FeedbackFormResource.php`

```php
class FeedbackFormResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = FeedbackForm::class;
    protected static ?string $requiredModule = 'personnel_module';
    protected static ?string $requiredFeature = 'training_management';
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationGroup = 'Training Management';

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Forms\Components\Section::make('Form Details')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\Textarea::make('description')
                        ->rows(3),

                    Forms\Components\Toggle::make('is_active')
                        ->default(true),
                ])
                ->columns(2),

            Forms\Components\Section::make('Form Fields')
                ->description('Definieren Sie die Felder für dieses Feedback-Formular')
                ->schema([
                    Forms\Components\Repeater::make('schema')
                        ->schema([
                            Forms\Components\TextInput::make('key')
                                ->label('Feld-Key (eindeutig)')
                                ->required()
                                ->alphaNum()
                                ->maxLength(50),

                            Forms\Components\Select::make('type')
                                ->label('Feld-Typ')
                                ->required()
                                ->options([
                                    'text' => 'Text (einzeilig)',
                                    'textarea' => 'Text (mehrzeilig)',
                                    'number' => 'Zahl',
                                    'date' => 'Datum',
                                    'time' => 'Uhrzeit',
                                    'likert' => 'Likert-Skala (1-5)',
                                    'checkbox' => 'Checkbox (Ja/Nein)',
                                    'select' => 'Dropdown-Auswahl',
                                    'radio' => 'Radio-Buttons',
                                ])
                                ->live(),

                            Forms\Components\TextInput::make('label')
                                ->label('Feld-Label')
                                ->required()
                                ->maxLength(255),

                            Forms\Components\Toggle::make('required')
                                ->label('Pflichtfeld')
                                ->default(false),

                            Forms\Components\TagsInput::make('options')
                                ->label('Auswahlmöglichkeiten')
                                ->visible(fn ($get) => in_array($get('type'), ['select', 'radio', 'likert']))
                                ->placeholder('Option eingeben und Enter drücken'),

                            Forms\Components\TagsInput::make('bad_result')
                                ->label('"Schlechtes Ergebnis" Werte')
                                ->helperText('Welche Antworten werden als schlecht bewertet?')
                                ->placeholder('Wert eingeben und Enter drücken'),
                        ])
                        ->columns(3)
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                        ->defaultItems(0)
                        ->addActionLabel('Feld hinzufügen')
                        ->reorderable(),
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

                Tables\Columns\TextColumn::make('schema')
                    ->label('Anzahl Felder')
                    ->formatStateUsing(fn ($state) => is_array($state) ? count($state) : 0),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\Action::make('preview')
                    ->label('Vorschau')
                    ->icon('heroicon-o-eye')
                    ->modalHeading('Formular-Vorschau')
                    ->modalContent(fn ($record) => view('filament.admin.components.feedback-form-preview', ['form' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Schließen'),
            ]);
    }
}
```

### 5.2 Dynamic Feedback Form Rendering
**View:** `resources/views/filament/admin/components/feedback-form-preview.blade.php`

```blade
<div class="space-y-4">
    @foreach($form->schema as $field)
        <div class="border rounded-lg p-4">
            <label class="font-semibold">
                {{ $field['label'] }}
                @if($field['required'])
                    <span class="text-red-500">*</span>
                @endif
            </label>

            @switch($field['type'])
                @case('text')
                    <input type="text" class="mt-2 w-full border rounded px-3 py-2" placeholder="{{ $field['label'] }}">
                    @break

                @case('textarea')
                    <textarea class="mt-2 w-full border rounded px-3 py-2" rows="3" placeholder="{{ $field['label'] }}"></textarea>
                    @break

                @case('number')
                    <input type="number" class="mt-2 w-full border rounded px-3 py-2" placeholder="{{ $field['label'] }}">
                    @break

                @case('likert')
                    <div class="mt-2 flex gap-4">
                        @foreach($field['options'] as $option)
                            <label class="flex items-center gap-2">
                                <input type="radio" name="field_{{ $field['key'] }}" value="{{ $option }}">
                                <span>{{ $option }}</span>
                            </label>
                        @endforeach
                    </div>
                    @break

                @case('checkbox')
                    <div class="mt-2">
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="field_{{ $field['key'] }}">
                            <span>{{ $field['label'] }}</span>
                        </label>
                    </div>
                    @break

                @case('select')
                    <select class="mt-2 w-full border rounded px-3 py-2">
                        <option value="">-- Auswählen --</option>
                        @foreach($field['options'] as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                    @break
            @endswitch

            @if(!empty($field['bad_result']))
                <div class="mt-2 text-xs text-orange-600">
                    ⚠️ "Schlechte Ergebnisse": {{ implode(', ', $field['bad_result']) }}
                </div>
            @endif
        </div>
    @endforeach
</div>
```

### 5.3 Feedback Submission Service
**File:** `app/Services/FeedbackService.php`

```php
class FeedbackService
{
    public function submitFeedback(
        FeedbackForm $form,
        int $learningRecordId,
        string $learningRecordType,
        string $submittedByRole,
        int $submittedByEmployeeId,
        array $responses
    ): FeedbackSubmission {
        // Validate responses against schema
        $this->validateResponses($form->schema, $responses);

        // Calculate if any bad results
        $hasBadResults = $this->checkForBadResults($form->schema, $responses);

        // Create submission
        $submission = FeedbackSubmission::create([
            'feedback_form_id' => $form->id,
            'learning_record_id' => $learningRecordId,
            'learning_record_type' => $learningRecordType,
            'submitted_by_role' => $submittedByRole,
            'submitted_by_employee_id' => $submittedByEmployeeId,
            'responses' => $responses,
            'has_bad_results' => $hasBadResults,
        ]);

        // Notify relevant parties if bad results
        if ($hasBadResults) {
            $this->notifyBadResults($submission);
        }

        return $submission;
    }

    protected function validateResponses(array $schema, array $responses): void
    {
        foreach ($schema as $field) {
            $key = $field['key'];

            // Check required fields
            if ($field['required'] && !isset($responses[$key])) {
                throw new \Exception("Field '{$field['label']}' is required.");
            }

            // Validate type-specific constraints
            if (isset($responses[$key])) {
                match($field['type']) {
                    'number' => $this->validateNumber($responses[$key]),
                    'date' => $this->validateDate($responses[$key]),
                    'select', 'radio' => $this->validateOption($responses[$key], $field['options']),
                    default => null,
                };
            }
        }
    }

    protected function checkForBadResults(array $schema, array $responses): bool
    {
        foreach ($schema as $field) {
            if (empty($field['bad_result'])) {
                continue;
            }

            $key = $field['key'];
            if (!isset($responses[$key])) {
                continue;
            }

            $value = $responses[$key];

            // Check if response matches bad result criteria
            if (in_array($value, $field['bad_result'], true)) {
                return true;
            }
        }

        return false;
    }

    protected function notifyBadResults(FeedbackSubmission $submission): void
    {
        // Notify Training Manager
        // Notify Trainee
        // Notify Trainer
        // Implementation details...
    }
}
```

---

## Phase 6: Progress Tracking & Widgets (5-8 hours)

### 6.1 Progress Calculation Service
**File:** `app/Services/TrainingProgressService.php`

```php
class TrainingProgressService
{
    public function calculateAssignmentProgress(TrainingAssignment $assignment): array
    {
        // Content progress
        $contentItems = $assignment->contentItems;
        $contentTotal = $contentItems->sum('required_repetitions');
        $contentCompleted = 0;

        foreach ($contentItems as $item) {
            $confirmed = $item->learningRecords()
                ->where('status', 'confirmed')
                ->count();

            $contentCompleted += min($confirmed, $item->required_repetitions);
        }

        // Route/Location progress
        $routeLocationItems = $assignment->routeLocationItems;
        $routeLocationTotal = $routeLocationItems->sum('required_repetitions');
        $routeLocationCompleted = 0;

        foreach ($routeLocationItems as $item) {
            $confirmed = $item->learningRecords()
                ->where('status', 'confirmed')
                ->count();

            $routeLocationCompleted += min($confirmed, $item->required_repetitions);
        }

        $total = $contentTotal + $routeLocationTotal;
        $completed = $contentCompleted + $routeLocationCompleted;

        return [
            'total' => $total,
            'completed' => $completed,
            'percentage' => $total > 0 ? round(($completed / $total) * 100, 2) : 0,
            'content_progress' => [
                'total' => $contentTotal,
                'completed' => $contentCompleted,
                'percentage' => $contentTotal > 0 ? round(($contentCompleted / $contentTotal) * 100, 2) : 0,
            ],
            'route_location_progress' => [
                'total' => $routeLocationTotal,
                'completed' => $routeLocationCompleted,
                'percentage' => $routeLocationTotal > 0 ? round(($routeLocationCompleted / $routeLocationTotal) * 100, 2) : 0,
            ],
        ];
    }

    public function getItemProgress(Model $item): array
    {
        $required = $item->required_repetitions;
        $confirmed = $item->learningRecords()
            ->where('status', 'confirmed')
            ->count();

        return [
            'required' => $required,
            'completed' => min($confirmed, $required),
            'remaining' => max(0, $required - $confirmed),
            'percentage' => $required > 0 ? round(($confirmed / $required) * 100, 2) : 0,
            'is_complete' => $confirmed >= $required,
        ];
    }

    public function getPendingConfirmations(int $trainerId): Collection
    {
        return TrainingContentLearningRecord::where('trainer_employee_id', $trainerId)
            ->where('status', 'pending_trainer_confirmation')
            ->with(['assignmentContentItem.contentType', 'trainee'])
            ->get()
            ->merge(
                TrainingRouteLocationLearningRecord::where('trainer_employee_id', $trainerId)
                    ->where('status', 'pending_trainer_confirmation')
                    ->with(['assignmentRouteLocationItem.trainingRoute', 'assignmentRouteLocationItem.trainingLocation', 'trainee'])
                    ->get()
            );
    }
}
```

### 6.2 Trainee Progress Widget
**File:** `app/Filament/Admin/Widgets/TraineeProgressOverviewWidget.php`

```php
class TraineeProgressOverviewWidget extends Widget
{
    protected static string $view = 'filament.admin.widgets.trainee-progress-overview';

    public TrainingAssignment $assignment;

    public function getProgress(): array
    {
        return app(TrainingProgressService::class)->calculateAssignmentProgress($this->assignment);
    }

    public function getPendingFeedback(): int
    {
        return FeedbackSubmission::where('learning_record_type', 'content')
            ->whereIn('learning_record_id', $this->assignment->contentItems->pluck('id'))
            ->whereNull('confirmed_at')
            ->count() +
            FeedbackSubmission::where('learning_record_type', 'route_location')
            ->whereIn('learning_record_id', $this->assignment->routeLocationItems->pluck('id'))
            ->whereNull('confirmed_at')
            ->count();
    }
}
```

**View:** `resources/views/filament/admin/widgets/trainee-progress-overview.blade.php`

```blade
<x-filament-widgets::widget>
    <x-filament::card>
        <div class="space-y-4">
            <div>
                <h3 class="text-lg font-semibold">Gesamtfortschritt</h3>
                <div class="mt-2">
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-sm font-medium">{{ $this->getProgress()['completed'] }} / {{ $this->getProgress()['total'] }} Lerneinheiten</span>
                        <span class="text-sm font-medium">{{ $this->getProgress()['percentage'] }}%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-4">
                        <div class="bg-green-600 h-4 rounded-full transition-all duration-300"
                             style="width: {{ $this->getProgress()['percentage'] }}%"></div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div class="bg-blue-50 p-4 rounded-lg">
                    <h4 class="font-semibold text-blue-900">Lerninhalte</h4>
                    <div class="mt-2">
                        <div class="text-2xl font-bold text-blue-600">
                            {{ $this->getProgress()['content_progress']['percentage'] }}%
                        </div>
                        <div class="text-sm text-blue-700">
                            {{ $this->getProgress()['content_progress']['completed'] }} / {{ $this->getProgress()['content_progress']['total'] }}
                        </div>
                    </div>
                </div>

                <div class="bg-purple-50 p-4 rounded-lg">
                    <h4 class="font-semibold text-purple-900">Strecken & Orte</h4>
                    <div class="mt-2">
                        <div class="text-2xl font-bold text-purple-600">
                            {{ $this->getProgress()['route_location_progress']['percentage'] }}%
                        </div>
                        <div class="text-sm text-purple-700">
                            {{ $this->getProgress()['route_location_progress']['completed'] }} / {{ $this->getProgress()['route_location_progress']['total'] }}
                        </div>
                    </div>
                </div>
            </div>

            @if($this->getPendingFeedback() > 0)
                <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-orange-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        <span class="font-semibold text-orange-900">
                            {{ $this->getPendingFeedback() }} ausstehende Feedback-Bestätigungen
                        </span>
                    </div>
                </div>
            @endif
        </div>
    </x-filament::card>
</x-filament-widgets::widget>
```

---

## Phase 7: Testing, Documentation & Deployment (8-12 hours)

### 7.1 Pest Tests
**File:** `tests/Feature/TrainingManagement/TrainingAssignmentTest.php`

```php
use App\Models\Employee;
use App\Models\TrainingAssignment;
use App\Models\TrainingExperienceType;
use App\Models\User;

test('training assignment auto-creates user account for trainee', function () {
    $employee = Employee::factory()->create(['email' => 'trainee@example.com']);
    $manager = Employee::factory()->create();
    $manager->user()->create([
        'name' => $manager->full_name,
        'email' => $manager->email,
        'password' => Hash::make('password'),
    ]);

    $experienceType = TrainingExperienceType::factory()->create();

    expect($employee->user)->toBeNull();

    $assignment = TrainingAssignment::create([
        'employee_id' => $employee->id,
        'training_manager_id' => $manager->id,
        'experience_type_id' => $experienceType->id,
        'start_date' => now(),
        'status' => 'draft',
    ]);

    $employee->refresh();

    expect($employee->user)->not->toBeNull();
    expect($employee->user->email)->toBe('trainee@example.com');
    expect($employee->user->hasRole('Trainee'))->toBeTrue();
    expect($employee->user->must_change_password)->toBeTrue();
});

test('training assignment assigns TrainingManager role to manager', function () {
    $employee = Employee::factory()->create();
    $manager = Employee::factory()->create(['email' => 'manager@example.com']);
    $experienceType = TrainingExperienceType::factory()->create();

    $assignment = TrainingAssignment::create([
        'employee_id' => $employee->id,
        'training_manager_id' => $manager->id,
        'experience_type_id' => $experienceType->id,
        'start_date' => now(),
        'status' => 'draft',
    ]);

    $manager->refresh();

    expect($manager->user)->not->toBeNull();
    expect($manager->user->hasRole('TrainingManager'))->toBeTrue();
});

test('TF function assignment grants trainer permissions', function () {
    $employee = Employee::factory()->create(['email' => 'tf@example.com']);
    $tfFunction = EmployeeFunction::factory()->create(['is_driver_function' => true]);

    // Create user first
    $user = User::factory()->create(['employee_id' => $employee->id]);

    // Assign TF function
    EmployeeFunctionAssignment::create([
        'employee_id' => $employee->id,
        'employee_function_id' => $tfFunction->id,
    ]);

    $user->refresh();

    expect($user->hasPermissionTo('confirm_learning_records'))->toBeTrue();
    expect($user->hasPermissionTo('submit_trainer_feedback'))->toBeTrue();
    expect($user->hasPermissionTo('view_assigned_trainees'))->toBeTrue();
});
```

### 7.2 Configuration
**File:** `config/resource_subscriptions.php` (Update)

```php
return [
    'resources' => [
        // ... existing resources

        // Training Management
        'TrainingContentTypeResource' => [
            'module' => 'personnel_module',
            'feature' => 'training_management',
        ],
        'TrainingRouteResource' => [
            'module' => 'personnel_module',
            'feature' => 'training_management',
        ],
        'TrainingLocationResource' => [
            'module' => 'personnel_module',
            'feature' => 'training_management',
        ],
        'TrainingAssignmentResource' => [
            'module' => 'personnel_module',
            'feature' => 'training_management',
        ],
        'FeedbackFormResource' => [
            'module' => 'personnel_module',
            'feature' => 'training_management',
        ],
    ],

    'pages' => [
        // ... existing pages

        'TraineeDashboard' => [
            'module' => 'personnel_module',
            'feature' => 'training_management',
        ],
        'TrainingManagerDashboard' => [
            'module' => 'personnel_module',
            'feature' => 'training_management',
        ],
        'ManageLearningRequirements' => [
            'module' => 'personnel_module',
            'feature' => 'training_management',
        ],
        'RouteKnowledgeMatrix' => [
            'module' => 'personnel_module',
            'feature' => 'training_management',
        ],
    ],
];
```

### 7.3 BillableItem Setup
**SQL Insert:**

```sql
INSERT INTO billable_items (
    name, code, item_type, price_monthly, price_yearly,
    description, is_active, trial_days,
    stripe_product_id, stripe_price_id_monthly, stripe_price_id_yearly
) VALUES (
    'Training Management',
    'training_management',
    'feature',
    25.00,
    250.00,
    'Komplettes Ausbildungsmanagement-System mit Lernplänen, Streckenkenntnis-Tracking, Feedback-Formularen und Fortschritts-Dashboards',
    true,
    30,
    'prod_TrainingMgmt', -- Replace with actual Stripe Product ID
    'price_TrainingMgmtMonthly', -- Replace with actual Stripe Price ID
    'price_TrainingMgmtYearly' -- Replace with actual Stripe Price ID
);
```

### 7.4 Deployment Steps

1. **Run Migrations:**
```bash
php artisan migrate
```

2. **Seed Roles & Permissions:**
```bash
php artisan db:seed --class=TrainingRolesAndPermissionsSeeder
```

3. **Register Observers:**
Add to `AppServiceProvider::boot()`:
```php
TrainingAssignment::observe(TrainingAssignmentObserver::class);
EmployeeFunctionAssignment::observe(EmployeeFunctionAssignmentObserver::class);
```

4. **Assign Subscription Access:**
```bash
php artisan subscription:assign-resources
```

5. **Clear Caches:**
```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

6. **Run Tests:**
```bash
php artisan test --filter TrainingManagement
```

---

## Time Estimate Breakdown

| Phase | Task | Hours |
|-------|------|-------|
| 1 | Database Schema & Migrations (11 migrations) | 8-12 |
| 2 | Roles, Permissions & Seeders (2 files) | 4-6 |
| 3 | Filament Resources (6 resources) | 12-18 |
| 4 | Custom Pages (4 complex pages) | 14-20 |
| 5 | Form Builder for Feedback (3 files) | 8-12 |
| 6 | Progress Tracking & Widgets (2 services, 1 widget) | 5-8 |
| 7 | Testing, Documentation & Deployment | 8-12 |
| **TOTAL** | **45-65 hours** |

---

## Dependencies & Prerequisites

**Required Before Starting:**
- ✅ Personnel Module (employees, functions, deployment locations)
- ✅ Spatie Laravel Permission package
- ✅ Subscription system (BillableItems, SubscriptionItems)
- ✅ User authentication & role management

**External Services:**
- Stripe (for billing 'training_management' feature)

---

## Success Criteria

1. ✅ Training Managers can configure learning requirements by experience type
2. ✅ Training Managers can create assignments with auto-populated requirements
3. ✅ Trainees automatically receive user accounts when assigned
4. ✅ Trainees can record learning and view progress dashboard
5. ✅ Trainers (TF function holders) can confirm learning records
6. ✅ Route Knowledge Matrix displays correctly with sections
7. ✅ Flexible feedback forms work with all field types
8. ✅ Bad results are flagged and notifications sent
9. ✅ Progress calculation is accurate and performant
10. ✅ Multi-tenancy works correctly (no tenant_id leaks)

---

## Notes & Considerations

### Multi-Tenancy Simplifications
- No `tenant_id` needed in queries (each tenant = separate DB)
- Simpler migrations (no tenant scoping)
- Faster queries (no additional WHERE clauses)
- Easier to reason about data isolation

### User Provisioning Flow
```
TrainingAssignment Created
    ↓
TrainingAssignmentObserver
    ↓
Check if Employee has User
    ↓
    No → Create User with random password
    ↓
Assign 'Trainee' role
    ↓
Send welcome email with password reset link
    ↓
User logs in → Must change password
```

### Trainer Permission Flow
```
EmployeeFunctionAssignment Created (TF function)
    ↓
EmployeeFunctionAssignmentObserver
    ↓
Check if Employee has User
    ↓
Grant Trainer permissions
    ↓
Can now confirm learning records
```

### Progress Calculation Logic
- **Content Items:** Sum of (confirmed records / required repetitions) per item
- **Route/Location Items:** Sum of (confirmed records / required repetitions) per item + direction + section
- **Overall:** (Total confirmed / Total required) × 100

### Feedback "Bad Results" Detection
```php
// Example bad result criteria:
[
    "key" => "technical_competence",
    "type" => "likert",
    "options" => ["1", "2", "3", "4", "5"],
    "bad_result" => ["1", "2"] // If trainee scores 1 or 2 → Flag as bad
]

// Auto-calculated on submission:
$hasBadResults = checkForBadResults($schema, $responses);
```

---

## Future Enhancements (Not in Phase 1)

- **Prüfungsorganisation** (Exam Organization) - Separate billable feature
- **Mobile App Offline Sync** - Requires API implementation first
- **Automated Certificate Generation** - After completion
- **Integration with RailML Infrastructure** - Use actual infrastructure routes
- **Gamification** - Badges, leaderboards for trainees
- **Analytics Dashboard** - Training metrics, completion rates, time-to-competency

---

## Implementation Order

**Recommended sequence to minimize dependencies:**

1. Phase 2 (Roles & Permissions) - Foundation for access control
2. Phase 1 (Migrations 1.1-1.6) - Core data structures without assignments
3. Phase 1 (Migrations 1.7-1.11) - Assignments and user provisioning
4. Phase 3 (Resources 3.1-3.2) - Configuration resources first
5. Phase 5 (Form Builder) - Needed before assignment creation
6. Phase 3 (Resource 3.3) - Training Assignment Resource
7. Phase 6 (Progress Service) - Backend logic for dashboards
8. Phase 4 (Custom Pages) - Dashboards and matrix
9. Phase 7 (Testing & Deployment) - Final validation

---

**Plan saved to:** `/home/daniel/railsky-app/TRAINING_MANAGEMENT_IMPLEMENTATION_PLAN.md`

**Ready for implementation:** ✅
**Estimated total time:** 45-65 hours
**Billable as:** `training_management` feature (€25/mo or €250/yr)
