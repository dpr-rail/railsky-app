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
        Schema::table('training_content_learning_records', function (Blueprint $table) {
            $table->time('start_time')->nullable()->after('completed_date');
            $table->time('end_time')->nullable()->after('start_time');
            $table->string('shift_name')->nullable()->after('end_time');
            $table->decimal('duration_value', 8, 2)->nullable()->after('shift_name');
            $table->string('duration_unit')->nullable()->after('duration_value');
        });

        Schema::table('training_route_location_learning_records', function (Blueprint $table) {
            $table->time('start_time')->nullable()->after('completed_date');
            $table->time('end_time')->nullable()->after('start_time');
            $table->string('shift_name')->nullable()->after('end_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('training_content_learning_records', function (Blueprint $table) {
            $table->dropColumn(['start_time', 'end_time', 'shift_name', 'duration_value', 'duration_unit']);
        });

        Schema::table('training_route_location_learning_records', function (Blueprint $table) {
            $table->dropColumn(['start_time', 'end_time', 'shift_name']);
        });
    }
};
