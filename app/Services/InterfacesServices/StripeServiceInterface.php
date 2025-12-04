<?php

namespace App\Services\InterfacesServices;

interface StripeServiceInterface
{
    /**
     * Create a Stripe Connect Express account for a worker
     */
    public function createConnectAccount(array $data): array;

    /**
     * Create a payment intent for client funding
     */
    public function createPaymentIntent(array $data): array;

    /**
     * Confirm a payment intent
     */
    public function confirmPaymentIntent(string $paymentIntentId): array;

    /**
     * Transfer funds to worker's Stripe account
     */
    public function transferToWorker(array $data): array;

    /**
     * Process refund to client
     */
    public function processRefund(array $data): array;

    /**
     * Get account link for Stripe Connect onboarding
     */
    public function createAccountLink(string $accountId, string $returnUrl, string $refreshUrl): array;

    /**
     * Get account details
     */
    public function getAccountDetails(string $accountId): array;

    /**
     * Verify webhook signature
     */
    public function verifyWebhookSignature(string $payload, string $signature, string $secret): array;

    /**
     * Transfer escrow funds to worker after work completion
     */
    public function transferEscrowToWorker(array $data): array;
}
