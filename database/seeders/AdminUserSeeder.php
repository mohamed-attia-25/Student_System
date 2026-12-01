<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'mohamedattia2509@gmail.com'],
            [
                'name' => 'AdminSystem',
                'first_name'  => 'Main',
                'second_name' => 'Admin',
                'third_name'  => 'System',
                'fourth_name' => 'Manager',
                'birth_date'  => NULL,
                'password' => Hash::make("admin123"),
                'role' => 'admin',
                'is_active' => true,
            ],
        );
    }
}
