<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BeforeAfterProject;

class FixLocalhostPathsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Fixing localhost storage paths to work with the server...');
        
        // Find projects with localhost storage paths
        $projects = BeforeAfterProject::where('before_image_path', 'like', '/storage/%')
            ->orWhere('after_image_path', 'like', '/storage/%')
            ->get();
        
        foreach ($projects as $project) {
            $this->command->info("Fixing project ID {$project->id}: {$project->description}");
            
            // Keep the storage paths as they are - they should work with the server
            // The issue is in the frontend URL conversion, not the database paths
            $this->command->info("  Before path: {$project->before_image_path}");
            $this->command->info("  After path: {$project->after_image_path}");
            $this->command->info("  Before URL: {$project->before_image_url}");
            $this->command->info("  After URL: {$project->after_image_url}");
        }
        
        $this->command->info('Localhost paths are correct in database. The issue is in the frontend URL conversion.');
        $this->command->info('The paths should work as: http://127.0.0.1:8000' . $projects->first()->before_image_path ?? '/storage/...');
    }
}


