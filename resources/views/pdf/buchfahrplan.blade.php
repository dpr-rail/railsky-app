<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        @page { size: A3 portrait; margin: 18mm 16mm 20mm 16mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11pt; color: #000; margin: 0; padding: 0; }

        /* ── Header ─────────────────────────────────────────── */
        .header { border-bottom: 2pt solid #000; padding-bottom: 3pt; margin-bottom: 5pt; display: table; width: 100%; }
        .header-left  { display: table-cell; vertical-align: top; width: 60%; }
        .header-right { display: table-cell; vertical-align: top; text-align: right; font-size: 11pt; color: #444; }
        .title    { font-size: 14pt; font-weight: bold; margin-bottom: 2pt; }
        .subtitle { font-size: 11pt; color: #444; }

        /* ── VzG-style table ─────────────────────────────────── */
        table { width: 100%; border-collapse: collapse; font-size: 11pt; }
        thead { display: table-header-group; }
        th {
            border: 1px solid #000;
            padding: 2px 2px;
            text-align: center;
            font-weight: bold;
            font-size: 6pt;
            background-color: #eee;
        }
        td {
            padding: 1px 2px;
            vertical-align: middle;
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            border-top: none;
            border-bottom: none;
        }
        tbody tr:last-child td { border-bottom: 1px solid #000; }

        /* ── Speed-change border lines (VzG-identical) ──────── */
        /* Solid = geschwindigkeit gilt nach passieren (Lf7) */
        tr.speed-change-after .col-speed { border-top: 2px solid #000; }
        /* Dashed = sofort (Zs3 / BÜ) */
        tr.speed-change-immediate .col-speed { border-top: 2px dashed #000; }

        /* ── Column widths ───────────────────────────────────── */
        .col-km    { width: 5%;  text-align: right; font-family: DejaVu Sans Mono, monospace; font-size: 11pt; }
        .col-speed    { width: 4%;  text-align: center; font-weight: bold; }
        td.col-speed  { font-size: 12pt; }
        .col-bs    { width: 13%; text-align: left; padding-left: 3px; border-right: none; }
        .col-tunnel{ width: 2%;  text-align: center; padding: 0; line-height: 0; border-left: none; border-right: none; }
        .col-grad  { width: 2%;  text-align: center; padding: 0; line-height: 0; border-left: none; }
        .col-lage  { width: 4%;  text-align: center; font-family: DejaVu Sans Mono, monospace; font-size: 11pt; }
        .col-gleis { width: 3%;  text-align: center; }
        .col-trap  { width: 5%;  text-align: center; }
        .col-time  { width: 5%;  text-align: center; font-family: DejaVu Sans Mono, monospace; }
        .col-cross { width: 7%;  text-align: center; font-size: 11pt; }
        .col-zlm   { width: 7%;  text-align: center; font-size: 11pt; }
        .col-key   { width: 9%;  font-size: 11pt; }

        /* ── Row highlights (stops only) ─────────────────────── */
        .has-crossing   { background-color: #fff3cd; }
        .has-overtaking { background-color: #e8f5e9; }

        /* ── La / special-notice rows (all in red per VzG convention) ── */
        .la-row td { background-color: #fff8f8; color: #c00000; }
        .la-row.la-signaled   td.col-speed { border-top: 2px solid  #c00000 !important; }
        .la-row.la-immediate  td.col-speed { border-top: 2px dashed #c00000 !important; }
        .la-end td { opacity: 0.85; }
        .la-val  { color: #c00000; font-weight: bold; }

        /* ── Legend / footer ─────────────────────────────────── */
        .legend { margin-top: 4pt; font-size: 11pt; color: #444; }
        .footer { margin-top: 5pt; font-size: 11pt; color: #555; border-top: 0.5px solid #000; padding-top: 2pt; }

        /* ── Running page footer (repeats on every page, dompdf-specific) ──── */
        .page-footer {
            position: fixed; bottom: -14mm; left: 0; right: 0;
            font-size: 9pt; color: #555; border-top: 0.5px solid #000; padding-top: 2pt;
            display: table; width: 100%;
        }
        .page-footer .pf-left  { display: table-cell; text-align: left; }
        .page-footer .pf-right { display: table-cell; text-align: right; }
        .page-footer .pf-right:after { content: "Seite " counter(page); }
    </style>
</head>
<body>

    <div class="header">
        <div class="header-left">
            <div class="title">Buchfahrplan · Zug {{ $trainPath->train_number }}</div>
            <div class="subtitle">
                {{ $trainPath->line?->name ?? '–' }}
                &nbsp;·&nbsp;
                {{ \App\Models\InfTrainPath::getTrainTypeOptions()[$trainPath->train_type] ?? $trainPath->train_type }}
                @if($trainPath->vehicle_type)
                    &nbsp;·&nbsp; {{ $trainPath->vehicle_type }}
                @endif
            </div>
            <div class="subtitle" style="margin-top: 2pt;">
                Verkehrstage: {{ $operatingDates ?: '–' }}
            </div>
        </div>
        <div class="header-right">
            @if($trainPath->railwayOperator)
                <div><strong>EVU:</strong> {{ $trainPath->railwayOperator->name }}</div>
            @endif
            @if($trainPath->max_speed_kmh)
                <div><strong>vmax:</strong> {{ $trainPath->max_speed_kmh }} km/h</div>
            @endif
            @if($trainPath->train_length_m)
                <div><strong>L&#228;nge:</strong> {{ $trainPath->train_length_m }} m</div>
            @endif
            <div style="margin-top: 4pt; font-size: 11pt; color: #777;">
                Erstellt: {{ now()->format('d.m.Y H:i') }}
                &nbsp;·&nbsp; Status: {{ ucfirst($trainPath->status) }}
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="col-km">ab km</th>
                <th class="col-speed">km/h</th>
                <th class="col-bs">Betriebsstellen</th>
                <th class="col-tunnel">T</th>
                <th class="col-grad">MN</th>
                <th class="col-lage">Lage km</th>
                <th class="col-gleis">Gleis</th>
                <th class="col-trap">H&#228;lt Zug vor<br>Trapeztafel</th>
                <th class="col-time">Ank.</th>
                <th class="col-time">Abf.</th>
                <th class="col-cross">Kreuzung<br>mit Zug</th>
                <th class="col-cross">&#220;berholt<br>Zug</th>
                <th class="col-cross">&#220;berholt v.<br>Zug</th>
                <th class="col-zlm">ZLM<br>durch</th>
                @if($hasStopColumn ?? false)
                    <th class="col-key">{!! $stopColumnHeader ?? '' !!}</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $row)
                @php
                    $isDurchfahrt  = $row['stop_type_code'] === 'D';
                    $isBedarfshalt = $row['stop_type_code'] === 'Bds';

                    $ankunftDisplay = match(true) {
                        $isDurchfahrt  => '+',
                        $isBedarfshalt => 'X',
                        default        => $row['ankunft'],
                    };

                    // Row classes: La highlight | speed-change border | crossing/overtaking
                    $classes = [];
                    if ($row['is_la']) {
                        $classes[] = 'la-row';
                        $classes[] = $row['la_is_signaled'] ? 'la-signaled' : 'la-immediate';
                        if ($row['la_is_end']) { $classes[] = 'la-end'; }
                    } else {
                        if ($row['speed_changed']) {
                            $classes[] = $row['is_immediate'] ? 'speed-change-immediate' : 'speed-change-after';
                        }
                        if ($row['is_stop']) {
                            if (!empty($row['kreuzung'])) {
                                $classes[] = 'has-crossing';
                            } elseif (!empty($row['ueberholt']) || !empty($row['wird_ueberholt'])) {
                                $classes[] = 'has-overtaking';
                            }
                        }
                    }
                @endphp
                <tr class="{{ implode(' ', $classes) }}">
                    <td class="col-km">{{ $row['km'] }}</td>
                    <td class="col-speed">
                        @if($row['is_la'] && $row['vzg_speed'] !== '')
                            <span class="la-val">{{ $row['vzg_speed'] }}</span>
                        @else
                            {{ $row['vzg_speed'] }}
                        @endif
                    </td>
                    <td class="col-bs">
                        @if($row['code'])
                            <span style="color:#555;font-size:11pt;">{{ $row['code'] }}</span>&#160;
                        @endif
                        @if($row['is_operational_point'])
                            <strong>{{ $row['betriebsstelle'] }}</strong>
                        @elseif(!$row['is_tunnel_end'] && !$row['is_gradient_end'])
                            {{ $row['betriebsstelle'] }}
                        @endif
                    </td>
                    <td class="col-tunnel">
                        @if($row['tunnel_display'] === 'start')
                            @php $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 14 14"><path d="M2,0 C2,6 12,6 12,0" fill="none" stroke="#000" stroke-width="1"/><line x1="7" y1="4" x2="7" y2="14" stroke="#000" stroke-width="1"/></svg>'; @endphp
                            <img src="data:image/svg+xml;base64,{{ base64_encode($svg) }}" width="14" height="14"/>
                        @elseif($row['tunnel_display'] === 'end')
                            @php $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 14 14"><line x1="7" y1="0" x2="7" y2="10" stroke="#000" stroke-width="1"/><path d="M2,14 C2,8 12,8 12,14" fill="none" stroke="#000" stroke-width="1"/></svg>'; @endphp
                            <img src="data:image/svg+xml;base64,{{ base64_encode($svg) }}" width="14" height="14"/>
                        @elseif($row['tunnel_display'] === 'middle')
                            @php $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 14 14"><line x1="7" y1="0" x2="7" y2="14" stroke="#000" stroke-width="1"/></svg>'; @endphp
                            <img src="data:image/svg+xml;base64,{{ base64_encode($svg) }}" width="14" height="14"/>
                        @endif
                    </td>
                    <td class="col-grad">
                        @if($row['zigzag_count'] === 1)
                            @php $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="8" height="14" viewBox="0 0 8 14"><polyline points="1,0 7,3.5 1,7 7,10.5 1,14" fill="none" stroke="#000" stroke-width="1"/></svg>'; @endphp
                            <img src="data:image/svg+xml;base64,{{ base64_encode($svg) }}" width="8" height="14"/>
                        @elseif($row['zigzag_count'] >= 2)
                            @php $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="14" viewBox="0 0 18 14"><polyline points="1,0 7,3.5 1,7 7,10.5 1,14" fill="none" stroke="#000" stroke-width="1"/><polyline points="11,0 17,3.5 11,7 17,10.5 11,14" fill="none" stroke="#000" stroke-width="1"/></svg>'; @endphp
                            <img src="data:image/svg+xml;base64,{{ base64_encode($svg) }}" width="18" height="14"/>
                        @endif
                    </td>
                    <td class="col-lage">{{ $row['lage_km'] }}</td>
                    <td class="col-gleis">{{ $row['gleis'] }}</td>
                    <td class="col-trap">{{ $row['vor_trapeztafel'] }}</td>
                    <td class="col-time">{{ $ankunftDisplay }}</td>
                    <td class="col-time">{{ $row['abfahrt'] }}</td>
                    <td class="col-cross">{{ $row['kreuzung'] }}</td>
                    <td class="col-cross">{{ $row['ueberholt'] }}</td>
                    <td class="col-cross">{{ $row['wird_ueberholt'] }}</td>
                    <td class="col-zlm">{{ $row['zlm_durch'] }}</td>
                    @if($hasStopColumn ?? false)
                        <td class="col-key">{{ $row['stop_extra'] }}</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="legend">
        &#9472;&#9472; = Geschw. nach passieren &nbsp;&nbsp;
        - - - = Geschw. sofort &nbsp;&nbsp;
        + = Durchfahrt &nbsp;&nbsp;
        X = Bedarfshalt &nbsp;&nbsp;
        &#9660; = H&#228;lt vor Trapeztafel &nbsp;&nbsp;
        <span style="color:#c00000;">&#11835;&#11835; La = Langsamfahrstelle / Besonderheit (rot)</span>
    </div>

    @if($trainPath->notes)
        <div style="margin-top: 4pt; font-size: 11pt; color: #444; border: 0.5px solid #000; padding: 3px;">
            <strong>Notizen:</strong> {{ $trainPath->notes }}
        </div>
    @endif

    <div class="footer">
        Buchfahrplan f&#252;r internen Gebrauch &nbsp;&#183;&nbsp; RailSky &nbsp;&#183;&nbsp; {{ now()->format('d.m.Y') }}
    </div>

    <div class="page-footer">
        <div class="pf-left">Zug {{ $trainPath->train_number }} &nbsp;&#183;&nbsp; Verkehrstage: {{ $operatingDates ?: '–' }}</div>
        <div class="pf-right"></div>
    </div>

</body>
</html>
