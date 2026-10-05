<?php

namespace App\Reporting;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Turns a report result into CSV, XLSX or PDF. Every format works on the same flat
 * table (see table()), so what you export is exactly what the table view shows.
 *
 * Text cells are never interpreted as formulas: values that start with = + - @ (or a
 * control character) are neutralized, because report data can contain user-entered text.
 */
class ReportExportService
{
    public const FORMATS = ['csv', 'xlsx', 'pdf'];

    public const MIME = [
        'csv' => 'text/csv; charset=UTF-8',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'pdf' => 'application/pdf',
    ];

    /**
     * Flatten a result (pivot-shaped or detail) into headers, rows and an optional footer row.
     *
     * @return array{headers: list<string>, rows: list<list<mixed>>, footer: ?list<mixed>, numeric: list<bool>}
     */
    public function table(array $result): array
    {
        if (($result['kind'] ?? 'pivot') === 'detail') {
            $yes = (string) __('railsky.pages.report_builder.yes');
            $no = (string) __('railsky.pages.report_builder.no');
            $rows = array_map(fn (array $record) => array_map(
                fn ($v, $i) => is_bool($v) ? ($v ? $yes : $no) : $v,
                $record,
                array_keys($record),
            ), $result['records']);

            return [
                'headers' => $result['headers'],
                'rows' => $rows,
                'footer' => null,
                'numeric' => array_map(fn ($t) => $t === 'measure', $result['types']),
            ];
        }

        $labels = $result['value_labels'];
        $total = (string) __('railsky.pages.report_builder.total');
        $headers = $result['row_headers'];

        foreach ($result['columns'] as $column) {
            foreach ($labels as $label) {
                $headers[] = implode(' / ', $column).' — '.$label;
            }
        }

        foreach ($labels as $label) {
            $headers[] = $result['columns'] ? "{$total} — {$label}" : $label;
        }

        $rows = [];

        foreach ($result['rows'] as $row) {
            $line = $row['keys'];

            foreach ($result['columns'] ? $row['cells'] : [] as $cell) {
                array_push($line, ...$cell);
            }

            array_push($line, ...$row['total']);
            $rows[] = $line;
        }

        $footer = null;

        if ($rows !== []) {
            $footer = [$total, ...array_fill(0, max(0, count($result['row_headers']) - 1), '')];

            foreach ($result['column_totals'] as $cell) {
                array_push($footer, ...$cell);
            }

            array_push($footer, ...$result['grand_total']);
        }

        $keys = count($result['row_headers']);

        return [
            'headers' => $headers,
            'rows' => $rows,
            'footer' => $footer,
            'numeric' => array_map(fn ($i) => $i >= $keys, array_keys($headers)),
        ];
    }

    public function csv(array $table): string
    {
        $delimiter = (string) config('reporting.csv_delimiter', ';');
        $decimal = (string) config('reporting.csv_decimal', app()->getLocale() === 'de' ? ',' : '.');
        $handle = fopen('php://temp', 'w+');
        fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel detects the encoding

        $format = function ($v) use ($decimal) {
            return match (true) {
                $v === null => '',
                is_float($v) => str_replace('.', $decimal, (string) $v),
                is_int($v) => (string) $v,
                default => self::neutralize((string) $v),
            };
        };

        fputcsv($handle, array_map(fn ($h) => self::neutralize((string) $h), $table['headers']), $delimiter);

        foreach ([...$table['rows'], ...($table['footer'] ? [$table['footer']] : [])] as $row) {
            fputcsv($handle, array_map($format, $row), $delimiter);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    public function xlsx(array $table, string $title = 'Report'): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(self::sheetTitle($title));

        $write = function (int $rowNumber, array $values, bool $bold = false) use ($sheet) {
            foreach (array_values($values) as $i => $v) {
                $cell = $sheet->getCell([$i + 1, $rowNumber]);

                if (is_int($v) || is_float($v)) {
                    $cell->setValueExplicit($v, DataType::TYPE_NUMERIC);
                } elseif ($v !== null && $v !== '') {
                    // explicit string: never a formula, whatever the text looks like
                    $cell->setValueExplicit((string) $v, DataType::TYPE_STRING);
                }

                if ($bold) {
                    $cell->getStyle()->getFont()->setBold(true);
                }
            }
        };

        $write(1, $table['headers'], true);
        $sheet->freezePane('A2');
        $line = 2;

        foreach ($table['rows'] as $row) {
            $write($line++, $row);
        }

        if ($table['footer']) {
            $write($line, $table['footer'], true);
        }

        foreach (array_keys($table['headers']) as $i) {
            $sheet->getColumnDimensionByColumn($i + 1)->setAutoSize(true);
        }

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');

        return (string) ob_get_clean();
    }

    /**
     * @param  array{title: string, dataset: ?string, mode: ?string, user: ?string, generated_at: string}  $meta
     * @param  string|null  $chartPng  binary PNG (see chartImage())
     */
    public function pdf(array $table, array $meta, ?string $chartPng = null): string
    {
        return Pdf::loadView('pdf.report', [
            'table' => $table,
            'meta' => $meta,
            'chart' => $chartPng ? 'data:image/png;base64,'.base64_encode($chartPng) : null,
        ])->setPaper('a4', count($table['headers']) > 6 ? 'landscape' : 'portrait')->output();
    }

    /**
     * Accepts a chart snapshot from the browser (ECharts getDataURL) only if it really is a
     * reasonably sized PNG; anything else is dropped (the PDF then just has no chart).
     */
    public function chartImage(?string $dataUrl): ?string
    {
        if (! $dataUrl || ! str_starts_with($dataUrl, 'data:image/png;base64,') || strlen($dataUrl) > 4_000_000) {
            return null;
        }

        $binary = base64_decode(substr($dataUrl, strlen('data:image/png;base64,')), true);

        if ($binary === false || ! str_starts_with($binary, "\x89PNG\r\n\x1a\n")) {
            return null;
        }

        $size = @getimagesizefromstring($binary);

        return $size && $size[2] === IMAGETYPE_PNG && $size[0] <= 4000 && $size[1] <= 4000 ? $binary : null;
    }

    public function filename(string $name, string $format): string
    {
        return (Str::slug($name) ?: 'report').'-'.now()->format('Ymd').'.'.$format;
    }

    /** Prevent spreadsheet formula injection in text cells. */
    public static function neutralize(string $value): string
    {
        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    private static function sheetTitle(string $title): string
    {
        $clean = trim(preg_replace('/[\[\]:*?\/\\\\]/', ' ', $title));

        return mb_substr($clean !== '' ? $clean : 'Report', 0, 31);
    }
}
