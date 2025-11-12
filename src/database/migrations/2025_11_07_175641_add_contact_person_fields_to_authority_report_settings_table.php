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
            // Contact person fields (all optional)
            $table->string('contact_person_first_name', 100)->nullable()->after('retention_period_years');
            $table->string('contact_person_last_name', 100)->nullable()->after('contact_person_first_name');
            $table->string('contact_person_phone', 50)->nullable()->after('contact_person_last_name');
            $table->string('contact_person_mobile', 50)->nullable()->after('contact_person_phone');
            $table->string('contact_person_fax', 50)->nullable()->after('contact_person_mobile');
            $table->string('contact_person_email', 255)->nullable()->after('contact_person_fax');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('authority_report_settings', function (Blueprint $table) {
            $table->dropColumn([
                'contact_person_first_name',
                'contact_person_last_name',
                'contact_person_phone',
                'contact_person_mobile',
                'contact_person_fax',
                'contact_person_email',
            ]);
        });
    }
};
