<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Media;

class UpdatePortfolioImagesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $worker = User::find(3);
        
        if (!$worker || !$worker->portfolio) {
            $this->command->warn('Worker with ID 3 or portfolio not found.');
            return;
        }

        $workSamples = $worker->portfolio->sections()->where('type', 'WORK_SAMPLES')->first();
        
        if (!$workSamples) {
            $this->command->warn('Work samples section not found.');
            return;
        }

        $realImages = [
            'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=400&h=300&fit=crop',
            'https://images.unsplash.com/photo-1512941937669-90a1b58e7e9c?w=400&h=300&fit=crop',
            'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=400&h=300&fit=crop'
        ];

        $items = $workSamples->items;
        foreach ($items as $index => $item) {
            if (isset($realImages[$index])) {
                $media = $item->media()->first();
                if ($media) {
                    $media->update(['url' => $realImages[$index]]);
                    $this->command->info("Updated image for: {$item->title}");
                }
            }
        }

        $this->command->info('Updated portfolio images with real photos!');
    }
}




