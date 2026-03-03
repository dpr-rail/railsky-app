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
        Schema::create('exam_certificates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id'); // Candidate
            $table->foreign('employee_id')
                ->references('id')
                ->on('employees')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('exam_type_id');
            $table->foreign('exam_type_id')
                ->references('id')
                ->on('exam_types')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('exam_certificate_layout_id')->nullable();
            $table->foreign('exam_certificate_layout_id')
                ->references('id')
                ->on('exam_certificate_layouts')
                ->nullOnDelete();
            $table->string('certificate_number')->unique(); // {AUTHORITY}-{TYPE}-{YEAR}-{NUMBER}
            $table->date('issue_date');
            $table->date('valid_until')->nullable();
            $table->json('included_assessments'); // Array of exam_assessment_id
            $table->json('certificate_data'); // Compiled data for certificate
            $table->text('pdf_path')->nullable(); // Generated PDF file path
            $table->unsignedBigInteger('issued_by_user_id')->nullable();
            $table->foreign('issued_by_user_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
            $table->enum('status', ['draft', 'issued', 'revoked'])->default('draft');
            $table->text('revocation_reason')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->comment('Exam certificates issued to candidates (Personnel)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_certificates');
    }
};
