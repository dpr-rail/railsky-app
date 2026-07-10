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
        Schema::table('employee_functions', function (Blueprint $table) {
            if (Schema::hasColumn('employee_functions', 'tenant_id')) {
                // Composite indexes referencing tenant_id must be dropped
                // first — SQLite's native DROP COLUMN errors on dependent
                // indexes (Postgres cascades automatically, which is why
                // this only ever surfaced against a SQLite test DB).
                $table->dropIndex(['tenant_id', 'is_active']);
                $table->dropIndex(['tenant_id', 'code']);
                $table->dropColumn('tenant_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_functions', function (Blueprint $table) {
            // Add tenant_id column back
            $table->foreignId('tenant_id')->nullable()->constrained()->onDelete('cascade');
        });
    }
};
