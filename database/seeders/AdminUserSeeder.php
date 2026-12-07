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
            ['email' => 'admin@nahya.com'],
            [
                'name' => 'Nahya Admin',
                'username' => 'admin',
                'password' => Hash::make('Admin@12345'),
                'role' => 'admin',
                'phone' => '052-000-0001',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff@nahya.com'],
            [
                'name' => 'Nahya Staff',
                'username' => 'staff',
                'password' => Hash::make('Staff@12345'),
                'role' => 'staff',
                'phone' => '052-000-0002',
                'is_active' => true,
            ]
        );
    }
}
