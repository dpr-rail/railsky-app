<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (\Illuminate\Support\Facades\Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        // Drop the old constraint
        DB::statement('ALTER TABLE tenants DROP CONSTRAINT IF EXISTS tenants_status_check');

        // Add new constraint with all required status values
        DB::statement("
            ALTER TABLE tenants
            ADD CONSTRAINT tenants_status_check
            CHECK (status IN (
                'active',
                'trial',
                'inactive',
                'suspended',
                'cancelled',
                'grace_period',
                'read_only',
                'deleted'
            ))
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (\Illuminate\Support\Facades\Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        // Drop the new constraint
        DB::statement('ALTER TABLE tenants DROP CONSTRAINT IF EXISTS tenants_status_check');

        // Restore the old constraint (original 4 values)
        DB::statement("
            ALTER TABLE tenants
            ADD CONSTRAINT tenants_status_check
            CHECK (status IN ('active', 'inactive', 'suspended', 'deleted'))
        ");
    }
};
