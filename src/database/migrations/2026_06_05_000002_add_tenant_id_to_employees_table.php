<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add tenant_id to employees table.
 *
 * The original create_employees_table migration omitted tenant_id assuming
 * per-tenant separate databases, but the app uses a single shared database.
 * Without tenant_id, tenant isolation for employee queries is impossible.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('employees', 'tenant_id')) {
            return;
        }

        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('tenant_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->onDelete('cascade');

            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('employees', 'tenant_id')) {
            return;
        }

        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropIndex(['tenant_id', 'status']);
            $table->dropColumn('tenant_id');
        });
    }
};
