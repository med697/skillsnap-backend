<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\InteractionController;
use App\Http\Controllers\Api\AiMetadataController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes (no authentication required)
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Stripe Webhook (must be public, no authentication)
Route::post('/webhook/stripe', [\App\Http\Controllers\Api\StripeWebhookController::class, 'handle']);

// Protected routes (authentication required)
Route::middleware(['auth:sanctum', 'check.banned'])->group(function () {
    // Auth routes
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/profile', [AuthController::class, 'profile']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);
    Route::get('/auth/token-status', [AuthController::class, 'tokenStatus']);
    Route::post('/auth/profile-photo', [UserController::class, 'uploadProfilePhoto']);
    
    // User management (Admin only)
    Route::middleware('role:ADMIN')->group(function () {
        Route::apiResource('users', UserController::class);
        Route::post('/users/{id}/ban', [UserController::class, 'ban']);
        Route::post('/users/{id}/unban', [UserController::class, 'unban']);
        Route::post('/users/{id}/verify', [UserController::class, 'verify']);
        Route::post('/users/{id}/unverify', [UserController::class, 'unverify']);
        Route::get('/users-search', [UserController::class, 'search']);
    });
    
    // Projects (All authenticated users can view, CLIENT/TRAVAILLEUR can create)
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::get('/projects/{project}', [ProjectController::class, 'show']);
    Route::middleware('role:CLIENT,TRAVAILLEUR')->group(function () {
        Route::post('/projects', [ProjectController::class, 'store']);
        Route::put('/projects/{project}', [ProjectController::class, 'update']);
        Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);
    });
    
    // Reviews (All authenticated users can view, CLIENT can create)
    Route::get('/reviews', [ReviewController::class, 'index']);
    Route::get('/reviews/{review}', [ReviewController::class, 'show']);
    Route::middleware('role:CLIENT')->group(function () {
        Route::post('/reviews', [ReviewController::class, 'store']);
        Route::put('/reviews/{review}', [ReviewController::class, 'update']);
        Route::delete('/reviews/{review}', [ReviewController::class, 'destroy']);
    });
    
    // Interactions (All authenticated users can view, CLIENT/TRAVAILLEUR can create)
    Route::get('/interactions', [InteractionController::class, 'index']);
    Route::get('/interactions/{interaction}', [InteractionController::class, 'show']);
    Route::middleware('role:CLIENT,TRAVAILLEUR')->group(function () {
        Route::post('/interactions', [InteractionController::class, 'store']);
        Route::put('/interactions/{interaction}', [InteractionController::class, 'update']);
        Route::delete('/interactions/{interaction}', [InteractionController::class, 'destroy']);
    });
    
    // AI Metadata (Admin only)
    Route::middleware('role:ADMIN')->group(function () {
        Route::apiResource('ai-metadata', AiMetadataController::class);
    });

    // Portfolio Builder Endpoints
    Route::get('/portfolio', [\App\Http\Controllers\Api\PortfolioController::class, 'myPortfolio']);
    Route::post('/portfolio', [\App\Http\Controllers\Api\PortfolioController::class, 'upsert']);
    Route::post('/portfolio/reorder', [\App\Http\Controllers\Api\PortfolioController::class, 'reorder']);
    Route::post('/portfolio/sections', [\App\Http\Controllers\Api\PortfolioSectionController::class, 'store']);
    Route::put('/portfolio/sections/{id}', [\App\Http\Controllers\Api\PortfolioSectionController::class, 'update']);
    Route::delete('/portfolio/sections/{id}', [\App\Http\Controllers\Api\PortfolioSectionController::class, 'destroy']);
    Route::post('/portfolio/items', [\App\Http\Controllers\Api\PortfolioItemController::class, 'store']);
    Route::put('/portfolio/items/{id}', [\App\Http\Controllers\Api\PortfolioItemController::class, 'update']);
    Route::delete('/portfolio/items/{id}', [\App\Http\Controllers\Api\PortfolioItemController::class, 'destroy']);
    Route::post('/portfolio/items/{id}/resubmit', [\App\Http\Controllers\Api\PortfolioItemController::class, 'resubmitSkill']);
    Route::get('/portfolio/rejected-skills', [\App\Http\Controllers\Api\PortfolioItemController::class, 'myRejectedSkills']);
    Route::post('/portfolio/media', [\App\Http\Controllers\Api\MediaController::class, 'store']);
    Route::delete('/portfolio/media/{id}', [\App\Http\Controllers\Api\MediaController::class, 'destroy']);
    Route::get('/workers-with-portfolios', [\App\Http\Controllers\Api\PortfolioController::class, 'workersWithPortfolios']);
    Route::get('/workers/{userId}/portfolio', [\App\Http\Controllers\Api\PortfolioController::class, 'getWorkerPortfolio']);
    
    // Before/After Projects
    Route::apiResource('before-after-projects', \App\Http\Controllers\Api\BeforeAfterProjectController::class);
    Route::get('/users/{userId}/before-after-projects', [\App\Http\Controllers\Api\BeforeAfterProjectController::class, 'userProjects']);
    
    // Admin Skill Validation (Admin only)
    Route::middleware('role:ADMIN')->group(function () {
        Route::get('/admin/skill-validation/pending', [\App\Http\Controllers\Api\Admin\SkillValidationController::class, 'pendingRequests']);
        Route::get('/admin/skill-validation/validated', [\App\Http\Controllers\Api\Admin\SkillValidationController::class, 'validatedSkills']);
        Route::get('/admin/skill-validation/rejected', [\App\Http\Controllers\Api\Admin\SkillValidationController::class, 'rejectedSkills']);
        Route::get('/admin/skill-validation/statistics', [\App\Http\Controllers\Api\Admin\SkillValidationController::class, 'statistics']);
        Route::post('/admin/skill-validation/{itemId}/validate', [\App\Http\Controllers\Api\Admin\SkillValidationController::class, 'validateSkill']);
        Route::post('/admin/skill-validation/{itemId}/reject', [\App\Http\Controllers\Api\Admin\SkillValidationController::class, 'rejectSkill']);
    });
    
    Route::middleware('role:ADMIN')->get('/flagged-items', function() {
        $flaggedItems = \App\Models\PortfolioItem::where('is_flagged', true)->with(['section.portfolio.user'])->get();
        $flaggedMedia = \App\Models\Media::where('is_flagged', true)->with(['item.section.portfolio.user'])->get();
        $result = [];
        foreach ($flaggedItems as $item) {
            $result[] = [
                'id' => $item->id,
                'type' => 'portfolio_item',
                'user_id' => $item->section->portfolio->user->id ?? null,
                'user_name' => $item->section->portfolio->user->name ?? null,
                'content' => $item->title,
                'flag_reason' => $item->flag_reason,
                'flagged_by' => $item->flagged_by,
                'flagged_at' => $item->flagged_at,
                'is_flagged' => $item->is_flagged,
                'admin_reviewed' => $item->admin_reviewed,
                'admin_review_notes' => $item->admin_review_notes,
                'admin_reviewed_at' => $item->admin_reviewed_at,
            ];
        }
        foreach ($flaggedMedia as $media) {
            $result[] = [
                'id' => $media->id,
                'type' => 'media',
                'user_id' => $media->item->section->portfolio->user->id ?? null,
                'user_name' => $media->item->section->portfolio->user->name ?? null,
                'content' => $media->url,
                'flag_reason' => $media->flag_reason,
                'flagged_by' => $media->flagged_by,
                'flagged_at' => $media->flagged_at,
                'is_flagged' => $media->is_flagged,
                'admin_reviewed' => $media->admin_reviewed,
                'admin_review_notes' => $media->admin_review_notes,
                'admin_reviewed_at' => $media->admin_reviewed_at,
            ];
        }
        return response()->json($result);
    });
    Route::post('/profile-photo', [\App\Http\Controllers\Api\UserController::class, 'uploadProfilePhoto']);

    // Work Agreement Endpoints (Updated Logic)
    Route::post('/work-agreements', [\App\Http\Controllers\Api\WorkAgreementController::class, 'store']);
    Route::get('/work-agreements/statistics', [\App\Http\Controllers\Api\WorkAgreementController::class, 'statistics']);
    Route::get('/my/work-agreements', [\App\Http\Controllers\Api\WorkAgreementController::class, 'myAgreements']);
    Route::middleware('role:ADMIN')->get('/admin/work-agreements', [\App\Http\Controllers\Api\WorkAgreementController::class, 'adminList']);
    Route::get('/work-agreements/{id}', [\App\Http\Controllers\Api\WorkAgreementController::class, 'show']);
    Route::post('/work-agreements/{id}/accept', [\App\Http\Controllers\Api\WorkAgreementController::class, 'accept']);
    Route::post('/work-agreements/{id}/decline', [\App\Http\Controllers\Api\WorkAgreementController::class, 'decline']);
    Route::post('/work-agreements/{id}/sign-and-fund', [\App\Http\Controllers\Api\WorkAgreementController::class, 'signAndFund']);
    Route::post('/work-agreements/{id}/start-work', [\App\Http\Controllers\Api\WorkAgreementController::class, 'startWork']);
    Route::post('/work-agreements/{id}/submit-proof', [\App\Http\Controllers\Api\WorkAgreementController::class, 'submitProof']);
    Route::post('/work-agreements/{id}/confirm-completion', [\App\Http\Controllers\Api\WorkAgreementController::class, 'confirmCompletion']);
    Route::post('/work-agreements/{id}/dispute', [\App\Http\Controllers\Api\WorkAgreementController::class, 'dispute']);
    Route::post('/work-agreements/{id}/cancel', [\App\Http\Controllers\Api\WorkAgreementController::class, 'cancel']);
    
    // Dispute Resolution Endpoints
    Route::post('/disputes/{agreementId}/evidence', [\App\Http\Controllers\Api\DisputeController::class, 'uploadEvidence']);
    Route::get('/disputes/{agreementId}/export', [\App\Http\Controllers\Api\DisputeController::class, 'exportReport']);
    Route::middleware('role:ADMIN')->group(function () {
        Route::get('/admin/disputes', [\App\Http\Controllers\Api\DisputeController::class, 'adminListDisputes']);
        Route::get('/admin/disputes/statistics', [\App\Http\Controllers\Api\DisputeController::class, 'disputeStatistics']);
        Route::post('/admin/disputes/{agreementId}/resolve', [\App\Http\Controllers\Api\DisputeController::class, 'resolveDispute']);
    });
    
    // Payment Endpoints
    Route::post('/payments/create-intent', [\App\Http\Controllers\Api\PaymentController::class, 'createPaymentIntent']);
    Route::post('/payments/confirm', [\App\Http\Controllers\Api\PaymentController::class, 'confirmPayment']);
    Route::post('/payments/release', [\App\Http\Controllers\Api\PaymentController::class, 'releasePayment']);
    Route::get('/payments/{agreementId}/status', [\App\Http\Controllers\Api\PaymentController::class, 'getPaymentStatus']);
    Route::post('/payments/setup-stripe-connect', [\App\Http\Controllers\Api\PaymentController::class, 'setupStripeConnect']);
    Route::get('/payments/stripe-connect-status', [\App\Http\Controllers\Api\PaymentController::class, 'getStripeConnectStatus']);
    Route::post('/payments/create-test-account', [\App\Http\Controllers\Api\PaymentController::class, 'createTestAccount']);
    Route::middleware('role:ADMIN')->group(function () {
        Route::post('/admin/payments/refund', [\App\Http\Controllers\Api\PaymentController::class, 'processRefund']);
        Route::get('/admin/payments/statistics', [\App\Http\Controllers\Api\PaymentController::class, 'getPaymentStatistics']);
    });

    // Stripe Connect Endpoints
    Route::post('/stripe/connect', [\App\Http\Controllers\Api\StripeConnectController::class, 'createConnectLink']);
    Route::get('/stripe/connect/status', [\App\Http\Controllers\Api\StripeConnectController::class, 'getConnectStatus']);
    Route::get('/stripe/onboarding/complete', [\App\Http\Controllers\Api\StripeConnectController::class, 'onboardingComplete']);
    Route::get('/stripe/onboarding/refresh', [\App\Http\Controllers\Api\StripeConnectController::class, 'onboardingRefresh']);

    // Signature Endpoints
    Route::post('/signature/init', [\App\Http\Controllers\Api\SignatureController::class, 'init']);
    Route::get('/signature/token', [\App\Http\Controllers\Api\SignatureController::class, 'getToken']);
    
    // Verification Endpoints
    Route::post('/verification/submit', [\App\Http\Controllers\Api\VerificationController::class, 'submit']);
    Route::post('/verification/retry', [\App\Http\Controllers\Api\VerificationController::class, 'retry']);
    Route::get('/verification/status', [\App\Http\Controllers\Api\VerificationController::class, 'status']);
    Route::middleware('role:ADMIN')->group(function () {
        Route::get('/admin/verifications', [\App\Http\Controllers\Api\VerificationController::class, 'adminQueue']);
        Route::post('/admin/verifications/{userId}/approve', [\App\Http\Controllers\Api\VerificationController::class, 'approve']);
        Route::post('/admin/verifications/{userId}/reject', [\App\Http\Controllers\Api\VerificationController::class, 'reject']);
    });

    // Admin Agreement & Moderation Endpoints
    Route::middleware('role:ADMIN')->group(function () {
        Route::get('/admin/agreements', [\App\Http\Controllers\Api\Admin\AgreementAdminController::class, 'listAgreements']);
        Route::get('/admin/disputes', [\App\Http\Controllers\Api\Admin\AgreementAdminController::class, 'listDisputes']);
        Route::post('/admin/users/{userId}/ban', [\App\Http\Controllers\Api\Admin\AgreementAdminController::class, 'banUser']);
        Route::post('/admin/users/{userId}/trust-flag', [\App\Http\Controllers\Api\Admin\AgreementAdminController::class, 'trustFlagUser']);
        Route::get('/admin/verification-queue', [\App\Http\Controllers\Api\Admin\AgreementAdminController::class, 'verificationQueue']);
    });

    // Job Offer Endpoints
    Route::get('/job-offers', [\App\Http\Controllers\Api\JobOfferController::class, 'index']);
    Route::post('/job-offers', [\App\Http\Controllers\Api\JobOfferController::class, 'store']);
    Route::get('/job-offers/{id}', [\App\Http\Controllers\Api\JobOfferController::class, 'show']);
    Route::put('/job-offers/{id}', [\App\Http\Controllers\Api\JobOfferController::class, 'update']);
    Route::delete('/job-offers/{id}', [\App\Http\Controllers\Api\JobOfferController::class, 'destroy']);
    Route::post('/job-offers/{id}/close', [\App\Http\Controllers\Api\JobOfferController::class, 'close']);
    Route::post('/job-offers/{id}/cancel', [\App\Http\Controllers\Api\JobOfferController::class, 'cancel']);

    // Job Application Endpoints
    Route::post('/job-offers/{jobOfferId}/apply', [\App\Http\Controllers\Api\JobApplicationController::class, 'apply']);
    Route::get('/job-offers/{jobOfferId}/applications', [\App\Http\Controllers\Api\JobApplicationController::class, 'listForJob']);
    Route::post('/job-applications/{applicationId}/accept', [\App\Http\Controllers\Api\JobApplicationController::class, 'accept']);
    Route::post('/job-applications/{applicationId}/reject', [\App\Http\Controllers\Api\JobApplicationController::class, 'reject']);
    Route::post('/job-applications/{applicationId}/withdraw', [\App\Http\Controllers\Api\JobApplicationController::class, 'withdraw']);
    Route::get('/my/job-offers', [\App\Http\Controllers\Api\JobOfferController::class, 'myJobOffers']);
    Route::get('/my/applications', [\App\Http\Controllers\Api\JobApplicationController::class, 'myApplications']);
    Route::get('/job-applications/{id}', [\App\Http\Controllers\Api\JobApplicationController::class, 'show']);
});
// Public portfolio view
Route::get('/portfolio/{username}', [\App\Http\Controllers\Api\PortfolioController::class, 'publicProfile']);
// Live preview for authenticated user
Route::middleware('auth:sanctum')->get('/portfolio-live-preview', [\App\Http\Controllers\Api\PortfolioController::class, 'livePreview']);

// User profile routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
    return $request->user();
    });
    Route::put('/user', [UserController::class, 'updateProfile']);
});
