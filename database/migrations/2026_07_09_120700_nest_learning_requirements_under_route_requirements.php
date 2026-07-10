<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * route_location_learning_requirements previously duplicated the same
     * (deployment_location_id, route/location, experience_type) key already held by
     * deployment_location_route_requirements and was matched to it manually in
     * TrainingAssignmentService. Nesting it via a real FK makes a learning requirement an
     * explicit child of its route/location requirement (needed for the matrix editor: one
     * route-requirement row per route/location x experience type, with one learning-requirement
     * child per learning-unit-type column that's filled in).
     */
    public function up(): void
    {
        Schema::table('route_location_learning_requirements', function (Blueprint $table) {
            $table->dropForeign(['deployment_location_id']);
            $table->dropForeign(['training_route_id']);
            $table->dropForeign(['training_location_id']);
            $table->dropForeign(['professional_experience_type_id']);
            $table->dropColumn([
                'deployment_location_id',
                'training_route_id',
                'training_location_id',
                'professional_experience_type_id',
            ]);
        });

        Schema::table('route_location_learning_requirements', function (Blueprint $table) {
            $table->unsignedBigInteger('deployment_location_route_requirement_id')->after('id');

            $table->foreign('deployment_location_route_requirement_id')
                ->references('id')
                ->on('deployment_location_route_requirements')
                ->cascadeOnDelete();

            $table->unique(
                ['deployment_location_route_requirement_id', 'learning_unit_type_id'],
                'route_loc_learning_req_parent_unit_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('route_location_learning_requirements', function (Blueprint $table) {
            $table->dropUnique('route_loc_learning_req_parent_unit_unique');
            $table->dropForeign(['deployment_location_route_requirement_id']);
            $table->dropColumn('deployment_location_route_requirement_id');
        });

        Schema::table('route_location_learning_requirements', function (Blueprint $table) {
            $table->unsignedBigInteger('deployment_location_id')->nullable();
            $table->unsignedBigInteger('training_route_id')->nullable();
            $table->unsignedBigInteger('training_location_id')->nullable();
            $table->unsignedBigInteger('professional_experience_type_id')->nullable();

            $table->foreign('deployment_location_id')->references('id')->on('deployment_locations')->nullOnDelete();
            $table->foreign('training_route_id')->references('id')->on('training_routes')->nullOnDelete();
            $table->foreign('training_location_id')->references('id')->on('training_locations')->nullOnDelete();
            $table->foreign('professional_experience_type_id')->references('id')->on('professional_experience_types')->cascadeOnDelete();
        });
    }
};
