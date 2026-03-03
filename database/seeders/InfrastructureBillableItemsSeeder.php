<?php

namespace Database\Seeders;

use App\Models\BillableItem;
use Illuminate\Database\Seeder;

class InfrastructureBillableItemsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Seeds the infrastructure module and its related features/operating units:
     * - infrastructure_module: Base module for infrastructure management
     * - inf_inspection_management: Feature for inspection cycles and defect management
     * - inf_track_geometry: Feature for track geometry measurement (GLM)
     * - inf_level_crossing: Feature for level crossing (ntg-BÜ) management with visibility areas
     * - inf_timetable_management: Feature for train path/timetable management
     * - inf_operating_unit: Operating unit for additional lines (Strecken)
     */
    public function run(): void
    {
        // Infrastructure Management Module (Base Module)
        BillableItem::updateOrCreate(
            ['code' => 'infrastructure_module'],
            [
                'name' => 'Infrastructure Management',
                'description' => 'Complete infrastructure management for railway companies (EIU). Includes element management with hierarchical types, map visualization, speed chart (VzG) generation, and temporary speed restrictions (La).',
                'item_type' => 'module',
                'price_monthly' => 75.00,
                'price_yearly' => 750.00,
                'is_active' => true,
                'is_core_feature' => false,
                'requires_module' => null,
                'resource_group' => 'Infrastrukturmanagement',
                'sort_order' => 20,
                'stripe_product_id' => null, // TODO: Set after creating in Stripe
                'stripe_price_id_monthly' => null,
                'stripe_price_id_yearly' => null,
            ]
        );

        // Infrastructure Inspection Management Feature
        BillableItem::updateOrCreate(
            ['code' => 'inf_inspection_management'],
            [
                'name' => 'Infrastructure Inspection Management',
                'description' => 'Inspection cycle management for infrastructure elements. Define inspection types per element type, track due dates, manage defects with workflows, and receive notifications.',
                'item_type' => 'feature',
                'price_monthly' => 25.00,
                'price_yearly' => 250.00,
                'is_active' => true,
                'is_core_feature' => false,
                'requires_module' => 'infrastructure_module',
                'resource_group' => 'Infrastrukturmanagement',
                'sort_order' => 21,
                'stripe_product_id' => null,
                'stripe_price_id_monthly' => null,
                'stripe_price_id_yearly' => null,
            ]
        );

        // Track Geometry Measurement Feature (GLM)
        BillableItem::updateOrCreate(
            ['code' => 'inf_track_geometry'],
            [
                'name' => 'Track Geometry Measurement',
                'description' => 'Import and analyze track geometry measurement data (e.g., Diamond S). Configure column mappings, define threshold values per sensor, visualize results with charts and maps, and auto-generate defect lists.',
                'item_type' => 'feature',
                'price_monthly' => 30.00,
                'price_yearly' => 300.00,
                'is_active' => true,
                'is_core_feature' => false,
                'requires_module' => 'infrastructure_module',
                'resource_group' => 'Infrastrukturmanagement',
                'sort_order' => 22,
                'stripe_product_id' => null,
                'stripe_price_id_monthly' => null,
                'stripe_price_id_yearly' => null,
            ]
        );

        // Level Crossing Management Feature (ntg-BÜ)
        BillableItem::updateOrCreate(
            ['code' => 'inf_level_crossing'],
            [
                'name' => 'Level Crossing Management',
                'description' => 'Management of non-technically secured level crossings (ntg-BÜ). Capture visibility areas, calculate required sight distances, derive signaling requirements (whistle boards, speed restrictions), and document annual inspections.',
                'item_type' => 'feature',
                'price_monthly' => 20.00,
                'price_yearly' => 200.00,
                'is_active' => true,
                'is_core_feature' => false,
                'requires_module' => 'infrastructure_module',
                'resource_group' => 'Infrastrukturmanagement',
                'sort_order' => 23,
                'stripe_product_id' => null,
                'stripe_price_id_monthly' => null,
                'stripe_price_id_yearly' => null,
            ]
        );

        // Timetable/Train Path Management Feature
        BillableItem::updateOrCreate(
            ['code' => 'inf_timetable_management'],
            [
                'name' => 'Timetable Management',
                'description' => 'Train path and timetable management. Define running times between operational points, manage train path orders from railway operators (EVU), detect conflicts, and calculate track access charges.',
                'item_type' => 'feature',
                'price_monthly' => 40.00,
                'price_yearly' => 400.00,
                'is_active' => true,
                'is_core_feature' => false,
                'requires_module' => 'infrastructure_module',
                'resource_group' => 'Infrastrukturmanagement',
                'sort_order' => 24,
                'stripe_product_id' => null,
                'stripe_price_id_monthly' => null,
                'stripe_price_id_yearly' => null,
            ]
        );

        // Infrastructure Operating Unit (additional lines/Strecken)
        BillableItem::updateOrCreate(
            ['code' => 'inf_operating_unit'],
            [
                'name' => 'Additional Infrastructure Line',
                'description' => 'Additional infrastructure line (Strecke) beyond the one included in the base module. Each line can have its own elements, speed charts, and restrictions.',
                'item_type' => 'operating_unit',
                'price_monthly' => 15.00,
                'price_yearly' => 150.00,
                'is_active' => true,
                'is_core_feature' => false,
                'requires_module' => 'infrastructure_module',
                'resource_group' => 'Infrastrukturmanagement',
                'max_quantity' => null, // Unlimited
                'sort_order' => 25,
                'stripe_product_id' => null,
                'stripe_price_id_monthly' => null,
                'stripe_price_id_yearly' => null,
            ]
        );

        $this->command->info('Infrastructure Management BillableItems created/updated successfully!');
        $this->command->info('Created items:');
        $this->command->line('  - infrastructure_module (Base Module): €75/month, €750/year');
        $this->command->line('  - inf_inspection_management (Feature): €25/month, €250/year');
        $this->command->line('  - inf_track_geometry (Feature): €30/month, €300/year');
        $this->command->line('  - inf_level_crossing (Feature): €20/month, €200/year');
        $this->command->line('  - inf_timetable_management (Feature): €40/month, €400/year');
        $this->command->line('  - inf_operating_unit (Operating Unit): €15/month, €150/year');
        $this->command->warn('Remember to create these products in Stripe and update the stripe_product_id and stripe_price_id fields.');
    }
}
