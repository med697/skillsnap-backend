<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BeforeAfterProject;

class FixProject6Seeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Fixing Project 6 with localhost storage paths...');
        
        $project = BeforeAfterProject::find(6);
        
        if (!$project) {
            $this->command->warn('Project 6 not found');
            return;
        }
        
        $this->command->info("Current project 6:");
        $this->command->info("  Description: {$project->description}");
        $this->command->info("  Before: {$project->before_image_path}");
        $this->command->info("  After: {$project->after_image_path}");
        
        // Update with external URLs
        $project->update([
            'before_image_path' => 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=800&h=600&fit=crop',
            'after_image_path' => 'https://images.unsplash.com/photo-1556909114-8b4b1c3c3c3c?w=800&h=600&fit=crop',
        ]);
        
        $this->command->info("Updated project 6:");
        $this->command->info("  Before: {$project->before_image_path}");
        $this->command->info("  After: {$project->after_image_path}");
        
        $this->command->info("Project 6 fixed successfully!");
        
        // Show all projects after fix
        $this->command->info("\nAll before/after projects:");
        $allProjects = BeforeAfterProject::all();
        foreach ($allProjects as $project) {
            $this->command->info("Project {$project->id}: {$project->description}");
            $this->command->info("  Before: {$project->before_image_url}");
            $this->command->info("  After: {$project->after_image_url}");
        }
    }
}


