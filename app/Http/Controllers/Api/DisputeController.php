<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\WorkAgreement;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log; // Added for logging PDF generation errors

class DisputeController extends Controller
{
    /**
     * Upload additional evidence for dispute
     * POST /api/disputes/{agreementId}/evidence
     */
    public function uploadEvidence(Request $request, $agreementId)
    {
        $validator = Validator::make($request->all(), [
            'evidence_description' => 'required|string|max:1000',
            'evidence_files' => 'required|array|min:1',
            'evidence_files.*' => 'file|mimes:jpg,jpeg,png,pdf,mp4,mov,txt|max:10240'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $agreement = WorkAgreement::findOrFail($agreementId);
        $user = Auth::user();

        if ((int)$user->id !== (int)$agreement->client_id && (int)$user->id !== (int)$agreement->worker_id) {
            return response()->json(['message' => 'Only parties can upload evidence'], 403);
        }

        if ($agreement->status !== 'disputed') {
            return response()->json(['message' => 'Agreement is not disputed'], 400);
        }

        // Upload evidence files
        $evidenceUrls = [];
        foreach ($request->file('evidence_files') as $file) {
            $path = $file->store('dispute_evidence', 'public');
            $evidenceUrls[] = Storage::url($path);
        }

        // Store evidence in dispute_evidence table or as JSON in work_agreements
        $existingEvidence = $agreement->dispute_evidence ?? [];
        $newEvidence = [
            'user_id' => $user->id,
            'user_role' => $user->role,
            'description' => $request->evidence_description,
            'files' => $evidenceUrls,
            'uploaded_at' => now()->toISOString(),
        ];

        $agreement->update([
            'dispute_evidence' => array_merge($existingEvidence, [$newEvidence])
        ]);

        return response()->json([
            'message' => 'Evidence uploaded successfully',
            'data' => $agreement->load(['client', 'worker'])
        ]);
    }

    /**
     * Admin: Review dispute and make decision
     * POST /api/admin/disputes/{agreementId}/resolve
     */
    public function resolveDispute(Request $request, $agreementId)
    {
        $validator = Validator::make($request->all(), [
            'decision' => 'required|in:release_to_worker,refund_client,split_payment',
            'decision_reason' => 'required|string|max:1000',
            'worker_amount' => 'required_if:decision,split_payment|numeric|min:0',
            'client_amount' => 'required_if:decision,split_payment|numeric|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = Auth::user();
        if ($user->role !== 'ADMIN') {
            return response()->json(['message' => 'Only admins can resolve disputes'], 403);
        }

        $agreement = WorkAgreement::findOrFail($agreementId);

        if ($agreement->status !== 'disputed') {
            return response()->json(['message' => 'Agreement is not disputed'], 400);
        }

        $decision = $request->decision;
        $decisionReason = $request->decision_reason;

        // Here you would integrate with Stripe/MangoPay to process the decision
        switch ($decision) {
            case 'release_to_worker':
                // Release full payment to worker
                $agreement->update([
                    'status' => 'completed_paid',
                    'admin_decision' => $decision,
                    'admin_decision_reason' => $decisionReason,
                    'admin_resolved_at' => now(),
                    'work_completed_at' => now(),
                ]);
                break;

            case 'refund_client':
                // Refund full amount to client
                $agreement->update([
                    'status' => 'cancelled_refunded',
                    'admin_decision' => $decision,
                    'admin_decision_reason' => $decisionReason,
                    'admin_resolved_at' => now(),
                ]);
                break;

            case 'split_payment':
                // Split payment between worker and client
                $agreement->update([
                    'status' => 'completed_paid',
                    'admin_decision' => $decision,
                    'admin_decision_reason' => $decisionReason,
                    'admin_resolved_at' => now(),
                    'worker_payout_amount' => $request->worker_amount,
                    'client_refund_amount' => $request->client_amount,
                    'work_completed_at' => now(),
                ]);
                break;
        }

        return response()->json([
            'message' => 'Dispute resolved successfully',
            'data' => $agreement->load(['client', 'worker'])
        ]);
    }

    /**
     * Export dispute report as PDF
     * GET /api/disputes/{agreementId}/export
     */
    public function exportReport($agreementId)
    {
        $agreement = WorkAgreement::with(['client', 'worker'])->findOrFail($agreementId);
        $user = Auth::user();

        if ((int)$user->id !== (int)$agreement->client_id && (int)$user->id !== (int)$agreement->worker_id && $user->role !== 'ADMIN') {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        // Generate comprehensive PDF report data
        $reportData = [
            'agreement' => [
                'id' => $agreement->id,
                'title' => $agreement->job_title,
                'description' => $agreement->job_description,
                'start_date' => $agreement->start_date,
                'end_date' => $agreement->end_date,
                'status' => $agreement->status,
                'signed_pdf' => $agreement->agreement_pdf_url,
            ],
            'client' => [
                'id' => $agreement->client->id,
                'name' => $agreement->client->name,
                'email' => $agreement->client->email,
                'signed_at' => $agreement->client_signed_at,
                'signature_ip' => $agreement->client_signature_ip ?? null,
            ],
            'worker' => [
                'id' => $agreement->worker->id,
                'name' => $agreement->worker->name,
                'email' => $agreement->worker->email,
                'signed_at' => $agreement->worker_signed_at,
                'signature_ip' => $agreement->worker_signature_ip ?? null,
            ],
            'timeline' => [
                'created_at' => $agreement->created_at,
                'payment_made_at' => $agreement->payment_made_at,
                'work_started_at' => $agreement->work_started_at,
                'proof_submitted_at' => $agreement->proof_submitted_at,
                'disputed_at' => $agreement->disputed_at,
                'admin_resolved_at' => $agreement->admin_resolved_at,
            ],
            'communication' => $agreement->chat_logs ?? [],
            'evidence' => $agreement->dispute_evidence ?? [],
            'proof_of_work' => $agreement->proof_of_work_urls ?? [],
            'payment_details' => [
                'total_price' => $agreement->total_price ?? 0,
                'escrow_amount' => $agreement->escrow_amount ?? 0,
                'platform_fee' => $agreement->platform_fee_amount ?? 0,
                'worker_payout' => $agreement->worker_payout_amount ?? 0,
                'refund_amount' => $agreement->client_refund_amount ?? 0,
                'payment_status' => $agreement->payment_status ?? 'pending',
                'payment_intent_id' => $agreement->payment_intent_id,
            ],
            'dispute' => [
                'reason' => $agreement->dispute_reason,
                'raised_by' => $agreement->disputed_by,
                'admin_decision' => $agreement->admin_decision,
                'admin_reason' => $agreement->admin_decision_reason,
            ]
        ];

        try {
            // Generate PDF using DomPDF
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.dispute-report', ['reportData' => $reportData]);
            
            // Set paper size and orientation
            $pdf->setPaper('A4', 'portrait');
            
            // Generate filename
            $filename = "dispute_report_agreement_{$agreement->id}_" . now()->format('Y-m-d_H-i-s') . ".pdf";
            
            // Return PDF for download
            return $pdf->download($filename);
            
        } catch (\Exception $e) {
            Log::error('PDF generation failed: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'Failed to generate PDF report',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Admin: List all disputes
     * GET /api/admin/disputes
     */
    public function adminListDisputes(Request $request)
    {
        $user = Auth::user();
        if ($user->role !== 'ADMIN') {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $disputes = WorkAgreement::where('status', 'disputed')
            ->with(['client', 'worker'])
            ->orderBy('disputed_at', 'desc')
            ->get();

        return response()->json([
            'data' => $disputes
        ]);
    }

    /**
     * Get dispute statistics
     * GET /api/admin/disputes/statistics
     */
    public function disputeStatistics(Request $request)
    {
        $user = Auth::user();
        if ($user->role !== 'ADMIN') {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $statistics = [
            'total_disputes' => WorkAgreement::where('status', 'disputed')->count(),
            'resolved_disputes' => WorkAgreement::whereNotNull('admin_resolved_at')->count(),
            'pending_disputes' => WorkAgreement::where('status', 'disputed')->whereNull('admin_resolved_at')->count(),
            'disputes_by_month' => WorkAgreement::where('status', 'disputed')
                ->selectRaw('DATE_TRUNC(\'month\', disputed_at) as month, COUNT(*) as count')
                ->groupBy('month')
                ->orderBy('month', 'desc')
                ->get(),
        ];

        return response()->json([
            'data' => $statistics
        ]);
    }
}


