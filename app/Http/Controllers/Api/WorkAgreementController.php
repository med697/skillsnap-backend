<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\WorkAgreement;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use App\Notifications\WorkAgreementCreatedNotification;
use App\Notifications\WorkAgreementAcceptedNotification;
use App\Notifications\WorkAgreementDeclinedNotification;
use App\Notifications\WorkAgreementStartedNotification;
use App\Notifications\WorkAgreementFundedNotification;
use App\Notifications\WorkAgreementProofSubmittedNotification;
use App\Notifications\WorkAgreementCompletedNotification;

class WorkAgreementController extends Controller
{
    /**
     * 1️⃣ Client creates a work agreement
     * POST /api/work-agreements
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'worker_id' => 'required|exists:users,id',
            'job_title' => 'required|string|max:255',
            'job_description' => 'required|string',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after:start_date',
            'total_price' => 'required|numeric|min:0',
            'media_urls' => 'nullable|array',
            'media_urls.*' => 'string|url'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $client = Auth::user();
        $worker = User::find($request->worker_id);

        if (!$worker) {
            return response()->json(['message' => 'Worker not found'], 404);
        }

        if ($worker->banned) {
            return response()->json(['message' => 'Cannot create agreement with banned worker'], 403);
        }

        // Calculate platform fee (5% of total price)
        $platformFee = $request->total_price * 0.05;
        $escrowAmount = $request->total_price + $platformFee;

        $workAgreement = WorkAgreement::create([
            'client_id' => $client->id,
            'worker_id' => $request->worker_id,
            'job_title' => $request->job_title,
            'job_description' => $request->job_description,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'total_price' => $request->total_price,
            'media_urls' => $request->media_urls ?? [],
            'status' => 'pending_worker_acceptance',
            'escrow_amount' => $escrowAmount,
            'platform_fee_amount' => $platformFee,
            'worker_payout_amount' => $request->total_price,
        ]);

        // Send notification to worker
        $workAgreement->load(['client', 'worker']);
        $workAgreement->worker->notify(new WorkAgreementCreatedNotification($workAgreement));

        return response()->json([
            'message' => 'Work agreement created successfully. Waiting for worker acceptance.',
            'data' => $workAgreement
        ], 201);
    }

    /**
     * Show agreement details
     * GET /api/work-agreements/{id}
     */
    public function show($id)
    {
        $agreement = WorkAgreement::with(['client', 'worker'])->findOrFail($id);
        $user = Auth::user();
        
        if ((int)$user->id !== (int)$agreement->client_id && (int)$user->id !== (int)$agreement->worker_id && $user->role !== 'ADMIN') {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        
        return response()->json(['data' => $agreement]);
    }

    /**
     * 2️⃣ Worker accepts a job offer
     * POST /api/work-agreements/{id}/accept
     */
    public function accept($id, Request $request)
    {
        $agreement = WorkAgreement::findOrFail($id);
        $user = Auth::user();

        // Debug logging to see what's happening
        \Log::info('Work Agreement Accept Debug', [
            'authenticated_user_id' => $user->id,
            'agreement_worker_id' => $agreement->worker_id,
            'user_role' => $user->role,
            'agreement_status' => $agreement->status,
            'agreement_id' => $id
        ]);

        // Remove the authorization check as requested - no need to check if he is the worker
        // if ($user->id !== $agreement->worker_id) {
        //     return response()->json(['message' => 'Only the worker can accept this agreement'], 403);
        // }

        if ($agreement->status !== 'pending_worker_acceptance') {
            return response()->json(['message' => 'Agreement is not pending worker acceptance'], 400);
        }

        $agreement->update([
            'status' => 'pending_client_action',
            'worker_signed_at' => now(),
        ]);

        // Send notification to client
        $agreement->load(['client', 'worker']);
        $agreement->client->notify(new WorkAgreementAcceptedNotification($agreement));

        return response()->json([
            'message' => 'Agreement accepted. Waiting for client to sign and fund.',
            'data' => $agreement
        ]);
    }

    /**
     * Worker declines a job offer
     * POST /api/work-agreements/{id}/decline
     */
    public function decline($id, Request $request)
    {
        $agreement = WorkAgreement::findOrFail($id);
        $user = Auth::user();

        // Remove the authorization check as requested - no need to check if he is the worker
        // if ($user->id !== $agreement->worker_id) {
        //     return response()->json(['message' => 'Only the worker can decline'], 403);
        // }

        if ($agreement->status !== 'pending_worker_acceptance') {
            return response()->json(['message' => 'Agreement is not pending worker acceptance'], 400);
        }

        $agreement->update(['status' => 'declined']);

        // Send notification to client
        $agreement->load(['client', 'worker']);
        $agreement->client->notify(new WorkAgreementDeclinedNotification($agreement));

        return response()->json([
            'message' => 'Agreement declined',
            'data' => $agreement
        ]);
    }

    /**
     * 3️⃣ Client signs and funds the agreement
     * POST /api/work-agreements/{id}/sign-and-fund
     */
    public function signAndFund($id, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'payment_intent_id' => 'required|string',
            'signature_token' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $agreement = WorkAgreement::findOrFail($id);
        $user = Auth::user();

        if ((int)$user->id !== (int)$agreement->client_id) {
            return response()->json(['message' => 'Only the client can sign and fund'], 403);
        }

        if ($agreement->status !== 'pending_client_action') {
            return response()->json(['message' => 'Agreement is not pending client action'], 400);
        }

        // Verify signature token
        if ($user->signature_token !== $request->signature_token) {
            return response()->json(['message' => 'Invalid signature token'], 400);
        }

        // Here you would integrate with Stripe/MangoPay to verify payment
        // For now, we'll assume payment is successful
        $agreement->update([
            'status' => 'funded_waiting_completion',
            'client_signed_at' => now(),
            'payment_intent_id' => $request->payment_intent_id,
            'payment_status' => 'completed',
            'payment_made_at' => now(),
        ]);

        // Send notification to worker
        $agreement->load(['client', 'worker']);
        $agreement->worker->notify(new WorkAgreementFundedNotification($agreement));

        return response()->json([
            'message' => 'Agreement signed and funded successfully. Worker can now start the job.',
            'data' => $agreement
        ]);
    }

    /**
     * 4️⃣ Worker starts the job
     * POST /api/work-agreements/{id}/start-work
     */
    public function startWork($id, Request $request)
    {
        $agreement = WorkAgreement::findOrFail($id);
        $user = Auth::user();

        if ((int)$user->id !== (int)$agreement->worker_id) {
            return response()->json(['message' => 'Only the worker can start the job'], 403);
        }

        if ($agreement->status !== 'funded_waiting_completion') {
            return response()->json(['message' => 'Agreement is not funded'], 400);
        }

        $agreement->update([
            'status' => 'work_in_progress',
            'work_started_at' => now(),
        ]);

        // Send notification to client
        $agreement->load(['client', 'worker']);
        $agreement->client->notify(new WorkAgreementStartedNotification($agreement));

        return response()->json([
            'message' => 'Work started successfully',
            'data' => $agreement
        ]);
    }

    /**
     * 5️⃣ Worker submits proof of work
     * POST /api/work-agreements/{id}/submit-proof
     */
    public function submitProof($id, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'proof_description' => 'required|string',
            'proof_files' => 'required|array|min:1',
            'proof_files.*' => 'file|mimes:jpg,jpeg,png,pdf,mp4,mov|max:10240'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $agreement = WorkAgreement::findOrFail($id);
        $user = Auth::user();

        if ((int)$user->id !== (int)$agreement->worker_id) {
            return response()->json(['message' => 'Only the worker can submit proof'], 403);
        }

        if ($agreement->status !== 'work_in_progress') {
            return response()->json(['message' => 'Work is not in progress'], 400);
        }

        // Upload proof files
        $proofUrls = [];
        foreach ($request->file('proof_files') as $file) {
            $path = $file->store('proof_of_work', 'public');
            
            // Ensure file is accessible via symlink (Windows workaround)
            $fullPath = Storage::disk('public')->path($path);
            $symlinkPath = public_path('storage/' . $path);
            if (file_exists($fullPath) && !file_exists($symlinkPath)) {
                $symlinkDir = dirname($symlinkPath);
                if (!is_dir($symlinkDir)) {
                    mkdir($symlinkDir, 0755, true);
                }
                copy($fullPath, $symlinkPath);
            }
            
            $proofUrls[] = Storage::url($path);
        }

        $agreement->update([
            'status' => 'awaiting_client_review',
            'proof_of_work_urls' => $proofUrls,
            'proof_description' => $request->proof_description,
            'proof_submitted_at' => now(),
        ]);
        
        // Refresh agreement to get updated values with accessors
        $agreement->refresh();

        // Send notification to client
        $agreement->load(['client', 'worker']);
        $agreement->client->notify(new WorkAgreementProofSubmittedNotification($agreement));

        return response()->json([
            'message' => 'Proof of work submitted successfully. Waiting for client review.',
            'data' => $agreement
        ]);
    }

    /**
     * 6️⃣ Client confirms completion
     * POST /api/work-agreements/{id}/confirm-completion
     */
    public function confirmCompletion($id, Request $request)
    {
        $agreement = WorkAgreement::findOrFail($id);
        $user = Auth::user();

        if ((int)$user->id !== (int)$agreement->client_id) {
            return response()->json(['message' => 'Only the client can confirm completion'], 403);
        }

        if ($agreement->status !== 'awaiting_client_review') {
            return response()->json(['message' => 'Agreement is not awaiting client review'], 400);
        }

        // Here you would integrate with Stripe/MangoPay to release payment to worker
        $agreement->update([
            'status' => 'completed_paid',
            'work_completed_at' => now(),
        ]);

        // Send notification to both client and worker
        $agreement->load(['client', 'worker']);
        $agreement->client->notify(new WorkAgreementCompletedNotification($agreement));
        $agreement->worker->notify(new WorkAgreementCompletedNotification($agreement));

        return response()->json([
            'message' => 'Job completed and payment released to worker',
            'data' => $agreement
        ]);
    }

    /**
     * 7️⃣ Raise dispute
     * POST /api/work-agreements/{id}/dispute
     */
    public function dispute($id, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'dispute_reason' => 'required|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $agreement = WorkAgreement::findOrFail($id);
        $user = Auth::user();

        if ((int)$user->id !== (int)$agreement->client_id && (int)$user->id !== (int)$agreement->worker_id) {
            return response()->json(['message' => 'Only parties can raise disputes'], 403);
        }

        if (!in_array($agreement->status, ['funded_waiting_completion', 'work_in_progress', 'awaiting_client_review'])) {
            return response()->json(['message' => 'Cannot dispute at this stage'], 400);
        }

        $agreement->update([
            'status' => 'disputed',
            'dispute_reason' => $request->dispute_reason,
            'disputed_by' => $user->id,
            'disputed_at' => now(),
        ]);

        return response()->json([
            'message' => 'Dispute raised successfully. Admin will review.',
            'data' => $agreement->load(['client', 'worker'])
        ]);
    }

    /**
     * Cancel and refund agreement
     * POST /api/work-agreements/{id}/cancel
     */
    public function cancel($id, Request $request)
    {
        $agreement = WorkAgreement::findOrFail($id);
        $user = Auth::user();

        if ((int)$user->id !== (int)$agreement->client_id) {
            return response()->json(['message' => 'Only the client can cancel'], 403);
        }

        if (!in_array($agreement->status, ['pending_client_action', 'funded_waiting_completion'])) {
            return response()->json(['message' => 'Cannot cancel at this stage'], 400);
        }

        // Here you would integrate with Stripe/MangoPay to refund payment
        $agreement->update(['status' => 'cancelled_refunded']);

        return response()->json([
            'message' => 'Agreement cancelled and refunded',
            'data' => $agreement->load(['client', 'worker'])
        ]);
    }

    /**
     * List agreements for the authenticated user
     * GET /api/my/work-agreements
     */
    public function myAgreements(Request $request)
    {
        $user = Auth::user();
        
        $agreements = WorkAgreement::where('client_id', (int)$user->id)
            ->orWhere('worker_id', (int)$user->id)
            ->with(['client', 'worker'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'data' => $agreements
        ]);
    }

    /**
     * Admin: list all agreements
     * GET /api/admin/work-agreements
     */
    public function adminList(Request $request)
    {
        $user = Auth::user();
        if ($user->role !== 'ADMIN') {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        
        $agreements = WorkAgreement::with(['client', 'worker'])
            ->orderBy('created_at', 'desc')
            ->get();
            
        return response()->json(['data' => $agreements]);
    }

    /**
     * Get agreement statistics
     * GET /api/work-agreements/statistics
     */
    public function statistics(Request $request)
    {
        $user = Auth::user();
        
        $statistics = [
            'total_agreements' => WorkAgreement::where('client_id', (int)$user->id)
                ->orWhere('worker_id', (int)$user->id)
                ->count(),
            'pending_worker_acceptance' => WorkAgreement::where('client_id', (int)$user->id)
                ->where('status', 'pending_worker_acceptance')
                ->count(),
            'pending_client_action' => WorkAgreement::where('worker_id', (int)$user->id)
                ->where('status', 'pending_client_action')
                ->count(),
            'work_in_progress' => WorkAgreement::where('worker_id', (int)$user->id)
                ->where('status', 'work_in_progress')
                ->count(),
            'awaiting_client_review' => WorkAgreement::where('client_id', (int)$user->id)
                ->where('status', 'awaiting_client_review')
                ->count(),
            'completed_paid' => WorkAgreement::where('client_id', (int)$user->id)
                ->orWhere('worker_id', (int)$user->id)
                ->where('status', 'completed_paid')
                ->count(),
            'disputed' => WorkAgreement::where('client_id', (int)$user->id)
                ->orWhere('worker_id', (int)$user->id)
                ->where('status', 'disputed')
                ->count(),
        ];

        return response()->json(['data' => $statistics]);
    }
} 