<?php

namespace Database\Factories;

use App\Models\Farm;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Farm>
 */
class FarmFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'location' => fake()->city(),
            'type' => 'maraichage',
            'area' => fake()->randomFloat(2, 1, 50),
            'manager_name' => fake()->name(),
            'status' => 'active',
        ];
    }
}
