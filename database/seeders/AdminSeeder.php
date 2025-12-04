<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@skillsnap.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('admin123456'),
                'role' => 'ADMIN',
                'city' => 'Admin City',
                'main_skill' => 'System Administration',
                'quality_score' => 5.0,
                'quality_feedback' => 'System Administrator',
                'username' => 'admin2',
                'banned' => false,
                'verification_status' => 'approved',
                'verified_at' => now(),
                'trust_flag' => true,
            ]
        );

        if ($admin->wasRecentlyCreated) {
            $this->command->info('Admin user created successfully!');
            $this->command->info('Email: admin@skillsnap.com');
            $this->command->info('Password: admin123456');
        } else {
            $this->command->info('Admin user already exists!');
        }
    }
} 