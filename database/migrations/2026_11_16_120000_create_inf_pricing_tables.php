<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inf_tariffs', function (Blueprint $table) {
            $table->id();
            $table->string('subject', 20)->default('service')->comment('train_path | service');
            $table->string('code', 50)->nullable();
            $table->string('name', 255);
            $table->string('service_kind', 30)->nullable();
            $table->foreignId('element_type_id')->nullable()->constrained('inf_element_types')->nullOnDelete();
            $table->foreignId('element_id')->nullable()->constrained('inf_elements')->nullOnDelete();
            $table->foreignId('line_id')->nullable()->constrained('inf_lines')->nullOnDelete();
            $table->foreignId('railway_operator_id')->nullable()->constrained('inf_railway_operators')->nullOnDelete();
            $table->string('train_type', 50)->nullable();
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->char('currency', 3)->default('EUR');
            $table->decimal('tax_rate', 5, 2)->default(19);
            $table->integer('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['subject', 'is_active', 'valid_from']);
            $table->comment('Tariffs (price positions) for train paths and services. Infrastructure module - timetable feature.');
        });

        Schema::create('inf_tariff_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tariff_id')->constrained('inf_tariffs')->cascadeOnDelete();
            $table->string('name', 255);
            $table->string('basis', 30)->comment('per_order, per_time_unit, per_quantity, per_axle, per_wagon, per_vehicle, per_meter, per_weight_t, per_km, per_train_km, per_stop, per_gross_tonne_km');
            $table->decimal('unit_price', 14, 4)->default(0);
            $table->string('time_unit', 10)->nullable()->comment('minute, hour, day, night, week, month');
            $table->string('time_rounding', 10)->default('none')->comment('none, ceil, floor, round');
            $table->decimal('free_units', 14, 4)->nullable();
            $table->decimal('min_charge', 14, 2)->nullable();
            $table->decimal('max_charge', 14, 2)->nullable();
            $table->json('tiers')->nullable()->comment('[{from, to, unit_price}]');
            $table->json('conditions')->nullable()->comment('{window:{from,to,days}, train_types, min_quantity, max_quantity}');
            $table->foreignId('distance_price_band_id')->nullable()->comment('optional: price per distance band instead of unit_price');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->comment('Price components of a tariff. Infrastructure module - timetable feature.');
        });

        Schema::create('inf_discounts', function (Blueprint $table) {
            $table->id();
            $table->string('subject', 20)->nullable()->comment('train_path | service | null = both');
            $table->string('name', 255);
            $table->string('code', 64)->nullable()->comment('Voucher code; null = applied automatically');
            $table->string('kind', 12)->default('discount')->comment('discount | surcharge');
            $table->string('type', 10)->default('percent')->comment('percent | fixed');
            $table->decimal('value', 14, 4);
            $table->string('scope', 12)->default('all')->comment('all | tariff | component');
            $table->json('scope_ids')->nullable();
            $table->foreignId('railway_operator_id')->nullable()->constrained('inf_railway_operators')->nullOnDelete();
            $table->decimal('min_order_value', 14, 2)->nullable();
            $table->decimal('min_quantity', 14, 4)->nullable();
            $table->unsignedInteger('min_duration_minutes')->nullable();
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->boolean('stackable')->default(true);
            $table->integer('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->comment('Discounts and surcharges (incl. voucher codes). Infrastructure module - timetable feature.');
        });

        Schema::create('inf_change_fee_rules', function (Blueprint $table) {
            $table->id();
            $table->string('subject', 20)->default('service');
            $table->string('name', 255);
            $table->string('service_kind', 30)->nullable();
            $table->foreignId('element_type_id')->nullable()->constrained('inf_element_types')->nullOnDelete();
            $table->foreignId('element_id')->nullable()->constrained('inf_elements')->nullOnDelete();
            $table->string('train_type', 50)->nullable();
            $table->foreignId('railway_operator_id')->nullable()->constrained('inf_railway_operators')->nullOnDelete();
            $table->string('action', 20)->default('cancel')->comment('cancel, modify, modify_time, modify_quantity, modify_route, no_show');
            $table->unsignedInteger('lead_time_from_hours')->nullable();
            $table->unsignedInteger('lead_time_to_hours')->nullable();
            $table->string('fee_type', 25)->default('percent_of_order')->comment('percent_of_order, percent_of_component, fixed, per_unit, none');
            $table->decimal('value', 14, 4)->default(0);
            $table->decimal('min_fee', 14, 2)->nullable();
            $table->decimal('max_fee', 14, 2)->nullable();
            $table->json('applies_to_components')->nullable();
            $table->unsignedSmallInteger('free_changes')->default(0);
            $table->string('refund_policy', 10)->default('none')->comment('full, partial, none');
            $table->json('conditions')->nullable()->comment('{exempt_causes:[infrastructure_manager, force_majeure]}');
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->integer('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->comment('Fees for changing or cancelling orders by lead time. Infrastructure module - timetable feature.');
        });

        Schema::create('inf_distance_tables', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->foreignId('line_id')->nullable()->constrained('inf_lines')->nullOnDelete();
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->comment('Distance tables between operational points. Infrastructure module - timetable feature.');
        });

        Schema::create('inf_distance_table_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distance_table_id')->constrained('inf_distance_tables')->cascadeOnDelete();
            $table->foreignId('from_element_id')->constrained('inf_elements')->cascadeOnDelete();
            $table->foreignId('to_element_id')->constrained('inf_elements')->cascadeOnDelete();
            $table->decimal('distance_km', 10, 3);
            $table->timestamps();
            $table->unique(['distance_table_id', 'from_element_id', 'to_element_id'], 'inf_distance_rows_unique');
            $table->comment('Rows of a distance table. Infrastructure module - timetable feature.');
        });

        Schema::create('inf_distance_price_bands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255)->nullable();
            $table->foreignId('line_id')->nullable()->constrained('inf_lines')->nullOnDelete();
            $table->string('train_type', 50)->nullable();
            $table->decimal('from_km', 10, 3);
            $table->decimal('to_km', 10, 3)->nullable();
            $table->decimal('price_per_km', 14, 4)->nullable();
            $table->decimal('fixed_price', 14, 2)->nullable();
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->comment('Distance price bands (Entfernungsstaffel). Infrastructure module - timetable feature.');
        });

        Schema::create('inf_price_sheet_versions', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->date('valid_from');
            $table->dateTime('published_at');
            $table->json('content_json');
            $table->longText('rendered_html');
            $table->foreignId('published_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('reservail_sheet_id')->nullable();
            $table->timestamps();
            $table->comment('Immutable published versions of the price sheet for the network usage conditions. Infrastructure module - timetable feature.');
        });
    }

    public function down(): void
    {
        foreach (['inf_price_sheet_versions', 'inf_distance_price_bands', 'inf_distance_table_rows', 'inf_distance_tables', 'inf_change_fee_rules', 'inf_discounts', 'inf_tariff_components', 'inf_tariffs'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
