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
        // Add alternative ratio fields to training content types
        Schema::table('training_content_types', function (Blueprint $table) {
            $table->boolean('has_alternative_ratio')->default(false)->after('minimum_duration');
            $table->string('alternative_ratio_label')->nullable()->after('has_alternative_ratio');
            $table->decimal('alternative_ratio_value', 5, 2)->nullable()->after('alternative_ratio_label');
        });

        // Add flag to learning records to track if alternative ratio was used
        Schema::table('training_content_learning_records', function (Blueprint $table) {
            $table->boolean('used_alternative_ratio')->default(false)->after('duration_unit');
            $table->decimal('credited_duration', 8, 2)->nullable()->after('used_alternative_ratio');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('training_content_types', function (Blueprint $table) {
            $table->dropColumn(['has_alternative_ratio', 'alternative_ratio_label', 'alternative_ratio_value']);
        });

        Schema::table('training_content_learning_records', function (Blueprint $table) {
            $table->dropColumn(['used_alternative_ratio', 'credited_duration']);
        });
    }
};
