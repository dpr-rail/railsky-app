<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * PostgreSQL's json type doesn't support equality operators needed for
     * SELECT DISTINCT queries. jsonb supports these operators and is also
     * more efficient for storage and indexing.
     */
    public function up(): void
    {
        // SQLite doesn't support jsonb or ALTER COLUMN TYPE - skip entirely
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        // Training Feedback Forms
        if (Schema::hasTable('training_feedback_forms')) {
            DB::statement('ALTER TABLE training_feedback_forms ALTER COLUMN schema TYPE jsonb USING schema::jsonb');
        }

        // Training Feedback Responses
        if (Schema::hasTable('training_feedback_responses')) {
            DB::statement('ALTER TABLE training_feedback_responses ALTER COLUMN responses TYPE jsonb USING responses::jsonb');
            DB::statement('ALTER TABLE training_feedback_responses ALTER COLUMN uploaded_files TYPE jsonb USING uploaded_files::jsonb');
            DB::statement('ALTER TABLE training_feedback_responses ALTER COLUMN bad_result_fields TYPE jsonb USING bad_result_fields::jsonb');
        }

        // Training Routes
        if (Schema::hasTable('training_routes')) {
            DB::statement('ALTER TABLE training_routes ALTER COLUMN metadata TYPE jsonb USING metadata::jsonb');
        }

        // Training Route Sections
        if (Schema::hasTable('training_route_sections')) {
            DB::statement('ALTER TABLE training_route_sections ALTER COLUMN metadata TYPE jsonb USING metadata::jsonb');
        }

        // Training Locations
        if (Schema::hasTable('training_locations')) {
            DB::statement('ALTER TABLE training_locations ALTER COLUMN metadata TYPE jsonb USING metadata::jsonb');
        }

        // Exam Registration Form
        if (Schema::hasTable('exam_registration_forms')) {
            DB::statement('ALTER TABLE exam_registration_forms ALTER COLUMN schema TYPE jsonb USING schema::jsonb');
        }

        // Exam Assessment Form
        if (Schema::hasTable('exam_assessment_forms')) {
            DB::statement('ALTER TABLE exam_assessment_forms ALTER COLUMN schema TYPE jsonb USING schema::jsonb');
        }

        // Exam Registrations
        if (Schema::hasTable('exam_registrations')) {
            DB::statement('ALTER TABLE exam_registrations ALTER COLUMN form_responses TYPE jsonb USING form_responses::jsonb');
            DB::statement('ALTER TABLE exam_registrations ALTER COLUMN uploaded_files TYPE jsonb USING uploaded_files::jsonb');
        }

        // Exam Assessments
        if (Schema::hasTable('exam_assessments')) {
            DB::statement('ALTER TABLE exam_assessments ALTER COLUMN assessment_data TYPE jsonb USING assessment_data::jsonb');
            DB::statement('ALTER TABLE exam_assessments ALTER COLUMN uploaded_files TYPE jsonb USING uploaded_files::jsonb');
        }

        // Exam Certificate Layouts
        if (Schema::hasTable('exam_certificate_layouts')) {
            DB::statement('ALTER TABLE exam_certificate_layouts ALTER COLUMN layout_config TYPE jsonb USING layout_config::jsonb');
        }

        // Exam Certificates
        if (Schema::hasTable('exam_certificates')) {
            DB::statement('ALTER TABLE exam_certificates ALTER COLUMN included_assessments TYPE jsonb USING included_assessments::jsonb');
            DB::statement('ALTER TABLE exam_certificates ALTER COLUMN certificate_data TYPE jsonb USING certificate_data::jsonb');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        // Training Feedback Forms
        if (Schema::hasTable('training_feedback_forms')) {
            DB::statement('ALTER TABLE training_feedback_forms ALTER COLUMN schema TYPE json USING schema::json');
        }

        // Training Feedback Responses
        if (Schema::hasTable('training_feedback_responses')) {
            DB::statement('ALTER TABLE training_feedback_responses ALTER COLUMN responses TYPE json USING responses::json');
            DB::statement('ALTER TABLE training_feedback_responses ALTER COLUMN uploaded_files TYPE json USING uploaded_files::json');
            DB::statement('ALTER TABLE training_feedback_responses ALTER COLUMN bad_result_fields TYPE json USING bad_result_fields::json');
        }

        // Training Routes
        if (Schema::hasTable('training_routes')) {
            DB::statement('ALTER TABLE training_routes ALTER COLUMN metadata TYPE json USING metadata::json');
        }

        // Training Route Sections
        if (Schema::hasTable('training_route_sections')) {
            DB::statement('ALTER TABLE training_route_sections ALTER COLUMN metadata TYPE json USING metadata::json');
        }

        // Training Locations
        if (Schema::hasTable('training_locations')) {
            DB::statement('ALTER TABLE training_locations ALTER COLUMN metadata TYPE json USING metadata::json');
        }

        // Exam Registration Form
        if (Schema::hasTable('exam_registration_forms')) {
            DB::statement('ALTER TABLE exam_registration_forms ALTER COLUMN schema TYPE json USING schema::json');
        }

        // Exam Assessment Form
        if (Schema::hasTable('exam_assessment_forms')) {
            DB::statement('ALTER TABLE exam_assessment_forms ALTER COLUMN schema TYPE json USING schema::json');
        }

        // Exam Registrations
        if (Schema::hasTable('exam_registrations')) {
            DB::statement('ALTER TABLE exam_registrations ALTER COLUMN form_responses TYPE json USING form_responses::json');
            DB::statement('ALTER TABLE exam_registrations ALTER COLUMN uploaded_files TYPE json USING uploaded_files::json');
        }

        // Exam Assessments
        if (Schema::hasTable('exam_assessments')) {
            DB::statement('ALTER TABLE exam_assessments ALTER COLUMN assessment_data TYPE json USING assessment_data::json');
            DB::statement('ALTER TABLE exam_assessments ALTER COLUMN uploaded_files TYPE json USING uploaded_files::json');
        }

        // Exam Certificate Layouts
        if (Schema::hasTable('exam_certificate_layouts')) {
            DB::statement('ALTER TABLE exam_certificate_layouts ALTER COLUMN layout_config TYPE json USING layout_config::json');
        }

        // Exam Certificates
        if (Schema::hasTable('exam_certificates')) {
            DB::statement('ALTER TABLE exam_certificates ALTER COLUMN included_assessments TYPE json USING included_assessments::json');
            DB::statement('ALTER TABLE exam_certificates ALTER COLUMN certificate_data TYPE json USING certificate_data::json');
        }
    }
};
