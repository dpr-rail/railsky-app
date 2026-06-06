<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { padding: 12mm 12mm 15mm 12mm; font-family: DejaVu Sans, sans-serif; font-size: 8pt; color: #111; }

h1 { font-size: 13pt; margin-bottom: 1mm; }
h2 { font-size: 10pt; margin: 5mm 0 2mm 0; border-bottom: 1.5px solid #374151; padding-bottom: 1mm; }
h3 { font-size: 9pt; margin: 3mm 0 1mm 0; color: #1E3A8A; }

.meta { font-size: 7.5pt; color: #555; margin-bottom: 4mm; }
.meta span { margin-right: 8mm; }

/* Statistics bar */
.stats { display: flex; margin-bottom: 5mm; }
.stat-box {
    flex: 1; border: 1px solid #d1d5db; border-radius: 3px;
    padding: 2mm 3mm; margin-right: 3mm; text-align: center;
}
.stat-box:last-child { margin-right: 0; }
.stat-num { font-size: 16pt; font-weight: bold; color: #1E3A8A; display: block; }
.stat-label { font-size: 7pt; color: #555; }
.stat-box.critical .stat-num { color: #dc2626; }
.stat-box.warning  .stat-num { color: #d97706; }
.stat-box.info     .stat-num { color: #2563eb; }

/* Recommendation cards */
.group-header {
    background: #1E3A8A; color: white;
    padding: 2mm 3mm; font-size: 9pt; font-weight: bold;
    border-radius: 2px 2px 0 0; margin-top: 4mm;
}
.rec-card {
    border: 1px solid #d1d5db;
    border-left-width: 4px;
    padding: 2.5mm 3mm;
    margin-bottom: 2mm;
    page-break-inside: avoid;
}
.rec-card.critical { border-left-color: #ef4444; background: #fef2f2; }
.rec-card.warning  { border-left-color: #f59e0b; background: #fffbeb; }
.rec-card.info     { border-left-color: #3b82f6; background: #eff6ff; }

.rec-header { font-weight: bold; font-size: 8.5pt; margin-bottom: 1mm; }
.rec-reg { font-size: 7pt; color: #555; margin-bottom: 1.5mm; }
.rec-dir { font-size: 7pt; background: #374151; color: white; padding: 0.5mm 2mm; border-radius: 2px; }
.rec-text { font-size: 7.5pt; margin-bottom: 1mm; }
.rec-action { font-size: 7.5pt; color: #374151; font-style: italic; margin-bottom: 1mm; }
.rec-data { font-size: 7pt; color: #555; }
.rec-data span { margin-right: 5mm; }

/* BÜ table */
table { width: 100%; border-collapse: collapse; margin-top: 2mm; font-size: 7pt; }
th {
    background: #1E3A8A; color: white;
    padding: 1.5mm 2mm; text-align: center;
    border: 1px solid #93C5FD; font-size: 7pt;
}
td { padding: 1.5mm 2mm; border: 1px solid #d1d5db; vertical-align: middle; }
tr:nth-child(even) td { background: #f9fafb; }
.td-ok       { background: #d1fae5; text-align: center; }
.td-info     { background: #dbeafe; text-align: center; }
.td-warning  { background: #fef3c7; text-align: center; }
.td-critical { background: #fee2e2; text-align: center; }
.text-center { text-align: center; }

.no-issues { color: #6b7280; font-style: italic; padding: 3mm; }

footer { position: fixed; bottom: 8mm; left: 12mm; right: 12mm; font-size: 6.5pt; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 1.5mm; text-align: center; }
</style>
</head>
<body>

<h1>BÜ-Streckenoptimierung nach BÜV NE Anlage 6</h1>
<div class="meta">
    <span><strong>Strecke:</strong> {{ $line->name }} ({{ $line->line_number ?? '–' }})</span>
    <span><strong>Gruppenradius:</strong> {{ $radiusM }} m</span>
    <span><strong>Erstellt:</strong> {{ $date }}</span>
</div>

{{-- Statistics --}}
<h2>Zusammenfassung</h2>
@php
    $stats = $result['statistics'];
@endphp
<div class="stats">
    <div class="stat-box">
        <span class="stat-num">{{ $stats['total_crossings'] }}</span>
        <span class="stat-label">Bahnübergänge</span>
    </div>
    <div class="stat-box">
        <span class="stat-num">{{ $stats['groups_with_issues'] }}</span>
        <span class="stat-label">Gruppen mit Empfehlungen</span>
    </div>
    <div class="stat-box critical">
        <span class="stat-num">{{ $stats['critical'] }}</span>
        <span class="stat-label">Kritische Befunde</span>
    </div>
    <div class="stat-box warning">
        <span class="stat-num">{{ $stats['warnings'] }}</span>
        <span class="stat-label">Warnungen</span>
    </div>
    <div class="stat-box info">
        <span class="stat-num">{{ $stats['info'] }}</span>
        <span class="stat-label">Hinweise</span>
    </div>
</div>

{{-- Recommendations by group --}}
<h2>Handlungsempfehlungen</h2>

@if(empty($result['groups']))
    <div class="no-issues">Keine Gruppenkonstellationen auf der Strecke erkannt.</div>
@else
    @php
        $hasAny = collect($result['groups'])->contains(fn($g) => !empty($g['recommendations']));
    @endphp

    @if(!$hasAny)
        <div class="no-issues">Keine Empfehlungen nach BÜV NE Anlage 6 erforderlich.</div>
    @else
        @foreach($result['groups'] as $group)
            @if(!empty($group['recommendations']))
                <div class="group-header">
                    Gruppe: {{ collect($group['crossings'])->map(fn($b) => 'BÜ ' . $b->bu_number)->implode(' + ') }}
                    &nbsp;–&nbsp; {{ count($group['crossings']) }} Bahnübergänge,
                    max. {{ $group['span_m'] }} m Abstand
                </div>

                @foreach($group['recommendations'] as $rec)
                    @php
                        $sev    = $rec['severity'];
                        $icon   = match($sev) { 'critical' => '!', 'warning' => '~', default => 'i' };
                        $dirLabel = $rec['direction'] === 'ri' ? 'Richtung' : 'Gegenrichtung';
                    @endphp
                    <div class="rec-card {{ $sev }}">
                        <div class="rec-header">
                            [{{ strtoupper($icon) }}] {{ $rec['title'] }}
                            &nbsp;<span class="rec-dir">{{ $dirLabel }}</span>
                        </div>
                        <div class="rec-reg">{{ $rec['regulation'] }}</div>
                        <div class="rec-text">{{ $rec['text'] }}</div>
                        @if(!empty($rec['action']))
                            <div class="rec-action">Maßnahme: {{ $rec['action'] }}</div>
                        @endif
                        @if(!empty($rec['data']))
                            <div class="rec-data">
                                @foreach($rec['data'] as $key => $val)
                                    @if(!is_null($val))
                                        <span>{{ $key }}: {{ is_float($val) ? number_format($val, 3, ',', '.') : $val }}</span>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            @endif
        @endforeach
    @endif
@endif

{{-- Complete BÜ table --}}
<h2>BÜ-Übersicht</h2>
<table>
    <thead>
        <tr>
            <th>BÜ-Nr</th>
            <th>km-Lage</th>
            <th>VEÜ Ri (km/h)</th>
            <th>Lf7 Ri (km)</th>
            <th>Lf6 Ri (km)</th>
            <th>VEÜ GeRi (km/h)</th>
            <th>Lf7 GeRi (km)</th>
            <th>Lf6 GeRi (km)</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        @foreach($result['crossings'] as $bu)
            @php
                $ri   = $bu->relationLoaded('sightResults') ? $bu->sightResults->where('direction', 'ri')->first()   : null;
                $geri = $bu->relationLoaded('sightResults') ? $bu->sightResults->where('direction', 'geri')->first() : null;

                // Determine status from groups
                $status = 'ok';
                foreach($result['groups'] as $g) {
                    foreach($g['recommendations'] as $r) {
                        if($r['bue_a']->id === $bu->id || $r['bue_b']->id === $bu->id) {
                            if($r['severity'] === 'critical') { $status = 'critical'; break 2; }
                            if($r['severity'] === 'warning')  { $status = 'warning'; }
                            elseif($status !== 'warning')     { $status = 'info'; }
                        }
                    }
                }

                $statusLabel = match($status) {
                    'critical' => '! Kritisch',
                    'warning'  => '~ Warnung',
                    'info'     => 'i Hinweis',
                    default    => 'OK',
                };
                $statusClass = 'td-' . $status;
            @endphp
            <tr>
                <td class="text-center">{{ $bu->bu_number }}</td>
                <td class="text-center">{{ number_format($bu->km_position, 3, ',', '.') }}</td>
                <td class="text-center">{{ $ri?->veue_current_kmh ?? $bu->veue_ri_kmh ?? '–' }}</td>
                <td class="text-center">{{ $ri?->lf7_current_km ? number_format($ri->lf7_current_km, 3, ',', '.') : '–' }}</td>
                <td class="text-center">{{ $ri?->lf6_current_km ? number_format($ri->lf6_current_km, 3, ',', '.') : '–' }}</td>
                <td class="text-center">{{ $geri?->veue_current_kmh ?? $bu->veue_geri_kmh ?? '–' }}</td>
                <td class="text-center">{{ $geri?->lf7_current_km ? number_format($geri->lf7_current_km, 3, ',', '.') : '–' }}</td>
                <td class="text-center">{{ $geri?->lf6_current_km ? number_format($geri->lf6_current_km, 3, ',', '.') : '–' }}</td>
                <td class="{{ $statusClass }}">{{ $statusLabel }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<footer>
    BÜ-Streckenoptimierung nach BÜV NE Anlage 6 &nbsp;|&nbsp; Strecke: {{ $line->name }} &nbsp;|&nbsp; Erstellt: {{ $date }} &nbsp;|&nbsp; Gruppenradius: {{ $radiusM }} m
</footer>

</body>
</html>
