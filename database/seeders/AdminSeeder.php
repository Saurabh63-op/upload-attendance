<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates the first admin from ADMIN_NAME / ADMIN_EMAIL / ADMIN_PASSWORD in .env.
 * Safe to re-run: it never overwrites an existing user.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (!$email || !$password) {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD not set in .env — no admin created.');
            return;
        }

        User::firstOrCreate(
            ['email' => $email],
            ['name' => env('ADMIN_NAME', 'Admin'), 'password' => $password, 'role' => 'admin']
        );
    }
}
