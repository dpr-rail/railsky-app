<?php

namespace App\Services\Pricing;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Pure, database-free price engine for train path and service orders.
 *
 * Input and rules are plain arrays so the same rules and test vectors can be executed by the
 * PHP port in Reservail (includes/pricing.php). Keep both implementations in sync — the shared
 * vectors live in tests/Fixtures/pricing_vectors.json.
 *
 * Tariff payload:
 *   {id, subject, code, name, service_kind?, element_type_id?, element_id?, railway_operator_id?,
 *    train_type?, line_id?, valid_from?, valid_to?, currency, tax_rate, priority,
 *    components: [{id, name, basis, unit_price, time_unit?, time_rounding?, free_units?, min_charge?,
 *                  max_charge?, tiers?: [{from, to, unit_price}], conditions?: {window?, train_types?,
 *                  min_quantity?, max_quantity?}}]}
 *
 * Bases: per_order, per_time_unit, per_quantity, per_axle, per_wagon, per_vehicle, per_meter,
 *        per_weight_t, per_km, per_train_km, per_stop, per_gross_tonne_km
 *
 * Input `runs` (default 1): number of operating days of a train path; every component is charged per run
 *   (minimum/maximum charge apply per run).
 *
 * Discount payload:
 *   {id, name, code?, kind: discount|surcharge, type: percent|fixed, value, scope: all|tariff|component,
 *    scope_ids?, railway_operator_id?, min_order_value?, min_quantity?, min_duration_minutes?,
 *    valid_from?, valid_to?, stackable, priority}
 */
class PriceCalculator
{
    private const UNIT_MINUTES = ['minute' => 1, 'hour' => 60, 'day' => 1440, 'week' => 10080, 'month' => 43200];

    /**
     * @param  array<string, mixed>  $input
     * @param  array<int, array<string, mixed>>  $tariffs
     * @param  array<int, array<string, mixed>>  $discounts
     * @return array{currency: string, items: array<int, array<string, mixed>>, net: float, tax: float, gross: float}
     */
    public function calculate(array $input, array $tariffs, array $discounts = []): array
    {
        $at = $this->date($input['at'] ?? null) ?? new DateTimeImmutable('today', new DateTimeZone('UTC'));
        $tariff = $this->selectTariff($input, $tariffs, $at);

        $items = [];
        $currency = $tariff['currency'] ?? 'EUR';

        if ($tariff) {
            foreach ($tariff['components'] ?? [] as $component) {
                $item = $this->priceComponent($input, $tariff, $component);
                if ($item) {
                    $items[] = $item;
                }
            }
        }

        $chargeNet = round(array_sum(array_map(fn ($i) => $i['amount'], $items)), 2);
        $items = array_merge($items, $this->applyDiscounts($input, $items, $chargeNet, $discounts, $at, $tariff));

        return $this->totals($items, $currency);
    }

