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
            // Remove tenant_id since users are now stored in tenant databases only
            $table->dropForeign(['tenant_id']);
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
            $table->foreignId('tenant_id')->nullable()->constrained()->onDelete('cascade');
            $table->index(['tenant_id', 'user_type']);
            $table->index(['is_active', 'tenant_id']);
        });
    }
};
