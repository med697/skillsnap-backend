<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Media;

class CheckPlaceholdersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Checking for placeholder URLs...');
        
        // Check for any placeholder URLs
        $placeholderMedia = Media::where('url', 'like', '%placeholder%')
            ->orWhere('url', 'like', '%via.placeholder%')
            ->orWhere('url', 'like', '%48x48%')
            ->get();
        
        $this->command->info("Found {$placeholderMedia->count()} placeholder media items");
        
        foreach ($placeholderMedia as $media) {
            $this->command->info("Media {$media->id}: {$media->url}");
        }
        
        // Check for empty or null URLs
        $emptyMedia = Media::whereNull('url')->orWhere('url', '')->get();
        $this->command->info("Found {$emptyMedia->count()} empty media items");
        
        foreach ($emptyMedia as $media) {
            $this->command->info("Empty media {$media->id}");
        }
        
        // Show all media URLs
        $allMedia = Media::all();
        $this->command->info("\nAll media URLs:");
        foreach ($allMedia as $media) {
            $this->command->info("Media {$media->id}: {$media->url}");
        }
    }
}


