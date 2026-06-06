<x-filament-panels::page>

    @php
        // Inline style strings used for all header cells (avoids Tailwind bg-* cascade issues on <tr>)
        $hNum  = 'background:#374151;color:white;font-size:9px;font-weight:bold;padding:1px 3px;text-align:center;border:1px solid #6B7280;white-space:nowrap;';
        $hGrp  = 'background:#1E3A8A;color:white;font-size:9px;font-weight:bold;padding:3px 3px;text-align:center;border:1px solid #3B82F6;vertical-align:middle;line-height:1.3;';
        $hSub  = 'background:#1D4ED8;color:white;font-size:8px;font-weight:bold;padding:2px 3px;text-align:center;border:1px solid #93C5FD;vertical-align:middle;white-space:nowrap;';
        $hLa   = 'background:#3B82F6;color:white;font-size:9px;font-weight:bold;padding:2px 2px;text-align:center;border:1px solid #BFDBFE;white-space:nowrap;';
        $hDark = 'background:#1E40AF;color:white;font-size:9px;font-weight:bold;padding:3px 3px;text-align:center;border:1px solid #3B82F6;vertical-align:middle;';

        $tdBase  = 'padding:3px 4px;border:1px solid #E5E7EB;vertical-align:middle;text-align:center;font-size:10px;white-space:nowrap;';
        $tdLeft  = 'padding:3px 4px;border:1px solid #E5E7EB;vertical-align:middle;text-align:left;font-size:10px;';
        $tdMono  = 'padding:3px 4px;border:1px solid #E5E7EB;vertical-align:middle;text-align:center;font-family:monospace;font-size:10px;white-space:nowrap;';
        // sight cells: no whitespace-nowrap so soll/ist line can break
        $tdSight = 'padding:2px 2px;border:1px solid #E5E7EB;vertical-align:middle;text-align:center;font-size:10px;font-weight:600;';

        // ── StVO-Schilder-Icons (inline SVG) ─────────────────────────────────
        $svgZ201 = '<svg viewBox="0 0 20 20" width="19" height="19" style="display:inline-block;vertical-align:middle;margin-bottom:2px;" title="Z 201 – Andreaskreuz">'
            .'<rect width="20" height="20" fill="#fff" rx="1.5"/>'
            // Balken 1 (↘): roter Strich + weiße Lücken = Streifenmuster
            .'<line x1="3" y1="3" x2="17" y2="17" stroke="#CC0000" stroke-width="4.5" stroke-linecap="round"/>'
            .'<line x1="3" y1="3" x2="17" y2="17" stroke="white"   stroke-width="4.5" stroke-linecap="round" stroke-dasharray="3.5 3.5"/>'
            // Balken 2 (↙)
            .'<line x1="17" y1="3" x2="3" y2="17" stroke="#CC0000" stroke-width="4.5" stroke-linecap="round"/>'
            .'<line x1="17" y1="3" x2="3" y2="17" stroke="white"   stroke-width="4.5" stroke-linecap="round" stroke-dasharray="3.5 3.5" stroke-dashoffset="1.75"/>'
            .'</svg>';

        $svgZ150 = '<svg viewBox="0 0 20 19" width="19" height="18" style="display:inline-block;vertical-align:middle;margin-bottom:2px;" title="Z 150/151 – Bahnübergang">'
            .'<polygon points="10,1 19,18 1,18" fill="white" stroke="#CC0000" stroke-width="1.9"/>'
            // Lok-Körper
            .'<rect x="6.5" y="11" width="7" height="4.5" fill="#333" rx="0.6"/>'
            .'<rect x="8"   y="8.5" width="4" height="3"   fill="#333" rx="0.4"/>'
            // Räder
            .'<line x1="5"  y1="15.5" x2="7.5"  y2="15.5" stroke="#333" stroke-width="1.5"/>'
            .'<line x1="12.5" y1="15.5" x2="15" y2="15.5" stroke="#333" stroke-width="1.5"/>'
            .'</svg>';

        $svgZ276 = '<svg viewBox="0 0 20 20" width="19" height="19" style="display:inline-block;vertical-align:middle;margin-bottom:2px;" title="Z 276 – Überholverbot">'
            .'<circle cx="10" cy="10" r="9" fill="white" stroke="#CC0000" stroke-width="2"/>'
            // linkes Auto (schwarz)
            .'<rect x="1.5" y="8"   width="7"   height="4" fill="#333" rx="0.8"/>'
            .'<rect x="2.5" y="5.5" width="4.5" height="3" fill="#333" rx="0.5"/>'
            // rechtes Auto (rot, überholt)
            .'<rect x="11"  y="8"   width="7"   height="4" fill="#CC0000" rx="0.8"/>'
            .'<rect x="12"  y="5.5" width="4.5" height="3" fill="#CC0000" rx="0.5"/>'
            // Verbots-Schrägstrich
            .'<line x1="3" y1="17" x2="17" y2="3" stroke="#CC0000" stroke-width="2.2"/>'
            .'</svg>';

        $svgZ274 = '<svg viewBox="0 0 20 20" width="19" height="19" style="display:inline-block;vertical-align:middle;margin-bottom:2px;" title="Z 274 – Geschwindigkeitsbeschränkung">'
            .'<circle cx="10" cy="10" r="9" fill="white" stroke="#CC0000" stroke-width="2.5"/>'
            .'<text x="10" y="9"  text-anchor="middle" font-size="5" font-weight="bold" fill="#111" font-family="sans-serif">km</text>'
            .'<text x="10" y="14" text-anchor="middle" font-size="5" font-weight="bold" fill="#111" font-family="sans-serif">/h</text>'
            .'</svg>';

        // Warnbaken: drei schmale Pfosten (1-, 2-, 3-streifig) nebeneinander
        $svgWarnbake = '<svg viewBox="0 0 33 20" width="32" height="19" style="display:inline-block;vertical-align:middle;margin-bottom:2px;" title="Warnbaken (einstr./zweistr./dreistr.)">'
            // 1-streifig
            .'<rect x="0"  y="0" width="9" height="20" fill="white" stroke="#777" stroke-width="0.5" rx="0.5"/>'
            .'<rect x="0"  y="8" width="9" height="5"  fill="#CC0000"/>'
            .'<line x1="0" y1="8" x2="9" y2="13" stroke="white" stroke-width="0.7" stroke-opacity="0.5"/>'
            // 2-streifig
            .'<rect x="12" y="0" width="9" height="20" fill="white" stroke="#777" stroke-width="0.5" rx="0.5"/>'
            .'<rect x="12" y="3"  width="9" height="4" fill="#CC0000"/>'
            .'<rect x="12" y="13" width="9" height="4" fill="#CC0000"/>'
            .'<line x1="12" y1="3"  x2="21" y2="7"  stroke="white" stroke-width="0.7" stroke-opacity="0.5"/>'
            .'<line x1="12" y1="13" x2="21" y2="17" stroke="white" stroke-width="0.7" stroke-opacity="0.5"/>'
            // 3-streifig
            .'<rect x="24" y="0" width="9" height="20" fill="white" stroke="#777" stroke-width="0.5" rx="0.5"/>'
            .'<rect x="24" y="1"  width="9" height="3.5" fill="#CC0000"/>'
            .'<rect x="24" y="8"  width="9" height="3.5" fill="#CC0000"/>'
            .'<rect x="24" y="15" width="9" height="3.5" fill="#CC0000"/>'
            .'<line x1="24" y1="1"  x2="33" y2="4.5"  stroke="white" stroke-width="0.7" stroke-opacity="0.5"/>'
            .'<line x1="24" y1="8"  x2="33" y2="11.5" stroke="white" stroke-width="0.7" stroke-opacity="0.5"/>'
            .'<line x1="24" y1="15" x2="33" y2="18.5" stroke="white" stroke-width="0.7" stroke-opacity="0.5"/>'
            .'</svg>';

        $sightBg = [
            'green'  => 'background:#F0FDF4;color:#166534;',
            'yellow' => 'background:#FEFCE8;color:#854D0E;',
            'red'    => 'background:#FEF2F2;color:#991B1B;',
            'gray'   => 'color:#9CA3AF;',
        ];
    @endphp

    {{-- Filter Bar --}}
    <div class="flex flex-wrap gap-4 p-4 bg-white dark:bg-gray-800 rounded-xl shadow mb-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                {{ __('railsky.infrastructure.level_crossing.fields.road_type') }}
            </label>
            <select wire:model.live="selectedRoadType" class="rounded-lg border-gray-300 text-sm">
                <option value="">– Alle Typen –</option>
                @foreach($this->getRoadTypeOptions() as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                {{ __('railsky.infrastructure.level_crossing.fields.technical_security') }}
            </label>
            <select wire:model.live="selectedSecurity" class="rounded-lg border-gray-300 text-sm">
                <option value="">– Alle Sicherungen –</option>
                @foreach($this->getSecurityOptions() as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- BÜ-Nachweisung Tabelle --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden">
        <div class="overflow-x-auto">
            <table class="text-xs border-collapse" style="min-width:2600px;">
                <thead>

                {{-- Row 1: Spalten-Nummern (31–35 je colspan=2; 36 colspan=3) --}}
                <tr>
                    <th style="{{ $hNum }}" class="sticky left-0 z-10">1</th>
                    <th style="{{ $hNum }}">2</th>
                    <th style="{{ $hNum }}">3</th>
                    <th style="{{ $hNum }}">3b</th>
                    <th style="{{ $hNum }}">4</th>
                    <th style="{{ $hNum }}">5</th>
                    <th style="{{ $hNum }}">6a</th>
                    <th style="{{ $hNum }}">6b</th>
                    <th style="{{ $hNum }}">6c</th>
                    <th style="{{ $hNum }}">6d</th>
                    <th style="{{ $hNum }}">6e</th>
                    <th style="{{ $hNum }}">6f</th>
                    <th style="{{ $hNum }}">6g</th>
                    <th style="{{ $hNum }}">6h</th>
                    <th style="{{ $hNum }}">6i</th>
                    <th style="{{ $hNum }}">6j</th>
                    <th style="{{ $hNum }}">7</th>
                    <th style="{{ $hNum }}">8a</th>
                    @for($n=9; $n<=28; $n++)
                        <th style="{{ $hNum }}">{{ $n }}</th>
                    @endfor
                    <th style="{{ $hNum }}">29</th>
                    <th style="{{ $hNum }}">30</th>
                    <th style="{{ $hNum }}" colspan="2">31</th>
                    <th style="{{ $hNum }}" colspan="2">32</th>
                    <th style="{{ $hNum }}" colspan="2">33</th>
                    <th style="{{ $hNum }}" colspan="2">34</th>
                    <th style="{{ $hNum }}" colspan="2">35</th>
                    <th style="{{ $hNum }}" colspan="3">36</th>
                    <th style="{{ $hNum }}">37</th>
                    <th style="{{ $hNum }}">38</th>
                </tr>

                {{-- Row 2: Hauptgruppen (einfache Spalten rowspan=5; Schilder rowspan=4; Sicht-Obertitel) --}}
                <tr>
                    <th style="{{ $hGrp }}" rowspan="5" class="sticky left-0 z-10">BÜ-<br>Nr.</th>
                    <th style="{{ $hGrp }}" rowspan="5">Art des<br>Weges</th>
                    <th style="{{ $hGrp }}" rowspan="5">Priv.</th>
                    <th style="{{ $hGrp }}" rowspan="5">Bezeich-<br>nung</th>
                    <th style="{{ $hGrp }}" rowspan="5">Lage<br>km</th>
                    <th style="{{ $hGrp }}" rowspan="5">Siche-<br>rung</th>
                    <th style="{{ $hDark }}" colspan="5">Signalabstände Ri</th>
                    <th style="{{ $hDark }}" colspan="5">Signalabstände Geri</th>
                    <th style="{{ $hGrp }}" rowspan="5">Sperr.<br>l.d.B.<br>[m]</th>
                    <th style="{{ $hGrp }}" rowspan="5">Sperr.<br>r.d.B.<br>[m]</th>
                    <th style="{{ $hGrp }}" colspan="10">Sichtverhältnisse in Richtung</th>
                    <th style="{{ $hGrp }}" colspan="10">Sichtverhältnisse in Gegenrichtung</th>
                    <th style="{{ $hGrp }}" rowspan="5">Unüber-<br>sichtl.</th>
                    <th style="{{ $hGrp }}" rowspan="5">Kfz-<br>Kenn-<br>zahl</th>
                    <th style="{{ $hGrp }}" colspan="2" rowspan="4">{!! $svgZ201 !!}<br>Bild 201<br>StVO</th>
                    <th style="{{ $hGrp }}" colspan="2" rowspan="4">{!! $svgZ150 !!}<br>Bild 150/<br>151 StVO</th>
                    <th style="{{ $hGrp }}" colspan="2" rowspan="4">{!! $svgZ276 !!}<br>Bild 276<br>StVO</th>
                    <th style="{{ $hGrp }}" colspan="2" rowspan="4">{!! $svgZ274 !!}<br>Bild 274<br>StVO</th>
                    <th style="{{ $hGrp }}" colspan="2" rowspan="4">Sonstige<br>StVO</th>
                    <th style="{{ $hGrp }}" colspan="3" rowspan="4">{!! $svgWarnbake !!}<br>Warn-<br>baken</th>
                    <th style="{{ $hGrp }}" rowspan="5">Bemerk.</th>
                    <th style="{{ $hGrp }}" rowspan="5">BÜ-<br>Nr.</th>
                </tr>

                {{-- Row 3: Signal-Sublabels (rowspan=4 → füllt Zeilen 3–6) + Quadranten --}}
                <tr>
                    <th style="{{ $hSub }}" rowspan="4">Lf6 Ri<br>[km]</th>
                    <th style="{{ $hSub }}" rowspan="4">Lf7 Ri<br>[km]</th>
                    <th style="{{ $hSub }}" rowspan="4">Bü4<br>[km]</th>
                    <th style="{{ $hSub }}" rowspan="4">Bü4<br>[km]</th>
                    <th style="{{ $hSub }}" rowspan="4">VEÜ Ri<br>[km/h]</th>
                    <th style="{{ $hSub }}" rowspan="4">VEÜ Geri<br>[km/h]</th>
                    <th style="{{ $hSub }}" rowspan="4">Bü4<br>[km]</th>
                    <th style="{{ $hSub }}" rowspan="4">Bü4<br>[km]</th>
                    <th style="{{ $hSub }}" rowspan="4">Lf7 Geri<br>[km]</th>
                    <th style="{{ $hSub }}" rowspan="4">Lf6 Geri<br>[km]</th>
                    <th style="{{ $hSub }}" colspan="5">rechts / I</th>
                    <th style="{{ $hSub }}" colspan="5">links / II</th>
                    <th style="{{ $hSub }}" colspan="5">rechts / III</th>
                    <th style="{{ $hSub }}" colspan="5">links / IV</th>
                </tr>

                {{-- Row 4: "bei einem Abstand vom Andreaskreuz in Meter" --}}
                <tr>
                    <th style="{{ $hSub }}" colspan="10">bei einem Abstand vom Andreaskreuz in Meter</th>
                    <th style="{{ $hSub }}" colspan="10">bei einem Abstand vom Andreaskreuz in Meter</th>
                </tr>

                {{-- Row 5: la-Werte --}}
                <tr>
                    @foreach(['I','II','III','IV'] as $_qh)
                        @foreach([4, 6, 16, 22, 41] as $_lah)
                            <th style="{{ $hLa }}">{{ $_lah }}</th>
                        @endforeach
                    @endforeach
                </tr>

                {{-- Row 6: "Soll-/Istsicht auf die Strecke in m" + r.d.B./l.d.B. + Warnbaken-Typen --}}
                <tr>
                    <th style="{{ $hSub }}" colspan="10">Soll-/Istsicht auf die Strecke in m</th>
                    <th style="{{ $hSub }}" colspan="10">Soll-/Istsicht auf die Strecke in m</th>
                    {{-- Schilder 31–35: je r.d.B. / l.d.B. --}}
                    <th style="{{ $hSub }}">r.d.B.</th><th style="{{ $hSub }}">l.d.B.</th>
                    <th style="{{ $hSub }}">r.d.B.</th><th style="{{ $hSub }}">l.d.B.</th>
                    <th style="{{ $hSub }}">r.d.B.</th><th style="{{ $hSub }}">l.d.B.</th>
                    <th style="{{ $hSub }}">r.d.B.</th><th style="{{ $hSub }}">l.d.B.</th>
                    <th style="{{ $hSub }}">r.d.B.</th><th style="{{ $hSub }}">l.d.B.</th>
                    {{-- Warnbaken 36: einstr./zweistr./dreistr. --}}
                    <th style="{{ $hSub }}">einstr.<br>75m</th>
                    <th style="{{ $hSub }}">zweistr.<br>125m</th>
                    <th style="{{ $hSub }}">dreistr.<br>175m</th>
                </tr>

                </thead>

                {{-- ═══ DATA ROWS ═══ --}}
                <tbody>
                @php $crossings = $this->getCrossings(); @endphp

                @forelse($crossings as $bu)
                    @php
                        $ri   = $bu->getSightResultByDirection('ri');
                        $geri = $bu->getSightResultByDirection('geri');

                        // Effective VEÜ from sight results (fallback to BÜ attribute)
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

                        // Bild 150/151 aufgeteilt nach Seite
                        $s150rdb = ($s150 ? ($s150->count_rdb ?? 0) : 0) + ($s151 ? ($s151->count_rdb ?? 0) : 0);
                        $s150ldb = ($s150 ? ($s150->count_ldb ?? 0) : 0) + ($s151 ? ($s151->count_ldb ?? 0) : 0);

                        // Warnbaken-Gesamtzahl je Typ
                        $wb1cnt = $wb1 ? (($wb1->count_rdb ?? 0) + ($wb1->count_ldb ?? 0)) : 0;
                        $wb2cnt = $wb2 ? (($wb2->count_rdb ?? 0) + ($wb2->count_ldb ?? 0)) : 0;
                        $wb3cnt = $wb3 ? (($wb3->count_rdb ?? 0) + ($wb3->count_ldb ?? 0)) : 0;

                        // Spalte 34: vSt r.d.B. / l.d.B. aus Sight-Result
                        $srAny = $ri ?? $geri;

                        // Pre-build sight cells (20 total: 4 quadrants × 5 la-values)
                        // Avoids @php with match inside nested @foreach (Blade colon-syntax conflict)
                        $sightCells = [];
                        foreach (['I', 'II', 'III', 'IV'] as $sq) {
                            foreach ([4.0, 6.0, 16.0, 22.0, 41.0] as $sla) {
                                $cv = $bu->getSightCellValue($sq, $sla);
                                $cs = $bu->getSightCellStatus($sq, $sla);
                                $sightCells[] = [
                                    'val'  => $cv,
                                    'bg'   => $sightBg[$cs] ?? $sightBg['gray'],
                                ];
                            }
                        }

                        $secBadge = $bu->technical_security === 'ntg'
                            ? 'background:#FEE2E2;color:#991B1B;'
                            : ($bu->technical_security === 'lzg'
                                ? 'background:#FEF3C7;color:#92400E;'
                                : 'background:#DCFCE7;color:#166534;');
                    @endphp
                    <tr style="border-bottom:1px solid #E5E7EB;">

                        {{-- 1: BÜ-Nr. --}}
                        <td style="{{ $tdBase }}font-weight:bold;position:sticky;left:0;background:white;min-width:50px;text-align:center;">
                            <a href="{{ route('filament.admin.resources.inf-level-crossings.edit', $bu) }}"
                               style="display:block;text-align:center;"
                               class="text-primary-600 hover:underline">{{ $bu->bu_number ?? '–' }}</a>
                            @if(in_array($bu->technical_security, ['ntg', 'sonstige']))
                            <a href="{{ route('buvne.ermittlungsblatt.pdf', $bu) }}"
                               target="_blank"
                               title="Ermittlungsblatt PDF"
                               style="display:inline-block;margin-top:1px;font-size:8px;color:#0369a1;text-decoration:none;">&#128196;</a>
                            @endif
                        </td>
                        {{-- 2: Art des Weges --}}
                        <td style="{{ $tdLeft }}min-width:80px;">{{ str_replace(['wirtschaftsweg_','_'],[' ',' '],$bu->road_type) }}</td>
                        {{-- 3: Privatweg --}}
                        <td style="{{ $tdBase }}">{{ $bu->is_private_way ? 'ja' : '' }}</td>
                        {{-- 3b: Bezeichnung --}}
                        <td style="{{ $tdLeft }}min-width:80px;">{{ $bu->designation ?? '' }}</td>
                        {{-- 4: Lage km --}}
                        <td style="{{ $tdMono }}">{{ number_format((float)$bu->km_position,3,',','.') }}</td>
                        {{-- 5: Technische Sicherung --}}
                        <td style="{{ $tdBase }}">
                            <span style="display:inline-block;padding:1px 4px;border-radius:3px;font-size:9px;font-weight:bold;{{ $secBadge }}">
                                {{ strtoupper($bu->technical_security ?? '') }}
                            </span>
                        </td>

                        {{-- 6a: Lf6 Ri --}}
                        <td style="{{ $tdMono }}min-width:58px;">{{ $ri?->lf6_current_km !== null ? number_format((float)$ri->lf6_current_km,3,',','.') : '–' }}</td>
                        {{-- 6b: Lf7 Ri --}}
                        <td style="{{ $tdMono }}min-width:58px;">{{ $ri?->lf7_current_km !== null ? number_format((float)$ri->lf7_current_km,3,',','.') : '–' }}</td>
                        {{-- 6c: Bü4 near Ri --}}
                        <td style="{{ $tdMono }}min-width:58px;">{{ $ri?->bue4_near_current_km !== null ? number_format((float)$ri->bue4_near_current_km,3,',','.') : '–' }}</td>
                        {{-- 6d: Bü4 far Ri --}}
                        <td style="{{ $tdMono }}min-width:58px;">{{ $ri?->bue4_far_current_km !== null ? number_format((float)$ri->bue4_far_current_km,3,',','.') : '–' }}</td>
                        {{-- 6e: VEÜ Ri --}}
                        <td style="{{ $tdBase }}">{{ $veueRi ? $veueRi.' km/h' : '–' }}</td>
                        {{-- 6f: VEÜ Geri --}}
                        <td style="{{ $tdBase }}">{{ $veueGeri ? $veueGeri.' km/h' : '–' }}</td>
                        {{-- 6g: Bü4 near Geri --}}
                        <td style="{{ $tdMono }}min-width:58px;">{{ $geri?->bue4_near_current_km !== null ? number_format((float)$geri->bue4_near_current_km,3,',','.') : '–' }}</td>
                        {{-- 6h: Bü4 far Geri --}}
                        <td style="{{ $tdMono }}min-width:58px;">{{ $geri?->bue4_far_current_km !== null ? number_format((float)$geri->bue4_far_current_km,3,',','.') : '–' }}</td>
                        {{-- 6i: Lf7 Geri --}}
                        <td style="{{ $tdMono }}min-width:58px;">{{ $geri?->lf7_current_km !== null ? number_format((float)$geri->lf7_current_km,3,',','.') : '–' }}</td>
                        {{-- 6j: Lf6 Geri --}}
                        <td style="{{ $tdMono }}min-width:58px;">{{ $geri?->lf6_current_km !== null ? number_format((float)$geri->lf6_current_km,3,',','.') : '–' }}</td>

                        {{-- 7: Sperrstrecke l.d.B. --}}
                        <td style="{{ $tdBase }}">{{ $bu->blocking_distance_ldb_m !== null ? number_format((float)$bu->blocking_distance_ldb_m,0) : '–' }}</td>
                        {{-- 8a: Sperrstrecke r.d.B. --}}
                        <td style="{{ $tdBase }}">{{ $bu->blocking_distance_rdb_m !== null ? number_format((float)$bu->blocking_distance_rdb_m,0) : '–' }}</td>

                        {{-- 9–28: Pre-built sight cells (no nested @php/@foreach) --}}
                        @foreach($sightCells as $sc)
                            <td style="{{ $tdSight }}min-width:38px;white-space:pre-line;{{ $sc['bg'] }}">{{ $sc['val'] }}</td>
                        @endforeach

                        {{-- 29: Unübersichtlichkeit --}}
                        <td style="{{ $tdLeft }}min-width:80px;max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                            title="{{ $bu->visibility_reason ?? '' }}">
                            {{ $bu->visibility_reason ? mb_substr($bu->visibility_reason,0,30) : '' }}
                        </td>

                        {{-- 30: Kfz-Kennzahl --}}
                        <td style="{{ $tdBase }}">{{ $bu->vehicle_traffic_k !== null ? number_format((float)$bu->vehicle_traffic_k,0) : '–' }}</td>

                        {{-- 31: Bild 201 r.d.B. / l.d.B. --}}
                        <td style="{{ $tdBase }}">{{ $s201 ? ($s201->count_rdb ?? 0) : '' }}</td>
                        <td style="{{ $tdBase }}">{{ $s201 ? ($s201->count_ldb ?? 0) : '' }}</td>

                        {{-- 32: Bild 150/151 r.d.B. / l.d.B. --}}
                        <td style="{{ $tdBase }}">{{ $s150rdb > 0 ? $s150rdb : '' }}</td>
                        <td style="{{ $tdBase }}">{{ $s150ldb > 0 ? $s150ldb : '' }}</td>

                        {{-- 33: Bild 276 r.d.B. / l.d.B. --}}
                        <td style="{{ $tdBase }}">{{ $s276 ? ($s276->count_rdb ?? 0) : '' }}</td>
                        <td style="{{ $tdBase }}">{{ $s276 ? ($s276->count_ldb ?? 0) : '' }}</td>

                        {{-- 34: Bild 274 vSt r.d.B. / l.d.B. --}}
                        <td style="{{ $tdBase }}">{{ $srAny?->road_speed_rdb_kmh ? ($srAny->road_speed_rdb_kmh.' km/h') : '' }}</td>
                        <td style="{{ $tdBase }}">{{ $srAny?->road_speed_ldb_kmh ? ($srAny->road_speed_ldb_kmh.' km/h') : '' }}</td>

                        {{-- 35: Sonstige r.d.B. / l.d.B. --}}
                        <td style="{{ $tdBase }}">{{ $sSonst ? ($sSonst->count_rdb ?? 0) : '' }}</td>
                        <td style="{{ $tdBase }}">{{ $sSonst ? ($sSonst->count_ldb ?? 0) : '' }}</td>

                        {{-- 36: Warnbaken einstr. / zweistr. / dreistr. --}}
                        <td style="{{ $tdBase }}">{{ $wb1cnt > 0 ? $wb1cnt : '' }}</td>
                        <td style="{{ $tdBase }}">{{ $wb2cnt > 0 ? $wb2cnt : '' }}</td>
                        <td style="{{ $tdBase }}">{{ $wb3cnt > 0 ? $wb3cnt : '' }}</td>

                        {{-- 37: Bemerkungen --}}
                        <td style="{{ $tdLeft }}min-width:80px;max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                            title="{{ $bu->remarks ?? '' }}">
                            {{ $bu->remarks ? mb_substr($bu->remarks,0,30) : '' }}
                        </td>

                        {{-- 38: BÜ-Nr. (Wiederholung) --}}
                        <td style="{{ $tdBase }}font-weight:bold;">{{ $bu->bu_number ?? '–' }}</td>

                    </tr>
                @empty
                    <tr>
                        <td colspan="55" style="padding:24px;text-align:center;color:#9CA3AF;">
                            Keine Bahnübergänge gefunden.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Legende --}}
    <div class="mt-4 p-3 bg-gray-50 dark:bg-gray-800 rounded-xl text-xs text-gray-500 flex flex-wrap gap-x-6 gap-y-1">
        <span><strong>Q-I</strong>: Richtung / rechts der Bahn</span>
        <span><strong>Q-II</strong>: Richtung / links der Bahn</span>
        <span><strong>Q-III</strong>: Gegenrichtung / rechts der Bahn</span>
        <span><strong>Q-IV</strong>: Gegenrichtung / links der Bahn</span>
        <span><strong>la</strong>: Anhalteweg des Straßenfahrzeugs [m]</span>
        <span style="color:#166534;">Grün: sa Ist ≥ sa Soll</span>
        <span style="color:#854D0E;">Gelb: OK nach Verbesserung</span>
        <span style="color:#991B1B;">Rot: Soll/Ist – Sichtdefizit</span>
        <span><strong>VEÜ Ri/Geri</strong>: Gültige Zuggeschwindigkeit am BÜ je Richtung</span>
        <span><strong>Bü4</strong>: Pfeiftafel (vSt 10 / vSt 50 km/h)</span>
    </div>

</x-filament-panels::page>
