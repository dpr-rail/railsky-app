<?php

namespace Database\Factories;

use App\Models\ProfessionalExperienceType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProfessionalExperienceType>
 */
class ProfessionalExperienceTypeFactory extends Factory
{
    protected $model = ProfessionalExperienceType::class;

    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'code' => fake()->unique()->bothify('EXP-??##'),
            'description' => fake()->sentence(),
            'sort_order' => fake()->numberBetween(1, 100),
            'is_active' => true,
        ];
    }
}
