<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class SampleUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create Admin User
        $admin = User::firstOrCreate(
            ['email' => 'admin@skillsnap.io'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password123'),
                'city' => 'New York',
                'role' => 'ADMIN',
                'main_skill' => 'Administration',
                'quality_score' => 5.0,
                'quality_feedback' => 'System administrator',
                'username' => 'admin',
                'banned' => false,
                'ban_reason' => null,
                'verification_status' => 'approved',
                'verification_note' => 'System admin account',
                'cin_document_url' => null,
                'face_photo_url' => null,
                'verified_at' => now(),
                'signature_token' => null,
                'hourly_rate' => null,
                'profile_photo' => null,
                'phone' => '+1-555-0001',
                'bio' => 'System administrator for SkillSnap platform',
                'trust_flag' => true,
                'stripe_account_id' => null,
            ]
        );

        if ($admin->wasRecentlyCreated) {
            $this->command->info("Admin user created: {$admin->email} (password: password123)");
        }

        // Create Client User
        $client = User::firstOrCreate(
            ['email' => 'client@skillsnap.io'],
            [
                'name' => 'John Client',
                'password' => Hash::make('password123'),
                'city' => 'Los Angeles',
                'role' => 'CLIENT',
                'main_skill' => 'Project Management',
                'quality_score' => 4.8,
                'quality_feedback' => 'Reliable client with good communication',
                'username' => 'johnclient',
                'banned' => false,
                'ban_reason' => null,
                'verification_status' => 'approved',
                'verification_note' => 'Verified business client',
                'cin_document_url' => 'https://example.com/cin/john.pdf',
                'face_photo_url' => 'https://example.com/photos/john.jpg',
                'verified_at' => now(),
                'signature_token' => 'sig_' . uniqid(),
                'hourly_rate' => null,
                'profile_photo' => 'https://example.com/profile/john.jpg',
                'phone' => '+1-555-0002',
                'bio' => 'Business owner looking for skilled workers for various projects',
                'trust_flag' => true,
                'stripe_account_id' => null,
            ]
        );

        if ($client->wasRecentlyCreated) {
            $this->command->info("Client user created: {$client->email} (password: password123)");
        }

        // Create Worker User
        $worker = User::firstOrCreate(
            ['email' => 'worker@skillsnap.io'],
            [
                'name' => 'Sarah Worker',
                'password' => Hash::make('password123'),
                'city' => 'Chicago',
                'role' => 'TRAVAILLEUR',
                'main_skill' => 'Plumbing',
                'quality_score' => 4.9,
                'quality_feedback' => 'Excellent work quality and reliability',
                'username' => 'sarahworker',
                'banned' => false,
                'ban_reason' => null,
                'verification_status' => 'approved',
                'verification_note' => 'Licensed plumber with 10+ years experience',
                'cin_document_url' => 'https://example.com/cin/sarah.pdf',
                'face_photo_url' => 'https://example.com/photos/sarah.jpg',
                'verified_at' => now(),
                'signature_token' => 'sig_' . uniqid(),
                'hourly_rate' => 45.00,
                'profile_photo' => 'https://example.com/profile/sarah.jpg',
                'phone' => '+1-555-0003',
                'bio' => 'Licensed plumber with over 10 years of experience in residential and commercial plumbing',
                'trust_flag' => true,
                'stripe_account_id' => null,
            ]
        );

        if ($worker->wasRecentlyCreated) {
            $this->command->info("Worker user created: {$worker->email} (password: password123)");
        }

        // Create additional sample users for testing
        $this->createAdditionalUsers();

        $this->command->info('Sample users created successfully!');
        $this->command->info('You can now login with any of these accounts using password: password123');
    }

    private function createAdditionalUsers(): void
    {
        // Create additional clients
        $clients = [
            [
                'name' => 'Maria Garcia',
                'email' => 'maria@skillsnap.io',
                'username' => 'mariagarcia',
                'city' => 'Miami',
                'main_skill' => 'Interior Design',
                'bio' => 'Interior designer looking for skilled contractors',
                'phone' => '+1-555-0004',
            ],
            [
                'name' => 'David Chen',
                'email' => 'david@skillsnap.io',
                'username' => 'davidchen',
                'city' => 'Seattle',
                'main_skill' => 'Software Development',
                'bio' => 'Tech startup founder needing various skilled workers',
                'phone' => '+1-555-0005',
            ],
        ];

        foreach ($clients as $clientData) {
            User::firstOrCreate(
                ['email' => $clientData['email']],
                array_merge($clientData, [
                    'password' => Hash::make('password123'),
                    'role' => 'CLIENT',
                    'quality_score' => fake()->randomFloat(2, 4.0, 5.0),
                    'quality_feedback' => 'Good client',
                    'banned' => false,
                    'verification_status' => 'approved',
                    'verified_at' => now(),
                    'signature_token' => 'sig_' . uniqid(),
                    'trust_flag' => true,
                ])
            );
        }

        // Create additional workers
        $workers = [
            [
                'name' => 'Mike Johnson',
                'email' => 'mike@skillsnap.io',
                'username' => 'mikejohnson',
                'city' => 'Austin',
                'main_skill' => 'Electrical',
                'hourly_rate' => 55.00,
                'bio' => 'Master electrician with 15 years experience',
                'phone' => '+1-555-0006',
            ],
            [
                'name' => 'Lisa Thompson',
                'email' => 'lisa@skillsnap.io',
                'username' => 'lisathompson',
                'city' => 'Denver',
                'main_skill' => 'Carpentry',
                'hourly_rate' => 40.00,
                'bio' => 'Skilled carpenter specializing in custom furniture',
                'phone' => '+1-555-0007',
            ],
            [
                'name' => 'Carlos Rodriguez',
                'email' => 'carlos@skillsnap.io',
                'username' => 'carlosrodriguez',
                'city' => 'Phoenix',
                'main_skill' => 'Painting',
                'hourly_rate' => 35.00,
                'bio' => 'Professional painter with attention to detail',
                'phone' => '+1-555-0008',
            ],
        ];

        foreach ($workers as $workerData) {
            User::firstOrCreate(
                ['email' => $workerData['email']],
                array_merge($workerData, [
                    'password' => Hash::make('password123'),
                    'role' => 'TRAVAILLEUR',
                    'quality_score' => fake()->randomFloat(2, 4.0, 5.0),
                    'quality_feedback' => 'Reliable worker',
                    'banned' => false,
                    'verification_status' => 'approved',
                    'verified_at' => now(),
                    'signature_token' => 'sig_' . uniqid(),
                    'trust_flag' => true,
                ])
            );
        }

        $this->command->info('Additional sample users created: 2 clients, 3 workers');
    }
}