    /**
     * Fee for changing/cancelling an order.
     *
     * @param  array<string, mixed>  $input  subject, action, hours_before_start, order_net, units, previous_changes, cause, ...
     * @param  array<int, array<string, mixed>>  $rules
     * @return array{fee: float, rule_id: int|null, refund_policy: string|null}
     */
    public function calculateChangeFee(array $input, array $rules): array
    {
        $at = $this->date($input['at'] ?? null) ?? new DateTimeImmutable('today', new DateTimeZone('UTC'));
        $hours = (float) ($input['hours_before_start'] ?? 0);
        $action = $input['action'] ?? 'modify';

        $matches = array_filter($rules, function (array $r) use ($input, $at, $hours, $action) {
            if (isset($r['is_active']) && ! $r['is_active']) {
                return false;
            }
            if (! $this->matchesScope($r, $input) || ! $this->validOn($r, $at)) {
                return false;
            }
            $ra = $r['action'] ?? 'modify';
            if ($ra !== $action && ! ($ra === 'modify' && str_starts_with($action, 'modify'))) {
                return false;
            }
            $from = $r['lead_time_from_hours'] ?? null;
            $to = $r['lead_time_to_hours'] ?? null;

            // lead time band: from <= hours < to (null = open)
            return ($from === null || $hours >= $from) && ($to === null || $hours < $to);
        });

        if (! $matches) {
            return ['fee' => 0.0, 'rule_id' => null, 'refund_policy' => null];
        }

        usort($matches, fn ($a, $b) => [$this->specificity($b, $input), $b['priority'] ?? 0] <=> [$this->specificity($a, $input), $a['priority'] ?? 0]);
        $rule = array_values($matches)[0];

        // No fee when caused by the infrastructure manager or force majeure.
        $cause = $input['cause'] ?? 'customer';
        $exempt = $rule['conditions']['exempt_causes'] ?? ['infrastructure_manager', 'force_majeure'];
        if (in_array($cause, $exempt, true)) {
            return ['fee' => 0.0, 'rule_id' => $rule['id'] ?? null, 'refund_policy' => 'full'];
        }

        if ((int) ($input['previous_changes'] ?? 0) < (int) ($rule['free_changes'] ?? 0)) {
            return ['fee' => 0.0, 'rule_id' => $rule['id'] ?? null, 'refund_policy' => $rule['refund_policy'] ?? null];
        }

        $value = (float) ($rule['value'] ?? 0);
        $fee = match ($rule['fee_type'] ?? 'none') {
            'percent_of_order' => (float) ($input['order_net'] ?? 0) * $value / 100,
            'percent_of_component' => (float) ($input['component_net'][$rule['applies_to_components'][0] ?? 0] ?? $input['order_net'] ?? 0) * $value / 100,
            'fixed' => $value,
            'per_unit' => $value * (float) ($input['units'] ?? 1),
            default => 0.0,
        };

        if (isset($rule['min_fee'])) {
            $fee = max($fee, (float) $rule['min_fee']);
        }
        if (isset($rule['max_fee'])) {
            $fee = min($fee, (float) $rule['max_fee']);
        }

        return ['fee' => $this->round($fee), 'rule_id' => $rule['id'] ?? null, 'refund_policy' => $rule['refund_policy'] ?? null];
    }

    // ------------------------------------------------------------------ tariffs

    /**
     * @param  array<int, array<string, mixed>>  $tariffs
     * @return array<string, mixed>|null
     */
    private function selectTariff(array $input, array $tariffs, DateTimeImmutable $at): ?array
    {
        $candidates = array_filter($tariffs, fn (array $t) => (! isset($t['is_active']) || $t['is_active'])
            && ($t['subject'] ?? 'service') === ($input['subject'] ?? 'service')
            && $this->matchesScope($t, $input)
            && $this->validOn($t, $at));

        if (! $candidates) {
            return null;
        }

        usort($candidates, fn ($a, $b) => [$this->specificity($b, $input), $b['priority'] ?? 0, $b['valid_from'] ?? ''] <=> [$this->specificity($a, $input), $a['priority'] ?? 0, $a['valid_from'] ?? '']);

        return array_values($candidates)[0];
    }

    /**
     * A rule matches when each restriction it sets equals the input; unset restrictions match anything.
     *
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $input
     */
    private function matchesScope(array $rule, array $input): bool
    {
        foreach (['service_kind', 'element_type_id', 'element_id', 'railway_operator_id', 'train_type', 'line_id'] as $key) {
            if (isset($rule[$key]) && $rule[$key] !== '' && ($input[$key] ?? null) != $rule[$key]) {
                return false;
            }
        }

        return true;
    }

