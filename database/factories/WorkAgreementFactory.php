<?php

namespace Database\Factories;

use App\Models\WorkAgreement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\WorkAgreement>
 */
class WorkAgreementFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = WorkAgreement::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = $this->faker->dateTimeBetween('now', '+1 month');
        $endDate = $this->faker->dateTimeBetween($startDate, '+3 months');
        
        return [
            'client_id' => User::factory()->create(['role' => 'CLIENT'])->id,
            'worker_id' => User::factory()->create(['role' => 'TRAVAILLEUR'])->id,
            'job_title' => $this->faker->sentence(3),
            'job_description' => $this->faker->paragraph(3),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_price' => $this->faker->randomFloat(2, 50, 1000),
            'media_urls' => $this->faker->optional()->randomElements([
                'https://example.com/image1.jpg',
                'https://example.com/image2.jpg',
                'https://example.com/document.pdf'
            ], $this->faker->numberBetween(0, 3)),
            'status' => 'pending_worker_acceptance',
            'payment_status' => 'pending',
            'escrow_amount' => null,
            'worker_payout_amount' => null,
            'platform_fee_amount' => null,
            'client_refund_amount' => null,
            'payment_intent_id' => null,
            'payment_made_at' => null,
            'work_started_at' => null,
            'work_completed_at' => null,
            'proof_of_work_urls' => null,
            'proof_description' => null,
            'proof_submitted_at' => null,
            'dispute_reason' => null,
            'disputed_by' => null,
            'disputed_at' => null,
            'dispute_evidence' => null,
            'admin_decision' => null,
            'admin_decision_reason' => null,
            'admin_resolved_at' => null,
            'chat_logs' => null,
            'stripe_account_id' => null,
            'mangopay_account_id' => null,
        ];
    }

    /**
     * Indicate that the agreement is pending client action.
     */
    public function pendingClientAction(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending_client_action',
            'worker_signed_at' => now(),
        ]);
    }

    /**
     * Indicate that the agreement is funded and waiting completion.
     */
    public function funded(): static
    {
        $totalPrice = $attributes['total_price'] ?? 100.00;
        $platformFee = $totalPrice * 0.05;
        $escrowAmount = $totalPrice + $platformFee;
        
        return $this->state(fn (array $attributes) => [
            'status' => 'funded_waiting_completion',
            'payment_status' => 'completed',
            'escrow_amount' => $escrowAmount,
            'worker_payout_amount' => $totalPrice,
            'platform_fee_amount' => $platformFee,
            'payment_intent_id' => 'pi_test_' . $this->faker->uuid,
            'payment_made_at' => now(),
        ]);
    }

    /**
     * Indicate that the agreement is in progress.
     */
    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'work_in_progress',
            'work_started_at' => now(),
        ]);
    }

    /**
     * Indicate that the agreement is awaiting client review.
     */
    public function awaitingReview(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'awaiting_client_review',
            'proof_of_work_urls' => [
                'https://example.com/proof1.jpg',
                'https://example.com/proof2.jpg'
            ],
            'proof_description' => $this->faker->paragraph(2),
            'proof_submitted_at' => now(),
        ]);
    }

    /**
     * Indicate that the agreement is completed and paid.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed_paid',
            'work_completed_at' => now(),
        ]);
    }

    /**
     * Indicate that the agreement is disputed.
     */
    public function disputed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'disputed',
            'dispute_reason' => $this->faker->sentence(),
            'disputed_by' => $this->faker->randomElement(['client', 'worker']),
            'disputed_at' => now(),
            'dispute_evidence' => [
                'https://example.com/evidence1.pdf',
                'https://example.com/evidence2.jpg'
            ],
        ]);
    }

    /**
     * Indicate that the agreement is cancelled and refunded.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled_refunded',
            'client_refund_amount' => $attributes['total_price'] ?? 100.00,
            'admin_decision_reason' => $this->faker->sentence(),
            'admin_resolved_at' => now(),
        ]);
    }
}
