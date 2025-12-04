<?php

namespace App\Services\ImplementationsServices;

use App\Services\InterfacesServices\StripeServiceInterface;
use Illuminate\Support\Facades\Log;

class MockStripeService implements StripeServiceInterface
{
    /**
     * Create a Stripe Connect Express account for a worker
     */
    public function createConnectAccount(array $data): array
    {
        // Simulate successful account creation
        $mockAccountId = 'acct_mock_' . uniqid();
        
        return [
            'success' => true,
            'account_id' => $mockAccountId,
            'account' => (object) [
                'id' => $mockAccountId,
                'requirements' => (object) [
                    'currently_due' => [],
                    'eventually_due' => [],
                    'past_due' => [],
                    'pending_verification' => [],
                ],
            ],
        ];
    }

    /**
     * Create a payment intent for client funding
     */
    public function createPaymentIntent(array $data): array
    {
        // Simulate validation
        if (empty($data['worker_stripe_account_id'])) {
            return [
                'success' => false,
                'error' => 'Worker must have a Stripe Connect account to receive payments',
            ];
        }

        // Simulate successful payment intent creation
        return [
            'success' => true,
            'payment_intent_id' => 'pi_mock_' . uniqid(),
            'client_secret' => 'pi_mock_' . uniqid() . '_secret_' . uniqid(),
            'amount' => $data['amount'],
            'currency' => $data['currency'] ?? 'usd',
        ];
    }

    /**
     * Confirm a payment intent
     */
    public function confirmPaymentIntent(string $paymentIntentId): array
    {
        return [
            'success' => true,
            'status' => 'succeeded',
            'amount' => 105.00,
            'currency' => 'usd',
        ];
    }

    /**
     * Transfer funds to worker's Stripe account
     */
    public function transferToWorker(array $data): array
    {
        return [
            'success' => true,
            'transfer_id' => 'tr_mock_' . uniqid(),
            'amount' => $data['amount'],
            'status' => 'paid',
        ];
    }

    /**
     * Process refund to client
     */
    public function processRefund(array $data): array
    {
        return [
            'success' => true,
            'refund_id' => 're_mock_' . uniqid(),
            'amount' => $data['amount'],
            'status' => 'succeeded',
        ];
    }

    /**
     * Create account link for onboarding
     */
    public function createAccountLink(string $accountId, string $returnUrl, string $refreshUrl): array
    {
        // Simulate successful account link creation
        return [
            'success' => true,
            'url' => $returnUrl . '?account_id=' . $accountId . '&status=success',
        ];
    }

    /**
     * Get account details
     */
    public function getAccountDetails(string $accountId): array
    {
        return [
            'success' => true,
            'account' => (object) [
                'id' => $accountId,
                'charges_enabled' => true,
                'payouts_enabled' => true,
                'requirements' => [
                    'currently_due' => [],
                    'eventually_due' => [],
                    'past_due' => [],
                    'pending_verification' => []
                ]
            ],
            'charges_enabled' => true,
            'payouts_enabled' => true,
            'requirements' => [
                'currently_due' => [],
                'eventually_due' => [],
                'past_due' => [],
                'pending_verification' => []
            ],
        ];
    }

    /**
     * Verify webhook signature
     */
    public function verifyWebhookSignature(string $payload, string $signature, string $secret): array
    {
        return [
            'success' => true,
            'event' => (object) [
                'type' => 'payment_intent.succeeded',
                'id' => 'evt_mock_' . uniqid(),
                'data' => (object) [
                    'object' => (object) [
                        'id' => 'pi_mock_' . uniqid(),
                        'metadata' => (object) [
                            'agreement_id' => '1'
                        ]
                    ]
                ]
            ],
        ];
    }

    /**
     * Transfer escrow funds to worker after work completion
     */
    public function transferEscrowToWorker(array $data): array
    {
        // Simulate successful transfer
        return [
            'success' => true,
            'transfer_id' => 'tr_mock_' . uniqid(),
            'amount' => $data['amount'],
            'currency' => $data['currency'] ?? 'usd',
            'status' => 'paid',
        ];
    }
}
