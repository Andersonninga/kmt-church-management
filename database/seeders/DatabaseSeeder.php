<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates ONLY the initial KMT Super Administrator.
 *
 * No Dioceses, Majimbo or Matawi are seeded: the organizational structure is
 * registered dynamically by KMT administrators through the application.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('KMT_ADMIN_EMAIL', 'admin@kmt.or.tz');

        $admin = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => env('KMT_ADMIN_NAME', 'KMT Super Administrator'),
                'password' => env('KMT_ADMIN_PASSWORD', 'ChangeMe@2026'),
                'role' => UserRole::SuperAdmin,
                'is_active' => true,
            ]
        );

        $this->command?->info("KMT Super Administrator: {$admin->email} (change the password after first login).");
    }
}
