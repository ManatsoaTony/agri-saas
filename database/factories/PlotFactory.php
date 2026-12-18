<?php

namespace Database\Factories;

use App\Models\Farm;
use App\Models\Plot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plot>
 */
class PlotFactory extends Factory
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
            'code' => 'P-'.fake()->unique()->numerify('###'),
            'name' => fake()->words(3, true),
            'area' => fake()->randomFloat(2, 0.1, 10),
            'location' => fake()->optional()->city(),
            'type' => 'plein champ',
            'status' => 'disponible',
        ];
    }
}
