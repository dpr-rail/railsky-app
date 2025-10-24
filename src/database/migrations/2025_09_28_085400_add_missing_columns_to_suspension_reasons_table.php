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
        Schema::table('suspension_reasons', function (Blueprint $table) {
            $table->bigInteger('tenant_id')->unsigned()->after('id');
            $table->string('name')->after('tenant_id');
            $table->string('code')->unique()->after('name');
            $table->text('description')->nullable()->after('code');
            $table->string('category')->after('description');
            $table->integer('default_duration_days')->nullable()->after('category');
            $table->integer('max_duration_days')->nullable()->after('default_duration_days');
            $table->boolean('requires_review')->default(false)->after('max_duration_days');
            $table->integer('automatic_review_interval_days')->nullable()->after('requires_review');
            $table->boolean('appeal_allowed')->default(true)->after('automatic_review_interval_days');
            $table->integer('appeal_period_days')->nullable()->after('appeal_allowed');
            $table->string('escalation_authority')->nullable()->after('appeal_period_days');
            $table->text('template_action_plan')->nullable()->after('escalation_authority');
            $table->text('template_conditions')->nullable()->after('template_action_plan');
            $table->string('severity_level')->after('template_conditions');
            $table->boolean('is_active')->default(true)->after('severity_level');
            $table->integer('sort_order')->default(0)->after('is_active');
            $table->softDeletes()->after('updated_at');

            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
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

        Schema::table('suspension_reasons', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'tenant_id',
                'name',
                'code',
                'description',
                'category',
                'default_duration_days',
                'max_duration_days',
                'requires_review',
                'automatic_review_interval_days',
                'appeal_allowed',
                'appeal_period_days',
                'escalation_authority',
                'template_action_plan',
                'template_conditions',
                'severity_level',
                'is_active',
                'sort_order',
            ]);
        });
    }
};
