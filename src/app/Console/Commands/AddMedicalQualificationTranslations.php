<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;

class AddMedicalQualificationTranslations extends Command
{
    protected $signature = 'translations:add-medical-qualification';

    protected $description = 'Add translations for MedicalExamination and QualificationType resources';

    public function handle()
    {
        $this->info('Adding medical examination and qualification type translations...');

        $translations = [
            // ==================== MEDICAL EXAMINATION RESOURCE ====================
            'railsky.resources.medical_examination.navigation_label' => [
                'en' => 'Medical Examinations',
                'de' => 'Medizinische Untersuchungen',
                'group' => 'resources',
            ],
            'railsky.resources.medical_examination.label' => [
                'en' => 'Medical Examination',
                'de' => 'Medizinische Untersuchung',
                'group' => 'resources',
            ],
            'railsky.resources.medical_examination.plural_label' => [
                'en' => 'Medical Examinations',
                'de' => 'Medizinische Untersuchungen',
                'group' => 'resources',
            ],

            // ==================== QUALIFICATION TYPE RESOURCE ====================
            'railsky.resources.qualification_type.navigation_label' => [
                'en' => 'Qualification Types',
                'de' => 'Qualifikationstypen',
                'group' => 'resources',
            ],
            'railsky.resources.qualification_type.label' => [
                'en' => 'Qualification Type',
                'de' => 'Qualifikationstyp',
                'group' => 'resources',
            ],
            'railsky.resources.qualification_type.plural_label' => [
                'en' => 'Qualification Types',
                'de' => 'Qualifikationstypen',
                'group' => 'resources',
            ],

            // ==================== SECTIONS ====================
            'railsky.sections.categorization' => [
                'en' => 'Categorization',
                'de' => 'Kategorisierung',
                'group' => 'sections',
            ],
            'railsky.sections.validity_and_requirements' => [
                'en' => 'Validity and Requirements',
                'de' => 'Gültigkeit und Anforderungen',
                'group' => 'sections',
            ],
            'railsky.sections.examination_details' => [
                'en' => 'Examination Details',
                'de' => 'Untersuchungsdetails',
                'group' => 'sections',
            ],
            'railsky.sections.result_and_follow_up' => [
                'en' => 'Result and Follow-up',
                'de' => 'Ergebnis und Nachuntersuchung',
                'group' => 'sections',
            ],

            // ==================== LABELS ====================
            'railsky.labels.name_english' => [
                'en' => 'Name (English)',
                'de' => 'Name (Englisch)',
                'group' => 'labels',
            ],
            'railsky.labels.name_german' => [
                'en' => 'Name (German)',
                'de' => 'Name (Deutsch)',
                'group' => 'labels',
            ],
            'railsky.labels.additional_certificate_section' => [
                'en' => 'Additional Certificate Section',
                'de' => 'Zusatzbescheinigungsabschnitt',
                'group' => 'labels',
            ],
            'railsky.labels.validity_months' => [
                'en' => 'Validity (Months)',
                'de' => 'Gültigkeit (Monate)',
                'group' => 'labels',
            ],
            'railsky.labels.validity_months_short' => [
                'en' => 'Validity',
                'de' => 'Gültigkeit',
                'group' => 'labels',
            ],
            'railsky.labels.requires_medical' => [
                'en' => 'Requires Medical',
                'de' => 'Erfordert Medizinisch',
                'group' => 'labels',
            ],
            'railsky.labels.requires_exam' => [
                'en' => 'Requires Exam',
                'de' => 'Erfordert Prüfung',
                'group' => 'labels',
            ],
            'railsky.labels.section' => [
                'en' => 'Section',
                'de' => 'Abschnitt',
                'group' => 'labels',
            ],
            'railsky.labels.examination_type' => [
                'en' => 'Examination Type',
                'de' => 'Untersuchungstyp',
                'group' => 'labels',
            ],
            'railsky.labels.examination_date' => [
                'en' => 'Examination Date',
                'de' => 'Untersuchungsdatum',
                'group' => 'labels',
            ],
            'railsky.labels.valid_until' => [
                'en' => 'Valid Until',
                'de' => 'Gültig bis',
                'group' => 'labels',
            ],
            'railsky.labels.examiner' => [
                'en' => 'Examiner',
                'de' => 'Untersucher',
                'group' => 'labels',
            ],
            'railsky.labels.examining_institution' => [
                'en' => 'Examining Institution',
                'de' => 'Untersuchende Einrichtung',
                'group' => 'labels',
            ],
            'railsky.labels.result' => [
                'en' => 'Result',
                'de' => 'Ergebnis',
                'group' => 'labels',
            ],
            'railsky.labels.next_examination_date' => [
                'en' => 'Next Examination Date',
                'de' => 'Nächstes Untersuchungsdatum',
                'group' => 'labels',
            ],
            'railsky.labels.restrictions' => [
                'en' => 'Restrictions',
                'de' => 'Einschränkungen',
                'group' => 'labels',
            ],
            'railsky.labels.examination' => [
                'en' => 'Examination',
                'de' => 'Untersuchung',
                'group' => 'labels',
            ],
            'railsky.labels.valid' => [
                'en' => 'Valid',
                'de' => 'Gültig',
                'group' => 'labels',
            ],
            'railsky.labels.expiring_soon' => [
                'en' => 'Expiring Soon',
                'de' => 'Läuft bald ab',
                'group' => 'labels',
            ],
            'railsky.labels.expired' => [
                'en' => 'Expired',
                'de' => 'Abgelaufen',
                'group' => 'labels',
            ],

            // ==================== OPTIONS ====================
            'railsky.options.examination_result.fit' => [
                'en' => 'Fit',
                'de' => 'Tauglich',
                'group' => 'options',
            ],
            'railsky.options.examination_result.fit_with_restrictions' => [
                'en' => 'Fit with Restrictions',
                'de' => 'Tauglich mit Einschränkungen',
                'group' => 'options',
            ],
            'railsky.options.examination_result.temporarily_unfit' => [
                'en' => 'Temporarily Unfit',
                'de' => 'Vorübergehend untauglich',
                'group' => 'options',
            ],
            'railsky.options.examination_result.unfit' => [
                'en' => 'Unfit',
                'de' => 'Untauglich',
                'group' => 'options',
            ],
            'railsky.options.examination_result.pending' => [
                'en' => 'Pending',
                'de' => 'Ausstehend',
                'group' => 'options',
            ],

            // ==================== HELP TEXTS ====================
            'railsky.help.certificate_section' => [
                'en' => 'Section on the additional certificate where this qualification appears',
                'de' => 'Abschnitt auf der Zusatzbescheinigung, in dem diese Qualifikation erscheint',
                'group' => 'help',
            ],
            'railsky.help.renewal_months' => [
                'en' => 'Number of months until renewal is required (leave empty for no expiry)',
                'de' => 'Anzahl der Monate bis zur Erneuerung erforderlich (leer lassen für keine Ablaufzeit)',
                'group' => 'help',
            ],

            // ==================== ACTIONS ====================
            'railsky.actions.schedule_next' => [
                'en' => 'Schedule Next',
                'de' => 'Nächste planen',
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
