<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;

class AddSuspensionTranslations extends Command
{
    protected $signature = 'translations:add-suspension';

    protected $description = 'Add translations for DrivingLicense and EmployeeSuspension resources';

    public function handle()
    {
        $this->info('Adding suspension and license translations...');

        $translations = [
            // ==================== DRIVING LICENSE RESOURCE ====================
            'railsky.resources.driving_license.navigation_label' => [
                'en' => 'Driving Licenses',
                'de' => 'Führerscheine',
                'group' => 'resources',
            ],
            'railsky.resources.driving_license.label' => [
                'en' => 'Driving License',
                'de' => 'Führerschein',
                'group' => 'resources',
            ],
            'railsky.resources.driving_license.plural_label' => [
                'en' => 'Driving Licenses',
                'de' => 'Führerscheine',
                'group' => 'resources',
            ],

            // ==================== EMPLOYEE SUSPENSION RESOURCE ====================
            'railsky.resources.employee_suspension.navigation_label' => [
                'en' => 'Employee Suspensions',
                'de' => 'Mitarbeitersperrungen',
                'group' => 'resources',
            ],
            'railsky.resources.employee_suspension.label' => [
                'en' => 'Employee Suspension',
                'de' => 'Mitarbeitersperrung',
                'group' => 'resources',
            ],
            'railsky.resources.employee_suspension.plural_label' => [
                'en' => 'Employee Suspensions',
                'de' => 'Mitarbeitersperrungen',
                'group' => 'resources',
            ],

            // ==================== SECTIONS ====================
            'railsky.sections.driving_license_details' => [
                'en' => 'Driving License Details',
                'de' => 'Führerschein-Details',
                'group' => 'sections',
            ],
            'railsky.sections.date_and_authority' => [
                'en' => 'Date and Authority',
                'de' => 'Datum und Behörde',
                'group' => 'sections',
            ],
            'railsky.sections.documents' => [
                'en' => 'Documents',
                'de' => 'Dokumente',
                'group' => 'sections',
            ],
            'railsky.sections.suspension_details' => [
                'en' => 'Suspension Details',
                'de' => 'Sperrungsdetails',
                'group' => 'sections',
            ],
            'railsky.sections.time_period' => [
                'en' => 'Time Period',
                'de' => 'Zeitraum',
                'group' => 'sections',
            ],
            'railsky.sections.formal_details' => [
                'en' => 'Formal Details',
                'de' => 'Formelle Details',
                'group' => 'sections',
            ],
            'railsky.sections.description' => [
                'en' => 'Description',
                'de' => 'Beschreibung',
                'group' => 'sections',
            ],
            'railsky.sections.action_plan' => [
                'en' => 'Action Plan',
                'de' => 'Aktionsplan',
                'group' => 'sections',
            ],
            'railsky.sections.action_plan_details' => [
                'en' => 'Action Plan Details',
                'de' => 'Aktionsplan-Details',
                'group' => 'sections',
            ],
            'railsky.sections.action_plan_tasks' => [
                'en' => 'Action Plan Tasks',
                'de' => 'Aktionsplan-Aufgaben',
                'group' => 'sections',
            ],
            'railsky.sections.document_references' => [
                'en' => 'Document References',
                'de' => 'Dokumentenreferenzen',
                'group' => 'sections',
            ],
            'railsky.sections.lifting_details' => [
                'en' => 'Lifting Details',
                'de' => 'Aufhebungsdetails',
                'group' => 'sections',
            ],

            // ==================== TABS ====================
            'railsky.tabs.details' => [
                'en' => 'Details',
                'de' => 'Details',
                'group' => 'tabs',
            ],
            'railsky.tabs.lifting' => [
                'en' => 'Lifting',
                'de' => 'Aufhebung',
                'group' => 'tabs',
            ],

            // ==================== LABELS ====================
            'railsky.labels.license_number' => [
                'en' => 'License Number',
                'de' => 'Führerscheinnummer',
                'group' => 'labels',
            ],
            'railsky.labels.driving_license_document' => [
                'en' => 'Driving License Document',
                'de' => 'Führerschein-Dokument',
                'group' => 'labels',
            ],
            'railsky.labels.suspended_by' => [
                'en' => 'Suspended By',
                'de' => 'Gesperrt von',
                'group' => 'labels',
            ],
            'railsky.labels.severity_level' => [
                'en' => 'Severity Level',
                'de' => 'Schweregrad',
                'group' => 'labels',
            ],
            'railsky.labels.start_date' => [
                'en' => 'Start Date',
                'de' => 'Startdatum',
                'group' => 'labels',
            ],
            'railsky.labels.end_date' => [
                'en' => 'End Date',
                'de' => 'Enddatum',
                'group' => 'labels',
            ],
            'railsky.labels.review_date' => [
                'en' => 'Review Date',
                'de' => 'Überprüfungsdatum',
                'group' => 'labels',
            ],
            'railsky.labels.appeal_period_end' => [
                'en' => 'Appeal Period End',
                'de' => 'Ende Einspruchsfrist',
                'group' => 'labels',
            ],
            'railsky.labels.suspension_order_number' => [
                'en' => 'Suspension Order Number',
                'de' => 'Sperrungsverfügung Nr.',
                'group' => 'labels',
            ],
            'railsky.labels.decision_authority' => [
                'en' => 'Decision Authority',
                'de' => 'Entscheidungsinstanz',
                'group' => 'labels',
            ],
            'railsky.labels.incident_type' => [
                'en' => 'Incident Type',
                'de' => 'Art des Vorfalls',
                'group' => 'labels',
            ],
            'railsky.labels.specific_incident' => [
                'en' => 'Specific Incident',
                'de' => 'Spezifischer Vorfall',
                'group' => 'labels',
            ],
            'railsky.labels.incident_description' => [
                'en' => 'Incident Description',
                'de' => 'Beschreibung des Vorfalls',
                'group' => 'labels',
            ],
            'railsky.labels.no_date' => [
                'en' => 'No Date',
                'de' => 'Kein Datum',
                'group' => 'labels',
            ],
            'railsky.labels.general_action_plan_description' => [
                'en' => 'General Action Plan Description',
                'de' => 'Allgemeine Aktionsplan-Beschreibung',
                'group' => 'labels',
            ],
            'railsky.labels.conditions_for_reinstatement' => [
                'en' => 'Conditions for Reinstatement',
                'de' => 'Bedingungen für Wiedereinsetzung',
                'group' => 'labels',
            ],
            'railsky.labels.action_plan_title' => [
                'en' => 'Action Plan Title',
                'de' => 'Aktionsplan Titel',
                'group' => 'labels',
            ],
            'railsky.labels.no_action_plan' => [
                'en' => 'No action plan created',
                'de' => 'Kein Aktionsplan erstellt',
                'group' => 'labels',
            ],
            'railsky.labels.action_plan_status' => [
                'en' => 'Action Plan Status',
                'de' => 'Aktionsplan Status',
                'group' => 'labels',
            ],
            'railsky.labels.progress' => [
                'en' => 'Progress',
                'de' => 'Fortschritt',
                'group' => 'labels',
            ],
            'railsky.labels.tasks' => [
                'en' => 'Tasks',
                'de' => 'Aufgaben',
                'group' => 'labels',
            ],
            'railsky.labels.deadline' => [
                'en' => 'Deadline',
                'de' => 'Frist',
                'group' => 'labels',
            ],
            'railsky.labels.task' => [
                'en' => 'Task',
                'de' => 'Aufgabe',
                'group' => 'labels',
            ],
            'railsky.labels.type' => [
                'en' => 'Type',
                'de' => 'Typ',
                'group' => 'labels',
            ],
            'railsky.labels.priority' => [
                'en' => 'Priority',
                'de' => 'Priorität',
                'group' => 'labels',
            ],
            'railsky.labels.due_date' => [
                'en' => 'Due Date',
                'de' => 'Fällig am',
                'group' => 'labels',
            ],
            'railsky.labels.due' => [
                'en' => 'Due',
                'de' => 'Fällig',
                'group' => 'labels',
            ],
            'railsky.labels.estimated_hours' => [
                'en' => 'Estimated Hours',
                'de' => 'Geschätzte Stunden',
                'group' => 'labels',
            ],
            'railsky.labels.assigned_to' => [
                'en' => 'Assigned To',
                'de' => 'Zugewiesen an',
                'group' => 'labels',
            ],
            'railsky.labels.supervisor' => [
                'en' => 'Supervisor',
                'de' => 'Supervisor',
                'group' => 'labels',
            ],
            'railsky.labels.requires_approval' => [
                'en' => 'Requires Approval',
                'de' => 'Genehmigung erforderlich',
                'group' => 'labels',
            ],
            'railsky.labels.approval_status' => [
                'en' => 'Approval Status',
                'de' => 'Genehmigungsstatus',
                'group' => 'labels',
            ],
            'railsky.labels.progress_percentage' => [
                'en' => 'Progress (%)',
                'de' => 'Fortschritt (%)',
                'group' => 'labels',
            ],
            'railsky.labels.completion_notes' => [
                'en' => 'Completion Notes',
                'de' => 'Abschlussnotizen',
                'group' => 'labels',
            ],
            'railsky.labels.new_task' => [
                'en' => 'New Task',
                'de' => 'Neue Aufgabe',
                'group' => 'labels',
            ],
            'railsky.labels.action_plan_for_suspension' => [
                'en' => 'Action Plan for Suspension',
                'de' => 'Maßnahmenplan für Sperrung',
                'group' => 'labels',
            ],
            'railsky.labels.document_references' => [
                'en' => 'Document References',
                'de' => 'Dokumentenreferenzen',
                'group' => 'labels',
            ],
            'railsky.labels.title' => [
                'en' => 'Title',
                'de' => 'Titel',
                'group' => 'labels',
            ],
            'railsky.labels.reference' => [
                'en' => 'Reference',
                'de' => 'Referenz',
                'group' => 'labels',
            ],
            'railsky.labels.lifted_at' => [
                'en' => 'Lifted At',
                'de' => 'Aufgehoben am',
                'group' => 'labels',
            ],
            'railsky.labels.lifted_by' => [
                'en' => 'Lifted By',
                'de' => 'Aufgehoben von',
                'group' => 'labels',
            ],
            'railsky.labels.lift_reason' => [
                'en' => 'Lift Reason',
                'de' => 'Grund der Aufhebung',
                'group' => 'labels',
            ],
            'railsky.labels.underlying_incident' => [
                'en' => 'Underlying Incident',
                'de' => 'Zugrundeliegender Vorfall',
                'group' => 'labels',
            ],
            'railsky.labels.from' => [
                'en' => 'From',
                'de' => 'Von',
                'group' => 'labels',
            ],
            'railsky.labels.to' => [
                'en' => 'To',
                'de' => 'Bis',
                'group' => 'labels',
            ],
            'railsky.labels.active_suspensions' => [
                'en' => 'Active Suspensions',
                'de' => 'Aktive Sperrungen',
                'group' => 'labels',
            ],
            'railsky.labels.expired_suspensions' => [
                'en' => 'Expired Suspensions',
                'de' => 'Abgelaufene Sperrungen',
                'group' => 'labels',
            ],
            'railsky.labels.requiring_review' => [
                'en' => 'Requiring Review',
                'de' => 'Überprüfung erforderlich',
                'group' => 'labels',
            ],

            // ==================== OPTIONS ====================
            'railsky.options.action_plan_status.pending' => [
                'en' => 'Pending',
                'de' => 'Ausstehend',
                'group' => 'options',
            ],
            'railsky.options.action_plan_status.in_progress' => [
                'en' => 'In Progress',
                'de' => 'In Bearbeitung',
                'group' => 'options',
            ],
            'railsky.options.action_plan_status.completed' => [
                'en' => 'Completed',
                'de' => 'Abgeschlossen',
                'group' => 'options',
            ],
            'railsky.options.action_plan_status.failed' => [
                'en' => 'Failed',
                'de' => 'Fehlgeschlagen',
                'group' => 'options',
            ],
            'railsky.options.action_plan_status.cancelled' => [
                'en' => 'Cancelled',
                'de' => 'Abgebrochen',
                'group' => 'options',
            ],

            // ==================== HELP TEXTS ====================
            'railsky.help.action_plan_description' => [
                'en' => 'General description of the action plan',
                'de' => 'Allgemeine Beschreibung des Aktionsplans',
                'group' => 'help',
            ],
            'railsky.help.action_plan_details' => [
                'en' => 'Details of the assigned structured action plan',
                'de' => 'Details des zugeordneten strukturierten Aktionsplans',
                'group' => 'help',
            ],
            'railsky.help.action_plan_tasks' => [
                'en' => 'Structured tasks with responsibilities, deadlines and approval workflow',
                'de' => 'Strukturierte Aufgaben mit Verantwortlichkeiten, Fristen und Genehmigungsworkflow',
                'group' => 'help',
            ],

            // ==================== ACTIONS ====================
            'railsky.actions.add_task' => [
                'en' => 'Add Task',
                'de' => 'Aufgabe hinzufügen',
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
