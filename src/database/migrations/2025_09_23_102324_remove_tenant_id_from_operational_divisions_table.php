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
        // Skip for SQLite (testing environment)
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('operational_divisions', function (Blueprint $table) {
            // Drop the tenant_id column directly (constraint might not exist)
            $table->dropColumn('tenant_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('operational_divisions', function (Blueprint $table) {
            // Add tenant_id column back
            $table->foreignId('tenant_id')->nullable()->constrained()->onDelete('cascade');
        });
    }
};
