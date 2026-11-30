<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@hpp.local'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('123123123'),
                'email_verified_at' => now(),
            ]
        );
    }
}