<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Copies the legacy per-km prices (inf_timetable_prices) into the tariff engine as train path tariffs
 * with one per_km component. The legacy table stays untouched; the engine is only used for train paths
 * once `railsky.pricing.train_paths_use_tariff_engine` is enabled.
 */
return new class extends Migration
{
    public function up(): void
    {
        $note = fn (int $id) => "migrated from inf_timetable_prices #{$id}";

        foreach (DB::table('inf_timetable_prices')->get() as $price) {
            if (DB::table('inf_tariffs')->where('notes', $note($price->id))->exists()) {
                continue;
            }

            $tariffId = DB::table('inf_tariffs')->insertGetId([
                'subject' => 'train_path',
                'code' => 'KM-'.$price->id,
                'name' => 'Trassenpreis je km'.($price->train_type ? " ({$price->train_type})" : ''),
                'line_id' => $price->line_id,
                'train_type' => $price->train_type,
                'valid_from' => $price->valid_from,
                'valid_to' => $price->valid_to,
                'currency' => 'EUR',
                // The legacy price carried no tax; keep results identical.
                'tax_rate' => 0,
                'priority' => 0,
                'is_active' => true,
                'notes' => $note($price->id),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('inf_tariff_components')->insert([
                'tariff_id' => $tariffId,
                'name' => 'Trassenpreis',
                'basis' => 'per_km',
                'unit_price' => $price->price_per_km,
                'time_rounding' => 'none',
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $ids = DB::table('inf_tariffs')->where('notes', 'like', 'migrated from inf_timetable_prices #%')->pluck('id');
        DB::table('inf_tariff_components')->whereIn('tariff_id', $ids)->delete();
        DB::table('inf_tariffs')->whereIn('id', $ids)->delete();
    }
};
