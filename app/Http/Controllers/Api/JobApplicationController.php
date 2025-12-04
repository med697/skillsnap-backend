<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\JobOffer;
use App\Models\JobApplication;
use App\Models\WorkAgreement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Notifications\JobApplicationReceivedNotification;
use App\Notifications\JobApplicationAcceptedNotification;
use App\Notifications\JobApplicationRejectedNotification;

class JobApplicationController extends Controller
{
    // Worker applies to a job offer
    public function apply(Request $request, $jobOfferId)
    {
        $validator = Validator::make($request->all(), [
            'cover_letter' => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }
        $worker = Auth::user();
        $jobOffer = JobOffer::findOrFail($jobOfferId);
        if ($jobOffer->status !== 'OPEN') {
            return response()->json(['message' => 'Job offer is not open'], 400);
        }
        // Prevent duplicate applications
        if (JobApplication::where('job_offer_id', $jobOfferId)->where('worker_id', $worker->id)->exists()) {
            return response()->json(['message' => 'You have already applied to this job offer'], 409);
        }
        $application = JobApplication::create([
            'job_offer_id' => $jobOfferId,
            'worker_id' => $worker->id,
            'cover_letter' => $request->cover_letter,
            'status' => 'PENDING',
        ]);

        // Send notification to client
        $application->load(['jobOffer.client', 'worker']);
        $jobOffer->client->notify(new JobApplicationReceivedNotification($application));

        return response()->json(['message' => 'Application submitted', 'data' => $application], 201);
    }

    // List all applications for a job offer (open to any authenticated user)
public function listForJob($jobOfferId)
{
    $jobOffer = JobOffer::findOrFail($jobOfferId);

    $applications = JobApplication::where('job_offer_id', $jobOfferId)
        ->with('worker')
        ->get();

    return response()->json(['data' => $applications]);
}


    // List all applications for the authenticated worker
    public function myApplications(Request $request)
    {
        $worker = Auth::user();
        $applications = JobApplication::where('worker_id', $worker->id)->with('jobOffer')->orderBy('created_at', 'desc')->get();
        return response()->json(['data' => $applications]);
    }

    // Get details of a single job application
    public function show($id)
    {
        $application = JobApplication::with(['jobOffer', 'worker'])->findOrFail($id);
        $user = Auth::user();
        // Only the worker or the client who owns the job offer can view
        if ($application->worker_id !== $user->id && $application->jobOffer->client_id !== $user->id && $user->role !== 'ADMIN') {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        return response()->json(['data' => $application]);
    }

    // Client accepts an application (auto-creates WorkAgreement)
    public function accept($applicationId)
{
    $application = JobApplication::findOrFail($applicationId);
    $jobOffer = $application->jobOffer;

    // proceed (you said remove checks)
    $application->status = 'ACCEPTED';
    $application->save();

    JobApplication::where('job_offer_id', $jobOffer->id)
        ->where('id', '!=', $application->id)
        ->where('status', 'PENDING')
        ->update(['status' => 'REJECTED']);

    $jobOffer->status = 'IN_PROGRESS';
    $jobOffer->save();

    // Calculate total_price as average of budget_min and budget_max
    $totalPrice = 0;
    if ($jobOffer->budget_min && $jobOffer->budget_max) {
        $totalPrice = ($jobOffer->budget_min + $jobOffer->budget_max) / 2;
    } elseif ($jobOffer->budget_min) {
        $totalPrice = $jobOffer->budget_min;
    } elseif ($jobOffer->budget_max) {
        $totalPrice = $jobOffer->budget_max;
    }

    // Calculate platform fee (5% of total price)
    $platformFee = $totalPrice * 0.05;
    $escrowAmount = $totalPrice + $platformFee;

    $agreement = WorkAgreement::create([
        'client_id'             => $jobOffer->client_id,
        'worker_id'             => $application->worker_id,
        'job_offer_id'          => $jobOffer->id,
        'application_id'        => $application->id,
        'job_title'             => $jobOffer->title ?? '',
        'job_description'       => $jobOffer->description ?? '',

        // make Postgres happy (were NOT NULL in your errors)
        'start_date'            => now()->toDateString(),
        'end_date'              => now()->addMonth()->toDateString(),

        'total_price'           => round($totalPrice, 2),
        'media_urls'            => [],

        'client_signed_at'      => null,
        'worker_signed_at'      => null,

        'status'                => 'pending_client_action',
        'agreement_pdf_url'     => null,
        'payment_intent_id'     => null,
        'payment_status'        => 'pending',

        'proof_of_work_urls'    => [],
        'proof_description'     => null,
        'proof_submitted_at'    => null,

        'payment_made_at'       => null,
        'work_started_at'       => null,
        'work_completed_at'     => null,

        'dispute_reason'        => null,
        'disputed_by'           => null,
        'disputed_at'           => null,
        'dispute_evidence'      => [],

        'admin_decision'        => null,
        'admin_decision_reason' => null,
        'admin_resolved_at'     => null,

        'escrow_amount'         => round($escrowAmount, 2),
        'worker_payout_amount'  => round($totalPrice, 2),
        'platform_fee_amount'   => round($platformFee, 2),
        'client_refund_amount'  => 0,

        'chat_logs'             => [],
        'stripe_account_id'     => null,
        'mangopay_account_id'   => null,
    ]);

    // Send notification to worker
    $agreement->load(['client','worker','jobOffer','application']);
    $application->worker->notify(new JobApplicationAcceptedNotification($application));

    return response()->json([
        'message' => 'Application accepted and work agreement created',
        'data'    => $agreement,
    ]);
}


    // Reject an application (no restriction)
    public function reject($applicationId)
    {
        $application = JobApplication::findOrFail($applicationId);
        $application->status = 'REJECTED';
        $application->save();

        // Send notification to worker
        $application->load(['jobOffer', 'worker']);
        $application->worker->notify(new JobApplicationRejectedNotification($application));

        return response()->json(['message' => 'Application rejected', 'data' => $application]);
    }
    // Worker withdraws their application
    public function withdraw($applicationId)
    {
        $application = JobApplication::findOrFail($applicationId);
        $worker = Auth::user();
        if ($application->worker_id !== $worker->id || $application->status !== 'PENDING') {
            return response()->json(['message' => 'Forbidden or application not pending'], 403);
        }
        $application->status = 'WITHDRAWN';
        $application->save();
        return response()->json(['message' => 'Application withdrawn', 'data' => $application]);
    }
}
