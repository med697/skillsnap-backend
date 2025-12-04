<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Services\InterfacesServices\StripeServiceInterface;

class StripeConnectController extends Controller
{
    protected $stripeService;

    public function __construct(StripeServiceInterface $stripeService)
    {
        $this->stripeService = $stripeService;
    }

    /**
     * Create Stripe Connect onboarding link for worker
     * POST /api/stripe/connect
     */
    public function createConnectLink(Request $request)
    {
        $user = Auth::user();

        // Debug logging
        Log::info('Stripe Connect Link Creation Debug', [
            'authenticated_user_id' => $user->id,
            'user_role' => $user->role,
            'email' => $user->email
        ]);

        if ($user->role !== 'TRAVAILLEUR') {
            return response()->json([
                'message' => 'Only workers can connect with Stripe',
                'debug' => [
                    'user_id' => $user->id,
                    'user_role' => $user->role
                ]
            ], 403);
        }

        // Check if user already has a Stripe account
        if ($user->stripe_account_id) {
            return response()->json([
                'message' => 'Worker already has a Stripe Connect account',
                'data' => [
                    'account_id' => $user->stripe_account_id,
                    'status' => 'already_connected'
                ]
            ], 400);
        }

        // Create Stripe Connect account
        $result = $this->stripeService->createConnectAccount([
            'country' => 'US', // Default, can be made dynamic
            'email' => $user->email,
            'business_type' => 'individual',
        ]);

        if (!$result['success']) {
            return response()->json([
                'message' => 'Failed to create Stripe Connect account',
                'error' => $result['error']
            ], 500);
        }

        // Store account ID in database
        $user->update(['stripe_account_id' => $result['account_id']]);

        // Create account link for onboarding
        $accountLinkResult = $this->stripeService->createAccountLink(
            $result['account_id'],
            config('app.url') . '/stripe/onboarding/complete',
            config('app.url') . '/stripe/onboarding/refresh'
        );

        if (!$accountLinkResult['success']) {
            return response()->json([
                'message' => 'Stripe Connect account created but failed to generate onboarding link',
                'error' => $accountLinkResult['error']
            ], 500);
        }

        return response()->json([
            'message' => 'Stripe Connect onboarding initiated',
            'data' => [
                'account_id' => $result['account_id'],
                'onboarding_url' => $accountLinkResult['url'],
                'requirements' => $result['account']->requirements ?? [],
                'note' => 'Redirect worker to onboarding_url to complete setup'
            ]
        ]);
    }

    /**
     * Get Stripe Connect account status
     * GET /api/stripe/connect/status
     */
    public function getConnectStatus(Request $request)
    {
        $user = Auth::user();

        Log::info('Stripe Connect Status Check Debug', [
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
                'data' => [
                    'has_account' => false,
                    'status' => 'not_connected'
                ]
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
                'status' => 'connected'
            ]
        ]);
    }

    /**
     * Handle Stripe Connect onboarding completion
     * GET /api/stripe/onboarding/complete
     */
    public function onboardingComplete(Request $request)
    {
        // This endpoint handles the return from Stripe onboarding
        // In a real app, you'd verify the account status here
        return response()->json([
            'message' => 'Stripe Connect onboarding completed',
            'data' => [
                'status' => 'completed',
                'note' => 'Worker should now be able to receive payments'
            ]
        ]);
    }

    /**
     * Handle Stripe Connect onboarding refresh
     * GET /api/stripe/onboarding/refresh
     */
    public function onboardingRefresh(Request $request)
    {
        // This endpoint handles refresh requests from Stripe
        return response()->json([
            'message' => 'Stripe Connect onboarding refresh',
            'data' => [
                'status' => 'refreshed',
                'note' => 'Worker can continue onboarding process'
            ]
        ]);
    }
}
