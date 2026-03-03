<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;

class AddSecurityEventTranslations extends Command
{
    protected $signature = 'translations:add-security-event';

    protected $description = 'Add translations for SecurityEvent resource';

    public function handle()
    {
        $this->info('Adding security event translations...');

        $translations = [
            // ==================== SECURITY EVENT RESOURCE ====================
            'railsky.resources.security_event.navigation_label' => [
                'en' => 'Security Events',
                'de' => 'Sicherheitsereignisse',
                'group' => 'resources',
            ],
            'railsky.resources.security_event.label' => [
                'en' => 'Security Event',
                'de' => 'Sicherheitsereignis',
                'group' => 'resources',
            ],
            'railsky.resources.security_event.plural_label' => [
                'en' => 'Security Events',
                'de' => 'Sicherheitsereignisse',
                'group' => 'resources',
            ],

            // ==================== TABS ====================
            'railsky.tabs.description' => [
                'en' => 'Description',
                'de' => 'Beschreibung',
                'group' => 'tabs',
            ],
            'railsky.tabs.responsibilities' => [
                'en' => 'Responsibilities',
                'de' => 'Verantwortlichkeiten',
                'group' => 'tabs',
            ],
            'railsky.tabs.investigation' => [
                'en' => 'Investigation',
                'de' => 'Untersuchung',
                'group' => 'tabs',
            ],
            'railsky.tabs.involved_persons' => [
                'en' => 'Involved Persons',
                'de' => 'Beteiligte Personen',
                'group' => 'tabs',
            ],
            'railsky.tabs.closure' => [
                'en' => 'Closure',
                'de' => 'Abschluss',
                'group' => 'tabs',
            ],

            // ==================== SECTIONS ====================
            'railsky.sections.event_information' => [
                'en' => 'Event Information',
                'de' => 'Ereignis-Information',
                'group' => 'sections',
            ],
            'railsky.sections.time_and_place' => [
                'en' => 'Time and Place',
                'de' => 'Zeit und Ort',
                'group' => 'sections',
            ],
            'railsky.sections.event_description' => [
                'en' => 'Event Description',
                'de' => 'Ereignisbeschreibung',
                'group' => 'sections',
            ],
            'railsky.sections.responsibilities' => [
                'en' => 'Responsibilities',
                'de' => 'Zuständigkeiten',
                'group' => 'sections',
            ],
            'railsky.sections.investigation_findings' => [
                'en' => 'Investigation Findings',
                'de' => 'Untersuchungsergebnisse',
                'group' => 'sections',
            ],
            'railsky.sections.persons_involved_in_event' => [
                'en' => 'Persons Involved in Event',
                'de' => 'Am Ereignis beteiligte Personen',
                'group' => 'sections',
            ],
            'railsky.sections.event_closure' => [
                'en' => 'Event Closure',
                'de' => 'Ereignisabschluss',
                'group' => 'sections',
            ],

            // ==================== LABELS ====================
            'railsky.labels.event_number' => [
                'en' => 'Event Number',
                'de' => 'Ereignisnummer',
                'group' => 'labels',
            ],
            'railsky.labels.number_short' => [
                'en' => 'No.',
                'de' => 'Nr.',
                'group' => 'labels',
            ],
            'railsky.labels.event_type' => [
                'en' => 'Event Type',
                'de' => 'Ereignistyp',
                'group' => 'labels',
            ],
            'railsky.labels.csm_classification' => [
                'en' => 'CSM Classification',
                'de' => 'CSM Klassifizierung',
                'group' => 'labels',
            ],
            'railsky.labels.occurrence_date' => [
                'en' => 'Occurrence Date',
                'de' => 'Ereignisdatum',
                'group' => 'labels',
            ],
            'railsky.labels.occurrence_time' => [
                'en' => 'Occurrence Time',
                'de' => 'Ereigniszeit',
                'group' => 'labels',
            ],
            'railsky.labels.location' => [
                'en' => 'Location',
                'de' => 'Ort',
                'group' => 'labels',
            ],
            'railsky.labels.date' => [
                'en' => 'Date',
                'de' => 'Datum',
                'group' => 'labels',
            ],
            'railsky.labels.immediate_actions_taken' => [
                'en' => 'Immediate Actions Taken',
                'de' => 'Sofortmaßnahmen',
                'group' => 'labels',
            ],
            'railsky.labels.reported_by' => [
                'en' => 'Reported By',
                'de' => 'Gemeldet von',
                'group' => 'labels',
            ],
            'railsky.labels.follow_up_required' => [
                'en' => 'Follow-up Required',
                'de' => 'Nachverfolgung erforderlich',
                'group' => 'labels',
            ],
            'railsky.labels.follow_up_date' => [
                'en' => 'Follow-up Date',
                'de' => 'Nachverfolgungsdatum',
                'group' => 'labels',
            ],
            'railsky.labels.follow_up' => [
                'en' => 'Follow-up',
                'de' => 'Nachverfolgung',
                'group' => 'labels',
            ],
            'railsky.labels.follow_up_overdue' => [
                'en' => 'Follow-up Overdue',
                'de' => 'Überfällige Nachverfolgung',
                'group' => 'labels',
            ],
            'railsky.labels.investigation_findings' => [
                'en' => 'Investigation Findings',
                'de' => 'Untersuchungsergebnisse',
                'group' => 'labels',
            ],
            'railsky.labels.corrective_actions' => [
                'en' => 'Corrective Actions',
                'de' => 'Korrekturmaßnahmen',
                'group' => 'labels',
            ],
            'railsky.labels.preventive_actions' => [
                'en' => 'Preventive Actions',
                'de' => 'Präventivmaßnahmen',
                'group' => 'labels',
            ],
            'railsky.labels.witness_statements' => [
                'en' => 'Witness Statements',
                'de' => 'Zeugenaussagen',
                'group' => 'labels',
            ],
            'railsky.labels.witness_name' => [
                'en' => 'Witness Name',
                'de' => 'Zeugenname',
                'group' => 'labels',
            ],
            'railsky.labels.statement' => [
                'en' => 'Statement',
                'de' => 'Aussage',
                'group' => 'labels',
            ],
            'railsky.labels.involved_persons' => [
                'en' => 'Involved Persons',
                'de' => 'Beteiligte Personen',
                'group' => 'labels',
            ],
            'railsky.labels.person' => [
                'en' => 'Person',
                'de' => 'Person',
                'group' => 'labels',
            ],
            'railsky.labels.involvement_type' => [
                'en' => 'Involvement Type',
                'de' => 'Art der Beteiligung',
                'group' => 'labels',
            ],
            'railsky.labels.responsibility_level' => [
                'en' => 'Responsibility Level',
                'de' => 'Verantwortungsgrad',
                'group' => 'labels',
            ],
            'railsky.labels.role_description' => [
                'en' => 'Role Description',
                'de' => 'Rollenbeschreibung',
                'group' => 'labels',
            ],
            'railsky.labels.actions_taken' => [
                'en' => 'Actions Taken',
                'de' => 'Ergriffene Maßnahmen',
                'group' => 'labels',
            ],
            'railsky.labels.statement_verified' => [
                'en' => 'Statement Verified',
                'de' => 'Aussage verifiziert',
                'group' => 'labels',
            ],
            'railsky.labels.statement_date' => [
                'en' => 'Statement Date',
                'de' => 'Datum der Aussage',
                'group' => 'labels',
            ],
            'railsky.labels.closed_at' => [
                'en' => 'Closed At',
                'de' => 'Geschlossen am',
                'group' => 'labels',
            ],
            'railsky.labels.closed_by' => [
                'en' => 'Closed By',
                'de' => 'Geschlossen von',
                'group' => 'labels',
            ],
            'railsky.labels.investigation_notes' => [
                'en' => 'Investigation Notes',
                'de' => 'Untersuchungsnotizen',
                'group' => 'labels',
            ],
            'railsky.labels.timestamp' => [
                'en' => 'Timestamp',
                'de' => 'Zeitstempel',
                'group' => 'labels',
            ],
            'railsky.labels.author' => [
                'en' => 'Author',
                'de' => 'Autor',
                'group' => 'labels',
            ],
            'railsky.labels.note' => [
                'en' => 'Note',
                'de' => 'Notiz',
                'group' => 'labels',
            ],

            // ==================== OPTIONS ====================
            'railsky.options.involvement_type.directly_involved' => [
                'en' => 'Directly Involved',
                'de' => 'Direkt beteiligt',
                'group' => 'options',
            ],
            'railsky.options.involvement_type.witness' => [
                'en' => 'Witness',
                'de' => 'Zeuge',
                'group' => 'options',
            ],
            'railsky.options.involvement_type.affected' => [
                'en' => 'Affected',
                'de' => 'Betroffen',
                'group' => 'options',
            ],
            'railsky.options.involvement_type.responsible' => [
                'en' => 'Responsible',
                'de' => 'Verantwortlich',
                'group' => 'options',
            ],
            'railsky.options.involvement_type.supervisor' => [
                'en' => 'Supervisor',
                'de' => 'Aufsichtsperson',
                'group' => 'options',
            ],
            'railsky.options.involvement_type.other' => [
                'en' => 'Other',
                'de' => 'Sonstige',
                'group' => 'options',
            ],
            'railsky.options.responsibility_level.not_responsible' => [
                'en' => 'Not Responsible',
                'de' => 'Nicht verantwortlich',
                'group' => 'options',
            ],
            'railsky.options.responsibility_level.partially_responsible' => [
                'en' => 'Partially Responsible',
                'de' => 'Teils verantwortlich',
                'group' => 'options',
            ],
            'railsky.options.responsibility_level.fully_responsible' => [
                'en' => 'Fully Responsible',
                'de' => 'Voll verantwortlich',
                'group' => 'options',
            ],
            'railsky.options.responsibility_level.unknown' => [
                'en' => 'Unknown/Under Investigation',
                'de' => 'Unbekannt/Wird ermittelt',
                'group' => 'options',
            ],

            // ==================== HELP TEXTS ====================
            'railsky.help.event_number_generation' => [
                'en' => 'Leave empty for auto-generation (SE-YYYY-NNNN) or enter manually (e.g. external system number)',
                'de' => 'Leer lassen für automatische Generierung (SE-YYYY-NNNN) oder manuell eingeben (z.B. externe Systemnummer)',
                'group' => 'help',
            ],

            // ==================== PLACEHOLDERS ====================
            'railsky.placeholders.auto_generated' => [
                'en' => 'Auto-generated if empty',
                'de' => 'Automatisch generiert, wenn leer',
                'group' => 'placeholders',
            ],

            // ==================== ACTIONS ====================
            'railsky.actions.add_person' => [
                'en' => 'Add Person',
                'de' => 'Person hinzufügen',
                'group' => 'actions',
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
