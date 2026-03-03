<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;

class AddCertificateReportTranslations extends Command
{
    protected $signature = 'translations:add-certificate-report';

    protected $description = 'Add translations for AdditionalCertificate and AuthorityReport resources';

    public function handle()
    {
        $this->info('Adding certificate and report translations...');

        $translations = [
            // ==================== ADDITIONAL CERTIFICATE RESOURCE ====================
            'railsky.resources.additional_certificate.navigation_label' => [
                'en' => 'Additional Certificates',
                'de' => 'Zusatzbescheinigungen',
                'group' => 'resources',
            ],
            'railsky.resources.additional_certificate.label' => [
                'en' => 'Additional Certificate',
                'de' => 'Zusatzbescheinigung',
                'group' => 'resources',
            ],
            'railsky.resources.additional_certificate.plural_label' => [
                'en' => 'Additional Certificates',
                'de' => 'Zusatzbescheinigungen',
                'group' => 'resources',
            ],

            // ==================== AUTHORITY REPORT RESOURCE ====================
            'railsky.resources.authority_report.navigation_label' => [
                'en' => 'Authority Reports',
                'de' => 'Behördenmeldungen',
                'group' => 'resources',
            ],
            'railsky.resources.authority_report.label' => [
                'en' => 'Authority Report',
                'de' => 'Behördenmeldung',
                'group' => 'resources',
            ],
            'railsky.resources.authority_report.plural_label' => [
                'en' => 'Authority Reports',
                'de' => 'Behördenmeldungen',
                'group' => 'resources',
            ],

            // ==================== TABS ====================
            'railsky.tabs.basic_data' => [
                'en' => 'Basic Data',
                'de' => 'Stammdaten',
                'group' => 'tabs',
            ],
            'railsky.tabs.class_authorization' => [
                'en' => 'Class Authorization',
                'de' => 'Klassenberechtigung',
                'group' => 'tabs',
            ],
            'railsky.tabs.language_skills' => [
                'en' => 'Language Skills',
                'de' => 'Sprachkenntnisse',
                'group' => 'tabs',
            ],
            'railsky.tabs.additional_information' => [
                'en' => 'Additional Information',
                'de' => 'Zusätzliche Informationen',
                'group' => 'tabs',
            ],

            // ==================== SECTIONS ====================
            'railsky.sections.employee_and_certificate' => [
                'en' => 'Employee & Certificate',
                'de' => 'Mitarbeiter & Bescheinigung',
                'group' => 'sections',
            ],
            'railsky.sections.vehicle_classes' => [
                'en' => 'Vehicle Classes',
                'de' => 'Fahrzeugklassen',
                'group' => 'sections',
            ],
            'railsky.sections.languages' => [
                'en' => 'Languages',
                'de' => 'Sprachen',
                'group' => 'sections',
            ],
            'railsky.sections.further_information' => [
                'en' => 'Further Information',
                'de' => 'Weitere Informationen',
                'group' => 'sections',
            ],
            'railsky.sections.report_details' => [
                'en' => 'Report Details',
                'de' => 'Meldungsdetails',
                'group' => 'sections',
            ],

            // ==================== LABELS ====================
            'railsky.labels.certificate_number' => [
                'en' => 'Certificate Number',
                'de' => 'Bescheinigungsnummer',
                'group' => 'labels',
            ],
            'railsky.labels.issue_date' => [
                'en' => 'Issue Date',
                'de' => 'Ausstellungsdatum',
                'group' => 'labels',
            ],
            'railsky.labels.expiry_date' => [
                'en' => 'Expiry Date',
                'de' => 'Ablaufdatum',
                'group' => 'labels',
            ],
            'railsky.labels.issuing_authority' => [
                'en' => 'Issuing Authority',
                'de' => 'Ausstellende Behörde',
                'group' => 'labels',
            ],
            'railsky.labels.class_a' => [
                'en' => 'Class A',
                'de' => 'Klasse A',
                'group' => 'labels',
            ],
            'railsky.labels.class_b_variant' => [
                'en' => 'Class B Variant',
                'de' => 'Klasse B Variante',
                'group' => 'labels',
            ],
            'railsky.labels.language_skills' => [
                'en' => 'Language Skills',
                'de' => 'Sprachkenntnisse',
                'group' => 'labels',
            ],
            'railsky.labels.additional_information' => [
                'en' => 'Additional Information',
                'de' => 'Zusätzliche Informationen',
                'group' => 'labels',
            ],
            'railsky.labels.restrictions' => [
                'en' => 'Restrictions',
                'de' => 'Einschränkungen',
                'group' => 'labels',
            ],
            'railsky.labels.employee_number' => [
                'en' => 'Employee Number',
                'de' => 'Personalnummer',
                'group' => 'labels',
            ],
            'railsky.labels.classes' => [
                'en' => 'Classes',
                'de' => 'Klassen',
                'group' => 'labels',
            ],
            'railsky.labels.languages' => [
                'en' => 'Languages',
                'de' => 'Sprachen',
                'group' => 'labels',
            ],
            'railsky.labels.valid_until' => [
                'en' => 'Valid Until',
                'de' => 'Gültig bis',
                'group' => 'labels',
            ],
            'railsky.labels.has_class_a' => [
                'en' => 'Has Class A',
                'de' => 'Hat Klasse A',
                'group' => 'labels',
            ],
            'railsky.labels.class_b_type' => [
                'en' => 'Class B Type',
                'de' => 'Klasse B Typ',
                'group' => 'labels',
            ],
            'railsky.labels.report_type' => [
                'en' => 'Report Type',
                'de' => 'Meldungsart',
                'group' => 'labels',
            ],
            'railsky.labels.subject' => [
                'en' => 'Subject',
                'de' => 'Betreff',
                'group' => 'labels',
            ],
            'railsky.labels.message' => [
                'en' => 'Message',
                'de' => 'Nachricht',
                'group' => 'labels',
            ],
            'railsky.labels.sent_at' => [
                'en' => 'Sent At',
                'de' => 'Gesendet am',
                'group' => 'labels',
            ],
            'railsky.labels.reference_id' => [
                'en' => 'Reference ID',
                'de' => 'Referenz-ID',
                'group' => 'labels',
            ],
            'railsky.labels.error_message' => [
                'en' => 'Error Message',
                'de' => 'Fehlermeldung',
                'group' => 'labels',
            ],
            'railsky.labels.sent' => [
                'en' => 'Sent',
                'de' => 'Gesendet',
                'group' => 'labels',
            ],
            'railsky.labels.attempts' => [
                'en' => 'Attempts',
                'de' => 'Versuche',
                'group' => 'labels',
            ],
            'railsky.labels.created_from' => [
                'en' => 'Created From',
                'de' => 'Erstellt ab',
                'group' => 'labels',
            ],
            'railsky.labels.created_until' => [
                'en' => 'Created Until',
                'de' => 'Erstellt bis',
                'group' => 'labels',
            ],
            'railsky.labels.suspended' => [
                'en' => 'Suspended',
                'de' => 'Ausgesetzt',
                'group' => 'labels',
            ],
            'railsky.labels.revoked' => [
                'en' => 'Revoked',
                'de' => 'Widerrufen',
                'group' => 'labels',
            ],
            'railsky.labels.suspension_reason' => [
                'en' => 'Suspension Reason',
                'de' => 'Aussetzungsgrund',
                'group' => 'labels',
            ],
            'railsky.labels.revocation_reason' => [
                'en' => 'Revocation Reason',
                'de' => 'Widerrufsgrund',
                'group' => 'labels',
            ],

            // ==================== OPTIONS ====================
            'railsky.options.report_type.employment_start' => [
                'en' => 'Employment Start',
                'de' => 'Beschäftigungsbeginn',
                'group' => 'options',
            ],
            'railsky.options.report_type.employment_end' => [
                'en' => 'Employment End',
                'de' => 'Beschäftigungsende',
                'group' => 'options',
            ],
            'railsky.options.report_type.competence_check' => [
                'en' => 'Competence Check',
                'de' => 'Kompetenzprüfung',
                'group' => 'options',
            ],
            'railsky.options.report_type.informal' => [
                'en' => 'Informal',
                'de' => 'Formlos',
                'group' => 'options',
            ],
            'railsky.options.report_type.start_short' => [
                'en' => 'Start',
                'de' => 'Beginn',
                'group' => 'options',
            ],
            'railsky.options.report_type.end_short' => [
                'en' => 'End',
                'de' => 'Ende',
                'group' => 'options',
            ],
            'railsky.options.report_type.check_short' => [
                'en' => 'Check',
                'de' => 'Prüfung',
                'group' => 'options',
            ],
            'railsky.options.report_type.correspondence_short' => [
                'en' => 'Correspondence',
                'de' => 'Korrespondenz',
                'group' => 'options',
            ],
            'railsky.options.status.in_progress' => [
                'en' => 'In Progress',
                'de' => 'In Bearbeitung',
                'group' => 'options',
            ],
            'railsky.options.status.draft' => [
                'en' => 'Draft',
                'de' => 'Entwurf',
                'group' => 'options',
            ],
            'railsky.options.status.pending_review' => [
                'en' => 'Pending Review',
                'de' => 'Prüfung ausstehend',
                'group' => 'options',
            ],
            'railsky.options.status.queued' => [
                'en' => 'Queued',
                'de' => 'In Warteschlange',
                'group' => 'options',
            ],
            'railsky.options.status.sent' => [
                'en' => 'Sent',
                'de' => 'Gesendet',
                'group' => 'options',
            ],
            'railsky.options.status.failed' => [
                'en' => 'Failed',
                'de' => 'Fehlgeschlagen',
                'group' => 'options',
            ],
            'railsky.options.status.valid' => [
                'en' => 'Valid',
                'de' => 'Gültig',
                'group' => 'options',
            ],
            'railsky.options.status.expiring' => [
                'en' => 'Expiring',
                'de' => 'Läuft ab',
                'group' => 'options',
            ],
            'railsky.options.status.expired' => [
                'en' => 'Expired',
                'de' => 'Abgelaufen',
                'group' => 'options',
            ],
            'railsky.options.status.suspended' => [
                'en' => 'Suspended',
                'de' => 'Ausgesetzt',
                'group' => 'options',
            ],
            'railsky.options.status.revoked' => [
                'en' => 'Revoked',
                'de' => 'Widerrufen',
                'group' => 'options',
            ],

            // ==================== HELP TEXTS ====================
            'railsky.help.status_change_via_actions' => [
                'en' => 'Status can be changed via actions',
                'de' => 'Status kann über Aktionen geändert werden',
                'group' => 'help',
            ],
            'railsky.help.b_class_selection' => [
                'en' => 'Select B class variant if applicable',
                'de' => 'Wählen Sie ggf. die B-Klassen-Variante',
                'group' => 'help',
            ],
            'railsky.help.select_language_skills' => [
                'en' => 'Select applicable language skills',
                'de' => 'Wählen Sie die zutreffenden Sprachkenntnisse',
                'group' => 'help',
            ],
            'railsky.help.suspension_reason' => [
                'en' => 'Provide a reason for the suspension',
                'de' => 'Geben Sie einen Grund für die Aussetzung an',
                'group' => 'help',
            ],
            'railsky.help.revocation_reason' => [
                'en' => 'Provide a reason for the revocation',
                'de' => 'Geben Sie einen Grund für den Widerruf an',
                'group' => 'help',
            ],
            'railsky.help.notes_appear_on_pdf' => [
                'en' => 'Notes will appear on the PDF document',
                'de' => 'Notizen erscheinen auf dem PDF-Dokument',
                'group' => 'help',
            ],

            // ==================== ACTIONS ====================
            'railsky.actions.preview' => [
                'en' => 'Preview',
                'de' => 'Vorschau',
                'group' => 'actions',
            ],
            'railsky.actions.issue' => [
                'en' => 'Issue',
                'de' => 'Ausstellen',
                'group' => 'actions',
            ],
            'railsky.actions.suspend' => [
                'en' => 'Suspend',
                'de' => 'Aussetzen',
                'group' => 'actions',
            ],
            'railsky.actions.revoke_certificate' => [
                'en' => 'Revoke Certificate',
                'de' => 'Bescheinigung widerrufen',
                'group' => 'actions',
            ],
            'railsky.actions.send' => [
                'en' => 'Send',
                'de' => 'Senden',
                'group' => 'actions',
            ],
            'railsky.actions.pdf_preview' => [
                'en' => 'PDF Preview',
                'de' => 'PDF-Vorschau',
                'group' => 'actions',
            ],
            'railsky.actions.download_pdf' => [
                'en' => 'Download PDF',
                'de' => 'PDF herunterladen',
                'group' => 'actions',
            ],

            // ==================== MODALS ====================
            'railsky.modals.send_report' => [
                'en' => 'Send Report',
                'de' => 'Meldung senden',
                'group' => 'modals',
            ],
            'railsky.modals.send_report_description' => [
                'en' => 'Send report for :employee to :email?',
                'de' => 'Meldung für :employee an :email senden?',
                'group' => 'modals',
            ],

            // ==================== MESSAGES ====================
            'railsky.messages.report_being_sent' => [
                'en' => 'Report is being sent',
                'de' => 'Meldung wird gesendet',
                'group' => 'messages',
            ],
            'railsky.messages.report_queued' => [
                'en' => 'Report has been queued for sending',
                'de' => 'Meldung wurde zur Sendung eingereiht',
                'group' => 'messages',
            ],
            'railsky.messages.send_error' => [
                'en' => 'Send Error',
                'de' => 'Sendefehler',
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
