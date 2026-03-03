<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. ZLM-Typen (Zuglaufmeldungs-Typ-Codes, Tenant-konfigurierbar)
        Schema::create('inf_zuglaufmeldung_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50); // e.g. "Zf Fe", "Zf Ak"
            $table->string('label', 255);
            $table->boolean('use_for_regular')->default(false);
            $table->boolean('use_for_crossing')->default(false);
            $table->boolean('use_for_overtaking')->default(false);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique('code');
            $table->comment('Zuglaufmeldungs-Typ-Codes (configurable per installation). Infrastructure module - timetable feature.');
        });

        // 2. EVU-Kunden (Railway Operators)
        Schema::create('inf_railway_operators', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('short_code', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('contact_person', 255)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('license_number', 100)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->comment('Railway operators (EVU-Kunden) for timetable/train path orders. Infrastructure module - timetable feature.');
        });

        // 3. Haltarten (Stop Types, konfigurierbar)
        Schema::create('inf_stop_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20); // e.g. "Hp", "Bh", "D", "Bds"
            $table->string('label_de', 255);
            $table->string('label_en', 255)->nullable();
            $table->boolean('show_in_buchfahrplan')->default(true);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique('code');
            $table->comment('Stop types (Haltarten) for train path stops. Infrastructure module - timetable feature.');
        });

        // 4. Fahrzeiten-Vorlagen (Travel Time Templates)
        Schema::create('inf_travel_times', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained('inf_lines')->cascadeOnDelete();
            $table->foreignId('from_element_id')->constrained('inf_elements')->cascadeOnDelete();
            $table->foreignId('to_element_id')->constrained('inf_elements')->cascadeOnDelete();
            $table->unsignedSmallInteger('travel_time_minutes');
            $table->unsignedSmallInteger('travel_time_freight_minutes')->nullable();
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->timestamps();

            $table->index('line_id');
            $table->index(['from_element_id', 'to_element_id']);
            $table->comment('Travel time templates between operational points. Infrastructure module - timetable feature.');
        });

        // 5. Streckenabschnitte (Line Sections — eingleisig/mehrgleisig)
        Schema::create('inf_line_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained('inf_lines')->cascadeOnDelete();
            $table->foreignId('from_element_id')->constrained('inf_elements')->cascadeOnDelete();
            $table->foreignId('to_element_id')->constrained('inf_elements')->cascadeOnDelete();
            $table->boolean('is_single_track')->default(true);
            $table->decimal('length_km', 8, 3)->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index('line_id');
            $table->comment('Line sections with single/double track configuration. Infrastructure module - timetable feature.');
        });

        // 6. Streckenschlüssel (Section Keys)
        Schema::create('inf_section_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained('inf_lines')->cascadeOnDelete();
            $table->string('code', 50);
            $table->string('name', 255);
            $table->foreignId('home_station_element_id')->constrained('inf_elements')->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['line_id', 'code']);
            $table->index('line_id');
            $table->comment('Track section keys with home stations. Infrastructure module - timetable feature.');
        });

        // 7. Schlüssel-Abschnitt-Zuordnung
        Schema::create('inf_section_key_coverages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_key_id')->constrained('inf_section_keys')->cascadeOnDelete();
            $table->foreignId('line_section_id')->constrained('inf_line_sections')->cascadeOnDelete();

            $table->unique(['section_key_id', 'line_section_id']);
            $table->index('section_key_id');
            $table->index('line_section_id');
            $table->comment('Coverage: which section key covers which line sections. Infrastructure module - timetable feature.');
        });

        // 8. Entgelt-Konfiguration (Timetable Prices)
        Schema::create('inf_timetable_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained('inf_lines')->cascadeOnDelete();
            $table->string('train_type', 50)->nullable();
            $table->decimal('price_per_km', 8, 4);
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->timestamps();

            $table->index('line_id');
            $table->comment('Timetable pricing configuration per km. Infrastructure module - timetable feature.');
        });

        // 9. ZLM-Vorlagen pro Betriebsstelle
        Schema::create('inf_timetable_location_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('element_id')->constrained('inf_elements')->cascadeOnDelete();
            $table->foreignId('zuglaufmeldung_type_id')->constrained('inf_zuglaufmeldung_types')->cascadeOnDelete();
            $table->string('direction', 20); // ascending, descending, both
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('element_id');
            $table->comment('Default ZLM type templates per operational point and direction. Infrastructure module - timetable feature.');
        });

        // 10. Bestellungen (Train Path Orders)
        Schema::create('inf_train_path_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained('inf_lines')->cascadeOnDelete();
            $table->foreignId('railway_operator_id')->constrained('inf_railway_operators')->cascadeOnDelete();
            $table->string('order_number', 50);
            $table->string('title', 255);
            $table->string('status', 30)->default('draft');
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique('order_number');
            $table->index('line_id');
            $table->comment('Train path orders from railway operators (EVU). Infrastructure module - timetable feature.');
        });

        // 11. Trassen (Train Paths)
        Schema::create('inf_train_paths', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained('inf_lines')->cascadeOnDelete();
            $table->foreignId('railway_operator_id')->nullable()->constrained('inf_railway_operators')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('inf_train_path_orders')->nullOnDelete();
            $table->string('train_number', 50);
            $table->string('train_type', 30); // passenger, freight, mixed, work, empty
            $table->string('vehicle_type', 100)->nullable();
            $table->decimal('train_length_m', 7, 1)->nullable();
            $table->decimal('train_weight_t', 8, 1)->nullable();
            $table->unsignedSmallInteger('max_speed_kmh')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejected_reason')->nullable();
            $table->decimal('price_per_km', 8, 4)->nullable();
            $table->decimal('total_km', 8, 3)->nullable();
            $table->decimal('total_price', 10, 2)->nullable();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['line_id', 'status']);
            $table->comment('Train paths (Trassen) for timetable management. Infrastructure module - timetable feature.');
        });

        // 12. Verkehrstage (Operating Days n:m)
        Schema::create('inf_train_path_operating_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('train_path_id')->constrained('inf_train_paths')->cascadeOnDelete();
            $table->date('operating_date');

            $table->unique(['train_path_id', 'operating_date']);
            $table->index('operating_date');
            $table->comment('Operating days for train paths. Infrastructure module - timetable feature.');
        });

        // 13. Halte (Train Path Stops)
        Schema::create('inf_train_path_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('train_path_id')->constrained('inf_train_paths')->cascadeOnDelete();
            $table->foreignId('element_id')->constrained('inf_elements')->cascadeOnDelete();
            $table->foreignId('track_element_id')->nullable()->constrained('inf_elements')->nullOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->time('arrival_time')->nullable();
            $table->time('departure_time')->nullable();
            $table->foreignId('stop_type_id')->nullable()->constrained('inf_stop_types')->nullOnDelete();
            $table->decimal('km_position', 10, 3)->nullable();
            $table->string('platform', 50)->nullable();
            $table->boolean('vor_trapeztafel')->default(false);
            $table->foreignId('zuglaufmeldung_type_id')->nullable()->constrained('inf_zuglaufmeldung_types')->nullOnDelete();
            $table->text('bemerkung')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('runtime_from_prev_minutes')->nullable();
            $table->timestamps();

            $table->index(['train_path_id', 'sort_order']);
            $table->index('element_id');
            $table->comment('Stops for a train path. Infrastructure module - timetable feature.');
        });

        // 14. Schlüsselumlauf pro Halt
        Schema::create('inf_train_path_stop_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('train_path_stop_id')->constrained('inf_train_path_stops')->cascadeOnDelete();
            $table->foreignId('section_key_id')->constrained('inf_section_keys')->cascadeOnDelete();
            $table->string('action', 20); // pickup, return, carry, handover
            $table->boolean('is_auto_calculated')->default(true);
            $table->boolean('is_overridden')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('train_path_stop_id');
            $table->index('section_key_id');
            $table->comment('Key rotation per stop (auto-calculated, manually overridable). Infrastructure module - timetable feature.');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inf_train_path_stop_keys');
        Schema::dropIfExists('inf_train_path_stops');
        Schema::dropIfExists('inf_train_path_operating_days');
        Schema::dropIfExists('inf_train_paths');
        Schema::dropIfExists('inf_train_path_orders');
        Schema::dropIfExists('inf_timetable_location_messages');
        Schema::dropIfExists('inf_timetable_prices');
        Schema::dropIfExists('inf_section_key_coverages');
        Schema::dropIfExists('inf_section_keys');
        Schema::dropIfExists('inf_line_sections');
        Schema::dropIfExists('inf_travel_times');
        Schema::dropIfExists('inf_stop_types');
        Schema::dropIfExists('inf_railway_operators');
        Schema::dropIfExists('inf_zuglaufmeldung_types');
    }
};
