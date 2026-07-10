<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The route/location relevance for a deployment location is no longer paired with its own
     * repetition count — required_repetitions lives exclusively on route_location_learning_requirements
     * (broken down per learning unit type), which is the only source TrainingAssignmentService actually
     * reads when pre-filling assignments. This column was never consumed downstream.
     */
    public function up(): void
    {
        Schema::table('deployment_location_route_requirements', function (Blueprint $table) {
            $table->dropColumn('required_repetitions');
        });
    }

    public function down(): void
    {
        Schema::table('deployment_location_route_requirements', function (Blueprint $table) {
            $table->integer('required_repetitions')->default(1);
        });
    }
};
