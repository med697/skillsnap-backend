<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained('portfolio_sections')->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->integer('order')->default(0);
            $table->string('skill')->nullable();
            $table->boolean('has_proof')->default(false);
            $table->boolean('skill_validated')->default(false);
            $table->timestamp('skill_validated_at')->nullable();
            $table->string('validated_by')->nullable();
            $table->text('validation_notes')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('portfolio_items');
    }
}; 