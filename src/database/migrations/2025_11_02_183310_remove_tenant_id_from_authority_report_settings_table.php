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
        Schema::table('authority_report_settings', function (Blueprint $table) {
            if (Schema::hasColumn('authority_report_settings', 'tenant_id')) {
                // Drop foreign key constraint first if it exists
                $table->dropForeign(['tenant_id']);
                // Then drop the column
                $table->dropColumn('tenant_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('authority_report_settings', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->onDelete('cascade');
        });
    }
};
