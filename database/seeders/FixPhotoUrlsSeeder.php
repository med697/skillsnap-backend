<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\BeforeAfterProject;
use App\Models\Media;

class FixPhotoUrlsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Fixing photo URL issues...');
        
        // Check user profile photos
        $users = User::whereNotNull('profile_photo')->get();
        foreach ($users as $user) {
            $this->command->info("User {$user->id}: profile_photo = {$user->profile_photo}");
            $this->command->info("User {$user->id}: profile_photo_url = {$user->profile_photo_url}");
        }
        
        // Check before/after projects
        $projects = BeforeAfterProject::all();
        foreach ($projects as $project) {
            $this->command->info("Project {$project->id}: before = {$project->before_image_path}");
            $this->command->info("Project {$project->id}: after = {$project->after_image_path}");
            $this->command->info("Project {$project->id}: before_url = {$project->before_image_url}");
            $this->command->info("Project {$project->id}: after_url = {$project->after_image_url}");
        }
        
        // Check media URLs
        $media = Media::all();
        foreach ($media as $m) {
            $this->command->info("Media {$m->id}: url = {$m->url}");
        }
        
        $this->command->info('Photo URL check completed!');
    }
}




