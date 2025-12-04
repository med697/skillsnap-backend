<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Media;

class FixPortfolioPlaceholdersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Fixing portfolio placeholder images...');
        
        // Find all media with placeholder URLs
        $placeholderMedia = Media::where('url', 'like', '%placeholder%')
            ->orWhere('url', 'like', '%via.placeholder%')
            ->get();
        
        $this->command->info("Found {$placeholderMedia->count()} placeholder media items");
        
        // Replace with real Unsplash images
        $realImages = [
            'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=400&h=300&fit=crop',
            'https://images.unsplash.com/photo-1512941937669-90a1b58e7e9c?w=400&h=300&fit=crop',
            'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=400&h=300&fit=crop',
            'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop',
            'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=400&h=300&fit=crop',
            'https://images.unsplash.com/photo-1556909114-8b4b1c3c3c3c?w=400&h=300&fit=crop'
        ];
        
        foreach ($placeholderMedia as $index => $media) {
            $newUrl = $realImages[$index % count($realImages)];
            $media->update(['url' => $newUrl]);
            $this->command->info("Updated media {$media->id}: {$newUrl}");
        }
        
        // Also check for any media with empty or null URLs
        $emptyMedia = Media::whereNull('url')->orWhere('url', '')->get();
        
        foreach ($emptyMedia as $index => $media) {
            $newUrl = $realImages[$index % count($realImages)];
            $media->update(['url' => $newUrl]);
            $this->command->info("Fixed empty media {$media->id}: {$newUrl}");
        }
        
        $this->command->info('Portfolio placeholder images fixed!');
        
        // Show all media for the worker
        $worker = User::find(3);
        if ($worker && $worker->portfolio) {
            $this->command->info("\nWorker portfolio media:");
            $workSamples = $worker->portfolio->sections()->where('type', 'WORK_SAMPLES')->first();
            if ($workSamples) {
                foreach ($workSamples->items as $item) {
                    $this->command->info("Item: {$item->title}");
                    foreach ($item->media as $media) {
                        $this->command->info("  Media: {$media->url}");
                    }
                }
            }
        }
    }
}


