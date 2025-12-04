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
        // No longer needed: profile_photo is now in the base users table.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No action needed.
    }
};
