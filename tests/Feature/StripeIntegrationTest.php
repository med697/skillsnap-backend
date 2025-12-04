<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\WorkAgreement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Config;
use App\Services\InterfacesServices\StripeServiceInterface;
use App\Services\ImplementationsServices\MockStripeService;

class StripeIntegrationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Mock Stripe configuration for testing
        Config::set('services.stripe.secret', 'sk_test_mock');
        Config::set('services.stripe.public', 'pk_test_mock');
        Config::set('services.stripe.webhook_secret', 'whsec_mock');
        
        // Bind mock service for testing
        $this->app->bind(StripeServiceInterface::class, MockStripeService::class);
    }

    /** @test */
    public function it_can_create_payment_intent_for_agreement()
    {
        $client = User::factory()->create(['role' => 'CLIENT']);
        $worker = User::factory()->create(['role' => 'TRAVAILLEUR']);
        
        $agreement = WorkAgreement::factory()->create([
            'client_id' => $client->id,
            'worker_id' => $worker->id,
            'status' => 'pending_client_action',
            'total_price' => 100.00,
        ]);

        // Create a token for the client
        $token = $client->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ])->postJson('/api/payments/create-intent', [
            'agreement_id' => $agreement->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'success',
                    'payment_intent_id',
                    'client_secret',
                    'amount',
                    'currency'
                ]
            ]);

        // Verify agreement was updated with escrow amounts
        $agreement->refresh();
        $this->assertEquals(105.00, $agreement->escrow_amount); // 100 + 5% fee
        $this->assertEquals(5.00, $agreement->platform_fee_amount);
        $this->assertEquals(100.00, $agreement->worker_payout_amount);
    }

    /** @test */
    public function it_can_setup_stripe_connect_for_worker()
    {
        $worker = User::factory()->create(['role' => 'TRAVAILLEUR']);

        // Create a token for the worker
        $token = $worker->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ])->postJson('/api/payments/setup-stripe-connect', [
            'country' => 'US',
            'email' => $worker->email,
            'business_type' => 'individual',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'account_id',
                    'onboarding_url',
                    'requirements'
                ]
            ]);

        // Verify user was updated with Stripe account ID
        $worker->refresh();
        $this->assertNotNull($worker->stripe_account_id);
    }

    /** @test */
    public function it_can_get_stripe_connect_status()
    {
        $worker = User::factory()->create([
            'role' => 'TRAVAILLEUR',
            'stripe_account_id' => 'acct_test123'
        ]);

        // Create a token for the worker
        $token = $worker->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ])->getJson('/api/payments/stripe-connect-status');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'has_account',
                    'account_id',
                    'charges_enabled',
                    'payouts_enabled',
                    'requirements'
                ]
            ]);
    }

    /** @test */
    public function it_can_confirm_payment()
    {
        $client = User::factory()->create(['role' => 'CLIENT']);
        $worker = User::factory()->create(['role' => 'TRAVAILLEUR']);
        
        $agreement = WorkAgreement::factory()->create([
            'client_id' => $client->id,
            'worker_id' => $worker->id,
            'status' => 'pending_client_action',
            'total_price' => 100.00,
        ]);

        // Create a token for the client
        $token = $client->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ])->postJson('/api/payments/confirm', [
            'agreement_id' => $agreement->id,
            'payment_intent_id' => 'pi_test123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'payment_intent_id',
                    'payment_status',
                    'payment_made_at',
                    'status'
                ]
            ]);

        // Verify agreement status was updated
        $agreement->refresh();
        $this->assertEquals('funded_waiting_completion', $agreement->status);
        $this->assertEquals('completed', $agreement->payment_status);
    }

    /** @test */
    public function it_can_release_payment_to_worker()
    {
        $client = User::factory()->create(['role' => 'CLIENT']);
        $worker = User::factory()->create([
            'role' => 'TRAVAILLEUR',
            'stripe_account_id' => 'acct_test123'
        ]);
        
        $agreement = WorkAgreement::factory()->create([
            'client_id' => $client->id,
            'worker_id' => $worker->id,
            'status' => 'awaiting_client_review',
            'worker_payout_amount' => 100.00,
        ]);

        // Create a token for the client
        $token = $client->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ])->postJson('/api/payments/release', [
            'agreement_id' => $agreement->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'status',
                    'work_completed_at'
                ]
            ]);

        // Verify agreement status was updated
        $agreement->refresh();
        $this->assertEquals('completed_paid', $agreement->status);
    }

    /** @test */
    public function it_can_process_refund_as_admin()
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $client = User::factory()->create(['role' => 'CLIENT']);
        $worker = User::factory()->create(['role' => 'TRAVAILLEUR']);
        
        $agreement = WorkAgreement::factory()->create([
            'client_id' => $client->id,
            'worker_id' => $worker->id,
            'payment_intent_id' => 'pi_test123',
            'status' => 'disputed',
        ]);

        // Create a token for the admin
        $token = $admin->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ])->postJson('/api/admin/payments/refund', [
            'agreement_id' => $agreement->id,
            'refund_amount' => 100.00,
            'refund_reason' => 'Dispute resolved in client favor',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'status',
                    'client_refund_amount',
                    'admin_decision_reason',
                    'admin_resolved_at'
                ]
            ]);

        // Verify agreement status was updated
        $agreement->refresh();
        $this->assertEquals('cancelled_refunded', $agreement->status);
        $this->assertEquals(100.00, $agreement->client_refund_amount);
    }

    /** @test */
    public function it_can_get_payment_status()
    {
        $client = User::factory()->create(['role' => 'CLIENT']);
        $worker = User::factory()->create(['role' => 'TRAVAILLEUR']);
        
        $agreement = WorkAgreement::create([
            'client_id' => $client->id,
            'worker_id' => $worker->id,
            'job_title' => 'Test Job',
            'job_description' => 'Test Description',
            'start_date' => now(),
            'end_date' => now()->addDays(7),
            'total_price' => 100.00,
            'status' => 'funded_waiting_completion',
            'payment_status' => 'completed',
            'escrow_amount' => 105.00,
            'worker_payout_amount' => 100.00,
            'platform_fee_amount' => 5.00,
        ]);

        // Create a token for the client
        $token = $client->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ])->getJson("/api/payments/{$agreement->id}/status");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'agreement_id',
                    'payment_status',
                    'escrow_amount',
                    'worker_payout_amount',
                    'client_refund_amount',
                    'payment_made_at',
                    'status'
                ]
            ]);
    }

    /** @test */
    public function it_can_get_payment_statistics_as_admin()
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);

        // Create a token for the admin
        $token = $admin->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ])->getJson('/api/admin/payments/statistics');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'total_escrow_amount',
                    'total_worker_payouts',
                    'total_platform_fees',
                    'total_refunds',
                    'pending_escrow',
                    'disputed_amount'
                ]
            ]);
    }

    /** @test */
    public function it_prevents_unauthorized_payment_creation()
    {
        $worker = User::factory()->create(['role' => 'TRAVAILLEUR']);
        $otherClient = User::factory()->create(['role' => 'CLIENT']);
        
        $agreement = WorkAgreement::factory()->create([
            'client_id' => $otherClient->id,
            'worker_id' => $worker->id,
            'status' => 'pending_client_action',
        ]);

        // Create a token for the worker (who is not the client)
        $token = $worker->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ])->postJson('/api/payments/create-intent', [
            'agreement_id' => $agreement->id,
        ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function it_prevents_unauthorized_refund_processing()
    {
        $client = User::factory()->create(['role' => 'CLIENT']);
        $worker = User::factory()->create(['role' => 'TRAVAILLEUR']);
        
        $agreement = WorkAgreement::factory()->create([
            'client_id' => $client->id,
            'worker_id' => $worker->id,
        ]);

        // Create a token for the client (who is not an admin)
        $token = $client->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ])->postJson('/api/admin/payments/refund', [
            'agreement_id' => $agreement->id,
            'refund_amount' => 100.00,
            'refund_reason' => 'Test refund',
        ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function it_prevents_payment_release_without_stripe_account()
    {
        $client = User::factory()->create(['role' => 'CLIENT']);
        $worker = User::factory()->create(['role' => 'TRAVAILLEUR']); // No stripe_account_id
        
        $agreement = WorkAgreement::factory()->create([
            'client_id' => $client->id,
            'worker_id' => $worker->id,
            'status' => 'awaiting_client_review',
        ]);

        // Create a token for the client
        $token = $client->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ])->postJson('/api/payments/release', [
            'agreement_id' => $agreement->id,
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'message' => 'Worker has not set up Stripe Connect account yet'
            ]);
    }

    /** @test */
    public function it_can_debug_authentication()
    {
        $client = User::factory()->create(['role' => 'CLIENT']);
        
        // Create a token for the client
        $token = $client->createToken('test-token')->plainTextToken;
        
        // Test basic authentication first
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ])->getJson('/api/auth/profile');

        $response->assertStatus(200);
        
        $this->command->info("Authentication works! Client ID: {$client->id}, Token: {$token}");
    }
}
