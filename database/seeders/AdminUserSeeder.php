<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@lokapantau.id'],
            [
                'name' => 'Administrator LOKAPANTAU',
                'username' => 'admin',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'status' => 'active',
                'email_verified_at' => now(),
                'profile_completed_at' => now(),
                'avatar_color' => '#7c3aed',
            ]
        );
    }
}
