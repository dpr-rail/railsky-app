<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $meta['title'] }}</title>
    <style>
        @page { margin: 18mm 12mm 16mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111; }
        h1 { font-size: 15px; margin: 0 0 4px 0; }
        .meta { color: #555; margin-bottom: 10px; font-size: 8px; }
        .chart { text-align: center; margin: 6px 0 12px 0; }
        .chart img { max-width: 100%; max-height: 260px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #e9ecef; text-align: left; padding: 4px 5px; border-bottom: 1px solid #999; font-size: 8.5px; }
        td { padding: 3px 5px; border-bottom: 1px solid #ddd; vertical-align: top; }
        tr:nth-child(even) td { background: #fafafa; }
        .num { text-align: right; white-space: nowrap; }
        tfoot td { font-weight: bold; border-top: 1px solid #999; background: #f1f3f5; }
    </style>
</head>
<body>
    <h1>{{ $meta['title'] }}</h1>
    <div class="meta">
        @if ($meta['dataset']) {{ __('railsky.pages.report_builder.pdf.dataset') }}: {{ $meta['dataset'] }} · @endif
        {{ __('railsky.pages.report_builder.pdf.generated') }}: {{ $meta['generated_at'] }}
        @if ($meta['user']) · {{ __('railsky.pages.report_builder.pdf.by') }}: {{ $meta['user'] }} @endif
        · {{ trans_choice('railsky.pages.report_builder.pdf.rows', count($table['rows']), ['count' => count($table['rows'])]) }}
    </div>

    @if ($chart)
        <div class="chart"><img src="{{ $chart }}" alt=""></div>
    @endif

    <table>
        <thead>
            <tr>
                @foreach ($table['headers'] as $i => $header)
                    <th class="{{ $table['numeric'][$i] ? 'num' : '' }}">{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($table['rows'] as $row)
                <tr>
                    @foreach ($row as $i => $value)
                        <td class="{{ $table['numeric'][$i] ?? false ? 'num' : '' }}">
                            @if ($value === null) @elseif (is_float($value) || is_int($value)) {{ \Illuminate\Support\Number::format($value, maxPrecision: 2) }} @else {{ $value }} @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
        @if ($table['footer'])
            <tfoot>
                <tr>
                    @foreach ($table['footer'] as $i => $value)
                        <td class="{{ $table['numeric'][$i] ?? false ? 'num' : '' }}">
                            @if ($value === null || $value === '') @elseif (is_float($value) || is_int($value)) {{ \Illuminate\Support\Number::format($value, maxPrecision: 2) }} @else {{ $value }} @endif
                        </td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>
