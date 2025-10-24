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
            // Add missing foreign key column
            $table->bigInteger('suspension_reason_id')->unsigned()->nullable()->after('employee_id');

            // Add missing employee relationship columns
            $table->bigInteger('suspended_by_employee_id')->unsigned()->nullable()->after('suspension_reason_id');
            $table->bigInteger('lifted_by_employee_id')->unsigned()->nullable()->after('approved_by');

            // Add missing detail columns
            $table->string('decision_authority')->nullable()->after('description');
            $table->string('suspension_order_number')->nullable()->after('decision_authority');
            $table->string('severity_level')->nullable()->after('suspension_order_number');
            $table->string('underlying_incident')->nullable()->after('severity_level');
            $table->text('action_plan')->nullable()->after('underlying_incident');
            $table->text('conditions_for_reinstatement')->nullable()->after('action_plan');
            $table->date('review_date')->nullable()->after('conditions_for_reinstatement');
            $table->date('appeal_period_end')->nullable()->after('review_date');
            $table->json('document_references')->nullable()->after('appeal_period_end');
            $table->text('notes')->nullable()->after('document_references');

            // Add lifting details
            $table->timestamp('lifted_date')->nullable()->after('notes');
            $table->text('lift_reason')->nullable()->after('lifted_date');

            // Add foreign key constraints
            $table->foreign('suspension_reason_id')->references('id')->on('suspension_reasons')->onDelete('set null');
            $table->foreign('suspended_by_employee_id')->references('id')->on('employees')->onDelete('set null');
            $table->foreign('lifted_by_employee_id')->references('id')->on('employees')->onDelete('set null');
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
            // Drop foreign key constraints first
            $table->dropForeign(['suspension_reason_id']);
            $table->dropForeign(['suspended_by_employee_id']);
            $table->dropForeign(['lifted_by_employee_id']);

            // Drop added columns
            $table->dropColumn([
                'suspension_reason_id',
                'suspended_by_employee_id',
                'lifted_by_employee_id',
                'decision_authority',
                'suspension_order_number',
                'severity_level',
                'underlying_incident',
                'action_plan',
                'conditions_for_reinstatement',
                'review_date',
                'appeal_period_end',
                'document_references',
                'notes',
                'lifted_date',
                'lift_reason',
            ]);
        });
    }
};
