<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Test data only - production Dioceses are registered through the UI.
 *
 * @extends Factory<\App\Models\Diocese>
 */
class DioceseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'TST-D-'.fake()->unique()->numerify('#####'),
            'name' => 'Dayosisi ya '.fake()->unique()->city(),
            'region' => fake()->randomElement(config('kmt.regions')),
            'district' => fake()->city(),
            'leader_name' => fake()->name(),
            'leader_title' => 'Askofu',
            'registration_date' => fake()->date(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
