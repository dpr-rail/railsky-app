<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;

class AddFinalTranslations extends Command
{
    protected $signature = 'translations:add-final';

    protected $description = 'Add final batch of translations for all components';

    public function handle()
    {
        $this->info('Adding final translations...');

        $translations = [
            // ==================== SECTIONS ====================
            'railsky.sections.new_message' => [
                'en' => 'New Message',
                'de' => 'Neue Nachricht',
                'group' => 'sections',
            ],
            'railsky.sections.visibility_rules' => [
                'en' => 'Visibility Rules',
                'de' => 'Sichtbarkeitsregeln',
                'group' => 'sections',
            ],
            'railsky.sections.configuration' => [
                'en' => 'Configuration',
                'de' => 'Konfiguration',
                'group' => 'sections',
            ],

            // ==================== LABELS ====================
            'railsky.labels.rating_type' => [
                'en' => 'Rating Type',
                'de' => 'Bewertungstyp',
                'group' => 'labels',
            ],
            'railsky.labels.custom_scale_options' => [
                'en' => 'Custom Scale Options',
                'de' => 'Benutzerdefinierte Skalenoptionen',
                'group' => 'labels',
            ],
            'railsky.labels.value' => [
                'en' => 'Value',
                'de' => 'Wert',
                'group' => 'labels',
            ],
            'railsky.labels.label' => [
                'en' => 'Label',
                'de' => 'Bezeichnung',
                'group' => 'labels',
            ],
            'railsky.labels.weight_percent' => [
                'en' => 'Weight (%)',
                'de' => 'Gewichtung (%)',
                'group' => 'labels',
            ],
            'railsky.labels.allows_scoring' => [
                'en' => 'Allows Scoring',
                'de' => 'Bewertung erlaubt',
                'group' => 'labels',
            ],
            'railsky.labels.default_max_score' => [
                'en' => 'Default Max Score',
                'de' => 'Standard-Maximalpunktzahl',
                'group' => 'labels',
            ],
            'railsky.labels.monitoring_event_types' => [
                'en' => 'Monitoring Event Types',
                'de' => 'Überwachungsereignistypen',
                'group' => 'labels',
            ],
            'railsky.labels.can_plan_for_others' => [
                'en' => 'Can Plan for Others',
                'de' => 'Kann für andere planen',
                'group' => 'labels',
            ],
            'railsky.labels.function' => [
                'en' => 'Function',
                'de' => 'Funktion',
                'group' => 'labels',
            ],
            'railsky.labels.event_types' => [
                'en' => 'Event Types',
                'de' => 'Ereignistypen',
                'group' => 'labels',
            ],
            'railsky.labels.existing_permissions' => [
                'en' => 'Existing Permissions',
                'de' => 'Bestehende Berechtigungen',
                'group' => 'labels',
            ],
            'railsky.labels.new_permissions' => [
                'en' => 'New Permissions',
                'de' => 'Neue Berechtigungen',
                'group' => 'labels',
            ],
            'railsky.labels.permissions' => [
                'en' => 'Permissions',
                'de' => 'Berechtigungen',
                'group' => 'labels',
            ],
            'railsky.labels.view' => [
                'en' => 'View',
                'de' => 'Ansehen',
                'group' => 'labels',
            ],
            'railsky.labels.execute' => [
                'en' => 'Execute',
                'de' => 'Ausführen',
                'group' => 'labels',
            ],
            'railsky.labels.plan' => [
                'en' => 'Plan',
                'de' => 'Planen',
                'group' => 'labels',
            ],
            'railsky.labels.plan_for_others' => [
                'en' => 'Plan for Others',
                'de' => 'Für andere planen',
                'group' => 'labels',
            ],

            // ==================== OPTIONS ====================
            'railsky.options.rating_type.numeric' => [
                'en' => 'Numeric Scale (1-10)',
                'de' => 'Numerische Skala (1-10)',
                'group' => 'options',
            ],
            'railsky.options.rating_type.likert_5' => [
                'en' => 'Likert 5-Point Scale',
                'de' => 'Likert 5-Punkte-Skala',
                'group' => 'options',
            ],
            'railsky.options.rating_type.performance' => [
                'en' => 'Performance Scale',
                'de' => 'Leistungsskala',
                'group' => 'options',
            ],
            'railsky.options.rating_type.presence' => [
                'en' => 'Present/Not Present',
                'de' => 'Vorhanden/Nicht vorhanden',
                'group' => 'options',
            ],
            'railsky.options.rating_type.custom' => [
                'en' => 'Custom Scale',
                'de' => 'Benutzerdefinierte Skala',
                'group' => 'options',
            ],
            'railsky.options.rating_scale.excellent' => [
                'en' => 'Excellent',
                'de' => 'Ausgezeichnet',
                'group' => 'options',
            ],
            'railsky.options.rating_scale.good' => [
                'en' => 'Good',
                'de' => 'Gut',
                'group' => 'options',
            ],
            'railsky.options.rating_scale.satisfactory' => [
                'en' => 'Satisfactory',
                'de' => 'Befriedigend',
                'group' => 'options',
            ],
            'railsky.options.rating_scale.needs_improvement' => [
                'en' => 'Needs Improvement',
                'de' => 'Verbesserungsbedürftig',
                'group' => 'options',
            ],
            'railsky.options.rating_scale.unacceptable' => [
                'en' => 'Unacceptable',
                'de' => 'Inakzeptabel',
                'group' => 'options',
            ],

            // ==================== ACTIONS ====================
            'railsky.actions.apply_permissions' => [
                'en' => 'Apply Permissions',
                'de' => 'Berechtigungen anwenden',
                'group' => 'actions',
            ],
            'railsky.actions.apply' => [
                'en' => 'Apply',
                'de' => 'Anwenden',
                'group' => 'actions',
            ],
            'railsky.actions.preview_changes' => [
                'en' => 'Preview Changes',
                'de' => 'Änderungen vorschauen',
                'group' => 'actions',
            ],

            // ==================== MODALS ====================
            'railsky.modals.apply_bulk_permissions' => [
                'en' => 'Apply Bulk Permissions',
                'de' => 'Massenberechtigungen anwenden',
                'group' => 'modals',
            ],
            'railsky.modals.apply_bulk_permissions_description' => [
                'en' => 'This will create or update permissions for the selected function and event types. Existing permissions will be updated.',
                'de' => 'Dies erstellt oder aktualisiert Berechtigungen für die ausgewählte Funktion und Ereignistypen. Bestehende Berechtigungen werden aktualisiert.',
                'group' => 'modals',
            ],

            // ==================== MESSAGES ====================
            'railsky.messages.created_updated' => [
                'en' => 'Created: :created, Updated: :updated',
                'de' => 'Erstellt: :created, Aktualisiert: :updated',
                'group' => 'messages',
            ],
            'railsky.messages.error_applying_permissions' => [
                'en' => 'Error Applying Permissions',
                'de' => 'Fehler beim Anwenden der Berechtigungen',
                'group' => 'messages',
            ],
            'railsky.messages.preview_event_types' => [
                'en' => 'Preview: :count Event Types',
                'de' => 'Vorschau: :count Ereignistypen',
                'group' => 'messages',
            ],
            'railsky.messages.informal_correspondence_saved_as_draft' => [
                'en' => 'The informal correspondence was saved as a draft.',
                'de' => 'Die informelle Korrespondenz wurde als Entwurf gespeichert.',
                'group' => 'messages',
            ],

            // ==================== HELP TEXTS ====================
            'railsky.help.select_employee_function' => [
                'en' => 'Select the employee function to assign permissions to',
                'de' => 'Wählen Sie die Mitarbeiterfunktion aus, der Berechtigungen zugewiesen werden sollen',
                'group' => 'help',
            ],
            'railsky.help.select_event_types' => [
                'en' => 'Select all event types to apply permissions to',
                'de' => 'Wählen Sie alle Ereignistypen aus, auf die Berechtigungen angewendet werden sollen',
                'group' => 'help',
            ],
            'railsky.help.configure_permissions' => [
                'en' => 'Configure the permissions to apply',
                'de' => 'Konfigurieren Sie die anzuwendenden Berechtigungen',
                'group' => 'help',
            ],
            'railsky.help.select_icon_for_mobile_app' => [
                'en' => 'Select an icon to display for this event type in the mobile app',
                'de' => 'Wählen Sie ein Symbol aus, das für diesen Ereignistyp in der mobilen App angezeigt werden soll',
                'group' => 'help',
            ],
            'railsky.help.leave_empty_for_new_conversation' => [
                'en' => 'Leave this field empty to start a new conversation.',
                'de' => 'Lassen Sie dieses Feld leer, um eine neue Konversation zu starten.',
                'group' => 'help',
            ],
            'railsky.help.internal_notes_not_in_email' => [
                'en' => 'These notes are only visible internally and will not be included in the email.',
                'de' => 'Diese Notizen sind nur intern sichtbar und werden nicht in der E-Mail mitgesendet.',
                'group' => 'help',
            ],

            // ==================== PAGES ====================
            'railsky.pages.informal_correspondence.navigation_label' => [
                'en' => 'Informal Correspondence',
                'de' => 'Informelle Korrespondenz',
                'group' => 'pages',
            ],
            'railsky.pages.informal_correspondence.title' => [
                'en' => 'Informal Correspondence with Authorities',
                'de' => 'Informelle Korrespondenz mit Behörden',
                'group' => 'pages',
            ],

            // ==================== COMMON ====================
            'railsky.common.yes' => [
                'en' => 'Yes',
                'de' => 'Ja',
                'group' => 'common',
            ],
            'railsky.common.no' => [
                'en' => 'No',
                'de' => 'Nein',
                'group' => 'common',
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
