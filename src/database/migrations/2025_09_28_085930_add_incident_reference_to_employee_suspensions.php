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
        Schema::table('employee_suspensions', function (Blueprint $table) {
            // Add polymorphic relationship for incident reference
            $table->string('incident_type')->nullable()->after('underlying_incident');
            $table->bigInteger('incident_id')->unsigned()->nullable()->after('incident_type');

            // Keep the text field for manual descriptions when no specific incident is referenced
            $table->string('underlying_incident')->nullable()->change();

            // Add index for polymorphic relationship
            $table->index(['incident_type', 'incident_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {


        // Skip for SQLite (testing environment)


        if (Schema::getConnection()->getDriverName() === 'sqlite') {


            return;


        }

        Schema::table('employee_suspensions', function (Blueprint $table) {
            $table->dropIndex(['incident_type', 'incident_id']);
            $table->dropColumn(['incident_type', 'incident_id']);
        });
    }
};
