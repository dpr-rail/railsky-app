<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;

class AddMonitoringEventSchedulingTranslations extends Command
{
    protected $signature = 'translations:add-monitoring-event-scheduling';

    protected $description = 'Add translations for MonitoringEvent resource scheduling fields';

    public function handle()
    {
        $this->info('Adding monitoring event scheduling translations...');

        $translations = [
            // ==================== MONITORING EVENT RESOURCE ====================
            'railsky.resources.monitoring_event.navigation_label' => [
                'en' => 'Monitoring Events',
                'de' => 'Überwachungs-Events',
                'group' => 'resources',
            ],
            'railsky.resources.monitoring_event.label' => [
                'en' => 'Monitoring Event',
                'de' => 'Überwachungs-Event',
                'group' => 'resources',
            ],
            'railsky.resources.monitoring_event.plural_label' => [
                'en' => 'Monitoring Events',
                'de' => 'Überwachungs-Events',
                'group' => 'resources',
            ],

            // ==================== SECTIONS ====================
            'railsky.sections.event_details' => [
                'en' => 'Event Details',
                'de' => 'Event-Details',
                'group' => 'sections',
            ],
            'railsky.sections.timing_configuration' => [
                'en' => 'Timing Configuration',
                'de' => 'Zeitliche Konfiguration',
                'group' => 'sections',
            ],
            'railsky.sections.window_start_configuration' => [
                'en' => 'Time Window Start Configuration (Optional)',
                'de' => 'Zeitfenster-Startkonfiguration (Optional)',
                'group' => 'sections',
            ],
            'railsky.sections.time_window_start_optional' => [
                'en' => 'Time Window Start (Optional)',
                'de' => 'Zeitfenster-Start (Optional)',
                'group' => 'sections',
            ],

            // ==================== LABELS ====================
            'railsky.labels.mandatory' => [
                'en' => 'Mandatory',
                'de' => 'Pflicht',
                'group' => 'labels',
            ],
            'railsky.labels.scheduling_type' => [
                'en' => 'Scheduling Type',
                'de' => 'Planungstyp',
                'group' => 'labels',
            ],
            'railsky.labels.due_date_earliest' => [
                'en' => 'Due Date - Earliest (Days)',
                'de' => 'Fälligkeitsdatum - Frühestens (Tage)',
                'group' => 'labels',
            ],
            'railsky.labels.due_date_latest' => [
                'en' => 'Due Date - Latest (Days)',
                'de' => 'Fälligkeitsdatum - Spätestens (Tage)',
                'group' => 'labels',
            ],
            'railsky.labels.window_start_type' => [
                'en' => 'Window Start Type',
                'de' => 'Zeitfenster-Starttyp',
                'group' => 'labels',
            ],
            'railsky.labels.window_start_days' => [
                'en' => 'Window Start Days',
                'de' => 'Zeitfenster-Starttage',
                'group' => 'labels',
            ],
            'railsky.labels.window_start_month' => [
                'en' => 'Window Start Month',
                'de' => 'Zeitfenster-Startmonat',
                'group' => 'labels',
            ],
            'railsky.labels.window_start_date_type' => [
                'en' => 'Window Start Date Type',
                'de' => 'Zeitfenster-Startdatum Typ',
                'group' => 'labels',
            ],
            'railsky.labels.window_start_day' => [
                'en' => 'Window Start Day',
                'de' => 'Zeitfenster-Starttag',
                'group' => 'labels',
            ],
            'railsky.labels.window_start_weekday' => [
                'en' => 'Window Start Weekday',
                'de' => 'Zeitfenster-Startwochentag',
                'group' => 'labels',
            ],
            'railsky.labels.window_start_week_occurrence' => [
                'en' => 'Window Start Week Occurrence',
                'de' => 'Zeitfenster-Startwochenauftreten',
                'group' => 'labels',
            ],
            'railsky.labels.fixed_month' => [
                'en' => 'Fixed Month',
                'de' => 'Fester Monat',
                'group' => 'labels',
            ],
            'railsky.labels.date_type' => [
                'en' => 'Date Type',
                'de' => 'Datumstyp',
                'group' => 'labels',
            ],
            'railsky.labels.day_of_month' => [
                'en' => 'Day of Month',
                'de' => 'Tag des Monats',
                'group' => 'labels',
            ],
            'railsky.labels.weekday' => [
                'en' => 'Weekday',
                'de' => 'Wochentag',
                'group' => 'labels',
            ],
            'railsky.labels.week_occurrence' => [
                'en' => 'Week Occurrence',
                'de' => 'Wochenauftreten',
                'group' => 'labels',
            ],
            'railsky.labels.recurring_event' => [
                'en' => 'Recurring Event',
                'de' => 'Wiederkehrendes Event',
                'group' => 'labels',
            ],
            'railsky.labels.recurrence_pattern' => [
                'en' => 'Recurrence Pattern',
                'de' => 'Wiederholungsmuster',
                'group' => 'labels',
            ],
            'railsky.labels.max_occurrences' => [
                'en' => 'Maximum Occurrences',
                'de' => 'Maximale Vorkommen',
                'group' => 'labels',
            ],
            'railsky.labels.expected_duration_minutes' => [
                'en' => 'Expected Duration (Minutes)',
                'de' => 'Erwartete Dauer (Minuten)',
                'group' => 'labels',
            ],
            'railsky.labels.allow_early_completion' => [
                'en' => 'Allow Early Completion',
                'de' => 'Vorzeitige Fertigstellung erlauben',
                'group' => 'labels',
            ],
            'railsky.labels.reminder_days_before' => [
                'en' => 'Reminder (Days Before)',
                'de' => 'Erinnerung (Tage vorher)',
                'group' => 'labels',
            ],
            'railsky.labels.required_documentation' => [
                'en' => 'Required Documentation',
                'de' => 'Erforderliche Dokumentation',
                'group' => 'labels',
            ],
            'railsky.labels.document_type' => [
                'en' => 'Document Type',
                'de' => 'Dokumententyp',
                'group' => 'labels',
            ],

            // ==================== OPTIONS - SCHEDULING TYPE ====================
            'railsky.options.scheduling_type.relative' => [
                'en' => 'Relative to monitoring period',
                'de' => 'Relativ zum Überwachungszeitraum',
                'group' => 'options',
            ],
            'railsky.options.scheduling_type.absolute' => [
                'en' => 'Fixed absolute date',
                'de' => 'Festes absolutes Datum',
                'group' => 'options',
            ],
            'railsky.options.scheduling_type.hybrid' => [
                'en' => 'Absolute date with fallback',
                'de' => 'Absolutes Datum mit Fallback',
                'group' => 'options',
            ],

            // ==================== OPTIONS - WINDOW START TYPE ====================
            'railsky.options.window_start_type.relative_days' => [
                'en' => 'Relative to cycle start (days)',
                'de' => 'Relativ zum Zyklusstart (Tage)',
                'group' => 'options',
            ],
            'railsky.options.window_start_type.absolute_date' => [
                'en' => 'Fixed absolute date',
                'de' => 'Festes absolutes Datum',
                'group' => 'options',
            ],

            // ==================== OPTIONS - DATE TYPE ====================
            'railsky.options.date_type.fixed_date' => [
                'en' => 'Fixed date (e.g., 1st of month)',
                'de' => 'Festes Datum (z.B. 1. des Monats)',
                'group' => 'options',
            ],
            'railsky.options.date_type.relative_weekday' => [
                'en' => 'Relative weekday (e.g., 1st Monday)',
                'de' => 'Relativer Wochentag (z.B. 1. Montag)',
                'group' => 'options',
            ],

            // ==================== OPTIONS - MONTHS ====================
            'railsky.options.months.january' => [
                'en' => 'January',
                'de' => 'Januar',
                'group' => 'options',
            ],
            'railsky.options.months.february' => [
                'en' => 'February',
                'de' => 'Februar',
                'group' => 'options',
            ],
            'railsky.options.months.march' => [
                'en' => 'March',
                'de' => 'März',
                'group' => 'options',
            ],
            'railsky.options.months.april' => [
                'en' => 'April',
                'de' => 'April',
                'group' => 'options',
            ],
            'railsky.options.months.may' => [
                'en' => 'May',
                'de' => 'Mai',
                'group' => 'options',
            ],
            'railsky.options.months.june' => [
                'en' => 'June',
                'de' => 'Juni',
                'group' => 'options',
            ],
            'railsky.options.months.july' => [
                'en' => 'July',
                'de' => 'Juli',
                'group' => 'options',
            ],
            'railsky.options.months.august' => [
                'en' => 'August',
                'de' => 'August',
                'group' => 'options',
            ],
            'railsky.options.months.september' => [
                'en' => 'September',
                'de' => 'September',
                'group' => 'options',
            ],
            'railsky.options.months.october' => [
                'en' => 'October',
                'de' => 'Oktober',
                'group' => 'options',
            ],
            'railsky.options.months.november' => [
                'en' => 'November',
                'de' => 'November',
                'group' => 'options',
            ],
            'railsky.options.months.december' => [
                'en' => 'December',
                'de' => 'Dezember',
                'group' => 'options',
            ],

            // ==================== OPTIONS - WEEKDAYS ====================
            'railsky.options.weekdays.monday' => [
                'en' => 'Monday',
                'de' => 'Montag',
                'group' => 'options',
            ],
            'railsky.options.weekdays.tuesday' => [
                'en' => 'Tuesday',
                'de' => 'Dienstag',
                'group' => 'options',
            ],
            'railsky.options.weekdays.wednesday' => [
                'en' => 'Wednesday',
                'de' => 'Mittwoch',
                'group' => 'options',
            ],
            'railsky.options.weekdays.thursday' => [
                'en' => 'Thursday',
                'de' => 'Donnerstag',
                'group' => 'options',
            ],
            'railsky.options.weekdays.friday' => [
                'en' => 'Friday',
                'de' => 'Freitag',
                'group' => 'options',
            ],
            'railsky.options.weekdays.saturday' => [
                'en' => 'Saturday',
                'de' => 'Samstag',
                'group' => 'options',
            ],
            'railsky.options.weekdays.sunday' => [
                'en' => 'Sunday',
                'de' => 'Sonntag',
                'group' => 'options',
            ],

            // ==================== OPTIONS - WEEK OCCURRENCE ====================
            'railsky.options.week_occurrence.first' => [
                'en' => '1st occurrence',
                'de' => '1. Vorkommen',
                'group' => 'options',
            ],
            'railsky.options.week_occurrence.second' => [
                'en' => '2nd occurrence',
                'de' => '2. Vorkommen',
                'group' => 'options',
            ],
            'railsky.options.week_occurrence.third' => [
                'en' => '3rd occurrence',
                'de' => '3. Vorkommen',
                'group' => 'options',
            ],
            'railsky.options.week_occurrence.fourth' => [
                'en' => '4th occurrence',
                'de' => '4. Vorkommen',
                'group' => 'options',
            ],
            'railsky.options.week_occurrence.last' => [
                'en' => 'Last occurrence',
                'de' => 'Letztes Vorkommen',
                'group' => 'options',
            ],

            // ==================== OPTIONS - RECURRENCE PATTERN ====================
            'railsky.options.recurrence_pattern.yearly' => [
                'en' => 'Yearly (same date/weekday each year)',
                'de' => 'Jährlich (gleiches Datum/Wochentag jedes Jahr)',
                'group' => 'options',
            ],
            'railsky.options.recurrence_pattern.monthly' => [
                'en' => 'Monthly (same date/weekday each month)',
                'de' => 'Monatlich (gleiches Datum/Wochentag jeden Monat)',
                'group' => 'options',
            ],
            'railsky.options.recurrence_pattern.custom' => [
                'en' => 'Custom interval',
                'de' => 'Benutzerdefiniertes Intervall',
                'group' => 'options',
            ],

            // ==================== HELP TEXTS ====================
            'railsky.help.timing_configuration_description' => [
                'en' => 'Define when this event should be scheduled within the monitoring period',
                'de' => 'Legen Sie fest, wann dieses Event innerhalb des Überwachungszeitraums geplant werden soll',
                'group' => 'help',
            ],
            'railsky.help.window_start_configuration' => [
                'en' => 'Define when the time window starts for this relative event. If not defined, uses earliest due date (due_after_days).',
                'de' => 'Legen Sie fest, wann das Zeitfenster für dieses relative Event beginnt. Falls nicht definiert, wird das früheste Fälligkeitsdatum verwendet.',
                'group' => 'help',
            ],
            'railsky.help.time_window_start_description' => [
                'en' => 'Define when the time window starts for this absolute event. If not defined, defaults to due date or relative timing.',
                'de' => 'Legen Sie fest, wann das Zeitfenster für dieses absolute Event beginnt. Falls nicht definiert, wird das Fälligkeitsdatum oder die relative Zeitplanung verwendet.',
                'group' => 'help',
            ],
            'railsky.help.day_of_month' => [
                'en' => 'Day of the month (1-31)',
                'de' => 'Tag des Monats (1-31)',
                'group' => 'help',
            ],
            'railsky.help.days_after_cycle_start' => [
                'en' => 'Number of days after cycle start',
                'de' => 'Anzahl Tage nach Zyklusstart',
                'group' => 'help',
            ],
            'railsky.help.event_due_earliest' => [
                'en' => 'Earliest date when the event can be completed (days after start)',
                'de' => 'Frühestes Datum, an dem das Event abgeschlossen werden kann (Tage nach Start)',
                'group' => 'help',
            ],
            'railsky.help.event_completion_deadline' => [
                'en' => 'Latest date for event completion (days before end)',
                'de' => 'Spätestes Datum für Event-Abschluss (Tage vor Ende)',
                'group' => 'help',
            ],
            'railsky.help.create_multiple_occurrences' => [
                'en' => 'Create multiple occurrences of this event within the monitoring period',
                'de' => 'Mehrere Vorkommen dieses Events innerhalb des Überwachungszeitraums erstellen',
                'group' => 'help',
            ],
            'railsky.help.limit_occurrences' => [
                'en' => 'Limit the number of occurrences (leave empty for unlimited)',
                'de' => 'Anzahl der Vorkommen begrenzen (leer lassen für unbegrenzt)',
                'group' => 'help',
            ],
            'railsky.help.expected_duration' => [
                'en' => 'Expected duration for completing this event',
                'de' => 'Erwartete Dauer für den Abschluss dieses Events',
                'group' => 'help',
            ],
            'railsky.help.early_completion_allowed' => [
                'en' => 'Allow this event to be completed before the scheduled time window',
                'de' => 'Erlauben, dass dieses Event vor dem geplanten Zeitfenster abgeschlossen wird',
                'group' => 'help',
            ],
            'railsky.help.reminder_days_before' => [
                'en' => 'Send reminder notification this many days before the event is due',
                'de' => 'Erinnerungsbenachrichtigung so viele Tage vor Fälligkeit senden',
                'group' => 'help',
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
