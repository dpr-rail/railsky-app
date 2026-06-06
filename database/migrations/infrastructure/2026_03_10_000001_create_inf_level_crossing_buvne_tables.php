<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BÜV Ne – Bahnübergangs-Verwaltung nach BÜV NE 08/2020 / Ril 815
 * VDV-Schrift 363
 *
 * Module: Infrastructure
 * Feature: inf_level_crossing
 */
return new class extends Migration
{
    public function up(): void
    {
        // ─── 1. Stammdaten ────────────────────────────────────────────────
        Schema::create('inf_level_crossings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->foreignId('inf_line_id')->constrained('inf_lines')->cascadeOnDelete();
            $table->foreignId('inf_element_id')->nullable()->constrained('inf_elements')->nullOnDelete();

            // Identifikation
            $table->string('bu_number', 20)->nullable()->comment('Offizielle BÜ-Nummer (EIU-seitig)');
            $table->integer('sort_order')->default(0);

            // Wegklassifikation
            $table->string('road_type', 50)->comment('wirtschaftsweg_oeffentlich|wirtschaftsweg_privat|kreisstrasse|landesstrasse|bundesstrasse|gemeindestrasse|fussweg|privatweg|feldweg|sonstiger');
            $table->boolean('is_private_way')->default(false)->comment('true → Berechnungspfad Privatweg/Feldweg');
            $table->string('designation', 255)->nullable()->comment('Freie Bezeichnung z.B. "Walkenstetten I"');

            // Position auf der Strecke
            $table->decimal('km_position', 10, 3)->comment('Km-Lage des BÜ');
            $table->decimal('km_ldb', 10, 3)->nullable()->comment('km Links der Bahn');
            $table->decimal('km_rdb', 10, 3)->nullable()->comment('km Rechts der Bahn');

            // Technische Sicherung
            $table->string('technical_security', 50)->default('ntg')
                ->comment('ntg|lzg|halbschranken|schranken|besetzt|sonstige');

            // Zulässige Zuggeschwindigkeit am BÜ (VEÜ = Vereinbarungsgeschwindigkeit)
            $table->integer('veue_ri_kmh')->nullable()->comment('VEÜ Richtung [km/h]');
            $table->integer('veue_geri_kmh')->nullable()->comment('VEÜ Gegenrichtung [km/h]');

            // Bremsweg / Sperrstrecken
            $table->boolean('is_in_braking_distance')->default(false)->comment('BÜ liegt im Bremsweg');
            $table->decimal('blocking_distance_ldb_m', 6, 1)->nullable()->comment('Sperrstrecke links der Bahn [m]');
            $table->decimal('blocking_distance_rdb_m', 6, 1)->nullable()->comment('Sperrstrecke rechts der Bahn [m]');

            // Längsneigung (Zuschlag >7%)
            $table->decimal('grade_ldb_pct', 4, 1)->nullable()->comment('Längsneigung links der Bahn [%]');
            $table->decimal('grade_rdb_pct', 4, 1)->nullable()->comment('Längsneigung rechts der Bahn [%]');

            // Sicht & Verkehr
            $table->text('visibility_reason')->nullable()->comment('Grund für eingeschränkte Sicht');
            $table->decimal('vehicle_traffic_k', 8, 1)->nullable()->comment('K-Wert Verkehrsbelastung [PKW-E/Tag], Mittelwert aus Zählungen');

            // Verkehrsbelastungskategorie (für Verzeichnis + BÜ-Pass)
            $table->string('traffic_load_category', 20)->nullable()
                ->comment('gering|mittel|hoch|sehr_hoch');

            // Rechtliches
            $table->boolean('ebo_par11_relevant')->default(false)->comment('§11 EBO relevant');

            // BÜ-Pass Fotos & Lageplan (Dateipfade)
            $table->string('photo_1_path')->nullable();
            $table->string('photo_2_path')->nullable();
            $table->string('photo_3_path')->nullable();
            $table->string('photo_4_path')->nullable();
            $table->string('site_plan_path')->nullable()->comment('Lageplan (Bild/PDF)');

            // Befundblatt
            $table->date('last_inspection_date')->nullable();
            $table->string('last_inspector', 255)->nullable();
            $table->text('last_inspection_findings')->nullable();
            $table->text('last_inspection_measures')->nullable();

            $table->text('remarks')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'inf_line_id']);
            $table->index(['inf_line_id', 'km_position']);
            $table->index(['tenant_id', 'is_active']);
        });

        // ─── 2. Sichtflächenmessungen je Messpunkt ────────────────────────
        Schema::create('inf_level_crossing_sight_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inf_level_crossing_id')
                ->constrained('inf_level_crossings')
                ->cascadeOnDelete();

            // Quadrant: I=Ri/rdb, II=Ri/ldb, III=GeRi/rdb, IV=GeRi/ldb
            $table->string('quadrant', 5)->comment('I|II|III|IV');
            $table->tinyInteger('row_index')->default(0)->comment('Messzeilen-Nummer innerhalb des Quadranten');

            // Eingabewerte (Messung)
            $table->decimal('d_m', 6, 1)->nullable()->comment('Abstand Fahrzeug vom Gleis [m]');
            $table->decimal('vst_kmh', 5, 1)->nullable()->comment('Straßenfahrzeuggeschwindigkeit [km/h]');
            $table->decimal('ia_m', 7, 1)->nullable()->comment('Sichtweite Ia (2. Anwandlung) [m]');

            // Ergebnisse "Nach Aufnahme"
            $table->decimal('sa_soll_m', 7, 1)->nullable()->comment('Erforderliche Sichtweite [m]');
            $table->decimal('sa_ist_current_m', 7, 1)->nullable()->comment('Gemessene Istsicht [m]');
            $table->integer('veue_current_kmh')->nullable()->comment('Mögliche Zuggeschwindigkeit [km/h]');
            $table->decimal('erforderl_sa_current_m', 7, 1)->nullable()->comment('Erforderl. Sicht für VEÜ [m]');

            // Ergebnisse "Nach Sichtverbesserung"
            $table->decimal('sa_ist_improved_m', 7, 1)->nullable()->comment('Istsicht nach Sichtverbesserung [m]');
            $table->integer('veue_improved_kmh')->nullable()->comment('Mögliche Zuggeschw. nach Sichtverbesserung [km/h]');
            $table->decimal('erforderl_sa_improved_m', 7, 1)->nullable()->comment('Erforderl. Sicht nach Sichtverbesserung [m]');

            // Berechnungsmetadaten
            $table->string('calculation_type', 20)->default('strasse')
                ->comment('strasse|privatweg|fussweg');
            $table->date('measured_at')->nullable();

            $table->timestamps();

            $table->index(['inf_level_crossing_id', 'quadrant'], 'ilcsm_crossing_quadrant_idx');
            $table->index(['inf_level_crossing_id', 'quadrant', 'row_index'], 'ilcsm_crossing_quadrant_row_idx');
        });

        // ─── 3. Ergebnisse je Richtung (Signal-Positionen) ───────────────
        Schema::create('inf_level_crossing_sight_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inf_level_crossing_id')
                ->constrained('inf_level_crossings')
                ->cascadeOnDelete();
            $table->string('direction', 10)->comment('ri|geri');

            // Ergebnis nach Aufnahme
            $table->integer('veue_current_kmh')->nullable()->comment('VEÜ nach Aufnahme [km/h]');
            $table->decimal('lf7_current_km', 10, 3)->nullable()->comment('Lf 7 Position [km]');
            $table->integer('lf7_current_dist_m')->nullable()->comment('Lf 7 Abstand vom BÜ [m]');
            $table->decimal('lf6_current_km', 10, 3)->nullable()->comment('Lf 6 Position [km]');
            $table->integer('lf6_current_speed_kmh')->nullable()->comment('Lf 6 Geschwindigkeit [km/h]');
            $table->decimal('lf7_bue_current_km', 10, 3)->nullable()->comment('Lf 7 + Zusatzschild BÜ Position [km]');

            // Ergebnis nach Sichtverbesserung
            $table->integer('veue_improved_kmh')->nullable()->comment('VEÜ nach Sichtverbesserung [km/h]');
            $table->decimal('lf7_improved_km', 10, 3)->nullable()->comment('Lf 7 Position nach Sichtverbess. [km]');
            $table->integer('lf7_improved_dist_m')->nullable()->comment('Lf 7 Abstand nach Sichtverbess. [m]');
            $table->decimal('lf6_improved_km', 10, 3)->nullable()->comment('Lf 6 Position nach Sichtverbess. [km]');
            $table->integer('lf6_improved_speed_kmh')->nullable()->comment('Lf 6 Geschwindigkeit nach Sichtverbess. [km/h]');
            $table->decimal('lf7_bue_improved_km', 10, 3)->nullable()->comment('Lf 7 + Zusatzschild BÜ Position nach Sichtverbess. [km]');

            // Straßen-Geschwindigkeitsbeschränkung (Ergebnis)
            $table->integer('road_speed_rdb_kmh')->nullable()->comment('Bild 274 rechts der Bahn [km/h]');
            $table->integer('road_speed_ldb_kmh')->nullable()->comment('Bild 274 links der Bahn [km/h]');

            $table->timestamps();

            $table->unique(['inf_level_crossing_id', 'direction']);
        });

        // ─── 4. StVO-Schilder & Warnbaken ─────────────────────────────────
        Schema::create('inf_level_crossing_signs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inf_level_crossing_id')
                ->constrained('inf_level_crossings')
                ->cascadeOnDelete();

            $table->string('sign_type', 30)
                ->comment('bild_201|bild_150|bild_151|bild_276|bild_274|warnbake_einstr|warnbake_zweistr|warnbake_dreistr|sonstige');
            $table->tinyInteger('count_rdb')->default(0)->comment('Anzahl rechts der Bahn');
            $table->tinyInteger('count_ldb')->default(0)->comment('Anzahl links der Bahn');
            $table->integer('speed_kmh')->nullable()->comment('Für Bild 274: Eingangs-v_Straße');
            $table->string('description', 255)->nullable();

            $table->timestamps();

            $table->index('inf_level_crossing_id');
        });

        // ─── 5. Verkehrszählung (Anlage 14) ──────────────────────────────
        Schema::create('inf_level_crossing_traffic_counts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inf_level_crossing_id')
                ->constrained('inf_level_crossings')
                ->cascadeOnDelete();

            // Welcher Zähltag (1, 2 oder 3)
            $table->tinyInteger('count_day')->comment('1, 2 oder 3');
            $table->date('count_date')->nullable();
            $table->tinyInteger('weekday')->nullable()->comment('1=Mo … 7=So');
            $table->string('counter_name', 255)->nullable()->comment('Name des Zählers');

            // Stündliche Zählwerte als JSONB
            // Struktur: [{slot: "07:00", motorcycles: 2, cars: 45, trucks: 3, truck_trains: 1}, ...]
            $table->jsonb('hourly_counts')->nullable();

            // Tagessummen
            $table->integer('total_motorcycles')->default(0);
            $table->integer('total_cars')->default(0);
            $table->integer('total_trucks')->default(0);
            $table->integer('total_truck_trains')->default(0);

            // Berechnete Werte
            $table->decimal('pcu_sum', 8, 1)->nullable()
                ->comment('PKW-E Summe: M×0,5 + PKW×1 + LKW×2 + Lkz×3,5');
            $table->decimal('k_daily', 8, 1)->nullable()
                ->comment('K-Tageswert: pcu_sum × 1,1');

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['inf_level_crossing_id', 'count_day']);
        });

        // ─── 6. Betriebsjournal (Anlage 10) ──────────────────────────────
        Schema::create('inf_level_crossing_log_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inf_level_crossing_id')
                ->constrained('inf_level_crossings')
                ->cascadeOnDelete();

            $table->string('entry_type', 20)
                ->comment('incident|maintenance|inspection|training|acceptance|counter_op');

            // Anlage 10 Teil 1 – Abnahme
            $table->date('acceptance_date')->nullable();
            $table->string('accepted_by', 255)->nullable();

            // Anlage 10 Teil 2 – Störungen & Wartung
            $table->dateTime('event_at')->nullable();
            $table->text('description')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->text('fault_analysis')->nullable();
            $table->string('confirmed_by', 255)->nullable();

            // Anlage 10 Teil 3 – Zählwerk-Bedienung
            $table->string('meter_id', 50)->nullable();
            $table->string('train_number', 20)->nullable();
            $table->text('reason')->nullable();
            $table->text('inspection_notes')->nullable();

            $table->timestamps();

            $table->index(['inf_level_crossing_id', 'entry_type']);
            $table->index(['inf_level_crossing_id', 'event_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inf_level_crossing_log_entries');
        Schema::dropIfExists('inf_level_crossing_traffic_counts');
        Schema::dropIfExists('inf_level_crossing_signs');
        Schema::dropIfExists('inf_level_crossing_sight_results');
        Schema::dropIfExists('inf_level_crossing_sight_measurements');
        Schema::dropIfExists('inf_level_crossings');
    }
};
