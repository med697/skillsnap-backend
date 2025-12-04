<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('work_agreements', function (Blueprint $table) {
            // Dispute resolution fields
            $table->json('dispute_evidence')->nullable()->after('disputed_at');
            $table->string('admin_decision')->nullable()->after('dispute_evidence');
            $table->text('admin_decision_reason')->nullable()->after('admin_decision');
            $table->timestamp('admin_resolved_at')->nullable()->after('admin_decision_reason');
            $table->decimal('client_refund_amount', 10, 2)->nullable()->after('admin_resolved_at');
            
            // Additional tracking fields
            $table->json('chat_logs')->nullable()->after('client_refund_amount');
            $table->string('stripe_account_id')->nullable()->after('chat_logs');
            $table->string('mangopay_account_id')->nullable()->after('stripe_account_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('work_agreements', function (Blueprint $table) {
            $table->dropColumn([
                'dispute_evidence',
                'admin_decision',
                'admin_decision_reason',
                'admin_resolved_at',
                'client_refund_amount',
                'chat_logs',
                'stripe_account_id',
                'mangopay_account_id'
            ]);
        });
    }
};
