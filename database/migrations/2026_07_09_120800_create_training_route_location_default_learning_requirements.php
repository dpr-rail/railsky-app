<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Usual/default learning-unit-type x experience-type repetitions for a training route or
     * location, defined once alongside the route/location itself (Settings > Ausbildung > Orte &
     * Strecken). Used as an editable starting template when assigning that route/location's
     * requirements to a specific deployment location, so admins don't re-enter the same standard
     * values for every Einsatzstelle.
     */
    public function up(): void
    {
        Schema::create('training_route_location_default_learning_requirements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('training_route_id')->nullable();
            $table->unsignedBigInteger('training_location_id')->nullable();
            $table->unsignedBigInteger('learning_unit_type_id');
            $table->unsignedBigInteger('professional_experience_type_id');
            $table->integer('default_repetitions')->default(1);
            $table->boolean('default_return_trip')->default(false);
            $table->timestamps();

            $table->foreign('training_route_id', 'training_route_loc_default_route_foreign')
                ->references('id')->on('training_routes')->cascadeOnDelete();
            $table->foreign('training_location_id', 'training_route_loc_default_location_foreign')
                ->references('id')->on('training_locations')->cascadeOnDelete();
            $table->foreign('learning_unit_type_id', 'training_route_loc_default_unit_type_foreign')
                ->references('id')->on('learning_unit_types')->cascadeOnDelete();
            $table->foreign('professional_experience_type_id', 'training_route_loc_default_exp_type_foreign')
                ->references('id')->on('professional_experience_types')->cascadeOnDelete();

            $table->unique(
                ['training_route_id', 'training_location_id', 'learning_unit_type_id', 'professional_experience_type_id'],
                'training_route_loc_default_unique'
            );

            $table->comment('Default learning unit repetitions per route/location, used as a template for deployment location requirements (Personnel)');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_route_location_default_learning_requirements');
    }
};
