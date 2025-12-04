<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BeforeAfterProject;

class TestUrlsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Testing Project 6 URLs after APP_URL fix...');
        
        $project = BeforeAfterProject::find(6);
        
        if (!$project) {
            $this->command->warn('Project 6 not found');
            return;
        }
        
        $this->command->info("Project 6 URLs:");
        $this->command->info("  Description: {$project->description}");
        $this->command->info("  Before path: {$project->before_image_path}");
        $this->command->info("  After path: {$project->after_image_path}");
        $this->command->info("  Before URL: {$project->before_image_url}");
        $this->command->info("  After URL: {$project->after_image_url}");
        
        // Test if the URLs are now correct
        if (strpos($project->before_image_url, '127.0.0.1:8000') !== false) {
            $this->command->info("✅ URLs are now correctly pointing to 127.0.0.1:8000");
        } else {
            $this->command->warn("❌ URLs are still pointing to localhost");
        }
    }
}


