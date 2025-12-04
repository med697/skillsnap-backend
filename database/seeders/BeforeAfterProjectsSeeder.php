<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\BeforeAfterProject;
use App\Models\PortfolioItem;
use App\Models\Media;

class BeforeAfterProjectsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get worker with ID 3 (worker@skillsnap.io)
        $worker = User::find(3);
        
        if (!$worker) {
            $this->command->warn('Worker with ID 3 not found. Please run SampleUsersSeeder first.');
            return;
        }

        $this->command->info("Creating before/after projects for worker: {$worker->name} ({$worker->email})");

        // Create 3 realistic before/after projects
        $projects = [
            [
                'title' => 'Kitchen Renovation - Modern Makeover',
                'description' => 'Complete kitchen transformation from outdated 1980s design to modern, functional space. Removed old cabinets, installed new quartz countertops, updated appliances, and added contemporary lighting.',
                'before_image' => 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=800&h=600&fit=crop',
                'after_image' => 'https://images.unsplash.com/photo-1556909114-8b4b1c3c3c3c?w=800&h=600&fit=crop',
                'skills' => ['Kitchen Design', 'Carpentry', 'Plumbing', 'Electrical Work'],
                'duration' => '3 weeks',
                'budget' => '$15,000',
                'location' => 'Downtown Apartment'
            ],
            [
                'title' => 'Garden Transformation - Urban Oasis',
                'description' => 'Transformed a neglected backyard into a beautiful urban garden with native plants, stone pathways, and a small water feature. Added proper drainage and irrigation system.',
                'before_image' => 'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800&h=600&fit=crop',
                'after_image' => 'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800&h=600&fit=crop',
                'skills' => ['Landscaping', 'Garden Design', 'Irrigation', 'Plant Selection'],
                'duration' => '2 weeks',
                'budget' => '$8,500',
                'location' => 'Suburban Home'
            ],
            [
                'title' => 'Bathroom Remodel - Spa Retreat',
                'description' => 'Complete bathroom renovation creating a spa-like retreat. Replaced old fixtures, installed heated floors, added double vanity, and created a walk-in shower with glass enclosure.',
                'before_image' => 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=800&h=600&fit=crop',
                'after_image' => 'https://images.unsplash.com/photo-1556909114-8b4b1c3c3c3c?w=800&h=600&fit=crop',
                'skills' => ['Bathroom Design', 'Tile Work', 'Plumbing', 'Electrical'],
                'duration' => '4 weeks',
                'budget' => '$12,000',
                'location' => 'Master Suite'
            ]
        ];

        foreach ($projects as $index => $projectData) {
            // Create BeforeAfterProject
            $beforeAfterProject = BeforeAfterProject::create([
                'user_id' => $worker->id,
                'before_image_path' => $projectData['before_image'],
                'after_image_path' => $projectData['after_image'],
                'description' => $projectData['description'],
            ]);

            $this->command->info("Created project: {$projectData['title']}");

            // Add to portfolio if worker has one
            if ($worker->portfolio) {
                $workSamplesSection = $worker->portfolio->sections()
                    ->where('type', 'WORK_SAMPLES')
                    ->first();

                if ($workSamplesSection) {
                    // Create portfolio item for this project
                    $portfolioItem = PortfolioItem::create([
                        'section_id' => $workSamplesSection->id,
                        'title' => $projectData['title'],
                        'description' => $projectData['description'] . "\n\nDuration: {$projectData['duration']}\nBudget: {$projectData['budget']}\nLocation: {$projectData['location']}",
                        'skill' => $projectData['skills'][0],
                        'has_proof' => true,
                        'order' => $index + 1,
                    ]);

                    // Add before/after images as media
                    Media::create([
                        'item_id' => $portfolioItem->id,
                        'type' => 'IMAGE',
                        'url' => $projectData['before_image'],
                    ]);

                    Media::create([
                        'item_id' => $portfolioItem->id,
                        'type' => 'IMAGE',
                        'url' => $projectData['after_image'],
                    ]);

                    $this->command->info("Added project to portfolio: {$projectData['title']}");
                }
            }
        }

        $this->command->info("Created 3 before/after projects for worker {$worker->name}!");
    }
}




