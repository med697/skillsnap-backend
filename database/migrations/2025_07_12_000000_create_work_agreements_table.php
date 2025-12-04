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
        Schema::create('work_agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('worker_id')->constrained('users')->onDelete('cascade');
            // REMOVE these two lines (they’ll be added by the later migration)
            // $table->foreignId('job_offer_id')->nullable()->constrained('job_offers')->onDelete('set null');
            // $table->foreignId('application_id')->nullable()->constrained('job_applications')->onDelete('set null');
            $table->string('job_title');
            $table->text('job_description');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('total_price', 10, 2);
            $table->json('media_urls')->nullable();
            $table->timestamp('client_signed_at')->nullable();
            $table->timestamp('worker_signed_at')->nullable();
            $table->enum('status', ['DRAFT', 'PENDING_SIGNATURE', 'SIGNED', 'IN_PROGRESS', 'COMPLETED', 'DISPUTED', 'CANCELLED'])->default('DRAFT');
            $table->string('agreement_pdf_url')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_agreements');
    }
}; 