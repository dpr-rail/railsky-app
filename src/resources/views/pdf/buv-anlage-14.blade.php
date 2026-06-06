<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: DejaVu Sans, sans-serif; font-size: 8.5pt; color: #111; }
.header { border: 2px solid #065f46; padding: 4mm; margin-bottom: 4mm; }
.header h1 { font-size: 12pt; color: #065f46; margin-bottom: 2mm; }
.header-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 3mm; font-size: 8pt; }
.field { border-bottom: 1px solid #aaa; min-height: 6mm; padding-bottom: 1mm; }
.field-label { font-size: 7pt; color: #6b7280; margin-bottom: 0.5mm; }
table { width: 100%; border-collapse: collapse; margin-top: 3mm; }
th { background: #d1fae5; color: #065f46; font-size: 7.5pt; padding: 2px 4px; border: 1px solid #6ee7b7; text-align: center; }
td { padding: 2px 4px; font-size: 8pt; border: 1px solid #d1d5db; text-align: center; }
.zaehltag-header { background: #065f46; color: white; font-size: 9pt; font-weight: bold; padding: 2px 6px; margin-top: 4mm; }
.k-box { background: #f0fdf4; border: 1.5px solid #6ee7b7; padding: 3mm; margin-top: 4mm; }
.k-box h3 { font-size: 9pt; color: #065f46; margin-bottom: 2mm; }
.k-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 3mm; }
.k-item { text-align: center; }
.k-item .val { font-size: 14pt; font-weight: bold; color: #065f46; }
.k-item .lbl { font-size: 7pt; color: #6b7280; }
.footer { margin-top: 5mm; font-size: 7pt; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 2mm; }
.formel { background: #f9fafb; border: 1px solid #e5e7eb; padding: 2mm 4mm; font-size: 7.5pt; color: #374151; margin-bottom: 2mm; }
</style>
</head>
<body>

<div class="header">
    <h1>Anlage 14: Verkehrszählblatt am Bahnübergang</h1>
    <p style="font-size:7.5pt; color:#6b7280; margin-bottom:2mm;">nach BÜV NE (VDV-Schrift 363) / Ril 815</p>

    <div class="header-grid">
        <div>
            <div class="field-label">Strecke</div>
            <div class="field">{{ $bu->line?->code }} – {{ $bu->line?->name }}</div>
        </div>
        <div>
            <div class="field-label">BÜ-Nummer</div>
            <div class="field">{{ $bu->bu_number ?? '–' }}</div>
        </div>
        <div>
            <div class="field-label">Bezeichnung</div>
            <div class="field">{{ $bu->designation ?? '–' }}</div>
        </div>
        <div>
            <div class="field-label">km-Lage</div>
            <div class="field">km {{ number_format((float)$bu->km_position, 3, ',', '.') }}</div>
        </div>
        <div>
            <div class="field-label">Art des BÜ</div>
            <div class="field">{{ $bu->road_type }}</div>
        </div>
        <div>
            <div class="field-label">Zähldatum (Übersicht)</div>
            <div class="field">{{ $bu->trafficCounts->map(fn($c) => $c->count_date?->format('d.m.Y') ?? '–')->join(' | ') }}</div>
        </div>
    </div>
</div>

@php
    $weekdays = ['', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'];
@endphp

{{-- ── Zähltage ──────────────────────────────────────────────────────── --}}
@foreach($bu->trafficCounts->sortBy('count_day') as $count)
    <div class="zaehltag-header">Zähltag {{ $count->count_day }} – {{ $count->count_date?->format('d.m.Y') ?? '–' }} ({{ $weekdays[$count->weekday] ?? '' }})</div>

    @php $hourly = $count->hourly_counts ?? []; @endphp
    @if(!empty($hourly))
        <table>
            <thead>
                <tr>
                    <th style="text-align:left;">Stunde</th>
                    <th>Motorräder (M)</th>
                    <th>PKW</th>
                    <th>LKW</th>
                    <th>Lastzüge (Lkz)</th>
                    <th>PKW-E Summe</th>
                </tr>
            </thead>
            <tbody>
                @foreach($hourly as $slot)
                    @php
                        $m   = (int)($slot['motorcycles']  ?? 0);
                        $pkw = (int)($slot['cars']          ?? 0);
                        $lkw = (int)($slot['trucks']        ?? 0);
                        $lkz = (int)($slot['truck_trains']  ?? 0);
                        $pcu = $m * 0.5 + $pkw * 1.0 + $lkw * 2.0 + $lkz * 3.5;
                    @endphp
                    <tr>
                        <td style="text-align:left;">{{ $slot['slot'] ?? '' }}</td>
                        <td>{{ $m ?: '' }}</td>
                        <td>{{ $pkw ?: '' }}</td>
                        <td>{{ $lkw ?: '' }}</td>
                        <td>{{ $lkz ?: '' }}</td>
                        <td>{{ $pcu > 0 ? number_format($pcu, 1) : '' }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:#f0fdf4; font-weight:bold;">
                    <td style="text-align:left;">Tagessum.</td>
                    <td>{{ $count->total_motorcycles }}</td>
                    <td>{{ $count->total_cars }}</td>
                    <td>{{ $count->total_trucks }}</td>
                    <td>{{ $count->total_truck_trains }}</td>
                    <td>{{ $count->pcu_sum ? number_format((float)$count->pcu_sum, 1) : '–' }}</td>
                </tr>
                <tr style="background:#dcfce7;">
                    <td style="text-align:left;" colspan="5"><strong>K-Tageswert (pcu_sum × 1,1):</strong></td>
                    <td style="font-weight:bold; color:#065f46;">{{ $count->k_daily ? number_format((float)$count->k_daily, 1) : '–' }} PKW-E/Tag</td>
                </tr>
            </tfoot>
        </table>
    @else
        <table>
            <tr>
                <td style="color:#9ca3af; font-style:italic; padding: 4mm;">Keine Stundenwerte erfasst</td>
                <td>{{ $count->total_motorcycles }}</td>
                <td>{{ $count->total_cars }}</td>
                <td>{{ $count->total_trucks }}</td>
                <td>{{ $count->total_truck_trains }}</td>
                <td style="font-weight:bold;">{{ $count->k_daily ? number_format((float)$count->k_daily, 1) : '–' }}</td>
            </tr>
        </table>
    @endif
@endforeach

@if($bu->trafficCounts->isEmpty())
    <p style="color:#9ca3af; font-style:italic; margin-top:4mm;">Keine Zähldaten erfasst.</p>
@endif

{{-- ── K-Mittelwert ─────────────────────────────────────────────────────── --}}
<div class="k-box">
    <h3>Mittlerer K-Wert (Verkehrsbelastung)</h3>

    <div class="formel">
        K = (K1 + K2 + K3) / 3 &nbsp;|&nbsp; Ki = (M×0,5 + PKW×1 + LKW×2 + Lkz×3,5) × 1,1
    </div>

    <div class="k-grid">
        @foreach($bu->trafficCounts->sortBy('count_day') as $c)
            <div class="k-item">
                <div class="val">{{ $c->k_daily ? number_format((float)$c->k_daily, 0) : '–' }}</div>
                <div class="lbl">K{{ $c->count_day }} (PKW-E/Tag)</div>
            </div>
        @endforeach
        <div class="k-item" style="border-left:2px solid #6ee7b7; padding-left:3mm;">
            <div class="val">{{ $bu->vehicle_traffic_k ? number_format((float)$bu->vehicle_traffic_k, 0) : '–' }}</div>
            <div class="lbl">K Mittel (PKW-E/Tag)</div>
        </div>
    </div>

    @if($bu->traffic_load_category)
        <p style="margin-top:2mm; font-size:7.5pt;">
            Verkehrsbelastungskategorie: <strong>{{ ucfirst(str_replace('_', ' ', $bu->traffic_load_category)) }}</strong>
        </p>
    @endif
</div>

<div class="footer">
    Anlage 14 | BÜ {{ $bu->bu_number ?? $bu->id }} – {{ $bu->designation ?? '' }} | Erstellt: {{ $date }}
</div>
</body>
</html>
