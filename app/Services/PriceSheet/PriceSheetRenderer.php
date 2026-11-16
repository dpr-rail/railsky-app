<?php

namespace App\Services\PriceSheet;

use Illuminate\Support\Facades\App;

/**
 * Renders the structured price sheet content as formatted HTML (for copy/paste into the network usage
 * conditions) or as Markdown/plain text — optionally with tracked changes against a previous version.
 */
class PriceSheetRenderer
{
    private const T = 'railsky.infrastructure.pricing.';

    private string $locale = 'de';

    /**
     * @param  array<string, mixed>  $content
     * @param  array<string, array{added: array, removed: array, changed: array}>|null  $diff
     */
    public function html(array $content, string $title, string $locale = 'de', ?array $diff = null, ?string $previousLabel = null, float $taxRate = 19.0): string
    {
        return $this->withLocale($locale, function () use ($content, $title, $diff, $previousLabel, $taxRate) {
            $out = '<h1>'.e($title).'</h1>';
            $out .= '<p>'.e(__(self::T.'price_sheet.valid_from', ['date' => $this->date($content['valid_from'])])).'</p>';

            if ($diff !== null) {
                $out .= $this->changeSummaryHtml($content, $diff, $previousLabel);
            }

            foreach ($content['sections'] as $section) {
                $out .= '<h2>'.e(__(self::T.'price_sheet.'.$section['id'])).'</h2>';
                $out .= $this->sectionHtml($section, $diff[$section['id']] ?? null, $diff !== null);
            }

            // Sections that exist only in the previous version (all rows removed).
            if ($diff !== null) {
                foreach ($diff as $sectionId => $d) {
                    if (collect($content['sections'])->contains('id', $sectionId) || ! $d['removed']) {
                        continue;
                    }
                    $out .= '<h2><del>'.e(__(self::T.'price_sheet.'.$sectionId)).'</del></h2>';
                    $out .= '<ul>'.implode('', array_map(fn ($r) => '<li><del>'.e((string) ($r['cells']['name'] ?? $r['key'])).'</del></li>', $d['removed'])).'</ul>';
                }
            }

            return $out.'<p>'.e(__(self::T.'price_sheet.tax_excl', ['rate' => $this->num($taxRate)])).'</p>';
        });
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  array<string, array{added: array, removed: array, changed: array}>|null  $diff
     */
    public function markdown(array $content, string $title, string $locale = 'de', ?array $diff = null, ?string $previousLabel = null, float $taxRate = 19.0): string
    {
        return $this->withLocale($locale, function () use ($content, $title, $diff, $previousLabel, $taxRate) {
            $out = "# {$title}\n\n".__(self::T.'price_sheet.valid_from', ['date' => $this->date($content['valid_from'])])."\n\n";

            if ($diff !== null) {
                $out .= '## '.__(self::T.'price_sheet.changes_since', ['version' => $previousLabel ?? '–'])."\n\n";
                $out .= $diff ? $this->changeListMarkdown($content, $diff) : '_'.__(self::T.'price_sheet.no_changes')."_\n";
                $out .= "\n";
            }

            foreach ($content['sections'] as $section) {
                $out .= '## '.__(self::T.'price_sheet.'.$section['id'])."\n\n";
                $columns = $section['columns'];
                $out .= '| '.implode(' | ', array_map(fn ($c) => $this->columnLabel($section['id'], $c['id']), $columns))." |\n";
                $out .= '|'.str_repeat('---|', count($columns))."\n";

                $d = $diff[$section['id']] ?? null;
                foreach ($section['rows'] as $row) {
                    $cells = [];
                    foreach ($columns as $column) {
                        $text = $this->plain($column['type'], $row['cells'][$column['id']] ?? null, $row['cells']);
                        if (isset($d['changed'][$row['key']][$column['id']])) {
                            $old = $d['changed'][$row['key']][$column['id']]['old'];
                            $text = '~~'.$this->plain($column['type'], $old, $row['cells']).'~~ **'.$text.'**';
                        } elseif (isset($d['added'][$row['key']])) {
                            $text = '**'.$text.'**';
                        }
                        $cells[] = str_replace('|', '\\|', $text);
                    }
                    $out .= '| '.implode(' | ', $cells)." |\n";
                }
                foreach ($d['removed'] ?? [] as $row) {
                    $out .= '| '.implode(' | ', array_map(fn ($c) => '~~'.str_replace('|', '\\|', $this->plain($c['type'], $row['cells'][$c['id']] ?? null, $row['cells'])).'~~', $columns))." |\n";
                }
                $out .= "\n";
            }

            return $out.__(self::T.'price_sheet.tax_excl', ['rate' => $this->num($taxRate)])."\n";
        });
    }

    // ------------------------------------------------------------------ HTML

    /**
     * @param  array<string, mixed>  $section
     * @param  array{added: array, removed: array, changed: array}|null  $d
     */
    private function sectionHtml(array $section, ?array $d, bool $tracking): string
    {
        $columns = $section['columns'];
        $html = '<table border="1" cellpadding="4" cellspacing="0"><thead><tr>';
        foreach ($columns as $c) {
            $html .= '<th>'.e($this->columnLabel($section['id'], $c['id'])).'</th>';
        }
        $html .= '</tr></thead><tbody>';

        foreach ($section['rows'] as $row) {
            $isAdded = isset($d['added'][$row['key']]);
            $html .= '<tr>';
            foreach ($columns as $c) {
                $new = $this->plain($c['type'], $row['cells'][$c['id']] ?? null, $row['cells']);
                $cell = e($new);
                if (isset($d['changed'][$row['key']][$c['id']])) {
                    $old = $this->plain($c['type'], $d['changed'][$row['key']][$c['id']]['old'], $row['cells']);
                    $cell = '<del style="color:#b91c1c">'.e($old).'</del> <ins style="color:#15803d">'.e($new).'</ins>';
                } elseif ($isAdded && $tracking) {
                    $cell = '<ins style="color:#15803d">'.$cell.'</ins>';
                }
                $html .= '<td>'.$cell.'</td>';
            }
            $html .= '</tr>';
        }
        foreach ($d['removed'] ?? [] as $row) {
            $html .= '<tr>';
            foreach ($columns as $c) {
                $html .= '<td><del style="color:#b91c1c">'.e($this->plain($c['type'], $row['cells'][$c['id']] ?? null, $row['cells'])).'</del></td>';
            }
            $html .= '</tr>';
        }

        return $html.'</tbody></table>';
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  array<string, array{added: array, removed: array, changed: array}>  $diff
     */
    private function changeSummaryHtml(array $content, array $diff, ?string $previousLabel): string
    {
        $html = '<h2>'.e(__(self::T.'price_sheet.changes_since', ['version' => $previousLabel ?? '–'])).'</h2>';
        if (! $diff) {
            return $html.'<p>'.e(__(self::T.'price_sheet.no_changes')).'</p>';
        }

        $html .= '<ul>';
        foreach ($this->changeLines($content, $diff) as [$kind, $text]) {
            $html .= match ($kind) {
                'added' => '<li><ins style="color:#15803d">'.e($text).'</ins></li>',
                'removed' => '<li><del style="color:#b91c1c">'.e($text).'</del></li>',
                default => '<li>'.e($text).'</li>',
            };
        }

        return $html.'</ul>';
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  array<string, array{added: array, removed: array, changed: array}>  $diff
     */
    private function changeListMarkdown(array $content, array $diff): string
    {
        return implode("\n", array_map(fn ($l) => '- '.match ($l[0]) {
            'added' => '**'.$l[1].'**', 'removed' => '~~'.$l[1].'~~', default => $l[1]
        }, $this->changeLines($content, $diff)))."\n";
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  array<string, array{added: array, removed: array, changed: array}>  $diff
     * @return array<int, array{0: string, 1: string}>
     */
    private function changeLines(array $content, array $diff): array
    {
        $sections = collect($content['sections'])->keyBy('id');
        $lines = [];

        foreach ($diff as $sectionId => $d) {
            $columns = collect($sections[$sectionId]['columns'] ?? [])->keyBy('id');
            $heading = __(self::T.'price_sheet.'.$sectionId);

            foreach ($d['added'] as $row) {
                $lines[] = ['added', "{$heading}: ".__(self::T.'price_sheet.added').' – '.$this->rowTitle($row)];
            }
            foreach ($d['removed'] as $row) {
                $lines[] = ['removed', "{$heading}: ".__(self::T.'price_sheet.removed').' – '.$this->rowTitle($row)];
            }
            foreach ($d['changed'] as $key => $cells) {
                $row = collect($sections[$sectionId]['rows'] ?? [])->firstWhere('key', $key);
                $parts = [];
                foreach ($cells as $cellId => $change) {
                    $type = $columns[$cellId]['type'] ?? 'text';
                    $parts[] = $this->columnLabel($sectionId, $cellId).': '.$this->plain($type, $change['old'], $row['cells'] ?? []).' → '.$this->plain($type, $change['new'], $row['cells'] ?? []);
                }
                $lines[] = ['changed', "{$heading}: ".$this->rowTitle($row ?? ['key' => $key, 'cells' => []]).' ('.implode('; ', $parts).')'];
            }
        }

        return $lines;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function rowTitle(array $row): string
    {
        $c = $row['cells'];
        if (isset($c['name'])) {
            return (string) $c['name'];
        }
        if (isset($c['from'], $c['to'])) {
            return $c['from'].' – '.$c['to'];
        }
        if (isset($c['from_km'])) {
            return $this->num($c['from_km']).' – '.($c['to_km'] !== null ? $this->num($c['to_km']) : '∞').' km';
        }

        return (string) $row['key'];
    }

    // ------------------------------------------------------------ formatting

    private function columnLabel(string $sectionId, string $columnId): string
    {
        $map = [
            'name' => 'col_name', 'basis' => 'col_basis', 'price' => 'col_price', 'tiers' => 'col_price', 'conditions' => 'col_conditions',
            'validity' => 'col_valid', 'from' => 'col_from', 'to' => 'col_to', 'km' => 'col_km', 'value' => 'col_value',
            'lead' => 'col_lead', 'fee' => 'col_fee', 'kind' => 'col_name', 'action' => 'col_name', 'from_km' => 'col_from', 'to_km' => 'col_to',
        ];
        if ($sectionId === 'distance_prices' && in_array($columnId, ['from_km', 'to_km'], true)) {
            return $this->columnLabelKm($columnId);
        }

        return __(self::T.'price_sheet.'.($map[$columnId] ?? 'col_name'));
    }

    private function columnLabelKm(string $columnId): string
    {
        return __(self::T.'labels.'.$columnId);
    }

    /**
     * Plain-text value of a cell, by column type.
     *
     * @param  array<string, mixed>  $rowCells
     */
    private function plain(string $type, mixed $value, array $rowCells = []): string
    {
        if ($value === null || $value === '' || $value === []) {
            return '–';
        }

        return match ($type) {
            'money' => $this->priceCell($value, $rowCells),
            'km' => $this->num($value),
            'basis' => $this->basisText($value),
            'tiers' => $this->tiersText($value),
            'validity' => ($value['from'] ? $this->date($value['from']) : '').' – '.($value['to'] ? $this->date($value['to']) : ''),
            'conditions' => $this->conditionsText($value),
            'kind' => __(self::T.'options.kind.'.$value),
            'action' => __(self::T.'options.action.'.$value),
            'value' => ($value['type'] ?? 'percent') === 'percent' ? $this->num($value['value']).' %' : $this->money($value['value']),
            'lead' => $this->leadText($value),
            'fee' => $this->feeText($value),
            default => is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value,
        };
    }

    /**
     * @param  array<string, mixed>  $rowCells
     */
    private function priceCell(mixed $value, array $rowCells): string
    {
        $suffix = ($rowCells['price_kind'] ?? null) === 'per_km' ? ' / km' : '';

        return $this->money($value).$suffix;
    }

    private function basisText(array $v): string
    {
        $text = __(self::T.'options.basis.'.$v['basis']);
        if (($v['basis'] ?? '') === 'per_time_unit' && ! empty($v['time_unit'])) {
            $text .= ' ('.__(self::T.'options.time_unit.'.$v['time_unit']);
            if (! empty($v['rounding']) && $v['rounding'] !== 'none') {
                $text .= ', '.__(self::T.'options.time_rounding.'.$v['rounding']);
            }
            $text .= ')';
        }

        return $text;
    }

    /**
     * @param  array<int, array<string, mixed>>  $tiers
     */
    private function tiersText(array $tiers): string
    {
        return implode('; ', array_map(fn ($t) => $this->num($t['from']).'–'.(isset($t['to']) && $t['to'] !== null ? $this->num($t['to']) : '∞').': '.$this->money($t['unit_price']), $tiers));
    }

    /**
     * @param  array<string, mixed>  $c
     */
    private function conditionsText(array $c): string
    {
        $p = self::T.'price_sheet.';
        $parts = [];
        if (! empty($c['scope'])) {
            $parts[] = implode(', ', array_map(fn ($k, $v) => $k === 'service_kind' ? __('railsky.infrastructure.options.service_kind.'.$v) : $v, array_keys($c['scope']), $c['scope']));
        }
        if (isset($c['free_units'])) {
            $parts[] = __($p.'free', ['n' => $this->num($c['free_units'])]);
        }
        if (isset($c['min_charge'])) {
            $parts[] = __($p.'min', ['v' => $this->money($c['min_charge'])]);
        }
        if (isset($c['max_charge'])) {
            $parts[] = __($p.'max', ['v' => $this->money($c['max_charge'])]);
        }
        if (isset($c['min_order_value'])) {
            $parts[] = __($p.'from_qty', ['v' => $this->money($c['min_order_value'])]);
        }
        if (isset($c['min_quantity'])) {
            $parts[] = __($p.'from_qty', ['v' => $this->num($c['min_quantity'])]);
        }
        if (isset($c['max_quantity'])) {
            $parts[] = __($p.'to_qty', ['v' => $this->num($c['max_quantity'])]);
        }
        if (isset($c['min_duration_minutes'])) {
            $parts[] = __($p.'from_qty', ['v' => $c['min_duration_minutes'].' min']);
        }
        if (! empty($c['window'])) {
            $w = __($p.'window', ['from' => $c['window']['from'], 'to' => $c['window']['to']]);
            if (! empty($c['window']['days'])) {
                $w .= ' '.__($p.'days', ['days' => implode(', ', array_map(fn ($d) => __(self::T.'options.weekday.'.$d), $c['window']['days']))]);
            }
            $parts[] = $w;
        }
        if (! empty($c['train_types'])) {
            $parts[] = implode(', ', $c['train_types']);
        }
        if (! empty($c['operator'])) {
            $parts[] = $c['operator'];
        }
        if (isset($c['free_changes'])) {
            $parts[] = __($p.'free', ['n' => $c['free_changes']]);
        }
        if (! empty($c['refund_policy'])) {
            $parts[] = __(self::T.'labels.refund_policy').': '.__(self::T.'options.refund.'.$c['refund_policy']);
        }
        if (! empty($c['service_kind']) && empty($c['scope'])) {
            $parts[] = __('railsky.infrastructure.options.service_kind.'.$c['service_kind']);
        }
        if (isset($c['priority'])) {
            $parts[] = __($p.'prio', ['p' => $c['priority']]);
        }

        return implode('; ', $parts) ?: '–';
    }

    /**
     * @param  array{from: int|null, to: int|null}  $v
     */
    private function leadText(array $v): string
    {
        $h = __(self::T.'price_sheet.hours');
        if ($v['from'] !== null && $v['to'] !== null) {
            return "{$v['from']}–{$v['to']} {$h}";
        }

        return $v['from'] !== null ? '≥ '.$v['from'].' '.$h : ($v['to'] !== null ? '< '.$v['to'].' '.$h : '–');
    }

    /**
     * @param  array<string, mixed>  $v
     */
    private function feeText(array $v): string
    {
        $text = match ($v['type']) {
            'percent_of_order', 'percent_of_component' => $this->num($v['value']).' %',
            'fixed' => $this->money($v['value']),
            'per_unit' => $this->money($v['value']).' / '.__(self::T.'options.fee_type.per_unit'),
            default => __(self::T.'options.fee_type.none'),
        };
        if (isset($v['min'])) {
            $text .= ', '.__(self::T.'price_sheet.min', ['v' => $this->money($v['min'])]);
        }
        if (isset($v['max'])) {
            $text .= ', '.__(self::T.'price_sheet.max', ['v' => $this->money($v['max'])]);
        }

        return $text;
    }

    private function num(mixed $v): string
    {
        $v = (float) $v;
        $decimals = floor($v) === $v ? 0 : (strlen(rtrim(substr((string) $v, strpos((string) $v, '.') + 1), '0')) > 2 ? 4 : 2);

        return $this->locale === 'de' ? number_format($v, $decimals, ',', '.') : number_format($v, $decimals, '.', ',');
    }

    private function money(mixed $v): string
    {
        $v = (float) $v;
        $text = $this->locale === 'de' ? number_format($v, 2, ',', '.') : number_format($v, 2, '.', ',');

        return $this->locale === 'de' ? $text.' €' : '€'.$text;
    }

    private function date(?string $d): string
    {
        if (! $d) {
            return '';
        }
        $t = strtotime($d);

        return $this->locale === 'de' ? date('d.m.Y', $t) : date('Y-m-d', $t);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function withLocale(string $locale, callable $callback): mixed
    {
        $previous = App::getLocale();
        $this->locale = $locale;
        App::setLocale($locale);
        try {
            return $callback();
        } finally {
            App::setLocale($previous);
        }
    }
}
