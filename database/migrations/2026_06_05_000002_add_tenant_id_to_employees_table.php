<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add a plain (non-FK) tenant_id column to the employees table.
 *
 * This installation is single-tenant now (see the OSS pivot), so there is no
 * more "tenants" table to reference. The column is kept as an inert legacy
 * field since a lot of existing code still reads/writes it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('employees', 'tenant_id')) {
            return;
        }

        Schema::table('employees', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable()->after('id');

            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('employees', 'tenant_id')) {
            return;
        }

        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'status']);
            $table->dropColumn('tenant_id');
        });
    }
};
