<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;

class AddSystemSettingsTranslations extends Command
{
    protected $signature = 'translations:add-system-settings';

    protected $description = 'Add translations for system settings and SuperAdmin components';

    public function handle()
    {
        $this->info('Adding system settings translations...');

        $translations = [
            // ==================== SYSTEM SETTINGS TABS ====================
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

            // ==================== SECTIONS ====================
            'railsky.sections.stripe_api_credentials' => [
                'en' => 'Stripe API Credentials',
                'de' => 'Stripe API-Anmeldedaten',
                'group' => 'sections',
            ],
            'railsky.sections.webhook_url' => [
                'en' => 'Webhook URL',
                'de' => 'Webhook-URL',
                'group' => 'sections',
            ],
            'railsky.sections.test_connection' => [
                'en' => 'Test Connection',
                'de' => 'Verbindung testen',
                'group' => 'sections',
            ],
            'railsky.sections.payment_methods' => [
                'en' => 'Payment Methods',
                'de' => 'Zahlungsmethoden',
                'group' => 'sections',
            ],
            'railsky.sections.invoice_configuration' => [
                'en' => 'Invoice Configuration',
                'de' => 'Rechnungskonfiguration',
                'group' => 'sections',
            ],
            'railsky.sections.tax_configuration' => [
                'en' => 'Tax Configuration',
                'de' => 'Steuerkonfiguration',
                'group' => 'sections',
            ],
            'railsky.sections.billing_email_settings' => [
                'en' => 'Billing Email Settings',
                'de' => 'Abrechnungs-E-Mail-Einstellungen',
                'group' => 'sections',
            ],
            'railsky.sections.payment_failure_handling' => [
                'en' => 'Payment Failure Handling',
                'de' => 'Handhabung bei Zahlungsausfall',
                'group' => 'sections',
            ],

            // ==================== LABELS ====================
            'railsky.labels.starting_number' => [
                'en' => 'Starting Number',
                'de' => 'Startnummer',
                'group' => 'labels',
            ],
            'railsky.labels.payment_due_days' => [
                'en' => 'Payment Due (Days)',
                'de' => 'Zahlungsfrist (Tage)',
                'group' => 'labels',
            ],
            'railsky.labels.tax_rate' => [
                'en' => 'Tax Rate (%)',
                'de' => 'Steuersatz (%)',
                'group' => 'labels',
            ],
            'railsky.labels.from_email' => [
                'en' => 'From Email',
                'de' => 'Absender-E-Mail',
                'group' => 'labels',
            ],
            'railsky.labels.from_name' => [
                'en' => 'From Name',
                'de' => 'Absendername',
                'group' => 'labels',
            ],
            'railsky.labels.allow_invoice_payment' => [
                'en' => 'Allow Invoice Payment',
                'de' => 'Rechnungszahlung erlauben',
                'group' => 'labels',
            ],
            'railsky.labels.reminder_days_before_expiry' => [
                'en' => 'Reminder Before Expiry (Days)',
                'de' => 'Erinnerung vor Ablauf (Tage)',
                'group' => 'labels',
            ],
            'railsky.labels.webhook_endpoint' => [
                'en' => 'Webhook Endpoint',
                'de' => 'Webhook-Endpunkt',
                'group' => 'labels',
            ],

            // ==================== OPTIONS ====================
            'railsky.options.payment_method.card' => [
                'en' => 'Credit Card',
                'de' => 'Kreditkarte',
                'group' => 'options',
            ],
            'railsky.options.payment_method.sepa_debit' => [
                'en' => 'SEPA Direct Debit',
                'de' => 'SEPA-Lastschrift',
                'group' => 'options',
            ],

            // ==================== HELP TEXTS ====================
            'railsky.help.stripe_api_credentials' => [
                'en' => 'Configure your Stripe API keys. These will be encrypted in the database.',
                'de' => 'Konfigurieren Sie Ihre Stripe API-Schlüssel. Diese werden verschlüsselt in der Datenbank gespeichert.',
                'group' => 'help',
            ],
            'railsky.help.stripe_mode' => [
                'en' => 'Switch between test and live mode',
                'de' => 'Zwischen Test- und Live-Modus wechseln',
                'group' => 'help',
            ],
            'railsky.help.stripe_publishable_key' => [
                'en' => 'Your Stripe publishable key (starts with pk_)',
                'de' => 'Ihr öffentlicher Stripe-Schlüssel (beginnt mit pk_)',
                'group' => 'help',
            ],
            'railsky.help.stripe_secret_key' => [
                'en' => 'Your Stripe secret key (starts with sk_) - will be encrypted',
                'de' => 'Ihr geheimer Stripe-Schlüssel (beginnt mit sk_) - wird verschlüsselt',
                'group' => 'help',
            ],
            'railsky.help.stripe_webhook_secret' => [
                'en' => 'Webhook signing secret for verifying Stripe events',
                'de' => 'Webhook-Signaturgeheimnis zur Verifizierung von Stripe-Ereignissen',
                'group' => 'help',
            ],
            'railsky.help.webhook_url' => [
                'en' => 'Configure this URL in your Stripe Dashboard',
                'de' => 'Konfigurieren Sie diese URL in Ihrem Stripe Dashboard',
                'group' => 'help',
            ],
            'railsky.help.test_stripe_credentials' => [
                'en' => 'Test your Stripe API credentials before saving',
                'de' => 'Testen Sie Ihre Stripe API-Anmeldedaten vor dem Speichern',
                'group' => 'help',
            ],
            'railsky.help.select_payment_methods' => [
                'en' => 'Select which payment methods tenants can use',
                'de' => 'Wählen Sie aus, welche Zahlungsmethoden Mandanten nutzen können',
                'group' => 'help',
            ],
            'railsky.help.allow_invoice_payment' => [
                'en' => 'Allow tenants to pay via bank transfer (Rechnung)',
                'de' => 'Erlauben Sie Mandanten die Zahlung per Überweisung (Rechnung)',
                'group' => 'help',
            ],
            'railsky.help.invoice_prefix' => [
                'en' => 'Prefix for invoice numbers (e.g., INV-2025-0001)',
                'de' => 'Präfix für Rechnungsnummern (z.B. INV-2025-0001)',
                'group' => 'help',
            ],
            'railsky.help.invoice_starting_number' => [
                'en' => 'First invoice number (will be incremented)',
                'de' => 'Erste Rechnungsnummer (wird hochgezählt)',
                'group' => 'help',
            ],
            'railsky.help.invoice_due_days' => [
                'en' => 'Number of days until invoice payment is due',
                'de' => 'Anzahl der Tage bis zur Zahlungsfrist',
                'group' => 'help',
            ],
            'railsky.help.small_business' => [
                'en' => 'No VAT charged according to §19 UStG',
                'de' => 'Keine Mehrwertsteuer gemäß §19 UStG',
                'group' => 'help',
            ],
            'railsky.help.tax_rate' => [
                'en' => 'VAT percentage (e.g., 19 for 19%)',
                'de' => 'Mehrwertsteuersatz (z.B. 19 für 19%)',
                'group' => 'help',
            ],
            'railsky.help.tax_name' => [
                'en' => 'Display name for tax (e.g., MwSt., VAT)',
                'de' => 'Anzeigename für Steuer (z.B. MwSt., VAT)',
                'group' => 'help',
            ],
            'railsky.help.billing_email_from' => [
                'en' => 'Email address for billing emails',
                'de' => 'E-Mail-Adresse für Abrechnungs-E-Mails',
                'group' => 'help',
            ],
            'railsky.help.billing_email_from_name' => [
                'en' => 'Sender name for billing emails',
                'de' => 'Absendername für Abrechnungs-E-Mails',
                'group' => 'help',
            ],
            'railsky.help.payment_failure_handling' => [
                'en' => 'Configure how the system handles payment failures',
                'de' => 'Konfigurieren Sie, wie das System mit Zahlungsausfällen umgeht',
                'group' => 'help',
            ],
            'railsky.help.grace_period_days' => [
                'en' => 'Days before restricting access after payment failure',
                'de' => 'Tage bis zur Zugriffsbeschränkung nach Zahlungsausfall',
                'group' => 'help',
            ],
            'railsky.help.readonly_period_days' => [
                'en' => 'Days of read-only access before complete deactivation',
                'de' => 'Tage mit Lesezugriff vor vollständiger Deaktivierung',
                'group' => 'help',
            ],
            'railsky.help.reminder_days_before_expiry' => [
                'en' => 'Send renewal reminder X days before subscription expires',
                'de' => 'Verlängerungserinnerung X Tage vor Abonnementablauf senden',
                'group' => 'help',
            ],

            // ==================== ACTIONS ====================
            'railsky.actions.test_stripe_connection' => [
                'en' => 'Test Stripe Connection',
                'de' => 'Stripe-Verbindung testen',
                'group' => 'actions',
            ],

            // ==================== MESSAGES ====================
            'railsky.messages.stripe_secret_key_required' => [
                'en' => 'Stripe Secret Key Required',
                'de' => 'Stripe-Geheimschlüssel erforderlich',
                'group' => 'messages',
            ],
            'railsky.messages.enter_stripe_secret_key' => [
                'en' => 'Please enter a Stripe Secret Key before testing the connection.',
                'de' => 'Bitte geben Sie einen Stripe-Geheimschlüssel ein, bevor Sie die Verbindung testen.',
                'group' => 'messages',
            ],
            'railsky.messages.stripe_connection_successful' => [
                'en' => 'Stripe Connection Successful!',
                'de' => 'Stripe-Verbindung erfolgreich!',
                'group' => 'messages',
            ],
            'railsky.messages.connected_to_stripe_account' => [
                'en' => 'Connected to Stripe account: :name (:email)',
                'de' => 'Verbunden mit Stripe-Konto: :name (:email)',
                'group' => 'messages',
            ],
            'railsky.messages.authentication_failed' => [
                'en' => 'Authentication Failed',
                'de' => 'Authentifizierung fehlgeschlagen',
                'group' => 'messages',
            ],
            'railsky.messages.invalid_stripe_api_key' => [
                'en' => 'Invalid Stripe API key. Please check your credentials.',
                'de' => 'Ungültiger Stripe API-Schlüssel. Bitte überprüfen Sie Ihre Anmeldedaten.',
                'group' => 'messages',
            ],
            'railsky.messages.connection_failed' => [
                'en' => 'Connection Failed',
                'de' => 'Verbindung fehlgeschlagen',
                'group' => 'messages',
            ],
            'railsky.messages.could_not_connect_to_stripe' => [
                'en' => 'Could not connect to Stripe. Please check your internet connection.',
                'de' => 'Verbindung zu Stripe nicht möglich. Bitte überprüfen Sie Ihre Internetverbindung.',
                'group' => 'messages',
            ],
            'railsky.messages.test_failed' => [
                'en' => 'Test Failed',
                'de' => 'Test fehlgeschlagen',
                'group' => 'messages',
            ],
            'railsky.messages.settings_saved' => [
                'en' => 'Settings Saved',
                'de' => 'Einstellungen gespeichert',
                'group' => 'messages',
            ],
            'railsky.messages.all_system_settings_saved' => [
                'en' => 'All system settings have been saved successfully.',
                'de' => 'Alle System-Einstellungen wurden erfolgreich gespeichert.',
                'group' => 'messages',
            ],

            // ==================== PAGES ====================
            'railsky.pages.system_settings.navigation_label' => [
                'en' => 'System Settings',
                'de' => 'Systemeinstellungen',
                'group' => 'pages',
            ],
            'railsky.pages.system_settings.title' => [
                'en' => 'System Settings',
                'de' => 'Systemeinstellungen',
                'group' => 'pages',
            ],
            'railsky.pages.system_settings.save_settings' => [
                'en' => 'Save Settings',
                'de' => 'Einstellungen speichern',
                'group' => 'pages',
            ],

            // ==================== NAVIGATION GROUPS ====================
            'railsky.navigation_groups.system_settings' => [
                'en' => 'System',
                'de' => 'System',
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
