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
        Schema::table('subscription_items', function (Blueprint $table) {
            // Add item_code column to link to billable_items
            $table->string('item_code')->nullable()->after('item_type');

            // Add foreign key constraint
            $table->foreign('item_code')
                  ->references('code')
                  ->on('billable_items')
                  ->onDelete('restrict'); // Prevent deletion of billable items in use

            // Add index for faster lookups
            $table->index('item_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Skip for SQLite (testing environment)
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('subscription_items', function (Blueprint $table) {
            $table->dropForeign(['item_code']);
            $table->dropIndex(['item_code']);
            $table->dropColumn('item_code');
        });
    }
};
