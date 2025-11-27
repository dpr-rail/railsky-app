<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('database_name')->unique();
            $table->enum('status', ['active', 'inactive', 'suspended', 'deleted'])->default('active');
            $table->string('plan')->default('trial');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('subscription_ends_at')->nullable();
            $table->integer('max_users')->default(10);
            $table->integer('max_operating_units')->default(1);
            $table->boolean('has_infrastructure_module')->default(false);
            $table->boolean('has_personnel_module')->default(false);
            $table->boolean('has_api_access')->default(false);
            $table->string('contact_name');
            $table->string('contact_email');
            $table->string('contact_phone')->nullable();
            $table->text('address')->nullable();
            $table->string('country', 2)->default('DE');
            $table->string('timezone')->default('Europe/Berlin');
            $table->string('locale', 2)->default('de');
            $table->json('theme_settings')->nullable();

            $table->string('stripe_id')->nullable()->index();
            $table->string('pm_type')->nullable();
            $table->string('pm_last_four', 4)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['slug', 'deleted_at']);
            $table->index(['status', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
