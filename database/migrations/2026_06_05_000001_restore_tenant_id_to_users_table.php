<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Restore tenant_id to users table.
 *
 * The 2025_10_25 migration prematurely removed tenant_id under the assumption
 * of per-tenant separate databases, but the app uses a single shared database.
 * The Tenant::users() relationship (hasMany) requires tenant_id on users.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'tenant_id')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tenant_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->onDelete('cascade');

            $table->index(['tenant_id', 'user_type']);
            $table->index(['is_active', 'tenant_id']);
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'tenant_id')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropIndex(['tenant_id', 'user_type']);
            $table->dropIndex(['is_active', 'tenant_id']);
            $table->dropColumn('tenant_id');
        });
    }
};
