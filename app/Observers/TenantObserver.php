<?php

namespace App\Observers;

use App\Models\Tenant;

class TenantObserver
{
    public function creating(Tenant $tenant): void
    {
        \Log::info('TenantObserver::creating', [
            'attributes' => $tenant->getAttributes(),
            'data_field' => $tenant->data ?? 'NOT SET',
        ]);

        // Extract data from data JSON field and set as actual columns
        if (isset($tenant->data) && is_array($tenant->data)) {
            foreach ($tenant->data as $key => $value) {
                if (in_array($key, $tenant->getFillable()) && $key !== 'data') {
                    // Use direct attribute access to bypass any overrides
                    $tenant->attributes[$key] = $value;
                }
            }

            // Clear the data field
            unset($tenant->attributes['data']);
        }

        \Log::info('TenantObserver::creating AFTER', [
            'attributes' => $tenant->getAttributes(),
        ]);
    }

    public function updating(Tenant $tenant): void
    {
        // Same logic for updates
        if (isset($tenant->data) && is_array($tenant->data)) {
            foreach ($tenant->data as $key => $value) {
                if (in_array($key, $tenant->getFillable()) && $key !== 'data') {
                    $tenant->setAttribute($key, $value);
                }
            }

            // Clear the data field
            $tenant->data = null;
        }
    }

    public function created(Tenant $tenant): void
    {
        // Create default employee field requirements for new tenants
        $this->createDefaultFieldRequirements($tenant);

        // Seed lookup tables for new tenant
        $this->seedLookupTables($tenant);
    }

    /**
     * Create default field requirements for a new tenant
     */
    private function createDefaultFieldRequirements(Tenant $tenant): void
    {
        // Switch to tenant's database
        tenancy()->initialize($tenant);

        try {
            // Define default required fields (first_name/last_name are ALWAYS required, not configurable)
            $defaultRequiredFields = [
                ['field_name' => 'employee_number', 'display_order' => 3],
                ['field_name' => 'birth_date', 'display_order' => 4],
                ['field_name' => 'nationality_code', 'display_order' => 5],
                ['field_name' => 'email', 'display_order' => 6],
                ['field_name' => 'phone', 'display_order' => 7],
            ];

            // Define default optional fields
            $defaultOptionalFields = [
                ['field_name' => 'title', 'display_order' => 10],
                ['field_name' => 'birth_place', 'display_order' => 11],
                ['field_name' => 'gender', 'display_order' => 12],
                ['field_name' => 'mobile', 'display_order' => 13],
                ['field_name' => 'passport_photo', 'display_order' => 14],
                ['field_name' => 'street', 'display_order' => 20],
                ['field_name' => 'house_number', 'display_order' => 21],
                ['field_name' => 'postal_code', 'display_order' => 22],
                ['field_name' => 'city', 'display_order' => 23],
                ['field_name' => 'country', 'display_order' => 24],
                ['field_name' => 'entry_date', 'display_order' => 30],
                ['field_name' => 'employment_type', 'display_order' => 31],
                ['field_name' => 'contract_type', 'display_order' => 32],
                ['field_name' => 'weekly_hours', 'display_order' => 33],
                ['field_name' => 'vacation_days', 'display_order' => 34],
                ['field_name' => 'position', 'display_order' => 35],
            ];

            // Create required fields
            foreach ($defaultRequiredFields as $field) {
                \App\Models\EmployeeFieldRequirement::create([
                    'employee_function_id' => null, // Tenant-wide
                    'field_name' => $field['field_name'],
                    'requirement_level' => \App\Models\EmployeeFieldRequirement::LEVEL_REQUIRED,
                    'display_order' => $field['display_order'],
                ]);
            }

            // Create optional fields
            foreach ($defaultOptionalFields as $field) {
                \App\Models\EmployeeFieldRequirement::create([
                    'employee_function_id' => null, // Tenant-wide
                    'field_name' => $field['field_name'],
                    'requirement_level' => \App\Models\EmployeeFieldRequirement::LEVEL_OPTIONAL,
                    'display_order' => $field['display_order'],
                ]);
            }

            \Log::info('Created default field requirements for tenant', ['tenant_id' => $tenant->id]);

        } catch (\Exception $e) {
            \Log::error('Failed to create default field requirements', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);
        } finally {
            // End tenancy context
            tenancy()->end();
        }
    }

