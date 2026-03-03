<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<style>
    @page { size: A3 landscape; margin: 10mm; }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #333; background: #fff; }
    h2 { font-size: 13px; margin-bottom: 2px; }
    .subtitle { font-size: 10px; color: #666; margin-bottom: 6px; }
    .diagram-wrap { width: 100%; overflow: hidden; }
</style>
</head>
<body>
@php
    $stations  = $stations  ?? [];
    $trains    = $trains    ?? [];
    $conflicts = $conflicts ?? [];
    $meta      = $meta      ?? [];

    $minKm      = (float) ($meta['min_km']            ?? 0);
    $maxKm      = (float) ($meta['max_km']            ?? 1);
    $kmRange    = max((float) ($meta['km_range']       ?? 1), 0.001);
    $startMin   = (int)   ($meta['start_min']          ?? 0);
    $endMin     = (int)   ($meta['end_min']            ?? 1440);
    $dayStart   = (int)   ($meta['day_start_minutes']  ?? 240);

    // Canvas dimensions (px at 96 dpi, fits A3 landscape ≈ 391mm × 277mm → ~1488 × 1054px;
    // use 1150 × 760 for comfortable margins)
    $W = 1150;
    $H = 760;

    // Left margin for time labels, right padding, top margin for station names, bottom padding
    $marginLeft   = 50;
    $marginRight  = 10;
    $marginTop    = 80;  // space for rotated station names
    $marginBottom = 20;

    $plotW = $W - $marginLeft - $marginRight;
    $plotH = $H - $marginTop  - $marginBottom;

    $timeRange = max($endMin - $startMin, 1);

    // Convert km → SVG x coordinate
    $kmToX = fn(float $km): float => $marginLeft + ($km - $minKm) / $kmRange * $plotW;

    // Convert time-offset-minutes (from 04:00) → SVG y coordinate
    $minToY = fn(int $m): float => $marginTop + ($m - $startMin) / $timeRange * $plotH;

    // Format minutes-offset back to clock time string (04:00 + offset)
    $fmtMin = function(int $m) use ($dayStart): string {
        $total = ($dayStart + $m) % (24 * 60);
        return sprintf('%02d:%02d', intdiv($total, 60), $total % 60);
    };
@endphp

<h2>Bildfahrplan &mdash; {{ $line->name ?? '' }}</h2>
<div class="subtitle">Verkehrstag: {{ \Carbon\Carbon::parse($date)->translatedFormat('l, d.m.Y') }} &nbsp;|&nbsp; {{ count($trains) }} Zug/Züge</div>

<div class="diagram-wrap">
<svg xmlns="http://www.w3.org/2000/svg" width="{{ $W }}" height="{{ $H }}" viewBox="0 0 {{ $W }} {{ $H }}">

    {{-- Background --}}
    <rect x="0" y="0" width="{{ $W }}" height="{{ $H }}" fill="#fff"/>
    <rect x="{{ $marginLeft }}" y="{{ $marginTop }}" width="{{ $plotW }}" height="{{ $plotH }}" fill="#fafafa" stroke="#ccc" stroke-width="0.5"/>

    {{-- Hour grid lines (no transform on text — DomPDF limitation) --}}
    @for($hoff = 0; $hoff <= $timeRange; $hoff += 60)
        @php $gy = round($minToY($hoff), 2); @endphp
        <line x1="{{ $marginLeft }}" y1="{{ $gy }}" x2="{{ $marginLeft + $plotW }}" y2="{{ $gy }}"
              stroke="#6666aa" stroke-width="1"/>
        <text x="{{ $marginLeft - 3 }}" y="{{ $gy + 3 }}" font-size="8" fill="#333333">{{ $fmtMin($hoff) }}</text>
    @endfor

    {{-- 30-minute sub-lines --}}
    @for($hoff = 30; $hoff < $timeRange; $hoff += 60)
        @php $gy = round($minToY($hoff), 2); @endphp
        <line x1="{{ $marginLeft }}" y1="{{ $gy }}" x2="{{ $marginLeft + $plotW }}" y2="{{ $gy }}"
              stroke="#aaaacc" stroke-width="0.5"/>
    @endfor

    {{-- Station vertical lines + labels (no transform — horizontal code + km below) --}}
    @foreach($stations as $st)
        @php
            $sx   = round($kmToX((float)$st['km']), 2);
            $code = mb_substr($st['code'] ?: $st['name'], 0, 5);
            $km   = number_format((float)$st['km'], 1, ',', '.');
        @endphp
        <line x1="{{ $sx }}" y1="{{ $marginTop }}" x2="{{ $sx }}" y2="{{ $marginTop + $plotH }}"
              stroke="#4455aa" stroke-width="1"/>
        {{-- Station code above plot --}}
        <text x="{{ $sx - (mb_strlen($code) * 2) }}" y="{{ $marginTop - 12 }}"
              font-size="8" fill="#333333">{{ $code }}</text>
        {{-- km below plot --}}
        <text x="{{ $sx - (mb_strlen($km) * 1.8) }}" y="{{ $marginTop + $plotH + 12 }}"
              font-size="7" fill="#888888">{{ $km }}</text>
    @endforeach

    {{-- Conflict regions (fill-opacity instead of rgba) --}}
    @foreach($conflicts as $cf)
        @php
            $cx1 = round($kmToX((float)$cf['section_km_min']), 2);
            $cx2 = round($kmToX((float)$cf['section_km_max']), 2);
            $cy1 = round($minToY((int)$cf['time_min']), 2);
            $cy2 = round($minToY((int)$cf['time_max']), 2);
        @endphp
        <rect x="{{ min($cx1,$cx2) }}" y="{{ min($cy1,$cy2) }}"
              width="{{ max(abs($cx2-$cx1), 3) }}" height="{{ max(abs($cy2-$cy1), 3) }}"
              fill="#ef4444" fill-opacity="0.18" stroke="#ef4444" stroke-width="0.5"/>
    @endforeach

    {{-- Train lines (no stroke-dasharray="none" — only set when dashed) --}}
    @foreach($trains as $train)
        @php $color = $train['color'] ?? '#3355aa'; @endphp
        @foreach($train['segments'] as $seg)
            @php
                $x1 = round($kmToX((float)$seg['x1_km']), 2);
                $y1 = round($minToY((int)$seg['y1_min']), 2);
                $x2 = round($kmToX((float)$seg['x2_km']), 2);
                $y2 = round($minToY((int)$seg['y2_min']), 2);
                $isDwell = ($seg['type'] ?? 'travel') === 'dwell';
            @endphp
            @if($isDwell)
                <line x1="{{ $x1 }}" y1="{{ $y1 }}" x2="{{ $x2 }}" y2="{{ $y2 }}"
                      stroke="{{ $color }}" stroke-width="2" stroke-dasharray="3,2"/>
            @else
                <line x1="{{ $x1 }}" y1="{{ $y1 }}" x2="{{ $x2 }}" y2="{{ $y2 }}"
                      stroke="{{ $color }}" stroke-width="1.5"/>
            @endif
        @endforeach

        {{-- Train number label near first segment midpoint --}}
        @if(!empty($train['segments']))
            @php
                $s0 = $train['segments'][0];
                $lx = round(($kmToX((float)$s0['x1_km']) + $kmToX((float)$s0['x2_km'])) / 2, 2);
                $ly = round(($minToY((int)$s0['y1_min']) + $minToY((int)$s0['y2_min'])) / 2 - 3, 2);
            @endphp
            <text x="{{ $lx }}" y="{{ $ly }}" font-size="7" fill="{{ $color }}" font-weight="bold">{{ $train['number'] }}</text>
        @endif
    @endforeach

    {{-- Axes labels --}}
    <text x="2" y="{{ $marginTop - 2 }}" font-size="8" fill="#555555">Zeit</text>
    <text x="{{ $marginLeft + $plotW - 10 }}" y="{{ $marginTop + $plotH + 20 }}" font-size="8" fill="#555555">km</text>

</svg>
</div>

@if(count($trains) === 0)
    <p style="color:#999;font-size:11px;margin-top:10px;">Keine Trassen für diesen Verkehrstag gefunden.</p>
@endif

</body>
</html>
