<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;

class AddExtendedTranslations extends Command
{
    protected $signature = 'translations:add-extended';

    protected $description = 'Add extended translations for all Filament Resources, Pages and Widgets';

    public function handle()
    {
        $this->info('Adding extended translations...');

        $translations = $this->getExtendedTranslations();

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

    protected function getExtendedTranslations(): array
    {
        return [
            // ==================== SECTIONS ====================
            'railsky.sections.operating_unit_details' => [
                'en' => 'Operating Unit Details',
                'de' => 'Betriebsstelle Details',
                'group' => 'sections',
            ],
            'railsky.sections.deployment_location_details' => [
                'en' => 'Deployment Location Details',
                'de' => 'Einsatzstelle Details',
                'group' => 'sections',
            ],
            'railsky.sections.address' => [
                'en' => 'Address',
                'de' => 'Adresse',
                'group' => 'sections',
            ],
            'railsky.sections.coordinates' => [
                'en' => 'Coordinates',
                'de' => 'Koordinaten',
                'group' => 'sections',
            ],
            'railsky.sections.theme_colors' => [
                'en' => 'Theme Colors',
                'de' => 'Theme-Farben',
                'group' => 'sections',
            ],
            'railsky.sections.stripe_settings' => [
                'en' => 'Stripe Settings',
                'de' => 'Stripe-Einstellungen',
                'group' => 'sections',
            ],
            'railsky.sections.payment_settings' => [
                'en' => 'Payment Settings',
                'de' => 'Zahlungseinstellungen',
                'group' => 'sections',
            ],
            'railsky.sections.invoice_settings' => [
                'en' => 'Invoice Settings',
                'de' => 'Rechnungseinstellungen',
                'group' => 'sections',
            ],
            'railsky.sections.tax_settings' => [
                'en' => 'Tax Settings',
                'de' => 'Steuereinstellungen',
                'group' => 'sections',
            ],
            'railsky.sections.email_settings' => [
                'en' => 'Email Settings',
                'de' => 'E-Mail-Einstellungen',
                'group' => 'sections',
            ],
            'railsky.sections.grace_period_settings' => [
                'en' => 'Grace Period Settings',
                'de' => 'Karenzzeit-Einstellungen',
                'group' => 'sections',
            ],
            'railsky.sections.basic_information' => [
                'en' => 'Basic Information',
                'de' => 'Grundinformationen',
                'group' => 'sections',
            ],
            'railsky.sections.pricing' => [
                'en' => 'Pricing',
                'de' => 'Preisgestaltung',
                'group' => 'sections',
            ],
            'railsky.sections.module_dependencies' => [
                'en' => 'Module Dependencies',
                'de' => 'Modulabhängigkeiten',
                'group' => 'sections',
            ],
            'railsky.sections.stripe_integration' => [
                'en' => 'Stripe Integration',
                'de' => 'Stripe-Integration',
                'group' => 'sections',
            ],
            'railsky.sections.settings' => [
                'en' => 'Settings',
                'de' => 'Einstellungen',
                'group' => 'sections',
            ],
            'railsky.sections.function_selection' => [
                'en' => 'Function Selection',
                'de' => 'Funktionsauswahl',
                'group' => 'sections',
            ],
            'railsky.sections.event_types' => [
                'en' => 'Event Types',
                'de' => 'Ereignistypen',
                'group' => 'sections',
            ],
            'railsky.sections.permissions' => [
                'en' => 'Permissions',
                'de' => 'Berechtigungen',
                'group' => 'sections',
            ],
            'railsky.sections.price_change_details' => [
                'en' => 'Price Change Details',
                'de' => 'Preisänderungsdetails',
                'group' => 'sections',
            ],
            'railsky.sections.line_items' => [
                'en' => 'Line Items',
                'de' => 'Positionen',
                'group' => 'sections',
            ],
            'railsky.sections.billing_address' => [
                'en' => 'Billing Address',
                'de' => 'Rechnungsadresse',
                'group' => 'sections',
            ],
            'railsky.sections.custom_css' => [
                'en' => 'Custom CSS',
                'de' => 'Benutzerdefiniertes CSS',
                'group' => 'sections',
            ],
            'railsky.sections.event_timing' => [
                'en' => 'Event Timing',
                'de' => 'Ereigniszeit',
                'group' => 'sections',
            ],
            'railsky.sections.evaluation_criteria' => [
                'en' => 'Evaluation Criteria',
                'de' => 'Bewertungskriterien',
                'group' => 'sections',
            ],

            // ==================== LABELS ====================
            'railsky.labels.type' => [
                'en' => 'Type',
                'de' => 'Typ',
                'group' => 'labels',
            ],
            'railsky.labels.name' => [
                'en' => 'Name',
                'de' => 'Name',
                'group' => 'labels',
            ],
            'railsky.labels.code' => [
                'en' => 'Code',
                'de' => 'Code',
                'group' => 'labels',
            ],
            'railsky.labels.description' => [
                'en' => 'Description',
                'de' => 'Beschreibung',
                'group' => 'labels',
            ],
            'railsky.labels.status' => [
                'en' => 'Status',
                'de' => 'Status',
                'group' => 'labels',
            ],
            'railsky.labels.primary' => [
                'en' => 'Primary',
                'de' => 'Primär',
                'group' => 'labels',
            ],
            'railsky.labels.primary_operating_unit' => [
                'en' => 'Primary Operating Unit',
                'de' => 'Primärer Betriebsteil',
                'group' => 'labels',
            ],
            'railsky.labels.street' => [
                'en' => 'Street',
                'de' => 'Straße',
                'group' => 'labels',
            ],
            'railsky.labels.street_and_number' => [
                'en' => 'Street and Number',
                'de' => 'Straße und Hausnummer',
                'group' => 'labels',
            ],
            'railsky.labels.city' => [
                'en' => 'City',
                'de' => 'Stadt',
                'group' => 'labels',
            ],
            'railsky.labels.postal_code' => [
                'en' => 'Postal Code',
                'de' => 'PLZ',
                'group' => 'labels',
            ],
            'railsky.labels.country' => [
                'en' => 'Country',
                'de' => 'Land',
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
            'railsky.labels.is_active' => [
                'en' => 'Active',
                'de' => 'Aktiv',
                'group' => 'labels',
            ],
            'railsky.labels.sort_order' => [
                'en' => 'Sort Order',
                'de' => 'Sortierreihenfolge',
                'group' => 'labels',
            ],
            'railsky.labels.supervisor' => [
                'en' => 'Supervisor',
                'de' => 'Vorgesetzter',
                'group' => 'labels',
            ],
            'railsky.labels.new_supervisor' => [
                'en' => 'New Supervisor',
                'de' => 'Neuer Vorgesetzter',
                'group' => 'labels',
            ],
            'railsky.labels.operational_division' => [
                'en' => 'Operational Division',
                'de' => 'Betriebsteil',
                'group' => 'labels',
            ],
            'railsky.labels.employees' => [
                'en' => 'Employees',
                'de' => 'Mitarbeiter',
                'group' => 'labels',
            ],
            'railsky.labels.order' => [
                'en' => 'Order',
                'de' => 'Reihenfolge',
                'group' => 'labels',
            ],
            'railsky.labels.latitude' => [
                'en' => 'Latitude',
                'de' => 'Breitengrad',
                'group' => 'labels',
            ],
            'railsky.labels.longitude' => [
                'en' => 'Longitude',
                'de' => 'Längengrad',
                'group' => 'labels',
            ],
            'railsky.labels.theme_type' => [
                'en' => 'Theme Type',
                'de' => 'Theme-Typ',
                'group' => 'labels',
            ],
            'railsky.labels.primary_color' => [
                'en' => 'Primary Color',
                'de' => 'Primärfarbe',
                'group' => 'labels',
            ],
            'railsky.labels.secondary_color' => [
                'en' => 'Secondary Color',
                'de' => 'Sekundärfarbe',
                'group' => 'labels',
            ],
            'railsky.labels.accent_color' => [
                'en' => 'Accent Color',
                'de' => 'Akzentfarbe',
                'group' => 'labels',
            ],
            'railsky.labels.background_color' => [
                'en' => 'Background Color',
                'de' => 'Hintergrundfarbe',
                'group' => 'labels',
            ],
            'railsky.labels.text_color' => [
                'en' => 'Text Color',
                'de' => 'Textfarbe',
                'group' => 'labels',
            ],
            'railsky.labels.sidebar_color' => [
                'en' => 'Sidebar Color',
                'de' => 'Sidebar-Farbe',
                'group' => 'labels',
            ],
            'railsky.labels.header_color' => [
                'en' => 'Header Color',
                'de' => 'Header-Farbe',
                'group' => 'labels',
            ],
            'railsky.labels.custom_css' => [
                'en' => 'Custom CSS',
                'de' => 'Benutzerdefiniertes CSS',
                'group' => 'labels',
            ],
            'railsky.labels.icon' => [
                'en' => 'Icon',
                'de' => 'Symbol',
                'group' => 'labels',
            ],
            'railsky.labels.name_en' => [
                'en' => 'Name (English)',
                'de' => 'Name (Englisch)',
                'group' => 'labels',
            ],
            'railsky.labels.name_de' => [
                'en' => 'Name (German)',
                'de' => 'Name (Deutsch)',
                'group' => 'labels',
            ],
            'railsky.labels.description_en' => [
                'en' => 'Description (English)',
                'de' => 'Beschreibung (Englisch)',
                'group' => 'labels',
            ],
            'railsky.labels.description_de' => [
                'en' => 'Description (German)',
                'de' => 'Beschreibung (Deutsch)',
                'group' => 'labels',
            ],
            'railsky.labels.visible_to_roles' => [
                'en' => 'Visible to Roles',
                'de' => 'Sichtbar für Rollen',
                'group' => 'labels',
            ],
            'railsky.labels.location_required' => [
                'en' => 'Location Required',
                'de' => 'Ort erforderlich',
                'group' => 'labels',
            ],
            'railsky.labels.documentation_required' => [
                'en' => 'Documentation Required',
                'de' => 'Dokumentation erforderlich',
                'group' => 'labels',
            ],
            'railsky.labels.signature_required' => [
                'en' => 'Signature Required',
                'de' => 'Unterschrift erforderlich',
                'group' => 'labels',
            ],
            'railsky.labels.default_evaluation_criteria' => [
                'en' => 'Default Evaluation Criteria',
                'de' => 'Standard-Bewertungskriterien',
                'group' => 'labels',
            ],
            'railsky.labels.employee_number' => [
                'en' => 'Employee Number',
                'de' => 'Personalnummer',
                'group' => 'labels',
            ],
            'railsky.labels.employee' => [
                'en' => 'Employee',
                'de' => 'Mitarbeiter',
                'group' => 'labels',
            ],
            'railsky.labels.days' => [
                'en' => 'Days',
                'de' => 'Tage',
                'group' => 'labels',
            ],
            'railsky.labels.submitted' => [
                'en' => 'Submitted',
                'de' => 'Eingereicht',
                'group' => 'labels',
            ],
            'railsky.labels.rejection_reason' => [
                'en' => 'Rejection Reason',
                'de' => 'Ablehnungsgrund',
                'group' => 'labels',
            ],
            'railsky.labels.reply_to' => [
                'en' => 'Reply to',
                'de' => 'Antwort auf',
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
            'railsky.labels.internal_notes' => [
                'en' => 'Internal Notes',
                'de' => 'Interne Notizen',
                'group' => 'labels',
            ],
            'railsky.labels.employee_function' => [
                'en' => 'Employee Function',
                'de' => 'Mitarbeiterfunktion',
                'group' => 'labels',
            ],
            'railsky.labels.can_view_events' => [
                'en' => 'Can View Events',
                'de' => 'Kann Ereignisse sehen',
                'group' => 'labels',
            ],
            'railsky.labels.can_execute_events' => [
                'en' => 'Can Execute Events',
                'de' => 'Kann Ereignisse durchführen',
                'group' => 'labels',
            ],
            'railsky.labels.can_plan_events' => [
                'en' => 'Can Plan Events',
                'de' => 'Kann Ereignisse planen',
                'group' => 'labels',
            ],
            'railsky.labels.item_type' => [
                'en' => 'Item Type',
                'de' => 'Artikeltyp',
                'group' => 'labels',
            ],
            'railsky.labels.item_name' => [
                'en' => 'Item Name',
                'de' => 'Artikelname',
                'group' => 'labels',
            ],
            'railsky.labels.quantity' => [
                'en' => 'Quantity',
                'de' => 'Menge',
                'group' => 'labels',
            ],
            'railsky.labels.unit_price' => [
                'en' => 'Unit Price',
                'de' => 'Einzelpreis',
                'group' => 'labels',
            ],
            'railsky.labels.billing_period' => [
                'en' => 'Billing Period',
                'de' => 'Abrechnungszeitraum',
                'group' => 'labels',
            ],
            'railsky.labels.total_price' => [
                'en' => 'Total Price',
                'de' => 'Gesamtpreis',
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
            'railsky.labels.is_trial' => [
                'en' => 'Is Trial',
                'de' => 'Ist Testversion',
                'group' => 'labels',
            ],
            'railsky.labels.cancellation_requested_at' => [
                'en' => 'Cancellation Requested At',
                'de' => 'Kündigung beantragt am',
                'group' => 'labels',
            ],
            'railsky.labels.cancellation_date' => [
                'en' => 'Cancellation Date',
                'de' => 'Kündigungsdatum',
                'group' => 'labels',
            ],
            'railsky.labels.cancellation_reason' => [
                'en' => 'Cancellation Reason',
                'de' => 'Kündigungsgrund',
                'group' => 'labels',
            ],
            'railsky.labels.stripe_subscription_id' => [
                'en' => 'Stripe Subscription ID',
                'de' => 'Stripe-Abonnement-ID',
                'group' => 'labels',
            ],
            'railsky.labels.stripe_price_id' => [
                'en' => 'Stripe Price ID',
                'de' => 'Stripe-Preis-ID',
                'group' => 'labels',
            ],
            'railsky.labels.stripe_product_id' => [
                'en' => 'Stripe Product ID',
                'de' => 'Stripe-Produkt-ID',
                'group' => 'labels',
            ],
            'railsky.labels.billable_item' => [
                'en' => 'Billable Item',
                'de' => 'Abrechnungsposten',
                'group' => 'labels',
            ],
            'railsky.labels.effective_date' => [
                'en' => 'Effective Date',
                'de' => 'Gültig ab',
                'group' => 'labels',
            ],
            'railsky.labels.change_type' => [
                'en' => 'Change Type',
                'de' => 'Art der Änderung',
                'group' => 'labels',
            ],
            'railsky.labels.change_value' => [
                'en' => 'Change Value',
                'de' => 'Änderungswert',
                'group' => 'labels',
            ],
            'railsky.labels.new_monthly_price' => [
                'en' => 'New Monthly Price',
                'de' => 'Neuer Monatspreis',
                'group' => 'labels',
            ],
            'railsky.labels.new_yearly_price' => [
                'en' => 'New Yearly Price',
                'de' => 'Neuer Jahrespreis',
                'group' => 'labels',
            ],
            'railsky.labels.reason_notes' => [
                'en' => 'Reason / Notes',
                'de' => 'Begründung / Notizen',
                'group' => 'labels',
            ],
            'railsky.labels.invoice_number' => [
                'en' => 'Invoice Number',
                'de' => 'Rechnungsnummer',
                'group' => 'labels',
            ],
            'railsky.labels.subtotal' => [
                'en' => 'Subtotal',
                'de' => 'Zwischensumme',
                'group' => 'labels',
            ],
            'railsky.labels.tax_amount' => [
                'en' => 'Tax Amount',
                'de' => 'Steuerbetrag',
                'group' => 'labels',
            ],
            'railsky.labels.total_amount' => [
                'en' => 'Total Amount',
                'de' => 'Gesamtbetrag',
                'group' => 'labels',
            ],
            'railsky.labels.currency' => [
                'en' => 'Currency',
                'de' => 'Währung',
                'group' => 'labels',
            ],
            'railsky.labels.invoice_date' => [
                'en' => 'Invoice Date',
                'de' => 'Rechnungsdatum',
                'group' => 'labels',
            ],
            'railsky.labels.due_date' => [
                'en' => 'Due Date',
                'de' => 'Fälligkeitsdatum',
                'group' => 'labels',
            ],
            'railsky.labels.paid_at' => [
                'en' => 'Paid At',
                'de' => 'Bezahlt am',
                'group' => 'labels',
            ],
            'railsky.labels.payment_method' => [
                'en' => 'Payment Method',
                'de' => 'Zahlungsmethode',
                'group' => 'labels',
            ],
            'railsky.labels.notes' => [
                'en' => 'Notes',
                'de' => 'Notizen',
                'group' => 'labels',
            ],
            'railsky.labels.total' => [
                'en' => 'Total',
                'de' => 'Gesamt',
                'group' => 'labels',
            ],
            'railsky.labels.date' => [
                'en' => 'Date',
                'de' => 'Datum',
                'group' => 'labels',
            ],
            'railsky.labels.paid' => [
                'en' => 'Paid',
                'de' => 'Bezahlt',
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
            'railsky.labels.email' => [
                'en' => 'Email',
                'de' => 'E-Mail',
                'group' => 'labels',
            ],
            'railsky.labels.tenant' => [
                'en' => 'Tenant',
                'de' => 'Mandant',
                'group' => 'labels',
            ],
            'railsky.labels.subscription' => [
                'en' => 'Subscription',
                'de' => 'Abonnement',
                'group' => 'labels',
            ],
            'railsky.labels.is_core_feature' => [
                'en' => 'Is Core Feature',
                'de' => 'Ist Kernfunktion',
                'group' => 'labels',
            ],
            'railsky.labels.requires_module' => [
                'en' => 'Requires Module',
                'de' => 'Erfordert Modul',
                'group' => 'labels',
            ],
            'railsky.labels.price_monthly' => [
                'en' => 'Monthly Price',
                'de' => 'Monatspreis',
                'group' => 'labels',
            ],
            'railsky.labels.price_yearly' => [
                'en' => 'Yearly Price',
                'de' => 'Jahrespreis',
                'group' => 'labels',
            ],
            'railsky.labels.stripe_price_id_monthly' => [
                'en' => 'Stripe Price ID (Monthly)',
                'de' => 'Stripe-Preis-ID (Monatlich)',
                'group' => 'labels',
            ],
            'railsky.labels.stripe_price_id_yearly' => [
                'en' => 'Stripe Price ID (Yearly)',
                'de' => 'Stripe-Preis-ID (Jährlich)',
                'group' => 'labels',
            ],
            'railsky.labels.trial_days' => [
                'en' => 'Trial Days',
                'de' => 'Testtage',
                'group' => 'labels',
            ],
            'railsky.labels.mode' => [
                'en' => 'Mode',
                'de' => 'Modus',
                'group' => 'labels',
            ],
            'railsky.labels.publishable_key' => [
                'en' => 'Publishable Key',
                'de' => 'Öffentlicher Schlüssel',
                'group' => 'labels',
            ],
            'railsky.labels.secret_key' => [
                'en' => 'Secret Key',
                'de' => 'Geheimer Schlüssel',
                'group' => 'labels',
            ],
            'railsky.labels.webhook_secret' => [
                'en' => 'Webhook Secret',
                'de' => 'Webhook-Geheimnis',
                'group' => 'labels',
            ],
            'railsky.labels.webhook_endpoint' => [
                'en' => 'Webhook Endpoint',
                'de' => 'Webhook-Endpunkt',
                'group' => 'labels',
            ],
            'railsky.labels.accepted_payment_methods' => [
                'en' => 'Accepted Payment Methods',
                'de' => 'Akzeptierte Zahlungsmethoden',
                'group' => 'labels',
            ],
            'railsky.labels.invoice_prefix' => [
                'en' => 'Invoice Prefix',
                'de' => 'Rechnungspräfix',
                'group' => 'labels',
            ],
            'railsky.labels.small_business' => [
                'en' => 'Small Business (Kleinunternehmer)',
                'de' => 'Kleinunternehmer',
                'group' => 'labels',
            ],
            'railsky.labels.tax_name' => [
                'en' => 'Tax Name',
                'de' => 'Steuerbezeichnung',
                'group' => 'labels',
            ],
            'railsky.labels.grace_period_days' => [
                'en' => 'Grace Period (Days)',
                'de' => 'Karenzzeit (Tage)',
                'group' => 'labels',
            ],
            'railsky.labels.read_only_period_days' => [
                'en' => 'Read-Only Period (Days)',
                'de' => 'Nur-Lese-Zeitraum (Tage)',
                'group' => 'labels',
            ],
            'railsky.labels.requirement_type' => [
                'en' => 'Requirement Type',
                'de' => 'Art der Anforderung',
                'group' => 'labels',
            ],
            'railsky.labels.route' => [
                'en' => 'Route',
                'de' => 'Strecke',
                'group' => 'labels',
            ],
            'railsky.labels.location' => [
                'en' => 'Location',
                'de' => 'Ort',
                'group' => 'labels',
            ],
            'railsky.labels.professional_experience_type' => [
                'en' => 'Professional Experience Type',
                'de' => 'Berufserfahrungstyp',
                'group' => 'labels',
            ],
            'railsky.labels.required_repetitions' => [
                'en' => 'Required Repetitions',
                'de' => 'Erforderliche Wiederholungen',
                'group' => 'labels',
            ],
            'railsky.labels.learning_unit_type' => [
                'en' => 'Learning Unit Type',
                'de' => 'Lerneinheitstyp',
                'group' => 'labels',
            ],
            'railsky.labels.return_trip' => [
                'en' => 'Return Trip',
                'de' => 'Rückfahrt',
                'group' => 'labels',
            ],
            'railsky.labels.created_by' => [
                'en' => 'Created By',
                'de' => 'Erstellt von',
                'group' => 'labels',
            ],

            // ==================== OPTIONS ====================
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
            'railsky.options.operating_unit_type.evu_with_quota' => [
                'en' => 'EVU Operating Unit (Personnel Management) - :current/:max used',
                'de' => 'EVU Betriebsteil (Personalmanagement) - :current/:max genutzt',
                'group' => 'options',
            ],
            'railsky.options.operating_unit_type.eiu_with_quota' => [
                'en' => 'EIU Route (Infrastructure Management) - :current/:max used',
                'de' => 'EIU Strecke (Infrastrukturmanagement) - :current/:max genutzt',
                'group' => 'options',
            ],
            'railsky.options.theme_type.light' => [
                'en' => 'Light',
                'de' => 'Hell',
                'group' => 'options',
            ],
            'railsky.options.theme_type.dark' => [
                'en' => 'Dark',
                'de' => 'Dunkel',
                'group' => 'options',
            ],
            'railsky.options.theme_type.system' => [
                'en' => 'System',
                'de' => 'System',
                'group' => 'options',
            ],
            'railsky.options.country.de' => [
                'en' => 'Germany',
                'de' => 'Deutschland',
                'group' => 'options',
            ],
            'railsky.options.country.at' => [
                'en' => 'Austria',
                'de' => 'Österreich',
                'group' => 'options',
            ],
            'railsky.options.country.ch' => [
                'en' => 'Switzerland',
                'de' => 'Schweiz',
                'group' => 'options',
            ],
            'railsky.options.country.fr' => [
                'en' => 'France',
                'de' => 'Frankreich',
                'group' => 'options',
            ],
            'railsky.options.country.nl' => [
                'en' => 'Netherlands',
                'de' => 'Niederlande',
                'group' => 'options',
            ],
            'railsky.options.country.be' => [
                'en' => 'Belgium',
                'de' => 'Belgien',
                'group' => 'options',
            ],
            'railsky.options.country.pl' => [
                'en' => 'Poland',
                'de' => 'Polen',
                'group' => 'options',
            ],
            'railsky.options.country.cz' => [
                'en' => 'Czech Republic',
                'de' => 'Tschechien',
                'group' => 'options',
            ],
            'railsky.options.billing_period.monthly' => [
                'en' => 'Monthly',
                'de' => 'Monatlich',
                'group' => 'options',
            ],
            'railsky.options.billing_period.yearly' => [
                'en' => 'Yearly',
                'de' => 'Jährlich',
                'group' => 'options',
            ],
            'railsky.options.change_type.percentage' => [
                'en' => 'Percentage',
                'de' => 'Prozent',
                'group' => 'options',
            ],
            'railsky.options.change_type.fixed_increase' => [
                'en' => 'Fixed Increase',
                'de' => 'Feste Erhöhung',
                'group' => 'options',
            ],
            'railsky.options.change_type.fixed_value' => [
                'en' => 'Fixed Value',
                'de' => 'Fester Wert',
                'group' => 'options',
            ],
            'railsky.options.item_type.module' => [
                'en' => 'Module',
                'de' => 'Modul',
                'group' => 'options',
            ],
            'railsky.options.item_type.feature' => [
                'en' => 'Feature',
                'de' => 'Funktion',
                'group' => 'options',
            ],
            'railsky.options.item_type.operating_unit' => [
                'en' => 'Operating Unit',
                'de' => 'Betriebseinheit',
                'group' => 'options',
            ],
            'railsky.options.stripe_mode.test' => [
                'en' => 'Test Mode',
                'de' => 'Testmodus',
                'group' => 'options',
            ],
            'railsky.options.stripe_mode.live' => [
                'en' => 'Live Mode',
                'de' => 'Live-Modus',
                'group' => 'options',
            ],
            'railsky.options.requirement_type.route' => [
                'en' => 'Route',
                'de' => 'Strecke',
                'group' => 'options',
            ],
            'railsky.options.requirement_type.location' => [
                'en' => 'Location',
                'de' => 'Ort',
                'group' => 'options',
            ],

            // ==================== HELP TEXTS ====================
            'railsky.help.select_type_based_on_module' => [
                'en' => 'Select the type based on the subscribed module',
                'de' => 'Wählen Sie den Typ basierend auf dem gebuchten Modul',
                'group' => 'help',
            ],
            'railsky.help.first_operating_unit_per_module' => [
                'en' => 'The first operating unit per module',
                'de' => 'Der erste Betriebsteil pro Modul',
                'group' => 'help',
            ],
            'railsky.help.gps_coordinates_optional' => [
                'en' => 'Optional: GPS coordinates for precise positioning',
                'de' => 'Optional: GPS-Koordinaten für die genaue Positionsbestimmung',
                'group' => 'help',
            ],

            // ==================== ACTIONS ====================
            'railsky.actions.change_supervisor' => [
                'en' => 'Change Supervisor',
                'de' => 'Vorgesetzten ändern',
                'group' => 'actions',
            ],
            'railsky.actions.approve' => [
                'en' => 'Approve',
                'de' => 'Genehmigen',
                'group' => 'actions',
            ],
            'railsky.actions.reject' => [
                'en' => 'Reject',
                'de' => 'Ablehnen',
                'group' => 'actions',
            ],
            'railsky.actions.save_as_draft' => [
                'en' => 'Save as Draft',
                'de' => 'Als Entwurf speichern',
                'group' => 'actions',
            ],
            'railsky.actions.mark_as_paid' => [
                'en' => 'Mark as Paid',
                'de' => 'Als bezahlt markieren',
                'group' => 'actions',
            ],
            'railsky.actions.schedule_price_change' => [
                'en' => 'Schedule Price Change',
                'de' => 'Preisänderung planen',
                'group' => 'actions',
            ],
            'railsky.actions.activate_now' => [
                'en' => 'Activate Now',
                'de' => 'Jetzt aktivieren',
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
            'railsky.actions.view_marketplace' => [
                'en' => 'View Marketplace',
                'de' => 'Zum Marketplace',
                'group' => 'actions',
            ],
            'railsky.actions.create_price_changes' => [
                'en' => 'Create Price Changes',
                'de' => 'Preisänderungen erstellen',
                'group' => 'actions',
            ],

            // ==================== MESSAGES ====================
            'railsky.messages.no_event_types_selected' => [
                'en' => 'No event types selected',
                'de' => 'Keine Ereignistypen ausgewählt',
                'group' => 'messages',
            ],
            'railsky.messages.permissions_applied_successfully' => [
                'en' => 'Permissions Applied Successfully',
                'de' => 'Berechtigungen erfolgreich angewendet',
                'group' => 'messages',
            ],
            'railsky.messages.message_created' => [
                'en' => 'Message Created',
                'de' => 'Nachricht erstellt',
                'group' => 'messages',
            ],
            'railsky.messages.error' => [
                'en' => 'Error',
                'de' => 'Fehler',
                'group' => 'messages',
            ],
            'railsky.messages.database_created_successfully' => [
                'en' => 'Database created successfully',
                'de' => 'Datenbank erfolgreich erstellt',
                'group' => 'messages',
            ],
            'railsky.messages.database_reset_successfully' => [
                'en' => 'Database reset successfully',
                'de' => 'Datenbank erfolgreich zurückgesetzt',
                'group' => 'messages',
            ],
            'railsky.messages.tenant_deleted_successfully' => [
                'en' => 'Tenant deleted successfully',
                'de' => 'Mandant erfolgreich gelöscht',
                'group' => 'messages',
            ],
            'railsky.messages.no_items_selected' => [
                'en' => 'No Items Selected',
                'de' => 'Keine Artikel ausgewählt',
                'group' => 'messages',
            ],
            'railsky.messages.missing_required_fields' => [
                'en' => 'Missing Required Fields',
                'de' => 'Pflichtfelder fehlen',
                'group' => 'messages',
            ],
            'railsky.messages.bulk_price_changes_created' => [
                'en' => 'Bulk Price Changes Created!',
                'de' => 'Massen-Preisänderungen erstellt!',
                'group' => 'messages',
            ],

            // ==================== PAGES ====================
            'railsky.pages.bulk_permission_management.title' => [
                'en' => 'Bulk Permissions',
                'de' => 'Massen-Berechtigungen',
                'group' => 'pages',
            ],
            'railsky.pages.informal_correspondence.title' => [
                'en' => 'Informal Correspondence',
                'de' => 'Informelle Korrespondenz',
                'group' => 'pages',
            ],
            'railsky.pages.upgrade_required.title' => [
                'en' => 'Upgrade Required',
                'de' => 'Upgrade erforderlich',
                'group' => 'pages',
            ],
            'railsky.pages.system_settings.title' => [
                'en' => 'System Settings',
                'de' => 'Systemeinstellungen',
                'group' => 'pages',
            ],
            'railsky.pages.bulk_price_change.title' => [
                'en' => 'Bulk Price Change',
                'de' => 'Massen-Preisänderung',
                'group' => 'pages',
            ],
            'railsky.pages.permission_matrix.title' => [
                'en' => 'Permission Matrix',
                'de' => 'Berechtigungsmatrix',
                'group' => 'pages',
            ],
            'railsky.pages.permission_overview.title' => [
                'en' => 'Permission Overview',
                'de' => 'Berechtigungsübersicht',
                'group' => 'pages',
            ],

            // ==================== WIDGETS ====================
            'railsky.widgets.pending_approvals.title' => [
                'en' => 'Pending Approvals',
                'de' => 'Ausstehende Genehmigungen',
                'group' => 'widgets',
            ],

            // ==================== FILTERS ====================
            'railsky.filters.trial_subscriptions' => [
                'en' => 'Trial Subscriptions',
                'de' => 'Testabonnements',
                'group' => 'filters',
            ],
            'railsky.filters.expiring_in_30_days' => [
                'en' => 'Expiring in 30 days',
                'de' => 'Läuft in 30 Tagen ab',
                'group' => 'filters',
            ],
            'railsky.filters.overdue_only' => [
                'en' => 'Overdue Only',
                'de' => 'Nur überfällige',
                'group' => 'filters',
            ],

            // ==================== NAVIGATION GROUPS ====================
            'railsky.navigation.groups.master_data' => [
                'en' => 'Master Data',
                'de' => 'Stammdaten',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.billing_subscriptions' => [
                'en' => 'Billing & Subscriptions',
                'de' => 'Abrechnung & Abonnements',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.system_administration' => [
                'en' => 'System Administration',
                'de' => 'Systemadministration',
                'group' => 'navigation',
            ],
        ];
    }
}
