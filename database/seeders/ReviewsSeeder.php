<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Review;
use Illuminate\Database\Seeder;

class ReviewsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get workers and clients
        $workers = User::where('role', 'TRAVAILLEUR')->get();
        $clients = User::where('role', 'CLIENT')->get();

        if ($workers->isEmpty() || $clients->isEmpty()) {
            $this->command->warn('No workers or clients found. Please run SampleUsersSeeder first.');
            return;
        }

        $this->command->info("Creating reviews for workers...");

        $reviewCount = 0;

        // Create reviews for each worker from multiple clients
        foreach ($workers as $worker) {
            // Each worker gets 3-8 reviews
            $numReviews = rand(3, 8);
            
            // Shuffle clients to get random ones
            $randomClients = $clients->shuffle()->take($numReviews);

            foreach ($randomClients as $client) {
                $rating = $this->getRatingForWorker($worker);
                $comment = $this->getCommentForRating($rating, $worker->main_skill);

                Review::firstOrCreate(
                    [
                        'user_id' => $worker->id,
                        'client_id' => $client->id,
                    ],
                    [
                        'rating' => $rating,
                        'content' => $comment,
                        'created_at' => now()->subDays(rand(1, 180)),
                        'updated_at' => now()->subDays(rand(1, 180)),
                    ]
                );

                $reviewCount++;
            }

            $this->command->info("  ✓ Created reviews for {$worker->name}");
        }

        $this->command->info("Created {$reviewCount} reviews successfully!");
    }

    private function getRatingForWorker(User $worker): int
    {
        // Workers with verified skills get higher ratings
        $baseRating = $worker->verification_status === 'approved' ? 4 : 3;
        
        // Add some variation
        return rand($baseRating, 5);
    }

    private function getCommentForRating(int $rating, ?string $skill): string
    {
        $skillName = $skill ?? 'work';

        $comments = [
            5 => [
                "Outstanding {$skillName} work! Exceeded all expectations. Highly recommend!",
                "Excellent professional! Very skilled in {$skillName}. Will definitely hire again.",
                "Perfect {$skillName} service! Quality work, on time, and professional.",
                "Amazing work! Best {$skillName} professional I've worked with. 5 stars!",
                "Exceptional {$skillName} skills! Clean, efficient, and professional service.",
            ],
            4 => [
                "Great {$skillName} work! Very professional and reliable.",
                "Good quality {$skillName} service. Would recommend to others.",
                "Satisfied with the {$skillName} work. Professional and timely.",
                "Solid {$skillName} professional. Good communication and work quality.",
                "Nice work on {$skillName} project. Professional service.",
            ],
            3 => [
                "Decent {$skillName} work. Met expectations.",
                "Average {$skillName} service. Work was completed as expected.",
                "Acceptable {$skillName} work. No major issues.",
                "Standard {$skillName} service. Satisfactory results.",
            ],
            2 => [
                "Below average {$skillName} work. Some issues encountered.",
                "Had some problems with {$skillName} service.",
            ],
            1 => [
                "Poor {$skillName} service. Would not recommend.",
                "Unsatisfactory work quality.",
            ],
        ];

        $ratingComments = $comments[$rating] ?? $comments[3];
        return $ratingComments[array_rand($ratingComments)];
    }
}

