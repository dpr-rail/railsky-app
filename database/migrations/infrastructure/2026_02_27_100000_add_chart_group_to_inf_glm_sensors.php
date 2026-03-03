<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add chart grouping and display transformation fields to inf_glm_sensors.
 *
 * chart_group     – sensors with the same group code are rendered as multiple
 *                   traces in a single Plotly chart (e.g. 'verwindung' groups
 *                   Vw1 and Vw2 together).  NULL = standalone chart.
 * scale_divisor   – raw value is divided by this before display
 *                   (e.g. 3.0 for Vw2 to convert mm/3m → Promille).
 * display_negate  – if true the displayed value is negated
 *                   (e.g. right groove RR shown as negative mirror of LR).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inf_glm_sensors', function (Blueprint $table) {
            $table->string('chart_group', 50)->nullable()->after('sort_order')
                ->comment('Sensors sharing this group are combined in one chart');
            $table->decimal('scale_divisor', 10, 4)->default(1.0)->after('chart_group')
                ->comment('Raw value divided by this for display (e.g. 3.0 for Vw2 → Promille)');
            $table->boolean('display_negate')->default(false)->after('scale_divisor')
                ->comment('Negate displayed value (e.g. right groove shown as negative)');
        });
    }

    public function down(): void
    {
        Schema::table('inf_glm_sensors', function (Blueprint $table) {
            $table->dropColumn(['chart_group', 'scale_divisor', 'display_negate']);
        });
    }
};
