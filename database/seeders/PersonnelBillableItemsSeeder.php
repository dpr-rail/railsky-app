<?php

namespace Database\Seeders;

use App\Models\BillableItem;
use Illuminate\Database\Seeder;

class PersonnelBillableItemsSeeder extends Seeder
{
    /**
     * Seeds Personnel Management module and related items:
     * - personnel_module:    Base module for employee/personnel management
     * - per_operating_unit:  Additional Betriebsteil (operational division)
     * - api_access:          API access + Swagger documentation (cross-module feature)
     *
     * Note: training_management and exam_organization are seeded by TrainingAndExamBillableItemsSeeder.
     */
    public function run(): void
    {
        // ── Personnel Management Module ──────────────────────────────────────────
        BillableItem::updateOrCreate(
            ['code' => 'personnel_module'],
            [
                'name' => 'Personnel Management',
                'description' => 'Complete personnel management for railway companies (EVU). '
                    .'Includes employee records with qualifications, medical examinations, driving licences, '
                    .'additional certificates, monitoring cycles with event execution, suspensions with '
                    .'action plans, and comprehensive audit logging compliant with DSGVO.',
                'item_type' => 'module',
                'price_monthly' => 50.00,
                'price_yearly' => 500.00,
                'is_active' => true,
                'is_core_feature' => false,
                'requires_module' => null,
                'resource_group' => 'Personalmanagement',
                'sort_order' => 10,
                'stripe_product_id' => null,
                'stripe_price_id_monthly' => null,
                'stripe_price_id_yearly' => null,
            ]
        );

        // ── Additional Operational Division (Betriebsteil) ───────────────────────
        // First Betriebsteil is included in the module price; each additional one is billed.
        BillableItem::updateOrCreate(
            ['code' => 'per_operating_unit'],
            [
                'name' => 'Additional Operational Division',
                'description' => 'Additional operational division (Betriebsteil) within the Personnel '
                    .'Management module. The first division is included in the base module price.',
                'item_type' => 'operating_unit',
                'price_monthly' => 10.00,
                'price_yearly' => 100.00,
                'is_active' => true,
                'is_core_feature' => false,
                'requires_module' => 'personnel_module',
                'resource_group' => 'Personalmanagement',
                'max_quantity' => null,
                'sort_order' => 11,
                'stripe_product_id' => null,
                'stripe_price_id_monthly' => null,
                'stripe_price_id_yearly' => null,
            ]
        );

        // ── API Access Feature (cross-module) ────────────────────────────────────
        // Available as add-on for both personnel_module and infrastructure_module subscribers.
        // Grants access to REST API endpoints + Swagger/OpenAPI documentation.
        BillableItem::updateOrCreate(
            ['code' => 'api_access'],
            [
                'name' => 'API Access',
                'description' => 'REST API access and Swagger/OpenAPI documentation for all subscribed '
                    .'modules. Includes rate limiting (1000 req/h per tenant), API key management, '
                    .'and request logging. 30-day trial available.',
                'item_type' => 'feature',
                'price_monthly' => 20.00,
                'price_yearly' => 200.00,
                'is_active' => true,
                'is_core_feature' => false,
                'requires_module' => null,
                'resource_group' => 'System',
                'sort_order' => 90,
                'stripe_product_id' => null,
                'stripe_price_id_monthly' => null,
                'stripe_price_id_yearly' => null,
            ]
        );

        $this->command->info('Personnel Management BillableItems created/updated successfully!');
        $this->command->line('  - personnel_module   (Module):         €50/month, €500/year');
        $this->command->line('  - per_operating_unit (Operating Unit): €10/month, €100/year');
        $this->command->line('  - api_access         (Feature):        €20/month, €200/year');
        $this->command->warn('Remember to create these products in Stripe and update the stripe IDs.');
    }
}
