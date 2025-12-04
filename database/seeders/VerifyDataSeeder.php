<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class VerifyDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $worker = User::find(3);
        
        if (!$worker) {
            $this->command->warn('Worker with ID 3 not found.');
            return;
        }

        $this->command->info("Worker: {$worker->name} ({$worker->email})");
        
        $this->command->info("Before/After Projects:");
        foreach ($worker->beforeAfterProjects as $project) {
            $this->command->info("- {$project->description}");
            $this->command->info("  Before: {$project->before_image_url}");
            $this->command->info("  After: {$project->after_image_url}");
        }
        
        $this->command->info("\nPortfolio Items:");
        if ($worker->portfolio) {
            $workSamples = $worker->portfolio->sections()->where('type', 'WORK_SAMPLES')->first();
            if ($workSamples) {
                foreach ($workSamples->items as $item) {
                    $this->command->info("- {$item->title}");
                    foreach ($item->media as $media) {
                        $this->command->info("  Media: {$media->url}");
                    }
                }
            }
        }
    }
}




