<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;

class AddApiAndSystemTranslations extends Command
{
    protected $signature = 'translations:add-api-system';

    protected $description = 'Add translations for API keys and system resources';

    public function handle()
    {
        $this->info('Adding API and system translations...');

        $translations = [
            // ==================== API KEY RESOURCE ====================
            'railsky.resources.api_key.navigation_label' => [
                'en' => 'API Keys',
                'de' => 'API-Schlüssel',
                'group' => 'resources',
            ],
            'railsky.resources.api_key.label' => [
                'en' => 'API Key',
                'de' => 'API-Schlüssel',
                'group' => 'resources',
            ],
            'railsky.resources.api_key.plural_label' => [
                'en' => 'API Keys',
                'de' => 'API-Schlüssel',
                'group' => 'resources',
            ],

            // ==================== NAVIGATION GROUPS ====================
            'railsky.navigation_groups.system' => [
                'en' => 'System',
                'de' => 'System',
                'group' => 'navigation',
            ],

            // ==================== SECTIONS ====================
            'railsky.sections.api_key_details' => [
                'en' => 'API Key Details',
                'de' => 'API-Schlüssel-Details',
                'group' => 'sections',
            ],
            'railsky.sections.security_restrictions' => [
                'en' => 'Security & Restrictions',
                'de' => 'Sicherheit & Einschränkungen',
                'group' => 'sections',
            ],
            'railsky.sections.notes' => [
                'en' => 'Notes',
                'de' => 'Notizen',
                'group' => 'sections',
            ],

            // ==================== LABELS ====================
            'railsky.labels.api_key_name' => [
                'en' => 'API Key Name',
                'de' => 'API-Schlüssel-Name',
                'group' => 'labels',
            ],
            'railsky.labels.allowed_modules' => [
                'en' => 'Allowed Modules',
                'de' => 'Erlaubte Module',
                'group' => 'labels',
            ],
            'railsky.labels.api_permissions' => [
                'en' => 'API Permissions',
                'de' => 'API-Berechtigungen',
                'group' => 'labels',
            ],
            'railsky.labels.ip_whitelist' => [
                'en' => 'IP Whitelist',
                'de' => 'IP-Whitelist',
                'group' => 'labels',
            ],
            'railsky.labels.rate_limit' => [
                'en' => 'Rate Limit (requests per hour)',
                'de' => 'Rate-Limit (Anfragen pro Stunde)',
                'group' => 'labels',
            ],
            'railsky.labels.expiration_date' => [
                'en' => 'Expiration Date',
                'de' => 'Ablaufdatum',
                'group' => 'labels',
            ],
            'railsky.labels.internal_notes' => [
                'en' => 'Internal Notes',
                'de' => 'Interne Notizen',
                'group' => 'labels',
            ],
            'railsky.labels.api_key' => [
                'en' => 'API Key',
                'de' => 'API-Schlüssel',
                'group' => 'labels',
            ],
            'railsky.labels.modules' => [
                'en' => 'Modules',
                'de' => 'Module',
                'group' => 'labels',
            ],
            'railsky.labels.last_used' => [
                'en' => 'Last Used',
                'de' => 'Zuletzt verwendet',
                'group' => 'labels',
            ],
            'railsky.labels.never_used' => [
                'en' => 'Never used',
                'de' => 'Nie verwendet',
                'group' => 'labels',
            ],
            'railsky.labels.expires' => [
                'en' => 'Expires',
                'de' => 'Läuft ab',
                'group' => 'labels',
            ],
            'railsky.labels.never' => [
                'en' => 'Never',
                'de' => 'Nie',
                'group' => 'labels',
            ],
            'railsky.labels.expiring_soon' => [
                'en' => 'Expiring soon',
                'de' => 'Läuft bald ab',
                'group' => 'labels',
            ],
            'railsky.labels.active_status' => [
                'en' => 'Active Status',
                'de' => 'Aktiv-Status',
                'group' => 'labels',
            ],
            'railsky.labels.all_keys' => [
                'en' => 'All keys',
                'de' => 'Alle Schlüssel',
                'group' => 'labels',
            ],
            'railsky.labels.active_only' => [
                'en' => 'Active only',
                'de' => 'Nur aktive',
                'group' => 'labels',
            ],
            'railsky.labels.inactive_only' => [
                'en' => 'Inactive only',
                'de' => 'Nur inaktive',
                'group' => 'labels',
            ],
            'railsky.labels.expiring_soon_30_days' => [
                'en' => 'Expiring Soon (30 days)',
                'de' => 'Läuft bald ab (30 Tage)',
                'group' => 'labels',
            ],

            // ==================== OPTIONS ====================
            'railsky.options.all_modules_none_active' => [
                'en' => 'All Modules (None currently active)',
                'de' => 'Alle Module (Keine derzeit aktiv)',
                'group' => 'options',
            ],
            'railsky.options.all_active_modules' => [
                'en' => 'All Active Modules',
                'de' => 'Alle aktiven Module',
                'group' => 'options',
            ],
            'railsky.options.all_modules' => [
                'en' => 'All Modules',
                'de' => 'Alle Module',
                'group' => 'options',
            ],
            'railsky.options.permission.read' => [
                'en' => 'Read (GET)',
                'de' => 'Lesen (GET)',
                'group' => 'options',
            ],
            'railsky.options.permission.write' => [
                'en' => 'Write (POST, PUT)',
                'de' => 'Schreiben (POST, PUT)',
                'group' => 'options',
            ],
            'railsky.options.permission.delete' => [
                'en' => 'Delete (DELETE)',
                'de' => 'Löschen (DELETE)',
                'group' => 'options',
            ],

            // ==================== HELP TEXTS ====================
            'railsky.help.api_key_name' => [
                'en' => 'A descriptive name to identify this API key (e.g., "HR System Integration")',
                'de' => 'Ein beschreibender Name zur Identifizierung dieses API-Schlüssels (z.B. "HR-System-Integration")',
                'group' => 'help',
            ],
            'railsky.help.allowed_modules' => [
                'en' => 'Select which modules this API key can access. Only active subscriptions are shown.',
                'de' => 'Wählen Sie aus, auf welche Module dieser API-Schlüssel zugreifen kann. Nur aktive Abonnements werden angezeigt.',
                'group' => 'help',
            ],
            'railsky.help.api_permissions' => [
                'en' => 'Select which HTTP methods this API key can use',
                'de' => 'Wählen Sie aus, welche HTTP-Methoden dieser API-Schlüssel verwenden kann',
                'group' => 'help',
            ],
            'railsky.help.ip_whitelist' => [
                'en' => 'Optional: Restrict API key to specific IP addresses or CIDR ranges (e.g., 192.168.1.0/24)',
                'de' => 'Optional: API-Schlüssel auf bestimmte IP-Adressen oder CIDR-Bereiche beschränken (z.B. 192.168.1.0/24)',
                'group' => 'help',
            ],
            'railsky.help.rate_limit' => [
                'en' => 'Maximum number of API requests allowed per hour (default: 1000)',
                'de' => 'Maximale Anzahl von API-Anfragen pro Stunde (Standard: 1000)',
                'group' => 'help',
            ],
            'railsky.help.expiration_date' => [
                'en' => 'Optional: Set when this API key should automatically expire',
                'de' => 'Optional: Legen Sie fest, wann dieser API-Schlüssel automatisch ablaufen soll',
                'group' => 'help',
            ],
            'railsky.help.internal_notes' => [
                'en' => 'Optional notes for internal reference (not visible via API)',
                'de' => 'Optionale Notizen zur internen Referenz (nicht über API sichtbar)',
                'group' => 'help',
            ],

            // ==================== ACTIONS ====================
            'railsky.actions.revoke' => [
                'en' => 'Revoke',
                'de' => 'Widerrufen',
                'group' => 'actions',
            ],
            'railsky.actions.revoke_selected' => [
                'en' => 'Revoke Selected',
                'de' => 'Ausgewählte widerrufen',
                'group' => 'actions',
            ],

            // ==================== MODALS ====================
            'railsky.modals.revoke_api_key' => [
                'en' => 'Revoke API Key',
                'de' => 'API-Schlüssel widerrufen',
                'group' => 'modals',
            ],
            'railsky.modals.revoke_api_key_description' => [
                'en' => 'Are you sure you want to revoke this API key? This action will immediately deactivate the key.',
                'de' => 'Sind Sie sicher, dass Sie diesen API-Schlüssel widerrufen möchten? Diese Aktion deaktiviert den Schlüssel sofort.',
                'group' => 'modals',
            ],
            'railsky.modals.revoke_api_keys' => [
                'en' => 'Revoke API Keys',
                'de' => 'API-Schlüssel widerrufen',
                'group' => 'modals',
            ],
            'railsky.modals.revoke_api_keys_description' => [
                'en' => 'Are you sure you want to revoke the selected API keys?',
                'de' => 'Sind Sie sicher, dass Sie die ausgewählten API-Schlüssel widerrufen möchten?',
                'group' => 'modals',
            ],

            // ==================== MESSAGES ====================
            'railsky.messages.key_prefix_copied' => [
                'en' => 'Key prefix copied',
                'de' => 'Schlüssel-Präfix kopiert',
                'group' => 'messages',
            ],
            'railsky.messages.api_key_revoked' => [
                'en' => 'API Key revoked',
                'de' => 'API-Schlüssel widerrufen',
                'group' => 'messages',
            ],
        ];

        $created = 0;
        $existing = 0;

        foreach ($translations as $key => $data) {
            foreach (['en', 'de'] as $locale) {
                $existingTranslation = Translation::where('key', $key)
                    ->where('locale', $locale)
                    ->first();

                if (! $existingTranslation) {
                    Translation::create([
                        'key' => $key,
                        'locale' => $locale,
                        'value' => $data[$locale],
                        'group' => $data['group'] ?? 'general',
                        'is_system' => true,
                    ]);
                    $created++;
                } else {
                    $existing++;
                }
            }
        }

        $this->info("Created: {$created} translations");
        $this->info("Already existing: {$existing} translations");
        $this->info('Total translations in system: '.Translation::count());

        return 0;
    }
}
