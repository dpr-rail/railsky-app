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
        // Training content types (e.g., "Betriebsordnung", "Signalkunde", "Fahrzeugtechnik")
        Schema::create('training_content_types', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "Betriebsordnung"
            $table->string('code')->unique(); // e.g., "BO"
            $table->text('description')->nullable();
            $table->enum('measurement_unit', [
                'hours',
                'shifts',
                'days',
                'count',
                'sessions',
                'kilometers',
            ])->default('hours'); // How duration is measured
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            // Database comment
            $table->comment('Training content types for personnel training management (Personnel)');
        });

        // Professional experience types (e.g., "Neu im Beruf", "Erfahrener TF", "Quereinsteiger")
        Schema::create('professional_experience_types', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "Neu im Beruf"
            $table->string('code')->unique(); // e.g., "NEW"
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->comment('Professional experience types for training requirement calculations (Personnel)');
        });

        // Learning unit types (e.g., "Selbstfahren", "Video schauen", "Bei Dunkelheit fahren")
        Schema::create('learning_unit_types', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "Selbstfahren"
            $table->string('code')->unique(); // e.g., "SELF_DRIVE"
            $table->text('description')->nullable();
            $table->enum('category', ['route', 'location', 'content'])->default('content');
            // 'route' = for routes only, 'location' = for locations only, 'content' = for training content
            $table->boolean('requires_trainer_confirmation')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->comment('Learning unit types for training activities (Personnel)');
        });

        // Required repetitions for training content based on experience
        Schema::create('training_content_requirements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('training_content_type_id');
            $table->unsignedBigInteger('professional_experience_type_id');
            $table->integer('required_repetitions')->default(1); // How many times to complete
            $table->timestamps();

            $table->foreign('training_content_type_id')
                ->references('id')
                ->on('training_content_types')
                ->cascadeOnDelete();

            $table->foreign('professional_experience_type_id')
                ->references('id')
                ->on('professional_experience_types')
                ->cascadeOnDelete();

            $table->unique(
                ['training_content_type_id', 'professional_experience_type_id'],
                'content_experience_unique'
            );

            $table->comment('Required repetitions for training content by experience level (Personnel)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_content_requirements');
        Schema::dropIfExists('learning_unit_types');
        Schema::dropIfExists('professional_experience_types');
        Schema::dropIfExists('training_content_types');
    }
};
