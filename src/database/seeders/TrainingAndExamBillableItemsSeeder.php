<?php

namespace Database\Seeders;

use App\Models\BillableItem;
use Illuminate\Database\Seeder;

class TrainingAndExamBillableItemsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Training Management Feature
        BillableItem::updateOrCreate(
            ['code' => 'training_management'],
            [
                'name' => 'Training Management',
                'description' => 'Complete training management system with learning plans, route/location knowledge tracking, feedback forms, and progress monitoring',
                'item_type' => 'feature',
                'price_monthly' => 25.00,
                'price_yearly' => 250.00,
                'is_active' => true,
                'is_core_feature' => false,
                'requires_module' => 'personnel_module',
                'stripe_product_id' => null, // TODO: Set after creating in Stripe
                'stripe_price_id_monthly' => null,
                'stripe_price_id_yearly' => null,
            ]
        );

        // Exam Organization Feature
        BillableItem::updateOrCreate(
            ['code' => 'exam_organization'],
            [
                'name' => 'Exam Organization',
                'description' => 'Complete exam organization system with registration workflows, eligibility checking, three-stage approval process, and certificate generation',
                'item_type' => 'feature',
                'price_monthly' => 30.00,
                'price_yearly' => 300.00,
                'is_active' => true,
                'is_core_feature' => false,
                'requires_module' => 'personnel_module',
                'stripe_product_id' => null, // TODO: Set after creating in Stripe
                'stripe_price_id_monthly' => null,
                'stripe_price_id_yearly' => null,
            ]
        );

        $this->command->info('Training Management and Exam Organization BillableItems created/updated successfully!');
        $this->command->warn('Remember to create these products in Stripe and update the stripe_product_id and stripe_price_id fields.');
    }
}
