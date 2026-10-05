<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ __('railsky.infrastructure.speed_chart.pdf.title') }} - {{ $line->code }}</title>
    <style>
        @page {
            margin: 10mm 8mm 12mm 8mm;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8pt;
            line-height: 1.2;
            color: #000;
            margin: 0;
            padding: 0;
        }

        .header {
            font-size: 9pt;
            font-weight: bold;
            text-align: center;
            margin-bottom: 3mm;
        }

        .subheader {
            font-size: 7pt;
            text-align: center;
            margin-bottom: 3mm;
        }

        .page-break {
            page-break-before: always;
        }

        .vzg-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7pt;
        }

        .vzg-table th {
            border: 1px solid #000;
            padding: 2px 3px;
            text-align: center;
            font-weight: bold;
            font-size: 7pt;
            background-color: #eee;
        }

        .vzg-table td {
            padding: 1px 3px;
            vertical-align: middle;
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            border-top: none;
            border-bottom: none;
        }

        .vzg-table tr:last-child td {
            border-bottom: 1px solid #000;
        }

        /* Speed change borders - solid = nach passieren, dashed = sofort */
        /* Only on the speed column (2nd column) */
        .speed-change-after .col-speed {
            border-top: 2px solid #000;
        }

        .speed-change-immediate .col-speed {
            border-top: 2px dashed #000;
        }

        .col-km {
            width: 35px;
            text-align: right;
            font-family: 'DejaVu Sans Mono', monospace;
        }

        .col-speed {
            width: 30px;
            text-align: center;
            font-weight: bold;
            font-size: 9pt;
        }

        .col-elements {
            text-align: left;
            padding-left: 4px !important;
            border-right: none !important;
        }

        .col-lage {
            width: 35px;
            text-align: center;
            font-family: 'DejaVu Sans Mono', monospace;
        }

        .col-tunnel {
            width: 16px;
            text-align: center;
            padding-top: 0 !important;
            padding-bottom: 0 !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            line-height: 0;
            border-left: none !important;
            border-right: none !important;
        }

        .col-gradient {
            width: 20px;
            text-align: center;
            padding-top: 0 !important;
            padding-bottom: 0 !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            line-height: 0;
            border-left: none !important;
        }

        .op-name {
            font-weight: bold;
        }

        .lc-name {
            font-size: 6pt;
        }

        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            font-size: 6pt;
            text-align: center;
            border-top: 0.5px solid #000;
            padding-top: 1mm;
        }
    </style>
