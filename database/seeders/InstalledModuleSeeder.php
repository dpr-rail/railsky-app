<?php

namespace Database\Seeders;

use App\Models\InstalledModule;
use Illuminate\Database\Seeder;

/**
 * Registers the known modules/features so the setup wizard and module
 * settings page have something to list. Everything defaults to disabled —
 * the admin enables what they need via the setup wizard on first install,
 * or later on the module settings page.
 */
class InstalledModuleSeeder extends Seeder
{
    public function run(): void
    {
        $entries = [
            [
                'code' => 'personal_management',
                'name' => 'Personalmanagement',
                'description' => 'Mitarbeiterverwaltung, Qualifikationen, Untersuchungen, Überwachungen, Sperrungen, Ereignismanagement.',
                'item_type' => InstalledModule::TYPE_MODULE,
                'parent_module_code' => null,
                'sort_order' => 10,
            ],
            [
                'code' => 'training_management',
                'name' => 'Ausbildungsmanagement',
                'description' => 'Einarbeitungspläne, Lerneinheiten, Strecken-/Ortskenntnis.',
                'item_type' => InstalledModule::TYPE_FEATURE,
                'parent_module_code' => 'personal_management',
                'sort_order' => 11,
            ],
            [
                'code' => 'exam_organization',
                'name' => 'Prüfungsorganisation',
                'description' => 'Prüfungsanmeldung, Prüfungsteile, Niederschriften, Prüfungsbescheinigungen.',
                'item_type' => InstalledModule::TYPE_FEATURE,
                'parent_module_code' => 'personal_management',
                'sort_order' => 12,
            ],
            [
                'code' => 'personal_drivermanagement',
                'name' => 'Behördenmeldungen',
                'description' => 'Meldungen zu Beschäftigungsbeginn/-ende, Kompetenzprüfungen und formlose Korrespondenz (CSM ASLP).',
                'item_type' => InstalledModule::TYPE_FEATURE,
                'parent_module_code' => 'personal_management',
                'sort_order' => 13,
            ],
            [
                'code' => 'infrastructure_module',
                'name' => 'Infrastrukturmanagement',
                'description' => 'Streckenverwaltung, Infrastrukturelemente, Geschwindigkeitsbeschränkungen.',
                'item_type' => InstalledModule::TYPE_MODULE,
                'parent_module_code' => null,
                'sort_order' => 20,
            ],
            [
                'code' => 'inf_inspection_management',
                'name' => 'Inspektionsmanagement',
                'description' => 'Inspektionszyklen, Durchführungen, Mängelmanagement.',
                'item_type' => InstalledModule::TYPE_FEATURE,
                'parent_module_code' => 'infrastructure_module',
                'sort_order' => 21,
            ],
            [
                'code' => 'inf_level_crossing',
                'name' => 'Bahnübergangs-Verwaltung (BÜV Ne)',
                'description' => 'Sichtfeldberechnung, Verzeichnis und Pässe für Bahnübergänge.',
                'item_type' => InstalledModule::TYPE_FEATURE,
                'parent_module_code' => 'infrastructure_module',
                'sort_order' => 23,
            ],
            [
                'code' => 'inf_timetable_management',
                'name' => 'Fahrplanmanagement',
                'description' => 'Trassenplanung, Buchfahrplan/Bildfahrplan, Fahrzeitberechnung.',
                'item_type' => InstalledModule::TYPE_FEATURE,
                'parent_module_code' => 'infrastructure_module',
                'sort_order' => 24,
            ],
            [
                'code' => 'inf_train_control',
                'name' => 'Zugleitbetrieb (ZLB)',
                'description' => 'Zugmeldebuch, Fernsprechbuch.',
                'item_type' => InstalledModule::TYPE_FEATURE,
                'parent_module_code' => 'infrastructure_module',
                'sort_order' => 25,
            ],
            [
                'code' => 'api_access',
                'name' => 'API-Zugriff',
                'description' => 'REST-API und Swagger-Dokumentation für Infrastruktur- und Personaldaten.',
                'item_type' => InstalledModule::TYPE_FEATURE,
                'parent_module_code' => null,
                'sort_order' => 90,
            ],
            [
                'code' => 'sso',
                'name' => 'Single Sign-On (OIDC)',
                'description' => 'Anmeldung über einen OpenID-Connect-Identity-Provider (Entra ID, Keycloak, Okta …).',
                'item_type' => InstalledModule::TYPE_FEATURE,
                'parent_module_code' => null,
                'sort_order' => 91,
            ],
            [
                'code' => 'mobile_app_access',
                'name' => 'Mobile App-Zugriff',
                'description' => 'Login, Onboarding und Datensynchronisation über die Railsky Mobile App (Flutter). Unabhängig von den einzelnen Modulen abschaltbar.',
                'item_type' => InstalledModule::TYPE_FEATURE,
                'parent_module_code' => null,
                'sort_order' => 91,
            ],
            [
                'code' => 'report_builder',
                'name' => 'Reports',
                'description' => 'Eigene Grafiken und Pivot-Tabellen per Drag & Drop erstellen, speichern, teilen, exportieren und als Dashboard-Widget oder geplanten Report nutzen.',
                'item_type' => InstalledModule::TYPE_MODULE,
                'parent_module_code' => null,
                'sort_order' => 30,
            ],
        ];

        foreach ($entries as $entry) {
            InstalledModule::query()->updateOrInsert(
                ['code' => $entry['code']],
                $entry + ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
