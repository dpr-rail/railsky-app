<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Personnel Management: Function-based permissions for monitoring event types
     *
     * Allows tenant admins to configure which employee functions (roles within the company)
     * can view and execute specific monitoring event types in both web and mobile apps.
     */
    public function up(): void
    {
        Schema::create('function_monitoring_event_type_permissions', function (Blueprint $table) {
            $table->id();

            // Link to employee function (e.g., "Lokführer", "Betriebsleiter")
            $table->foreignId('employee_function_id')
                ->constrained('employee_functions')
                ->cascadeOnDelete();

            // Link to monitoring event type (e.g., "Regelfahrunterweisung", "Streckenkenntnis")
            $table->foreignId('monitoring_event_type_id')
                ->constrained('monitoring_event_types')
                ->cascadeOnDelete();

            // Permissions
            $table->boolean('can_view')->default(true)
                ->comment('Can view events of this type');
            $table->boolean('can_execute')->default(true)
                ->comment('Can execute/complete events of this type');
            $table->boolean('can_plan')->default(false)
                ->comment('Can plan events for themselves or others with same function');
            $table->boolean('can_plan_for_others')->default(false)
                ->comment('Can plan events for other employees with same function');

            $table->timestamps();

            // Ensure unique function-event type combination
            $table->unique(['employee_function_id', 'monitoring_event_type_id'], 'func_event_type_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('function_monitoring_event_type_permissions');
    }
};
