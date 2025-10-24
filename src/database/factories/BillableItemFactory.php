<?php

namespace Database\Factories;

use App\Models\BillableItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BillableItem>
 */
class BillableItemFactory extends Factory
{
    protected $model = BillableItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->words(2, true);

        return [
            'item_type' => fake()->randomElement([
                BillableItem::TYPE_MODULE,
                BillableItem::TYPE_FEATURE,
                BillableItem::TYPE_OPERATING_UNIT,
            ]),
            'code' => Str::slug($name) . '_' . fake()->unique()->randomNumber(4),
            'name' => $name,
            'description' => fake()->sentence(),
            'price_monthly' => fake()->randomFloat(2, 10, 100),
            'price_yearly' => fake()->randomFloat(2, 100, 1000),
            'is_core_feature' => false,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
