<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\WorkAgreement;
use App\Models\User;
use App\Services\InterfacesServices\StripeServiceInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    protected $stripeService;

    public function __construct(StripeServiceInterface $stripeService)
    {
        $this->stripeService = $stripeService;
    }

    /**
     * Create payment intent for agreement
     * POST /api/payments/create-intent
     */
    public function createPaymentIntent(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'agreement_id' => 'required|exists:work_agreements,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $agreement = WorkAgreement::findOrFail($request->agreement_id);
        $user = Auth::user();

        // Debug logging to see what's happening
        \Log::info('Payment Intent Creation Debug', [
            'authenticated_user_id' => $user->id,
            'agreement_client_id' => $agreement->client_id,
            'agreement_id' => $agreement->id,
            'user_role' => $user->role,
            'agreement_status' => $agreement->status
        ]);

        if ((int)$user->id !== (int)$agreement->client_id) {
            return response()->json([
                'message' => 'Only the client can create payment intent',
                'debug' => [
                    'user_id' => $user->id,
                    'agreement_client_id' => $agreement->client_id,
                    'agreement_id' => $agreement->id,
                    'user_id_type' => gettype($user->id),
                    'agreement_client_id_type' => gettype($agreement->client_id)
                ]
            ], 403);
        }

        if ($agreement->status !== 'pending_client_action') {
            return response()->json(['message' => 'Agreement is not pending client action'], 400);
        }

        // Calculate platform fee (5%)
        $platformFee = $agreement->total_price * 0.05;
        $escrowAmount = $agreement->total_price + $platformFee;

        // Check if worker has Stripe account
        if (!$agreement->worker->stripe_account_id) {
            return response()->json([
                'message' => 'Worker must set up Stripe Connect account before payment can be processed'
            ], 400);
        }

        // Create payment intent using Stripe service
        Log::info('Creating payment intent for agreement', [
            'agreement_id' => $agreement->id,
            'client_id' => $user->id,
            'worker_id' => $agreement->worker_id,
            'escrow_amount' => $escrowAmount,
            'platform_fee' => $platformFee,
            'worker_payout' => $agreement->total_price,
            'worker_stripe_account' => $agreement->worker->stripe_account_id,
        ]);

        $result = $this->stripeService->createPaymentIntent([
            'amount' => $escrowAmount,
            'currency' => 'eur',
            'platform_fee' => $platformFee,
            'worker_stripe_account_id' => $agreement->worker->stripe_account_id,
            'agreement_id' => $agreement->id,
            'client_id' => $user->id,
            'worker_id' => $agreement->worker_id,
            'description' => "Escrow payment for: {$agreement->job_title}",
        ]);

        if (!$result['success']) {
            Log::error('Payment intent creation failed', [
                'agreement_id' => $agreement->id,
                'error' => $result['error'],
                'stripe_response' => $result
            ]);

            return response()->json([
                'message' => 'Failed to create payment intent',
                'error' => $result['error']
            ], 500);
        }

        Log::info('Payment intent created successfully', [
            'agreement_id' => $agreement->id,
            'payment_intent_id' => $result['payment_intent_id'],
            'amount' => $result['amount'],
            'stripe_response' => $result
        ]);

        // Update agreement with escrow amounts and payment intent
        $agreement->update([
            'escrow_amount' => $escrowAmount,
            'platform_fee_amount' => $platformFee,
            'worker_payout_amount' => $agreement->total_price,
            'payment_intent_id' => $result['payment_intent_id'],
            'payment_status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Payment intent created successfully',
            'data' => $result
        ]);
    }

    /**
     * Confirm payment and process escrow
     * POST /api/payments/confirm
     */
    public function confirmPayment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'agreement_id' => 'required|exists:work_agreements,id',
            'payment_intent_id' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $agreement = WorkAgreement::findOrFail($request->agreement_id);
        $user = Auth::user();

        // Debug logging to see what's happening
        \Log::info('Payment Confirmation Debug', [
            'authenticated_user_id' => $user->id,
            'agreement_client_id' => $agreement->client_id,
            'agreement_id' => $agreement->id,
            'user_role' => $user->role,
            'agreement_status' => $agreement->status
        ]);

        if ((int)$user->id !== (int)$agreement->client_id) {
            return response()->json([
                'message' => 'Only the client can confirm payment',
                'debug' => [
                    'user_id' => $user->id,
                    'agreement_client_id' => $agreement->client_id,
                    'agreement_id' => $agreement->id,
                    'user_id_type' => gettype($user->id),
                    'agreement_client_id_type' => gettype($agreement->client_id)
                ]
            ], 403);
        }

        // Verify payment with Stripe
        $result = $this->stripeService->confirmPaymentIntent($request->payment_intent_id);

        if (!$result['success']) {
            return response()->json([
                'message' => 'Payment verification failed',
                'error' => $result['error']
            ], 400);
        }

        // Update agreement with payment details
        $agreement->update([
            'payment_intent_id' => $request->payment_intent_id,
            'payment_status' => 'completed',
            'payment_made_at' => now(),
            'status' => 'funded_waiting_completion',
        ]);

        return response()->json([
            'message' => 'Payment confirmed and escrow funded',
            'data' => $agreement->load(['client', 'worker'])
        ]);
    }

    /**
     * Release payment to worker
     * POST /api/payments/release
     */
    public function releasePayment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'agreement_id' => 'required|exists:work_agreements,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $agreement = WorkAgreement::findOrFail($request->agreement_id);
        $user = Auth::user();

        // Debug logging to see what's happening
        \Log::info('Payment Release Debug', [
            'authenticated_user_id' => $user->id,
            'agreement_client_id' => $agreement->client_id,
            'agreement_id' => $agreement->id,
            'user_role' => $user->role,
            'agreement_status' => $agreement->status
        ]);

        if ((int)$user->id !== (int)$agreement->client_id && $user->role !== 'ADMIN') {
            return response()->json([
                'message' => 'Unauthorized',
                'debug' => [
                    'user_id' => $user->id,
                    'agreement_client_id' => $agreement->client_id,
                    'agreement_id' => $agreement->id,
                    'user_role' => $user->role,
                    'user_id_type' => gettype($user->id),
                    'agreement_client_id_type' => gettype($agreement->client_id)
                ]
            ], 403);
        }

        if ($agreement->status !== 'awaiting_client_review' && $agreement->status !== 'disputed') {
            return response()->json(['message' => 'Cannot release payment at this stage'], 400);
        }

        // Check if worker has Stripe account
        if (!$agreement->worker->stripe_account_id) {
            return response()->json([
                'message' => 'Worker has not set up Stripe Connect account yet'
            ], 400);
        }

        // Transfer escrow funds to worker using Stripe
        $result = $this->stripeService->transferEscrowToWorker([
            'amount' => $agreement->worker_payout_amount,
            'currency' => 'eur',
            'worker_stripe_account_id' => $agreement->worker->stripe_account_id,
            'agreement_id' => $agreement->id,
            'worker_id' => $agreement->worker_id,
            'client_id' => $agreement->client_id,
            'agreement_title' => $agreement->job_title,
        ]);

        if (!$result['success']) {
            Log::error('Failed to transfer payment to worker', [
                'agreement_id' => $agreement->id,
                'error' => $result['error']
            ]);
            
            return response()->json([
                'message' => 'Failed to release payment to worker',
                'error' => $result['error']
            ], 500);
        }

        // Update agreement status
        $agreement->update([
            'status' => 'completed_paid',
            'work_completed_at' => now(),
        ]);

        return response()->json([
            'message' => 'Payment released to worker successfully',
            'data' => $agreement->load(['client', 'worker'])
        ]);
    }

    /**
     * Process refund to client
     * POST /api/payments/refund
     */
    public function processRefund(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'agreement_id' => 'required|exists:work_agreements,id',
            'refund_amount' => 'required|numeric|min:0',
            'refund_reason' => 'required|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $agreement = WorkAgreement::findOrFail($request->agreement_id);
        $user = Auth::user();

        // Debug logging to see what's happening
        \Log::info('Refund Processing Debug', [
            'authenticated_user_id' => $user->id,
            'user_role' => $user->role,
            'agreement_id' => $agreement->id,
            'request_data' => $request->all()
        ]);

        if ($user->role !== 'ADMIN') {
            return response()->json([
                'message' => 'Only admins can process refunds',
                'debug' => [
                    'user_id' => $user->id,
                    'user_role' => $user->role
                ]
            ], 403);
        }

        if (!$agreement->payment_intent_id) {
            return response()->json(['message' => 'No payment found for this agreement'], 400);
        }

        // Process refund using Stripe
        $result = $this->stripeService->processRefund([
            'payment_intent_id' => $agreement->payment_intent_id,
            'amount' => $request->refund_amount,
            'agreement_id' => $agreement->id,
            'reason' => $request->refund_reason,
        ]);

        if (!$result['success']) {
            Log::error('Failed to process refund', [
                'agreement_id' => $agreement->id,
                'error' => $result['error']
            ]);
            
            return response()->json([
                'message' => 'Failed to process refund',
                'error' => $result['error']
            ], 500);
        }

        // Update agreement
        $agreement->update([
            'status' => 'cancelled_refunded',
            'client_refund_amount' => $request->refund_amount,
            'admin_decision_reason' => $request->refund_reason,
            'admin_resolved_at' => now(),
        ]);

        return response()->json([
            'message' => 'Refund processed successfully',
            'data' => $agreement->load(['client', 'worker'])
        ]);
    }

    /**
     * Get payment status
     * GET /api/payments/{agreementId}/status
     */
    public function getPaymentStatus($agreementId)
    {
        $agreement = WorkAgreement::findOrFail($agreementId);
        $user = Auth::user();

        // Debug logging to see what's happening
        \Log::info('Payment Status Debug', [
            'authenticated_user_id' => $user->id,
            'agreement_client_id' => $agreement->client_id,
            'agreement_worker_id' => $agreement->worker_id,
            'agreement_id' => $agreementId,
            'user_role' => $user->role
        ]);

        if ((int)$user->id !== (int)$agreement->client_id && (int)$user->id !== (int)$agreement->worker_id && $user->role !== 'ADMIN') {
            return response()->json([
                'message' => 'Forbidden',
                'debug' => [
                    'user_id' => $user->id,
                    'agreement_client_id' => $agreement->client_id,
                    'agreement_worker_id' => $agreement->worker_id,
                    'agreement_id' => $agreementId,
                    'user_role' => $user->role,
                    'user_id_type' => gettype($user->id),
                    'agreement_client_id_type' => gettype($agreement->client_id),
                    'agreement_worker_id_type' => gettype($agreement->worker_id)
                ]
            ], 403);
        }

        $paymentStatus = [
            'agreement_id' => $agreement->id,
            'payment_status' => $agreement->payment_status,
            'payment_intent_id' => $agreement->payment_intent_id,
            'escrow_amount' => $agreement->escrow_amount,
            'worker_payout_amount' => $agreement->worker_payout_amount,
            'client_refund_amount' => $agreement->client_refund_amount,
            'payment_made_at' => $agreement->payment_made_at,
            'status' => $agreement->status
        ];

        return response()->json([
            'data' => $paymentStatus
        ]);
    }

 
