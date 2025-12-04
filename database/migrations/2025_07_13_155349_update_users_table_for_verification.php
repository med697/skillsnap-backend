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
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'is_verified')) {
                $table->dropColumn('is_verified');
            }
            
            if (!Schema::hasColumn('users', 'verification_status')) {
                $table->enum('verification_status', ['not_requested', 'pending', 'rejected', 'approved'])->default('not_requested');
            }
            
            if (!Schema::hasColumn('users', 'verification_note')) {
                $table->text('verification_note')->nullable();
            }
            
            if (!Schema::hasColumn('users', 'cin_document_url')) {
                $table->string('cin_document_url')->nullable();
            }
            
            if (!Schema::hasColumn('users', 'face_photo_url')) {
                $table->string('face_photo_url')->nullable();
            }
            
            if (!Schema::hasColumn('users', 'verified_at')) {
                $table->timestamp('verified_at')->nullable();
            }
            
            if (!Schema::hasColumn('users', 'signature_token')) {
                $table->string('signature_token')->unique()->nullable();
            }
            
            if (!Schema::hasColumn('users', 'hourly_rate')) {
                $table->decimal('hourly_rate', 10, 2)->nullable();
            }
            
            if (!Schema::hasColumn('users', 'trust_flag')) {
                $table->boolean('trust_flag')->default(false)->after('banned');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_verified')->default(false);
            $table->dropColumn([
                'verification_status',
                'verification_note',
                'cin_document_url',
                'face_photo_url',
                'verified_at',
                'signature_token',
                'hourly_rate',
            ]);
        });
    }
};
