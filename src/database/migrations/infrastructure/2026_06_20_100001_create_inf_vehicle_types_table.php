<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inf_vehicle_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique()->comment('Unique vehicle type code, e.g. VT_642');
            $table->string('name');
            $table->string('manufacturer', 100)->nullable();
            $table->string('vehicle_category', 30)->nullable()->comment('dmu|emu|loco_electric|loco_diesel|passenger_car|freight');
            $table->decimal('mass_t', 8, 2)->comment('Total vehicle mass in tonnes');
            $table->decimal('rotating_mass_factor_percent', 5, 2)->default(8.00)->comment('Rotational inertia supplement in percent (Drehmassenzuschlag)');
            $table->unsignedSmallInteger('max_speed_kmh');
            $table->unsignedSmallInteger('power_kw')->nullable()->comment('Continuous traction power in kW');
            $table->decimal('davis_a', 10, 4)->default(0)->comment('Davis constant resistance coefficient [kN]');
            $table->decimal('davis_b', 10, 6)->default(0)->comment('Davis velocity-proportional coefficient [kN/(km/h)]');
            $table->decimal('davis_c', 10, 8)->default(0)->comment('Davis velocity-squared coefficient [kN/(km/h)^2]');
            $table->decimal('service_brake_deceleration_mss', 5, 3)->default(0.600)->comment('Service brake deceleration [m/s^2]');
            $table->decimal('emergency_brake_deceleration_mss', 5, 3)->nullable()->comment('Emergency brake deceleration [m/s^2]');
            $table->jsonb('traction_curve_data')->nullable()->comment('Traction curve: [{v_kmh: 0, f_kn: 300}, ...] speed-effort pairs');
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('source', 100)->nullable()->comment('Data source, e.g. OSRD example, UIC data, manufacturer datasheet');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inf_vehicle_types');
    }
};
