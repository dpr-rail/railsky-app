@if(!isset($standalone) || $standalone !== false)
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
@@page { margin: 15mm 15mm 18mm 15mm; }
body { font-family: DejaVu Sans, sans-serif; font-size: 8pt; color: #111; }
</style>
</head>
<body>
@endif

<style>
.anlage41 * { box-sizing: border-box; }
.anlage41 { font-family: DejaVu Sans, sans-serif; font-size: 8pt; color: #111; }
.anlage41 h1 { font-size: 10pt; font-weight: bold; margin-bottom: 1mm; }
.anlage41 .subtitle { font-size: 7pt; color: #555; margin-bottom: 3mm; }
.anlage41 .kopf-table { width: 100%; border-collapse: collapse; margin-bottom: 3mm; font-size: 7.5pt; }
.anlage41 .kopf-table td { padding: 1.5px 3px; border: 1px solid #aaa; }
.anlage41 .kopf-table .lbl { background: #e8edf4; font-weight: bold; width: 28%; }
.anlage41 .dir-block { margin-bottom: 4mm; }
.anlage41 .dir-title { background: #1e3a8a; color: white; font-size: 8.5pt; font-weight: bold;
                        padding: 2px 5px; margin-bottom: 1.5mm; }
.anlage41 .two-col { display: grid; grid-template-columns: 60% 40%; gap: 3mm; }
.anlage41 .meas-table { width: 100%; border-collapse: collapse; font-size: 7pt; }
.anlage41 .meas-table th { background: #dbeafe; color: #1e3a8a; padding: 2px 3px;
                             border: 1px solid #93c5fd; text-align: center; font-size: 6.5pt; }
.anlage41 .meas-table td { padding: 1.5px 3px; border: 1px solid #d1d5db; text-align: center; font-size: 7pt; }
.anlage41 .meas-table .q-label { background: #eff6ff; color: #1d4ed8; font-weight: bold;
                                   text-align: left; font-size: 6.5pt; padding: 1.5px 3px; }
.anlage41 .ergebnis { border: 1px solid #93c5fd; padding: 2.5mm; font-size: 7.5pt; background: #f0f9ff; }
.anlage41 .ergebnis h4 { font-size: 8pt; color: #0369a1; margin-bottom: 1.5mm; border-bottom: 1px solid #bae6fd; padding-bottom: 0.5mm; }
.anlage41 .er-table { width: 100%; border-collapse: collapse; }
.anlage41 .er-table td { padding: 1px 2px; border: none; font-size: 7pt; }
.anlage41 .er-table .lbl { color: #6b7280; width: 55%; }
.anlage41 .er-table .val { font-weight: bold; }
.anlage41 .er-table .impr { background: #fefce8; }
.anlage41 .footer { margin-top: 4mm; font-size: 6.5pt; color: #9ca3af;
                     border-top: 1px solid #e5e7eb; padding-top: 1mm; }
.anlage41 .ampel-ok   { color: #16a34a; font-weight: bold; }
.anlage41 .ampel-warn { color: #ca8a04; font-weight: bold; }
.anlage41 .ampel-fail { color: #dc2626; font-weight: bold; }
</style>

@php
    $riResult   = $bu->sightResults->firstWhere('direction', 'ri');
    $geriResult = $bu->sightResults->firstWhere('direction', 'geri');

    $veKmh  = $veKmh  ?? 50;
    $sbRi   = $sbRi   ?? null;
    $sbGeri = $sbGeri ?? null;

    $directions = [
        'ri'   => ['label' => 'Richtung',        'quadrants' => ['I', 'II'],   'result' => $riResult,   'sb' => $sbRi,   'veue' => $bu->veue_ri_kmh],
        'geri' => ['label' => 'Gegenrichtung',    'quadrants' => ['III', 'IV'], 'result' => $geriResult, 'sb' => $sbGeri, 'veue' => $bu->veue_geri_kmh],
    ];

    $quadrantNames = [
        'I'   => 'Q-I (rdb)',
        'II'  => 'Q-II (ldb)',
        'III' => 'Q-III (rdb)',
        'IV'  => 'Q-IV (ldb)',
    ];
@endphp

<div class="anlage41">

    {{-- ── Titel + Kopfdaten ──────────────────────────────────────────────── --}}
    <h1>Ermittlung der Sichtflächen, der zulässigen Geschwindigkeiten auf Schiene und Straße und der Standorte von Langsamfahrsignalen und Pfeiftafeln</h1>
    <p class="subtitle">nach BÜV NE (VDV-Schrift 363) / Ril 815 | VE = {{ $veKmh }} km/h (aus VzG)</p>

    <table class="kopf-table">
        <tr>
            <td class="lbl">Strecke</td>
            <td colspan="3">{{ $bu->line?->name }} ({{ $bu->line?->code }})</td>
        </tr>
        <tr>
            <td class="lbl">BÜ-km</td>
            <td>km {{ number_format((float)$bu->km_position, 3, ',', '.') }}</td>
            <td class="lbl">Bezeichnung</td>
            <td>{{ $bu->designation ?? '–' }}</td>
        </tr>
        <tr>
            <td class="lbl">Art der Straße</td>
            <td>{{ $bu->road_type }}</td>
            <td class="lbl">Verkehrsstärke K</td>
            <td>{{ $bu->vehicle_traffic_k !== null ? number_format((float)$bu->vehicle_traffic_k, 0) : '–' }}</td>
        </tr>
        <tr>
            <td class="lbl">Neigung l.d.B.</td>
            <td>{{ $bu->grade_ldb_pct ? $bu->grade_ldb_pct.' %' : '–' }}</td>
            <td class="lbl">Neigung r.d.B.</td>
            <td>{{ $bu->grade_rdb_pct ? $bu->grade_rdb_pct.' %' : '–' }}</td>
        </tr>
    </table>

    {{-- ── Je Richtung: Messtabelle + Ergebnisbox ────────────────────────── --}}
    @foreach($directions as $dirKey => $dir)
        <div class="dir-block">
            <div class="dir-title">{{ $dir['label'] }} – VEÜ {{ $dir['veue'] ? $dir['veue'].' km/h' : '–' }}</div>

            <div class="two-col">

                {{-- Linke Spalte: Messtabelle (beide Quadranten) --}}
                <div>
                    <table class="meas-table">
                        <thead>
                            <tr>
                                <th>d [m]</th>
                                <th>v<sub>St</sub> [km/h]</th>
                                <th>l<sub>a</sub> [m]</th>
                                <th>s<sub>a</sub> Soll [m]</th>
                                <th>s<sub>a</sub> Ist [m]</th>
                                <th>VEÜ mögl.</th>
                                <th>s<sub>a</sub> Ist verb. [m]</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($dir['quadrants'] as $q)
                                @php $rows = $bu->sightMeasurements->where('quadrant', $q)->sortBy('ia_m'); @endphp
                                <tr>
                                    <td colspan="7" class="q-label">{{ $quadrantNames[$q] ?? $q }}</td>
                                </tr>
                                @forelse($rows as $row)
                                    <tr>
                                        <td>{{ $row->d_m !== null ? number_format((float)$row->d_m, 1) : '' }}</td>
                                        <td>{{ $row->vst_kmh !== null ? number_format((float)$row->vst_kmh, 0) : '–' }}</td>
                                        <td>{{ $row->ia_m !== null ? number_format((float)$row->ia_m, 1) : '' }}</td>
                                        <td style="background:#eff6ff;">{{ $row->sa_soll_m !== null ? number_format((float)$row->sa_soll_m, 0) : '' }}</td>
                                        <td style="background:#eff6ff;{{ $row->sight_status === 'green' ? 'color:#16a34a;font-weight:bold;' : ($row->sight_status === 'red' ? 'color:#dc2626;font-weight:bold;' : '') }}">
                                            {{ $row->sa_ist_current_m !== null ? number_format((float)$row->sa_ist_current_m, 0) : '' }}
                                        </td>
                                        <td style="background:#fefce8;">{{ $row->veue_improved_kmh ?? '' }}</td>
                                        <td style="background:#fefce8;">{{ $row->sa_ist_improved_m !== null ? number_format((float)$row->sa_ist_improved_m, 0) : '' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" style="color:#9ca3af;font-style:italic;text-align:left;">Keine Messreihen</td></tr>
                                @endforelse
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Rechte Spalte: Ergebnisbox --}}
                <div class="ergebnis">
                    <h4>Ergebnis {{ $dir['label'] }}</h4>
                    @if($dir['result'])
                        @php $r = $dir['result']; @endphp
                        <table class="er-table">
                            <tr>
                                <td class="lbl">v<sub>E</sub> [km/h]</td>
                                <td class="val">{{ $veKmh }}</td>
                            </tr>
                            @if($dir['sb'] !== null)
                            <tr>
                                <td class="lbl">Bremsweg s<sub>b</sub> [m]</td>
                                <td class="val">{{ $dir['sb'] }}</td>
                            </tr>
                            @endif
                            <tr>
                                <td class="lbl">VEÜ [km/h]</td>
                                <td class="val ampel-ok">{{ $r->veue_current_kmh ?? '–' }}</td>
                            </tr>
                            @if($r->veue_improved_kmh)
                            <tr class="impr">
                                <td class="lbl" style="padding-left:4px;">↑ VEÜ verb. [km/h]</td>
                                <td class="val" style="color:#ca8a04;">{{ $r->veue_improved_kmh }}</td>
                            </tr>
                            @endif
                            <tr><td colspan="2" style="border-bottom:1px solid #ddd;padding:1px 0;"></td></tr>
                            <tr>
                                <td class="lbl">Lf 7 [km]</td>
                                <td class="val">{{ $r->lf7_current_km !== null ? 'km '.number_format((float)$r->lf7_current_km,3,',','.') : '–' }}
                                    {{ $r->lf7_current_dist_m ? '('.$r->lf7_current_dist_m.' m)' : '' }}</td>
                            </tr>
                            <tr>
                                <td class="lbl">Lf 6 [km/h | km]</td>
                                <td class="val">{{ $r->lf6_current_speed_kmh ? $r->lf6_current_speed_kmh.' km/h' : '–' }}
                                    {{ $r->lf6_current_km !== null ? ' | km '.number_format((float)$r->lf6_current_km,3,',','.') : '' }}</td>
                            </tr>
                            @if($r->lf7_bue_current_km)
                            <tr>
                                <td class="lbl">Lf 7+BÜ [km]</td>
                                <td class="val">km {{ number_format((float)$r->lf7_bue_current_km,3,',','.') }}</td>
                            </tr>
                            @endif
                            <tr>
                                <td class="lbl">Bü 4(1) [km]</td>
                                <td class="val">{{ $r->bue4_near_current_km !== null ? 'km '.number_format((float)$r->bue4_near_current_km,3,',','.') : '–' }}</td>
                            </tr>
                            @if($r->bue4_far_current_km)
                            <tr>
                                <td class="lbl">Bü 4(2) [km]</td>
                                <td class="val">km {{ number_format((float)$r->bue4_far_current_km,3,',','.') }}</td>
                            </tr>
                            @endif
                            <tr>
                                <td class="lbl">Räumgeschw. r.d.B.</td>
                                <td class="val">{{ $r->road_speed_rdb_kmh ? $r->road_speed_rdb_kmh.' km/h' : '–' }}</td>
                            </tr>
                            <tr>
                                <td class="lbl">Räumgeschw. l.d.B.</td>
                                <td class="val">{{ $r->road_speed_ldb_kmh ? $r->road_speed_ldb_kmh.' km/h' : '–' }}</td>
                            </tr>
                            {{-- nach Sichtverbesserung --}}
                            @if($r->veue_improved_kmh || $r->lf7_improved_km)
                            <tr><td colspan="2" style="background:#fefce8;font-style:italic;font-size:6.5pt;padding:1.5px 2px;color:#92400e;">nach Sichtverbesserung:</td></tr>
                            @if($r->lf7_improved_km)
                            <tr class="impr">
                                <td class="lbl" style="padding-left:4px;">Lf 7 verb. [km]</td>
                                <td class="val" style="color:#92400e;">km {{ number_format((float)$r->lf7_improved_km,3,',','.') }}
                                    {{ $r->lf7_improved_dist_m ? '('.$r->lf7_improved_dist_m.' m)' : '' }}</td>
                            </tr>
                            @endif
                            @if($r->lf6_improved_km)
                            <tr class="impr">
                                <td class="lbl" style="padding-left:4px;">Lf 6 verb. [km]</td>
                                <td class="val" style="color:#92400e;">{{ $r->lf6_improved_speed_kmh ? $r->lf6_improved_speed_kmh.' km/h' : '' }}
                                    {{ $r->lf6_improved_km !== null ? ' | km '.number_format((float)$r->lf6_improved_km,3,',','.') : '' }}</td>
                            </tr>
                            @endif
                            @if($r->lf7_bue_improved_km)
                            <tr class="impr">
                                <td class="lbl" style="padding-left:4px;">Lf 7+BÜ verb. [km]</td>
                                <td class="val" style="color:#92400e;">km {{ number_format((float)$r->lf7_bue_improved_km,3,',','.') }}</td>
                            </tr>
                            @endif
                            @endif
                        </table>
                    @else
                        <p style="color:#9ca3af;font-style:italic;font-size:7pt;">Keine Ergebnisse berechnet</p>
                    @endif
                </div>

            </div>
        </div>
    @endforeach

    <div class="footer">
        Anlage 4-1 | BÜ {{ $bu->bu_number ?? $bu->id }} – {{ $bu->designation ?? '' }} | Stand: {{ $date }}
        @if(isset($user) && $user) | Erstellt von: {{ $user->name }} @endif
    </div>

</div>

@if(!isset($standalone) || $standalone !== false)
</body>
</html>
@endif
