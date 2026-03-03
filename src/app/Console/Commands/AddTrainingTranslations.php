<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;

class AddTrainingTranslations extends Command
{
    protected $signature = 'translations:add-training';

    protected $description = 'Add translations for training management and fixed fallback strings';

    public function handle()
    {
        $this->info('Adding training translations...');

        $translations = [
            // ==================== LABELS ====================
            'railsky.labels.timezone' => [
                'en' => 'Timezone',
                'de' => 'Zeitzone',
                'group' => 'labels',
            ],
            'railsky.labels.language' => [
                'en' => 'Language',
                'de' => 'Sprache',
                'group' => 'labels',
            ],
            'railsky.labels.upload_signature' => [
                'en' => 'Upload Signature',
                'de' => 'Unterschrift hochladen',
                'group' => 'labels',
            ],
            'railsky.labels.theme_preview' => [
                'en' => 'Theme Preview',
                'de' => 'Design-Vorschau',
                'group' => 'labels',
            ],
            'railsky.labels.content_progress' => [
                'en' => 'Content Progress',
                'de' => 'Inhaltsfortschritt',
                'group' => 'labels',
            ],
            'railsky.labels.route_location_progress' => [
                'en' => 'Route/Location Progress',
                'de' => 'Strecken-/Ortsfortschritt',
                'group' => 'labels',
            ],
            'railsky.labels.training_manager' => [
                'en' => 'Training Manager',
                'de' => 'Ausbildungsleiter',
                'group' => 'labels',
            ],
            'railsky.labels.expected_completion' => [
                'en' => 'Expected Completion',
                'de' => 'Erwarteter Abschluss',
                'group' => 'labels',
            ],
            'railsky.labels.record_learning' => [
                'en' => 'Record Learning',
                'de' => 'Lerneinheit erfassen',
                'group' => 'labels',
            ],
            'railsky.labels.trainee' => [
                'en' => 'Trainee',
                'de' => 'Auszubildender',
                'group' => 'labels',
            ],
            'railsky.labels.content_type' => [
                'en' => 'Content Type',
                'de' => 'Inhaltstyp',
                'group' => 'labels',
            ],
            'railsky.labels.learning_date' => [
                'en' => 'Learning Date',
                'de' => 'Lerndatum',
                'group' => 'labels',
            ],
            'railsky.labels.duration' => [
                'en' => 'Duration',
                'de' => 'Dauer',
                'group' => 'labels',
            ],

            // ==================== HELP TEXTS ====================
            'railsky.help.logo_upload' => [
                'en' => 'Max. 2 MB. Leave empty to keep current logo.',
                'de' => 'Max. 2 MB. Leer lassen, um das aktuelle Logo zu behalten.',
                'group' => 'help',
            ],
            'railsky.help.signature_upload' => [
                'en' => 'Please upload an image of your signature (PNG, JPG, max. 1 MB)',
                'de' => 'Bitte laden Sie ein Bild Ihrer Unterschrift hoch (PNG, JPG, max. 1 MB)',
                'group' => 'help',
            ],

            // ==================== PAGES ====================
            'railsky.pages.trainee_dashboard.navigation_label' => [
                'en' => 'My Training',
                'de' => 'Meine Ausbildung',
                'group' => 'pages',
            ],
            'railsky.pages.trainee_dashboard.title' => [
                'en' => 'Trainee Dashboard',
                'de' => 'Auszubildenden-Dashboard',
                'group' => 'pages',
            ],
            'railsky.pages.trainee_dashboard.overall_progress' => [
                'en' => 'Overall Progress',
                'de' => 'Gesamtfortschritt',
                'group' => 'pages',
            ],
            'railsky.pages.trainer_dashboard.navigation_label' => [
                'en' => 'Trainer Dashboard',
                'de' => 'Ausbilder-Dashboard',
                'group' => 'pages',
            ],
            'railsky.pages.trainer_dashboard.title' => [
                'en' => 'Trainer Dashboard',
                'de' => 'Ausbilder-Dashboard',
                'group' => 'pages',
            ],
            'railsky.pages.trainer_dashboard.confirm' => [
                'en' => 'Confirm',
                'de' => 'Bestätigen',
                'group' => 'pages',
            ],
            'railsky.pages.trainer_dashboard.reject' => [
                'en' => 'Reject',
                'de' => 'Ablehnen',
                'group' => 'pages',
            ],
            'railsky.pages.trainer_dashboard.rejection_reason' => [
                'en' => 'Rejection Reason',
                'de' => 'Ablehnungsgrund',
                'group' => 'pages',
            ],
            'railsky.pages.trainer_dashboard.record_confirmed' => [
                'en' => 'Learning record confirmed',
                'de' => 'Lerneinheit bestätigt',
                'group' => 'pages',
            ],
            'railsky.pages.trainer_dashboard.record_rejected' => [
                'en' => 'Learning record rejected',
                'de' => 'Lerneinheit abgelehnt',
                'group' => 'pages',
            ],
            'railsky.pages.trainer_dashboard.confirm_selected' => [
                'en' => 'Confirm Selected',
                'de' => 'Ausgewählte bestätigen',
                'group' => 'pages',
            ],
            'railsky.pages.trainer_dashboard.no_pending_records' => [
                'en' => 'No pending records',
                'de' => 'Keine ausstehenden Einträge',
                'group' => 'pages',
            ],
            'railsky.pages.trainer_dashboard.no_pending_description' => [
                'en' => 'There are no learning records awaiting your confirmation.',
                'de' => 'Es gibt keine Lerneinheiten, die auf Ihre Bestätigung warten.',
                'group' => 'pages',
            ],
            'railsky.pages.training_manager_dashboard.filter_function' => [
                'en' => 'Target Function',
                'de' => 'Zielfunktion',
                'group' => 'pages',
            ],
            'railsky.pages.training_manager_dashboard.view_details' => [
                'en' => 'View Details',
                'de' => 'Details anzeigen',
                'group' => 'pages',
            ],
            'railsky.pages.user_profile.title' => [
                'en' => 'My Profile',
                'de' => 'Mein Profil',
                'group' => 'pages',
            ],
            'railsky.pages.user_profile.navigation_label' => [
                'en' => 'My Profile',
                'de' => 'Mein Profil',
                'group' => 'pages',
            ],
            'railsky.pages.user_profile.personal_information' => [
                'en' => 'Personal Information',
                'de' => 'Persönliche Informationen',
                'group' => 'pages',
            ],
            'railsky.pages.user_profile.signature' => [
                'en' => 'Digital Signature',
                'de' => 'Digitale Unterschrift',
                'group' => 'pages',
            ],
            'railsky.pages.user_profile.signature_description' => [
                'en' => 'Upload your signature for use in documents and approvals.',
                'de' => 'Laden Sie Ihre Unterschrift für die Verwendung in Dokumenten und Genehmigungen hoch.',
                'group' => 'pages',
            ],
            'railsky.pages.user_profile.signature_available' => [
                'en' => 'Signature uploaded',
                'de' => 'Unterschrift hochgeladen',
                'group' => 'pages',
            ],
            'railsky.pages.user_profile.no_signature' => [
                'en' => 'No signature uploaded yet',
                'de' => 'Noch keine Unterschrift hochgeladen',
                'group' => 'pages',
            ],
            'railsky.pages.user_profile.change_password' => [
                'en' => 'Change Password',
                'de' => 'Passwort ändern',
                'group' => 'pages',
            ],
            'railsky.pages.user_profile.current_password' => [
                'en' => 'Current Password',
                'de' => 'Aktuelles Passwort',
                'group' => 'pages',
            ],
            'railsky.pages.user_profile.new_password' => [
                'en' => 'New Password',
                'de' => 'Neues Passwort',
                'group' => 'pages',
            ],
            'railsky.pages.user_profile.confirm_new_password' => [
                'en' => 'Confirm New Password',
                'de' => 'Neues Passwort bestätigen',
                'group' => 'pages',
            ],
            'railsky.pages.user_profile.wrong_password' => [
                'en' => 'The current password is incorrect.',
                'de' => 'Das aktuelle Passwort ist falsch.',
                'group' => 'pages',
            ],
            'railsky.pages.user_profile.profile_updated' => [
                'en' => 'Profile Updated',
                'de' => 'Profil aktualisiert',
                'group' => 'pages',
            ],
            'railsky.pages.user_profile.profile_saved' => [
                'en' => 'Your profile has been saved successfully.',
                'de' => 'Ihr Profil wurde erfolgreich gespeichert.',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.navigation_label' => [
                'en' => 'Company Settings',
                'de' => 'Unternehmenseinstellungen',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.title' => [
                'en' => 'Company Settings',
                'de' => 'Unternehmenseinstellungen',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.general_information' => [
                'en' => 'General Information',
                'de' => 'Allgemeine Informationen',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.company_name' => [
                'en' => 'Company Name',
                'de' => 'Firmenname',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.current_logo' => [
                'en' => 'Current Logo',
                'de' => 'Aktuelles Logo',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.upload_new_logo' => [
                'en' => 'Upload New Logo',
                'de' => 'Neues Logo hochladen',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.no_logo' => [
                'en' => 'No logo uploaded',
                'de' => 'Kein Logo hochgeladen',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.contact_information' => [
                'en' => 'Contact Information',
                'de' => 'Kontaktdaten',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.contact_person' => [
                'en' => 'Contact Person',
                'de' => 'Ansprechpartner',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.address' => [
                'en' => 'Address',
                'de' => 'Adresse',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.street' => [
                'en' => 'Street',
                'de' => 'Straße',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.postal_code' => [
                'en' => 'Postal Code',
                'de' => 'Postleitzahl',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.city' => [
                'en' => 'City',
                'de' => 'Stadt',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.country' => [
                'en' => 'Country',
                'de' => 'Land',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.default_settings' => [
                'en' => 'Default Settings',
                'de' => 'Standardeinstellungen',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.default_nationality' => [
                'en' => 'Default Nationality',
                'de' => 'Standard-Nationalität',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.default_nationality_help' => [
                'en' => 'Default nationality for new employees',
                'de' => 'Standard-Nationalität für neue Mitarbeiter',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.design_settings' => [
                'en' => 'Design Settings',
                'de' => 'Design-Einstellungen',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.design_theme' => [
                'en' => 'Design Theme',
                'de' => 'Design-Vorlage',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.design_theme_help' => [
                'en' => 'Select a color scheme for your company',
                'de' => 'Wählen Sie ein Farbschema für Ihr Unternehmen',
                'group' => 'pages',
            ],
            'railsky.pages.tenant_settings.settings_saved' => [
                'en' => 'Settings saved successfully',
                'de' => 'Einstellungen erfolgreich gespeichert',
                'group' => 'pages',
            ],

            // ==================== NAVIGATION GROUPS ====================
            'railsky.navigation_groups.training_management' => [
                'en' => 'Training Management',
                'de' => 'Ausbildungsmanagement',
                'group' => 'navigation',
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
