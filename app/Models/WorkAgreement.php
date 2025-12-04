<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkAgreement extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'worker_id',
        'job_offer_id',
        'application_id',
        'job_title',
        'job_description',
        'start_date',
        'end_date',
        'total_price',
        'media_urls',
        'client_signed_at',
        'worker_signed_at',
        'status',
        'agreement_pdf_url',
        'payment_intent_id',
        'payment_status',
        'proof_of_work_urls',
        'proof_description',
        'proof_submitted_at',
        'payment_made_at',
        'work_started_at',
        'work_completed_at',
        'dispute_reason',
        'disputed_by',
        'disputed_at',
        'dispute_evidence',
        'admin_decision',
        'admin_decision_reason',
        'admin_resolved_at',
        'escrow_amount',
        'worker_payout_amount',
        'platform_fee_amount',
        'client_refund_amount',
        'chat_logs',
        'stripe_account_id',
        'mangopay_account_id',
    ];

    protected $casts = [
        'media_urls' => 'array',
        'proof_of_work_urls' => 'array',
        'dispute_evidence' => 'array',
        'chat_logs' => 'array',
        'start_date' => 'date',
        'end_date' => 'date',
        'client_signed_at' => 'datetime',
        'worker_signed_at' => 'datetime',
        'proof_submitted_at' => 'datetime',
        'payment_made_at' => 'datetime',
        'work_started_at' => 'datetime',
        'work_completed_at' => 'datetime',
        'disputed_at' => 'datetime',
        'admin_resolved_at' => 'datetime',
        'total_price' => 'decimal:2',
        'escrow_amount' => 'decimal:2',
        'worker_payout_amount' => 'decimal:2',
        'platform_fee_amount' => 'decimal:2',
        'client_refund_amount' => 'decimal:2',
    ];

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function worker()
    {
        return $this->belongsTo(User::class, 'worker_id');
    }

    public function jobOffer()
    {
        return $this->belongsTo(JobOffer::class, 'job_offer_id');
    }

    public function application()
    {
        return $this->belongsTo(JobApplication::class, 'application_id');
    }

    /**
     * Accessor to convert proof_of_work_urls to full URLs
     * Similar to how before/after images and profile photos work
     * 
     * Note: Laravel applies the 'array' cast first, then calls this accessor
     * So $value will already be an array
     */
    public function getProofOfWorkUrlsAttribute($value)
    {
        // If value is null or empty, return empty array
        if (!$value || (is_array($value) && empty($value))) {
            return [];
        }

        // Handle case where cast might not have been applied (shouldn't happen, but safety check)
        $urls = is_array($value) ? $value : (json_decode($value, true) ?: []);
        
        if (!is_array($urls) || empty($urls)) {
            return [];
        }

        // Convert each URL to full URL if it's a relative path
        return array_values(array_filter(array_map(function ($url) {
            if (!$url || !is_string($url)) {
                return null;
            }

            // If it's already a full URL (external), return as is
            if (preg_match('/^https?:\/\//', $url)) {
                return $url;
            }

            // If it's a relative path, prepend the app URL
            if (str_starts_with($url, '/')) {
                return rtrim(config('app.url'), '/') . $url;
            }

            // Fallback: assume it's a relative path and prepend app URL
            return rtrim(config('app.url'), '/') . '/' . ltrim($url, '/');
        }, $urls)));
    }
} 