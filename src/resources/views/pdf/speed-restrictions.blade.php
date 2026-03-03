<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ __('railsky.infrastructure.speed_restrictions.pdf.title') }} - {{ $line->code }}</title>
    <style>
        @page {
            margin: 20mm 15mm 25mm 15mm;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9pt;
            line-height: 1.4;
            color: #333;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }

        .header h1 {
            font-size: 16pt;
            margin: 0 0 5px 0;
            color: #1a1a1a;
        }

        .header h2 {
            font-size: 12pt;
            margin: 0;
            font-weight: normal;
            color: #666;
        }

        .direction-section {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }

        .direction-title {
            font-size: 11pt;
            font-weight: bold;
            background-color: #f0f0f0;
            padding: 8px 10px;
            margin-bottom: 10px;
            border-left: 4px solid #0066cc;
        }

        .direction-title.ascending {
            border-left-color: #28a745;
        }

        .direction-title.descending {
            border-left-color: #dc3545;
        }

        .direction-title.operational-point {
            border-left-color: #6f42c1;
        }

        table.restrictions {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        table.restrictions th {
            background-color: #e9ecef;
            border: 1px solid #ccc;
            padding: 6px 8px;
            text-align: left;
            font-size: 8pt;
            font-weight: bold;
        }

        table.restrictions td {
            border: 1px solid #ccc;
            padding: 5px 8px;
            font-size: 8pt;
            vertical-align: top;
        }

        table.restrictions tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .km-col {
            width: 80px;
            text-align: right;
            font-family: monospace;
        }

        .speed-col {
            width: 60px;
            text-align: center;
            font-weight: bold;
        }

        .speed-col.not-signaled {
            background-color: #000;
            color: white;
        }

        .validity-col {
            width: 130px;
            font-size: 7pt;
        }

        .icon-col {
            width: 30px;
            text-align: center;
        }

        .icon-col img {
            max-width: 24px;
            max-height: 24px;
        }

        .no-entries {
            text-align: center;
            padding: 20px;
            color: #666;
            font-style: italic;
        }

        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 20mm;
            text-align: center;
            font-size: 8pt;
            color: #666;
            border-top: 1px solid #ccc;
            padding-top: 5px;
        }

        .footer .print-date {
            font-weight: bold;
        }

        .page-number:after {
            content: counter(page);
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ __('railsky.infrastructure.speed_restrictions.pdf.title') }}</h1>
        <h2>{{ __('railsky.infrastructure.labels.line') }}: {{ $line->code }} - {{ $line->name }}</h2>
    </div>

    {{-- Ascending Direction --}}
    <div class="direction-section">
        <div class="direction-title ascending">
            {{ $ascendingLabel }}
            ({{ $ascending->count() }} {{ __('railsky.infrastructure.speed_restrictions.pdf.entries') }})
        </div>

        @if($ascending->count() > 0)
            <table class="restrictions">
                <thead>
                    <tr>
                        <th class="icon-col"></th>
                        <th class="km-col">{{ __('railsky.infrastructure.speed_restrictions.pdf.km_from') }}</th>
                        <th class="km-col">{{ __('railsky.infrastructure.speed_restrictions.pdf.km_to') }}</th>
                        <th class="speed-col">{{ __('railsky.infrastructure.speed_restrictions.pdf.speed') }}</th>
                        <th>{{ __('railsky.infrastructure.speed_restrictions.pdf.reason') }}</th>
                        <th class="validity-col">{{ __('railsky.infrastructure.speed_restrictions.pdf.validity') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ascending as $restriction)
                        <tr>
                            <td class="icon-col">
                                @if($restriction->icon && $restriction->icon->base64_image)
                                    <img src="data:image/png;base64,{{ $restriction->icon->base64_image }}" alt="">
                                @endif
                            </td>
                            <td class="km-col">{{ number_format($restriction->km_from, 3, ',', '.') }}</td>
                            <td class="km-col">{{ number_format($restriction->km_to, 3, ',', '.') }}</td>
                            <td class="speed-col{{ !$restriction->is_signaled ? ' not-signaled' : '' }}">
                                {{ $restriction->speed_kmh ?: '-' }}
                            </td>
                            <td>{{ $restriction->reason ?: $restriction->description ?: '-' }}</td>
                            <td class="validity-col">
                                @if($restriction->valid_from)
                                    {{ __('railsky.labels.from') }}: {{ \App\Services\SpeedRestrictionPdfService::formatDateTime($restriction->valid_from) }}<br>
                                @endif
                                @if($restriction->valid_to)
                                    {{ __('railsky.labels.to') }}: {{ \App\Services\SpeedRestrictionPdfService::formatDateTime($restriction->valid_to) }}
                                @else
                                    {{ __('railsky.infrastructure.speed_restrictions.pdf.unlimited') }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="no-entries">{{ __('railsky.infrastructure.speed_restrictions.pdf.no_entries') }}</p>
        @endif
    </div>

    {{-- Descending Direction --}}
    <div class="direction-section">
        <div class="direction-title descending">
            {{ $descendingLabel }}
            ({{ $descending->count() }} {{ __('railsky.infrastructure.speed_restrictions.pdf.entries') }})
        </div>

        @if($descending->count() > 0)
            <table class="restrictions">
                <thead>
                    <tr>
                        <th class="icon-col"></th>
                        <th class="km-col">{{ __('railsky.infrastructure.speed_restrictions.pdf.km_from') }}</th>
                        <th class="km-col">{{ __('railsky.infrastructure.speed_restrictions.pdf.km_to') }}</th>
                        <th class="speed-col">{{ __('railsky.infrastructure.speed_restrictions.pdf.speed') }}</th>
                        <th>{{ __('railsky.infrastructure.speed_restrictions.pdf.reason') }}</th>
                        <th class="validity-col">{{ __('railsky.infrastructure.speed_restrictions.pdf.validity') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($descending as $restriction)
                        <tr>
                            <td class="icon-col">
                                @if($restriction->icon && $restriction->icon->base64_image)
                                    <img src="data:image/png;base64,{{ $restriction->icon->base64_image }}" alt="">
                                @endif
                            </td>
                            <td class="km-col">{{ number_format($restriction->display_km_from, 3, ',', '.') }}</td>
                            <td class="km-col">{{ number_format($restriction->display_km_to, 3, ',', '.') }}</td>
                            <td class="speed-col{{ !$restriction->is_signaled ? ' not-signaled' : '' }}">
                                {{ $restriction->speed_kmh ?: '-' }}
                            </td>
                            <td>{{ $restriction->reason ?: $restriction->description ?: '-' }}</td>
                            <td class="validity-col">
                                @if($restriction->valid_from)
                                    {{ __('railsky.labels.from') }}: {{ \App\Services\SpeedRestrictionPdfService::formatDateTime($restriction->valid_from) }}<br>
                                @endif
                                @if($restriction->valid_to)
                                    {{ __('railsky.labels.to') }}: {{ \App\Services\SpeedRestrictionPdfService::formatDateTime($restriction->valid_to) }}
                                @else
                                    {{ __('railsky.infrastructure.speed_restrictions.pdf.unlimited') }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="no-entries">{{ __('railsky.infrastructure.speed_restrictions.pdf.no_entries') }}</p>
        @endif
    </div>

    {{-- Operational Point Entries --}}
    @if($operationalPointEntries->count() > 0)
    <div class="direction-section">
        <div class="direction-title operational-point">
            {{ __('railsky.infrastructure.speed_restrictions.pdf.operational_points_section') }}
            ({{ $operationalPointEntries->count() }} {{ __('railsky.infrastructure.speed_restrictions.pdf.entries') }})
        </div>

        <table class="restrictions">
            <thead>
                <tr>
                    <th class="icon-col"></th>
                    <th>{{ __('railsky.infrastructure.speed_restrictions.labels.operational_point') }}</th>
                    <th class="speed-col">{{ __('railsky.infrastructure.speed_restrictions.pdf.speed') }}</th>
                    <th>{{ __('railsky.infrastructure.speed_restrictions.pdf.reason') }}</th>
                    <th class="validity-col">{{ __('railsky.infrastructure.speed_restrictions.pdf.validity') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($operationalPointEntries as $restriction)
                    <tr>
                        <td class="icon-col">
                            @if($restriction->icon && $restriction->icon->base64_image)
                                <img src="data:image/png;base64,{{ $restriction->icon->base64_image }}" alt="">
                            @endif
                        </td>
                        <td>{{ $restriction->element?->name ?? '-' }}</td>
                        <td class="speed-col{{ !$restriction->is_signaled ? ' not-signaled' : '' }}">
                            {{ $restriction->speed_kmh ?: '-' }}
                        </td>
                        <td>{{ $restriction->reason ?: $restriction->description ?: '-' }}</td>
                        <td class="validity-col">
                            @if($restriction->valid_from)
                                {{ __('railsky.labels.from') }}: {{ \App\Services\SpeedRestrictionPdfService::formatDateTime($restriction->valid_from) }}<br>
                            @endif
                            @if($restriction->valid_to)
                                {{ __('railsky.labels.to') }}: {{ \App\Services\SpeedRestrictionPdfService::formatDateTime($restriction->valid_to) }}
                            @else
                                {{ __('railsky.infrastructure.speed_restrictions.pdf.unlimited') }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <div class="footer">
        <span class="print-date">{{ __('railsky.infrastructure.speed_restrictions.pdf.print_date') }}: {{ $generatedAt->format('d.m.Y H:i') }}</span>
        &nbsp;|&nbsp;
        {{ __('railsky.infrastructure.labels.line') }}: {{ $line->code }}
        &nbsp;|&nbsp;
        {{ __('railsky.labels.page') }} <span class="page-number"></span>
    </div>
</body>
</html>
