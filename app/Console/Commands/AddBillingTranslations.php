<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;

class AddBillingTranslations extends Command
{
    protected $signature = 'translations:add-billing';

    protected $description = 'Add translations for billing and subscription resources';

    public function handle()
    {
        $this->info('Adding billing translations...');

        $translations = [
            // ==================== RESOURCES ====================
            'railsky.resources.billable_item.navigation_label' => [
                'en' => 'Billable Items',
                'de' => 'Abrechnungsposten',
                'group' => 'resources',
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

            // ==================== NAVIGATION GROUPS ====================
            'railsky.navigation.groups.billing_subscriptions' => [
                'en' => 'Billing & Subscriptions',
                'de' => 'Abrechnung & Abonnements',
                'group' => 'navigation',
            ],

            // ==================== SECTIONS ====================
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
                'de' => 'Modul-Abhängigkeiten',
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

            // ==================== LABELS ====================
            'railsky.labels.item_type' => [
                'en' => 'Item Type',
                'de' => 'Artikeltyp',
                'group' => 'labels',
            ],
            'railsky.labels.code' => [
                'en' => 'Code',
                'de' => 'Code',
                'group' => 'labels',
            ],
            'railsky.labels.price_monthly' => [
                'en' => 'Monthly Price (€)',
                'de' => 'Monatspreis (€)',
                'group' => 'labels',
            ],
            'railsky.labels.price_yearly' => [
                'en' => 'Yearly Price (€)',
                'de' => 'Jahrespreis (€)',
                'group' => 'labels',
            ],
            'railsky.labels.is_core_feature' => [
                'en' => 'Is Core Feature',
                'de' => 'Ist Kernfunktion',
                'group' => 'labels',
            ],
            'railsky.labels.requires_module' => [
                'en' => 'Requires Module',
                'de' => 'Benötigt Modul',
                'group' => 'labels',
            ],
            'railsky.labels.max_quantity' => [
                'en' => 'Max Quantity',
                'de' => 'Maximale Anzahl',
                'group' => 'labels',
            ],
            'railsky.labels.stripe_product_id' => [
                'en' => 'Stripe Product ID',
                'de' => 'Stripe-Produkt-ID',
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
            'railsky.labels.active' => [
                'en' => 'Active',
                'de' => 'Aktiv',
                'group' => 'labels',
            ],
            'railsky.labels.sort_order' => [
                'en' => 'Sort Order',
                'de' => 'Sortierung',
                'group' => 'labels',
            ],
            'railsky.labels.type' => [
                'en' => 'Type',
                'de' => 'Typ',
                'group' => 'labels',
            ],
            'railsky.labels.module' => [
                'en' => 'Module',
                'de' => 'Modul',
                'group' => 'labels',
            ],
            'railsky.labels.monthly' => [
                'en' => 'Monthly',
                'de' => 'Monatlich',
                'group' => 'labels',
            ],
            'railsky.labels.yearly' => [
                'en' => 'Yearly',
                'de' => 'Jährlich',
                'group' => 'labels',
            ],
            'railsky.labels.order' => [
                'en' => 'Order',
                'de' => 'Reihenfolge',
                'group' => 'labels',
            ],
            'railsky.labels.synced_to_stripe' => [
                'en' => 'Synced to Stripe',
                'de' => 'Mit Stripe synchronisiert',
                'group' => 'labels',
            ],

            // ==================== OPTIONS ====================
            'railsky.options.item_type.module' => [
                'en' => 'Module',
                'de' => 'Modul',
                'group' => 'options',
            ],
            'railsky.options.item_type.operating_unit' => [
                'en' => 'Operating Unit',
                'de' => 'Betriebsteil',
                'group' => 'options',
            ],
            'railsky.options.item_type.feature' => [
                'en' => 'Feature',
                'de' => 'Funktion',
                'group' => 'options',
            ],

            // ==================== HELP TEXTS ====================
            'railsky.help.billable_item_code' => [
                'en' => 'Unique identifier (e.g., "evu", "eiu", "api_access")',
                'de' => 'Eindeutiger Bezeichner (z.B. "evu", "eiu", "api_access")',
                'group' => 'help',
            ],
            'railsky.help.price_per_month' => [
                'en' => 'Price per month',
                'de' => 'Preis pro Monat',
                'group' => 'help',
            ],
            'railsky.help.price_yearly' => [
                'en' => 'Full year price (no discount, just monthly × 12)',
                'de' => 'Jahrespreis (kein Rabatt, monatlich × 12)',
                'group' => 'help',
            ],
            'railsky.help.is_core_feature' => [
                'en' => 'Is this included in a module price?',
                'de' => 'Ist dies im Modulpreis enthalten?',
                'group' => 'help',
            ],
            'railsky.help.requires_module_feature' => [
                'en' => 'Which module does this feature require?',
                'de' => 'Welches Modul benötigt diese Funktion?',
                'group' => 'help',
            ],
            'railsky.help.requires_module_unit' => [
                'en' => 'REQUIRED: Which module does this operating unit belong to?',
                'de' => 'ERFORDERLICH: Zu welchem Modul gehört dieser Betriebsteil?',
                'group' => 'help',
            ],
            'railsky.help.requires_module_empty' => [
                'en' => 'Leave empty for modules',
                'de' => 'Leer lassen für Module',
                'group' => 'help',
            ],
            'railsky.help.max_quantity' => [
                'en' => 'Leave empty for unlimited',
                'de' => 'Leer lassen für unbegrenzt',
                'group' => 'help',
            ],
            'railsky.help.stripe_auto_set' => [
                'en' => 'Automatically set when syncing to Stripe',
                'de' => 'Wird automatisch bei der Stripe-Synchronisierung gesetzt',
                'group' => 'help',
            ],

            // ==================== ACTIONS ====================
            'railsky.actions.sync_to_stripe' => [
                'en' => 'Sync to Stripe',
                'de' => 'Mit Stripe synchronisieren',
                'group' => 'actions',
            ],

            // ==================== MODALS ====================
            'railsky.modals.sync_to_stripe' => [
                'en' => 'Sync to Stripe',
                'de' => 'Mit Stripe synchronisieren',
                'group' => 'modals',
            ],
            'railsky.modals.sync_to_stripe_description' => [
                'en' => 'This will create/update the product and prices in Stripe. Are you sure?',
                'de' => 'Dies erstellt/aktualisiert das Produkt und die Preise in Stripe. Sind Sie sicher?',
                'group' => 'modals',
            ],

            // ==================== MESSAGES ====================
            'railsky.messages.synced_to_stripe' => [
                'en' => 'Synced to Stripe',
                'de' => 'Mit Stripe synchronisiert',
                'group' => 'messages',
            ],
            'railsky.messages.not_synced' => [
                'en' => 'Not synced',
                'de' => 'Nicht synchronisiert',
                'group' => 'messages',
            ],
            'railsky.messages.product_prices_synced' => [
                'en' => 'Product and prices have been synced successfully.',
                'de' => 'Produkt und Preise wurden erfolgreich synchronisiert.',
                'group' => 'messages',
            ],
            'railsky.messages.sync_failed' => [
                'en' => 'Sync failed',
                'de' => 'Synchronisierung fehlgeschlagen',
                'group' => 'messages',
            ],
            'railsky.messages.error' => [
                'en' => 'Error',
                'de' => 'Fehler',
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
