<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed the application's users (admin, reseller, and dummy user).
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Admin User',
                'email' => 'admin@gmail.com',
                'role' => 'admin',
                'is_active' => true,
                'password' => Hash::make('password'),
            ],
            [
                'name' => 'Reseller User',
                'email' => 'reseller@gmail.com',
                'role' => 'reseller',
                'is_active' => true,
                'password' => Hash::make('password'),
            ],
            [
                'name' => 'Dummy User',
                'email' => 'user@gmail.com',
                'role' => 'reseller',
                'is_active' => true,
                'password' => Hash::make('password'),
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                $user
            );
        }

        if ($this->command) {
            $this->command->info('Seeded User Credentials:');
            $this->command->table(
                ['Role', 'Name', 'Email', 'Password'],
                [
                    ['Admin', 'Admin User', 'admin@gmail.com', 'password'],
                    ['Reseller', 'Reseller User', 'reseller@gmail.com', 'password'],
                    ['Reseller (Dummy)', 'Dummy User', 'user@gmail.com', 'password'],
                ]
            );
        }
    }
}
