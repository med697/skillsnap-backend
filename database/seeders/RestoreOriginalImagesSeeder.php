<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BeforeAfterProject;

class RestoreOriginalImagesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Restoring original images for Project 6...');
        
        $project = BeforeAfterProject::find(6);
        
        if (!$project) {
            $this->command->warn('Project 6 not found');
            return;
        }
        
        // Restore the original storage paths
        $project->update([
            'before_image_path' => '/storage/before_after_projects/KPFrato7S6nQXEHhYnM8uHpfHXkDhTS1xfOKEUDJ.png',
            'after_image_path' => '/storage/before_after_projects/afuh2SPckD8cRvBdvNbQXiG5FHksRs6Jlp4CN4WB.jpg',
        ]);
        
        $this->command->info("Restored Project 6 with original images:");
        $this->command->info("  Description: {$project->description}");
        $this->command->info("  Before: {$project->before_image_path}");
        $this->command->info("  After: {$project->after_image_path}");
        $this->command->info("  Before URL: {$project->before_image_url}");
        $this->command->info("  After URL: {$project->after_image_url}");
        
        $this->command->info("Original images restored! The URLs should now work with your server.");
    }
}


