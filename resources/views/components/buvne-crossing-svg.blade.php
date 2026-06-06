{{--
    BÜV NE SVG-Grafik: BÜ-Layout mit Sichtflächen, Signalen und Straße
    Schematische Plan-Darstellung nach BÜV NE / EBO Signalbuch

    @param array $data  Ausgabe von InfBuVneWizard::buildSvgData()

    – Gleis: einfache horizontale Linie durch centerY
    – BÜ immer in der SVG-Mitte
    – Signalpositionen: schematisch, nach km-Reihenfolge sortiert
    – Sichtdreiecke: sa schematisch (fixed scale), la amplified
    – Alle Signale inkl. Schrift 90° gedreht (Ri: UZS, GeRi: gegen UZS)
    – Nahe BÜ: als halbtransparente Geister-Signale mit Beschriftung
--}}
@php
    $crossingKm  = (float) ($data['crossing_km']  ?? 0);
    $signalsRi   = $data['signals_ri']   ?? [];
    $signalsGeri = $data['signals_geri'] ?? [];
    $quadrants   = $data['quadrants']    ?? [];
    $veueRi      = $data['veue_ri_kmh']  ?? null;
    $veueGeri    = $data['veue_geri_kmh'] ?? null;
    $designation = $data['designation']  ?? '';
    $nearbyBue    = $data['nearby_bue']    ?? [];
    $stationStart = $data['station_start'] ?? null;
    $stationEnd   = $data['station_end']   ?? null;

    // ── SVG-Maße ─────────────────────────────────────────────────────────────
    $svgW    = 1100;
    $svgH    = 560;
    $padX    = 50;
    $centerY = 280;

    // BÜ immer in der Mitte
    $crossingX = (float)($svgW / 2);

    // ── Nahe BÜ: km-basierte Skala für deren Darstellung ─────────────────────
    // (0.26 px/m → 1 km = 260 px)
    $axPxPerM  = 0.26;
    $kmToAxX   = fn($km) => $crossingX + ($km - $crossingKm) * 1000.0 * $axPxPerM;

    // ── Sichtdreiecke: schematische Skala ────────────────────────────────────
    $saPxPerM = 0.22;
    $saMaxPx  = 195.0;
    $saToPx   = fn($saM) => min((float)$saM * $saPxPerM, $saMaxPx);

    // la: amplified (max 155 px für la_max=41m → Sehpunkte weiter auseinanderziehen)
    $laMaxPx = 155.0;
    $laToPx  = fn($laM) => min((float)$laM * ($laMaxPx / 41.0), $laMaxPx);

    // ── Kreuzungswinkel (Alpha im QI) ─────────────────────────────────────────
    // Alpha = Winkel zwischen Straße (obere Hälfte, rechts) und Gleisachse im QI.
    // α=90° → senkrecht; α<90° → Straße kippt nach oben-rechts (SVG: CW-Rotation).
    // SVG rotate(90-α): α=90°→0°, α=60°→+30°CW.
    // Road unit vectors in SVG space (Y-down):
    //   rdb lower half: (-cos α, +sin α)  → for α=90°: (0,+1) = straight down
    //   ldb upper half: (+cos α, -sin α)  → for α=90°: (0,-1) = straight up
    $alphaDeg  = max(10.0, min(90.0, (float) ($data['crossing_angle_deg'] ?? 90.0)));
    $alphaRad  = deg2rad($alphaDeg);
    $roadRotDeg = 90.0 - $alphaDeg; // SVG rotate() angle (positive = CW tilt → road tilts right for α<90°)
    // Andreaskreuz offset from track axis: 3.0 m (standard per BÜV NE)
    // $dAkPx: mathematischer Wert in la-Skala – für Sehpunkt-C-Berechnung der Sichtdreiecke
    $dAkM  = 3.0;
    $dAkPx = $dAkM * ($laMaxPx / 41.0);  // ≈ 11.3 px (in la-scale)
    // $akDrawPx: visueller Abstand für das gezeichnete Symbol – größer als der mathematische
    // $dAkPx, damit das Symbol klar auf der Fahrbahn liegt und nicht vom BÜ-Kreis verdeckt wird.
    $akDrawPx = 30.0;
    // Richtungsvektor der unteren Straßenhälfte (rdb) in SVG nach CW-Rotation (90-α)°:
    // SVG rotate(90-α) von (0,+1):  x' = -cos α,  y' = +sin α
    //   α=90°: (-0, +1) = gerade nach unten ✓
    //   α=60°: (-0.5, +0.866) = nach links-unten (Straße kippt rechts → Unterseite geht links) ✓
    // ldb (obere Hälfte): entgegengesetzt → (+cos α, -sin α)

    // ── Straßenbreite ─────────────────────────────────────────────────────────
    $roadW = 110;   // deutlich breiter

    // ── Signal-Y-Positionen (außerhalb Straßenrand) ───────────────────────────
    // Straßenhalbbreite = 55 px → Signale bei ±90 px → klar außerhalb der Straße
    $sigRiCenterY   = $centerY + 90;
    $sigGeriCenterY = $centerY - 90;

    // ── Schematische Signal-X-Slots (sortiert nach km-Reihenfolge) ───────────
    // Approach-Zone: Ri → links (padX+30 … crossingX-110)
    //                GeRi → rechts (crossingX+110 … svgW-padX-30)
    // Lf7+BÜ (Wiedererhöhung): Ausfahrtseite, fester Offset jenseits Straßenrand
    $approachZone = [
        'ri'   => ['start' => $padX + 30,           'end' => $crossingX - 110],
        'geri' => ['start' => $crossingX + 110,     'end' => $svgW - $padX - 30],
    ];
    $exitX = [
        'ri'   => $crossingX + 100,   // Ri-Ausfahrt: rechts, außerhalb Straße
        'geri' => $crossingX - 100,   // GeRi-Ausfahrt: links, außerhalb Straße
    ];

    /**
     * Baut sortierte Approach-Signal-Slots für eine Richtung.
     * Rückgabe: [['type'=>'lf6'|'lf7'|'bue4', 'km'=>..., 'sx'=>..., 'data'=>...], ...]
     */
    $buildSlots = function(array $pos, string $dir) use ($approachZone, $crossingX) {
        $list = [];

        if (!empty($pos['lf6_km'])) {
            $list[] = ['km' => (float)$pos['lf6_km'], 'type' => 'lf6', 'data' => $pos];
        }
        foreach ($pos['bue4_positions']['positions'] ?? [] as $b4) {
            $list[] = ['km' => (float)$b4['km'], 'type' => 'bue4', 'data' => $b4];
        }
        if (!empty($pos['lf7_km'])) {
            $list[] = ['km' => (float)$pos['lf7_km'], 'type' => 'lf7', 'data' => $pos];
        }

        if (empty($list)) return [];

        // Beide Richtungen aufsteigend nach km sortieren:
        // Ri  (Signale links):  kleinste km = weitest vor BÜ = Slot zStart (links)
        // GeRi (Signale rechts): kleinste km = nächste am BÜ = Slot zStart (näher BÜ),
        //                        größte km = weitest vor BÜ = Slot zEnd (ganz rechts) ✓
        usort($list, fn($a, $b) => $a['km'] <=> $b['km']);

        // Gleiche-km-Gruppen (±10 m Toleranz)
        $groups = [];
        foreach ($list as $item) {
            $matched = false;
            foreach ($groups as &$g) {
                if (abs($item['km'] - $g['km_ref']) < 0.010) {
                    $g['items'][] = $item;
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                $groups[] = ['km_ref' => $item['km'], 'items' => [$item]];
            }
        }

        // X-Positionen gleichmäßig über Approach-Zone verteilen
        $ng     = count($groups);
        $zStart = $approachZone[$dir]['start'];
        $zEnd   = $approachZone[$dir]['end'];

        $result = [];
        foreach ($groups as $gi => $grp) {
            // Basis-X der Gruppe
            $baseSx = $ng === 1
                ? ($zStart + $zEnd) / 2.0
                : $zStart + $gi * ($zEnd - $zStart) / ($ng - 1);

            $ni = count($grp['items']);
            foreach ($grp['items'] as $ji => $item) {
                // Kein X-Versatz: gleiche-km-Signale (BÜ4+Lf7) liegen auf verschiedener Y-Höhe
                $result[] = array_merge($item, ['sx' => $baseSx, 'grp_size' => $ni, 'grp_idx' => $ji]);
            }
        }
        return $result;
    };

    $slotsRi   = $buildSlots($signalsRi,   'ri');
    $slotsGeri = $buildSlots($signalsGeri, 'geri');

    // BÜ4-Slot-X je Richtung + vSt → Sichtlinie-Endpunkt auf der Streckenachse
    // Jede BÜ4-Tafel hat eine schematische Slot-X-Position (außerhalb der Straße).
    // Die Sichtlinie endet genau dort (Y = centerY = Gleisebene).
    $bue4SlotX = [];
    foreach ([['ri', $slotsRi], ['geri', $slotsGeri]] as [$sDir, $slots]) {
        foreach ($slots as $slot) {
            if ($slot['type'] === 'bue4') {
                $vst = $slot['data']['vst_kmh'] ?? null;
                if ($vst !== null) {
                    $bue4SlotX[$sDir][(int)$vst] = (float)$slot['sx'];
                } elseif (empty($bue4SlotX[$sDir])) {
                    // Einzeltafel (Zweipunktoption) – kein vSt → als Fallback speichern
                    $bue4SlotX[$sDir][0] = (float)$slot['sx'];
                }
            }
        }
    }

    // ── Statusfarben (kräftigere Farben für bessere Sichtbarkeit) ────────────
    $qFill = fn($s) => match($s) {
        'green'  => 'rgba(22,163,74,0.35)',
        'yellow' => 'rgba(217,119,6,0.35)',
        'red'    => 'rgba(220,38,38,0.38)',
        default  => 'rgba(156,163,175,0.15)',
    };
    $qStroke = fn($s) => match($s) {
        'green'  => '#15803d',
        'yellow' => '#b45309',
        'red'    => '#b91c1c',
        default  => '#9ca3af',
    };
@endphp

{{-- ══ Zoom-Wrapper (Alpine.js) ══ --}}
<div x-data="{ zoom: 1.0, showLegend: false }"
     class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

    {{-- Zoom-Steuerung --}}
    <div class="flex items-center gap-1 px-3 py-2 bg-gray-50 border-b border-gray-200 select-none">
        <span class="text-xs font-semibold text-gray-500 mr-1">Zoom:</span>
        <button @click="zoom = Math.max(0.3, parseFloat((zoom - 0.2).toFixed(1)))"
                class="w-7 h-7 flex items-center justify-center text-base font-bold bg-white border border-gray-300 rounded hover:bg-gray-100 leading-none">−</button>
        <span x-text="Math.round(zoom * 100) + '%'"
              class="w-12 text-center text-sm text-gray-700 font-mono tabular-nums"></span>
        <button @click="zoom = Math.min(5.0, parseFloat((zoom + 0.2).toFixed(1)))"
                class="w-7 h-7 flex items-center justify-center text-base font-bold bg-white border border-gray-300 rounded hover:bg-gray-100 leading-none">+</button>
        <button @click="zoom = 1.0"   class="px-2 py-1 text-xs bg-white border border-gray-300 rounded hover:bg-gray-100 ml-1">1:1</button>
        <button @click="zoom = 0.55"  class="px-2 py-1 text-xs bg-white border border-gray-300 rounded hover:bg-gray-100">Übersicht</button>
        <button @click="zoom = 2.0"   class="px-2 py-1 text-xs bg-white border border-gray-300 rounded hover:bg-gray-100">Detail</button>
        <button @click="showLegend = !showLegend"
                :class="showLegend ? 'bg-blue-50 border-blue-300 text-blue-700' : 'bg-white border-gray-300 text-gray-600'"
                class="ml-2 px-2 py-1 text-xs border rounded hover:bg-gray-100 transition-colors"
                x-text="showLegend ? 'Legende ▲' : 'Legende ▼'"></button>
        <span class="ml-auto text-xs text-gray-400 italic">Schematisch · Signale 90° gedreht</span>
    </div>

    {{-- SVG-Bereich --}}
    <div class="overflow-auto" style="max-height: 560px;">
        <div :style="`transform: scale(${zoom}); transform-origin: top left;
                      width: {{ $svgW }}px; height: {{ $svgH }}px; display: block;`">

<svg xmlns="http://www.w3.org/2000/svg"
     viewBox="0 0 {{ $svgW }} {{ $svgH }}"
     width="{{ $svgW }}" height="{{ $svgH }}"
     font-family="ui-monospace,SFMono-Regular,monospace"
     font-size="11">

    {{-- ══ Zeichen 201-50 „Andreaskreuz" – amtliche Pfade ohne Bemaßung ══ --}}
    {{-- Koordinaten: Original-SVG-Koordinatensystem, zentriert auf (380.5, 568.5). --}}
    {{-- Transform: Zentrieren auf (0,0), Y-Flip für SVG-Konvention, ca. 20×28 px. --}}
    <defs>
        <g id="buvne-ak-sign" transform="scale(0.0154,-0.0154) translate(-380.5,-568.5)">
            <path fill="#000000" fill-rule="evenodd"
                  d="m 292.488,866.726 -124.711,-72 130.301,-225.68 -130.219,-225.547 124.707,-72 88.653,153.547 88.008,-152.434 124.707,72 -129.579,224.434 129.657,224.566 -124.707,72 -88.086,-152.566 -88.731,153.68 z"/>
            <path fill="#ffffff" fill-rule="evenodd"
                  d="M 289.066,870.503 L 166.355,799.659 299.461,569.108 163.984,334.456 286.691,263.612 381.27,427.421 475.211,264.706 597.922,335.55 463.074,569.112 l 134.11,232.285 -122.711,70.84 -93.203,-161.429 -92.204,159.699 0,-0.004 z"/>
            <path fill="#c1121c" fill-rule="evenodd"
                  d="m 588.801,65.499 124.711,72 -120,207.848 -124.551,-72.278 119.84,-207.57 z"/>
            <path fill="#c1121c" fill-rule="evenodd"
                  d="m 293.59,273.265 -124.711,72 -120,-207.844 124.711,-72 120,207.844 z"/>
            <path fill="#c1121c" fill-rule="evenodd"
                  d="m 168.797,792.96 124.715,72 -120.004,207.848 -124.551,-72.278 119.84,-207.57 z"/>
            <path fill="#c1121c" fill-rule="evenodd"
                  d="m 713.59,1000.726 -124.707,72 -120.004,-207.844 124.711,-72 c 41.738,72.305 84.277,145.965 120,207.844 z"/>
        </g>
    </defs>

    <rect width="{{ $svgW }}" height="{{ $svgH }}" fill="#f9fafb" rx="8"/>

    {{-- Titel --}}
    <text x="{{ $svgW/2 }}" y="19" text-anchor="middle" font-size="13" font-weight="bold" fill="#111827">
        BÜ-Sichtflächen: {{ $designation }}
    </text>
    <text x="{{ $svgW/2 }}" y="33" text-anchor="middle" font-size="9" fill="#6b7280">
        km {{ number_format($crossingKm, 3, ',', '.') }} ·
        Schematische Darstellung · Signalpositionen nicht maßstäblich
    </text>

    {{-- ══ Straße (Streifen mit Kreuzungswinkel Alpha) ══ --}}
    @php $roadTop = 42; $roadBot = $svgH - 36; @endphp
    {{-- Alles in einem rotierten Gruppen-Element, damit der Winkel korrekt angezeigt wird --}}
    <g transform="rotate({{ $roadRotDeg }}, {{ $crossingX }}, {{ $centerY }})">
        <rect x="{{ $crossingX - $roadW/2 }}" y="{{ $roadTop }}"
              width="{{ $roadW }}" height="{{ $roadBot - $roadTop }}"
              fill="#d1d5db" stroke="#9ca3af" stroke-width="1.5" opacity="0.85"/>
        {{-- Fahrbahnmitte --}}
        <line x1="{{ $crossingX }}" y1="{{ $roadTop }}"
              x2="{{ $crossingX }}" y2="{{ $roadBot }}"
              stroke="#fbbf24" stroke-width="2" stroke-dasharray="12 7" opacity="0.8"/>
        <text x="{{ $crossingX }}" y="{{ $roadTop + 13 }}" text-anchor="middle" fill="#6b7280" font-size="11">↑</text>
        <text x="{{ $crossingX }}" y="{{ $roadBot - 2 }}"  text-anchor="middle" fill="#6b7280" font-size="11">↓</text>
        {{-- Winkel-Label bei schräger Kreuzung --}}
        @if(abs($roadRotDeg) > 0.5)
            <text x="{{ $crossingX + $roadW/2 + 5 }}" y="{{ $centerY - 4 }}"
                  text-anchor="start" fill="#4b5563" font-size="8">α={{ number_format($alphaDeg, 0) }}°</text>
        @endif
    </g>

    {{-- ══ Sichtflächen-Dreiecke je Quadrant (PASS 1: nur Füllflächen) ══ --}}
    {{-- Begrenzungslinien werden NACH dem Gleis gezeichnet (Pass 2) --}}
    @php
        // Bereits bemaßte la-Werte je Straßenseite (verhindert Doppelstempel)
        $laShownRdb = [];  // rdb → rechts der Straße
        $laShownLdb = [];  // ldb → links der Straße
        $dimOffsetRdb = 0; // Staffel-Offset für mehrere la-Werte pro Seite
        $dimOffsetLdb = 0;
        // Sammelt alle Begrenzungslinien-Koordinaten für Pass 2
        $boundingLines = [];
    @endphp
    @foreach($quadrants as $q => $qd)
        @php
            $isRi  = in_array($q, ['I', 'II']);
            // rdb/ldb relativ zur Fahrtrichtung:
            // Ri:   QI=rdb (unten), QII=ldb (oben)
            // GeRi: QIII=rdb → in Plan-Ansicht OBEN (Richtung gespiegelt!), QIV=ldb → UNTEN
            // → isRdb steuert cy: true=unten, false=oben
            $isRdb = in_array($q, ['I', 'IV']);

            $qRows = $qd['rows'] ?? [];
            if (empty($qRows) && isset($qd['sa_ist_m']) && (float)$qd['sa_ist_m'] > 0) {
                $qRows = [[
                    'vst_kmh'   => null,
                    'sa_ist_m'  => (float)$qd['sa_ist_m'],
                    'sa_soll_m' => isset($qd['sa_soll_m']) ? (float)$qd['sa_soll_m'] : null,
                    'la_m'      => (float)($qd['la_m'] ?? 12.0),
                    'status'    => $qd['status'] ?? 'gray',
                ]];
            }
        @endphp
        @foreach($qRows as $rIdx => $qRow)
            @if(empty($qRow['sa_ist_m']) || (float)$qRow['sa_ist_m'] <= 0) @continue @endif
            @php
                $saXpx = $saToPx((float)$qRow['sa_ist_m']); // noch für sa-Soll-Hilfslinie genutzt
                $laYpx = $laToPx((float)($qRow['la_m'] ?? 12.0));
                $ax = $crossingX; $ay = $centerY;

                // Sichtpunkt B: Slot-X-Position der BÜ4-Tafel (schematisch, außerhalb Straße)
                // → gleiche X-Position wie das gezeichnete Signal-Symbol
                $vst    = (int)($qRow['vst_kmh'] ?? 0);
                $qDirSl = $isRi ? 'ri' : 'geri';
                // ta(vSt ≥ 50) = ta(50) nach BÜV NE Anlage 3 → vSt=70/80/… auf Slot für 50 normieren
                $vstNorm = $vst >= 50 ? 50 : $vst;
                $bx = $bue4SlotX[$qDirSl][$vst]         // exakter Treffer
                    ?? $bue4SlotX[$qDirSl][$vstNorm]    // normiert (z.B. vSt=70 → 50)
                    ?? $bue4SlotX[$qDirSl][0]           // Einzeltafel-Fallback
                    ?? $crossingX + ($isRi ? -$saXpx : $saXpx); // letzter Fallback
                $by = $centerY;  // Gleisebene (Y = Streckenachse)

                // Sehpunkt C: la-Abstand vom Andreaskreuz entlang der (angewinkelten) Straße
                // Andreaskreuz liegt $dAkPx vom Gleismittelpunkt; C liegt weitere $laYpx davon entfernt.
                // QI-Konvention: rdb=(-cos α, +sin α), ldb=(+cos α, -sin α)  [SVG, Y-down]
                $dSign = $isRdb ? 1 : -1;  // +1=rdb, -1=ldb (für Y-Vorzeichen)
                $cx = $crossingX + (-$dSign) * cos($alphaRad) * ($dAkPx + $laYpx);
                $cy = $centerY   + $dSign    * sin($alphaRad) * ($dAkPx + $laYpx);
                $rSt    = $qRow['status'] ?? 'gray';
                $fill   = $qFill($rSt);
                $stroke = $qStroke($rSt);
                $opac   = count($qRows) > 1 ? max(0.45, 0.95 - $rIdx * 0.25) : 1.0;
                $qRowSoll = isset($qRow['sa_soll_m']) ? (float)$qRow['sa_soll_m'] : null;
                // Label weit außerhalb der Sichtfläche, mit Zuordnungslinie
                $hpMidX = ($bx + $cx) / 2;
                $hpMidY = ($by + $cy) / 2;   // Mittelpunkt der Hypotenuse B-C
                // Normalenvektor vom BÜ-Zentrum weg normieren
                $dvX = $hpMidX - $crossingX; $dvY = $hpMidY - $centerY;
                $dvLen = max(1, sqrt($dvX*$dvX + $dvY*$dvY));
                // Label 100 px außerhalb der Hypotenuse-Mitte platzieren
                $lblOffset = 100;
                $lblX  = $hpMidX + ($dvX / $dvLen) * $lblOffset;
                $lblY  = $hpMidY + ($dvY / $dvLen) * $lblOffset + $rIdx * 14;
                $lblAnchor = $isRi ? 'end' : 'start';

                // Begrenzungslinie für Pass 2 (nach Gleiszeichnung) sammeln
                $boundingLines[] = [
                    'bx' => $bx, 'by' => $by,  // Sichtpunkt auf Strecke
                    'cx' => $cx, 'cy' => $cy,  // Sehpunkt auf Straße
                    'stroke' => $stroke,
                    'nRows'  => count($qRows),
                    'q' => $q,
                ];
            @endphp
            {{-- PASS 1: Füllung + dünne Achsenkanten (ohne Begrenzungslinie) --}}
            <polygon points="{{ $ax }},{{ $ay }} {{ $bx }},{{ $by }} {{ $cx }},{{ $cy }}"
                     fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="0.5"
                     stroke-linejoin="round" opacity="{{ $opac }}"/>

            {{-- la-Bemaßung entlang der Straße (nur einmal je la-Wert und Seite) --}}
            @php
                $laVal = round((float)($qRow['la_m'] ?? 12.0), 1);
                $laKey = (string)$laVal;
                $alreadyShown = $isRdb ? in_array($laKey, $laShownRdb) : in_array($laKey, $laShownLdb);
            @endphp
            @if(!$alreadyShown && $laYpx > 4)
                @php
                    // Bemaßungslinie: parallel zur Straße (angewinkelt), außerhalb des Fahrbahnrands.
                    // Startpunkt: Andreaskreuz-Position (3 m vom Gleis). Endpunkt: Sehpunkt C.
                    //
                    // Straßen-Einheitsvektor für diese Seite (SVG-Koordinaten, Y-down, QI-Konvention):
                    //   rdb: (-cos α, +sin α),  ldb: (+cos α, -sin α)
                    $roadUX = $isRdb ? -cos($alphaRad) :  cos($alphaRad);
                    $roadUY = $isRdb ?  sin($alphaRad) : -sin($alphaRad);
                    // Senkrechter Einheitsvektor (CW 90°, nach außen):
                    //   rdb: (+sin α, +cos α),  ldb: (-sin α, -cos α)
                    $perpX = $isRdb ?  sin($alphaRad) : -sin($alphaRad);
                    $perpY = $isRdb ?  cos($alphaRad) : -cos($alphaRad);
                    // Offset von der Straßenmitte nach außen
                    $dimOffsetAmt = $roadW / 2 + 10 + ($isRdb ? $dimOffsetRdb : $dimOffsetLdb) * 18;
                    if ($isRdb) {
                        $laShownRdb[] = $laKey; $dimOffsetRdb++;
                    } else {
                        $laShownLdb[] = $laKey; $dimOffsetLdb++;
                    }
                    // Andreaskreuz-Position im SVG
                    $akDimX = $crossingX + $roadUX * $dAkPx;
                    $akDimY = $centerY   + $roadUY * $dAkPx;
                    // Dimension-Linienpunkte: AK → C, seitlich versetzt
                    $dimAkX = $akDimX + $perpX * $dimOffsetAmt;
                    $dimAkY = $akDimY + $perpY * $dimOffsetAmt;
                    $dimCpX = $cx     + $perpX * $dimOffsetAmt;
                    $dimCpY = $cy     + $perpY * $dimOffsetAmt;
                    $dimMidX = ($dimAkX + $dimCpX) / 2;
                    $dimMidY = ($dimAkY + $dimCpY) / 2;
                    // Label-Ausrichtung: rechts/links vom Senkrecht-Versatz
                    $dimLblAnchor = $perpX >= 0 ? 'start' : 'end';
                    $txtOfsX = $perpX * 6;
                    $txtOfsY = $perpY * 6 + 4;
                @endphp
                {{-- Bemaßungslinie (AK → Sehpunkt C, parallel zur Straße) --}}
                <line x1="{{ $dimAkX }}" y1="{{ $dimAkY }}" x2="{{ $dimCpX }}" y2="{{ $dimCpY }}"
                      stroke="#4b5563" stroke-width="1" stroke-dasharray="3 2" opacity="0.8"/>
                {{-- Querstrich am Andreaskreuz-Ende --}}
                <line x1="{{ $dimAkX - $perpX * 5 }}" y1="{{ $dimAkY - $perpY * 5 }}"
                      x2="{{ $dimAkX + $perpX * 5 }}" y2="{{ $dimAkY + $perpY * 5 }}"
                      stroke="#4b5563" stroke-width="1" opacity="0.8"/>
                {{-- Querstrich am Sehpunkt-Ende --}}
                <line x1="{{ $dimCpX - $perpX * 5 }}" y1="{{ $dimCpY - $perpY * 5 }}"
                      x2="{{ $dimCpX + $perpX * 5 }}" y2="{{ $dimCpY + $perpY * 5 }}"
                      stroke="#4b5563" stroke-width="1" opacity="0.8"/>
                {{-- Label mit weißem Halo --}}
                <text x="{{ $dimMidX + $txtOfsX }}" y="{{ $dimMidY + $txtOfsY }}"
                      text-anchor="{{ $dimLblAnchor }}" fill="#374151" font-size="8"
                      stroke="white" stroke-width="2.5" paint-order="stroke">la={{ $laVal }}m</text>
                @if($qRow['vst_kmh'] !== null)
                    <text x="{{ $dimMidX + $txtOfsX }}" y="{{ $dimMidY + $txtOfsY + 10 }}"
                          text-anchor="{{ $dimLblAnchor }}" fill="#6b7280" font-size="7"
                          stroke="white" stroke-width="2" paint-order="stroke">(vSt={{ $qRow['vst_kmh'] }})</text>
                @endif
            @endif

            {{-- Zuordnungslinie: Hypotenuse-Mitte → Label --}}
            @php
                // Linie endet kurz vor der Label-Textposition
                $ldrEndX = $hpMidX + ($dvX / $dvLen) * ($lblOffset - 3);
                $ldrEndY = $hpMidY + ($dvY / $dvLen) * ($lblOffset - 3) + $rIdx * 14;
            @endphp
            <line x1="{{ $hpMidX }}" y1="{{ $hpMidY }}"
                  x2="{{ $ldrEndX }}" y2="{{ $ldrEndY }}"
                  stroke="{{ $stroke }}" stroke-width="0.8" stroke-dasharray="4 2" opacity="0.75"/>
            <circle cx="{{ $hpMidX }}" cy="{{ $hpMidY }}" r="2.5"
                    fill="{{ $stroke }}" opacity="0.65"/>

            {{-- Label mit weißem Halo für Lesbarkeit --}}
            @php
                $lblLine1 = 'Q'.$q.($qRow['vst_kmh'] !== null ? ' vSt='.$qRow['vst_kmh'] : '').': '.number_format((float)$qRow['sa_ist_m'], 0).'m';
            @endphp
            <text x="{{ $lblX }}" y="{{ $lblY }}" text-anchor="{{ $lblAnchor }}"
                  fill="{{ $stroke }}" font-size="9" font-weight="bold"
                  stroke="white" stroke-width="3" paint-order="stroke">{{ $lblLine1 }}</text>
            @if($qRowSoll !== null)
                <text x="{{ $lblX }}" y="{{ $lblY + 11 }}" text-anchor="{{ $lblAnchor }}"
                      fill="{{ $stroke }}" font-size="8"
                      stroke="white" stroke-width="2.5" paint-order="stroke">Soll: {{ number_format($qRowSoll, 0) }}m</text>
            @endif
        @endforeach
    @endforeach

    {{-- ══ Gleis (einfache Linie) ══ --}}
    <line x1="{{ $padX }}" y1="{{ $centerY }}"
          x2="{{ $svgW - $padX }}" y2="{{ $centerY }}"
          stroke="#1f2937" stroke-width="4"/>

    {{-- ══ PASS 2: Begrenzungslinien + Endpunkt-Marker (über allem anderen) ══ --}}
    {{-- Sehpunkt (C) = Fahrers Augenposition auf der Straße (la vom BÜ)      --}}
    {{-- Sichtpunkt (B) = Punkt auf der Strecke, der gerade noch sichtbar ist  --}}
    @foreach($boundingLines as $bl)
        @php
            $blW = $bl['nRows'] > 1 ? 2.0 : 2.5;
        @endphp
        {{-- Weißer Halo damit die Linie immer sichtbar bleibt --}}
        <line x1="{{ $bl['cx'] }}" y1="{{ $bl['cy'] }}" x2="{{ $bl['bx'] }}" y2="{{ $bl['by'] }}"
              stroke="white" stroke-width="{{ $blW + 3 }}" stroke-linecap="round"/>
        {{-- Eigentliche Begrenzungslinie --}}
        <line x1="{{ $bl['cx'] }}" y1="{{ $bl['cy'] }}" x2="{{ $bl['bx'] }}" y2="{{ $bl['by'] }}"
              stroke="{{ $bl['stroke'] }}" stroke-width="{{ $blW }}" stroke-linecap="round"/>
        {{-- Sehpunkt (C): gefüllter Kreis auf der Straße --}}
        <circle cx="{{ $bl['cx'] }}" cy="{{ $bl['cy'] }}" r="4.5"
                fill="{{ $bl['stroke'] }}" stroke="white" stroke-width="1.5"/>
        {{-- Sichtpunkt (B): gefüllter Kreis auf der Strecke --}}
        <circle cx="{{ $bl['bx'] }}" cy="{{ $bl['by'] }}" r="4.5"
                fill="{{ $bl['stroke'] }}" stroke="white" stroke-width="1.5"/>
    @endforeach

    {{-- ══ Betriebsstellen-Pfeile an den Gleisenden ══ --}}
    @php
        $bsStartLabel = $stationStart ? ('← ' . $stationStart) : '← GeRi';
        $bsEndLabel   = $stationEnd   ? ($stationEnd . ' →')   : 'Ri →';
        // Mehrzeilig wenn Name zu lang (>14 Zeichen umbrechen)
        $bsStartLines = mb_strlen($bsStartLabel) > 16
            ? ['←', mb_substr($bsStartLabel, 2)]
            : [$bsStartLabel];
        $bsEndLines = mb_strlen($bsEndLabel) > 16
            ? [mb_substr($bsEndLabel, 0, -2), '→']
            : [$bsEndLabel];
    @endphp
    {{-- Betriebsstelle links: OBERHALB des Gleises, am linken Rand --}}
    @foreach($bsStartLines as $li => $bsLine)
        <text x="{{ $padX + 8 }}" y="{{ $centerY - 14 - (count($bsStartLines) - 1 - $li) * 11 }}"
              fill="#374151" font-size="9" font-weight="bold" text-anchor="start"
              stroke="white" stroke-width="2.5" paint-order="stroke">{{ $bsLine }}</text>
    @endforeach
    {{-- Betriebsstelle rechts: UNTERHALB des Gleises, am rechten Rand --}}
    @foreach($bsEndLines as $li => $bsLine)
        <text x="{{ $svgW - $padX - 8 }}" y="{{ $centerY + 18 + $li * 11 }}"
              fill="#374151" font-size="9" font-weight="bold" text-anchor="end"
              stroke="white" stroke-width="2.5" paint-order="stroke">{{ $bsLine }}</text>
    @endforeach

    {{-- ══ BÜ-Kreuzungspunkt (kleiner Marker auf Gleisachse) ══ --}}
    <circle cx="{{ $crossingX }}" cy="{{ $centerY }}" r="4"
            fill="#dc2626" stroke="white" stroke-width="1.5" opacity="0.95"/>

    {{-- ══ Andreaskreuze (Zeichen 201-50) an den Fahrbahnrändern ══ --}}
    {{-- 4 Schilder: je 2 pro Zufahrtsseite (rdb/ldb), außerhalb des Fahrbahnrands. --}}
    {{-- $akAlong = $dAkPx: Schildposition exakt am la-Startpunkt (3 m vom Gleismittelpunkt). --}}
    @php
        $akEdgeOff = $roadW / 2 + 8;   // px: Schildmitte außerhalb Fahrbahnrand
        $akAlong   = $dAkPx;           // px: Abstand entlang Straße = la-Startpunkt (3 m)
        $akBase    = "translate({$crossingX},{$centerY}) rotate({$roadRotDeg})";
        $akPositions = [
            [-$akEdgeOff,  $akAlong],  // rdb links
            [ $akEdgeOff,  $akAlong],  // rdb rechts
            [-$akEdgeOff, -$akAlong],  // ldb links
            [ $akEdgeOff, -$akAlong],  // ldb rechts
        ];
    @endphp
    @foreach($akPositions as [$akTx, $akTy])
        <use href="#buvne-ak-sign"
             transform="{{ $akBase }} translate({{ round($akTx,1) }},{{ round($akTy,1) }})"/>
    @endforeach


    {{-- ══ Nahe BÜ (halbtransparent, km-basierte X-Positionen) ══ --}}
    @foreach($nearbyBue as $nb)
        @php
            $nbX = $kmToAxX((float)$nb['km']);
            if ($nbX < $padX + 10 || $nbX > $svgW - $padX - 10) continue;
            $nbLabel = $nb['designation'] ?? ('km ' . number_format((float)$nb['km'], 3, ',', '.'));
        @endphp
        {{-- Gleis-Marker für nahen BÜ --}}
        <circle cx="{{ $nbX }}" cy="{{ $centerY }}" r="7" fill="#f59e0b" opacity="0.5" stroke="#d97706" stroke-width="1.5"/>
        <line x1="{{ $nbX-4 }}" y1="{{ $centerY-4 }}" x2="{{ $nbX+4 }}" y2="{{ $centerY+4 }}" stroke="white" stroke-width="1.5" opacity="0.8"/>
        <line x1="{{ $nbX+4 }}" y1="{{ $centerY-4 }}" x2="{{ $nbX-4 }}" y2="{{ $centerY+4 }}" stroke="white" stroke-width="1.5" opacity="0.8"/>
        <text x="{{ $nbX }}" y="{{ $centerY - 11 }}"
              text-anchor="middle" fill="#92400e" font-size="8" opacity="0.85">{{ $nbLabel }}</text>

        {{-- Ri-Signale des nahen BÜ --}}
        @foreach([['ri', +1, $sigRiCenterY], ['geri', -1, $sigGeriCenterY]] as [$nbDir, $nbYDir, $nbSigCY])
            @php
                $nbDirData = $nb[$nbDir] ?? [];
                $nbRotDeg  = $nbYDir > 0 ? 90 : -90;
            @endphp

            {{-- Lf6 --}}
            @if(!empty($nbDirData['lf6_km']))
                @php
                    $nbSx = $kmToAxX((float)$nbDirData['lf6_km']);
                    $nbMT = $nbSigCY - $nbYDir * 14;
                @endphp
                <line x1="{{ $nbSx }}" y1="{{ $centerY }}" x2="{{ $nbSx }}" y2="{{ $nbMT }}"
                      stroke="#6b7280" stroke-width="1.5" opacity="0.45"/>
                <g transform="rotate({{ $nbRotDeg }}, {{ $nbSx }}, {{ $nbSigCY }})" opacity="0.45">
                    <polygon points="{{ $nbSx-11 }},{{ $nbSigCY-9 }} {{ $nbSx+11 }},{{ $nbSigCY-9 }} {{ $nbSx }},{{ $nbSigCY+9 }}"
                             fill="#fde68a" stroke="#92400e" stroke-width="1.5" stroke-linejoin="round"/>
                </g>
                <text x="{{ $nbSx }}" y="{{ $nbSigCY + $nbYDir * 26 }}"
                      text-anchor="middle" fill="#92400e" font-size="7" opacity="0.7">Lf6</text>
            @endif

            {{-- Lf7 --}}
            @if(!empty($nbDirData['lf7_km']))
                @php
                    $nbSx = $kmToAxX((float)$nbDirData['lf7_km']);
                    $nbMT = $nbSigCY - $nbYDir * 11;
                @endphp
                <line x1="{{ $nbSx }}" y1="{{ $centerY }}" x2="{{ $nbSx }}" y2="{{ $nbMT }}"
                      stroke="#6b7280" stroke-width="1.5" opacity="0.45"/>
                <g transform="rotate({{ $nbRotDeg }}, {{ $nbSx }}, {{ $nbSigCY }})" opacity="0.45">
                    <rect x="{{ $nbSx-9 }}" y="{{ $nbSigCY-12 }}" width="18" height="24"
                          fill="#fff" stroke="#6b7280" stroke-width="1.5"/>
                </g>
                <text x="{{ $nbSx }}" y="{{ $nbSigCY + $nbYDir * 26 }}"
                      text-anchor="middle" fill="#6b7280" font-size="7" opacity="0.7">Lf7</text>
            @endif

            {{-- Lf7+BÜ --}}
            @if(!empty($nbDirData['lf7_bue_km']))
                @php $nbSx = $kmToAxX((float)$nbDirData['lf7_bue_km']); @endphp
                <line x1="{{ $nbSx }}" y1="{{ $centerY }}" x2="{{ $nbSx }}" y2="{{ $nbSigCY - $nbYDir*11 }}"
                      stroke="#6b7280" stroke-width="1.5" opacity="0.45"/>
                <g transform="rotate({{ $nbRotDeg }}, {{ $nbSx }}, {{ $nbSigCY }})" opacity="0.45">
                    <rect x="{{ $nbSx-9 }}" y="{{ $nbSigCY-16 }}" width="18" height="20" fill="#fff" stroke="#6b7280" stroke-width="1.5"/>
                    <rect x="{{ $nbSx-11 }}" y="{{ $nbSigCY+4 }}" width="22" height="10" fill="#fff" stroke="#6b7280" stroke-width="1"/>
                </g>
                <text x="{{ $nbSx }}" y="{{ $nbSigCY + $nbYDir * 26 }}"
                      text-anchor="middle" fill="#6b7280" font-size="7" opacity="0.7">Lf7+BÜ</text>
            @endif
        @endforeach
    @endforeach

    {{-- ══ Aktuelle BÜ-Signale (km-sortierte schematische Positionen) ══ --}}
    @foreach([
        ['ri',   $signalsRi,   $slotsRi,   +1, $sigRiCenterY],
        ['geri', $signalsGeri, $slotsGeri, -1, $sigGeriCenterY],
    ] as [$dir, $pos, $slots, $yDir, $sigCY])

        @if(empty($pos)) @continue @endif

        @if(!empty($pos['no_signals_needed']) && $pos['no_signals_needed'])
            @php $noX = $dir === 'ri' ? $crossingX - 150 : $crossingX + 150; @endphp
            <text x="{{ $noX }}" y="{{ $sigCY }}"
                  text-anchor="middle" fill="#16a34a" font-size="9" font-weight="bold">✓ keine Signale nötig</text>
            @continue
        @endif

        @php
            $mastBase = $centerY;
            $rotDeg   = $yDir > 0 ? 90 : -90;
        @endphp

        {{-- Precompute Slot-Metadaten (Stapelung + Label-Zuordnung) --}}
        @php
            $stackStep     = 22;   // px zwischen gestapelten Signalen gleichen Typs
            $lblDistY      = 10;
            $shownKmAtSx   = [];
            $typeIdxAtSx   = [];   // ['sxKey_type' => count]
            $slotsComputed = [];

            // Hilfsfunktion: Geschwindigkeit als Anzeigewert (25→2.5, 80→8)
            $fmtSpd = fn($spd) => is_numeric($spd)
                ? rtrim(rtrim(number_format((float)$spd / 10.0, 1), '0'), '.')
                : (string)$spd;

            foreach ($slots as $slot) {
                $sx      = (float)$slot['sx'];
                $sxKey   = (int)round($sx);
                $type    = $slot['type'];
                $grpSize = $slot['grp_size'] ?? 1;
                $grpIdx  = $slot['grp_idx']  ?? 0;

                // Typ-interner Index (für Stapelung gleicher Signaltypen)
                $tKey    = $sxKey . '_' . $type;
                $typeIdx = $typeIdxAtSx[$tKey] ?? 0;
                $typeIdxAtSx[$tKey] = $typeIdx + 1;

                // Y-Mittelpunkt für Lf-Signale (stapelbar)
                $adjCY = ($type === 'lf6' || $type === 'lf7')
                    ? $sigCY + $yDir * $typeIdx * $stackStep
                    : $sigCY;   // BÜ4 verwendet centerY intern

                // km-Label: nur beim letzten Signal der Gruppe (äußerstes)
                $isOutermost = ($grpIdx === $grpSize - 1);
                $showKmLabel = $isOutermost && !in_array($sxKey, $shownKmAtSx);
                if ($showKmLabel) $shownKmAtSx[] = $sxKey;

                // Zuordnungsstrich entfällt bei Gruppen (grp_size > 1)
                $showZuordnung = ($grpSize === 1);

                $slotsComputed[] = compact(
                    'slot', 'sx', 'type', 'adjCY', 'typeIdx',
                    'grpSize', 'grpIdx', 'isOutermost',
                    'showKmLabel', 'showZuordnung'
                );
            }
        @endphp

        {{-- PASS 1: Text-Labels (liegen unter den Signalformen) --}}
        @foreach($slotsComputed as $sc)
            @php
                $sx          = $sc['sx'];
                $sdat        = $sc['slot']['data'];
                $adjCY       = $sc['adjCY'];
                $isOutermost = $sc['isOutermost'];
                $showKmLabel = $sc['showKmLabel'];
                $grpSize     = $sc['grpSize'];
                $typeIdx     = $sc['typeIdx'];
            @endphp

            @if($sc['type'] === 'lf6')
                @php
                    $spdN6 = $fmtSpd($sdat['lf6_speed_kmh'] ?? 0);
                    $th6   = max(14, (int)ceil(strlen($spdN6) * 5.5) + 5);
                    $tw6   = max(16, (int)round($th6 * 1.14));
                    $totalOfType = $typeIdxAtSx[(int)round($sx) . '_lf6'] ?? 1;
                    $outmostCY   = $sigCY + $yDir * ($totalOfType - 1) * $stackStep;
                    $outTxtY     = $outmostCY + $yDir * ($tw6 / 2 + $lblDistY);
                @endphp
                @if($isOutermost)
                    @if($showKmLabel)
                        <text x="{{ $sx }}" y="{{ $outTxtY }}"
                              text-anchor="middle" fill="#9ca3af" font-size="8">{{ number_format(abs($sdat['lf6_dist_m'] ?? 0)) }}m</text>
                        <text x="{{ $sx }}" y="{{ $outTxtY + $yDir*8 }}"
                              text-anchor="middle" fill="#6b7280" font-size="7">km {{ number_format((float)$sdat['lf6_km'], 3, ',', '.') }}</text>
                    @endif
                    <text x="{{ $sx }}" y="{{ $outTxtY + $yDir*16 }}"
                          text-anchor="middle" fill="#374151" font-size="8" font-weight="bold">Lf 6</text>
                @endif

            @elseif($sc['type'] === 'lf7')
                @php
                    $spdN7 = $fmtSpd($sdat['lf7_speed_kmh'] ?? ($sdat['lf6_speed_kmh'] ?? 0));
                    $rh7   = max(18, (int)ceil(strlen($spdN7) * 7) + 4);
                    $rw7   = max(14, (int)round($rh7 * 0.78));
                    $totalOfType = $typeIdxAtSx[(int)round($sx) . '_lf7'] ?? 1;
                    $outmostCY   = $sigCY + $yDir * ($totalOfType - 1) * $stackStep;
                    $outTxtY     = $outmostCY + $yDir * ($rw7 / 2 + $lblDistY);
                @endphp
                @if($isOutermost)
                    @if($showKmLabel)
                        <text x="{{ $sx }}" y="{{ $outTxtY }}"
                              text-anchor="middle" fill="#9ca3af" font-size="8">{{ number_format(abs($sdat['lf7_dist_m'] ?? 0)) }}m</text>
                        <text x="{{ $sx }}" y="{{ $outTxtY + $yDir*8 }}"
                              text-anchor="middle" fill="#6b7280" font-size="7">km {{ number_format((float)$sdat['lf7_km'], 3, ',', '.') }}</text>
                    @endif
                    <text x="{{ $sx }}" y="{{ $outTxtY + $yDir*16 }}"
                          text-anchor="middle" fill="#374151" font-size="8" font-weight="bold">Lf 7</text>
                @endif

            @elseif($sc['type'] === 'bue4')
                @php
                    $b4w    = 11; $b4h = 15;
                    // BÜ4 direkt neben Lf-Signalzone (sigCY = Lf-Zentrum)
                    $b4CYl  = $sigCY - $yDir * (22 + $sc['typeIdx'] * $stackStep);
                    $b4LY   = $b4CYl + $yDir * ($b4w / 2 + 6);
                    // Beschriftung "vst=X" seitlich neben dem Signal (außen)
                    $b4LblX = $dir === 'ri'
                        ? $sx - $b4w / 2 - 3
                        : $sx + $b4w / 2 + 3;
                    $b4LblAnchor = $dir === 'ri' ? 'end' : 'start';
                @endphp
                {{-- vst= seitlich neben dem Signal --}}
                <text x="{{ $b4LblX }}" y="{{ $b4CYl + 2 }}"
                      text-anchor="{{ $b4LblAnchor }}" fill="#6b7280" font-size="7">vst={{ $sdat['vst_kmh'] }}</text>
                @if($showKmLabel)
                    <text x="{{ $sx }}" y="{{ $b4LY }}"
                          text-anchor="middle" fill="#9ca3af" font-size="7">km {{ number_format((float)$sdat['km'], 3, ',', '.') }}</text>
                @endif
            @endif
        @endforeach

        {{-- PASS 2: Signalformen + Zuordnungsstriche (über den Labels) --}}
        @foreach($slotsComputed as $sc)
            @php
                $sx            = $sc['sx'];
                $sdat          = $sc['slot']['data'];
                $adjCY         = $sc['adjCY'];
                $showZuordnung = $sc['showZuordnung'];
                $typeIdx       = $sc['typeIdx'];
            @endphp

            @if($sc['type'] === 'lf6')
                @php
                    $spd  = $sdat['lf6_speed_kmh'] ?? 0;
                    $spdN = $fmtSpd($spd);
                    // th = Dreiecksbreite auf dem Bildschirm (nach 90°-Drehung), tw = Höhe
                    // Skalierung: mehr Zeichen → breiter (th wächst)
                    $th = max(14, (int)ceil(strlen($spdN) * 5.5) + 5);
                    $tw = max(16, (int)round($th * 1.14));
                    $triTop  = $adjCY - $th / 2;
                    $triApex = $adjCY + $th / 2;
                    $mastTop = $adjCY - $yDir * ($tw / 2);
                @endphp
                @if($showZuordnung)
                    <line x1="{{ $sx }}" y1="{{ $mastBase }}" x2="{{ $sx }}" y2="{{ $mastTop }}" stroke="#374151" stroke-width="1.5"/>
                @endif
                <g transform="rotate({{ $rotDeg }}, {{ $sx }}, {{ $adjCY }})">
                    <polygon points="{{ $sx-$tw/2-1 }},{{ $triTop-1 }} {{ $sx+$tw/2+1 }},{{ $triTop-1 }} {{ $sx }},{{ $triApex+2 }}"
                             fill="white" stroke="white" stroke-width="1" stroke-linejoin="round"/>
                    <polygon points="{{ $sx-$tw/2 }},{{ $triTop }} {{ $sx+$tw/2 }},{{ $triTop }} {{ $sx }},{{ $triApex }}"
                             fill="#eab308" stroke="#111827" stroke-width="1.5" stroke-linejoin="round"/>
                    <text x="{{ $sx }}" y="{{ $triTop + 9 }}"
                          text-anchor="middle" fill="#111827" font-size="8" font-weight="bold">{{ $spdN }}</text>
                </g>

            @elseif($sc['type'] === 'lf7')
                @php
                    $spd  = $sdat['lf7_speed_kmh'] ?? ($sdat['lf6_speed_kmh'] ?? 0);
                    $spdN = $fmtSpd($spd);
                    // rh = Rechteckbreite auf dem Bildschirm (nach 90°-Drehung), rw = Höhe
                    // Skalierung: mehr Zeichen → breiter (rh wächst)
                    $rh = max(18, (int)ceil(strlen($spdN) * 7) + 4);
                    $rw = max(14, (int)round($rh * 0.78));
                    $mastTop = $adjCY - $yDir * ($rw / 2);
                @endphp
                @if($showZuordnung)
                    <line x1="{{ $sx }}" y1="{{ $mastBase }}" x2="{{ $sx }}" y2="{{ $mastTop }}" stroke="#374151" stroke-width="1.5"/>
                @endif
                <g transform="rotate({{ $rotDeg }}, {{ $sx }}, {{ $adjCY }})">
                    <rect x="{{ $sx - $rw/2 }}" y="{{ $adjCY - $rh/2 }}" width="{{ $rw }}" height="{{ $rh }}"
                          fill="white" stroke="#111827" stroke-width="1.5"/>
                    <text x="{{ $sx }}" y="{{ $adjCY + 4 }}"
                          text-anchor="middle" fill="#111827" font-size="10" font-weight="bold">{{ $spdN }}</text>
                </g>

            @elseif($sc['type'] === 'bue4')
                @php
                    $b4w   = 11; $b4h = 15;
                    $b4CY  = $sigCY - $yDir * (22 + $typeIdx * $stackStep);
                    $b4CY2 = $b4CY - $yDir * ($b4w / 2);   // Verbindungspunkt am Mast
                @endphp
                @if($showZuordnung)
                    <line x1="{{ $sx }}" y1="{{ $centerY }}" x2="{{ $sx }}" y2="{{ $b4CY2 }}"
                          stroke="#6b7280" stroke-width="1" stroke-dasharray="3 2"/>
                @endif
                <g transform="rotate({{ $rotDeg }}, {{ $sx }}, {{ $b4CY }})">
                    <rect x="{{ $sx - $b4w/2 }}" y="{{ $b4CY - $b4h/2 }}"
                          width="{{ $b4w }}" height="{{ $b4h }}"
                          fill="white" stroke="#111827" stroke-width="1.5"/>
                    <text x="{{ $sx }}" y="{{ $b4CY + $b4h/2 - 3 }}"
                          text-anchor="middle" fill="#111827" font-size="9" font-weight="bold">P</text>
                </g>
            @endif
        @endforeach

        {{-- Lf7+BÜ (Wiedererhöhung, Ausfahrtseite) --}}
        @if(!empty($pos['lf7_bue_km']))
            @php
                $sx    = (float)$exitX[$dir];
                $lspd  = $pos['lf7_bue_speed_kmh'] ?? $pos['line_speed_kmh'] ?? 0;
                $lspdN = is_numeric($lspd) ? rtrim(rtrim(number_format((float)$lspd / 10.0, 1), '0'), '.') : (string)$lspd;
                $rw = 14; $rh = 18; $ph = 9;
                $ry  = $sigCY - $rh/2 - $ph/2;
                $psy = $ry + $rh;
                $mastTop = $sigCY - $yDir * ($rw / 2);
                $txtY    = $sigCY + $yDir * ($rw / 2 + 10);
                $spdY    = $sigCY - $ph/2 + 4;
                $bueY    = $sigCY + $rh/2 + 3;
            @endphp
            <line x1="{{ $sx }}" y1="{{ $mastBase }}" x2="{{ $sx }}" y2="{{ $mastTop }}" stroke="#374151" stroke-width="1.5"/>
            <g transform="rotate({{ $rotDeg }}, {{ $sx }}, {{ $sigCY }})">
                <rect x="{{ $sx - $rw/2 }}" y="{{ $ry }}" width="{{ $rw }}" height="{{ $rh }}"
                      fill="white" stroke="#111827" stroke-width="1.5"/>
                <text x="{{ $sx }}" y="{{ $spdY }}"
                      text-anchor="middle" fill="#111827" font-size="9" font-weight="bold">{{ $lspdN }}</text>
                <rect x="{{ $sx - 9 }}" y="{{ $psy }}" width="18" height="{{ $ph }}"
                      fill="white" stroke="#111827" stroke-width="1"/>
                <text x="{{ $sx }}" y="{{ $bueY }}"
                      text-anchor="middle" fill="#111827" font-size="6" font-weight="bold">BÜ</text>
            </g>
            <text x="{{ $sx }}" y="{{ $txtY }}"
                  text-anchor="middle" fill="#6b7280" font-size="7">km {{ number_format((float)$pos['lf7_bue_km'], 3, ',', '.') }}</text>
            <text x="{{ $sx }}" y="{{ $txtY + $yDir*8 }}"
                  text-anchor="middle" fill="#374151" font-size="8" font-weight="bold">Lf 7+BÜ</text>
        @endif

    @endforeach

    {{-- ══ Legende (einblendbar) ══ --}}
    <g x-show="showLegend">
    @php $legX = $svgW - $padX - 168; $legY = 42; @endphp
    <rect x="{{ $legX }}" y="{{ $legY }}" width="168" height="{{ count($nearbyBue) > 0 ? 198 : 178 }}"
          fill="white" stroke="#e5e7eb" rx="6" opacity="0.97"/>
    <text x="{{ $legX+8 }}" y="{{ $legY+14 }}" font-size="9" font-weight="bold" fill="#374151">Legende</text>

    <rect x="{{ $legX+8 }}"  y="{{ $legY+20 }}" width="10" height="9" fill="rgba(22,163,74,0.35)"  stroke="#15803d" stroke-width="2"/>
    <text x="{{ $legX+22 }}" y="{{ $legY+29 }}" font-size="8" fill="#374151">sa Ist ≥ sa Soll (OK)</text>
    <rect x="{{ $legX+8 }}"  y="{{ $legY+35 }}" width="10" height="9" fill="rgba(217,119,6,0.35)"  stroke="#b45309" stroke-width="2"/>
    <text x="{{ $legX+22 }}" y="{{ $legY+44 }}" font-size="8" fill="#374151">Verbessert OK</text>
    <rect x="{{ $legX+8 }}"  y="{{ $legY+50 }}" width="10" height="9" fill="rgba(220,38,38,0.38)"  stroke="#b91c1c" stroke-width="2"/>
    <text x="{{ $legX+22 }}" y="{{ $legY+59 }}" font-size="8" fill="#374151">Sichtdefizit</text>

    {{-- Lf 6 (unrotiert: Dreieck Spitze unten, gelb) --}}
    <line x1="{{ $legX+12 }}" y1="{{ $legY+63 }}" x2="{{ $legX+12 }}" y2="{{ $legY+68 }}" stroke="#374151" stroke-width="1.5"/>
    <polygon points="{{ $legX+5 }},{{ $legY+69 }} {{ $legX+19 }},{{ $legY+69 }} {{ $legX+12 }},{{ $legY+81 }}"
             fill="#eab308" stroke="#111827" stroke-width="1.5" stroke-linejoin="round"/>
    <text x="{{ $legX+12 }}" y="{{ $legY+78 }}" text-anchor="middle" fill="#111" font-size="7" font-weight="bold">3</text>
    <text x="{{ $legX+23 }}" y="{{ $legY+78 }}" font-size="8" fill="#374151">Lf 6 Vorsignal</text>

    {{-- Lf 7 (unrotiert: aufrechtes Rechteck, weiß) --}}
    <line x1="{{ $legX+12 }}" y1="{{ $legY+86 }}" x2="{{ $legX+12 }}" y2="{{ $legY+91 }}" stroke="#374151" stroke-width="1.5"/>
    <rect x="{{ $legX+6 }}" y="{{ $legY+91 }}" width="12" height="15" fill="white" stroke="#111" stroke-width="1.5"/>
    <text x="{{ $legX+12 }}" y="{{ $legY+102 }}" text-anchor="middle" fill="#111" font-size="8" font-weight="bold">3</text>
    <text x="{{ $legX+22 }}" y="{{ $legY+103 }}" font-size="8" fill="#374151">Lf 7 Geschw.-Signal</text>

    {{-- Lf 7+BÜ (unrotiert: Rechteck + kleineres BÜ-Schild darunter) --}}
    <line x1="{{ $legX+12 }}" y1="{{ $legY+110 }}" x2="{{ $legX+12 }}" y2="{{ $legY+115 }}" stroke="#374151" stroke-width="1.5"/>
    <rect x="{{ $legX+6 }}" y="{{ $legY+115 }}" width="12" height="10" fill="white" stroke="#111" stroke-width="1.5"/>
    <text x="{{ $legX+12 }}" y="{{ $legY+123 }}" text-anchor="middle" fill="#111" font-size="6" font-weight="bold">8</text>
    <rect x="{{ $legX+5 }}" y="{{ $legY+125 }}" width="14" height="7" fill="white" stroke="#111" stroke-width="1"/>
    <text x="{{ $legX+12 }}" y="{{ $legY+131 }}" text-anchor="middle" fill="#111" font-size="5" font-weight="bold">BÜ</text>
    <text x="{{ $legX+22 }}" y="{{ $legY+125 }}" font-size="8" fill="#374151">Lf 7+BÜ Wiedererhöhung</text>

    {{-- BÜ4 (unrotiert: aufrechtes Rechteck, weiß mit "P") --}}
    <rect x="{{ $legX+6 }}" y="{{ $legY+137 }}" width="12" height="16" fill="white" stroke="#111827" stroke-width="1.5"/>
    <text x="{{ $legX+12 }}" y="{{ $legY+149 }}" text-anchor="middle" fill="#111" font-size="9" font-weight="bold">P</text>
    <text x="{{ $legX+22 }}" y="{{ $legY+148 }}" font-size="8" fill="#374151">BÜ 4 Pfeiftafel</text>

    {{-- Soll-Linie --}}
    <line x1="{{ $legX+6 }}" y1="{{ $legY+161 }}" x2="{{ $legX+19 }}" y2="{{ $legY+161 }}"
          stroke="#6b7280" stroke-width="1.5" stroke-dasharray="5 3"/>
    <text x="{{ $legX+23 }}" y="{{ $legY+165 }}" font-size="8" fill="#374151">sa Soll-Grenze</text>

    {{-- Nahe BÜ (falls vorhanden) --}}
    @if(count($nearbyBue) > 0)
        <circle cx="{{ $legX+12 }}" cy="{{ $legY+178 }}" r="6" fill="#f59e0b" opacity="0.5" stroke="#d97706" stroke-width="1.5"/>
        <text x="{{ $legX+23 }}" y="{{ $legY+182 }}" font-size="8" fill="#374151">Nahe BÜ (halbtransparent)</text>
        <text x="{{ $legX+8 }}" y="{{ $legY+194 }}" font-size="7" fill="#9ca3af">km-basierte Positionen</text>
    @endif
    </g>{{-- /Legende --}}

</svg>
        </div>
    </div>
</div>
