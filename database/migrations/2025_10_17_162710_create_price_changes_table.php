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
        Schema::create('price_changes', function (Blueprint $table) {
            $table->id();
            $table->string('billable_item_code');
            $table->foreign('billable_item_code')->references('code')->on('billable_items')->onDelete('cascade');

            // When the price change becomes effective
            $table->date('effective_date');

            // Type of price change: 'percentage', 'fixed_increase', 'fixed_value'
            $table->enum('change_type', ['percentage', 'fixed_increase', 'fixed_value']);

            // The value of the change
            // - For 'percentage': e.g., 5.0 means 5% increase
            // - For 'fixed_increase': e.g., 10.00 means +€10
            // - For 'fixed_value': e.g., 120.00 means new price is €120
            $table->decimal('change_value', 10, 2);

            // New calculated prices (will be calculated and stored when price change is created)
            $table->decimal('new_price_monthly', 10, 2);
            $table->decimal('new_price_yearly', 10, 2);

            // Optional reason/note for the price change
            $table->text('reason')->nullable();

            // Status: 'scheduled', 'active', 'superseded'
            $table->enum('status', ['scheduled', 'active', 'superseded'])->default('scheduled');

            // Who created this price change
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');

            $table->timestamps();

            // Index for querying active price changes
            $table->index(['billable_item_code', 'effective_date', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('price_changes');
    }
};
