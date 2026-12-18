<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\Campaign;
use App\Models\Farm;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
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
            'campaign_id' => Campaign::factory(),
            'user_id' => User::factory(),
            'type' => fake()->randomElement(['semis', 'fertilisation', 'irrigation', 'recolte', 'traitement']),
            'date' => fake()->dateTimeBetween('-3 months', 'now'),
            'description' => fake()->sentence(),
            'cost' => fake()->randomFloat(2, 0, 100000),
        ];
    }
}
