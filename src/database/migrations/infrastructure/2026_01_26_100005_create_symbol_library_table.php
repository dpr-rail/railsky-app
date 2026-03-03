<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Creates a symbol library for reusable SVG symbols (standard railway symbols).
     */
    public function up(): void
    {
        Schema::create('inf_symbol_library', function (Blueprint $table) {
            $table->id();

            // Symbol identification
            $table->string('code', 100)->unique()
                ->comment('Eindeutiger Code (z.B. signal_hp0, weiche_links, bu_andreaskreuz)');

            $table->string('name_de', 255)
                ->comment('Deutscher Name');

            $table->string('name_en', 255)->nullable()
                ->comment('Englischer Name');

            // Category for organization
            $table->string('category', 50)
                ->comment('Kategorie: signal, sign, track, structure, electrification, geometry');

            // Sub-category for finer organization
            $table->string('subcategory', 50)->nullable()
                ->comment('Unterkategorie: main_signal, distant_signal, speed_sign, etc.');

            // The actual SVG content
            $table->text('svg_content')
                ->comment('SVG-Code des Symbols');

            // Dimensions (viewBox extracted from SVG or manually set)
            $table->decimal('viewbox_width', 8, 2)->default(100)
                ->comment('ViewBox Breite');

            $table->decimal('viewbox_height', 8, 2)->default(100)
                ->comment('ViewBox Höhe');

            // Anchor point (where the symbol attaches to the track/position)
            // Relative to viewBox (0-100%)
            $table->decimal('anchor_x_percent', 5, 2)->default(50)
                ->comment('Ankerpunkt X in % der Breite (50 = Mitte)');

            $table->decimal('anchor_y_percent', 5, 2)->default(100)
                ->comment('Ankerpunkt Y in % der Höhe (100 = unten)');

            // Value placeholder position (where dynamic values like speed are displayed)
            $table->decimal('value_x_percent', 5, 2)->nullable()
                ->comment('Wertanzeige X in % der Breite');

            $table->decimal('value_y_percent', 5, 2)->nullable()
                ->comment('Wertanzeige Y in % der Höhe');

            $table->decimal('value_font_size', 5, 2)->nullable()
                ->comment('Schriftgröße für Wertanzeige in Prozent der Symbolhöhe');

            // Standard reference (if based on official regulation)
            $table->string('standard_reference', 100)->nullable()
                ->comment('Referenz auf Richtlinie (z.B. Ril 301.0001, ESO)');

            // Symbol properties
            $table->boolean('is_system_symbol')->default(false)
                ->comment('Systemsymbol (nicht löschbar)');

            $table->boolean('is_active')->default(true)
                ->comment('Symbol aktiv/verfügbar');

            // For linear symbols: which part is this?
            $table->string('linear_part', 20)->nullable()
                ->comment('Für lineare Symbole: start, middle, end');

            // Notes/description
            $table->text('description_de')->nullable()
                ->comment('Beschreibung (Deutsch)');

            $table->text('description_en')->nullable()
                ->comment('Description (English)');

            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('category');
            $table->index('subcategory');
            $table->index('is_system_symbol');
        });

        // ============================================================================
        // Seed basic system symbols (placeholders - actual SVG would be added later)
        // ============================================================================
        $now = now();

        $symbols = [
            // ===== SIGNALS =====
            ['code' => 'signal_hp0', 'name_de' => 'Hp 0 (Halt)', 'name_en' => 'Hp 0 (Stop)', 'category' => 'signal', 'subcategory' => 'main_signal', 'standard_reference' => 'Ril 301.0001'],
            ['code' => 'signal_hp1', 'name_de' => 'Hp 1 (Fahrt)', 'name_en' => 'Hp 1 (Clear)', 'category' => 'signal', 'subcategory' => 'main_signal', 'standard_reference' => 'Ril 301.0001'],
            ['code' => 'signal_hp2', 'name_de' => 'Hp 2 (Langsamfahrt)', 'name_en' => 'Hp 2 (Slow)', 'category' => 'signal', 'subcategory' => 'main_signal', 'standard_reference' => 'Ril 301.0001'],
            ['code' => 'signal_vr0', 'name_de' => 'Vr 0 (Halt erwarten)', 'name_en' => 'Vr 0 (Expect Stop)', 'category' => 'signal', 'subcategory' => 'distant_signal', 'standard_reference' => 'Ril 301.0001'],
            ['code' => 'signal_vr1', 'name_de' => 'Vr 1 (Fahrt erwarten)', 'name_en' => 'Vr 1 (Expect Clear)', 'category' => 'signal', 'subcategory' => 'distant_signal', 'standard_reference' => 'Ril 301.0001'],
            ['code' => 'signal_sh0', 'name_de' => 'Sh 0 (Halt für Rangierfahrten)', 'name_en' => 'Sh 0 (Shunting Stop)', 'category' => 'signal', 'subcategory' => 'shunting_signal', 'standard_reference' => 'Ril 301.0001'],
            ['code' => 'signal_sh1', 'name_de' => 'Sh 1 (Fahrverbot aufgehoben)', 'name_en' => 'Sh 1 (Shunting Allowed)', 'category' => 'signal', 'subcategory' => 'shunting_signal', 'standard_reference' => 'Ril 301.0001'],

            // ===== SPEED SIGNS =====
            ['code' => 'lf6_speed', 'name_de' => 'Lf 6 (Geschwindigkeitsankündigung)', 'name_en' => 'Lf 6 (Speed Announcement)', 'category' => 'sign', 'subcategory' => 'speed_sign', 'standard_reference' => 'Ril 301.0002'],
            ['code' => 'lf7_speed', 'name_de' => 'Lf 7 (Geschwindigkeitssignal)', 'name_en' => 'Lf 7 (Speed Execution)', 'category' => 'sign', 'subcategory' => 'speed_sign', 'standard_reference' => 'Ril 301.0002'],
            ['code' => 'lf1_end', 'name_de' => 'Lf 1 (Ende der Geschwindigkeitsbeschränkung)', 'name_en' => 'Lf 1 (End of Speed Restriction)', 'category' => 'sign', 'subcategory' => 'speed_sign', 'standard_reference' => 'Ril 301.0002'],

            // ===== LEVEL CROSSING SIGNS =====
            ['code' => 'bue3_andreaskreuz', 'name_de' => 'Bü 3 (Andreaskreuz)', 'name_en' => 'Bü 3 (St. Andrew\'s Cross)', 'category' => 'sign', 'subcategory' => 'level_crossing', 'standard_reference' => 'Ril 301.0002'],
            ['code' => 'bue4_pfeiftafel', 'name_de' => 'Bü 4 (Pfeiftafel)', 'name_en' => 'Bü 4 (Whistle Board)', 'category' => 'sign', 'subcategory' => 'level_crossing', 'standard_reference' => 'Ril 301.0002'],
            ['code' => 'bue5_laeutetafel', 'name_de' => 'Bü 5 (Läutetafel)', 'name_en' => 'Bü 5 (Bell Board)', 'category' => 'sign', 'subcategory' => 'level_crossing', 'standard_reference' => 'Ril 301.0002'],

            // ===== TRACK ELEMENTS =====
            ['code' => 'weiche_links', 'name_de' => 'Weiche (Abzweig links)', 'name_en' => 'Switch (Branch Left)', 'category' => 'track', 'subcategory' => 'switch'],
            ['code' => 'weiche_rechts', 'name_de' => 'Weiche (Abzweig rechts)', 'name_en' => 'Switch (Branch Right)', 'category' => 'track', 'subcategory' => 'switch'],
            ['code' => 'kreuzung', 'name_de' => 'Kreuzung', 'name_en' => 'Crossing', 'category' => 'track', 'subcategory' => 'crossing'],
            ['code' => 'prellbock', 'name_de' => 'Prellbock', 'name_en' => 'Buffer Stop', 'category' => 'track', 'subcategory' => 'buffer_stop'],
            ['code' => 'bahnsteig_links', 'name_de' => 'Bahnsteig (links)', 'name_en' => 'Platform (Left)', 'category' => 'track', 'subcategory' => 'platform'],
            ['code' => 'bahnsteig_rechts', 'name_de' => 'Bahnsteig (rechts)', 'name_en' => 'Platform (Right)', 'category' => 'track', 'subcategory' => 'platform'],

            // ===== STRUCTURES (LINEAR) =====
            ['code' => 'tunnel_start', 'name_de' => 'Tunnel Anfang', 'name_en' => 'Tunnel Start', 'category' => 'structure', 'subcategory' => 'tunnel', 'linear_part' => 'start'],
            ['code' => 'tunnel_middle', 'name_de' => 'Tunnel Mitte', 'name_en' => 'Tunnel Middle', 'category' => 'structure', 'subcategory' => 'tunnel', 'linear_part' => 'middle'],
            ['code' => 'tunnel_end', 'name_de' => 'Tunnel Ende', 'name_en' => 'Tunnel End', 'category' => 'structure', 'subcategory' => 'tunnel', 'linear_part' => 'end'],
            ['code' => 'bruecke_ueber_start', 'name_de' => 'Brücke (darüber) Anfang', 'name_en' => 'Bridge (Over) Start', 'category' => 'structure', 'subcategory' => 'bridge', 'linear_part' => 'start'],
            ['code' => 'bruecke_ueber_middle', 'name_de' => 'Brücke (darüber) Mitte', 'name_en' => 'Bridge (Over) Middle', 'category' => 'structure', 'subcategory' => 'bridge', 'linear_part' => 'middle'],
            ['code' => 'bruecke_ueber_end', 'name_de' => 'Brücke (darüber) Ende', 'name_en' => 'Bridge (Over) End', 'category' => 'structure', 'subcategory' => 'bridge', 'linear_part' => 'end'],
            ['code' => 'bruecke_unter_start', 'name_de' => 'Brücke (darunter) Anfang', 'name_en' => 'Bridge (Under) Start', 'category' => 'structure', 'subcategory' => 'bridge', 'linear_part' => 'start'],
            ['code' => 'bruecke_unter_middle', 'name_de' => 'Brücke (darunter) Mitte', 'name_en' => 'Bridge (Under) Middle', 'category' => 'structure', 'subcategory' => 'bridge', 'linear_part' => 'middle'],
            ['code' => 'bruecke_unter_end', 'name_de' => 'Brücke (darunter) Ende', 'name_en' => 'Bridge (Under) End', 'category' => 'structure', 'subcategory' => 'bridge', 'linear_part' => 'end'],

            // ===== ELECTRIFICATION =====
            ['code' => 'fahrleitung_start', 'name_de' => 'Fahrleitungsbereich Anfang', 'name_en' => 'Catenary Section Start', 'category' => 'electrification', 'subcategory' => 'catenary', 'linear_part' => 'start'],
            ['code' => 'fahrleitung_middle', 'name_de' => 'Fahrleitungsbereich', 'name_en' => 'Catenary Section', 'category' => 'electrification', 'subcategory' => 'catenary', 'linear_part' => 'middle'],
            ['code' => 'fahrleitung_end', 'name_de' => 'Fahrleitungsbereich Ende', 'name_en' => 'Catenary Section End', 'category' => 'electrification', 'subcategory' => 'catenary', 'linear_part' => 'end'],
            ['code' => 'schutzstrecke', 'name_de' => 'Schutzstrecke', 'name_en' => 'Neutral Section', 'category' => 'electrification', 'subcategory' => 'neutral_section'],
            ['code' => 'el_systemtrennung', 'name_de' => 'Systemtrennstelle', 'name_en' => 'System Separation', 'category' => 'electrification', 'subcategory' => 'system_separation'],

            // ===== GEOMETRY =====
            ['code' => 'neigung_steigend', 'name_de' => 'Neigung (steigend)', 'name_en' => 'Gradient (Ascending)', 'category' => 'geometry', 'subcategory' => 'gradient'],
            ['code' => 'neigung_fallend', 'name_de' => 'Neigung (fallend)', 'name_en' => 'Gradient (Descending)', 'category' => 'geometry', 'subcategory' => 'gradient'],
            ['code' => 'bogen_links', 'name_de' => 'Bogen (links)', 'name_en' => 'Curve (Left)', 'category' => 'geometry', 'subcategory' => 'curve'],
            ['code' => 'bogen_rechts', 'name_de' => 'Bogen (rechts)', 'name_en' => 'Curve (Right)', 'category' => 'geometry', 'subcategory' => 'curve'],
            ['code' => 'uebergangsbogen', 'name_de' => 'Übergangsbogen', 'name_en' => 'Transition Curve', 'category' => 'geometry', 'subcategory' => 'transition'],
            ['code' => 'ausrundung_kuppe', 'name_de' => 'Ausrundung (Kuppe)', 'name_en' => 'Vertical Curve (Crest)', 'category' => 'geometry', 'subcategory' => 'vertical_curve'],
            ['code' => 'ausrundung_wanne', 'name_de' => 'Ausrundung (Wanne)', 'name_en' => 'Vertical Curve (Sag)', 'category' => 'geometry', 'subcategory' => 'vertical_curve'],

            // ===== MILEPOST =====
            ['code' => 'km_tafel_ganz', 'name_de' => 'Kilometertafel (Ganzkilometer)', 'name_en' => 'Milepost (Full)', 'category' => 'sign', 'subcategory' => 'milepost'],
            ['code' => 'km_tafel_halb', 'name_de' => 'Kilometertafel (Halbkilometer)', 'name_en' => 'Milepost (Half)', 'category' => 'sign', 'subcategory' => 'milepost'],
            ['code' => 'km_tafel_hekto', 'name_de' => 'Hektometertafel', 'name_en' => 'Hectometer Post', 'category' => 'sign', 'subcategory' => 'milepost'],
        ];

        // Basic placeholder SVG (will be replaced with actual symbols later)
        $placeholderSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect x="10" y="10" width="80" height="80" fill="#ccc" stroke="#666" stroke-width="2"/><text x="50" y="55" text-anchor="middle" font-size="12" fill="#333">Symbol</text></svg>';

        foreach ($symbols as $symbol) {
            DB::table('inf_symbol_library')->insert([
                'code' => $symbol['code'],
                'name_de' => $symbol['name_de'],
                'name_en' => $symbol['name_en'] ?? null,
                'category' => $symbol['category'],
                'subcategory' => $symbol['subcategory'] ?? null,
                'svg_content' => $placeholderSvg,
                'viewbox_width' => 100,
                'viewbox_height' => 100,
                'anchor_x_percent' => 50,
                'anchor_y_percent' => 100,
                'standard_reference' => $symbol['standard_reference'] ?? null,
                'is_system_symbol' => true,
                'is_active' => true,
                'linear_part' => $symbol['linear_part'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inf_symbol_library');
    }
};
