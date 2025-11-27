<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Only apply this migration for PostgreSQL
        if (DB::getDriverName() === 'pgsql') {
            // Use raw SQL for PostgreSQL-specific JSONB conversion
            DB::statement('ALTER TABLE notifications ALTER COLUMN data TYPE jsonb USING data::jsonb');
        }
        // SQLite already handles JSON natively, no migration needed
    }

    public function down(): void
    {
        // Skip for SQLite (testing environment)
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('notifications', function (Blueprint $table) {
            // Revert back to TEXT
            $table->text('data')->change();
        });
    }
};
