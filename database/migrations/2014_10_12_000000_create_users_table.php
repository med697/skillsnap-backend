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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('username')->unique();
            $table->string('phone')->nullable();
            $table->text('bio')->nullable();
            $table->string('city')->nullable();
            $table->string('role')->default('CLIENT');
            $table->string('main_skill')->nullable();
            $table->float('quality_score')->nullable();
            $table->text('quality_feedback')->nullable();
            $table->boolean('banned')->default(false);
            $table->string('ban_reason')->nullable();
            $table->enum('verification_status', ['not_requested', 'pending', 'rejected', 'approved'])->default('not_requested');
            $table->text('verification_note')->nullable();
            $table->string('cin_document_url')->nullable();
            $table->string('face_photo_url')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->string('profile_photo')->nullable();
            $table->string('signature_token')->unique()->nullable();
            $table->decimal('hourly_rate', 10, 2)->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
