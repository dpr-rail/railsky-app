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
        Schema::create('action_plan_task_types', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('tenant_id')->unsigned();
            $table->string('code')->unique(); // eindeutiger Code wie 'training', 'medical_checkup'
            $table->string('name'); // Anzeigename wie 'Schulung', 'Medizinische Untersuchung'
            $table->string('name_de')->nullable(); // Deutsche Übersetzung
            $table->text('description')->nullable();
            $table->text('description_de')->nullable();
            $table->string('category')->nullable(); // 'mandatory', 'optional', 'conditional'
            $table->json('default_verification_criteria')->nullable(); // Standard-Bewertungskriterien
            $table->integer('default_estimated_hours')->nullable(); // Standard-Zeitschätzung
            $table->boolean('requires_approval_by_default')->default(false);
            $table->string('responsible_role')->nullable(); // Standardrolle für diesen Typ
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            // Foreign Key
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');

            // Indexes
            $table->index(['tenant_id', 'is_active']);
            $table->index(['tenant_id', 'category']);
            $table->index('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('action_plan_task_types');
    }
};