/**
 * Setup Stripe Connect account for worker (France-only)
 * POST /api/payments/setup-stripe-connect
 */
public function setupStripeConnect(Request $request)
{
    $validator = Validator::make($request->all(), [
        'email' => 'required|email',
        'business_type' => 'required|in:individual,company'
    ]);

    if ($validator->fails()) {
        return response()->json([
            'message' => 'Validation failed',
            'errors' => $validator->errors()
        ], 422);
    }

    $user = Auth::user();

    if ($user->role !== 'TRAVAILLEUR') {
        return response()->json([
            'message' => 'Only workers can setup Stripe Connect'
        ], 403);
    }

    try {
        // ✅ Force France (FR) as country
        $account = \Stripe\Account::create([
            'type' => 'express',
            'country' => 'FR',   // <- this is what forces France
            'email' => $request->email,
            'business_type' => $request->business_type,
            'capabilities' => [
                'transfers' => ['requested' => true],
            ],
        ]);

        $user->update(['stripe_account_id' => $account->id]);

        $accountLink = \Stripe\AccountLink::create([
            'account' => $account->id,
            'refresh_url' => config('app.url') . '/stripe/connect/refresh',
            'return_url'  => config('app.url') . '/stripe/connect/return',
            'type' => 'account_onboarding',
        ]);

        return response()->json([
            'message' => 'Stripe Connect account setup initiated',
            'data' => [
                'account_id' => $account->id,
                'onboarding_url' => $accountLink->url,
                'requirements' => $account->requirements ?? [],
            ]
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'message' => 'Failed to create Stripe Connect account',
            'error' => $e->getMessage()
        ], 500);
    }
}


    /**
     * Get Stripe Connect account status
     * GET /api/payments/stripe-connect-status
     */
    public function getStripeConnectStatus(Request $request)
    {
        $user = Auth::user();

        // Debug logging to see what's happening
        \Log::info('Stripe Connect Status Debug', [
            'authenticated_user_id' => $user->id,
            'user_role' => $user->role,
            'stripe_account_id' => $user->stripe_account_id
        ]);

        if ($user->role !== 'TRAVAILLEUR') {
            return response()->json([
                'message' => 'Only workers can check Stripe Connect status',
                'debug' => [
                    'user_id' => $user->id,
                    'user_role' => $user->role
                ]
            ], 403);
        }

        if (!$user->stripe_account_id) {
            return response()->json([
                'message' => 'No Stripe Connect account found',
                'data' => ['has_account' => false]
            ]);
        }

        // Get account details from Stripe
        $result = $this->stripeService->getAccountDetails($user->stripe_account_id);

        if (!$result['success']) {
            return response()->json([
                'message' => 'Failed to get Stripe account details',
                'error' => $result['error']
            ], 500);
        }

        return response()->json([
            'message' => 'Stripe Connect account status retrieved',
            'data' => [
                'has_account' => true,
                'account_id' => $user->stripe_account_id,
                'charges_enabled' => $result['charges_enabled'],
                'payouts_enabled' => $result['payouts_enabled'],
                'requirements' => $result['requirements'],
            ]
        ]);
    }

    /**
     * Get payment statistics
     * GET /api/payments/statistics
     */
    public function getPaymentStatistics(Request $request)
    {
        $user = Auth::user();
        
        // Debug logging to see what's happening
        \Log::info('Payment Statistics Debug', [
            'authenticated_user_id' => $user->id,
            'user_role' => $user->role
        ]);
        
        if ($user->role !== 'ADMIN') {
            return response()->json([
                'message' => 'Forbidden',
                'debug' => [
                    'user_id' => $user->id,
                    'user_role' => $user->role
                ]
            ], 403);
        }

        $statistics = [
            'total_escrow_amount' => WorkAgreement::where('payment_status', 'completed')->sum('escrow_amount'),
            'total_worker_payouts' => WorkAgreement::where('status', 'completed_paid')->sum('worker_payout_amount'),
            'total_platform_fees' => WorkAgreement::where('payment_status', 'completed')->sum('platform_fee_amount'),
            'total_refunds' => WorkAgreement::whereNotNull('client_refund_amount')->sum('client_refund_amount'),
            'pending_escrow' => WorkAgreement::where('status', 'funded_waiting_completion')->sum('escrow_amount'),
            'disputed_amount' => WorkAgreement::where('status', 'disputed')->sum('escrow_amount'),
        ];

        return response()->json([
            'data' => $statistics
        ]);
    }

   /**
 * Create test Stripe Connect account for development
 * POST /api/payments/create-test-account
 */
public function createTestAccount(Request $request)
{
    $user = Auth::user();

    \Log::info('Test Account Creation Debug', [
        'authenticated_user_id' => $user->id,
        'user_role' => $user->role
    ]);

    if ($user->role !== 'TRAVAILLEUR') {
        return response()->json([
            'message' => 'Only workers can create test accounts',
            'debug' => [
                'user_id' => $user->id,
                'user_role' => $user->role
            ]
        ], 403);
    }

    // Create test Stripe Connect account (France)
    $result = $this->stripeService->createConnectAccount([
        'country' => 'FR',  // <- Force France
        'email' => $user->email,
        'business_type' => 'individual',
        'capabilities' => [
            'transfers' => ['requested' => true],
        ],
    ]);

    if (!$result['success']) {
        return response()->json([
            'message' => 'Failed to create test Stripe Connect account',
            'error' => $result['error']
        ], 500);
    }

    $user->update(['stripe_account_id' => $result['account_id']]);

    return response()->json([
        'message' => 'Test Stripe Connect account created successfully',
        'data' => [
            'account_id' => $result['account_id'],
            'requirements' => $result['account']->requirements ?? [],
            'note' => 'This is a test account for development. In production, complete the full onboarding process.'
        ]
    ]);
}

}


