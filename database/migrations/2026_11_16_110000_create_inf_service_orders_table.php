<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inf_service_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 50)->unique();
            $table->foreignId('element_id')->constrained('inf_elements');
            $table->foreignId('railway_operator_id')->nullable()->constrained('inf_railway_operators')->nullOnDelete();
            $table->foreignId('train_path_order_id')->nullable()->constrained('inf_train_path_orders')->nullOnDelete();
            $table->string('status', 30)->default('open');
            $table->dateTime('from_dt');
            $table->dateTime('to_dt');
            $table->decimal('quantity', 12, 3)->nullable();
            $table->unsignedInteger('axles')->nullable();
            $table->unsignedInteger('wagons')->nullable();
            $table->unsignedInteger('vehicles')->nullable();
            $table->decimal('length_m', 8, 2)->nullable();
            $table->string('vehicle_ref', 255)->nullable();
            $table->string('voucher_code', 64)->nullable();
            $table->text('comment')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('requested_at')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->boolean('has_conflict')->default(false);
            $table->text('conflict_note')->nullable();
            $table->unsignedInteger('reservail_order_id')->nullable()->unique();
            $table->boolean('reservail_source')->default(false);
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['element_id', 'from_dt', 'to_dt']);
            $table->index('status');
            $table->comment('Orders for service facilities (stabling, power, water, disposal, ...). Infrastructure module - timetable feature.');
        });

        Schema::create('inf_order_charges', function (Blueprint $table) {
            $table->id();
            $table->string('order_type', 50)->comment('Morph alias: train_path_order | service_order');
            $table->unsignedBigInteger('order_id');
            $table->unsignedInteger('version')->default(1)->comment('Calculation run; older versions stay as history');
            $table->boolean('is_current')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('type', 20)->default('charge')->comment('charge, discount, surcharge, fee, credit, manual');
            $table->string('description', 500);
            $table->decimal('quantity', 14, 4)->nullable();
            $table->string('unit', 30)->nullable();
            $table->decimal('unit_price', 14, 4)->nullable();
            $table->decimal('amount', 14, 2);
            $table->decimal('tax_rate', 5, 2)->nullable();
            $table->unsignedBigInteger('tariff_id')->nullable();
            $table->unsignedBigInteger('component_id')->nullable();
            $table->unsignedBigInteger('discount_id')->nullable();
            $table->boolean('manual_override')->default(false);
            $table->text('override_reason')->nullable();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['order_type', 'order_id', 'is_current']);
            $table->comment('Price positions (snapshot) of train path and service orders. Infrastructure module - timetable feature.');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inf_order_charges');
        Schema::dropIfExists('inf_service_orders');
    }
};
