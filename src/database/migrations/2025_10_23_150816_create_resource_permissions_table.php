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
        Schema::create('resource_permissions', function (Blueprint $table) {
            $table->id();
            $table->enum('resource_type', ['resource', 'page', 'table'])->comment('Type of resource: Filament Resource, Page, or Database Table');
            $table->string('resource_class')->unique()->comment('Fully qualified class name or table name');
            $table->string('resource_name')->comment('Human-readable name for UI display');
            $table->string('resource_group')->nullable()->comment('Resource group for organization (e.g. Personnel, Infrastructure)');
            $table->boolean('is_system_resource')->default(false)->comment('System resources require no subscription');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['resource_type', 'is_system_resource']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('resource_permissions');
    }
};
