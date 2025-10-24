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
        Schema::table('monitoring_events', function (Blueprint $table) {
            $table->json('observation_templates')->nullable()->after('instructions')
                ->comment('Predefined text templates for observations');
            $table->json('recommendation_templates')->nullable()->after('observation_templates')
                ->comment('Predefined text templates for recommendations');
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

        Schema::table('monitoring_events', function (Blueprint $table) {
            $table->dropColumn(['observation_templates', 'recommendation_templates']);
        });
    }
};
