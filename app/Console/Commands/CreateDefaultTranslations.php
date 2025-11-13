<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;

class CreateDefaultTranslations extends Command
{
    protected $signature = 'translations:create-defaults';

    protected $description = 'Create default system translations (German/English)';

    public function handle()
    {
        $this->info('Creating default system translations...');

        $translations = [
            // Filament Resource Labels
            'railsky.resources.user.navigation_label' => [
                'en' => 'Users',
                'de' => 'Benutzer',
                'group' => 'navigation',
            ],
            'railsky.resources.user.label' => [
                'en' => 'User',
                'de' => 'Benutzer',
                'group' => 'resources',
            ],
            'railsky.resources.user.plural_label' => [
                'en' => 'Users',
                'de' => 'Benutzer',
                'group' => 'resources',
            ],
            'railsky.resources.role.navigation_label' => [
                'en' => 'Roles',
                'de' => 'Rollen',
                'group' => 'navigation',
            ],
            'railsky.resources.role.label' => [
                'en' => 'Role',
                'de' => 'Rolle',
                'group' => 'resources',
            ],
            'railsky.resources.role.plural_label' => [
                'en' => 'Roles',
                'de' => 'Rollen',
                'group' => 'resources',
            ],
            'railsky.resources.translation.navigation_label' => [
                'en' => 'Translations',
                'de' => 'Übersetzungen',
                'group' => 'navigation',
            ],
            'railsky.resources.translation.label' => [
                'en' => 'Translation',
                'de' => 'Übersetzung',
                'group' => 'resources',
            ],
            'railsky.resources.translation.plural_label' => [
                'en' => 'Translations',
                'de' => 'Übersetzungen',
                'group' => 'resources',
            ],
            'railsky.resources.tenant.navigation_label' => [
                'en' => 'Tenants',
                'de' => 'Mandanten',
                'group' => 'navigation',
            ],
            'railsky.resources.tenant.label' => [
                'en' => 'Tenant',
                'de' => 'Mandant',
                'group' => 'resources',
            ],
            'railsky.resources.tenant.plural_label' => [
                'en' => 'Tenants',
                'de' => 'Mandanten',
                'group' => 'resources',
            ],
            'railsky.resources.employee.navigation_label' => [
                'en' => 'Employees',
                'de' => 'Mitarbeiter',
                'group' => 'navigation',
            ],
            'railsky.resources.employee.label' => [
                'en' => 'Employee',
                'de' => 'Mitarbeiter',
                'group' => 'resources',
            ],
            'railsky.resources.employee.plural_label' => [
                'en' => 'Employees',
                'de' => 'Mitarbeiter',
                'group' => 'resources',
            ],

            // Common UI Elements
            'railsky.common.save' => [
                'en' => 'Save',
                'de' => 'Speichern',
                'group' => 'common',
            ],
            'railsky.common.cancel' => [
                'en' => 'Cancel',
                'de' => 'Abbrechen',
                'group' => 'common',
            ],
            'railsky.common.delete' => [
                'en' => 'Delete',
                'de' => 'Löschen',
                'group' => 'common',
            ],
            'railsky.common.edit' => [
                'en' => 'Edit',
                'de' => 'Bearbeiten',
                'group' => 'common',
            ],
            'railsky.common.create' => [
                'en' => 'Create',
                'de' => 'Erstellen',
                'group' => 'common',
            ],
            'railsky.common.view' => [
                'en' => 'View',
                'de' => 'Anzeigen',
                'group' => 'common',
            ],
            'railsky.common.search' => [
                'en' => 'Search',
                'de' => 'Suchen',
                'group' => 'common',
            ],
            'railsky.common.filter' => [
                'en' => 'Filter',
                'de' => 'Filter',
                'group' => 'common',
            ],
            'railsky.common.export' => [
                'en' => 'Export',
                'de' => 'Exportieren',
                'group' => 'common',
            ],
            'railsky.common.import' => [
                'en' => 'Import',
                'de' => 'Importieren',
                'group' => 'common',
            ],

            // Form Fields
            'railsky.fields.name' => [
                'en' => 'Name',
                'de' => 'Name',
                'group' => 'fields',
            ],
            'railsky.fields.email' => [
                'en' => 'Email',
                'de' => 'E-Mail',
                'group' => 'fields',
            ],
            'railsky.fields.password' => [
                'en' => 'Password',
                'de' => 'Passwort',
                'group' => 'fields',
            ],
            'railsky.fields.created_at' => [
                'en' => 'Created At',
                'de' => 'Erstellt am',
                'group' => 'fields',
            ],
            'railsky.fields.updated_at' => [
                'en' => 'Updated At',
                'de' => 'Aktualisiert am',
                'group' => 'fields',
            ],
            'railsky.fields.status' => [
                'en' => 'Status',
                'de' => 'Status',
                'group' => 'fields',
            ],
            'railsky.fields.active' => [
                'en' => 'Active',
                'de' => 'Aktiv',
                'group' => 'fields',
            ],
            'railsky.fields.inactive' => [
                'en' => 'Inactive',
                'de' => 'Inaktiv',
                'group' => 'fields',
            ],

            // Navigation Groups
            'railsky.navigation.groups.user_management' => [
                'en' => 'User Management',
                'de' => 'Benutzerverwaltung',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.tenant_management' => [
                'en' => 'Tenant Management',
                'de' => 'Mandantenverwaltung',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.system_administration' => [
                'en' => 'System Administration',
                'de' => 'Systemadministration',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.personnel_management' => [
                'en' => 'Personnel Management',
                'de' => 'Personalmanagement',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.administration' => [
                'en' => 'Administration',
                'de' => 'Administration',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.infrastructure_management' => [
                'en' => 'Infrastructure Management',
                'de' => 'Infrastrukturmanagement',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.infrastructure_core' => [
                'en' => 'Infrastructure Core',
                'de' => 'Infrastruktur Basis',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.signaling_control' => [
                'en' => 'Signaling & Control',
                'de' => 'Signaltechnik & Steuerung',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.track_elements' => [
                'en' => 'Track Elements',
                'de' => 'Gleisbauwerke',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.power_supply' => [
                'en' => 'Power Supply',
                'de' => 'Energieversorgung',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.rolling_stock' => [
                'en' => 'Rolling Stock',
                'de' => 'Fahrzeuge',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.timetable' => [
                'en' => 'Timetable',
                'de' => 'Fahrplan',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.billing_subscriptions' => [
                'en' => 'Billing & Subscriptions',
                'de' => 'Abrechnung & Abonnements',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.monitoring' => [
                'en' => 'Monitoring',
                'de' => 'Überwachung',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.reports' => [
                'en' => 'Reports',
                'de' => 'Berichte',
                'group' => 'navigation',
            ],

            // Messages
            'railsky.messages.saved_successfully' => [
                'en' => 'Saved successfully',
                'de' => 'Erfolgreich gespeichert',
                'group' => 'messages',
            ],
            'railsky.messages.deleted_successfully' => [
                'en' => 'Deleted successfully',
                'de' => 'Erfolgreich gelöscht',
                'group' => 'messages',
            ],
            'railsky.messages.operation_failed' => [
                'en' => 'Operation failed',
                'de' => 'Vorgang fehlgeschlagen',
                'group' => 'messages',
            ],
            'railsky.messages.access_denied' => [
                'en' => 'Access denied',
                'de' => 'Zugriff verweigert',
                'group' => 'messages',
            ],
            'railsky.messages.validation_error' => [
                'en' => 'Validation error',
                'de' => 'Validierungsfehler',
                'group' => 'messages',
            ],

            // User Types
            'railsky.user_types.super_admin' => [
                'en' => 'Super Admin',
                'de' => 'Super Admin',
                'group' => 'user_types',
            ],
            'railsky.user_types.tenant_admin' => [
                'en' => 'Tenant Admin',
                'de' => 'Mandant Admin',
                'group' => 'user_types',
            ],
            'railsky.user_types.user' => [
                'en' => 'User',
                'de' => 'Benutzer',
                'group' => 'user_types',
            ],

            // Modules
            'railsky.modules.infrastructure' => [
                'en' => 'Infrastructure',
                'de' => 'Infrastruktur',
                'group' => 'modules',
            ],
            'railsky.modules.personnel' => [
                'en' => 'Personnel',
                'de' => 'Personal',
                'group' => 'modules',
            ],
            'railsky.modules.rolling_stock' => [
                'en' => 'Rolling Stock',
                'de' => 'Fahrzeuge',
                'group' => 'modules',
            ],
            'railsky.modules.timetable' => [
                'en' => 'Timetable',
                'de' => 'Fahrplan',
                'group' => 'modules',
            ],

            // Form Sections and UI Labels
            'railsky.sections.basic_information' => [
                'en' => 'Basic Information',
                'de' => 'Grundinformationen',
                'group' => 'sections',
            ],
            'railsky.sections.user_type_access' => [
                'en' => 'User Type & Access',
                'de' => 'Benutzertyp & Zugriff',
                'group' => 'sections',
            ],
            'railsky.sections.security_settings' => [
                'en' => 'Security Settings',
                'de' => 'Sicherheitseinstellungen',
                'group' => 'sections',
            ],
            'railsky.sections.additional_information' => [
                'en' => 'Additional Information',
                'de' => 'Zusätzliche Informationen',
                'group' => 'sections',
            ],
            'railsky.sections.role_information' => [
                'en' => 'Role Information',
                'de' => 'Rolleninformationen',
                'group' => 'sections',
            ],
            'railsky.sections.permissions' => [
                'en' => 'Permissions',
                'de' => 'Berechtigungen',
                'group' => 'sections',
            ],
            'railsky.sections.status_plan' => [
                'en' => 'Status & Plan',
                'de' => 'Status & Plan',
                'group' => 'sections',
            ],
            'railsky.sections.module_access' => [
                'en' => 'Module Access',
                'de' => 'Modulzugriff',
                'group' => 'sections',
            ],
            'railsky.sections.contact_information' => [
                'en' => 'Contact Information',
                'de' => 'Kontaktinformationen',
                'group' => 'sections',
            ],
            'railsky.sections.subscription_details' => [
                'en' => 'Subscription Details',
                'de' => 'Abonnement-Details',
                'group' => 'sections',
            ],
            'railsky.sections.translation_details' => [
                'en' => 'Translation Details',
                'de' => 'Übersetzungsdetails',
                'group' => 'sections',
            ],
            'railsky.sections.placeholders_variables' => [
                'en' => 'Placeholders & Variables',
                'de' => 'Platzhalter & Variablen',
                'group' => 'sections',
            ],
            'railsky.sections.context_notes' => [
                'en' => 'Context & Notes',
                'de' => 'Kontext & Notizen',
                'group' => 'sections',
            ],

            // Labels
            'railsky.labels.tenant' => [
                'en' => 'Tenant',
                'de' => 'Mandant',
                'group' => 'labels',
            ],
            'railsky.labels.email_verified' => [
                'en' => 'Email Verified',
                'de' => 'E-Mail verifiziert',
                'group' => 'labels',
            ],
            'railsky.labels.two_fa_enabled' => [
                'en' => '2FA Enabled',
                'de' => '2FA aktiviert',
                'group' => 'labels',
            ],
            'railsky.labels.account_active' => [
                'en' => 'Account Active',
                'de' => 'Konto aktiv',
                'group' => 'labels',
            ],
            'railsky.labels.last_login' => [
                'en' => 'Last Login',
                'de' => 'Letzter Login',
                'group' => 'labels',
            ],
            'railsky.labels.last_login_ip' => [
                'en' => 'Last Login IP',
                'de' => 'Letzte Login-IP',
                'group' => 'labels',
            ],
            'railsky.labels.users' => [
                'en' => 'Users',
                'de' => 'Benutzer',
                'group' => 'labels',
            ],
            'railsky.labels.permissions' => [
                'en' => 'Permissions',
                'de' => 'Berechtigungen',
                'group' => 'labels',
            ],
            'railsky.labels.infrastructure_module' => [
                'en' => 'Infrastructure Module',
                'de' => 'Infrastruktur-Modul',
                'group' => 'labels',
            ],
            'railsky.labels.personnel_module' => [
                'en' => 'Personnel Module',
                'de' => 'Personal-Modul',
                'group' => 'labels',
            ],
            'railsky.labels.api_access' => [
                'en' => 'API Access',
                'de' => 'API-Zugriff',
                'group' => 'labels',
            ],
            'railsky.labels.contact_person' => [
                'en' => 'Contact Person',
                'de' => 'Ansprechpartner',
                'group' => 'labels',
            ],
            'railsky.labels.contact_email' => [
                'en' => 'Contact Email',
                'de' => 'Kontakt-E-Mail',
                'group' => 'labels',
            ],
            'railsky.labels.contains_html' => [
                'en' => 'Contains HTML',
                'de' => 'Enthält HTML',
                'group' => 'labels',
            ],
            'railsky.labels.system_translation' => [
                'en' => 'System Translation',
                'de' => 'Systemübersetzung',
                'group' => 'labels',
            ],
            'railsky.labels.available_placeholders' => [
                'en' => 'Available Placeholders',
                'de' => 'Verfügbare Platzhalter',
                'group' => 'labels',
            ],
            'railsky.labels.translation_context' => [
                'en' => 'Translation Context',
                'de' => 'Übersetzungskontext',
                'group' => 'labels',
            ],
            'railsky.labels.translator_notes' => [
                'en' => 'Translator Notes',
                'de' => 'Übersetzer-Notizen',
                'group' => 'labels',
            ],
            'railsky.labels.html' => [
                'en' => 'HTML',
                'de' => 'HTML',
                'group' => 'labels',
            ],
            'railsky.labels.system' => [
                'en' => 'System',
                'de' => 'System',
                'group' => 'labels',
            ],
            'railsky.labels.completion' => [
                'en' => 'Completion',
                'de' => 'Vollständigkeit',
                'group' => 'labels',
            ],
            'railsky.labels.last_modified' => [
                'en' => 'Last Modified',
                'de' => 'Zuletzt geändert',
                'group' => 'labels',
            ],

            // Actions
            'railsky.actions.manage_permissions' => [
                'en' => 'Manage Permissions',
                'de' => 'Berechtigungen verwalten',
                'group' => 'actions',
            ],
            'railsky.actions.duplicate_role' => [
                'en' => 'Duplicate Role',
                'de' => 'Rolle duplizieren',
                'group' => 'actions',
            ],
            'railsky.actions.new_role_name' => [
                'en' => 'New Role Name',
                'de' => 'Neuer Rollenname',
                'group' => 'actions',
            ],
            'railsky.actions.create_database' => [
                'en' => 'Create Database',
                'de' => 'Datenbank erstellen',
                'group' => 'actions',
            ],
            'railsky.actions.reset_database' => [
                'en' => 'Reset Database',
                'de' => 'Datenbank zurücksetzen',
                'group' => 'actions',
            ],
            'railsky.actions.manage_billing' => [
                'en' => 'Manage Billing',
                'de' => 'Abrechnung verwalten',
                'group' => 'actions',
            ],
            'railsky.actions.create_missing' => [
                'en' => 'Create Missing',
                'de' => 'Fehlende erstellen',
                'group' => 'actions',
            ],
            'railsky.actions.export_key' => [
                'en' => 'Export Key',
                'de' => 'Schlüssel exportieren',
                'group' => 'actions',
            ],
            'railsky.actions.import_translations' => [
                'en' => 'Import Translations',
                'de' => 'Übersetzungen importieren',
                'group' => 'actions',
            ],
            'railsky.actions.export_all' => [
                'en' => 'Export All',
                'de' => 'Alle exportieren',
                'group' => 'actions',
            ],
            'railsky.actions.change_group' => [
                'en' => 'Change Group',
                'de' => 'Gruppe ändern',
                'group' => 'actions',
            ],
            'railsky.actions.mark_as_system' => [
                'en' => 'Mark as System',
                'de' => 'Als System markieren',
                'group' => 'actions',
            ],
            'railsky.actions.impersonate' => [
                'en' => 'Impersonate',
                'de' => 'Verkörpern',
                'group' => 'actions',
            ],
            'railsky.actions.reset_password' => [
                'en' => 'Reset Password',
                'de' => 'Passwort zurücksetzen',
                'group' => 'actions',
            ],
            'railsky.actions.disable_2fa' => [
                'en' => 'Disable 2FA',
                'de' => '2FA deaktivieren',
                'group' => 'actions',
            ],
            'railsky.actions.activate_users' => [
                'en' => 'Activate Users',
                'de' => 'Benutzer aktivieren',
                'group' => 'actions',
            ],
            'railsky.actions.suspend_users' => [
                'en' => 'Suspend Users',
                'de' => 'Benutzer sperren',
                'group' => 'actions',
            ],

            // Filters
            'railsky.filters.missing_translations' => [
                'en' => 'Missing Translations',
                'de' => 'Fehlende Übersetzungen',
                'group' => 'filters',
            ],
            'railsky.filters.import_format' => [
                'en' => 'Import Format',
                'de' => 'Import-Format',
                'group' => 'filters',
            ],
            'railsky.filters.export_format' => [
                'en' => 'Export Format',
                'de' => 'Export-Format',
                'group' => 'filters',
            ],
            'railsky.filters.locale_optional' => [
                'en' => 'Locale (optional)',
                'de' => 'Sprache (optional)',
                'group' => 'filters',
            ],
            'railsky.filters.new_group' => [
                'en' => 'New Group',
                'de' => 'Neue Gruppe',
                'group' => 'filters',
            ],

            // Column Headers
            'railsky.columns.key' => [
                'en' => 'Key',
                'de' => 'Schlüssel',
                'group' => 'columns',
            ],
            'railsky.columns.locale' => [
                'en' => 'Locale',
                'de' => 'Sprache',
                'group' => 'columns',
            ],
            'railsky.columns.value' => [
                'en' => 'Value',
                'de' => 'Wert',
                'group' => 'columns',
            ],
            'railsky.columns.group' => [
                'en' => 'Group',
                'de' => 'Gruppe',
                'group' => 'columns',
            ],

            // Messages
            'railsky.messages.translation_key_copied' => [
                'en' => 'Translation key copied',
                'de' => 'Übersetzungsschlüssel kopiert',
                'group' => 'messages',
            ],

            // Helper Text
            'railsky.help.role_name_example' => [
                'en' => 'Role name (e.g., tenant_admin, employee_manager)',
                'de' => 'Rollenname (z.B. tenant_admin, employee_manager)',
                'group' => 'help',
            ],
            'railsky.help.subdomain_format' => [
                'en' => 'Only lowercase letters, numbers, and hyphens allowed',
                'de' => 'Nur Kleinbuchstaben, Zahlen und Bindestriche erlaubt',
                'group' => 'help',
            ],
            'railsky.help.custom_domain_optional' => [
                'en' => 'Custom domain (optional)',
                'de' => 'Benutzerdefinierte Domain (optional)',
                'group' => 'help',
            ],
            'railsky.help.database_name_format' => [
                'en' => 'Database name (lowercase, numbers, underscores only)',
                'de' => 'Datenbankname (nur Kleinbuchstaben, Zahlen, Unterstriche)',
                'group' => 'help',
            ],
            'railsky.help.trial_expiration_date' => [
                'en' => 'Trial expiration date',
                'de' => 'Ablaufdatum der Testversion',
                'group' => 'help',
            ],
            'railsky.help.subscription_expiration' => [
                'en' => 'When current subscription expires',
                'de' => 'Wann das aktuelle Abonnement abläuft',
                'group' => 'help',
            ],
            'railsky.help.translation_key_example' => [
                'en' => 'Translation key (e.g., users.name, tenants.status.active)',
                'de' => 'Übersetzungsschlüssel (z.B. users.name, tenants.status.active)',
                'group' => 'help',
            ],
            'railsky.help.translated_text_placeholders' => [
                'en' => 'The translated text. Use placeholders like :name for variables.',
                'de' => 'Der übersetzte Text. Verwenden Sie Platzhalter wie :name für Variablen.',
                'group' => 'help',
            ],
            'railsky.help.categorize_translations' => [
                'en' => 'Categorize translations for better organization',
                'de' => 'Kategorisieren Sie Übersetzungen für eine bessere Organisation',
                'group' => 'help',
            ],
            'railsky.help.contains_html_markup' => [
                'en' => 'Check if translation contains HTML markup',
                'de' => 'Prüfen Sie, ob die Übersetzung HTML-Markup enthält',
                'group' => 'help',
            ],
            'railsky.help.system_translations_protected' => [
                'en' => 'System translations cannot be deleted by tenants',
                'de' => 'Systemübersetzungen können nicht von Mandanten gelöscht werden',
                'group' => 'help',
            ],
            'railsky.help.define_placeholders' => [
                'en' => 'Define placeholders used in this translation (e.g., :name => User Name)',
                'de' => 'Definieren Sie Platzhalter für diese Übersetzung (z.B. :name => Benutzername)',
                'group' => 'help',
            ],
            'railsky.help.translation_context_usage' => [
                'en' => 'Where and how this translation is used',
                'de' => 'Wo und wie diese Übersetzung verwendet wird',
                'group' => 'help',
            ],
            'railsky.help.translator_instructions' => [
                'en' => 'Special instructions for translators',
                'de' => 'Spezielle Anweisungen für Übersetzer',
                'group' => 'help',
            ],
            'railsky.help.keep_current_password' => [
                'en' => 'Leave blank to keep current password',
                'de' => 'Leer lassen, um das aktuelle Passwort zu behalten',
                'group' => 'help',
            ],
            'railsky.help.mark_email_verified' => [
                'en' => 'Mark as verified if email is confirmed',
                'de' => 'Als verifiziert markieren, wenn E-Mail bestätigt ist',
                'group' => 'help',
            ],
            'railsky.help.two_factor_status' => [
                'en' => 'Two-factor authentication status',
                'de' => 'Status der Zwei-Faktor-Authentifizierung',
                'group' => 'help',
            ],

            // === ADMIN AREA HELPER TEXTS ===
            'railsky.help.jru_number_format' => [
                'en' => 'Maximum 6 digits for additional certificates',
                'de' => 'Maximal 6 Ziffern für Zusatzbescheinigungen',
                'group' => 'help',
            ],
            'railsky.help.parent_code_hierarchy' => [
                'en' => 'Parent code for hierarchical structure',
                'de' => 'Übergeordneter Code für hierarchische Struktur',
                'group' => 'help',
            ],
            'railsky.help.unique_identifier_example' => [
                'en' => 'Unique identifier (e.g. "training", "medical_checkup")',
                'de' => 'Eindeutiger Bezeichner (z.B. "training", "medical_checkup")',
                'group' => 'help',
            ],
            'railsky.help.additional_css_rules' => [
                'en' => 'Additional CSS rules for extended customizations',
                'de' => 'Zusätzliche CSS-Regeln für erweiterte Anpassungen',
                'group' => 'help',
            ],
            'railsky.help.operational_division_assignment' => [
                'en' => 'Operational division this deployment location belongs to',
                'de' => 'Betriebsteil, zu dem diese Einsatzstelle gehört',
                'group' => 'help',
            ],
            'railsky.help.supervisor_for_employees' => [
                'en' => 'Supervisor for all employees at this deployment location',
                'de' => 'Vorgesetzter für alle Mitarbeiter dieser Einsatzstelle',
                'group' => 'help',
            ],
            'railsky.help.single_train_driver_function' => [
                'en' => 'There can only be one train driver function in the system',
                'de' => 'Es kann nur eine Triebfahrzeugführer-Funktion im System geben',
                'group' => 'help',
            ],
            'railsky.help.event_due_earliest' => [
                'en' => 'Event becomes due earliest X days after monitoring start',
                'de' => 'Ereignis wird frühestens X Tage nach Überwachungsbeginn fällig',
                'group' => 'help',
            ],
            'railsky.help.event_completion_deadline' => [
                'en' => 'Event must be completed X days before monitoring end',
                'de' => 'Ereignis muss X Tage vor Überwachungsende abgeschlossen sein',
                'group' => 'help',
            ],
            'railsky.help.days_after_cycle_start' => [
                'en' => 'Days after monitoring cycle start',
                'de' => 'Tage nach Beginn des Überwachungszyklus',
                'group' => 'help',
            ],
            'railsky.help.day_of_month' => [
                'en' => 'Day of the month (1-31)',
                'de' => 'Tag des Monats (1-31)',
                'group' => 'help',
            ],
            'railsky.help.create_multiple_occurrences' => [
                'en' => 'Create multiple occurrences of this absolute event',
                'de' => 'Mehrere Vorkommen dieses absoluten Ereignisses erstellen',
                'group' => 'help',
            ],
            'railsky.help.limit_occurrences' => [
                'en' => 'Limit the number of occurrences within the monitoring period',
                'de' => 'Anzahl der Vorkommen innerhalb der Überwachungsperiode begrenzen',
                'group' => 'help',
            ],
            'railsky.help.expected_duration' => [
                'en' => 'Expected time required to complete this event',
                'de' => 'Erwartete Zeit zur Durchführung dieses Ereignisses',
                'group' => 'help',
            ],
            'railsky.help.early_completion_allowed' => [
                'en' => 'Can this event be completed before its due date?',
                'de' => 'Kann dieses Ereignis vor dem Fälligkeitsdatum abgeschlossen werden?',
                'group' => 'help',
            ],
            'railsky.help.reminder_days_before' => [
                'en' => 'Send reminder notification X days before due date',
                'de' => 'Erinnerungsbenachrichtigung X Tage vor Fälligkeitsdatum senden',
                'group' => 'help',
            ],
            'railsky.help.event_instructions' => [
                'en' => 'Instructions for conducting this monitoring event',
                'de' => 'Anweisungen zur Durchführung dieses Überwachungsereignisses',
                'group' => 'help',
            ],
            'railsky.help.action_plan_description' => [
                'en' => 'High-level description of the action plan. Detailed tasks are managed below.',
                'de' => 'Übergeordnete Beschreibung des Aktionsplans. Detaillierte Aufgaben werden unten verwaltet.',
                'group' => 'help',
            ],
            'railsky.help.b_class_selection' => [
                'en' => 'Only one B-class selectable: B, B1 or B2',
                'de' => 'Nur eine B-Klasse auswählbar: B, B1 oder B2',
                'group' => 'help',
            ],
            'railsky.help.select_language_skills' => [
                'en' => 'Select the relevant language skills',
                'de' => 'Wählen Sie die relevanten Sprachkenntnisse aus',
                'group' => 'help',
            ],
            'railsky.help.certificate_section' => [
                'en' => 'For additional certificates only: Vehicles or Infrastructure',
                'de' => 'Nur für Zusatzbescheinigungen: Fahrzeuge oder Infrastruktur',
                'group' => 'help',
            ],
            'railsky.help.renewal_months' => [
                'en' => 'Number of months after which the qualification must be renewed',
                'de' => 'Anzahl Monate, nach denen die Qualifikation erneuert werden muss',
                'group' => 'help',
            ],
            'railsky.help.requires_driver_qualification' => [
                'en' => 'Enable this if this function requires train driver qualifications',
                'de' => 'Aktivieren Sie dies, wenn diese Funktion Triebfahrzeugführer-Qualifikationen erfordert',
                'group' => 'help',
            ],
            'railsky.help.auto_calculated_end_date' => [
                'en' => 'Automatically calculated based on cycle duration',
                'de' => 'Wird automatisch basierend auf der Zyklusdauer berechnet',
                'group' => 'help',
            ],
            'railsky.help.visible_to_all_roles' => [
                'en' => 'Leave empty to make visible to all roles',
                'de' => 'Leer lassen, um für alle Rollen sichtbar zu machen',
                'group' => 'help',
            ],
            'railsky.help.examination_base_type' => [
                'en' => 'Base type of examination - specific details defined via name/code',
                'de' => 'Grundtyp der Untersuchung - spezifische Details werden über Name/Code definiert',
                'group' => 'help',
            ],
            'railsky.help.primary_division_only' => [
                'en' => 'Only one primary division allowed per tenant',
                'de' => 'Nur ein Hauptbetriebsteil pro Mandant erlaubt',
                'group' => 'help',
            ],
            'railsky.help.key_value_settings' => [
                'en' => 'Additional configuration settings in key-value format',
                'de' => 'Zusätzliche Konfigurationseinstellungen im Schlüssel-Wert-Format',
                'group' => 'help',
            ],
            'railsky.help.default_validity_duration' => [
                'en' => 'Default validity duration for medical examinations',
                'de' => 'Standard-Gültigkeitsdauer für medizinische Untersuchungen',
                'group' => 'help',
            ],
            'railsky.help.select_required_functions' => [
                'en' => 'Select all employee functions that require this examination',
                'de' => 'Wählen Sie alle Mitarbeiterfunktionen aus, die diese Untersuchung erfordern',
                'group' => 'help',
            ],
            'railsky.help.interval_examples' => [
                'en' => 'Examples: 12 months, 24 months, 36 months',
                'de' => 'Beispiele: 12 Monate, 24 Monate, 36 Monate',
                'group' => 'help',
            ],
            'railsky.help.age_interval_standard' => [
                'en' => 'If no age intervals are defined, the standard validity duration applies to all ages',
                'de' => 'Wenn keine Altersintervalle definiert sind, gilt die Standard-Gültigkeitsdauer für alle Altersgruppen',
                'group' => 'help',
            ],

            // === ADMIN AREA SPECIFIC TRANSLATIONS ===

            // Admin Resource Navigation Labels
            'railsky.resources.tenant_user.navigation_label' => [
                'en' => 'Users',
                'de' => 'Benutzer',
                'group' => 'navigation',
            ],
            'railsky.resources.tenant_user.label' => [
                'en' => 'User',
                'de' => 'Benutzer',
                'group' => 'resources',
            ],
            'railsky.resources.tenant_user.plural_label' => [
                'en' => 'Users',
                'de' => 'Benutzer',
                'group' => 'resources',
            ],
            'railsky.resources.employee.navigation_label' => [
                'en' => 'Employees',
                'de' => 'Mitarbeiter',
                'group' => 'navigation',
            ],
            'railsky.resources.employee.label' => [
                'en' => 'Employee',
                'de' => 'Mitarbeiter',
                'group' => 'resources',
            ],
            'railsky.resources.employee.plural_label' => [
                'en' => 'Employees',
                'de' => 'Mitarbeiter',
                'group' => 'resources',
            ],
            'railsky.resources.operational_division.navigation_label' => [
                'en' => 'Operational Divisions',
                'de' => 'Betriebsteile',
                'group' => 'navigation',
            ],
            'railsky.resources.operational_division.label' => [
                'en' => 'Operational Division',
                'de' => 'Betriebsteil',
                'group' => 'resources',
            ],
            'railsky.resources.operational_division.plural_label' => [
                'en' => 'Operational Divisions',
                'de' => 'Betriebsteile',
                'group' => 'resources',
            ],
            'railsky.resources.qualification.navigation_label' => [
                'en' => 'Qualifications',
                'de' => 'Qualifikationen',
                'group' => 'navigation',
            ],
            'railsky.resources.qualification.label' => [
                'en' => 'Qualification',
                'de' => 'Qualifikation',
                'group' => 'resources',
            ],
            'railsky.resources.qualification.plural_label' => [
                'en' => 'Qualifications',
                'de' => 'Qualifikationen',
                'group' => 'resources',
            ],
            'railsky.resources.driving_license.navigation_label' => [
                'en' => 'Driving Licenses',
                'de' => 'Führerscheine',
                'group' => 'navigation',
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
            'railsky.resources.employee_function.navigation_label' => [
                'en' => 'Employee Functions',
                'de' => 'Mitarbeiterfunktionen',
                'group' => 'navigation',
            ],
            'railsky.resources.employee_function.label' => [
                'en' => 'Employee Function',
                'de' => 'Mitarbeiterfunktion',
                'group' => 'resources',
            ],
            'railsky.resources.employee_function.plural_label' => [
                'en' => 'Employee Functions',
                'de' => 'Mitarbeiterfunktionen',
                'group' => 'resources',
            ],
            'railsky.resources.qualification_type.navigation_label' => [
                'en' => 'Qualification Types',
                'de' => 'Qualifikationstypen',
                'group' => 'navigation',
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
            'railsky.resources.medical_examination.navigation_label' => [
                'en' => 'Medical Examinations',
                'de' => 'Medizinische Untersuchungen',
                'group' => 'navigation',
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
            'railsky.resources.employee_suspension.navigation_label' => [
                'en' => 'Employee Suspensions',
                'de' => 'Mitarbeitersperrungen',
                'group' => 'navigation',
            ],
            'railsky.resources.employee_suspension.label' => [
                'en' => 'Employee Suspension',
                'de' => 'Mitarbeitersperre',
                'group' => 'resources',
            ],
            'railsky.resources.employee_suspension.plural_label' => [
                'en' => 'Employee Suspensions',
                'de' => 'Mitarbeitersperrungen',
                'group' => 'resources',
            ],
            'railsky.resources.monitoring_cycle.navigation_label' => [
                'en' => 'Monitoring Cycles',
                'de' => 'Überwachungszyklen',
                'group' => 'navigation',
            ],
            'railsky.resources.monitoring_cycle.label' => [
                'en' => 'Monitoring Cycle',
                'de' => 'Überwachungszyklus',
                'group' => 'resources',
            ],
            'railsky.resources.monitoring_cycle.plural_label' => [
                'en' => 'Monitoring Cycles',
                'de' => 'Überwachungszyklen',
                'group' => 'resources',
            ],
            'railsky.resources.additional_certificate.navigation_label' => [
                'en' => 'Additional Certificates',
                'de' => 'Zusatzbescheinigungen',
                'group' => 'navigation',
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

            // Admin Form Labels
            'railsky.labels.employee_number' => [
                'en' => 'Employee Number',
                'de' => 'Personalnummer',
                'group' => 'labels',
            ],
            'railsky.labels.jru_number' => [
                'en' => 'JRU Number',
                'de' => 'JRU-Nummer',
                'group' => 'labels',
            ],
            'railsky.labels.first_name' => [
                'en' => 'First Name',
                'de' => 'Vorname',
                'group' => 'labels',
            ],
            'railsky.labels.last_name' => [
                'en' => 'Last Name',
                'de' => 'Nachname',
                'group' => 'labels',
            ],
            'railsky.labels.date_of_birth' => [
                'en' => 'Date of Birth',
                'de' => 'Geburtsdatum',
                'group' => 'labels',
            ],
            'railsky.labels.place_of_birth' => [
                'en' => 'Place of Birth',
                'de' => 'Geburtsort',
                'group' => 'labels',
            ],
            'railsky.labels.nationality' => [
                'en' => 'Nationality',
                'de' => 'Staatsangehörigkeit',
                'group' => 'labels',
            ],
            'railsky.labels.address' => [
                'en' => 'Address',
                'de' => 'Adresse',
                'group' => 'labels',
            ],
            'railsky.labels.phone' => [
                'en' => 'Phone',
                'de' => 'Telefon',
                'group' => 'labels',
            ],
            'railsky.labels.employment_start_date' => [
                'en' => 'Employment Start Date',
                'de' => 'Beschäftigungsbeginn',
                'group' => 'labels',
            ],
            'railsky.labels.employment_type' => [
                'en' => 'Employment Type',
                'de' => 'Beschäftigungsart',
                'group' => 'labels',
            ],
            'railsky.labels.employment_status' => [
                'en' => 'Employment Status',
                'de' => 'Beschäftigungsstatus',
                'group' => 'labels',
            ],
            'railsky.labels.operational_division' => [
                'en' => 'Operational Division',
                'de' => 'Betriebsteil',
                'group' => 'labels',
            ],
            'railsky.labels.operating_unit' => [
                'en' => 'Operating Unit',
                'de' => 'Betriebseinheit',
                'group' => 'labels',
            ],
            'railsky.labels.code' => [
                'en' => 'Code',
                'de' => 'Code',
                'group' => 'labels',
            ],
            'railsky.labels.name' => [
                'en' => 'Name',
                'de' => 'Name',
                'group' => 'labels',
            ],
            'railsky.labels.description' => [
                'en' => 'Description',
                'de' => 'Beschreibung',
                'group' => 'labels',
            ],
            'railsky.labels.is_active' => [
                'en' => 'Is Active',
                'de' => 'Ist aktiv',
                'group' => 'labels',
            ],
            'railsky.labels.created_at' => [
                'en' => 'Created At',
                'de' => 'Erstellt am',
                'group' => 'labels',
            ],
            'railsky.labels.updated_at' => [
                'en' => 'Updated At',
                'de' => 'Aktualisiert am',
                'group' => 'labels',
            ],

            // Admin Sections
            'railsky.sections.personal_data' => [
                'en' => 'Personal Data',
                'de' => 'Persönliche Daten',
                'group' => 'sections',
            ],
            'railsky.sections.employment_information' => [
                'en' => 'Employment Information',
                'de' => 'Beschäftigungsinformationen',
                'group' => 'sections',
            ],
            'railsky.sections.user_information' => [
                'en' => 'User Information',
                'de' => 'Benutzerinformationen',
                'group' => 'sections',
            ],
            'railsky.sections.general_information' => [
                'en' => 'General Information',
                'de' => 'Allgemeine Informationen',
                'group' => 'sections',
            ],

            // Admin Employment Options
            'railsky.options.employment_type.full_time' => [
                'en' => 'Full Time',
                'de' => 'Vollzeit',
                'group' => 'options',
            ],
            'railsky.options.employment_type.part_time' => [
                'en' => 'Part Time',
                'de' => 'Teilzeit',
                'group' => 'options',
            ],
            'railsky.options.employment_type.temporary' => [
                'en' => 'Temporary',
                'de' => 'Befristet',
                'group' => 'options',
            ],
            'railsky.options.employment_type.contractor' => [
                'en' => 'Contractor',
                'de' => 'Auftragnehmer',
                'group' => 'options',
            ],
            'railsky.options.employment_status.active' => [
                'en' => 'Active',
                'de' => 'Aktiv',
                'group' => 'options',
            ],
            'railsky.options.employment_status.inactive' => [
                'en' => 'Inactive',
                'de' => 'Inaktiv',
                'group' => 'options',
            ],
            'railsky.options.employment_status.suspended' => [
                'en' => 'Suspended',
                'de' => 'Gesperrt',
                'group' => 'options',
            ],
            'railsky.options.employment_status.terminated' => [
                'en' => 'Terminated',
                'de' => 'Beendet',
                'group' => 'options',
            ],

            // Employee status options for search widget
            'railsky.options.status.active' => [
                'en' => 'Active',
                'de' => 'Aktiv',
                'group' => 'options',
            ],
            'railsky.options.status.inactive' => [
                'en' => 'Inactive',
                'de' => 'Inaktiv',
                'group' => 'options',
            ],
            'railsky.options.status.suspended' => [
                'en' => 'Suspended',
                'de' => 'Gesperrt',
                'group' => 'options',
            ],
            'railsky.options.status.terminated' => [
                'en' => 'Terminated',
                'de' => 'Beendet',
                'group' => 'options',
            ],

            // Status label
            'railsky.labels.status' => [
                'en' => 'Status',
                'de' => 'Status',
                'group' => 'labels',
            ],

            // Employee view tabs
            'railsky.tabs.employee.details' => [
                'en' => 'Details',
                'de' => 'Details',
                'group' => 'tabs',
            ],
            'railsky.tabs.employee.functions' => [
                'en' => 'Functions',
                'de' => 'Funktionen',
                'group' => 'tabs',
            ],
            'railsky.tabs.employee.qualifications' => [
                'en' => 'Qualifications',
                'de' => 'Qualifikationen',
                'group' => 'tabs',
            ],
            'railsky.tabs.employee.medical_examinations' => [
                'en' => 'Medical Examinations',
                'de' => 'Ärztliche Untersuchungen',
                'group' => 'tabs',
            ],
            'railsky.tabs.employee.language_skills' => [
                'en' => 'Language Skills',
                'de' => 'Sprachkenntnisse',
                'group' => 'tabs',
            ],
            'railsky.tabs.employee.monitorings' => [
                'en' => 'Monitorings',
                'de' => 'Überwachungen',
                'group' => 'tabs',
            ],
            'railsky.tabs.employee.events' => [
                'en' => 'Events',
                'de' => 'Ereignisse',
                'group' => 'tabs',
            ],
            'railsky.tabs.employee.suspensions' => [
                'en' => 'Suspensions',
                'de' => 'Sperrungen',
                'group' => 'tabs',
            ],
            'railsky.tabs.employee.action_plans' => [
                'en' => 'Action Plans',
                'de' => 'Aktionspläne',
                'group' => 'tabs',
            ],
            'railsky.tabs.employee.driving_licenses' => [
                'en' => 'Driving Licenses',
                'de' => 'Führerscheine',
                'group' => 'tabs',
            ],
            'railsky.tabs.employee.additional_certificates' => [
                'en' => 'Additional Certificates',
                'de' => 'Zusatzbescheinigungen',
                'group' => 'tabs',
            ],

            // More Admin Resources Navigation Labels
            'railsky.resources.deployment_location.navigation_label' => [
                'en' => 'Deployment Locations',
                'de' => 'Einsatzorte',
                'group' => 'navigation',
            ],
            'railsky.resources.deployment_location.label' => [
                'en' => 'Deployment Location',
                'de' => 'Einsatzort',
                'group' => 'resources',
            ],
            'railsky.resources.deployment_location.plural_label' => [
                'en' => 'Deployment Locations',
                'de' => 'Einsatzorte',
                'group' => 'resources',
            ],
            'railsky.resources.security_event.navigation_label' => [
                'en' => 'Security Events',
                'de' => 'Sicherheitsereignisse',
                'group' => 'navigation',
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
            'railsky.resources.language_skill.navigation_label' => [
                'en' => 'Language Skills',
                'de' => 'Sprachkenntnisse',
                'group' => 'navigation',
            ],
            'railsky.resources.language_skill.label' => [
                'en' => 'Language Skill',
                'de' => 'Sprachkenntnis',
                'group' => 'resources',
            ],
            'railsky.resources.language_skill.plural_label' => [
                'en' => 'Language Skills',
                'de' => 'Sprachkenntnisse',
                'group' => 'resources',
            ],
            'railsky.resources.employee_monitoring.navigation_label' => [
                'en' => 'Employee Monitoring',
                'de' => 'Mitarbeiterüberwachung',
                'group' => 'navigation',
            ],
            'railsky.resources.employee_monitoring.label' => [
                'en' => 'Employee Monitoring',
                'de' => 'Mitarbeiterüberwachung',
                'group' => 'resources',
            ],
            'railsky.resources.employee_monitoring.plural_label' => [
                'en' => 'Employee Monitoring',
                'de' => 'Mitarbeiterüberwachung',
                'group' => 'resources',
            ],
            'railsky.resources.design_theme.navigation_label' => [
                'en' => 'Design Themes',
                'de' => 'Design-Themen',
                'group' => 'navigation',
            ],
            'railsky.resources.design_theme.label' => [
                'en' => 'Design Theme',
                'de' => 'Design-Thema',
                'group' => 'resources',
            ],
            'railsky.resources.design_theme.plural_label' => [
                'en' => 'Design Themes',
                'de' => 'Design-Themen',
                'group' => 'resources',
            ],
            'railsky.resources.suspension_reason.navigation_label' => [
                'en' => 'Suspension Reasons',
                'de' => 'Sperrgründe',
                'group' => 'navigation',
            ],
            'railsky.resources.suspension_reason.label' => [
                'en' => 'Suspension Reason',
                'de' => 'Sperrgrund',
                'group' => 'resources',
            ],
            'railsky.resources.suspension_reason.plural_label' => [
                'en' => 'Suspension Reasons',
                'de' => 'Sperrgründe',
                'group' => 'resources',
            ],
            'railsky.resources.suspension_action_plan.navigation_label' => [
                'en' => 'Suspension Action Plans',
                'de' => 'Sperr-Aktionspläne',
                'group' => 'navigation',
            ],
            'railsky.resources.suspension_action_plan.label' => [
                'en' => 'Suspension Action Plan',
                'de' => 'Sperr-Aktionsplan',
                'group' => 'resources',
            ],
            'railsky.resources.suspension_action_plan.plural_label' => [
                'en' => 'Suspension Action Plans',
                'de' => 'Sperr-Aktionspläne',
                'group' => 'resources',
            ],
            'railsky.resources.action_plan_task_type.navigation_label' => [
                'en' => 'Action Plan Task Types',
                'de' => 'Aktionsplan-Aufgabentypen',
                'group' => 'navigation',
            ],
            'railsky.resources.action_plan_task_type.label' => [
                'en' => 'Action Plan Task Type',
                'de' => 'Aktionsplan-Aufgabentyp',
                'group' => 'resources',
            ],
            'railsky.resources.action_plan_task_type.plural_label' => [
                'en' => 'Action Plan Task Types',
                'de' => 'Aktionsplan-Aufgabentypen',
                'group' => 'resources',
            ],
            'railsky.resources.monitoring_event.navigation_label' => [
                'en' => 'Monitoring Events',
                'de' => 'Überwachungsereignisse',
                'group' => 'navigation',
            ],
            'railsky.resources.monitoring_event.label' => [
                'en' => 'Monitoring Event',
                'de' => 'Überwachungsereignis',
                'group' => 'resources',
            ],
            'railsky.resources.monitoring_event.plural_label' => [
                'en' => 'Monitoring Events',
                'de' => 'Überwachungsereignisse',
                'group' => 'resources',
            ],
            'railsky.resources.monitoring_event_type.navigation_label' => [
                'en' => 'Monitoring Event Types',
                'de' => 'Überwachungsereignis-Typen',
                'group' => 'navigation',
            ],
            'railsky.resources.monitoring_event_type.label' => [
                'en' => 'Monitoring Event Type',
                'de' => 'Überwachungsereignis-Typ',
                'group' => 'resources',
            ],
            'railsky.resources.monitoring_event_type.plural_label' => [
                'en' => 'Monitoring Event Types',
                'de' => 'Überwachungsereignis-Typen',
                'group' => 'resources',
            ],
            'railsky.resources.event_status.navigation_label' => [
                'en' => 'Event Status',
                'de' => 'Ereignisstatus',
                'group' => 'navigation',
            ],
            'railsky.resources.event_status.label' => [
                'en' => 'Event Status',
                'de' => 'Ereignisstatus',
                'group' => 'resources',
            ],
            'railsky.resources.event_status.plural_label' => [
                'en' => 'Event Status',
                'de' => 'Ereignisstatus',
                'group' => 'resources',
            ],
            'railsky.resources.operating_unit.navigation_label' => [
                'en' => 'Operating Units',
                'de' => 'Betriebseinheiten',
                'group' => 'navigation',
            ],
            'railsky.resources.operating_unit.label' => [
                'en' => 'Operating Unit',
                'de' => 'Betriebseinheit',
                'group' => 'resources',
            ],
            'railsky.resources.operating_unit.plural_label' => [
                'en' => 'Operating Units',
                'de' => 'Betriebseinheiten',
                'group' => 'resources',
            ],

            // === MISSING ADMIN RESOURCES ===
            'railsky.resources.employee_function_assignment.navigation_label' => [
                'en' => 'Function Assignments',
                'de' => 'Funktionszuweisungen',
                'group' => 'navigation',
            ],
            'railsky.resources.employee_function_assignment.label' => [
                'en' => 'Function Assignment',
                'de' => 'Funktionszuweisung',
                'group' => 'resources',
            ],
            'railsky.resources.employee_function_assignment.plural_label' => [
                'en' => 'Function Assignments',
                'de' => 'Funktionszuweisungen',
                'group' => 'resources',
            ],
            'railsky.resources.employee_hierarchy.navigation_label' => [
                'en' => 'Employee Hierarchy',
                'de' => 'Mitarbeiterhierarchie',
                'group' => 'navigation',
            ],
            'railsky.resources.employee_hierarchy.label' => [
                'en' => 'Employee Hierarchy',
                'de' => 'Mitarbeiterhierarchie',
                'group' => 'resources',
            ],
            'railsky.resources.employee_hierarchy.plural_label' => [
                'en' => 'Employee Hierarchy',
                'de' => 'Mitarbeiterhierarchie',
                'group' => 'resources',
            ],
            'railsky.resources.event_factor.navigation_label' => [
                'en' => 'Event Factors',
                'de' => 'Ereignisfaktoren',
                'group' => 'navigation',
            ],
            'railsky.resources.event_factor.label' => [
                'en' => 'Event Factor',
                'de' => 'Ereignisfaktor',
                'group' => 'resources',
            ],
            'railsky.resources.event_factor.plural_label' => [
                'en' => 'Event Factors',
                'de' => 'Ereignisfaktoren',
                'group' => 'resources',
            ],
            'railsky.resources.event_type.navigation_label' => [
                'en' => 'Event Types',
                'de' => 'Ereignistypen',
                'group' => 'navigation',
            ],
            'railsky.resources.event_type.label' => [
                'en' => 'Event Type',
                'de' => 'Ereignistyp',
                'group' => 'resources',
            ],
            'railsky.resources.event_type.plural_label' => [
                'en' => 'Event Types',
                'de' => 'Ereignistypen',
                'group' => 'resources',
            ],
            'railsky.resources.medical_examination_type.navigation_label' => [
                'en' => 'Medical Examination Types',
                'de' => 'Medizinische Untersuchungstypen',
                'group' => 'navigation',
            ],
            'railsky.resources.medical_examination_type.label' => [
                'en' => 'Medical Examination Type',
                'de' => 'Medizinischer Untersuchungstyp',
                'group' => 'resources',
            ],
            'railsky.resources.medical_examination_type.plural_label' => [
                'en' => 'Medical Examination Types',
                'de' => 'Medizinische Untersuchungstypen',
                'group' => 'resources',
            ],
            'railsky.resources.severity_level.navigation_label' => [
                'en' => 'Severity Levels',
                'de' => 'Schweregrade',
                'group' => 'navigation',
            ],
            'railsky.resources.severity_level.label' => [
                'en' => 'Severity Level',
                'de' => 'Schweregrad',
                'group' => 'resources',
            ],
            'railsky.resources.severity_level.plural_label' => [
                'en' => 'Severity Levels',
                'de' => 'Schweregrade',
                'group' => 'resources',
            ],

            // === EMPLOYEE SEARCH WIDGET TRANSLATIONS ===
            'railsky.widgets.employee_search.title' => [
                'en' => 'Employee Search',
                'de' => 'Mitarbeitersuche',
                'group' => 'widgets',
            ],
            'railsky.widgets.employee_search.description' => [
                'en' => 'Search for employees by surname, operational division, or deployment location',
                'de' => 'Suche nach Mitarbeitern nach Nachname, Betriebsteil oder Einsatzstelle',
                'group' => 'widgets',
            ],
            'railsky.labels.deployment_location' => [
                'en' => 'Deployment Location',
                'de' => 'Einsatzstelle',
                'group' => 'labels',
            ],
            'railsky.placeholders.search_by_surname' => [
                'en' => 'Enter surname to search...',
                'de' => 'Nachname eingeben zum Suchen...',
                'group' => 'placeholders',
            ],
            'railsky.placeholders.select_operational_division' => [
                'en' => 'Select operational division...',
                'de' => 'Betriebsteil auswählen...',
                'group' => 'placeholders',
            ],
            'railsky.placeholders.select_deployment_location' => [
                'en' => 'Select deployment location...',
                'de' => 'Einsatzstelle auswählen...',
                'group' => 'placeholders',
            ],
            'railsky.actions.search' => [
                'en' => 'Search',
                'de' => 'Suchen',
                'group' => 'actions',
            ],
            'railsky.actions.clear' => [
                'en' => 'Clear',
                'de' => 'Löschen',
                'group' => 'actions',
            ],

            // Widget translations for dashboard
            'railsky.widgets.stats.total_employees' => [
                'en' => 'Total Employees',
                'de' => 'Mitarbeiter Gesamt',
                'group' => 'widgets',
            ],
            'railsky.widgets.stats.total_employees_desc' => [
                'en' => 'All employees in the system',
                'de' => 'Alle Mitarbeiter im System',
                'group' => 'widgets',
            ],
            'railsky.widgets.stats.active_employees' => [
                'en' => 'Active Employees',
                'de' => 'Aktive Mitarbeiter',
                'group' => 'widgets',
            ],
            'railsky.widgets.stats.active_employees_desc' => [
                'en' => 'Currently active employees',
                'de' => 'Aktuell aktive Mitarbeiter',
                'group' => 'widgets',
            ],
            'railsky.widgets.stats.expiring_qualifications' => [
                'en' => 'Expiring Qualifications',
                'de' => 'Ablaufende Qualifikationen',
                'group' => 'widgets',
            ],
            'railsky.widgets.stats.expiring_qualifications_desc' => [
                'en' => 'Qualifications expiring in next 30 days',
                'de' => 'Qualifikationen, die in den nächsten 30 Tagen ablaufen',
                'group' => 'widgets',
            ],
            'railsky.widgets.stats.overdue_medicals' => [
                'en' => 'Overdue Medical Exams',
                'de' => 'Überfällige Medizinische Untersuchungen',
                'group' => 'widgets',
            ],
            'railsky.widgets.stats.overdue_medicals_desc' => [
                'en' => 'Medical examinations that are overdue',
                'de' => 'Medizinische Untersuchungen, die überfällig sind',
                'group' => 'widgets',
            ],

            // ExpiringQualificationsWidget translations
            'railsky.widgets.expiring_qualifications.title' => [
                'en' => 'Expiring Qualifications (next 60 days)',
                'de' => 'Ablaufende Qualifikationen (nächste 60 Tage)',
                'group' => 'widgets',
            ],
            'railsky.widgets.expiring_qualifications.employee_number' => [
                'en' => 'Employee Number',
                'de' => 'Personalnummer',
                'group' => 'widgets',
            ],
            'railsky.widgets.expiring_qualifications.first_name' => [
                'en' => 'First Name',
                'de' => 'Vorname',
                'group' => 'widgets',
            ],
            'railsky.widgets.expiring_qualifications.last_name' => [
                'en' => 'Last Name',
                'de' => 'Nachname',
                'group' => 'widgets',
            ],
            'railsky.widgets.expiring_qualifications.qualification' => [
                'en' => 'Qualification',
                'de' => 'Qualifikation',
                'group' => 'widgets',
            ],
            'railsky.widgets.expiring_qualifications.certificate_number' => [
                'en' => 'Certificate Number',
                'de' => 'Zertifikatsnummer',
                'group' => 'widgets',
            ],
            'railsky.widgets.expiring_qualifications.expires' => [
                'en' => 'Expires',
                'de' => 'Läuft ab',
                'group' => 'widgets',
            ],
            'railsky.widgets.expiring_qualifications.days_remaining' => [
                'en' => 'Days Remaining',
                'de' => 'Verbleibende Tage',
                'group' => 'widgets',
            ],
            'railsky.widgets.expiring_qualifications.days' => [
                'en' => 'days',
                'de' => 'Tage',
                'group' => 'widgets',
            ],
            'railsky.widgets.expiring_qualifications.contact' => [
                'en' => 'Contact',
                'de' => 'Kontakt',
                'group' => 'widgets',
            ],
            'railsky.widgets.expiring_qualifications.no_expiring' => [
                'en' => 'No Expiring Qualifications',
                'de' => 'Keine ablaufenden Qualifikationen',
                'group' => 'widgets',
            ],
            'railsky.widgets.expiring_qualifications.all_current' => [
                'en' => 'All qualifications are current.',
                'de' => 'Alle Qualifikationen sind aktuell.',
                'group' => 'widgets',
            ],

            // Zusätzliche Platzhalter für neue Suchfelder
            'railsky.placeholders.search_by_position' => [
                'en' => 'Search by position...',
                'de' => 'Nach Position suchen...',
                'group' => 'placeholders',
            ],
            'railsky.placeholders.select_status' => [
                'en' => 'Select status...',
                'de' => 'Status auswählen...',
                'group' => 'placeholders',
            ],
            'railsky.placeholders.select_employee_function' => [
                'en' => 'Select function...',
                'de' => 'Funktion auswählen...',
                'group' => 'placeholders',
            ],
            'railsky.labels.employee_function' => [
                'en' => 'Function',
                'de' => 'Funktion',
                'group' => 'labels',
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
                        'group' => $data['group'],
                        'is_system' => true,
                        'context' => 'Default system translation',
                        'notes' => 'Auto-generated default translation',
                    ]);
                    $created++;
                    $this->line("Created: {$key} ({$locale})");
                } else {
                    $existing++;
                }
            }
        }

        $this->info('Default translations creation completed!');
        $this->info("Created: {$created} translations");
        $this->info("Already existing: {$existing} translations");
        $this->info('Total translations in system: '.Translation::count());

        return 0;
    }
}
