<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;

class AddMoreTranslations extends Command
{
    protected $signature = 'translations:add-more';

    protected $description = 'Add more translations for Filament components';

    public function handle()
    {
        $this->info('Adding more translations...');

        $translations = [
            // ==================== TABS ====================
            'railsky.tabs.basic_settings' => [
                'en' => 'Basic Settings',
                'de' => 'Grundeinstellungen',
                'group' => 'tabs',
            ],
            'railsky.tabs.colors' => [
                'en' => 'Colors',
                'de' => 'Farben',
                'group' => 'tabs',
            ],
            'railsky.tabs.logos_assets' => [
                'en' => 'Logos & Assets',
                'de' => 'Logos & Assets',
                'group' => 'tabs',
            ],
            'railsky.tabs.custom_css' => [
                'en' => 'Custom CSS',
                'de' => 'Custom CSS',
                'group' => 'tabs',
            ],
            'railsky.tabs.general' => [
                'en' => 'General',
                'de' => 'Allgemein',
                'group' => 'tabs',
            ],
            'railsky.tabs.timing' => [
                'en' => 'Timing',
                'de' => 'Zeitplanung',
                'group' => 'tabs',
            ],
            'railsky.tabs.criteria' => [
                'en' => 'Criteria',
                'de' => 'Kriterien',
                'group' => 'tabs',
            ],
            'railsky.tabs.visibility' => [
                'en' => 'Visibility',
                'de' => 'Sichtbarkeit',
                'group' => 'tabs',
            ],

            // ==================== SECTIONS ====================
            'railsky.sections.theme_details' => [
                'en' => 'Theme Details',
                'de' => 'Theme Details',
                'group' => 'sections',
            ],
            'railsky.sections.main_colors' => [
                'en' => 'Main Colors',
                'de' => 'Hauptfarben',
                'group' => 'sections',
            ],
            'railsky.sections.background_colors' => [
                'en' => 'Background Colors',
                'de' => 'Hintergrundfarben',
                'group' => 'sections',
            ],
            'railsky.sections.logos' => [
                'en' => 'Logos',
                'de' => 'Logos',
                'group' => 'sections',
            ],
            'railsky.sections.advanced_customization' => [
                'en' => 'Advanced Customization',
                'de' => 'Erweiterte Anpassungen',
                'group' => 'sections',
            ],
            'railsky.sections.event_details' => [
                'en' => 'Event Details',
                'de' => 'Ereignisdetails',
                'group' => 'sections',
            ],
            'railsky.sections.timing_settings' => [
                'en' => 'Timing Settings',
                'de' => 'Zeiteinstellungen',
                'group' => 'sections',
            ],
            'railsky.sections.additional_settings' => [
                'en' => 'Additional Settings',
                'de' => 'Zusätzliche Einstellungen',
                'group' => 'sections',
            ],
            'railsky.sections.absolute_timing' => [
                'en' => 'Absolute Timing',
                'de' => 'Absolute Zeitplanung',
                'group' => 'sections',
            ],
            'railsky.sections.relative_timing' => [
                'en' => 'Relative Timing',
                'de' => 'Relative Zeitplanung',
                'group' => 'sections',
            ],
            'railsky.sections.repetition' => [
                'en' => 'Repetition',
                'de' => 'Wiederholung',
                'group' => 'sections',
            ],

            // ==================== LABELS ====================
            'railsky.labels.default_theme' => [
                'en' => 'Default Theme',
                'de' => 'Standard-Theme',
                'group' => 'labels',
            ],
            'railsky.labels.default' => [
                'en' => 'Default',
                'de' => 'Standard',
                'group' => 'labels',
            ],
            'railsky.labels.logo' => [
                'en' => 'Logo',
                'de' => 'Logo',
                'group' => 'labels',
            ],
            'railsky.labels.favicon' => [
                'en' => 'Favicon',
                'de' => 'Favicon',
                'group' => 'labels',
            ],
            'railsky.labels.timing_type' => [
                'en' => 'Timing Type',
                'de' => 'Zeittyp',
                'group' => 'labels',
            ],
            'railsky.labels.due_after_days' => [
                'en' => 'Due After (Days)',
                'de' => 'Fällig nach (Tage)',
                'group' => 'labels',
            ],
            'railsky.labels.deadline_before_end_days' => [
                'en' => 'Deadline Before End (Days)',
                'de' => 'Frist vor Ende (Tage)',
                'group' => 'labels',
            ],
            'railsky.labels.fixed_month' => [
                'en' => 'Fixed Month',
                'de' => 'Fester Monat',
                'group' => 'labels',
            ],
            'railsky.labels.fixed_day' => [
                'en' => 'Fixed Day',
                'de' => 'Fester Tag',
                'group' => 'labels',
            ],
            'railsky.labels.is_recurring' => [
                'en' => 'Is Recurring',
                'de' => 'Wiederkehrend',
                'group' => 'labels',
            ],
            'railsky.labels.max_occurrences' => [
                'en' => 'Max Occurrences',
                'de' => 'Max. Vorkommen',
                'group' => 'labels',
            ],
            'railsky.labels.expected_duration' => [
                'en' => 'Expected Duration',
                'de' => 'Erwartete Dauer',
                'group' => 'labels',
            ],
            'railsky.labels.allow_early_completion' => [
                'en' => 'Allow Early Completion',
                'de' => 'Frühzeitige Fertigstellung erlaubt',
                'group' => 'labels',
            ],
            'railsky.labels.reminder_days_before' => [
                'en' => 'Reminder Days Before',
                'de' => 'Erinnerung Tage vorher',
                'group' => 'labels',
            ],
            'railsky.labels.instructions' => [
                'en' => 'Instructions',
                'de' => 'Anweisungen',
                'group' => 'labels',
            ],
            'railsky.labels.criterion_name' => [
                'en' => 'Criterion Name',
                'de' => 'Kriterienname',
                'group' => 'labels',
            ],
            'railsky.labels.criterion_type' => [
                'en' => 'Criterion Type',
                'de' => 'Kriterientyp',
                'group' => 'labels',
            ],
            'railsky.labels.is_required' => [
                'en' => 'Is Required',
                'de' => 'Erforderlich',
                'group' => 'labels',
            ],
            'railsky.labels.options' => [
                'en' => 'Options',
                'de' => 'Optionen',
                'group' => 'labels',
            ],
            'railsky.labels.min_value' => [
                'en' => 'Min Value',
                'de' => 'Min. Wert',
                'group' => 'labels',
            ],
            'railsky.labels.max_value' => [
                'en' => 'Max Value',
                'de' => 'Max. Wert',
                'group' => 'labels',
            ],

            // ==================== OPTIONS ====================
            'railsky.options.timing_type.relative' => [
                'en' => 'Relative',
                'de' => 'Relativ',
                'group' => 'options',
            ],
            'railsky.options.timing_type.absolute' => [
                'en' => 'Absolute',
                'de' => 'Absolut',
                'group' => 'options',
            ],
            'railsky.options.criterion_type.boolean' => [
                'en' => 'Yes/No',
                'de' => 'Ja/Nein',
                'group' => 'options',
            ],
            'railsky.options.criterion_type.text' => [
                'en' => 'Text',
                'de' => 'Text',
                'group' => 'options',
            ],
            'railsky.options.criterion_type.number' => [
                'en' => 'Number',
                'de' => 'Zahl',
                'group' => 'options',
            ],
            'railsky.options.criterion_type.select' => [
                'en' => 'Selection',
                'de' => 'Auswahl',
                'group' => 'options',
            ],
            'railsky.options.criterion_type.rating' => [
                'en' => 'Rating',
                'de' => 'Bewertung',
                'group' => 'options',
            ],

            // ==================== MONTHS ====================
            'railsky.options.month.1' => [
                'en' => 'January',
                'de' => 'Januar',
                'group' => 'options',
            ],
            'railsky.options.month.2' => [
                'en' => 'February',
                'de' => 'Februar',
                'group' => 'options',
            ],
            'railsky.options.month.3' => [
                'en' => 'March',
                'de' => 'März',
                'group' => 'options',
            ],
            'railsky.options.month.4' => [
                'en' => 'April',
                'de' => 'April',
                'group' => 'options',
            ],
            'railsky.options.month.5' => [
                'en' => 'May',
                'de' => 'Mai',
                'group' => 'options',
            ],
            'railsky.options.month.6' => [
                'en' => 'June',
                'de' => 'Juni',
                'group' => 'options',
            ],
            'railsky.options.month.7' => [
                'en' => 'July',
                'de' => 'Juli',
                'group' => 'options',
            ],
            'railsky.options.month.8' => [
                'en' => 'August',
                'de' => 'August',
                'group' => 'options',
            ],
            'railsky.options.month.9' => [
                'en' => 'September',
                'de' => 'September',
                'group' => 'options',
            ],
            'railsky.options.month.10' => [
                'en' => 'October',
                'de' => 'Oktober',
                'group' => 'options',
            ],
            'railsky.options.month.11' => [
                'en' => 'November',
                'de' => 'November',
                'group' => 'options',
            ],
            'railsky.options.month.12' => [
                'en' => 'December',
                'de' => 'Dezember',
                'group' => 'options',
            ],

            // ==================== PENDING APPROVALS WIDGET ====================
            'railsky.widgets.pending_approvals.employee_number' => [
                'en' => 'Employee Number',
                'de' => 'Personalnummer',
                'group' => 'widgets',
            ],
            'railsky.widgets.pending_approvals.employee' => [
                'en' => 'Employee',
                'de' => 'Mitarbeiter',
                'group' => 'widgets',
            ],
            'railsky.widgets.pending_approvals.type' => [
                'en' => 'Type',
                'de' => 'Typ',
                'group' => 'widgets',
            ],
            'railsky.widgets.pending_approvals.description' => [
                'en' => 'Description',
                'de' => 'Beschreibung',
                'group' => 'widgets',
            ],
            'railsky.widgets.pending_approvals.days' => [
                'en' => 'Days',
                'de' => 'Tage',
                'group' => 'widgets',
            ],
            'railsky.widgets.pending_approvals.submitted' => [
                'en' => 'Submitted',
                'de' => 'Eingereicht',
                'group' => 'widgets',
            ],
            'railsky.widgets.pending_approvals.approve' => [
                'en' => 'Approve',
                'de' => 'Genehmigen',
                'group' => 'widgets',
            ],
            'railsky.widgets.pending_approvals.reject' => [
                'en' => 'Reject',
                'de' => 'Ablehnen',
                'group' => 'widgets',
            ],
            'railsky.widgets.pending_approvals.rejection_reason' => [
                'en' => 'Rejection Reason',
                'de' => 'Ablehnungsgrund',
                'group' => 'widgets',
            ],

            // ==================== SYSTEM SETTINGS ====================
            'railsky.system_settings.stripe' => [
                'en' => 'Stripe',
                'de' => 'Stripe',
                'group' => 'system',
            ],
            'railsky.system_settings.payment' => [
                'en' => 'Payment',
                'de' => 'Zahlung',
                'group' => 'system',
            ],
            'railsky.system_settings.invoices' => [
                'en' => 'Invoices',
                'de' => 'Rechnungen',
                'group' => 'system',
            ],
            'railsky.system_settings.tax' => [
                'en' => 'Tax',
                'de' => 'Steuern',
                'group' => 'system',
            ],
            'railsky.system_settings.email' => [
                'en' => 'Email',
                'de' => 'E-Mail',
                'group' => 'system',
            ],
            'railsky.system_settings.grace_period' => [
                'en' => 'Grace Period',
                'de' => 'Karenzzeit',
                'group' => 'system',
            ],

            // ==================== SUBSCRIPTION STATUSES ====================
            'railsky.options.subscription_status.active' => [
                'en' => 'Active',
                'de' => 'Aktiv',
                'group' => 'options',
            ],
            'railsky.options.subscription_status.trial' => [
                'en' => 'Trial',
                'de' => 'Testversion',
                'group' => 'options',
            ],
            'railsky.options.subscription_status.expired' => [
                'en' => 'Expired',
                'de' => 'Abgelaufen',
                'group' => 'options',
            ],
            'railsky.options.subscription_status.cancelled' => [
                'en' => 'Cancelled',
                'de' => 'Gekündigt',
                'group' => 'options',
            ],
            'railsky.options.subscription_status.read_only' => [
                'en' => 'Read-Only',
                'de' => 'Nur Lesen',
                'group' => 'options',
            ],
            'railsky.options.subscription_status.deactivated' => [
                'en' => 'Deactivated',
                'de' => 'Deaktiviert',
                'group' => 'options',
            ],

            // ==================== INVOICE STATUSES ====================
            'railsky.options.invoice_status.draft' => [
                'en' => 'Draft',
                'de' => 'Entwurf',
                'group' => 'options',
            ],
            'railsky.options.invoice_status.sent' => [
                'en' => 'Sent',
                'de' => 'Gesendet',
                'group' => 'options',
            ],
            'railsky.options.invoice_status.paid' => [
                'en' => 'Paid',
                'de' => 'Bezahlt',
                'group' => 'options',
            ],
            'railsky.options.invoice_status.overdue' => [
                'en' => 'Overdue',
                'de' => 'Überfällig',
                'group' => 'options',
            ],
            'railsky.options.invoice_status.cancelled' => [
                'en' => 'Cancelled',
                'de' => 'Storniert',
                'group' => 'options',
            ],

            // ==================== BILLABLE ITEMS ====================
            'railsky.billable_items.module' => [
                'en' => 'Module',
                'de' => 'Modul',
                'group' => 'billing',
            ],
            'railsky.billable_items.feature' => [
                'en' => 'Feature',
                'de' => 'Funktion',
                'group' => 'billing',
            ],
            'railsky.billable_items.operating_unit' => [
                'en' => 'Operating Unit',
                'de' => 'Betriebseinheit',
                'group' => 'billing',
            ],

            // ==================== ADDITIONAL RESOURCES ====================
            'railsky.resources.billable_item.navigation_label' => [
                'en' => 'Billable Items',
                'de' => 'Abrechnungsposten',
                'group' => 'navigation',
            ],
            'railsky.resources.billable_item.label' => [
                'en' => 'Billable Item',
                'de' => 'Abrechnungsposten',
                'group' => 'resources',
            ],
            'railsky.resources.billable_item.plural_label' => [
                'en' => 'Billable Items',
                'de' => 'Abrechnungsposten',
                'group' => 'resources',
            ],
            'railsky.resources.subscription_item.navigation_label' => [
                'en' => 'Subscriptions',
                'de' => 'Abonnements',
                'group' => 'navigation',
            ],
            'railsky.resources.subscription_item.label' => [
                'en' => 'Subscription',
                'de' => 'Abonnement',
                'group' => 'resources',
            ],
            'railsky.resources.subscription_item.plural_label' => [
                'en' => 'Subscriptions',
                'de' => 'Abonnements',
                'group' => 'resources',
            ],
            'railsky.resources.price_change.navigation_label' => [
                'en' => 'Price Changes',
                'de' => 'Preisänderungen',
                'group' => 'navigation',
            ],
            'railsky.resources.price_change.label' => [
                'en' => 'Price Change',
                'de' => 'Preisänderung',
                'group' => 'resources',
            ],
            'railsky.resources.price_change.plural_label' => [
                'en' => 'Price Changes',
                'de' => 'Preisänderungen',
                'group' => 'resources',
            ],
            'railsky.resources.invoice.navigation_label' => [
                'en' => 'Invoices',
                'de' => 'Rechnungen',
                'group' => 'navigation',
            ],
            'railsky.resources.invoice.label' => [
                'en' => 'Invoice',
                'de' => 'Rechnung',
                'group' => 'resources',
            ],
            'railsky.resources.invoice.plural_label' => [
                'en' => 'Invoices',
                'de' => 'Rechnungen',
                'group' => 'resources',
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
