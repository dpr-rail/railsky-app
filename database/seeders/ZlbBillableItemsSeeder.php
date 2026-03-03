<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the billable item for the Zugleitbetrieb feature (inf_train_control).
 * Requires the infrastructure_module to be purchased first.
 */
class ZlbBillableItemsSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('billable_items')->insertOrIgnore([
            [
                'name' => 'Train Control (Zugleitbetrieb)',
                'code' => 'inf_train_control',
                'item_type' => 'feature',
                'price_monthly' => 25.00,
                'price_yearly' => 250.00,
                'description' => 'Electronic Zugmeldebuch, ZLB-Befehl (Ril 436.0001V04) with PIN/SMS workflow, and Fernsprechbuch (Ril 436.0001V02). Requires infrastructure_module.',
                'is_active' => true,
                'requires_module' => 'infrastructure_module',
                'stripe_product_id' => null,
                'stripe_price_id_monthly' => null,
                'stripe_price_id_yearly' => null,
                'sort_order' => 50,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
