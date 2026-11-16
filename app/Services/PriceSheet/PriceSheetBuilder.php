<?php

namespace App\Services\PriceSheet;

use App\Models\InfChangeFeeRule;
use App\Models\InfDiscount;
use App\Models\InfDistancePriceBand;
use App\Models\InfDistanceTable;
use App\Models\InfElement;
use App\Models\InfElementType;
use App\Models\InfLine;
use App\Models\InfRailwayOperator;
use App\Models\InfTariff;
use Illuminate\Support\Carbon;

/**
 * Builds the language-neutral, structured content of the price sheet (the data that is versioned,
 * diffed and rendered). Rows are keyed by a stable key so versions can be compared.
 *
 * Section: {id, columns: [{id, type}], rows: [{key, cells: {columnId: rawValue}}]}
 * Column types: text, money, km, number, basis, conditions, validity, tiers, lead, fee
 */
class PriceSheetBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function build(Carbon|string|null $at = null): array
    {
        $at = $at ? Carbon::parse($at) : now();
        $date = $at->toDateString();

        return [
            'valid_from' => $date,
            'sections' => array_values(array_filter([
                $this->tariffSection('tariffs_train_path', InfTariff::SUBJECT_TRAIN_PATH, $date),
                $this->distanceTableSection($date),
                $this->distanceBandSection($date),
                $this->tariffSection('tariffs_service', InfTariff::SUBJECT_SERVICE, $date),
                $this->discountSection($date),
                $this->changeFeeSection($date),
            ])),
        ];
    }

    private function validity(object $m): array
    {
        return ['from' => $m->valid_from?->toDateString(), 'to' => $m->valid_to?->toDateString()];
    }

    private function validOn($query, string $date)
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('valid_from')->orWhere('valid_from', '<=', $date))
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $date));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function tariffSection(string $id, string $subject, string $date): ?array
    {
        $tariffs = $this->validOn(InfTariff::with('components')->where('subject', $subject), $date)
            ->orderBy('name')->orderBy('id')->get();
        if ($tariffs->isEmpty()) {
            return null;
        }

        $rows = [];
        foreach ($tariffs as $tariff) {
            $scope = array_filter([
                'service_kind' => $tariff->service_kind,
                'element' => $tariff->element_id ? InfElement::find($tariff->element_id)?->name : null,
                'element_type' => $tariff->element_type_id ? InfElementType::find($tariff->element_type_id)?->name_de : null,
                'line' => $tariff->line_id ? InfLine::find($tariff->line_id)?->name : null,
                'operator' => $tariff->railway_operator_id ? InfRailwayOperator::find($tariff->railway_operator_id)?->name : null,
                'train_type' => $tariff->train_type,
            ]);

            foreach ($tariff->components as $component) {
                $rows[] = [
                    'key' => "tariff:{$tariff->id}:{$component->id}",
                    'cells' => [
                        'name' => $tariff->name.' – '.$component->name,
                        'basis' => ['basis' => $component->basis, 'time_unit' => $component->time_unit, 'rounding' => $component->time_rounding],
                        'price' => $component->tiers ? null : (float) $component->unit_price,
                        'tiers' => $component->tiers ?: null,
                        'conditions' => array_filter([
                            'scope' => $scope ?: null,
                            'free_units' => $component->free_units !== null ? (float) $component->free_units : null,
                            'min_charge' => $component->min_charge !== null ? (float) $component->min_charge : null,
                            'max_charge' => $component->max_charge !== null ? (float) $component->max_charge : null,
                            'window' => $component->conditions['window'] ?? null,
                            'train_types' => $component->conditions['train_types'] ?? null,
                            'min_quantity' => $component->conditions['min_quantity'] ?? null,
                            'max_quantity' => $component->conditions['max_quantity'] ?? null,
                            'priority' => $tariff->priority ?: null,
                        ], fn ($v) => $v !== null && $v !== []),
                        'tax_rate' => (float) $tariff->tax_rate,
                        'validity' => $this->validity($tariff),
                    ],
                ];
            }
        }

        return ['id' => $id, 'columns' => [
            ['id' => 'name', 'type' => 'text'], ['id' => 'basis', 'type' => 'basis'], ['id' => 'price', 'type' => 'money'],
            ['id' => 'tiers', 'type' => 'tiers'], ['id' => 'conditions', 'type' => 'conditions'], ['id' => 'validity', 'type' => 'validity'],
        ], 'rows' => $rows];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function distanceTableSection(string $date): ?array
    {
        $tables = $this->validOn(InfDistanceTable::with(['rows.from', 'rows.to']), $date)->orderBy('name')->get();
        $rows = [];
        foreach ($tables as $table) {
            foreach ($table->rows as $row) {
                $rows[] = ['key' => "dist:{$table->id}:{$row->from_element_id}:{$row->to_element_id}", 'cells' => [
                    'from' => $row->from?->name, 'to' => $row->to?->name, 'km' => (float) $row->distance_km,
                ]];
            }
        }

        return $rows ? ['id' => 'distance_table', 'columns' => [['id' => 'from', 'type' => 'text'], ['id' => 'to', 'type' => 'text'], ['id' => 'km', 'type' => 'km']], 'rows' => $rows] : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function distanceBandSection(string $date): ?array
    {
        $bands = $this->validOn(InfDistancePriceBand::query(), $date)->orderBy('from_km')->get();
        $rows = $bands->map(fn ($b) => ['key' => "band:{$b->id}", 'cells' => [
            'name' => $b->name ?: ($b->train_type ?: null),
            'from_km' => (float) $b->from_km, 'to_km' => $b->to_km !== null ? (float) $b->to_km : null,
            'price' => $b->price_per_km !== null ? (float) $b->price_per_km : ($b->fixed_price !== null ? (float) $b->fixed_price : null),
            'price_kind' => $b->price_per_km !== null ? 'per_km' : 'fixed',
            'validity' => $this->validity($b),
        ]])->all();

        return $rows ? ['id' => 'distance_prices', 'columns' => [['id' => 'name', 'type' => 'text'], ['id' => 'from_km', 'type' => 'km'], ['id' => 'to_km', 'type' => 'km'], ['id' => 'price', 'type' => 'money'], ['id' => 'validity', 'type' => 'validity']], 'rows' => $rows] : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function discountSection(string $date): ?array
    {
        $discounts = $this->validOn(InfDiscount::query(), $date)->orderBy('name')->get();
        $rows = $discounts->map(fn ($d) => ['key' => "discount:{$d->id}", 'cells' => [
            'name' => $d->name.($d->code ? " ({$d->code})" : ''),
            'kind' => $d->kind, 'value' => ['type' => $d->type, 'value' => (float) $d->value],
            'conditions' => array_filter([
                'min_order_value' => $d->min_order_value !== null ? (float) $d->min_order_value : null,
                'min_quantity' => $d->min_quantity !== null ? (float) $d->min_quantity : null,
                'min_duration_minutes' => $d->min_duration_minutes,
                'operator' => $d->railway_operator_id ? InfRailwayOperator::find($d->railway_operator_id)?->name : null,
                'priority' => $d->priority ?: null,
            ], fn ($v) => $v !== null),
            'validity' => $this->validity($d),
        ]])->all();

        return $rows ? ['id' => 'discounts', 'columns' => [['id' => 'name', 'type' => 'text'], ['id' => 'kind', 'type' => 'kind'], ['id' => 'value', 'type' => 'value'], ['id' => 'conditions', 'type' => 'conditions'], ['id' => 'validity', 'type' => 'validity']], 'rows' => $rows] : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function changeFeeSection(string $date): ?array
    {
        $rules = $this->validOn(InfChangeFeeRule::query(), $date)->orderBy('action')->orderByDesc('lead_time_from_hours')->get();
        $rows = $rules->map(fn ($r) => ['key' => "fee:{$r->id}", 'cells' => [
            'name' => $r->name, 'action' => $r->action,
            'lead' => ['from' => $r->lead_time_from_hours, 'to' => $r->lead_time_to_hours],
            'fee' => ['type' => $r->fee_type, 'value' => (float) $r->value, 'min' => $r->min_fee !== null ? (float) $r->min_fee : null, 'max' => $r->max_fee !== null ? (float) $r->max_fee : null],
            'conditions' => array_filter(['free_changes' => $r->free_changes ?: null, 'refund_policy' => $r->refund_policy !== 'none' ? $r->refund_policy : null, 'service_kind' => $r->service_kind], fn ($v) => $v !== null),
            'validity' => $this->validity($r),
        ]])->all();

        return $rows ? ['id' => 'change_fees', 'columns' => [['id' => 'name', 'type' => 'text'], ['id' => 'action', 'type' => 'action'], ['id' => 'lead', 'type' => 'lead'], ['id' => 'fee', 'type' => 'fee'], ['id' => 'conditions', 'type' => 'conditions'], ['id' => 'validity', 'type' => 'validity']], 'rows' => $rows] : null;
    }
}
