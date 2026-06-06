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
        // Skip for SQLite (testing environment)
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        // PostgreSQL requires using raw SQL to modify enum types
        DB::statement('ALTER TABLE subscription_items DROP CONSTRAINT IF EXISTS subscription_items_status_check');
        DB::statement("ALTER TABLE subscription_items ADD CONSTRAINT subscription_items_status_check CHECK (status IN ('active', 'inactive', 'cancelled', 'expired', 'read_only', 'deactivated'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        DB::statement('ALTER TABLE subscription_items DROP CONSTRAINT IF EXISTS subscription_items_status_check');
        DB::statement("ALTER TABLE subscription_items ADD CONSTRAINT subscription_items_status_check CHECK (status IN ('active', 'inactive', 'cancelled', 'expired'))");
    }
};
