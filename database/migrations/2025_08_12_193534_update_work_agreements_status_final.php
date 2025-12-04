<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('work_agreements', function (Blueprint $table) {
            // Add new fields for payment and proof tracking
            $table->string('payment_intent_id')->nullable()->after('agreement_pdf_url');
            $table->string('payment_status')->default('pending')->after('payment_intent_id');
            $table->json('proof_of_work_urls')->nullable()->after('payment_status');
            $table->text('proof_description')->nullable()->after('proof_of_work_urls');
            $table->timestamp('proof_submitted_at')->nullable()->after('proof_description');
            $table->timestamp('payment_made_at')->nullable()->after('proof_submitted_at');
            $table->timestamp('work_started_at')->nullable()->after('payment_made_at');
            $table->timestamp('work_completed_at')->nullable()->after('work_started_at');
            $table->text('dispute_reason')->nullable()->after('work_completed_at');
            $table->string('disputed_by')->nullable()->after('dispute_reason');
            $table->timestamp('disputed_at')->nullable()->after('disputed_by');
            $table->decimal('escrow_amount', 10, 2)->nullable()->after('disputed_at');
            $table->decimal('worker_payout_amount', 10, 2)->nullable()->after('escrow_amount');
            $table->decimal('platform_fee_amount', 10, 2)->nullable()->after('worker_payout_amount');
        });

        // Drop existing constraint first
        DB::statement("ALTER TABLE work_agreements DROP CONSTRAINT IF EXISTS work_agreements_status_check");
        
        // Update existing status values to new format
        DB::statement("UPDATE work_agreements SET status = 'pending_worker_acceptance' WHERE status = 'pending'");
        DB::statement("UPDATE work_agreements SET status = 'pending_client_action' WHERE status = 'accepted'");
        DB::statement("UPDATE work_agreements SET status = 'funded_waiting_completion' WHERE status = 'signed'");
        DB::statement("UPDATE work_agreements SET status = 'work_in_progress' WHERE status = 'active'");
        DB::statement("UPDATE work_agreements SET status = 'completed_paid' WHERE status = 'completed'");

        // Create new constraint
        DB::statement("ALTER TABLE work_agreements ALTER COLUMN status TYPE VARCHAR(50)");
        DB::statement("ALTER TABLE work_agreements ADD CONSTRAINT work_agreements_status_check CHECK (status IN (
            'pending_worker_acceptance',
            'declined',
            'pending_client_action',
            'funded_waiting_completion',
            'work_in_progress',
            'awaiting_client_review',
            'completed_paid',
            'disputed',
            'cancelled_refunded'
        ))");
        DB::statement("ALTER TABLE work_agreements ALTER COLUMN status SET DEFAULT 'pending_worker_acceptance'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert status values
        DB::statement("UPDATE work_agreements SET status = 'pending' WHERE status = 'pending_worker_acceptance'");
        DB::statement("UPDATE work_agreements SET status = 'accepted' WHERE status = 'pending_client_action'");
        DB::statement("UPDATE work_agreements SET status = 'signed' WHERE status = 'funded_waiting_completion'");
        DB::statement("UPDATE work_agreements SET status = 'active' WHERE status = 'work_in_progress'");
        DB::statement("UPDATE work_agreements SET status = 'completed' WHERE status = 'completed_paid'");

        Schema::table('work_agreements', function (Blueprint $table) {
            $table->dropColumn([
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
                'escrow_amount',
                'worker_payout_amount',
                'platform_fee_amount'
            ]);
        });

        // Revert status constraint
        DB::statement("ALTER TABLE work_agreements DROP CONSTRAINT IF EXISTS work_agreements_status_check");
        DB::statement("ALTER TABLE work_agreements ALTER COLUMN status TYPE VARCHAR(50)");
        DB::statement("ALTER TABLE work_agreements ADD CONSTRAINT work_agreements_status_check CHECK (status IN (
            'pending',
            'accepted',
            'signed',
            'active',
            'completed',
            'disputed'
        ))");
        DB::statement("ALTER TABLE work_agreements ALTER COLUMN status SET DEFAULT 'pending'");
    }
};
