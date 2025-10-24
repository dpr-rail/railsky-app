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
            // Date when cancellation was requested
            $table->timestamp('cancellation_requested_at')->nullable()->after('subscription_end');

            // Date when subscription will actually be cancelled (cancellation_requested_at + 30 days notice period)
            $table->date('cancellation_date')->nullable()->after('cancellation_requested_at');

            // Reason for cancellation
            $table->text('cancellation_reason')->nullable()->after('cancellation_date');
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
            $table->dropColumn(['cancellation_requested_at', 'cancellation_date', 'cancellation_reason']);
        });
    }
};
