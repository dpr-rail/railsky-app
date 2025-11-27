<?php

namespace Database\Factories;

use App\Models\BillableItem;
use App\Models\SubscriptionItem;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SubscriptionItem>
 */
class SubscriptionItemFactory extends Factory
{
    protected $model = SubscriptionItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'item_code' => BillableItem::factory()->create()->code,
            'item_name' => fake()->words(3, true),
            'item_type' => BillableItem::TYPE_MODULE,
            'subscription_start' => now(),
            'subscription_end' => now()->addYear(),
            'status' => SubscriptionItem::STATUS_ACTIVE,
            'billing_period' => 'yearly',
            'unit_price' => 500.00,
            'total_price' => 500.00,
            'quantity' => 1,
            'is_trial' => false,
        ];
    }
}
