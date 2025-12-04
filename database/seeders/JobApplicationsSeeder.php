<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\JobOffer;
use App\Models\JobApplication;

class JobApplicationsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all workers and job offers
        $workers = User::where('role', 'TRAVAILLEUR')->get();
        $jobOffers = JobOffer::where('status', 'OPEN')->get();
        
        if ($workers->isEmpty() || $jobOffers->isEmpty()) {
            $this->command->warn('No workers or job offers found. Please run SampleUsersSeeder and JobOffersSeeder first.');
            return;
        }

        $coverLetterTemplates = [
            "I am excited to apply for this position. With my experience in {skills}, I believe I can deliver high-quality results that meet your requirements. I have successfully completed similar projects and I'm confident in my ability to exceed your expectations.",
            
            "Thank you for posting this opportunity. I have extensive experience in {skills} and have worked on projects similar to what you're looking for. I'm passionate about delivering clean, efficient code and would love to discuss how I can contribute to your project.",
            
            "I'm very interested in this project and believe my skills in {skills} make me a perfect fit. I have a strong track record of delivering projects on time and within budget, and I'm committed to providing excellent communication throughout the development process.",
            
            "This project aligns perfectly with my expertise in {skills}. I have the technical knowledge and experience needed to bring your vision to life. I'm detail-oriented, reliable, and always strive to exceed client expectations.",
            
            "I would love to work on this project! My background in {skills} has prepared me well for this type of work. I'm known for my problem-solving abilities and my commitment to writing maintainable, scalable code.",
        ];

        $statuses = ['PENDING', 'ACCEPTED', 'REJECTED', 'WITHDRAWN'];
        $statusWeights = [60, 20, 15, 5]; // 60% pending, 20% accepted, etc.

        $createdCount = 0;
        $acceptedCount = 0;

        foreach ($workers as $worker) {
            // Each worker applies to 2-4 random job offers
            $applicationsCount = rand(2, 4);
            $randomOffers = $jobOffers->random(min($applicationsCount, $jobOffers->count()));
            
            foreach ($randomOffers as $jobOffer) {
                // Skip if worker already applied to this job
                if (JobApplication::where('worker_id', $worker->id)
                    ->where('job_offer_id', $jobOffer->id)
                    ->exists()) {
                    continue;
                }

                // Extract skills from job offer
                $requiredSkills = explode(', ', $jobOffer->skills_required);
                $skillsText = implode(', ', array_slice($requiredSkills, 0, 3)); // Take first 3 skills
                
                // Generate cover letter
                $coverLetter = str_replace('{skills}', $skillsText, 
                    $coverLetterTemplates[array_rand($coverLetterTemplates)]
                );

                // Determine status with weighted random selection
                $status = $this->getWeightedRandomStatus($statuses, $statusWeights);
                
                // If accepted, mark the job offer as IN_PROGRESS
                if ($status === 'ACCEPTED') {
                    $jobOffer->update(['status' => 'IN_PROGRESS']);
                    $acceptedCount++;
                }

                JobApplication::create([
                    'job_offer_id' => $jobOffer->id,
                    'worker_id' => $worker->id,
                    'cover_letter' => $coverLetter,
                    'status' => $status,
                ]);
                
                $createdCount++;
            }
        }

        $this->command->info("Created {$createdCount} job applications!");
        $this->command->info("Accepted applications: {$acceptedCount}");
        $this->command->info("Job offers moved to IN_PROGRESS: {$acceptedCount}");
    }

    private function getWeightedRandomStatus(array $statuses, array $weights)
    {
        $totalWeight = array_sum($weights);
        $random = mt_rand(1, $totalWeight);
        
        $currentWeight = 0;
        foreach ($statuses as $index => $status) {
            $currentWeight += $weights[$index];
            if ($random <= $currentWeight) {
                return $status;
            }
        }
        
        return $statuses[0]; // Fallback to first status
    }
}
