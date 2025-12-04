<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\JobOffer;
use App\Models\JobApplication;
use App\Models\WorkAgreement;
use Illuminate\Support\Str;

class WorkAgreementsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get accepted job applications
        $acceptedApplications = JobApplication::where('status', 'ACCEPTED')
            ->with(['jobOffer', 'worker'])
            ->get();
        
        if ($acceptedApplications->isEmpty()) {
            $this->command->warn('No accepted job applications found. Please run JobApplicationsSeeder first.');
            return;
        }

        $createdCount = 0;

        foreach ($acceptedApplications as $application) {
            $jobOffer = $application->jobOffer;
            $worker = $application->worker;
            
            // Calculate project duration (1-12 weeks)
            $durationWeeks = rand(1, 12);
            $startDate = now()->addDays(rand(1, 7));
            $endDate = $startDate->copy()->addWeeks($durationWeeks);
            
            // Calculate total price based on job offer budget and duration
            $basePrice = $jobOffer->budget_min + (($jobOffer->budget_max - $jobOffer->budget_min) * 0.7);
            $totalPrice = $basePrice * (1 + ($durationWeeks * 0.1)); // 10% increase per week
            
            // Generate project-specific details
            $projectDetails = $this->generateProjectDetails($jobOffer->title, $jobOffer->skills_required);
            
            // Determine agreement status
            $statuses = ['pending_worker_acceptance', 'pending_client_action', 'funded_waiting_completion', 'work_in_progress'];
            $status = $statuses[array_rand($statuses)];
            
            // Set timestamps based on status
            $clientSignedAt = null;
            $workerSignedAt = null;
            $workStartedAt = null;
            $workCompletedAt = null;
            
            if (in_array($status, ['funded_waiting_completion', 'work_in_progress'])) {
                $clientSignedAt = now()->subDays(rand(1, 5));
                $workerSignedAt = now()->subDays(rand(1, 3));
            }
            
            if ($status === 'work_in_progress') {
                $workStartedAt = now()->subDays(rand(1, 10));
            }
            
            if ($status === 'completed_paid') {
                $workStartedAt = now()->subDays(rand(15, 30));
                $workCompletedAt = now()->subDays(rand(1, 5));
            }

            $workAgreement = WorkAgreement::create([
                'client_id' => $jobOffer->client_id,
                'worker_id' => $worker->id,
                'job_offer_id' => $jobOffer->id,
                'application_id' => $application->id,
                'job_title' => $jobOffer->title,
                'job_description' => $projectDetails['description'],
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'total_price' => round($totalPrice, 2),
                'media_urls' => $projectDetails['media_urls'],
                'client_signed_at' => $clientSignedAt,
                'worker_signed_at' => $workerSignedAt,
                'status' => $status,
                'agreement_pdf_url' => $projectDetails['agreement_pdf_url'],
                'payment_intent_id' => $status !== 'pending_worker_acceptance' ? 'pi_' . Str::random(24) : null,
                'payment_status' => $this->getPaymentStatus($status),
                'proof_of_work_urls' => $this->getProofOfWorkUrls($status),
                'proof_description' => $this->getProofDescription($status, $jobOffer->title),
                'proof_submitted_at' => $status === 'work_in_progress' ? now()->subDays(rand(1, 5)) : null,
                'payment_made_at' => $status === 'completed_paid' ? now()->subDays(rand(1, 3)) : null,
                'work_started_at' => $workStartedAt,
                'work_completed_at' => $workCompletedAt,
                'escrow_amount' => $status !== 'pending_worker_acceptance' ? round($totalPrice * 0.9, 2) : null,
                'worker_payout_amount' => $status === 'completed_paid' ? round($totalPrice * 0.85, 2) : null,
                'platform_fee_amount' => $status === 'completed_paid' ? round($totalPrice * 0.05, 2) : null,
            ]);

            $createdCount++;
        }

        $this->command->info("Created {$createdCount} work agreements!");
    }

    private function generateProjectDetails(string $title, string $skills)
    {
        $projectTemplates = [
            [
                'description' => "This project involves building a comprehensive web application with modern technologies. The scope includes frontend development, backend API creation, database design, and third-party integrations. We'll follow agile development practices with regular check-ins and milestone deliveries.",
                'media_urls' => [
                    'https://via.placeholder.com/600x400/4CAF50/white?text=Project+Mockup+1',
                    'https://via.placeholder.com/600x400/2196F3/white?text=Project+Mockup+2',
                ],
                'agreement_pdf_url' => 'https://example.com/agreements/agreement_' . Str::random(10) . '.pdf',
            ],
            [
                'description' => "A full-stack development project focusing on scalability and performance. The application will handle high traffic and require robust security measures. We'll implement automated testing, CI/CD pipelines, and comprehensive documentation.",
                'media_urls' => [
                    'https://via.placeholder.com/600x400/FF9800/white?text=Architecture+Diagram',
                    'https://via.placeholder.com/600x400/9C27B0/white?text=Database+Schema',
                ],
                'agreement_pdf_url' => 'https://example.com/agreements/contract_' . Str::random(10) . '.pdf',
            ],
            [
                'description' => "Custom software development with focus on user experience and business logic implementation. The project includes requirements analysis, system design, development, testing, and deployment. Regular progress reports will be provided.",
                'media_urls' => [
                    'https://via.placeholder.com/600x400/E91E63/white?text=UI+Design',
                    'https://via.placeholder.com/600x400/00BCD4/white?text=API+Documentation',
                ],
                'agreement_pdf_url' => 'https://example.com/agreements/project_' . Str::random(10) . '.pdf',
            ],
        ];

        return $projectTemplates[array_rand($projectTemplates)];
    }

    private function getPaymentStatus(string $status)
    {
        switch ($status) {
            case 'pending_worker_acceptance':
            case 'pending_client_action':
                return 'pending';
            case 'funded_waiting_completion':
                return 'funded';
            case 'work_in_progress':
                return 'in_progress';
            case 'completed_paid':
                return 'completed';
            default:
                return 'pending';
        }
    }

    private function getProofOfWorkUrls(string $status)
    {
        if (!in_array($status, ['work_in_progress', 'completed_paid'])) {
            return null;
        }

        $urls = [
            'https://github.com/example/project-repo',
            'https://example.com/demo',
            'https://example.com/project-documentation',
        ];

        return array_slice($urls, 0, rand(1, 3));
    }

    private function getProofDescription(string $status, string $jobTitle)
    {
        if (!in_array($status, ['work_in_progress', 'completed_paid'])) {
            return null;
        }

        $descriptions = [
            "Completed {$jobTitle} with all requested features. The application is fully functional and ready for production deployment.",
            "Successfully delivered {$jobTitle} project. All requirements have been met and the code has been thoroughly tested.",
            "Finished development of {$jobTitle}. The project includes comprehensive documentation and is ready for handover.",
        ];

        return $descriptions[array_rand($descriptions)];
    }
}
