<?php

namespace Database\Seeders;

use App\Models\MonitoringEventType;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class AuthorityMonitoringEventTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Creates the "Überprüfung der Fachkenntnisse" monitoring event type
     * which triggers authority reports (competence_check) when completed.
     */
    public function run(): void
    {
        // Get all tenants to create event types for each
        $tenants = Tenant::all();

        if ($tenants->isEmpty()) {
            $this->command->warn('No tenants found. Please create a tenant first.');

            return;
        }

        foreach ($tenants as $tenant) {
            // Create the competence check event type
            MonitoringEventType::firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'code' => 'competence_check',
                ],
                [
                    'name' => 'Competence Check',
                    'name_de' => 'Überprüfung der Fachkenntnisse',
                    'description' => 'Competence check according to TfV for train drivers. Upon successful completion, an authority report is automatically created.',
                    'description_de' => 'Überprüfung der Fachkenntnisse gemäß TfV für Triebfahrzeugführer. Nach erfolgreichem Abschluss wird automatisch eine Behördenmeldung erstellt.',
                    'requires_documentation' => true,
                    'is_active' => true,
                    'sort_order' => 1,
                ]
            );

            // Create route knowledge check event type
            MonitoringEventType::firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'code' => 'route_knowledge_check',
                ],
                [
                    'name' => 'Route Knowledge Check',
                    'name_de' => 'Überprüfung der Streckenkenntnis',
                    'description' => 'Check of route and local knowledge',
                    'description_de' => 'Überprüfung der Strecken- und Ortskenntnisse',
                    'requires_documentation' => true,
                    'is_active' => true,
                    'sort_order' => 2,
                ]
            );

            // Create operational rules check event type
            MonitoringEventType::firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'code' => 'operational_rules_check',
                ],
                [
                    'name' => 'Operational Rules Check',
                    'name_de' => 'Überprüfung der Betriebsvorschriften',
                    'description' => 'Check of operational rules knowledge',
                    'description_de' => 'Überprüfung der Kenntnisse der Betriebsvorschriften',
                    'requires_documentation' => true,
                    'is_active' => true,
                    'sort_order' => 3,
                ]
            );

            $this->command->info("Authority monitoring event types created for tenant: {$tenant->name}");
        }

        $this->command->info('Authority monitoring event types created successfully!');
        $this->command->info('- Competence Check (triggers authority email)');
        $this->command->info('- Route Knowledge Check');
        $this->command->info('- Operational Rules Check');
    }
}
