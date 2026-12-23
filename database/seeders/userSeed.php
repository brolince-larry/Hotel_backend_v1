<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class userSeed extends Seeder
{
    public function run(): void
    {
        // Demo accounts share a known password: never create them in production.
        if (app()->isProduction()) {
            $this->command?->warn('Skipping demo users in production.');
            return;
        }

        // Superadmin
        User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'superadmin',
            'sector' => null,
            'created_by' => null
        ]);

        // Admins
        User::create([
            'name' => 'Admin One',
            'email' => 'admin1@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'sector' => 'Management',
            'created_by' => 1
        ]);

        User::create([
            'name' => 'Admin Two',
            'email' => 'admin2@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'sector' => 'Operations',
            'created_by' => 1
        ]);

        // Workers
        User::create([
            'name' => 'John Worker',
            'email' => 'worker1@example.com',
            'password' => Hash::make('password123'),
            'role' => 'worker',
            'sector' => 'Kitchen',
            'created_by' => 2
        ]);

        User::create([
            'name' => 'Jane Worker',
            'email' => 'worker2@example.com',
            'password' => Hash::make('password123'),
            'role' => 'worker',
            'sector' => 'Service',
            'created_by' => 3
        ]);

        // Cashier
        User::create([
            'name' => 'Cashier One',
            'email' => 'cashier@example.com',
            'password' => Hash::make('password123'),
            'role' => 'cashier',
            'sector' => 'POS',
            'created_by' => 2
        ]);
    }
}