</head>
<body>
    @foreach($directions as $dirIndex => $dir)
        <div @if($dirIndex > 0) class="page-break" @endif>
            <div class="header">{{ __('railsky.infrastructure.speed_chart.pdf.title') }} {{ $line->code }} @if($line->name)({{ $line->name }})@endif</div>
            <div class="subheader">{{ __('railsky.infrastructure.speed_chart.pdf.direction') }} {{ $dir['directionLetter'] }}: {{ $dir['directionLabel'] }} | {{ __('railsky.labels.valid_from') }}: {{ ($validFrom instanceof \Carbon\Carbon ? $validFrom : now())->format('d.m.Y') }}</div>

            <table class="vzg-table">
                <thead>
                    <tr>
                        <th class="col-km">{{ __('railsky.infrastructure.speed_chart.pdf.col_ab_km') }}</th>
                        <th class="col-speed">{{ __('railsky.infrastructure.speed_chart.pdf.col_kmh') }}</th>
                        <th class="col-elements">{{ __('railsky.infrastructure.speed_chart.pdf.col_betriebsstellen') }}</th>
                        <th class="col-tunnel">T</th>
                        <th class="col-gradient">{{ __('railsky.infrastructure.speed_chart.pdf.col_mn') }}</th>
                        <th class="col-lage">{{ __('railsky.infrastructure.speed_chart.pdf.col_lage_km') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($dir['entries'] as $entry)
                        @php
                            $showSpeed = $entry['speed_changed'] ?? false;
                            $speed = $entry['speed'] ?? null;
                            $km = $entry['km'] ?? 0;
                            // Elementtypen-Verwaltung: admin can hide the name outright per type
                            // (e.g. for types that never carry a meaningful one).
                            $showName = $entry['show_name'] ?? true;
                            $name = $showName ? ($entry['element_name'] ?? '') : '';
                            $isOp = $entry['is_operational_point'] ?? false;
                            $isTunnel = $entry['is_tunnel'] ?? false;
                            $isTunnelEnd = $entry['is_tunnel_end'] ?? false;
                            $isLc = $entry['is_level_crossing'] ?? false;
                            $isGrad = $entry['is_gradient_change'] ?? false;
                            $lageKm = $entry['lage_km'] ?? null;
                            $isImmediate = $entry['is_immediate'] ?? false;
                            $zigzagCount = $entry['zigzag_count'] ?? 0;
                            $tunnelDisplay = $entry['tunnel_display'] ?? null;

                            $rowClass = '';
                            if ($showSpeed) {
                                $rowClass = $isImmediate ? 'speed-change-immediate' : 'speed-change-after';
                            }
                        @endphp
                        <tr class="{{ $rowClass }}">
                            <td class="col-km">@if($showSpeed){{ number_format($km, 1, ',', '') }}@endif</td>
                            <td class="col-speed">@if($showSpeed && $speed !== null)<strong>{{ $speed }}</strong>@endif</td>
                            <td class="col-elements">
                                @if($isTunnelEnd)
                                    {{-- tunnel exit row, no text --}}
                                @elseif($isLc)
                                    @if($showName)
                                        <span class="lc-name">{{ $name ?: 'BÜ ' . number_format($km, 3, ',', '') }}</span>
                                    @endif
                                @elseif($isOp)
                                    <span class="op-name">{{ $name }}</span>
                                @elseif($isTunnel)
                                    &#8851; {{ $name }}
                                @elseif($isGrad)
                                    &#8599;
                                @else
                                    {{ $name }}
                                @endif
                            </td>
                            <td class="col-tunnel">
                                @if($tunnelDisplay === 'start')
                                    @php $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 14 14"><path d="M2,0 C2,6 12,6 12,0" fill="none" stroke="#000" stroke-width="1"/><line x1="7" y1="4" x2="7" y2="14" stroke="#000" stroke-width="1"/></svg>'; @endphp
                                    <img src="data:image/svg+xml;base64,{{ base64_encode($svg) }}" width="14" height="14" />
                                @elseif($tunnelDisplay === 'end')
                                    @php $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 14 14"><line x1="7" y1="0" x2="7" y2="10" stroke="#000" stroke-width="1"/><path d="M2,14 C2,8 12,8 12,14" fill="none" stroke="#000" stroke-width="1"/></svg>'; @endphp
                                    <img src="data:image/svg+xml;base64,{{ base64_encode($svg) }}" width="14" height="14" />
                                @elseif($tunnelDisplay === 'middle')
                                    @php $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 14 14"><line x1="7" y1="0" x2="7" y2="14" stroke="#000" stroke-width="1"/></svg>'; @endphp
                                    <img src="data:image/svg+xml;base64,{{ base64_encode($svg) }}" width="14" height="14" />
                                @endif
                            </td>
                            <td class="col-gradient">
                                @if($zigzagCount === 1)
                                    @php $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="8" height="14" viewBox="0 0 8 14"><polyline points="1,0 7,3.5 1,7 7,10.5 1,14" fill="none" stroke="#000" stroke-width="1"/></svg>'; @endphp
                                    <img src="data:image/svg+xml;base64,{{ base64_encode($svg) }}" width="8" height="14" />
                                @elseif($zigzagCount >= 2)
                                    @php $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="14" viewBox="0 0 18 14"><polyline points="1,0 7,3.5 1,7 7,10.5 1,14" fill="none" stroke="#000" stroke-width="1"/><polyline points="11,0 17,3.5 11,7 17,10.5 11,14" fill="none" stroke="#000" stroke-width="1"/></svg>'; @endphp
                                    <img src="data:image/svg+xml;base64,{{ base64_encode($svg) }}" width="18" height="14" />
                                @endif
                            </td>
                            <td class="col-lage">@if($lageKm !== null){{ number_format($lageKm, 1, ',', '') }}@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach

    <div class="footer">
        {{ __('railsky.infrastructure.speed_chart.pdf.stand') }}: {{ ($generatedAt instanceof \Carbon\Carbon ? $generatedAt : now())->format('d.m.Y') }}
    </div>
</body>
</html>
