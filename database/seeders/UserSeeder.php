<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Create a test user
        User::updateOrCreate(
            ['email' => 'admin@atlas.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password123'),
            ]
        );

        // You can add more users here
        User::updateOrCreate(
            ['email' => 'user@atlas.com'],
            [
                'name' => 'Regular User',
                'password' => Hash::make('password123'),
            ]
        );
    }
}
