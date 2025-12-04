<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\BeforeAfterProject;
use App\Models\Media;

class CleanupPhotoUrlsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Cleaning up photo URLs to use consistent format...');
        
        // For external URLs (like Unsplash), we'll keep them as full URLs
        // For local storage, we'll use relative paths
        
        // Update BeforeAfterProject URLs to use full URLs (since they're external)
        $projects = BeforeAfterProject::all();
        foreach ($projects as $project) {
            // Keep external URLs as they are
            if (strpos($project->before_image_path, 'http') === 0) {
                $this->command->info("Project {$project->id}: Keeping external before URL");
            }
            if (strpos($project->after_image_path, 'http') === 0) {
                $this->command->info("Project {$project->id}: Keeping external after URL");
            }
        }
        
        // Update Media URLs - convert placeholder URLs to real ones
        $media = Media::where('url', 'like', '%placeholder%')->get();
        foreach ($media as $m) {
            $realImages = [
                'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=400&h=300&fit=crop',
                'https://images.unsplash.com/photo-1512941937669-90a1b58e7e9c?w=400&h=300&fit=crop',
                'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=400&h=300&fit=crop'
            ];
            
            // Get a random real image
            $randomImage = $realImages[array_rand($realImages)];
            $m->update(['url' => $randomImage]);
            $this->command->info("Updated media {$m->id} to use real image");
        }
        
        // Update user profile photos to use relative paths for local storage
        $users = User::where('profile_photo', 'like', '/storage/%')->get();
        foreach ($users as $user) {
            $this->command->info("User {$user->id}: profile_photo = {$user->profile_photo} (relative path - good)");
        }
        
        // Update user profile photos that are full URLs to relative paths
        $usersWithFullUrls = User::where('profile_photo', 'like', 'http%')->get();
        foreach ($usersWithFullUrls as $user) {
            // For external URLs, we'll keep them as full URLs
            $this->command->info("User {$user->id}: profile_photo = {$user->profile_photo} (external URL - keeping as is)");
        }
        
        $this->command->info('Photo URL cleanup completed!');
        $this->command->info('Summary:');
        $this->command->info('- External URLs (Unsplash, etc.) are kept as full URLs');
        $this->command->info('- Local storage paths are kept as relative paths');
        $this->command->info('- Placeholder URLs have been replaced with real images');
    }
}




