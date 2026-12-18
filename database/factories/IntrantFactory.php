<?php

namespace Database\Factories;

use App\Models\Farm;
use App\Models\Intrant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Intrant>
 */
class IntrantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'farm_id' => Farm::factory(),
            'name' => fake()->unique()->words(2, true),
            'category' => fake()->randomElement(['semence', 'engrais', 'phytosanitaire', 'consommable']),
            'unit' => 'kg',
            'quantity' => fake()->randomFloat(2, 0, 100),
            'min_threshold' => fake()->randomFloat(2, 0, 20),
            'pre_harvest_days' => fake()->numberBetween(0, 30),
        ];
    }
}
