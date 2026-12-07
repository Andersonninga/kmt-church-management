<?php

namespace Database\Factories;

use App\Models\Jimbo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Tawi>
 */
class TawiFactory extends Factory
{
    public function definition(): array
    {
        return [
            'jimbo_id' => Jimbo::factory(),
            'code' => 'TST-T-'.fake()->unique()->numerify('######'),
            'name' => 'Tawi la '.fake()->unique()->streetName(),
            'region' => fake()->randomElement(config('kmt.regions')),
            'district' => fake()->city(),
            'leader_name' => fake()->name(),
            'leader_title' => 'Mchungaji',
            'registration_date' => fake()->date(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
