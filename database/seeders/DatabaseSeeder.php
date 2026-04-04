<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Admin account
        User::updateOrCreate(
            ['email' => 'admin@navs.edu.ph'],
            [
                'name'     => 'Admin User',
                'password' => Hash::make('admin1234'),
                'role'     => 'admin',
                'status'   => 'active',
            ]
        );
    }
}