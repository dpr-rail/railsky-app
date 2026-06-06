<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            // Fix any existing UUID values in sort_order (PostgreSQL-specific syntax)
            DB::statement("
                UPDATE employee_action_plan_tasks
                SET sort_order = subquery.row_num
                FROM (
                    SELECT id, ROW_NUMBER() OVER (PARTITION BY employee_action_plan_id ORDER BY id) as row_num
                    FROM employee_action_plan_tasks
                    WHERE sort_order::text ~ '[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}'
                       OR sort_order IS NULL
                ) AS subquery
                WHERE employee_action_plan_tasks.id = subquery.id
            ");
        }

        // Ensure sort_order is not null and has a default
        Schema::table('employee_action_plan_tasks', function (Blueprint $table) {
            $table->integer('sort_order')->default(0)->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_action_plan_tasks', function (Blueprint $table) {
            $table->integer('sort_order')->default(null)->nullable()->change();
        });
    }
};
