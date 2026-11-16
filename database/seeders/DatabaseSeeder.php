<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // The first administrator is created only when there is none, and an
        // existing account is never changed (this seeder runs on every deploy).
        // Password: ADMIN_INITIAL_PASSWORD if set, otherwise a random one that
        // is printed once. Change it after the first sign-in.
        if (!User::where('role', 'admin')->exists()) {
            $email    = env('ADMIN_INITIAL_EMAIL', 'admin@gmail.com');
            $password = env('ADMIN_INITIAL_PASSWORD') ?: Str::password(14, symbols: false);
            User::firstOrCreate(['email' => $email], [
                'name'     => 'Admin',
                'password' => Hash::make($password),
                'role'     => 'admin',
                'status'   => 'active',
                'can_publish' => true,
            ]);
            $this->command?->warn("First administrator: {$email} / {$password}  (change this password after signing in)");
        }

        $this->call(StrandSeeder::class);
    }
}