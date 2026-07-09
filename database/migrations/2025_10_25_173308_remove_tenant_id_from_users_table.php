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
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'user_type']);
            $table->dropIndex(['is_active', 'tenant_id']);
            $table->dropColumn('tenant_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Restore tenant_id if rolling back
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->index(['tenant_id', 'user_type']);
            $table->index(['is_active', 'tenant_id']);
        });
    }
};
