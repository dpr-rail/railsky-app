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
        // Feedback forms (dynamic forms for trainee and trainer feedback)
        Schema::create('training_feedback_forms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('form_type', ['trainee', 'trainer', 'both'])->default('both');
            $table->json('schema'); // Field definitions with types (text, number, date, likert, checkbox, select, file, etc.)
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->comment('Feedback forms for training evaluation (Personnel)');
        });

        /*
         * Example schema structure:
         * [
         *   {
         *     "key": "performance_rating",
         *     "type": "likert",
         *     "label": "Leistung bewerten",
         *     "options": ["1", "2", "3", "4", "5"],
         *     "required": true,
         *     "bad_result_threshold": "2" // Values <= 2 are "bad"
         *   },
         *   {
         *     "key": "understanding",
         *     "type": "select",
         *     "label": "Verständnis der Inhalte",
         *     "options": ["Sehr gut", "Gut", "Befriedigend", "Ausreichend", "Mangelhaft"],
         *     "required": true,
         *     "bad_results": ["Ausreichend", "Mangelhaft"] // These are "bad"
         *   },
         *   {
         *     "key": "proof_document",
         *     "type": "file",
         *     "label": "Nachweis hochladen",
         *     "required": false,
         *     "allowed_extensions": ["pdf", "jpg", "png"],
         *     "max_size_mb": 5
         *   },
         *   {
         *     "key": "comments",
         *     "type": "textarea",
         *     "label": "Kommentare",
         *     "rows": 5
         *   }
         * ]
         */

        // Association: Which content types require which feedback forms
        Schema::create('training_content_type_feedback_forms', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('training_content_type_id');
            $table->unsignedBigInteger('training_feedback_form_id');
            $table->boolean('trainee_must_complete')->default(false);
            $table->boolean('trainer_must_complete')->default(false);
            $table->boolean('trainee_can_see_trainer_feedback')->default(false);
            $table->boolean('trainer_can_see_trainee_feedback')->default(true);
            $table->boolean('trainer_must_confirm_trainee_feedback')->default(false);
            $table->timestamps();

            $table->foreign('training_content_type_id', 'content_type_feedback_fk')
                ->references('id')
                ->on('training_content_types')
                ->cascadeOnDelete();

            $table->foreign('training_feedback_form_id', 'feedback_form_fk')
                ->references('id')
                ->on('training_feedback_forms')
                ->cascadeOnDelete();

            $table->unique(
                ['training_content_type_id', 'training_feedback_form_id'],
                'content_feedback_unique'
            );

            $table->comment('Feedback forms required for training content types (Personnel)');
        });

        // Feedback responses (submitted by trainee or trainer)
        Schema::create('training_feedback_responses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('training_content_learning_record_id')->nullable();
            $table->unsignedBigInteger('training_route_location_learning_record_id')->nullable();
            $table->unsignedBigInteger('training_feedback_form_id');
            $table->unsignedBigInteger('submitted_by_employee_id'); // Who submitted
            $table->enum('responder_type', ['trainee', 'trainer']);
            $table->json('responses'); // Field key => value pairs
            $table->json('uploaded_files')->nullable(); // File paths for uploaded files
            $table->boolean('has_bad_results')->default(false); // Calculated based on bad_result_threshold
            $table->json('bad_result_fields')->nullable(); // Array of field keys with bad results
            $table->enum('status', ['draft', 'submitted', 'confirmed'])->default('submitted');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('training_content_learning_record_id', 'content_learning_record_fk')
                ->references('id')
                ->on('training_content_learning_records')
                ->cascadeOnDelete();

            $table->foreign('training_route_location_learning_record_id', 'route_location_learning_record_fk')
                ->references('id')
                ->on('training_route_location_learning_records')
                ->cascadeOnDelete();

            $table->foreign('training_feedback_form_id', 'feedback_form_response_fk')
                ->references('id')
                ->on('training_feedback_forms')
                ->cascadeOnDelete();

            $table->foreign('submitted_by_employee_id')
                ->references('id')
                ->on('employees')
                ->cascadeOnDelete();

            $table->comment('Feedback responses for training activities (Personnel)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_feedback_responses');
        Schema::dropIfExists('training_content_type_feedback_forms');
        Schema::dropIfExists('training_feedback_forms');
    }
};
