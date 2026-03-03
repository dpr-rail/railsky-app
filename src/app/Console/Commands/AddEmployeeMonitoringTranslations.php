<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;

class AddEmployeeMonitoringTranslations extends Command
{
    protected $signature = 'translations:add-employee-monitoring';

    protected $description = 'Add translations for EmployeeMonitoring resource';

    public function handle()
    {
        $this->info('Adding employee monitoring translations...');

        $translations = [
            // ==================== EMPLOYEE MONITORING RESOURCE ====================
            'railsky.resources.employee_monitoring.navigation_label' => [
                'en' => 'Employee Monitorings',
                'de' => 'Mitarbeiter-Überwachungen',
                'group' => 'resources',
            ],
            'railsky.resources.employee_monitoring.label' => [
                'en' => 'Employee Monitoring',
                'de' => 'Mitarbeiter-Überwachung',
                'group' => 'resources',
            ],
            'railsky.resources.employee_monitoring.plural_label' => [
                'en' => 'Employee Monitorings',
                'de' => 'Mitarbeiter-Überwachungen',
                'group' => 'resources',
            ],

            // ==================== SECTIONS ====================
            'railsky.sections.cycle_assignment' => [
                'en' => 'Cycle Assignment',
                'de' => 'Zyklus-Zuordnung',
                'group' => 'sections',
            ],

            // ==================== LABELS ====================
            'railsky.labels.monitoring_cycle' => [
                'en' => 'Monitoring Cycle',
                'de' => 'Überwachungszyklus',
                'group' => 'labels',
            ],
            'railsky.labels.end_date_auto_calculated' => [
                'en' => 'End Date (auto-calculated)',
                'de' => 'Enddatum (automatisch berechnet)',
                'group' => 'labels',
            ],
            'railsky.labels.tip' => [
                'en' => 'Tip',
                'de' => 'Tipp',
                'group' => 'labels',
            ],
            'railsky.labels.notice' => [
                'en' => 'Notice',
                'de' => 'Hinweis',
                'group' => 'labels',
            ],
            'railsky.labels.planned_events' => [
                'en' => 'Planned Events',
                'de' => 'Geplante Events',
                'group' => 'labels',
            ],
            'railsky.labels.event' => [
                'en' => 'Event',
                'de' => 'Event',
                'group' => 'labels',
            ],
            'railsky.labels.time_window' => [
                'en' => 'Time Window',
                'de' => 'Zeitfenster',
                'group' => 'labels',
            ],
            'railsky.labels.unknown' => [
                'en' => 'Unknown',
                'de' => 'Unbekannt',
                'group' => 'labels',
            ],
            'railsky.labels.employee_number' => [
                'en' => 'Employee No.',
                'de' => 'Mitarbeiter Nr.',
                'group' => 'labels',
            ],
            'railsky.labels.cycle' => [
                'en' => 'Cycle',
                'de' => 'Zyklus',
                'group' => 'labels',
            ],
            'railsky.labels.cycle_duration' => [
                'en' => 'Cycle Duration',
                'de' => 'Zyklus-Dauer',
                'group' => 'labels',
            ],
            'railsky.labels.months' => [
                'en' => 'Months',
                'de' => 'Monate',
                'group' => 'labels',
            ],
            'railsky.labels.score' => [
                'en' => 'Score',
                'de' => 'Bewertung',
                'group' => 'labels',
            ],
            'railsky.labels.monitoring_type' => [
                'en' => 'Monitoring Type',
                'de' => 'Überwachungstyp',
                'group' => 'labels',
            ],
            'railsky.labels.overdue' => [
                'en' => 'Overdue',
                'de' => 'Überfällig',
                'group' => 'labels',
            ],
            'railsky.labels.day' => [
                'en' => 'Day',
                'de' => 'Tag',
                'group' => 'labels',
            ],
            'railsky.labels.days' => [
                'en' => 'Days',
                'de' => 'Tage',
                'group' => 'labels',
            ],
            'railsky.labels.immediately' => [
                'en' => 'immediately',
                'de' => 'sofort',
                'group' => 'labels',
            ],
            'railsky.labels.until' => [
                'en' => 'until',
                'de' => 'bis',
                'group' => 'labels',
            ],
            'railsky.labels.until_end' => [
                'en' => 'until end',
                'de' => 'bis Ende',
                'group' => 'labels',
            ],
            'railsky.labels.days_before_end' => [
                'en' => 'days before end',
                'de' => 'Tage vor Ende',
                'group' => 'labels',
            ],

            // ==================== OPTIONS - MONITORING STATUS ====================
            'railsky.options.monitoring_status.pending' => [
                'en' => 'Pending',
                'de' => 'Ausstehend',
                'group' => 'options',
            ],
            'railsky.options.monitoring_status.active' => [
                'en' => 'Active',
                'de' => 'Aktiv',
                'group' => 'options',
            ],
            'railsky.options.monitoring_status.completed' => [
                'en' => 'Completed',
                'de' => 'Abgeschlossen',
                'group' => 'options',
            ],
            'railsky.options.monitoring_status.cancelled' => [
                'en' => 'Cancelled',
                'de' => 'Storniert',
                'group' => 'options',
            ],

            // ==================== OPTIONS - MONITORING TYPE ====================
            'railsky.options.monitoring_type.performance' => [
                'en' => 'Performance Evaluation',
                'de' => 'Leistungsbeurteilung',
                'group' => 'options',
            ],
            'railsky.options.monitoring_type.safety' => [
                'en' => 'Safety Monitoring',
                'de' => 'Sicherheitsüberwachung',
                'group' => 'options',
            ],
            'railsky.options.monitoring_type.competency' => [
                'en' => 'Competency Assessment',
                'de' => 'Kompetenzprüfung',
                'group' => 'options',
            ],
            'railsky.options.monitoring_type.behavioral' => [
                'en' => 'Behavioral Assessment',
                'de' => 'Verhaltensbeurteilung',
                'group' => 'options',
            ],
            'railsky.options.monitoring_type.training' => [
                'en' => 'Training Progress',
                'de' => 'Ausbildungsfortschritt',
                'group' => 'options',
            ],
            'railsky.options.monitoring_type.medical' => [
                'en' => 'Medical Monitoring',
                'de' => 'Medizinische Überwachung',
                'group' => 'options',
            ],

            // ==================== OPTIONS - EVENT STATUS ====================
            'railsky.options.event_status.planned' => [
                'en' => 'Planned',
                'de' => 'Geplant',
                'group' => 'options',
            ],
            'railsky.options.event_status.scheduled' => [
                'en' => 'Scheduled',
                'de' => 'Geplant',
                'group' => 'options',
            ],
            'railsky.options.event_status.pending_review' => [
                'en' => 'Pending Review',
                'de' => 'Prüfung ausstehend',
                'group' => 'options',
            ],

            // ==================== HELP TEXTS ====================
            'railsky.help.cycle_assignment_description' => [
                'en' => 'Assign a monitoring cycle to an employee. Events will be displayed automatically.',
                'de' => 'Weisen Sie einem Mitarbeiter einen Überwachungszyklus zu. Die Events werden automatisch angezeigt.',
                'group' => 'help',
            ],
            'railsky.help.auto_calculated_end_date' => [
                'en' => 'End date is calculated automatically based on cycle duration',
                'de' => 'Enddatum wird automatisch basierend auf der Zyklusdauer berechnet',
                'group' => 'help',
            ],

            // ==================== MESSAGES ====================
            'railsky.messages.select_monitoring_cycle_preview' => [
                'en' => 'Select a monitoring cycle to see a preview of the automatically created events.',
                'de' => 'Wählen Sie einen Überwachungszyklus aus, um eine Vorschau der automatisch erstellten Events zu sehen.',
                'group' => 'messages',
            ],
            'railsky.messages.monitoring_cycle_not_found' => [
                'en' => 'Monitoring cycle not found.',
                'de' => 'Überwachungszyklus nicht gefunden.',
                'group' => 'messages',
            ],
            'railsky.messages.no_events_in_cycle' => [
                'en' => 'No events are assigned to this monitoring cycle yet.',
                'de' => 'Diesem Überwachungszyklus sind noch keine Events zugeordnet.',
                'group' => 'messages',
            ],

            // ==================== ACTIONS ====================
            'railsky.actions.manage_events' => [
                'en' => 'Manage Events',
                'de' => 'Events verwalten',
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
