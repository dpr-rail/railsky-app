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
        Schema::table('authority_report_settings', function (Blueprint $table) {
            // PDF template files for each report type
            $table->string('employment_declaration_template')->nullable()
                ->comment('Path to PDF template with AcroForms for employment start/end declaration');
            $table->string('competence_check_template')->nullable()
                ->comment('Path to PDF template with AcroForms for competence check declaration');
            $table->string('certificate_proof_template')->nullable()
                ->comment('Path to PDF template with AcroForms for certificate proof');

            // JSON mapping of form field names to data placeholders
            $table->json('employment_declaration_field_mapping')->nullable()
                ->comment('AcroForm field names mapped to data placeholders');
            $table->json('competence_check_field_mapping')->nullable()
                ->comment('AcroForm field names mapped to data placeholders');
            $table->json('certificate_proof_field_mapping')->nullable()
                ->comment('AcroForm field names mapped to data placeholders');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('authority_report_settings', function (Blueprint $table) {
            $table->dropColumn([
                'employment_declaration_template',
                'competence_check_template',
                'certificate_proof_template',
                'employment_declaration_field_mapping',
                'competence_check_field_mapping',
                'certificate_proof_field_mapping',
            ]);
        });
    }
};
