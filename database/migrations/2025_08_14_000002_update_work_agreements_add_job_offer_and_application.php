<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_agreements', function (Blueprint $table) {
            $table->foreignId('job_offer_id')->nullable()->constrained('job_offers')->onDelete('set null');
            $table->foreignId('application_id')->nullable()->constrained('job_applications')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('work_agreements', function (Blueprint $table) {
            $table->dropForeign(['job_offer_id']);
            $table->dropColumn('job_offer_id');
            $table->dropForeign(['application_id']);
            $table->dropColumn('application_id');
        });
    }
};


