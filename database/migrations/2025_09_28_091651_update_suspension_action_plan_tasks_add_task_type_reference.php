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
        Schema::table('suspension_action_plan_tasks', function (Blueprint $table) {
            // Replace string task_type with foreign key reference
            $table->bigInteger('action_plan_task_type_id')->unsigned()->nullable()->after('description');

            // Keep the old task_type column temporarily for data migration
            $table->string('task_type')->nullable()->change();

            // Add foreign key constraint
            $table->foreign('action_plan_task_type_id')->references('id')->on('action_plan_task_types')->onDelete('set null');

            // Add index
            $table->index('action_plan_task_type_id');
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

        Schema::table('suspension_action_plan_tasks', function (Blueprint $table) {
            $table->dropForeign(['action_plan_task_type_id']);
            $table->dropIndex(['action_plan_task_type_id']);
            $table->dropColumn('action_plan_task_type_id');

            // Restore task_type as required string
            $table->string('task_type')->nullable(false)->change();
        });
    }
};
