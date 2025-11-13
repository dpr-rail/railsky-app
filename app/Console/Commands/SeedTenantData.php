<?php

namespace App\Console\Commands;

use App\Models\ActionPlanTaskType;
use App\Models\EventFactor;
use App\Models\EventStatus;
use App\Models\EventType;
use App\Models\MedicalExaminationType;
use App\Models\MonitoringEventType;
use App\Models\SeverityLevel;
use App\Models\SuspensionReason;
use App\Models\Tenant;
use Database\Seeders\CSMASLPSeeder;
use Database\Seeders\MedicalExaminationTypesSeeder;
use Illuminate\Console\Command;

class SeedTenantData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:seed {tenant_id? : The ID of the tenant to seed}
                            {--all : Seed all tenants}
                            {--force : Force seeding even if data already exists}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed lookup tables for tenant databases (event types, factors, severity levels, etc.)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->option('all')) {
            $tenants = Tenant::all();
            $this->info("Seeding data for all {$tenants->count()} tenants...");

            foreach ($tenants as $tenant) {
                $this->seedTenant($tenant);
            }

            return Command::SUCCESS;
        }

        $tenantId = $this->argument('tenant_id');

        if (! $tenantId) {
            $tenantId = $this->ask('Enter tenant ID to seed');
        }

        $tenant = Tenant::find($tenantId);

        if (! $tenant) {
            $this->error("Tenant with ID {$tenantId} not found!");

            return Command::FAILURE;
        }

        $this->seedTenant($tenant);

        return Command::SUCCESS;
    }

    private function seedTenant(Tenant $tenant): void
    {
        $this->info("Seeding data for tenant: {$tenant->name} (ID: {$tenant->id})");

        tenancy()->initialize($tenant);

        try {
            // Check if data already exists
            $hasData = EventType::count() > 0 || EventFactor::count() > 0;

            if ($hasData && ! $this->option('force')) {
                $this->warn('  Tenant already has seeded data. Use --force to re-seed.');
                tenancy()->end();

                return;
            }

            // Run CSMASLPSeeder
            $this->info('  Running CSMASLPSeeder...');
            $seeder = new CSMASLPSeeder;
            $seeder->setCommand($this);
            $seeder->run();

            // Add suspension reasons
            $this->info('  Adding suspension reasons...');
            $this->seedSuspensionReasons();

            // Add monitoring event types
            $this->info('  Adding monitoring event types...');
            $this->seedMonitoringEventTypes();

            // Add action plan task types
            $this->info('  Adding action plan task types...');
            $this->seedActionPlanTaskTypes();

            // Add medical examination types
            $this->info('  Adding medical examination types...');
            $this->seedMedicalExaminationTypes();

            // Display summary
            $this->newLine();
            $this->table(
                ['Table', 'Count'],
                [
                    ['Event Types', EventType::count()],
                    ['Event Factors', EventFactor::count()],
                    ['Severity Levels', SeverityLevel::count()],
                    ['Event Statuses', EventStatus::count()],
                    ['Suspension Reasons', SuspensionReason::count()],
                    ['Monitoring Event Types', MonitoringEventType::count()],
                    ['Action Plan Task Types', ActionPlanTaskType::count()],
                    ['Medical Examination Types', MedicalExaminationType::count()],
                ]
            );

            $this->info("✅ Successfully seeded tenant: {$tenant->name}");

        } catch (\Exception $e) {
            $this->error("  Failed to seed tenant {$tenant->id}: {$e->getMessage()}");
            \Log::error('Tenant seeding failed', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        } finally {
            tenancy()->end();
        }
    }

    private function seedSuspensionReasons(): void
    {
        if (SuspensionReason::count() > 0 && ! $this->option('force')) {
            return;
        }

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
            SuspensionReason::updateOrCreate(
                ['code' => $reason['code']],
                $reason
            );
        }
    }

    private function seedMonitoringEventTypes(): void
    {
        if (MonitoringEventType::count() > 0 && ! $this->option('force')) {
            return;
        }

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
            MonitoringEventType::updateOrCreate(
                ['code' => $type['code']],
                $type
            );
        }
    }

    private function seedActionPlanTaskTypes(): void
    {
        if (ActionPlanTaskType::count() > 0 && ! $this->option('force')) {
            return;
        }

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
            ActionPlanTaskType::updateOrCreate(
                ['code' => $type['code']],
                $type
            );
        }
    }

    private function seedMedicalExaminationTypes(): void
    {
        if (MedicalExaminationType::count() > 0 && ! $this->option('force')) {
            return;
        }

        $seeder = new MedicalExaminationTypesSeeder;
        $seeder->run();
    }
}
