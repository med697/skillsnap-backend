<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BeforeAfterProject;

class FixLocalStorageProjectsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Fixing local storage projects to use external URLs...');
        
        // Find projects with localhost URLs (these are the problematic ones)
        $problematicProjects = BeforeAfterProject::where('before_image_path', 'like', '%localhost%')
            ->orWhere('after_image_path', 'like', '%localhost%')
            ->get();
        
        foreach ($problematicProjects as $project) {
            $this->command->info("Fixing project ID {$project->id}: {$project->description}");
            
            // Replace localhost URLs with external Unsplash URLs
            $externalImages = [
                'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=800&h=600&fit=crop',
                'https://images.unsplash.com/photo-1556909114-8b4b1c3c3c3c?w=800&h=600&fit=crop',
                'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800&h=600&fit=crop',
                'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=800&h=600&fit=crop',
                'https://images.unsplash.com/photo-1556909114-8b4b1c3c3c3c?w=800&h=600&fit=crop'
            ];
            
            // Get random images for before/after
            $beforeImage = $externalImages[array_rand($externalImages)];
            $afterImage = $externalImages[array_rand($externalImages)];
            
            // Update the project
            $project->update([
                'before_image_path' => $beforeImage,
                'after_image_path' => $afterImage,
            ]);
            
            $this->command->info("  Updated before: {$beforeImage}");
            $this->command->info("  Updated after: {$afterImage}");
        }
        
        $this->command->info('Fixed ' . $problematicProjects->count() . ' projects with local storage issues!');
        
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