    /**
     * Higher = more specific. Element beats type beats kind; customer-specific beats general.
     *
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $input
     */
    private function specificity(array $rule, array $input): int
    {
        $score = 0;
        foreach (['element_id' => 1000, 'element_type_id' => 100, 'service_kind' => 10, 'line_id' => 10, 'train_type' => 10, 'railway_operator_id' => 5000] as $key => $weight) {
            if (isset($rule[$key]) && $rule[$key] !== '') {
                $score += $weight;
            }
        }

        return $score;
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    private function validOn(array $rule, DateTimeImmutable $at): bool
    {
        $from = $this->date($rule['valid_from'] ?? null);
        $to = $this->date($rule['valid_to'] ?? null);

        return (! $from || $at >= $from) && (! $to || $at <= $to);
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $tariff
     * @param  array<string, mixed>  $component
     * @return array<string, mixed>|null
     */
    private function priceComponent(array $input, array $tariff, array $component): ?array
    {
        $conditions = $component['conditions'] ?? [];

        if (! empty($conditions['train_types']) && ! in_array($input['train_type'] ?? null, $conditions['train_types'], true)) {
            return null;
        }

        $basis = $component['basis'] ?? 'per_order';
        [$units, $unitLabel] = $this->units($input, $component, $basis);

        $q = (float) ($input['quantity'] ?? $units);
        if (isset($conditions['min_quantity']) && $q < $conditions['min_quantity']) {
            return null;
        }
        if (isset($conditions['max_quantity']) && $q > $conditions['max_quantity']) {
            return null;
        }

        if ($units <= 0 && $basis !== 'per_order') {
            return null;
        }

        $billable = max(0.0, $units - (float) ($component['free_units'] ?? 0));
        if ($billable <= 0 && $basis !== 'per_order') {
            return null;
        }

        $tiers = $component['tiers'] ?? [];
        if ($tiers) {
            $amount = 0.0;
            $remaining = $billable;
            $offset = (float) ($component['free_units'] ?? 0);
            foreach ($tiers as $tier) {
                $lo = max((float) $tier['from'] - $offset, 0.0);
                $hi = isset($tier['to']) && $tier['to'] !== null ? (float) $tier['to'] - $offset : INF;
                $inBand = max(0.0, min($billable, $hi) - $lo);
                $amount += $inBand * (float) $tier['unit_price'];
                $remaining -= $inBand;
            }
            $unitPrice = $billable > 0 ? $amount / $billable : 0.0;
        } else {
            $unitPrice = (float) ($component['unit_price'] ?? 0);
            $amount = $billable * $unitPrice;
        }

        if (isset($component['min_charge'])) {
            $amount = max($amount, (float) $component['min_charge']);
        }
        if (isset($component['max_charge'])) {
            $amount = min($amount, (float) $component['max_charge']);
        }

        // Train paths run on several operating days: the price per run is charged for every run.
        $runs = max(1, (int) ($input['runs'] ?? 1));
        $amount *= $runs;
        $billable *= $runs;

        return [
            'type' => 'charge',
            'description' => $component['name'] ?? $tariff['name'] ?? 'Charge',
            'quantity' => round($billable, 4),
            'unit' => $unitLabel,
            'unit_price' => round($unitPrice, 4),
            'amount' => $this->round($amount),
            'tax_rate' => (float) ($tariff['tax_rate'] ?? 0),
            'tariff_id' => $tariff['id'] ?? null,
            'component_id' => $component['id'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $component
     * @return array{0: float, 1: string}
     */
    private function units(array $input, array $component, string $basis): array
    {
        $num = fn (string $k) => (float) ($input[$k] ?? 0);

        return match ($basis) {
            'per_order' => [1.0, 'order'],
            'per_time_unit' => $this->timeUnits($input, $component),
            'per_quantity' => [$num('quantity'), 'qty'],
            'per_axle' => [$num('axles'), 'axle'],
            'per_wagon' => [$num('wagons'), 'wagon'],
            'per_vehicle' => [$num('vehicles'), 'vehicle'],
            'per_meter' => [$num('length_m'), 'm'],
            'per_weight_t' => [$num('weight_t'), 't'],
            'per_km' => [$num('km'), 'km'],
            'per_train_km' => [$num('train_km') ?: $num('km'), 'train-km'],
            'per_stop' => [$num('stops'), 'stop'],
            'per_gross_tonne_km' => [$num('weight_t') * $num('km'), 'gtkm'],
            default => [0.0, ''],
        };
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $component
     * @return array{0: float, 1: string}
     */
    private function timeUnits(array $input, array $component): array
    {
        $from = $this->dateTime($input['from'] ?? null);
        $to = $this->dateTime($input['to'] ?? null);
        $unit = $component['time_unit'] ?? 'day';
        if (! $from || ! $to || $to <= $from) {
            return [0.0, $unit];
        }

        $window = $component['conditions']['window'] ?? null;

        if ($unit === 'night') {
            $raw = (float) max(0, (int) $from->setTime(0, 0)->diff($to->setTime(0, 0))->days);
        } else {
            $minutes = $window ? $this->minutesInWindow($from, $to, $window) : ($to->getTimestamp() - $from->getTimestamp()) / 60;
            $raw = $minutes / (self::UNIT_MINUTES[$unit] ?? 1440);
        }

        $raw = match ($component['time_rounding'] ?? 'none') {
            'ceil' => ceil(round($raw, 6)),
            'floor' => floor(round($raw, 6)),
            'round' => round($raw),
            default => $raw,
        };

        return [(float) $raw, $unit];
    }

    /**
     * @param  array{from: string, to: string, days?: array<int, int>}  $window
     */
    private function minutesInWindow(DateTimeImmutable $from, DateTimeImmutable $to, array $window): float
    {
        [$wf, $wt] = [$this->hm($window['from']), $this->hm($window['to'])];
        $days = $window['days'] ?? [];
        $total = 0;

        $day = $from->setTime(0, 0);
        while ($day < $to) {
            $dow = (int) $day->format('N');
            if (! $days || in_array($dow, $days, true)) {
                $intervals = $wf < $wt ? [[$wf, $wt]] : [[0, $wt], [$wf, 1440]];
                foreach ($intervals as [$a, $b]) {
                    $s = $day->modify("+{$a} minutes");
                    $e = $day->modify("+{$b} minutes");
                    $s = max($s, $from);
                    $e = min($e, $to);
                    if ($e > $s) {
                        $total += ($e->getTimestamp() - $s->getTimestamp()) / 60;
                    }
                }
            }
            $day = $day->modify('+1 day');
        }

        return (float) $total;
    }

    private function hm(string $hm): int
    {
        [$h, $m] = array_map('intval', explode(':', $hm));

        return $h * 60 + $m;
    }

    // ---------------------------------------------------------------- discounts

    /**
     * @param  array<string, mixed>  $input
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, array<string, mixed>>  $discounts
     * @param  array<string, mixed>|null  $tariff
     * @return array<int, array<string, mixed>>
     */
    private function applyDiscounts(array $input, array $items, float $chargeNet, array $discounts, DateTimeImmutable $at, ?array $tariff): array
    {
        if (! $items) {
            return [];
        }

        $voucher = isset($input['voucher_code']) ? strtolower(trim((string) $input['voucher_code'])) : null;
        $duration = $this->durationMinutes($input);
        $quantity = (float) ($input['quantity'] ?? 0);

        $eligible = array_filter($discounts, function (array $d) use ($input, $at, $voucher, $duration, $quantity, $chargeNet) {
            if (isset($d['is_active']) && ! $d['is_active']) {
                return false;
            }
            if (! $this->validOn($d, $at)) {
                return false;
            }
            if (! empty($d['code']) && strtolower((string) $d['code']) !== $voucher) {
                return false;
            }
            if (isset($d['railway_operator_id']) && $d['railway_operator_id'] !== '' && ($input['railway_operator_id'] ?? null) != $d['railway_operator_id']) {
                return false;
            }
            if (isset($d['min_order_value']) && $chargeNet < (float) $d['min_order_value']) {
                return false;
            }
            if (isset($d['min_quantity']) && $quantity < (float) $d['min_quantity']) {
                return false;
            }
            if (isset($d['min_duration_minutes']) && $duration < (float) $d['min_duration_minutes']) {
                return false;
            }

            return true;
        });

        $lines = [];
        foreach ($eligible as $d) {
            $base = $this->discountBase($d, $items, $chargeNet);
            if ($base <= 0) {
                continue;
            }
            $raw = ($d['type'] ?? 'percent') === 'percent' ? $base * (float) $d['value'] / 100 : min((float) $d['value'], $base);
            $raw = $this->round($raw);
            $isSurcharge = ($d['kind'] ?? 'discount') === 'surcharge';
            $lines[] = [
                'priority' => (int) ($d['priority'] ?? 0),
                'stackable' => (bool) ($d['stackable'] ?? true),
                'item' => [
                    'type' => $isSurcharge ? 'surcharge' : 'discount',
                    'description' => ($d['name'] ?? 'Discount').(($d['type'] ?? 'percent') === 'percent' ? ' ('.rtrim(rtrim(number_format((float) $d['value'], 2, '.', ''), '0'), '.').' %)' : ''),
                    'quantity' => 1,
                    'unit' => 'order',
                    'unit_price' => $isSurcharge ? $raw : -$raw,
                    'amount' => $isSurcharge ? $raw : -$raw,
                    'tax_rate' => $tariff['tax_rate'] ?? 0,
                    'discount_id' => $d['id'] ?? null,
                ],
            ];
        }

        // Stackable lines all apply. Of the non-stackable discounts only the most valuable one applies.
        usort($lines, fn ($a, $b) => $a['priority'] <=> $b['priority']);
        $result = [];
        $bestNonStackable = null;
        foreach ($lines as $line) {
            if ($line['stackable'] || $line['item']['type'] === 'surcharge') {
                $result[] = $line['item'];
            } elseif (! $bestNonStackable || abs($line['item']['amount']) > abs($bestNonStackable['amount'])) {
                $bestNonStackable = $line['item'];
            }
        }
        if ($bestNonStackable) {
            $result[] = $bestNonStackable;
        }

        // Never discount below zero.
        $total = $chargeNet + array_sum(array_column($result, 'amount'));
        if ($total < 0) {
            $over = -$total;
            for ($i = count($result) - 1; $i >= 0 && $over > 0; $i--) {
                if ($result[$i]['type'] === 'discount') {
                    $cut = min($over, -$result[$i]['amount']);
                    $result[$i]['amount'] = $this->round($result[$i]['amount'] + $cut);
                    $result[$i]['unit_price'] = $result[$i]['amount'];
                    $over -= $cut;
                }
            }
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $discount
     * @param  array<int, array<string, mixed>>  $items
     */
    private function discountBase(array $discount, array $items, float $chargeNet): float
    {
        $scope = $discount['scope'] ?? 'all';
        if ($scope === 'all') {
            return $chargeNet;
        }
        $ids = $discount['scope_ids'] ?? [];
        $key = $scope === 'tariff' ? 'tariff_id' : 'component_id';

        return round(array_sum(array_map(fn ($i) => in_array($i[$key] ?? null, $ids, true) ? $i['amount'] : 0, $items)), 2);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function durationMinutes(array $input): float
    {
        $from = $this->dateTime($input['from'] ?? null);
        $to = $this->dateTime($input['to'] ?? null);

        return $from && $to && $to > $from ? ($to->getTimestamp() - $from->getTimestamp()) / 60 : 0.0;
    }

    // ------------------------------------------------------------------- totals

    /**
     * Tax is computed per rate group on the net after discounts (discounts allocated proportionally).
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{currency: string, items: array<int, array<string, mixed>>, net: float, tax: float, gross: float}
     */
    private function totals(array $items, string $currency): array
    {
        $groups = [];
        $discountTotal = 0.0;
        $chargeTotal = 0.0;

        foreach ($items as $item) {
            if (in_array($item['type'], ['charge', 'surcharge', 'manual'], true)) {
                $groups[(string) $item['tax_rate']] = ($groups[(string) $item['tax_rate']] ?? 0) + $item['amount'];
                $chargeTotal += $item['amount'];
            } else {
                $discountTotal += $item['amount'];
            }
        }

        $net = round($chargeTotal + $discountTotal, 2);
        $tax = 0.0;
        foreach ($groups as $rate => $groupNet) {
            $share = $chargeTotal > 0 ? $groupNet / $chargeTotal : 0;
            $tax += $this->round(($groupNet + $discountTotal * $share) * (float) $rate / 100);
        }
        $tax = round($tax, 2);

        return ['currency' => $currency, 'items' => $items, 'net' => $net, 'tax' => $tax, 'gross' => round($net + $tax, 2)];
    }

    // ------------------------------------------------------------------ helpers

    private function round(float $value): float
    {
        return round($value, 2, PHP_ROUND_HALF_UP);
    }

    private function date(mixed $value): ?DateTimeImmutable
    {
        if (! $value) {
            return null;
        }

        return (new DateTimeImmutable((string) $value, new DateTimeZone('UTC')))->setTime(0, 0);
    }

    private function dateTime(mixed $value): ?DateTimeImmutable
    {
        return $value ? new DateTimeImmutable((string) $value, new DateTimeZone('UTC')) : null;
    }
}
