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
.ermittlung-fw * { box-sizing: border-box; }
.ermittlung-fw { font-family: DejaVu Sans, sans-serif; font-size: 8pt; color: #111; }
.ermittlung-fw h1 { font-size: 10pt; font-weight: bold; margin-bottom: 1mm; }
.ermittlung-fw .subtitle { font-size: 7pt; color: #555; margin-bottom: 3mm; }
.ermittlung-fw .kopf-table { width: 100%; border-collapse: collapse; margin-bottom: 4mm; font-size: 7.5pt; }
.ermittlung-fw .kopf-table td { padding: 1.5px 3px; border: 1px solid #aaa; }
.ermittlung-fw .kopf-table .lbl { background: #e8edf4; font-weight: bold; width: 28%; }
.ermittlung-fw .form-table { width: 100%; border-collapse: collapse; margin-bottom: 5mm; }
.ermittlung-fw .form-table th { background: #1e3a8a; color: white; padding: 2px 4px; border: 1px solid #3b82f6;
                                  text-align: center; font-size: 8pt; }
.ermittlung-fw .form-table td { padding: 2px 4px; border: 1px solid #d1d5db; font-size: 7.5pt; }
.ermittlung-fw .form-table .row-lbl { background: #f1f5f9; font-weight: bold; width: 40%; }
.ermittlung-fw .form-table .sep-row td { background: #dbeafe; color: #1e3a8a; font-style: italic;
                                           font-size: 7pt; padding: 2px 4px; }
.ermittlung-fw .form-table .val-ok   { color: #16a34a; font-weight: bold; }
.ermittlung-fw .form-table .val-fail { color: #dc2626; font-weight: bold; }
.ermittlung-fw .unterschrift { display: grid; grid-template-columns: 1fr 1fr; gap: 6mm; margin-top: 8mm; }
.ermittlung-fw .sig-block { border-top: 1px solid #333; padding-top: 1mm; font-size: 7pt; color: #444; }
.ermittlung-fw .footer { margin-top: 4mm; font-size: 6.5pt; color: #9ca3af;
                           border-top: 1px solid #e5e7eb; padding-top: 1mm; }
</style>

@php
    $veKmh  = $veKmh ?? 50;

    // Richtung = Quadrant I, Gegenrichtung = Quadrant III
    $measRi   = $bu->sightMeasurements->where('quadrant', 'I')->sortBy('ia_m')->first();
    $measGeri = $bu->sightMeasurements->where('quadrant', 'III')->sortBy('ia_m')->first();

    $riResult   = $bu->sightResults->firstWhere('direction', 'ri');
    $geriResult = $bu->sightResults->firstWhere('direction', 'geri');

    // Sichtstatus
    $riOk   = $measRi   && $measRi->sa_ist_current_m   && $measRi->sa_soll_m   && $measRi->sa_ist_current_m   >= $measRi->sa_soll_m;
    $geriOk = $measGeri && $measGeri->sa_ist_current_m && $measGeri->sa_soll_m && $measGeri->sa_ist_current_m >= $measGeri->sa_soll_m;

    $riClass   = $measRi   ? ($riOk   ? 'val-ok' : 'val-fail') : '';
    $geriClass = $measGeri ? ($geriOk ? 'val-ok' : 'val-fail') : '';

    // Bü4-Anzeigewert: null = "nicht notwendig, Sicht vorhanden"
    $bue4RiTxt   = $riResult?->bue4_near_current_km   !== null ? 'km '.number_format((float)$riResult->bue4_near_current_km,   3, ',', '.') : 'nicht notwendig, Sicht vorhanden';
    $bue4GeriTxt = $geriResult?->bue4_near_current_km !== null ? 'km '.number_format((float)$geriResult->bue4_near_current_km, 3, ',', '.') : 'nicht notwendig, Sicht vorhanden';
@endphp

<div class="ermittlung-fw">

    {{-- ── Titel ──────────────────────────────────────────────────────────── --}}
    <h1>Ermittlung der Sichtflächen an Fuß- und Radwegen mit Umlaufsperren</h1>
    <p class="subtitle">nach BÜV NE (VDV-Schrift 363) | V<sub>F</sub> = 1,00 m/s (Fußgänger mit Umlaufsperre)</p>

    {{-- ── Kopfdaten ──────────────────────────────────────────────────────── --}}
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
            <td class="lbl">Art des Weges</td>
            <td>Fußweg (mit Umlaufsperre)</td>
            <td class="lbl">Techn. Sicherung</td>
            <td>{{ strtoupper($bu->technical_security ?? '–') }}</td>
        </tr>
        <tr>
            <td class="lbl">Neigung l.d.B.</td>
            <td>{{ $bu->grade_ldb_pct ? $bu->grade_ldb_pct.' %' : '–' }}</td>
            <td class="lbl">Neigung r.d.B.</td>
            <td>{{ $bu->grade_rdb_pct ? $bu->grade_rdb_pct.' %' : '–' }}</td>
        </tr>
    </table>

    {{-- ── Ermittlungsformular ────────────────────────────────────────────── --}}
    <table class="form-table">
        <thead>
            <tr>
                <th style="width:40%;">Größe</th>
                <th>Richtung (Quadrant I)</th>
                <th>Gegenrichtung (Quadrant III)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="row-lbl">V<sub>E</sub> [km/h]</td>
                <td>{{ $veKmh }}</td>
                <td>{{ $veKmh }}</td>
            </tr>
            <tr>
                <td class="row-lbl">V<sub>F</sub> [m/s]<br><span style="font-size:6.5pt;font-weight:normal;color:#555;">Gehgeschw. 5 km/h (§8 Abs. 13 BÜV-NE)</span></td>
                <td>1,39</td>
                <td>1,39</td>
            </tr>
            <tr>
                <td class="row-lbl">l<sub>F</sub> nach Aufmaß [m]<br><span style="font-size:6.5pt;font-weight:normal;color:#555;">Länge Fußgängerstrecke</span></td>
                <td>{{ $measRi?->ia_m !== null ? number_format((float)$measRi->ia_m, 1) : '–' }}</td>
                <td>{{ $measGeri?->ia_m !== null ? number_format((float)$measGeri->ia_m, 1) : '–' }}</td>
            </tr>
            <tr>
                <td class="row-lbl">s<sub>aF</sub> Ist [m]</td>
                <td class="{{ $riClass }}">{{ $measRi?->sa_ist_current_m !== null ? number_format((float)$measRi->sa_ist_current_m, 0) : '–' }}</td>
                <td class="{{ $geriClass }}">{{ $measGeri?->sa_ist_current_m !== null ? number_format((float)$measGeri->sa_ist_current_m, 0) : '–' }}</td>
            </tr>
            <tr>
                <td class="row-lbl">s<sub>aF</sub> Soll [m]</td>
                <td>{{ $measRi?->sa_soll_m !== null ? number_format((float)$measRi->sa_soll_m, 0) : '–' }}</td>
                <td>{{ $measGeri?->sa_soll_m !== null ? number_format((float)$measGeri->sa_soll_m, 0) : '–' }}</td>
            </tr>
            <tr>
                <td class="row-lbl">Bü 4 [km]<br><span style="font-size:6.5pt;font-weight:normal;color:#555;">Standort Pfeiftafel</span></td>
                <td style="{{ $riResult?->bue4_near_current_km === null ? 'font-size:6.5pt;color:#166534;' : '' }}">{{ $bue4RiTxt }}</td>
                <td style="{{ $geriResult?->bue4_near_current_km === null ? 'font-size:6.5pt;color:#166534;' : '' }}">{{ $bue4GeriTxt }}</td>
            </tr>

            {{-- Trennzeile: nach Sichtverbesserung --}}
            <tr class="sep-row">
                <td colspan="3">nach Sichtverbesserung:</td>
            </tr>
            <tr>
                <td class="row-lbl">l<sub>F</sub> verb. [m]</td>
                <td>{{ ($measRi?->sa_ist_improved_m !== null && $measRi?->ia_m !== null) ? number_format((float)$measRi->ia_m, 1) : '' }}</td>
                <td>{{ ($measGeri?->sa_ist_improved_m !== null && $measGeri?->ia_m !== null) ? number_format((float)$measGeri->ia_m, 1) : '' }}</td>
            </tr>
            <tr>
                <td class="row-lbl">s<sub>aF</sub> Ist verb. [m]</td>
                <td style="background:#fefce8;">{{ $measRi?->sa_ist_improved_m !== null ? number_format((float)$measRi->sa_ist_improved_m, 0) : '' }}</td>
                <td style="background:#fefce8;">{{ $measGeri?->sa_ist_improved_m !== null ? number_format((float)$measGeri->sa_ist_improved_m, 0) : '' }}</td>
            </tr>
        </tbody>
    </table>

    {{-- ── Unterschriftenblock ────────────────────────────────────────────── --}}
    <div class="unterschrift">
        <div class="sig-block">Ort, Datum&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Unterschrift Aufnehmer</div>
        <div class="sig-block">Geprüft:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Unterschrift Prüfer</div>
    </div>

    <div class="footer">
        Ermittlungsblatt Fußweg | BÜ {{ $bu->bu_number ?? $bu->id }} – {{ $bu->designation ?? '' }} | Stand: {{ $date }}
        @if(isset($user) && $user) | Erstellt von: {{ $user->name }} @endif
    </div>

</div>

@if(!isset($standalone) || $standalone !== false)
</body>
</html>
@endif
