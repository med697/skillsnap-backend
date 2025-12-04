<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\JobOffer;

class JobOffersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all clients
        $clients = User::where('role', 'CLIENT')->get();
        
        if ($clients->isEmpty()) {
            $this->command->warn('No clients found. Please run SampleUsersSeeder first.');
            return;
        }

        $jobOffers = [
            [
                'title' => 'Laravel E-commerce Website Development',
                'description' => 'We need a skilled Laravel developer to build a complete e-commerce platform with payment integration, inventory management, and admin dashboard. The project includes user authentication, product catalog, shopping cart, order management, and Stripe payment integration.',
                'skills_required' => 'Laravel, PHP, MySQL, Vue.js, Stripe API, Bootstrap',
                'budget_min' => 2500.00,
                'budget_max' => 4000.00,
                'status' => 'OPEN',
            ],
            [
                'title' => 'React Native Mobile App Backend',
                'description' => 'Looking for a backend developer to create RESTful APIs for a React Native mobile application. The backend should handle user authentication, real-time notifications, file uploads, and data synchronization.',
                'skills_required' => 'Laravel, PHP, MySQL, Redis, WebSocket, AWS S3',
                'budget_min' => 1800.00,
                'budget_max' => 3000.00,
                'status' => 'OPEN',
            ],
            [
                'title' => 'WordPress Custom Plugin Development',
                'description' => 'We need a WordPress plugin that integrates with our CRM system. The plugin should handle customer data synchronization, automated email campaigns, and custom post types.',
                'skills_required' => 'WordPress, PHP, MySQL, REST API, JavaScript',
                'budget_min' => 800.00,
                'budget_max' => 1500.00,
                'status' => 'OPEN',
            ],
            [
                'title' => 'Data Analytics Dashboard',
                'description' => 'Create an interactive dashboard for business intelligence and data visualization. The dashboard should connect to multiple data sources and provide real-time analytics.',
                'skills_required' => 'Python, Django, React, D3.js, PostgreSQL, Chart.js',
                'budget_min' => 3000.00,
                'budget_max' => 5000.00,
                'status' => 'OPEN',
            ],
            [
                'title' => 'API Integration and Microservices',
                'description' => 'We need to integrate multiple third-party APIs and create microservices architecture. The project involves API design, data transformation, and service orchestration.',
                'skills_required' => 'Node.js, Express, MongoDB, Docker, Kubernetes, REST API',
                'budget_min' => 2200.00,
                'budget_max' => 3500.00,
                'status' => 'OPEN',
            ],
            [
                'title' => 'E-learning Platform Development',
                'description' => 'Build a comprehensive e-learning platform with course management, video streaming, quizzes, certificates, and payment processing.',
                'skills_required' => 'Laravel, PHP, MySQL, Vue.js, FFmpeg, Stripe API',
                'budget_min' => 4000.00,
                'budget_max' => 6000.00,
                'status' => 'OPEN',
            ],
            [
                'title' => 'Inventory Management System',
                'description' => 'Develop a web-based inventory management system with barcode scanning, stock tracking, supplier management, and reporting features.',
                'skills_required' => 'Laravel, PHP, MySQL, JavaScript, Bootstrap, Barcode API',
                'budget_min' => 1500.00,
                'budget_max' => 2500.00,
                'status' => 'OPEN',
            ],
            [
                'title' => 'Real Estate Website with Advanced Search',
                'description' => 'Create a real estate website with advanced property search, map integration, virtual tours, and lead management system.',
                'skills_required' => 'Laravel, PHP, MySQL, Vue.js, Google Maps API, Image Processing',
                'budget_min' => 2800.00,
                'budget_max' => 4500.00,
                'status' => 'OPEN',
            ],
            [
                'title' => 'Social Media Management Tool',
                'description' => 'Build a tool for managing multiple social media accounts, scheduling posts, analytics tracking, and content calendar.',
                'skills_required' => 'Laravel, PHP, MySQL, Vue.js, Social Media APIs, Cron Jobs',
                'budget_min' => 2000.00,
                'budget_max' => 3200.00,
                'status' => 'OPEN',
            ],
            [
                'title' => 'Healthcare Management System',
                'description' => 'Develop a HIPAA-compliant healthcare management system with patient records, appointment scheduling, billing, and reporting.',
                'skills_required' => 'Laravel, PHP, MySQL, Vue.js, HIPAA Compliance, Encryption',
                'budget_min' => 5000.00,
                'budget_max' => 8000.00,
                'status' => 'OPEN',
            ],
        ];

        $createdCount = 0;
        foreach ($clients as $client) {
            // Create 2-3 job offers per client
            $offersCount = rand(2, 3);
            $clientOffers = array_slice($jobOffers, 0, $offersCount);
            
            foreach ($clientOffers as $offerData) {
                JobOffer::create([
                    'client_id' => $client->id,
                    'title' => $offerData['title'],
                    'description' => $offerData['description'],
                    'skills_required' => $offerData['skills_required'],
                    'budget_min' => $offerData['budget_min'],
                    'budget_max' => $offerData['budget_max'],
                    'status' => $offerData['status'],
                ]);
                $createdCount++;
            }
            
            // Remove used offers to avoid duplicates
            $jobOffers = array_slice($jobOffers, $offersCount);
        }

        $this->command->info("Created {$createdCount} job offers for " . $clients->count() . " clients!");
    }
}






