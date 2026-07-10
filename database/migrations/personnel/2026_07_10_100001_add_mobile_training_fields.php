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
        Schema::table('training_route_location_learning_records', function (Blueprint $table) {
            $table->string('train_number')->nullable()->after('is_return_trip');
        });

        Schema::table('training_content_learning_records', function (Blueprint $table) {
            $table->text('rejection_reason')->nullable()->after('trainer_notes');
        });

        Schema::table('training_route_location_learning_records', function (Blueprint $table) {
            $table->text('rejection_reason')->nullable()->after('trainer_notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('training_route_location_learning_records', function (Blueprint $table) {
            $table->dropColumn(['train_number', 'rejection_reason']);
        });

        Schema::table('training_content_learning_records', function (Blueprint $table) {
            $table->dropColumn(['rejection_reason']);
        });
    }
};
