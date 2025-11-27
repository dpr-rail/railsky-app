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
        Schema::create('additional_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');

            // Certificate details
            $table->string('certificate_number')->nullable();
            $table->date('issue_date');
            $table->date('expiry_date')->nullable();
            $table->string('issuing_authority')->nullable();

            // Class fields (Klasse A sowie B, B1 oder B2)
            $table->boolean('has_class_a')->default(false);
            $table->enum('class_b_type', ['B', 'B1', 'B2'])->nullable();

            // Language skills (Sprachkenntnisse)
            $table->json('language_skills')->nullable(); // [{language: 'DE', level: 'C1'}, ...]

            // Additional information (Zusätzliche Angaben)
            $table->text('additional_information')->nullable();

            // Restrictions (Einschränkungen)
            $table->text('restrictions')->nullable();

            // Status
            $table->enum('status', ['valid', 'expiring', 'expired', 'suspended', 'revoked'])->default('valid');

            // Notes
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index(['employee_id', 'status']);
            $table->index('certificate_number');
            $table->index('expiry_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('additional_certificates');
    }
};
