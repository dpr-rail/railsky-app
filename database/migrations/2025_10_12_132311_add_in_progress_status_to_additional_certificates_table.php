<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        // Drop existing check constraint
        DB::statement('ALTER TABLE additional_certificates DROP CONSTRAINT additional_certificates_status_check');

        // Add new check constraint with 'in_progress'
        DB::statement("ALTER TABLE additional_certificates ADD CONSTRAINT additional_certificates_status_check CHECK (status::text = ANY (ARRAY['in_progress'::character varying, 'valid'::character varying, 'expiring'::character varying, 'expired'::character varying, 'suspended'::character varying, 'revoked'::character varying]::text[]))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {

        // Skip for SQLite (testing environment)

        if (Schema::getConnection()->getDriverName() === 'sqlite') {

            return;

        }

        // Update any existing 'in_progress' records to 'valid'
        DB::statement("UPDATE additional_certificates SET status = 'valid' WHERE status = 'in_progress'");

        // Drop existing check constraint
        DB::statement('ALTER TABLE additional_certificates DROP CONSTRAINT additional_certificates_status_check');

        // Recreate check constraint without 'in_progress'
        DB::statement("ALTER TABLE additional_certificates ADD CONSTRAINT additional_certificates_status_check CHECK (status::text = ANY (ARRAY['valid'::character varying, 'expiring'::character varying, 'expired'::character varying, 'suspended'::character varying, 'revoked'::character varying]::text[]))");
    }
};
