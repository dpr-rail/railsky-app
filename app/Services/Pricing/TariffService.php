<?php

namespace App\Services\Pricing;

use App\Models\InfChangeFeeRule;
use App\Models\InfDiscount;
use App\Models\InfOrderCharge;
use App\Models\InfServiceOrder;
use App\Models\InfTariff;
use App\Models\InfTrainPath;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Loads tariffs, discounts and change fee rules from the database, runs the pure PriceCalculator
 * and stores price snapshots (inf_order_charges) for orders.
 */
class TariffService
{
    public function __construct(private readonly PriceCalculator $calculator = new PriceCalculator) {}

    // ------------------------------------------------------------------ rules

    /**
     * @return array<int, array<string, mixed>>
     */
    public function tariffRules(?string $subject = null): array
    {
        return InfTariff::with('components')
            ->when($subject, fn ($q) => $q->where('subject', $subject))
            ->get()->map->toRule()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function discountRules(?string $subject = null): array
    {
        return InfDiscount::query()
            ->when($subject, fn ($q) => $q->where(fn ($w) => $w->whereNull('subject')->orWhere('subject', $subject)))
            ->get()->map->toRule()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function changeFeeRules(?string $subject = null): array
    {
        return InfChangeFeeRule::query()
            ->when($subject, fn ($q) => $q->where('subject', $subject))
            ->get()->map->toRule()->all();
    }

    // ------------------------------------------------------------------ input

    /**
     * @return array<string, mixed>
     */
    public function inputForServiceOrder(InfServiceOrder $order): array
    {
        $element = $order->element;

        return [
            'subject' => InfTariff::SUBJECT_SERVICE,
            'service_kind' => $element?->resolvedServiceKind(),
            'element_id' => $order->element_id,
            'element_type_id' => $element?->element_type_id,
            'railway_operator_id' => $order->railway_operator_id,
            'from' => $order->from_dt?->format('Y-m-d H:i:s'),
            'to' => $order->to_dt?->format('Y-m-d H:i:s'),
            'at' => $order->from_dt?->toDateString(),
            'quantity' => $order->quantity !== null ? (float) $order->quantity : null,
            'axles' => $order->axles,
            'wagons' => $order->wagons,
            'vehicles' => $order->vehicles,
            'length_m' => $order->length_m !== null ? (float) $order->length_m : null,
            'voucher_code' => $order->voucher_code,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function inputForTrainPath(InfTrainPath $path, ?string $at = null): array
    {
        $at ??= $path->operatingDays()->min('operating_date') ?: now()->toDateString();

        return [
            'subject' => InfTariff::SUBJECT_TRAIN_PATH,
            'line_id' => $path->line_id,
            'railway_operator_id' => $path->railway_operator_id,
            'train_type' => $path->train_type,
            'km' => (float) $path->total_km,
            'train_km' => (float) $path->total_km,
            'stops' => $path->stops()->count(),
            'runs' => max(1, $path->operatingDays()->count()),
            'weight_t' => $path->train_weight_t !== null ? (float) $path->train_weight_t : null,
            'at' => is_string($at) ? substr($at, 0, 10) : $at,
        ];
    }

    // ------------------------------------------------------------- calculation

    /**
     * @param  array<string, mixed>  $input
     * @return array{currency: string, items: array<int, array<string, mixed>>, net: float, tax: float, gross: float}
     */
    public function calculate(array $input): array
    {
        $subject = $input['subject'] ?? null;

        return $this->calculator->calculate($input, $this->tariffRules($subject), $this->discountRules($subject));
    }

    /**
     * @return array{currency: string, items: array<int, array<string, mixed>>, net: float, tax: float, gross: float}
     */
    public function priceServiceOrder(InfServiceOrder $order): array
    {
        return $this->calculate($this->inputForServiceOrder($order));
    }

    /**
     * Net price of a train path from the tariff engine, or null when no tariff applies.
     */
    public function priceTrainPath(InfTrainPath $path): ?array
    {
        $result = $this->calculate($this->inputForTrainPath($path));

        return $result['items'] ? $result : null;
    }

    /**
     * Fee preview for changing or cancelling an order.
     *
     * @return array{fee: float, rule_id: int|null, refund_policy: string|null}
     */
    public function changeFee(Model $order, string $action, string $cause = 'customer', ?\DateTimeInterface $now = null): array
    {
        $now ??= now();
        $subject = $order instanceof InfServiceOrder ? InfTariff::SUBJECT_SERVICE : InfTariff::SUBJECT_TRAIN_PATH;
        $input = $order instanceof InfServiceOrder ? $this->inputForServiceOrder($order) : ['subject' => $subject];

        $start = $order instanceof InfServiceOrder ? $order->from_dt : null;
        $input['action'] = $action;
        $input['cause'] = $cause;
        $input['hours_before_start'] = $start ? max(0, ($start->getTimestamp() - $now->getTimestamp()) / 3600) : 0;
        $input['order_net'] = $this->currentNet($order);
        $input['previous_changes'] = $this->previousChanges($order);
        $input['at'] = $now->format('Y-m-d');

        return $this->calculator->calculateChangeFee($input, $this->changeFeeRules($subject));
    }

    public function currentNet(Model $order): float
    {
        return (float) InfOrderCharge::where('order_type', $order->getMorphClass())->where('order_id', $order->getKey())
            ->where('is_current', true)->whereNotIn('type', ['fee', 'credit'])->sum('amount');
    }

    private function previousChanges(Model $order): int
    {
        return InfOrderCharge::where('order_type', $order->getMorphClass())->where('order_id', $order->getKey())
            ->where('type', 'fee')->distinct()->count('version');
    }

    // --------------------------------------------------------------- snapshots

    /**
     * Stores a calculation as the current snapshot; older versions stay as history.
     * Manual positions of the previous version are kept.
     *
     * @param  array{items: array<int, array<string, mixed>>}  $result
     */
    public function snapshot(Model $order, array $result, ?int $userId = null): int
    {
        return DB::transaction(function () use ($order, $result, $userId) {
            $type = $order->getMorphClass();
            $query = InfOrderCharge::where('order_type', $type)->where('order_id', $order->getKey());
            $version = ((int) (clone $query)->max('version')) + 1;

            $manual = (clone $query)->where('is_current', true)->where('manual_override', true)->get();
            (clone $query)->where('is_current', true)->update(['is_current' => false]);

            $position = 0;
            foreach ($result['items'] as $item) {
                InfOrderCharge::create([
                    'order_type' => $type,
                    'order_id' => $order->getKey(),
                    'version' => $version,
                    'is_current' => true,
                    'position' => ++$position,
                    'type' => $item['type'],
                    'description' => $item['description'],
                    'quantity' => $item['quantity'] ?? null,
                    'unit' => $item['unit'] ?? null,
                    'unit_price' => $item['unit_price'] ?? null,
                    'amount' => $item['amount'],
                    'tax_rate' => $item['tax_rate'] ?? null,
                    'tariff_id' => $item['tariff_id'] ?? null,
                    'component_id' => $item['component_id'] ?? null,
                    'discount_id' => $item['discount_id'] ?? null,
                    'created_by_id' => $userId,
                ]);
            }

            foreach ($manual as $m) {
                $copy = $m->replicate();
                $copy->version = $version;
                $copy->is_current = true;
                $copy->position = ++$position;
                $copy->save();
            }

            return $version;
        });
    }

    /**
     * Adds a manual position (goodwill, surcharge, correction) with a mandatory reason.
     */
    public function addManualCharge(Model $order, string $description, float $amount, string $reason, ?float $taxRate = null, ?int $userId = null): InfOrderCharge
    {
        $current = InfOrderCharge::where('order_type', $order->getMorphClass())->where('order_id', $order->getKey())->where('is_current', true);
        $version = (int) ((clone $current)->max('version') ?: 1);

        return InfOrderCharge::create([
            'order_type' => $order->getMorphClass(),
            'order_id' => $order->getKey(),
            'version' => $version,
            'is_current' => true,
            'position' => ((int) (clone $current)->max('position')) + 1,
            'type' => 'manual',
            'description' => $description,
            'quantity' => 1,
            'unit' => 'order',
            'unit_price' => $amount,
            'amount' => round($amount, 2),
            'tax_rate' => $taxRate,
            'manual_override' => true,
            'override_reason' => $reason,
            'created_by_id' => $userId,
        ]);
    }

    /**
     * Adds a change/cancel fee position (and keeps the previous positions as history).
     */
    public function addChangeFee(Model $order, string $action, array $fee, ?int $userId = null): ?InfOrderCharge
    {
        if (($fee['fee'] ?? 0) <= 0) {
            return null;
        }

        $current = InfOrderCharge::where('order_type', $order->getMorphClass())->where('order_id', $order->getKey())->where('is_current', true);

        return InfOrderCharge::create([
            'order_type' => $order->getMorphClass(),
            'order_id' => $order->getKey(),
            'version' => (int) ((clone $current)->max('version') ?: 1),
            'is_current' => true,
            'position' => ((int) (clone $current)->max('position')) + 1,
            'type' => 'fee',
            'description' => __('railsky.infrastructure.pricing.fee_description.'.$action),
            'quantity' => 1,
            'unit' => 'order',
            'unit_price' => $fee['fee'],
            'amount' => $fee['fee'],
            'tax_rate' => (float) ((clone $current)->whereNotNull('tax_rate')->value('tax_rate') ?? 0),
            'created_by_id' => $userId,
        ]);
    }
}
