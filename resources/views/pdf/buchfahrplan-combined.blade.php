<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        @page { size: A3 portrait; margin: 18mm 16mm 20mm 16mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11pt; color: #000; margin: 0; padding: 0; }

        .page { page-break-after: always; }
        .page:last-child { page-break-after: avoid; }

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
        tr.speed-change-after .col-speed { border-top: 2px solid #000; }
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
            text-align: right;
        }
        .page-footer:after { content: "Seite " counter(page); }

        /* ── Overview page ───────────────────────────────────── */
        .ov-heading { font-size: 18pt; font-weight: bold; margin-bottom: 8pt; border-bottom: 2pt solid #000; padding-bottom: 3pt; }
        .ov-date    { font-size: 12pt; font-weight: bold; margin: 10pt 0 3pt 0; background: #eee; padding: 2pt 4pt; }
        .ov-table   { width: 100%; border-collapse: collapse; font-size: 11pt; margin-bottom: 6pt; }
        .ov-table th { border: 1px solid #000; padding: 2px 4px; background: #f5f5f5; font-size: 9pt; text-align: left; }
        .ov-table td { border: 1px solid #000; padding: 2px 4px; vertical-align: middle; }
        .ov-table td.ov-num { font-weight: bold; text-align: center; width: 10%; }
        .ov-table td.ov-time { font-family: DejaVu Sans Mono, monospace; text-align: center; width: 8%; }
        .ov-link    { color: #1a56db; text-decoration: underline; }

        /* ── Fahrdienstleiter (Fdl) page ──────────────────────── */
        .fdl-table    { width: 100%; border-collapse: collapse; font-size: 10pt; margin-bottom: 6pt; }
        .fdl-table th { border: 1px solid #000; padding: 2px 4px; background: #f5f5f5; font-size: 9pt; text-align: left; }
        .fdl-table td { border: 1px solid #000; padding: 2px 4px; vertical-align: middle; }
        .fdl-table tbody tr:nth-child(even) td { background-color: #f5f6f8; }
        .fdl-time     { font-family: DejaVu Sans Mono, monospace; text-align: center; width: 6%; }
        .fdl-num      { font-weight: bold; text-align: center; width: 6%; }
        .fdl-gleis    { text-align: center; width: 5%; }

        /* ── Bildfahrplan (inline SVG page) ──────────────────── */
        .bf-page { page-break-after: always; }
        .bf-page h2 { font-size: 13pt; font-weight: bold; margin: 0 0 3pt; }
        .bf-subtitle { font-size: 9pt; color: #555; margin: 0 0 5pt; }
    </style>
</head>
<body>

<div class="page-footer"></div>

{{-- ════ BILDFAHRPLAN PAGE (optional — prepended when diagramData is set) ════ --}}
@php
    $diagramData = $diagramData ?? null;
    $bf = $diagramData;
@endphp

@if($bf && !empty($bf['stations']))
@php
    $bfStations  = $bf['stations']  ?? [];
    $bfTrains    = $bf['trains']    ?? [];
    $bfConflicts = $bf['conflicts'] ?? [];
    $bfMeta      = $bf['meta']      ?? [];

    $bfMinKm   = (float) ($bfMeta['min_km']           ?? 0);
    $bfMaxKm   = (float) ($bfMeta['max_km']           ?? 1);
    $bfKmRange = max((float) ($bfMeta['km_range']      ?? 1), 0.001);
    $bfStart   = (int)   ($bfMeta['start_min']         ?? 0);
    $bfEnd     = (int)   ($bfMeta['end_min']           ?? 1440);
    $bfDayStart= (int)   ($bfMeta['day_start_minutes'] ?? 240);

    // Portrait A3 — station names above diagram, horizontal (no SVG transform)
    $bfW  = 750;
    $bfML = 44;   // left: time labels
    $bfMR = 8;
    $bfMT = 25;   // top: space for station code + km line above the plot
    $bfMB = 12;   // bottom: minimal

    $bfPW      = $bfW - $bfML - $bfMR;
    $bfTimeRng = max($bfEnd - $bfStart, 1);

    // Plot height: fill remaining page space (title ~20pt, SVG below)
    $bfPH = 500;
    $bfH  = $bfMT + $bfPH + $bfMB;

    $bfKmToX  = fn(float $km): float => $bfML + ($km - $bfMinKm) / $bfKmRange * $bfPW;
    $bfMinToY = fn(int $m): float    => $bfMT + ($m - $bfStart)  / $bfTimeRng * $bfPH;
    $bfFmtMin = function(int $m) use ($bfDayStart): string {
        $t = ($bfDayStart + $m) % (24 * 60);
        return sprintf('%02d:%02d', intdiv($t, 60), $t % 60);
    };
@endphp
<div class="bf-page">
    {{-- Header --}}
    <div style="border-bottom:1.5pt solid #000;padding-bottom:3pt;margin-bottom:4pt;display:table;width:100%;">
        <div style="display:table-cell;vertical-align:top;">
            <span style="font-size:13pt;font-weight:bold;">Bildfahrplan</span>
        </div>
        <div style="display:table-cell;vertical-align:top;text-align:right;font-size:9pt;color:#555;">
            {{ isset($bf['date']) ? \Carbon\Carbon::parse($bf['date'])->translatedFormat('l, d.m.Y') : '' }}
            &nbsp;|&nbsp; {{ count($bfTrains) }} Zug/Z&#252;ge
        </div>
    </div>

    {{-- SVG diagram — no transform attributes on any element (DomPDF php-svg-lib limitation) --}}
    <svg xmlns="http://www.w3.org/2000/svg"
         width="{{ $bfW }}" height="{{ $bfH }}"
         viewBox="0 0 {{ $bfW }} {{ $bfH }}">

        {{-- White background --}}
        <rect x="0" y="0" width="{{ $bfW }}" height="{{ $bfH }}" fill="#ffffff"/>

        {{-- Plot area background --}}
        <rect x="{{ $bfML }}" y="{{ $bfMT }}"
              width="{{ $bfPW }}" height="{{ $bfPH }}"
              fill="#f9f9fc" stroke="#cccccc" stroke-width="0.5"/>

        {{-- Hour grid lines + time labels --}}
        @for($hoff = 0; $hoff <= $bfTimeRng; $hoff += 60)
            @php $gy = round($bfMinToY($hoff), 2); @endphp
            <line x1="{{ $bfML }}" y1="{{ $gy }}"
                  x2="{{ $bfML + $bfPW }}" y2="{{ $gy }}"
                  stroke="#6666aa" stroke-width="1"/>
            <text x="{{ $bfML - 2 }}" y="{{ $gy + 3 }}"
                  font-size="7" fill="#333333">{{ $bfFmtMin($hoff) }}</text>
        @endfor

        {{-- 30-minute sub-lines --}}
        @for($hoff = 30; $hoff < $bfTimeRng; $hoff += 60)
            @php $gy = round($bfMinToY($hoff), 2); @endphp
            <line x1="{{ $bfML }}" y1="{{ $gy }}"
                  x2="{{ $bfML + $bfPW }}" y2="{{ $gy }}"
                  stroke="#aaaacc" stroke-width="0.5"/>
        @endfor

        {{-- Station vertical lines + labels above the plot (no transform — horizontal short code) --}}
        @foreach($bfStations as $st)
            @php
                $sx   = round($bfKmToX((float)$st['km']), 2);
                $code = mb_substr($st['code'] ?: $st['name'], 0, 5);
                $km   = number_format((float)$st['km'], 1, ',', '.');
            @endphp
            <line x1="{{ $sx }}" y1="{{ $bfMT }}"
                  x2="{{ $sx }}" y2="{{ $bfMT + $bfPH }}"
                  stroke="#4455aa" stroke-width="1"/>
            {{-- Station code: centered above the line (top row) --}}
            <text x="{{ $sx - (mb_strlen($code) * 1.8) }}" y="{{ $bfMT - 13 }}"
                  font-size="6" fill="#333333">{{ $code }}</text>
            {{-- km value: below the code (second row) --}}
            <text x="{{ $sx - (mb_strlen($km) * 1.5) }}" y="{{ $bfMT - 3 }}"
                  font-size="5" fill="#999999">{{ $km }}</text>
        @endforeach

        {{-- Conflict regions (fill-opacity instead of 8-digit hex) --}}
        @foreach($bfConflicts as $cf)
            @php
                $cx1 = round($bfKmToX((float)$cf['section_km_min']), 2);
                $cx2 = round($bfKmToX((float)$cf['section_km_max']), 2);
                $cy1 = round($bfMinToY((int)$cf['time_min']), 2);
                $cy2 = round($bfMinToY((int)$cf['time_max']), 2);
                $crx = min($cx1, $cx2); $crw = max(abs($cx2 - $cx1), 3);
                $cry = min($cy1, $cy2); $crh = max(abs($cy2 - $cy1), 3);
            @endphp
            <rect x="{{ $crx }}" y="{{ $cry }}" width="{{ $crw }}" height="{{ $crh }}"
                  fill="#ef4444" fill-opacity="0.18" stroke="#ef4444" stroke-width="0.5"/>
        @endforeach

        {{-- Train segments --}}
        @foreach($bfTrains as $train)
            @php $color = $train['color'] ?? '#3355aa'; @endphp
            @foreach($train['segments'] as $seg)
                @php
                    $x1 = round($bfKmToX((float)$seg['x1_km']), 2);
                    $y1 = round($bfMinToY((int)$seg['y1_min']), 2);
                    $x2 = round($bfKmToX((float)$seg['x2_km']), 2);
                    $y2 = round($bfMinToY((int)$seg['y2_min']), 2);
                    $isDwell = ($seg['type'] ?? 'travel') === 'dwell';
                @endphp
                @if($isDwell)
                    <line x1="{{ $x1 }}" y1="{{ $y1 }}" x2="{{ $x2 }}" y2="{{ $y2 }}"
                          stroke="{{ $color }}" stroke-width="1.8" stroke-dasharray="2,2"/>
                @else
                    <line x1="{{ $x1 }}" y1="{{ $y1 }}" x2="{{ $x2 }}" y2="{{ $y2 }}"
                          stroke="{{ $color }}" stroke-width="1.5"/>
                @endif
            @endforeach

            {{-- Train number near midpoint of first travel segment --}}
            @php
                $firstTravel = collect($train['segments'])->firstWhere('type', 'travel');
            @endphp
            @if($firstTravel)
                @php
                    $lx = round(($bfKmToX((float)$firstTravel['x1_km']) + $bfKmToX((float)$firstTravel['x2_km'])) / 2, 2);
                    $ly = round(($bfMinToY((int)$firstTravel['y1_min']) + $bfMinToY((int)$firstTravel['y2_min'])) / 2 - 2, 2);
                @endphp
                <text x="{{ $lx }}" y="{{ $ly }}" font-size="6" fill="{{ $color }}">{{ $train['number'] }}</text>
            @endif
        @endforeach

        {{-- Plot border --}}
        <rect x="{{ $bfML }}" y="{{ $bfMT }}"
              width="{{ $bfPW }}" height="{{ $bfPH }}"
              fill="none" stroke="#000000" stroke-width="0.8"/>

        {{-- Y-axis label: "Zeit" top-left --}}
        <text x="{{ $bfML - 2 }}" y="{{ $bfMT - 2 }}" font-size="7" fill="#555555">Zeit</text>

    </svg>

    @if(empty($bfTrains))
        <p style="color:#999;font-size:9pt;margin-top:6pt;">Keine Trassen f&#252;r diesen Verkehrstag gefunden.</p>
    @endif

    {{-- Legend --}}
    @if(!empty($bfTrains))
    <div style="margin-top:4pt;font-size:7.5pt;color:#555;">
        @foreach(collect($bfTrains)->unique('color')->take(10) as $t)
            <span style="display:inline-block;margin-right:8pt;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="8">
                    <line x1="0" y1="4" x2="16" y2="4" stroke="{{ $t['color'] }}" stroke-width="1.5"/>
                </svg>
                {{ $t['number'] }}{{ $t['evu'] ? ' (' . $t['evu'] . ')' : '' }}
            </span>
        @endforeach
        @if(!empty($bfConflicts))
            <span style="display:inline-block;margin-left:10pt;color:#c00000;">
                &#9632; Kreuzungskonflikt (eingleisig)
            </span>
        @endif
    </div>
    @endif
</div>
@endif

@if(!empty($overviewByDate))
<div class="page" id="overview">

    <div class="ov-heading">&#220;bersicht</div>

    @if($order)
    <table style="width:100%;border:none;margin-bottom:10pt;font-size:11pt;">
        <tr>
            <td style="border:none;width:20%;color:#555;padding:1pt 4pt 1pt 0;">Bestellung:</td>
            <td style="border:none;font-weight:bold;padding:1pt 4pt;">
                {{ $order->order_number }}
                @if($order->title) &nbsp;&#183;&nbsp; {{ $order->title }} @endif
            </td>
        </tr>
        @if($order->railwayOperator)
        <tr>
            <td style="border:none;color:#555;padding:1pt 4pt 1pt 0;">Kunde (EVU):</td>
            <td style="border:none;font-weight:bold;padding:1pt 4pt;">{{ $order->railwayOperator->name }}</td>
        </tr>
        @endif
    </table>
    @endif

    @foreach($overviewByDate as $date => $trains)
        <div class="ov-date">{{ \Carbon\Carbon::parse($date)->translatedFormat('l, d. F Y') }}</div>
        <table class="ov-table">
            <thead>
                <tr>
                    <th style="width:10%;">Zug</th>
                    <th style="width:28%;">Start</th>
                    <th style="width:28%;">Ziel</th>
                    <th style="width:12%;">Abfahrt</th>
                    <th style="width:12%;">Ankunft</th>
                </tr>
            </thead>
            <tbody>
                @foreach($trains as $train)
                <tr>
                    <td class="ov-num">
                        <a href="#train_{{ $train['train_id'] }}" class="ov-link">{{ $train['train_number'] }}</a>
                    </td>
                    <td>{{ $train['start'] }}</td>
                    <td>{{ $train['ziel'] }}</td>
                    <td class="ov-time">{{ $train['abfahrt'] }}</td>
                    <td class="ov-time">{{ $train['ankunft'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    <div class="footer" style="margin-top:auto;">
        Buchfahrplan &nbsp;&#183;&nbsp; &#220;bersicht &nbsp;&#183;&nbsp; RailSky &nbsp;&#183;&nbsp; {{ now()->format('d.m.Y') }}
    </div>

</div>
@endif

@if($showFdlTable ?? false)
<div class="page" id="fdl_table">

    <div class="ov-heading">Fahrdienstleiter-&#220;bersicht</div>

    @if(empty($fdlEvents))
        <p style="color:#555;">Keine handlungsrelevanten Ereignisse (Zuglaufmeldung, Schl&#252;sselumlauf,
        Kreuzung/&#220;berholung oder Zugmeldung an einen Nachbar-Fdl) f&#252;r diesen Tag gefunden.</p>
    @else
    @php $showKeyRotation = collect($fdlEvents)->contains(fn ($e) => ($e['schluesselumlauf'] ?? '') !== ''); @endphp
    <table class="fdl-table">
        <thead>
            <tr>
                <th class="fdl-time">Ank.</th>
                <th class="fdl-time">Abf.</th>
                <th class="fdl-num">Zug</th>
                <th>Betriebsstelle</th>
                <th class="fdl-gleis">Gleis</th>
                <th>Zuglaufmeldung</th>
                @if($showKeyRotation)<th>Schl&#252;sselumlauf</th>@endif
                <th>Kreuzung/&#220;berholung</th>
                <th>Zugmeldung Nachbar-Fdl</th>
                <th>Bemerkung</th>
            </tr>
        </thead>
        <tbody>
            @foreach($fdlEvents as $ev)
            <tr>
                <td class="fdl-time">{{ $ev['ankunft'] }}</td>
                <td class="fdl-time">{{ $ev['abfahrt'] }}</td>
                <td class="fdl-num">{{ $ev['train_number'] }}</td>
                <td>{{ $ev['betriebsstelle'] }}</td>
                <td class="fdl-gleis">{{ $ev['gleis'] }}</td>
                <td>{{ $ev['zlm'] }}</td>
                @if($showKeyRotation)<td>{{ $ev['schluesselumlauf'] }}</td>@endif
                <td>{{ $ev['kreuzung'] }}</td>
                <td>{{ $ev['zugmeldung_nachbar'] }}</td>
                <td>{{ $ev['bemerkung'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <div class="footer" style="margin-top:auto;">
        Buchfahrplan &nbsp;&#183;&nbsp; Fahrdienstleiter-&#220;bersicht &nbsp;&#183;&nbsp; RailSky &nbsp;&#183;&nbsp; {{ now()->format('d.m.Y') }}
    </div>

</div>
@endif

@foreach($pages as $page)
<div class="page" id="train_{{ $page['trainPath']->id }}">

    <div class="header">
        <div class="header-left">
            <div class="title">Buchfahrplan · Zug {{ $page['trainPath']->train_number }}</div>
            <div class="subtitle">
                {{ $page['trainPath']->line?->name ?? '–' }}
                &nbsp;·&nbsp;
                {{ \App\Models\InfTrainPath::getTrainTypeOptions()[$page['trainPath']->train_type] ?? $page['trainPath']->train_type }}
                @if($page['trainPath']->vehicle_type)
                    &nbsp;·&nbsp; {{ $page['trainPath']->vehicle_type }}
                @endif
            </div>
            <div class="subtitle" style="margin-top: 2pt;">
                Verkehrstage: {{ $page['operatingDates'] ?: '–' }}
            </div>
        </div>
        <div class="header-right">
            @if($page['trainPath']->railwayOperator)
                <div><strong>EVU:</strong> {{ $page['trainPath']->railwayOperator->name }}</div>
            @endif
            @if($page['trainPath']->max_speed_kmh)
                <div><strong>vmax:</strong> {{ $page['trainPath']->max_speed_kmh }} km/h</div>
            @endif
            @if($page['trainPath']->train_length_m)
                <div><strong>L&#228;nge:</strong> {{ $page['trainPath']->train_length_m }} m</div>
            @endif
            <div style="margin-top: 4pt; font-size: 11pt; color: #777;">
                Erstellt: {{ now()->format('d.m.Y H:i') }}
                &nbsp;·&nbsp; Status: {{ ucfirst($page['trainPath']->status) }}
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th colspan="{{ ($hasStopColumn ?? false) ? 15 : 14 }}" style="text-align:left; font-weight:normal; font-size:9pt; color:#555; background:#fff; border-left:none; border-right:none; padding:2px 3px;">
                    Zug {{ $page['trainPath']->train_number }} &nbsp;&#183;&nbsp; Verkehrstage: {{ $page['operatingDates'] ?: '–' }}
                </th>
            </tr>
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
            @foreach($page['rows'] as $row)
                @php
                    $isDurchfahrt  = $row['stop_type_code'] === 'D';
                    $isBedarfshalt = $row['stop_type_code'] === 'Bds';

                    $ankunftDisplay = match(true) {
                        $isDurchfahrt  => '+',
                        $isBedarfshalt => 'X',
                        default        => $row['ankunft'],
                    };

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

    @if($page['trainPath']->notes)
        <div style="margin-top: 4pt; font-size: 11pt; color: #444; border: 0.5px solid #000; padding: 3px;">
            <strong>Notizen:</strong> {{ $page['trainPath']->notes }}
        </div>
    @endif

    <div class="footer">
        Buchfahrplan &nbsp;&#183;&nbsp; Zug {{ $page['trainPath']->train_number }}
        &nbsp;&#183;&nbsp; Verkehrstage: {{ $page['operatingDates'] ?: '–' }}
        &nbsp;&#183;&nbsp; RailSky &nbsp;&#183;&nbsp; {{ now()->format('d.m.Y') }}
        @if(!empty($overviewByDate))
            &nbsp;&#183;&nbsp;
            <a href="#overview" style="color:#1a56db;text-decoration:underline;font-size:9pt;">&#8593; Zur &#220;bersicht</a>
        @endif
    </div>

</div>
@endforeach

</body>
</html>
