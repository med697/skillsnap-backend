<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Interaction;
use Illuminate\Database\Seeder;

class InteractionsSeeder extends Seeder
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

        $this->command->info("Creating interactions between users...");

        $interactionCount = 0;

        // Create interactions (messages and project requests)
        foreach ($workers as $worker) {
            // Each worker gets 2-5 interactions
            $numInteractions = rand(2, 5);
            
            // Shuffle clients to get random ones
            $randomClients = $clients->shuffle()->take($numInteractions);

            foreach ($randomClients as $client) {
                // Create different interaction types: view, favorite, contact
                $types = ['view', 'favorite', 'contact'];
                
                foreach ($types as $type) {
                    // 60% chance to create this interaction type
                    if (rand(1, 10) <= 6) {
                        Interaction::firstOrCreate(
                            [
                                'worker_id' => $worker->id,
                                'client_id' => $client->id,
                                'type' => $type,
                            ],
                            [
                                'created_at' => now()->subDays(rand(1, 90)),
                                'updated_at' => now()->subDays(rand(1, 90)),
                            ]
                        );

                        $interactionCount++;
                    }
                }
            }

            $this->command->info("  ✓ Created interactions for {$worker->name}");
        }

        $this->command->info("Created {$interactionCount} interactions successfully!");
    }
}

