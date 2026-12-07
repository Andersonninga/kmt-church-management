<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\Tawi;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => 'Password123',
            'role' => UserRole::TawiAdmin,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(['role' => UserRole::SuperAdmin]);
    }

    public function nationalAdmin(): static
    {
        return $this->state(['role' => UserRole::NationalAdmin]);
    }

    public function dioceseAdmin(Diocese $diocese): static
    {
        return $this->state(['role' => UserRole::DioceseAdmin, 'diocese_id' => $diocese->id]);
    }

    public function jimboAdmin(Jimbo $jimbo): static
    {
        return $this->state(['role' => UserRole::JimboAdmin, 'jimbo_id' => $jimbo->id]);
    }

    public function tawiAdmin(Tawi $tawi): static
    {
        return $this->state(['role' => UserRole::TawiAdmin, 'tawi_id' => $tawi->id]);
    }
}
