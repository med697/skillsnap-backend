<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WorkAgreement;
use App\Services\ImplementationsServices\StripeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class StripeWebhookController extends Controller
{
    protected $stripeService;

    public function __construct(StripeService $stripeService)
    {
        $this->stripeService = $stripeService;
    }

    /**
     * Handle Stripe webhook events
     * POST /api/stripe/webhook
     */
    public function handle(Request $request)
    {
        Log::info('Stripe webhook received (raw payload)', ['payload' => $request->all()]);
        $event = null;
        try {
            $payload = $request->getContent();
            $signature = $request->header('Stripe-Signature');

            if (!$signature) {
                Log::error('Stripe webhook: Missing signature header');
                return response()->json(['error' => 'Missing signature header'], 400);
            }

            // Verify webhook signature
            $result = $this->stripeService->verifyWebhookSignature(
                $payload,
                $signature,
                config('services.stripe.webhook_secret')
            );

            if (!$result['success']) {
                Log::error('Stripe webhook: Invalid signature', ['error' => $result['error']]);
                return response()->json(['error' => 'Invalid signature'], 400);
            }

            $event = $result['event'];
            Log::info('Stripe webhook event parsed', ['type' => $event->type, 'id' => $event->id]);

            switch ($event->type) {
                case 'payment_intent.succeeded':
                    $this->handlePaymentIntentSucceeded($event->data->object);
                    break;
                case 'charge.succeeded':
                    // Handle charge.succeeded as backup to payment_intent.succeeded
                    $this->handleChargeSucceeded($event->data->object);
                    break;
                case 'payment_intent.payment_failed':
                    $this->handlePaymentIntentFailed($event->data->object);
                    break;
                case 'transfer.created':
                    $this->handleTransferCreated($event->data->object);
                    break;
                case 'transfer.failed':
                    $this->handleTransferFailed($event->data->object);
                    break;
                case 'account.updated':
                    $this->handleAccountUpdated($event->data->object);
                    break;
                default:
                    Log::info('Stripe webhook: Unhandled event type', ['type' => $event->type]);
                    break;
            }

            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            Log::error('Stripe webhook: Error processing event', [
                'type' => $event->type ?? 'unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Error processing webhook'], 500);
        }
    }

    /**
     * Handle successful payment intent
     */
    protected function handlePaymentIntentSucceeded($paymentIntent)
    {
        $agreementId = $paymentIntent->metadata->agreement_id ?? null;

        if (!$agreementId) {
            Log::warning('Stripe webhook: Payment intent missing agreement_id', [
                'payment_intent_id' => $paymentIntent->id,
                'metadata' => (array)($paymentIntent->metadata ?? [])
            ]);
            return;
        }

        $agreement = \App\Models\WorkAgreement::find($agreementId);
        if (!$agreement) {
            Log::warning('Stripe webhook: Agreement not found', [
                'agreement_id' => $agreementId,
                'payment_intent_id' => $paymentIntent->id
            ]);
            return;
        }

        $agreement->update([
            'payment_status' => 'completed',
            'payment_made_at' => now(),
            'status' => 'funded_waiting_completion',
        ]);

        Log::info('Stripe webhook: Payment completed for agreement', [
            'agreement_id' => $agreementId,
            'payment_intent_id' => $paymentIntent->id,
            'amount' => ($paymentIntent->amount_received ?? $paymentIntent->amount) / 100
        ]);
    }

    /**
     * Handle successful charge (backup handler for charge.succeeded events)
     */
    protected function handleChargeSucceeded($charge)
    {
        $agreementId = $charge->metadata->agreement_id ?? null;

        if (!$agreementId) {
            Log::warning('Stripe webhook: Charge missing agreement_id', [
                'charge_id' => $charge->id,
                'metadata' => (array)($charge->metadata ?? [])
            ]);
            return;
        }

        $agreement = \App\Models\WorkAgreement::find($agreementId);
        if (!$agreement) {
            Log::warning('Stripe webhook: Agreement not found for charge', [
                'agreement_id' => $agreementId,
                'charge_id' => $charge->id
            ]);
            return;
        }

        // Only update if not already updated by payment_intent.succeeded
        if ($agreement->payment_status !== 'completed') {
            $agreement->update([
                'payment_status' => 'completed',
                'payment_made_at' => now(),
                'status' => 'funded_waiting_completion',
            ]);

            Log::info('Stripe webhook: Charge completed for agreement', [
                'agreement_id' => $agreementId,
                'charge_id' => $charge->id,
                'amount' => ($charge->amount ?? 0) / 100
            ]);
        } else {
            Log::info('Stripe webhook: Charge received but agreement already marked as completed', [
                'agreement_id' => $agreementId,
                'charge_id' => $charge->id
            ]);
        }
    }

    /**
     * Handle failed payment intent
     */
    protected function handlePaymentIntentFailed($paymentIntent)
    {
        $agreementId = $paymentIntent->metadata->agreement_id ?? null;
        
        if (!$agreementId) {
            Log::warning('Stripe webhook: Failed payment intent missing agreement_id', [
                'payment_intent_id' => $paymentIntent->id
            ]);
            return;
        }

        $agreement = WorkAgreement::find($agreementId);
        if (!$agreement) {
            Log::warning('Stripe webhook: Agreement not found for failed payment', ['agreement_id' => $agreementId]);
            return;
        }

        // Update agreement payment status
        $agreement->update([
            'payment_status' => 'failed',
        ]);

        Log::info('Stripe webhook: Payment failed for agreement', [
            'agreement_id' => $agreementId,
            'payment_intent_id' => $paymentIntent->id,
            'last_payment_error' => $paymentIntent->last_payment_error->message ?? 'Unknown error'
        ]);
    }

    /**
     * Handle successful transfer to worker
     */
    protected function handleTransferCreated($transfer)
    {
        $agreementId = $transfer->metadata->agreement_id ?? null;
        
        if (!$agreementId) {
            Log::warning('Stripe webhook: Transfer missing agreement_id', [
                'transfer_id' => $transfer->id
            ]);
            return;
        }

        $agreement = WorkAgreement::find($agreementId);
        if (!$agreement) {
            Log::warning('Stripe webhook: Agreement not found for transfer', ['agreement_id' => $agreementId]);
            return;
        }

        // Update agreement with transfer details
        $agreement->update([
            'status' => 'completed_paid',
            'work_completed_at' => now(),
        ]);

        Log::info('Stripe webhook: Transfer completed for agreement', [
            'agreement_id' => $agreementId,
            'transfer_id' => $transfer->id,
            'amount' => $transfer->amount / 100
        ]);
    }

    /**
     * Handle failed transfer to worker
     */
    protected function handleTransferFailed($transfer)
    {
        $agreementId = $transfer->metadata->agreement_id ?? null;
        
        if (!$agreementId) {
            Log::warning('Stripe webhook: Failed transfer missing agreement_id', [
                'transfer_id' => $transfer->id
            ]);
            return;
        }

        $agreement = WorkAgreement::find($agreementId);
        if (!$agreement) {
            Log::warning('Stripe webhook: Agreement not found for failed transfer', ['agreement_id' => $agreementId]);
            return;
        }

        // Revert agreement status
        $agreement->update([
            'status' => 'awaiting_client_review',
        ]);

        Log::error('Stripe webhook: Transfer failed for agreement', [
            'agreement_id' => $agreementId,
            'transfer_id' => $transfer->id,
            'failure_code' => $transfer->failure_code ?? 'Unknown',
            'failure_message' => $transfer->failure_message ?? 'Unknown error'
        ]);
    }

    /**
     * Handle account updates (for Stripe Connect accounts)
     */
    protected function handleAccountUpdated($account)
    {
        // Find user with this Stripe account ID
        $user = \App\Models\User::where('stripe_account_id', $account->id)->first();
        
        if (!$user) {
            Log::warning('Stripe webhook: User not found for account update', [
                'stripe_account_id' => $account->id
            ]);
            return;
        }

        // Log account status changes
        Log::info('Stripe webhook: Account updated', [
            'user_id' => $user->id,
            'stripe_account_id' => $account->id,
            'charges_enabled' => $account->charges_enabled,
            'payouts_enabled' => $account->payouts_enabled,
            'requirements' => $account->requirements ?? []
        ]);
    }
}
