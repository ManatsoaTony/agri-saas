<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\Crop;
use App\Models\Farm;
use App\Models\Plot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Campaign>
 */
class CampaignFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-6 months', 'now');

        return [
            'farm_id' => Farm::factory(),
            'plot_id' => Plot::factory(),
            'crop_id' => Crop::factory(),
            'name' => 'Campagne '.fake()->word(),
            'start_date' => $startDate,
            'expected_end_date' => fake()->dateTimeBetween($startDate, '+6 months'),
            'status' => 'en_cours',
        ];
    }
}
