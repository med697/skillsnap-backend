<?php

namespace App\Services\ImplementationsServices;

use App\Services\InterfacesServices\StripeServiceInterface;
use Illuminate\Support\Facades\Log;
use Stripe\Stripe;
use Stripe\Account;
use Stripe\PaymentIntent;
use Stripe\Transfer;
use Stripe\Refund;
use Stripe\Exception\ApiErrorException;
use Exception;

class StripeService implements StripeServiceInterface
{
    public function __construct()
    {
        Stripe::setApiKey(config('services.stripe.secret'));
    }

    /**
     * Create a Stripe Connect Express account for a worker
     */
    public function createConnectAccount(array $data): array
    {
        try {
            $account = Account::create([
                'type' => 'express',
                'country' => $data['country'],
                'email' => $data['email'],
                'capabilities' => [
                    'transfers' => ['requested' => true],
                    'card_payments' => ['requested' => true],
                ],
                'business_type' => $data['business_type'] ?? 'individual',
                'business_profile' => [
                    'url' => $data['business_url'] ?? null,
                    'mcc' => $data['mcc'] ?? null,
                ],
            ]);

            return [
                'success' => true,
                'account_id' => $account->id,
                'account' => $account,
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe Connect account creation failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Create payment intent for escrow
     */
    public function createPaymentIntent(array $data): array
    {
        try {
            // Check if worker has Stripe account
            if (empty($data['worker_stripe_account_id'])) {
                return [
                    'success' => false,
                    'error' => 'Worker must have a Stripe Connect account to receive payments',
                ];
            }

            // For escrow payments, we DON'T use transfer_data initially
            // We capture the payment to our platform account first, then transfer later
            // Note: application_fee_amount cannot be used without transfer_data or OAuth
            $paymentIntent = PaymentIntent::create([
                'amount' => (int)($data['amount'] * 100), // Convert to cents
                'currency' => 'eur',
                'payment_method_types' => ['card'],
                'metadata' => [
                    'agreement_id' => $data['agreement_id'],
                    'client_id' => $data['client_id'],
                    'worker_id' => $data['worker_id'],
                    'worker_stripe_account_id' => $data['worker_stripe_account_id'], // Store for later transfer
                    'payment_type' => 'escrow',
                    'platform_fee' => (int)($data['platform_fee'] * 100), // Store fee in metadata
                ],
                'description' => $data['description'] ?? 'Work Agreement Escrow Payment',
                'capture_method' => 'automatic',
            ]);

            return [
                'success' => true,
                'payment_intent_id' => $paymentIntent->id,
                'client_secret' => $paymentIntent->client_secret,
                'amount' => $data['amount'],
                'currency' => $data['currency'] ?? 'usd',
                'status' => $paymentIntent->status,
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe PaymentIntent creation failed: ' . $e->getMessage(), [
                'error' => $e->getMessage(),
                'data' => $data
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        } catch (\Exception $e) {
            Log::error('Unexpected error in PaymentIntent creation: ' . $e->getMessage(), [
                'error' => $e->getMessage(),
                'data' => $data
            ]);

            return [
                'success' => false,
                'error' => 'Unexpected error occurred',
            ];
        }
    }

    /**
     * Confirm a payment intent
     */
    public function confirmPaymentIntent(string $paymentIntentId): array
    {
        try {
            $paymentIntent = PaymentIntent::retrieve($paymentIntentId);
            
            if ($paymentIntent->status === 'succeeded') {
                return [
                    'success' => true,
                    'status' => 'succeeded',
                    'amount' => $paymentIntent->amount / 100,
                    'currency' => $paymentIntent->currency,
                ];
            }

            return [
                'success' => false,
                'error' => 'Payment not succeeded',
                'status' => $paymentIntent->status,
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe payment intent confirmation failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Transfer funds to worker's Stripe account
     */
    public function transferToWorker(array $data): array
    {
        try {
            $transfer = Transfer::create([
                'amount' => (int)($data['amount'] * 100), // Convert to cents
                'currency' => 'eur',
                'destination' => $data['worker_stripe_account_id'],
                'transfer_group' => 'AGREEMENT_' . $data['agreement_id'],
                'metadata' => [
                    'agreement_id' => $data['agreement_id'],
                    'worker_id' => $data['worker_id'],
                    'client_id' => $data['client_id'],
                ],
                'description' => 'Payment for completed work agreement',
            ]);

            return [
                'success' => true,
                'transfer_id' => $transfer->id,
                'amount' => $data['amount'],
                'status' => $transfer->status,
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe transfer failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Process refund to client
     */
    public function processRefund(array $data): array
    {
        try {
            $refund = Refund::create([
                'payment_intent' => $data['payment_intent_id'],
                'amount' => (int)($data['amount'] * 100), // Convert to cents
                'metadata' => [
                    'agreement_id' => $data['agreement_id'],
                    'reason' => $data['reason'] ?? 'Dispute resolution',
                ],
            ]);

            return [
                'success' => true,
                'refund_id' => $refund->id,
                'amount' => $data['amount'],
                'status' => $refund->status,
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe refund failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Transfer escrow funds to worker after work completion
     */
    public function transferEscrowToWorker(array $data): array
    {
        try {
            // Create transfer to worker's connected account
            $transfer = Transfer::create([
                'amount' => (int)($data['amount'] * 100), // Convert to cents
                'currency' => 'eur',
                'destination' => $data['worker_stripe_account_id'],
                'transfer_group' => 'AGREEMENT_' . $data['agreement_id'],
                'metadata' => [
                    'agreement_id' => $data['agreement_id'],
                    'client_id' => $data['client_id'],
                    'worker_id' => $data['worker_id'],
                    'transfer_type' => 'escrow_release',
                ],
                'description' => 'Escrow release for work agreement: ' . $data['agreement_title'],
            ]);

            Log::info('Stripe transfer created successfully', [
                'transfer_id' => $transfer->id,
                'amount' => $data['amount'],
                'worker_account' => $data['worker_stripe_account_id'],
                'agreement_id' => $data['agreement_id']
            ]);

            return [
                'success' => true,
                'transfer_id' => $transfer->id,
                'amount' => $data['amount'],
                'currency' => $data['currency'] ?? 'usd',
                'status' => $transfer->status,
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe transfer creation failed: ' . $e->getMessage(), [
                'error' => $e->getMessage(),
                'data' => $data
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        } catch (\Exception $e) {
            Log::error('Unexpected error in transfer creation: ' . $e->getMessage(), [
                'error' => $e->getMessage(),
                'data' => $data
            ]);

            return [
                'success' => false,
                'error' => 'Unexpected error occurred',
            ];
        }
    }



    /**
     * Get account link for Stripe Connect onboarding
     */
    public function createAccountLink(string $accountId, string $returnUrl, string $refreshUrl): array
    {
        try {
            $accountLink = \Stripe\AccountLink::create([
                'account' => $accountId,
                'refresh_url' => $refreshUrl,
                'return_url' => $returnUrl,
                'type' => 'account_onboarding',
            ]);

            return [
                'success' => true,
                'url' => $accountLink->url,
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe account link creation failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get account details
     */
    public function getAccountDetails(string $accountId): array
    {
        try {
            $account = Account::retrieve($accountId);
            
            return [
                'success' => true,
                'account' => $account,
                'charges_enabled' => $account->charges_enabled,
                'payouts_enabled' => $account->payouts_enabled,
                'requirements' => $account->requirements,
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe account retrieval failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Verify webhook signature
     */
    public function verifyWebhookSignature(string $payload, string $signature, string $secret): array
    {
        try {
            $event = \Stripe\Webhook::constructEvent($payload, $signature, $secret);
            
            return [
                'success' => true,
                'event' => $event,
            ];
        } catch (Exception $e) {
            Log::error('Stripe webhook signature verification failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}
