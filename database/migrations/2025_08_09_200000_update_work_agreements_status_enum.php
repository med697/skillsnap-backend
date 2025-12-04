<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class UpdateWorkAgreementsStatusEnum extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // For PostgreSQL: drop and recreate the check constraint
        DB::statement("ALTER TABLE work_agreements DROP CONSTRAINT IF EXISTS work_agreements_status_check;");
        DB::statement("ALTER TABLE work_agreements ADD CONSTRAINT work_agreements_status_check CHECK (status IN ('pending', 'accepted', 'signed', 'active', 'completed', 'disputed'));");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to previous constraint (without 'accepted')
        DB::statement("ALTER TABLE work_agreements DROP CONSTRAINT IF EXISTS work_agreements_status_check;");
        DB::statement("ALTER TABLE work_agreements ADD CONSTRAINT work_agreements_status_check CHECK (status IN ('pending', 'signed', 'active', 'completed', 'disputed'));");
    }
}

