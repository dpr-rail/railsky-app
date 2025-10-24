<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Skip for SQLite (testing environment)
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        // Create nationalities enumeration table
        Schema::create('nationalities', function (Blueprint $table) {
            $table->string('code', 10)->primary();
            $table->string('name_en', 100);
            $table->string('name_de', 100);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Insert common nationalities (ISO 3166-1 alpha-2 codes)
        $nationalities = [
            // European countries
            ['code' => 'DE', 'name_en' => 'German', 'name_de' => 'Deutsch', 'sort_order' => 10],
            ['code' => 'AT', 'name_en' => 'Austrian', 'name_de' => 'Österreichisch', 'sort_order' => 20],
            ['code' => 'CH', 'name_en' => 'Swiss', 'name_de' => 'Schweizerisch', 'sort_order' => 30],
            ['code' => 'FR', 'name_en' => 'French', 'name_de' => 'Französisch', 'sort_order' => 40],
            ['code' => 'IT', 'name_en' => 'Italian', 'name_de' => 'Italienisch', 'sort_order' => 50],
            ['code' => 'ES', 'name_en' => 'Spanish', 'name_de' => 'Spanisch', 'sort_order' => 60],
            ['code' => 'NL', 'name_en' => 'Dutch', 'name_de' => 'Niederländisch', 'sort_order' => 70],
            ['code' => 'BE', 'name_en' => 'Belgian', 'name_de' => 'Belgisch', 'sort_order' => 80],
            ['code' => 'PL', 'name_en' => 'Polish', 'name_de' => 'Polnisch', 'sort_order' => 90],
            ['code' => 'CZ', 'name_en' => 'Czech', 'name_de' => 'Tschechisch', 'sort_order' => 100],
            ['code' => 'SK', 'name_en' => 'Slovak', 'name_de' => 'Slowakisch', 'sort_order' => 110],
            ['code' => 'HU', 'name_en' => 'Hungarian', 'name_de' => 'Ungarisch', 'sort_order' => 120],
            ['code' => 'RO', 'name_en' => 'Romanian', 'name_de' => 'Rumänisch', 'sort_order' => 130],
            ['code' => 'BG', 'name_en' => 'Bulgarian', 'name_de' => 'Bulgarisch', 'sort_order' => 140],
            ['code' => 'HR', 'name_en' => 'Croatian', 'name_de' => 'Kroatisch', 'sort_order' => 150],
            ['code' => 'SI', 'name_en' => 'Slovenian', 'name_de' => 'Slowenisch', 'sort_order' => 160],
            ['code' => 'GR', 'name_en' => 'Greek', 'name_de' => 'Griechisch', 'sort_order' => 170],
            ['code' => 'PT', 'name_en' => 'Portuguese', 'name_de' => 'Portugiesisch', 'sort_order' => 180],
            ['code' => 'SE', 'name_en' => 'Swedish', 'name_de' => 'Schwedisch', 'sort_order' => 190],
            ['code' => 'DK', 'name_en' => 'Danish', 'name_de' => 'Dänisch', 'sort_order' => 200],
            ['code' => 'NO', 'name_en' => 'Norwegian', 'name_de' => 'Norwegisch', 'sort_order' => 210],
            ['code' => 'FI', 'name_en' => 'Finnish', 'name_de' => 'Finnisch', 'sort_order' => 220],
            ['code' => 'GB', 'name_en' => 'British', 'name_de' => 'Britisch', 'sort_order' => 230],
            ['code' => 'IE', 'name_en' => 'Irish', 'name_de' => 'Irisch', 'sort_order' => 240],
            ['code' => 'LU', 'name_en' => 'Luxembourgish', 'name_de' => 'Luxemburgisch', 'sort_order' => 250],

            // Other major countries
            ['code' => 'US', 'name_en' => 'American', 'name_de' => 'Amerikanisch', 'sort_order' => 260],
            ['code' => 'CA', 'name_en' => 'Canadian', 'name_de' => 'Kanadisch', 'sort_order' => 270],
            ['code' => 'AU', 'name_en' => 'Australian', 'name_de' => 'Australisch', 'sort_order' => 280],
            ['code' => 'NZ', 'name_en' => 'New Zealand', 'name_de' => 'Neuseeländisch', 'sort_order' => 290],
            ['code' => 'JP', 'name_en' => 'Japanese', 'name_de' => 'Japanisch', 'sort_order' => 300],
            ['code' => 'CN', 'name_en' => 'Chinese', 'name_de' => 'Chinesisch', 'sort_order' => 310],
            ['code' => 'KR', 'name_en' => 'Korean', 'name_de' => 'Koreanisch', 'sort_order' => 320],
            ['code' => 'IN', 'name_en' => 'Indian', 'name_de' => 'Indisch', 'sort_order' => 330],
            ['code' => 'BR', 'name_en' => 'Brazilian', 'name_de' => 'Brasilianisch', 'sort_order' => 340],
            ['code' => 'RU', 'name_en' => 'Russian', 'name_de' => 'Russisch', 'sort_order' => 350],
            ['code' => 'TR', 'name_en' => 'Turkish', 'name_de' => 'Türkisch', 'sort_order' => 360],
            ['code' => 'UA', 'name_en' => 'Ukrainian', 'name_de' => 'Ukrainisch', 'sort_order' => 370],
            ['code' => 'ZA', 'name_en' => 'South African', 'name_de' => 'Südafrikanisch', 'sort_order' => 380],
            ['code' => 'EG', 'name_en' => 'Egyptian', 'name_de' => 'Ägyptisch', 'sort_order' => 390],
            ['code' => 'MX', 'name_en' => 'Mexican', 'name_de' => 'Mexikanisch', 'sort_order' => 400],
        ];

        foreach ($nationalities as $nationality) {
            DB::table('nationalities')->insert([
                'code' => $nationality['code'],
                'name_en' => $nationality['name_en'],
                'name_de' => $nationality['name_de'],
                'sort_order' => $nationality['sort_order'],
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Update employees table to reference nationalities
        Schema::table('employees', function (Blueprint $table) {
            // Add new foreign key column
            $table->string('nationality_code', 10)->nullable()->after('nationality');
            $table->foreign('nationality_code')
                  ->references('code')
                  ->on('nationalities')
                  ->onDelete('set null');
        });

        // Migrate existing data: Try to match existing nationality strings to codes
        DB::statement("
            UPDATE employees
            SET nationality_code = CASE
                WHEN LOWER(nationality) IN ('deutsch', 'german', 'deutschland', 'germany', 'de') THEN 'DE'
                WHEN LOWER(nationality) IN ('österreichisch', 'austrian', 'österreich', 'austria', 'at') THEN 'AT'
                WHEN LOWER(nationality) IN ('schweizerisch', 'swiss', 'schweiz', 'switzerland', 'ch') THEN 'CH'
                WHEN LOWER(nationality) IN ('französisch', 'french', 'frankreich', 'france', 'fr') THEN 'FR'
                WHEN LOWER(nationality) IN ('italienisch', 'italian', 'italien', 'italy', 'it') THEN 'IT'
                WHEN LOWER(nationality) IN ('spanisch', 'spanish', 'spanien', 'spain', 'es') THEN 'ES'
                WHEN LOWER(nationality) IN ('polnisch', 'polish', 'polen', 'poland', 'pl') THEN 'PL'
                WHEN LOWER(nationality) IN ('türkisch', 'turkish', 'türkei', 'turkey', 'tr') THEN 'TR'
                WHEN LOWER(nationality) IN ('britisch', 'british', 'uk', 'gb', 'england', 'english') THEN 'GB'
                WHEN LOWER(nationality) IN ('amerikanisch', 'american', 'usa', 'us', 'united states') THEN 'US'
                ELSE NULL
            END
            WHERE nationality IS NOT NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['nationality_code']);
            $table->dropColumn('nationality_code');
        });

        Schema::dropIfExists('nationalities');
    }
};