    /**
     * Seed lookup tables for a new tenant
     */
    private function seedLookupTables(Tenant $tenant): void
    {
        // Switch to tenant's database
        tenancy()->initialize($tenant);

        try {
            // Run CSMASLPSeeder
            $seeder = new \Database\Seeders\CSMASLPSeeder();
            $seeder->setCommand(new \Illuminate\Console\Command('db:seed'));
            $seeder->run();

            // Add suspension reasons
            $this->seedSuspensionReasons();

            // Add monitoring event types
            $this->seedMonitoringEventTypes();

            // Add action plan task types
            $this->seedActionPlanTaskTypes();

            \Log::info('Seeded lookup tables for tenant', [
                'tenant_id' => $tenant->id,
                'event_types' => \App\Models\EventType::count(),
                'event_factors' => \App\Models\EventFactor::count(),
                'severity_levels' => \App\Models\SeverityLevel::count(),
                'event_statuses' => \App\Models\EventStatus::count(),
                'suspension_reasons' => \App\Models\SuspensionReason::count(),
                'monitoring_event_types' => \App\Models\MonitoringEventType::count(),
                'action_plan_task_types' => \App\Models\ActionPlanTaskType::count(),
            ]);

        } catch (\Exception $e) {
            \Log::error('Failed to seed lookup tables for tenant', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);
        } finally {
            // End tenancy context
            tenancy()->end();
        }
    }

    private function seedSuspensionReasons(): void
    {
        $reasons = [
            [
                'code' => 'MED',
                'name' => 'Medizinische Gründe',
                'description' => 'Gesundheitliche Einschränkungen',
                'category' => 'medical',
                'severity_level' => 'medium',
                'requires_review' => true,
                'is_active' => true,
            ],
            [
                'code' => 'PSY',
                'name' => 'Psychologische Gründe',
                'description' => 'Psychologische Bedenken',
                'category' => 'medical',
                'severity_level' => 'medium',
                'requires_review' => true,
                'is_active' => true,
            ],
            [
                'code' => 'DISC',
                'name' => 'Disziplinarische Gründe',
                'description' => 'Verstöße gegen Vorschriften',
                'category' => 'disciplinary',
                'severity_level' => 'high',
                'requires_review' => true,
                'is_active' => true,
            ],
            [
                'code' => 'QUAL',
                'name' => 'Fehlende Qualifikation',
                'description' => 'Qualifikationen abgelaufen oder fehlend',
                'category' => 'qualification',
                'severity_level' => 'high',
                'requires_review' => true,
                'is_active' => true,
            ],
            [
                'code' => 'SEC',
                'name' => 'Sicherheitsbedenken',
                'description' => 'Sicherheitsbezogene Bedenken',
                'category' => 'safety',
                'severity_level' => 'critical',
                'requires_review' => true,
                'is_active' => true,
            ],
            [
                'code' => 'INV',
                'name' => 'Untersuchung läuft',
                'description' => 'Vorläufige Sperrung während Untersuchung',
                'category' => 'investigation',
                'severity_level' => 'medium',
                'requires_review' => true,
                'is_active' => true,
            ],
        ];

        foreach ($reasons as $reason) {
            \App\Models\SuspensionReason::create($reason);
        }
    }

    private function seedMonitoringEventTypes(): void
    {
        $eventTypes = [
            [
                'code' => 'ROUTINE',
                'name' => 'Routineüberwachung',
                'description' => 'Regelmäßige Überwachung',
                'is_active' => true,
            ],
            [
                'code' => 'SPECIAL',
                'name' => 'Sonderüberwachung',
                'description' => 'Besondere Überwachung',
                'is_active' => true,
            ],
            [
                'code' => 'FOLLOW',
                'name' => 'Nachüberwachung',
                'description' => 'Nachverfolgung nach Ereignis',
                'is_active' => true,
            ],
        ];

        foreach ($eventTypes as $type) {
            \App\Models\MonitoringEventType::create($type);
        }
    }

    private function seedActionPlanTaskTypes(): void
    {
        $taskTypes = [
            [
                'code' => 'TRAIN',
                'name' => 'Schulung',
                'description' => 'Schulungsmaßnahme',
                'is_active' => true,
            ],
            [
                'code' => 'COACH',
                'name' => 'Coaching',
                'description' => 'Coaching-Maßnahme',
                'is_active' => true,
            ],
            [
                'code' => 'EXAM',
                'name' => 'Prüfung',
                'description' => 'Prüfungsmaßnahme',
                'is_active' => true,
            ],
            [
                'code' => 'MED',
                'name' => 'Medizinische Untersuchung',
                'description' => 'Medizinische Maßnahme',
                'is_active' => true,
            ],
        ];

        foreach ($taskTypes as $type) {
            \App\Models\ActionPlanTaskType::create($type);
        }
    }
}
