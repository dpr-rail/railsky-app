<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registry of installable modules/features and whether each is enabled
 * on this installation. Replaces the multi-tenant billing system's
 * "billable_items" + "subscription_items" tables — there is no pricing
 * or purchase flow anymore, just an on/off switch per code (see Phase 5
 * of the OSS pivot: HasModuleAccess / ModuleAccessService).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installed_modules', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('item_type', ['module', 'feature']);
            $table->string('parent_module_code')->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Added via a separate ALTER TABLE so the "code" unique constraint
        // already exists by the time this self-referencing FK is created.
        Schema::table('installed_modules', function (Blueprint $table) {
            $table->foreign('parent_module_code')->references('code')->on('installed_modules')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installed_modules');
    }
};
