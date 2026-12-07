<?php

namespace Database\Factories;

use App\Models\Diocese;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Jimbo>
 */
class JimboFactory extends Factory
{
    public function definition(): array
    {
        return [
            'diocese_id' => Diocese::factory(),
            'code' => 'TST-J-'.fake()->unique()->numerify('#####'),
            'name' => 'Jimbo la '.fake()->unique()->city(),
            'region' => fake()->randomElement(config('kmt.regions')),
            'district' => fake()->city(),
            'leader_name' => fake()->name(),
            'registration_date' => fake()->date(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
