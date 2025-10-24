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
        Schema::create('module_feature_resource_access', function (Blueprint $table) {
            $table->id();
            $table->string('billable_item_code')->comment('Module or Feature code from billable_items');
            $table->foreignId('resource_permission_id')->constrained('resource_permissions')->onDelete('cascade');
            $table->boolean('can_access')->default(true)->comment('Grant or deny access');
            $table->timestamps();

            // Ensure unique combination of item and resource
            $table->unique(['billable_item_code', 'resource_permission_id'], 'unique_item_resource');

            // Foreign key to billable_items
            $table->foreign('billable_item_code')
                  ->references('code')
                  ->on('billable_items')
                  ->onDelete('cascade');

            $table->index(['billable_item_code', 'can_access']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('module_feature_resource_access');
    }
};
