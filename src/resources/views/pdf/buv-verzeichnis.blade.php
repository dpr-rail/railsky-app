<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<style>
/* DomPDF: paper set via PHP (a2/landscape). Margins via body padding (most reliable). */
* { box-sizing: border-box; margin: 0; padding: 0; }
body { padding: 10mm 8mm 14mm 8mm; font-family: DejaVu Sans, sans-serif; font-size: 7pt; color: #111; }

h1 { font-size: 11pt; margin-bottom: 2mm; }
h2 { font-size: 9pt; margin: 3mm 0 1mm 0; border-bottom: 1px solid #999; padding-bottom: 1mm; }

table { width: 100%; border-collapse: collapse; table-layout: fixed; }
table.nachweis { font-size: 6.5pt; margin-top: 2mm; }

/* Header rows */
.hdr-num {
    background: #374151; color: white;
    font-size: 6pt; font-weight: bold;
    padding: 1px 2px; text-align: center;
    border: 1px solid #6B7280;
}
.hdr-grp {
    background: #1E3A8A; color: white;
    font-size: 7pt; font-weight: bold;
    padding: 2px 3px; text-align: center;
    border: 1px solid #3B82F6;
    vertical-align: middle;
}
.hdr-sub {
    background: #1D4ED8; color: white;
    font-size: 6.5pt; font-weight: bold;
    padding: 2px 2px; text-align: center;
    border: 1px solid #93C5FD;
    vertical-align: middle;
}
.hdr-la {
    background: #3B82F6; color: white;
    font-size: 6.5pt; font-weight: bold;
    padding: 2px 2px; text-align: center;
    border: 1px solid #BFDBFE;
}

/* Data cells – word-wrap enabled so long text breaks within the cell */
td {
    padding: 2px 3px;
    border: 1px solid #E5E7EB;
    vertical-align: middle;
    text-align: center;
    word-wrap: break-word;
    overflow-wrap: break-word;
    white-space: normal;
}
td.left { text-align: left; }
td.mono { font-family: DejaVu Sans Mono, monospace; font-size: 6.5pt; }

tr:nth-child(even) td { background: #F9FAFB; }
tr:nth-child(even) td.q-green  { background: #DCFCE7; }
tr:nth-child(even) td.q-yellow { background: #FEF9C3; }
tr:nth-child(even) td.q-red    { background: #FEE2E2; }

.q-green  { background: #F0FDF4; color: #166534; font-weight: bold; }
.q-yellow { background: #FEFCE8; color: #854D0E; font-weight: bold; }
.q-red    { background: #FEF2F2; color: #991B1B; font-weight: bold; }
.q-gray   { color: #9CA3AF; }

.badge { display: inline-block; padding: 0 2px; border-radius: 2px; font-size: 5pt; font-weight: bold; }
.badge-ntg  { background: #FEE2E2; color: #991B1B; }
.badge-lzg  { background: #FEF3C7; color: #92400E; }
.badge-ok   { background: #DCFCE7; color: #166534; }

.title-block { margin-bottom: 3mm; }
.title-line  { font-size: 10pt; font-weight: bold; margin-bottom: 1mm; }
.meta-line   { font-size: 7pt; color: #6b7280; }

footer {
    position: fixed; bottom: 3mm; left: 0; right: 0;
    text-align: center; font-size: 5pt; color: #9CA3AF;
    border-top: 1px solid #E5E7EB; padding-top: 1mm;
}

/* Column widths – tuned for A2 landscape (~578mm usable)
   Sum: 16+26+9+28+17+15 + 8×14 + 2×13 + 2×11 + 20×8 + 28+11+14+9+9+14+9+14+30+16 = 576mm */
.c1   { width: 16mm; }  /* BÜ-Nr. */
.c2   { width: 26mm; }  /* Art des Weges */
.c3   { width:  9mm; }  /* Privatweg */
.c3b  { width: 28mm; }  /* Bezeichnung */
.c4   { width: 17mm; }  /* Lage km */
.c5   { width: 15mm; }  /* Sicherung */
.c6s  { width: 14mm; }  /* signal km (8×) */
.c6v  { width: 13mm; }  /* VEÜ km/h (2×) */
.c7   { width: 11mm; }  /* Sperrstrecke (2×) */
.cs   { width:  8mm; }  /* Sicht-Zellen (20×) */
.c29  { width: 28mm; }  /* Unübersichtlichkeit */
.c30  { width: 11mm; }  /* Kfz-Kennzahl */
.c31  { width: 14mm; }  /* Bild 201 */
.c32  { width:  9mm; }  /* Bild 150/151 */
.c33  { width:  9mm; }  /* Bild 276 */
.c34  { width: 14mm; }  /* Bild 274 */
.c35  { width:  9mm; }  /* Sonstige */
.c36  { width: 14mm; }  /* Warnbaken */
.c37  { width: 30mm; }  /* Bemerkungen */
.c38  { width: 16mm; }  /* BÜ-Nr. (Wdh.) */
</style>
</head>
<body>

<div class="title-block">
    <div class="title-line">BÜ-Nachweisung (BÜV NE / Ril 815)</div>
    <div class="meta-line">
        Stand: {{ $date }} &nbsp;|&nbsp;
        {{ $crossings->groupBy('inf_line_id')->count() }} Strecke(n) &nbsp;|&nbsp;
        {{ $crossings->count() }} Bahnübergänge
    </div>
</div>

@foreach($crossings->groupBy('inf_line_id') as $lineId => $lineGroup)
    @php $line = $lineGroup->first()->line; @endphp
    <h2>Strecke: {{ $line?->code }} – {{ $line?->name }}</h2>

    <table class="nachweis">
        <colgroup>
            <col class="c1">  {{-- 1  BÜ-Nr. --}}
            <col class="c2">  {{-- 2  Art --}}
            <col class="c3">  {{-- 3  Privatweg --}}
            <col class="c3b"> {{-- 3b Bezeichnung --}}
            <col class="c4">  {{-- 4  km --}}
            <col class="c5">  {{-- 5  Sicherung --}}
            <col class="c6s"> {{-- 6a Lf6 Ri --}}
            <col class="c6s"> {{-- 6b Lf7 Ri --}}
            <col class="c6s"> {{-- 6c Bü4 near Ri --}}
            <col class="c6s"> {{-- 6d Bü4 far Ri --}}
            <col class="c6v"> {{-- 6e VEÜ Ri --}}
            <col class="c6v"> {{-- 6f VEÜ Geri --}}
            <col class="c6s"> {{-- 6g Bü4 near Geri --}}
            <col class="c6s"> {{-- 6h Bü4 far Geri --}}
            <col class="c6s"> {{-- 6i Lf7 Geri --}}
            <col class="c6s"> {{-- 6j Lf6 Geri --}}
            <col class="c7">  {{-- 7  Sperrstr. ldb --}}
            <col class="c7">  {{-- 8a Sperrstr. rdb --}}
            @for($i = 0; $i < 20; $i++) <col class="cs"> @endfor
            <col class="c29">
            <col class="c30">
            <col class="c31">
            <col class="c32">
            <col class="c33">
            <col class="c34">
            <col class="c35">
            <col class="c36">
            <col class="c37">
            <col class="c38">
        </colgroup>
        <thead>
            {{-- Row 1: Spalten-Nummern --}}
            <tr>
                <th class="hdr-num">1</th><th class="hdr-num">2</th>
                <th class="hdr-num">3</th><th class="hdr-num">3b</th>
                <th class="hdr-num">4</th><th class="hdr-num">5</th>
                <th class="hdr-num">6a</th><th class="hdr-num">6b</th>
                <th class="hdr-num">6c</th><th class="hdr-num">6d</th>
                <th class="hdr-num">6e</th><th class="hdr-num">6f</th>
                <th class="hdr-num">6g</th><th class="hdr-num">6h</th>
                <th class="hdr-num">6i</th><th class="hdr-num">6j</th>
                <th class="hdr-num">7</th><th class="hdr-num">8a</th>
                @for($n=9; $n<=28; $n++) <th class="hdr-num">{{ $n }}</th> @endfor
                <th class="hdr-num">29</th><th class="hdr-num">30</th>
                <th class="hdr-num" colspan="2">31</th>
                <th class="hdr-num" colspan="2">32</th>
                <th class="hdr-num" colspan="2">33</th>
                <th class="hdr-num" colspan="2">34</th>
                <th class="hdr-num" colspan="2">35</th>
                <th class="hdr-num" colspan="3">36</th>
                <th class="hdr-num">37</th><th class="hdr-num">38</th>
            </tr>
            {{-- Row 2: Hauptgruppen --}}
            <tr>
                <th class="hdr-grp" rowspan="5">BÜ-<br>Nr.</th>
                <th class="hdr-grp" rowspan="5">Art des<br>Weges</th>
                <th class="hdr-grp" rowspan="5">Priv.</th>
                <th class="hdr-grp" rowspan="5">Bezeich-<br>nung</th>
                <th class="hdr-grp" rowspan="5">Lage<br>km</th>
                <th class="hdr-grp" rowspan="5">Siche-<br>rung</th>
                <th class="hdr-grp" style="background:#1E40AF;" colspan="5">Signale Ri</th>
                <th class="hdr-grp" style="background:#1E40AF;" colspan="5">Signale Geri</th>
                <th class="hdr-grp" rowspan="5">Sperr.<br>ldb [m]</th>
                <th class="hdr-grp" rowspan="5">Sperr.<br>rdb [m]</th>
                <th class="hdr-grp" colspan="10">Sichtverhältnisse in Richtung</th>
                <th class="hdr-grp" colspan="10">Sichtverhältnisse in Gegenrichtung</th>
                <th class="hdr-grp" rowspan="5">Unüber-<br>sichtl.</th>
                <th class="hdr-grp" rowspan="5">Kfz-<br>Kenn-<br>zahl</th>
                <th class="hdr-grp" colspan="2" rowspan="4">Bild 201<br>StVO</th>
                <th class="hdr-grp" colspan="2" rowspan="4">Bild 150/<br>151 StVO</th>
                <th class="hdr-grp" colspan="2" rowspan="4">Bild 276<br>StVO</th>
                <th class="hdr-grp" colspan="2" rowspan="4">Bild 274<br>StVO</th>
                <th class="hdr-grp" colspan="2" rowspan="4">Sonstige<br>StVO</th>
                <th class="hdr-grp" colspan="3" rowspan="4">Warn-<br>baken</th>
                <th class="hdr-grp" rowspan="5">Bemerk.</th>
                <th class="hdr-grp" rowspan="5">BÜ-<br>Nr.</th>
            </tr>
            {{-- Row 3: Signal-Sublabels (rowspan=4) + Quadranten --}}
            <tr>
                <th class="hdr-sub" rowspan="4">Lf6 Ri<br>[km]</th>
                <th class="hdr-sub" rowspan="4">Lf7 Ri<br>[km]</th>
                <th class="hdr-sub" rowspan="4">Bü4<br>[km]</th>
                <th class="hdr-sub" rowspan="4">Bü4<br>[km]</th>
                <th class="hdr-sub" rowspan="4">VEÜ Ri<br>[km/h]</th>
                <th class="hdr-sub" rowspan="4">VEÜ Geri<br>[km/h]</th>
                <th class="hdr-sub" rowspan="4">Bü4<br>[km]</th>
                <th class="hdr-sub" rowspan="4">Bü4<br>[km]</th>
                <th class="hdr-sub" rowspan="4">Lf7 Geri<br>[km]</th>
                <th class="hdr-sub" rowspan="4">Lf6 Geri<br>[km]</th>
                <th class="hdr-sub" colspan="5">rechts / I</th>
                <th class="hdr-sub" colspan="5">links / II</th>
                <th class="hdr-sub" colspan="5">rechts / III</th>
                <th class="hdr-sub" colspan="5">links / IV</th>
            </tr>
            {{-- Row 4: "bei einem Abstand vom Andreaskreuz in Meter" --}}
            <tr>
                <th class="hdr-sub" colspan="10">bei einem Abstand vom Andreaskreuz in Meter</th>
                <th class="hdr-sub" colspan="10">bei einem Abstand vom Andreaskreuz in Meter</th>
            </tr>
            {{-- Row 5: la-Werte --}}
            <tr>
                @foreach(['I','II','III','IV'] as $_q)
                    @foreach([4, 6, 16, 22, 41] as $la)
                        <th class="hdr-la">{{ $la }}</th>
                    @endforeach
                @endforeach
            </tr>
            {{-- Row 6: "Soll-/Istsicht" + r.d.B./l.d.B. + Warnbaken-Typen --}}
            <tr>
                <th class="hdr-sub" colspan="10">Soll-/Istsicht auf die Strecke in m</th>
                <th class="hdr-sub" colspan="10">Soll-/Istsicht auf die Strecke in m</th>
                <th class="hdr-sub">r.d.B.</th><th class="hdr-sub">l.d.B.</th>
                <th class="hdr-sub">r.d.B.</th><th class="hdr-sub">l.d.B.</th>
                <th class="hdr-sub">r.d.B.</th><th class="hdr-sub">l.d.B.</th>
                <th class="hdr-sub">r.d.B.</th><th class="hdr-sub">l.d.B.</th>
                <th class="hdr-sub">r.d.B.</th><th class="hdr-sub">l.d.B.</th>
                <th class="hdr-sub">einstr.<br>75m</th>
                <th class="hdr-sub">zweistr.<br>125m</th>
                <th class="hdr-sub">dreistr.<br>175m</th>
            </tr>
        </thead>
        <tbody>
            @foreach($lineGroup->sortBy('km_position') as $bu)
                @php
                    $ri   = $bu->getSightResultByDirection('ri');
                    $geri = $bu->getSightResultByDirection('geri');

                    // Effective VEÜ per direction
                    $veueRi   = $ri?->veue_current_kmh   ?? $bu->veue_ri_kmh;
                    $veueGeri = $geri?->veue_current_kmh ?? $bu->veue_geri_kmh;

                    $s201   = $bu->getSignByType(\App\Models\InfLevelCrossingSign::TYPE_BILD_201);
                    $s150   = $bu->getSignByType(\App\Models\InfLevelCrossingSign::TYPE_BILD_150);
                    $s151   = $bu->getSignByType(\App\Models\InfLevelCrossingSign::TYPE_BILD_151);
                    $s276   = $bu->getSignByType(\App\Models\InfLevelCrossingSign::TYPE_BILD_276);
                    $s274   = $bu->getSignByType(\App\Models\InfLevelCrossingSign::TYPE_BILD_274);
                    $sSonst = $bu->getSignByType(\App\Models\InfLevelCrossingSign::TYPE_SONSTIGE);
                    $wb1    = $bu->getSignByType(\App\Models\InfLevelCrossingSign::TYPE_WARNBAKE_1);
                    $wb2    = $bu->getSignByType(\App\Models\InfLevelCrossingSign::TYPE_WARNBAKE_2);
                    $wb3    = $bu->getSignByType(\App\Models\InfLevelCrossingSign::TYPE_WARNBAKE_3);
                    $srAny  = $ri ?? $geri;
                    $s150rdb = ($s150 ? ($s150->count_rdb ?? 0) : 0) + ($s151 ? ($s151->count_rdb ?? 0) : 0);
                    $s150ldb = ($s150 ? ($s150->count_ldb ?? 0) : 0) + ($s151 ? ($s151->count_ldb ?? 0) : 0);
                    $wb1cnt  = $wb1 ? (($wb1->count_rdb ?? 0) + ($wb1->count_ldb ?? 0)) : 0;
                    $wb2cnt  = $wb2 ? (($wb2->count_rdb ?? 0) + ($wb2->count_ldb ?? 0)) : 0;
                    $wb3cnt  = $wb3 ? (($wb3->count_rdb ?? 0) + ($wb3->count_ldb ?? 0)) : 0;
                @endphp
                <tr>
                    <td class="left"><strong>{{ $bu->bu_number ?? '–' }}</strong></td>
                    <td class="left" style="font-size:5pt;">{{ str_replace(['wirtschaftsweg_','_'],[' ',' '],$bu->road_type) }}</td>
                    <td>{{ $bu->is_private_way ? 'ja' : '' }}</td>
                    <td class="left" style="font-size:5pt;">{{ $bu->designation ?? '' }}</td>
                    <td class="mono">{{ number_format((float)$bu->km_position, 3, ',', '.') }}</td>
                    <td>
                        <span class="badge {{ in_array($bu->technical_security,['ntg']) ? 'badge-ntg' : (in_array($bu->technical_security,['lzg']) ? 'badge-lzg' : 'badge-ok') }}">
                            {{ strtoupper($bu->technical_security ?? '') }}
                        </span>
                    </td>
                    {{-- 6a: Lf6 Ri --}}
                    <td class="mono">{{ $ri?->lf6_current_km !== null ? number_format((float)$ri->lf6_current_km,3,',','.') : '–' }}</td>
                    {{-- 6b: Lf7 Ri --}}
                    <td class="mono">{{ $ri?->lf7_current_km !== null ? number_format((float)$ri->lf7_current_km,3,',','.') : '–' }}</td>
                    {{-- 6c: Bü4 near Ri --}}
                    <td class="mono">{{ $ri?->bue4_near_current_km !== null ? number_format((float)$ri->bue4_near_current_km,3,',','.') : '–' }}</td>
                    {{-- 6d: Bü4 far Ri --}}
                    <td class="mono">{{ $ri?->bue4_far_current_km !== null ? number_format((float)$ri->bue4_far_current_km,3,',','.') : '–' }}</td>
                    {{-- 6e: VEÜ Ri --}}
                    <td>{{ $veueRi ?? '–' }}</td>
                    {{-- 6f: VEÜ Geri --}}
                    <td>{{ $veueGeri ?? '–' }}</td>
                    {{-- 6g: Bü4 near Geri --}}
                    <td class="mono">{{ $geri?->bue4_near_current_km !== null ? number_format((float)$geri->bue4_near_current_km,3,',','.') : '–' }}</td>
                    {{-- 6h: Bü4 far Geri --}}
                    <td class="mono">{{ $geri?->bue4_far_current_km !== null ? number_format((float)$geri->bue4_far_current_km,3,',','.') : '–' }}</td>
                    {{-- 6i: Lf7 Geri --}}
                    <td class="mono">{{ $geri?->lf7_current_km !== null ? number_format((float)$geri->lf7_current_km,3,',','.') : '–' }}</td>
                    {{-- 6j: Lf6 Geri --}}
                    <td class="mono">{{ $geri?->lf6_current_km !== null ? number_format((float)$geri->lf6_current_km,3,',','.') : '–' }}</td>
                    {{-- 7, 8a: Sperrstrecken --}}
                    <td>{{ $bu->blocking_distance_ldb_m !== null ? number_format((float)$bu->blocking_distance_ldb_m, 0) : '–' }}</td>
                    <td>{{ $bu->blocking_distance_rdb_m !== null ? number_format((float)$bu->blocking_distance_rdb_m, 0) : '–' }}</td>
                    {{-- 9–28: Sicht-Zellen (nl2br converts \n → <br> for DomPDF) --}}
                    @foreach(['I','II','III','IV'] as $q)
                        @foreach([4.0, 6.0, 16.0, 22.0, 41.0] as $la)
                            @php
                                $cv = $bu->getSightCellValue($q, $la);
                                $cs = $bu->getSightCellStatus($q, $la);
                            @endphp
                            <td class="q-{{ $cs }}">{!! nl2br(e($cv)) !!}</td>
                        @endforeach
                    @endforeach
                    {{-- 29: Unübersichtlichkeit --}}
                    <td class="left" style="font-size:5pt;">{{ $bu->visibility_reason ? mb_substr($bu->visibility_reason, 0, 40) : '' }}</td>
                    {{-- 30: Kfz-Kennzahl --}}
                    <td>{{ $bu->vehicle_traffic_k !== null ? number_format((float)$bu->vehicle_traffic_k, 0) : '–' }}</td>
                    {{-- 31: Bild 201 r.d.B. / l.d.B. --}}
                    <td>{{ $s201 ? ($s201->count_rdb ?? 0) : '' }}</td>
                    <td>{{ $s201 ? ($s201->count_ldb ?? 0) : '' }}</td>
                    {{-- 32: Bild 150/151 r.d.B. / l.d.B. --}}
                    <td>{{ $s150rdb > 0 ? $s150rdb : '' }}</td>
                    <td>{{ $s150ldb > 0 ? $s150ldb : '' }}</td>
                    {{-- 33: Bild 276 r.d.B. / l.d.B. --}}
                    <td>{{ $s276 ? ($s276->count_rdb ?? 0) : '' }}</td>
                    <td>{{ $s276 ? ($s276->count_ldb ?? 0) : '' }}</td>
                    {{-- 34: Bild 274 vSt r.d.B. / l.d.B. --}}
                    <td>{{ $srAny?->road_speed_rdb_kmh ? ($srAny->road_speed_rdb_kmh.' km/h') : '' }}</td>
                    <td>{{ $srAny?->road_speed_ldb_kmh ? ($srAny->road_speed_ldb_kmh.' km/h') : '' }}</td>
                    {{-- 35: Sonstige r.d.B. / l.d.B. --}}
                    <td>{{ $sSonst ? ($sSonst->count_rdb ?? 0) : '' }}</td>
                    <td>{{ $sSonst ? ($sSonst->count_ldb ?? 0) : '' }}</td>
                    {{-- 36: Warnbaken einstr. / zweistr. / dreistr. --}}
                    <td>{{ $wb1cnt > 0 ? $wb1cnt : '' }}</td>
                    <td>{{ $wb2cnt > 0 ? $wb2cnt : '' }}</td>
                    <td>{{ $wb3cnt > 0 ? $wb3cnt : '' }}</td>
                    {{-- 37: Bemerkungen --}}
                    <td class="left" style="font-size:5pt;">{{ $bu->remarks ? mb_substr($bu->remarks, 0, 40) : '' }}</td>
                    {{-- 38: BÜ-Nr. --}}
                    <td><strong>{{ $bu->bu_number ?? '–' }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if(!$loop->last)
        <div style="page-break-after: always;"></div>
    @endif
@endforeach

<footer>
    BÜ-Nachweisung gemäß BÜV NE (VDV-Schrift 363) / Ril 815 &nbsp;|&nbsp; Erstellt am {{ $date }}
</footer>
</body>
</html>
