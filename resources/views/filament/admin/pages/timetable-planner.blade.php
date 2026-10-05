<x-filament-panels::page>

    {{-- Header: "Neue Trasse" button --}}
    <div class="flex items-center justify-end mb-3">
        <a href="{{ route('filament.admin.resources.inf-train-paths.create') }}"
           class="fi-btn fi-btn-size-sm fi-color-primary fi-btn-color-primary px-4 py-2 text-sm font-medium">
            + {{ __('Neue Trasse') }}
        </a>
    </div>

    {{-- Compact month calendar --}}
    @php
        $calMonth    = \Carbon\Carbon::createFromFormat('Y-m', $calendarMonth);
        $daysInMonth = $calMonth->daysInMonth;
        $todayStr    = today()->format('Y-m-d');
        $monthOptions = [];
        for ($i = -6; $i <= 18; $i++) {
            $m = today()->addMonths($i);
            $monthOptions[$m->format('Y-m')] = $m->translatedFormat('F Y');
        }
    @endphp

    <style>
    .tpCal-wrap   { background:#fff; border:1px solid #e5e7eb; border-radius:.75rem;
                    box-shadow:0 1px 3px rgba(0,0,0,.07); padding:.5rem .75rem .4rem; margin-bottom:1rem; }
    .dark .tpCal-wrap { background:#111827; border-color:#374151; }
    .tpCal-head   { display:flex; align-items:center; gap:.75rem; margin-bottom:.35rem; flex-wrap:wrap; }
    .tpCal-sel    { border:1px solid #d1d5db; border-radius:.375rem; background:#fff;
                    color:#111827; font-size:.8rem; padding:3px 8px; cursor:pointer; }
    .dark .tpCal-sel { background:#1f2937; border-color:#374151; color:#d1d5db; }
    .tpCal-label  { font-size:.75rem; color:#9ca3af; }
    .tpCal-label strong { color:#374151; }
    .dark .tpCal-label strong { color:#d1d5db; }
    .tpCal-scroll { overflow-x:auto; }
    .tpCal-table  { border-collapse:collapse; white-space:nowrap; font-size:.75rem; }
    .tpCal-table th { padding:0 2px 3px; font-weight:400; color:#9ca3af; min-width:28px;
                      text-align:center; user-select:none; }
    .tpCal-table td { padding:1px 2px; text-align:center; }
    .tpCal-btn    { display:inline-flex; align-items:center; justify-content:center;
                    width:26px; height:26px; border-radius:.25rem; border:none;
                    background:transparent; color:#4b5563; font-size:.75rem; font-weight:500;
                    cursor:pointer; transition:background .15s; }
    .tpCal-btn:hover              { background:#f3f4f6; }
    .dark .tpCal-btn              { color:#9ca3af; }
    .dark .tpCal-btn:hover        { background:#1f2937; }
    .tpCal-btn.has-trains         { background:#dbeafe; color:#1d4ed8; font-weight:700; }
    .tpCal-btn.has-trains:hover   { background:#bfdbfe; }
    .dark .tpCal-btn.has-trains   { background:#1e3a5f; color:#93c5fd; }
    .tpCal-btn.is-today           { outline:2px solid #6366f1; outline-offset:-2px; }
    .tpCal-btn.is-selected        { background:#6366f1; color:#fff !important; font-weight:700; }
    .tpCal-btn.is-selected:hover  { background:#4f46e5; }
    </style>

    <div class="tpCal-wrap">
        <div class="tpCal-head">
            <select wire:model.live="calendarMonth" class="tpCal-sel">
                @foreach($monthOptions as $value => $label)
                    <option value="{{ $value }}" @selected($value === $calendarMonth)>{{ $label }}</option>
                @endforeach
            </select>
            <span class="tpCal-label">
                Ausgewählt:&nbsp;<strong>{{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('d. F Y') }}</strong>
            </span>
        </div>

        <div class="tpCal-scroll">
            <table class="tpCal-table">
                <thead>
                    <tr>
                        @for($d = 1; $d <= $daysInMonth; $d++)
                            <th>{{ $calMonth->copy()->setDay($d)->isoFormat('dd') }}</th>
                        @endfor
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        @for($d = 1; $d <= $daysInMonth; $d++)
                            @php
                                $dateStr    = $calMonth->copy()->setDay($d)->format('Y-m-d');
                                $hasTrains  = in_array($dateStr, $datesWithTrains);
                                $isSelected = $dateStr === $selectedDate;
                                $isToday    = $dateStr === $todayStr;
                                $classes    = 'tpCal-btn'
                                    . ($hasTrains  ? ' has-trains'  : '')
                                    . ($isToday    ? ' is-today'    : '')
                                    . ($isSelected ? ' is-selected' : '');
                            @endphp
                            <td>
                                <button
                                    wire:click="$set('selectedDate', '{{ $dateStr }}')"
                                    class="{{ $classes }}"
                                    title="{{ $dateStr }}{{ $hasTrains ? ' · Trassen vorhanden' : '' }}"
                                >{{ $d }}</button>
                            </td>
                        @endfor
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    @if(!$activeLine)
        <x-filament::section>
            <p class="text-gray-500 text-center py-8">
                {{ __('Keine aktive Strecke ausgewählt. Bitte zuerst eine Strecke im Navigationsmenü wählen.') }}
            </p>
        </x-filament::section>
    @elseif(empty($diagramData['trains']))
        <x-filament::section>
            <p class="text-gray-500 text-center py-8">
                {{ __('Keine Trassen für diesen Verkehrstag vorhanden.') }}
            </p>
        </x-filament::section>
    @else
        {{-- Pass diagram data via a JS variable to avoid HTML-attribute quote conflicts.
             @json uses JSON_HEX_TAG so closing tags are unicode-escaped and safe inside a script block. --}}
        <script>window.__tpData = @json(array_merge($diagramData, ['lineName' => $activeLine?->name ?? '', 'selectedDate' => $selectedDate]));</script>

        {{-- Bildfahrplan --}}
        <div
            x-data="bildfahrplan(window.__tpData)"
            x-init="init()"
            class="bg-white dark:bg-gray-900 rounded-xl shadow border border-gray-200 dark:border-gray-700 overflow-hidden"
        >
            {{-- Toolbar --}}
            <div class="flex items-center gap-3 px-4 py-2 border-b border-gray-200 dark:border-gray-700 text-xs">
                <button @click="zoomIn()" class="px-2 py-1 rounded bg-gray-100 dark:bg-gray-800 hover:bg-gray-200">+ Zoom</button>
                <button @click="zoomOut()" class="px-2 py-1 rounded bg-gray-100 dark:bg-gray-800 hover:bg-gray-200">- Zoom</button>
                <button @click="resetZoom()" class="px-2 py-1 rounded bg-gray-100 dark:bg-gray-800 hover:bg-gray-200">Reset</button>
                <button @click="exportPdf()" class="px-2 py-1 rounded bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 inline-flex items-center gap-1">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    PDF
                </button>
                <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                    <input type="checkbox" x-model="showZlm" class="rounded border-gray-300 dark:border-gray-600 text-primary-600 focus:ring-primary-500 w-3.5 h-3.5">
                    {{ __('railsky.infrastructure.train_path.diagram.show_zlm') }}
                </label>
                {{-- Only offered when an optional add-on provides the column (see docs/extension-points.md). --}}
                @if(\App\Services\InfBuchfahrplanPdfService::$stopColumnResolver)
                <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                    <input type="checkbox" x-model="showSchluesselumlauf" class="rounded border-gray-300 dark:border-gray-600 text-primary-600 focus:ring-primary-500 w-3.5 h-3.5">
                    {{ \App\Services\InfBuchfahrplanPdfService::$stopColumnHeader ?: __('railsky.infrastructure.train_path.diagram.show_key_cycle') }}
                </label>
                @endif
                <span class="ml-2 text-gray-400">
                    {{ count($diagramData['trains'] ?? []) }} {{ __('Trassen') }}
                    @if(!empty($diagramData['conflicts']))
                        · <span class="text-red-500">{{ count($diagramData['conflicts']) }} {{ __('Konflikte') }}</span>
                    @endif
                </span>
                <div class="ml-auto flex items-center gap-3 flex-wrap">
                    <span class="inline-flex items-center gap-1"><span class="w-4 h-0.5 bg-red-500 inline-block"></span> {{ __('Konflikt') }}</span>
                    {{-- Umlauf legend (Alpine-rendered, sorted by first departure) --}}
                    <template x-for="u in umlaeufe" :key="u.id">
                        <span class="inline-flex items-center gap-1">
                            <span class="w-4 h-0.5 inline-block" :style="`background:${u.color}`"></span>
                            <span x-text="u.name"></span>
                        </span>
                    </template>
                </div>
            </div>

            {{--
                SVG Container — rendered entirely as a string via x-html.
                <template x-for> inside SVG breaks Alpine (document.importNode fails for SVG namespace).
                Solution: render SVG via renderSvg() → innerHTML on a plain <div>.
            --}}
            <div
                class="overflow-auto"
                style="max-height: 75vh;"
                x-ref="svgContainer"
                x-html="renderSvg()"
                @wheel.prevent="onWheel($event)"
            ></div>
        </div>
    @endif

    <script>
    // Global intercept for tpDataUpdated events.
    // When the Alpine component is newly created by Livewire morphdom, the Livewire
    // CustomEvent fires BEFORE Alpine's MutationObserver runs init(). This listener
    // captures the payload so init() can read it synchronously via window.__tpPending.
    (function () {
        if (!window.__tpListenerRegistered) {
            window.__tpListenerRegistered = true;
            window.__tpPending = null;
            window.addEventListener('tpDataUpdated', function (e) {
                var d = e.detail;
                window.__tpPending = (Array.isArray(d) ? d[0] : d) || null;
            });
        }
    })();

    function bildfahrplan(data) {
        data = data || {};
        return {
            stations:    data.stations    || [],
            trains:      data.trains      || [],
            conflicts:   data.conflicts   || [],
            meta:        data.meta        || {},
            lineName:    data.lineName    || '',
            selectedDate: data.selectedDate || '',

            marginLeft:   50,
            marginTop:    60,
            marginRight:  20,
            marginBottom: 20,
            plotWidth:    900,
            scaleY:       1.0,
            showZlm:               false,
            showSchluesselumlauf:  false,

            get plotHeight() {
                const mins = (this.meta.end_min || 1440) - (this.meta.start_min || 0);
                return Math.max(400, mins * 0.8);
            },
            get svgWidth()  { return this.plotWidth + this.marginLeft + this.marginRight; },
            get svgHeight() { return this.plotHeight * this.scaleY + this.marginTop + this.marginBottom; },

            get timeTicks() {
                const ticks    = [];
                const start    = this.meta.start_min    || 0;
                const end      = this.meta.end_min      || 1440;
                const dayStart = this.meta.day_start_minutes || 240;
                for (let m = Math.ceil(start / 30) * 30; m <= end; m += 30) {
                    const actual = (m + dayStart) % (24 * 60);
                    const h   = Math.floor(actual / 60).toString().padStart(2, '0');
                    const min = (actual % 60).toString().padStart(2, '0');
                    ticks.push({ min: m, label: `${h}:${min}` });
                }
                return ticks;
            },

            kmToX(km) {
                const range = (this.meta.max_km || 1) - (this.meta.min_km || 0);
                return ((km - (this.meta.min_km || 0)) / Math.max(range, 0.001)) * this.plotWidth;
            },

            // Returns the km offset for a given track index within a station.
            // Mirrors the spacing used when drawing per-track vertical lines.
            trackOffsetKm(index, count) {
                if (index === null || index === undefined || count <= 1) return 0;
                const kmRange      = (this.meta.max_km || 1) - (this.meta.min_km || 0);
                const pixelsPerKm  = this.plotWidth / Math.max(kmRange, 0.001);
                const trackSpacKm  = 8 / pixelsPerKm;
                const half = (count - 1) / 2;
                return (index - half) * trackSpacKm;
            },

            // Effective x pixel for a segment endpoint, shifted onto its track line if assigned.
            segX1(seg) { return this.kmToX(seg.x1_km + this.trackOffsetKm(seg.x1_track_index, seg.x1_track_count)); },
            segX2(seg) { return this.kmToX(seg.x2_km + this.trackOffsetKm(seg.x2_track_index, seg.x2_track_count)); },

            timeToY(minutes) {
                const range = (this.meta.end_min || 1440) - (this.meta.start_min || 0);
                return ((minutes - (this.meta.start_min || 0)) / Math.max(range, 1)) * this.plotHeight;
            },

            isConflicted(trainId) {
                return this.conflicts.some(c => c.train_a === trainId || c.train_b === trainId);
            },

            // Deduplicated list of Umläufe, sorted by earliest departure in the Umlauf
            get umlaeufe() {
                const seen = {};
                return [...this.trains]
                    .filter(t => t.umlauf_id)
                    .sort((a, b) => (a.first_departure_min ?? 9999) - (b.first_departure_min ?? 9999))
                    .filter(t => { if (seen[t.umlauf_id]) return false; seen[t.umlauf_id] = true; return true; })
                    .map(t => ({ id: t.umlauf_id, name: t.umlauf_name || `Umlauf ${t.umlauf_id}`, color: t.color }));
            },

            // Use the first travel segment for the label position (near departure station).
            _firstTravelSeg(train) {
                return train.segments.find(s => s.type === 'travel') || null;
            },

            trainLabelX(train) {
                const s = this._firstTravelSeg(train);
                if (!s) return 0;
                // Place label at 25% along the first segment (just past the departure station)
                return this.kmToX(s.x1_km + (s.x2_km - s.x1_km) * 0.25);
            },

            trainLabelY(train) {
                const s = this._firstTravelSeg(train);
                if (!s) return 0;
                return this.timeToY(s.y1_min + (s.y2_min - s.y1_min) * 0.25);
            },

            trainLabelAngle(train) {
                const s = this._firstTravelSeg(train);
                if (!s) return 0;
                const dx = this.kmToX(s.x2_km) - this.kmToX(s.x1_km);
                const dy = (this.timeToY(s.y2_min) - this.timeToY(s.y1_min)) * this.scaleY;
                return Math.atan2(dy, dx) * (180 / Math.PI);
            },

            esc(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            },

            // Build the entire SVG as a string so Alpine x-for inside SVG is never needed
            renderSvg() {
                const s   = [];
                const ml  = this.marginLeft;
                const mt  = this.marginTop;
                const sy  = this.scaleY;
                const pw  = this.plotWidth;
                const ph  = this.plotHeight;

                s.push(`<svg width="${this.svgWidth}" height="${this.svgHeight}" xmlns="http://www.w3.org/2000/svg" style="cursor:crosshair;display:block;">`);

                // --- plot group (scaled by scaleY) ---
                s.push(`<g transform="translate(${ml},${mt}) scale(1,${sy})">`);

                // Horizontal time grid lines
                for (const tick of this.timeTicks) {
                    const y = this.timeToY(tick.min);
                    s.push(`<line x1="0" y1="${y}" x2="${pw}" y2="${y}" stroke="#e5e7eb" stroke-width="0.5"/>`);
                }

                // Station vertical lines + per-track lines (if station has multiple tracks)
                // Track lines are spaced at 8px intervals, centred on the station km.
                const kmRange      = (this.meta.max_km || 1) - (this.meta.min_km || 0);
                const pixelsPerKm  = pw / Math.max(kmRange, 0.001);
                const trackSpacKm  = 8 / pixelsPerKm; // 8 px between tracks in km units

                for (const station of this.stations) {
                    const x = this.kmToX(station.km);
                    // Main station line (thicker bold line)
                    s.push(`<line x1="${x}" y1="0" x2="${x}" y2="${ph}" stroke="#6b7280" stroke-width="2"/>`);
                    // Individual track lines (if any)
                    const tracks = station.tracks || [];
                    if (tracks.length > 0) {
                        const n    = tracks.length;
                        const half = (n - 1) / 2;
                        tracks.forEach((track, ti) => {
                            const tx = this.kmToX(station.km + (ti - half) * trackSpacKm);
                            s.push(`<line x1="${tx}" y1="0" x2="${tx}" y2="${ph}" stroke="#d1d5db" stroke-width="1"/>`);
                        });
                    }
                }

                // Conflict rectangles
                for (const conflict of this.conflicts) {
                    const x = this.kmToX(conflict.section_km_min);
                    const y = this.timeToY(conflict.time_min);
                    const w = this.kmToX(conflict.section_km_max) - x;
                    const h = this.timeToY(conflict.time_max) - y;
                    s.push(`<rect x="${x}" y="${y}" width="${w}" height="${h}" fill="#FEE2E2" fill-opacity="0.7" stroke="#EF4444" stroke-width="0.5"/>`);
                }

                // Zuglaufmeldung / Schlüsselumlauf stop labels — collected here (screen-pixel
                // coordinates, i.e. already including the scaleY factor) and rendered further
                // down in their own unscaled <g>, alongside the station/time axis labels. This
                // avoids having to reason about scale/rotate composition for text drawn inside
                // the scaled plot group (see the axis-label groups below for the same approach).
                const stopLabels = [];

                // Train lines + labels
                for (const train of this.trains) {
                    const color = this.isConflicted(train.id) ? '#EF4444' : (train.color || '#3b82f6');
                    s.push(`<g>`);
                    for (const seg of train.segments) {
                        const sw   = seg.type === 'dwell' ? 3 : 2;
                        const dash = seg.type === 'dwell' ? '4,2' : 'none';
                        // Physics-calculation lines carry a curve (points[[km,min],...]) reflecting the
                        // vehicle's actual speed profile instead of a straight line — see
                        // TimetablePlannerPage::resolvePhysicsSegmentPoints(). Endpoints reuse
                        // segX1/segX2 (which apply the per-track offset); interior points don't need it.
                        if (seg.points && seg.points.length > 1) {
                            const n = seg.points.length;
                            const pts = seg.points.map((p, i) => {
                                const x = i === 0 ? this.segX1(seg) : (i === n - 1 ? this.segX2(seg) : this.kmToX(p[0]));
                                return `${x},${this.timeToY(p[1])}`;
                            }).join(' ');
                            s.push(`<polyline points="${pts}" fill="none" stroke="${color}" stroke-width="${sw}" stroke-dasharray="${dash}"/>`);
                        } else {
                            s.push(`<line x1="${this.segX1(seg)}" y1="${this.timeToY(seg.y1_min)}" x2="${this.segX2(seg)}" y2="${this.timeToY(seg.y2_min)}" stroke="${color}" stroke-width="${sw}" stroke-dasharray="${dash}"/>`);
                        }
                    }
                    if (train.segments.length > 0) {
                        const lx  = this.trainLabelX(train);
                        const ly  = this.trainLabelY(train);

                        // Normalize angle to [-90°, 90°] so text is never upside-down
                        let ang = this.trainLabelAngle(train);
                        if (ang > 90)  ang -= 180;
                        if (ang < -90) ang += 180;

                        // Offset 8px above the line (perpendicular, CW direction = visually upward)
                        // CW perpendicular of unit vector (cos a, sin a) is (sin a, -cos a).
                        // Divide Y by scaleY to convert screen pixels → plot coordinates.
                        const angRad = ang * Math.PI / 180;
                        const lxOff  = lx + Math.sin(angRad) * 8;
                        const lyOff  = ly - Math.cos(angRad) * 8 / sy;

                        s.push(`<text x="${lxOff}" y="${lyOff}" transform="rotate(${ang},${lxOff},${lyOff}) scale(1,${1 / sy})" font-size="10" fill="${color}" text-anchor="middle" dominant-baseline="auto" style="pointer-events:none;user-select:none;">${this.esc(train.number)}</text>`);
                    }
                    s.push(`</g>`);

                    if (this.showZlm || this.showSchluesselumlauf) {
                        for (const stop of (train.stops || [])) {
                            const stopMin = stop.arrival_min ?? stop.departure_min;
                            if (stopMin === null || stopMin === undefined) continue;
                            // Labels sit on whichever side keeps them inside the plot: to the
                            // right of the line normally, but to the left at the line's last
                            // (highest-km) station — regardless of which direction any given
                            // train travels there — so they're never clipped past the edge.
                            const isLastStation = Math.abs(stop.km - (this.meta.max_km ?? stop.km)) < 0.001;
                            const anchor = isLastStation ? 'end' : 'start';
                            const px = ml + this.kmToX(stop.km + this.trackOffsetKm(stop.track_index, stop.track_count)) + (isLastStation ? -5 : 5);
                            const py = mt + this.timeToY(stopMin) * sy;
                            if (this.showZlm && stop.zlm) {
                                stopLabels.push({ x: px, y: py - 2, text: stop.zlm, color: '#7c3aed', anchor });
                            }
                            if (this.showSchluesselumlauf && stop.schluesselumlauf) {
                                stopLabels.push({ x: px, y: py + 7, text: stop.schluesselumlauf, color: '#b45309', anchor });
                            }
                        }
                    }
                }

                s.push(`</g>`); // end plot group

                // Zuglaufmeldung / Schlüsselumlauf stop labels (collected above, screen-pixel coords)
                if (stopLabels.length > 0) {
                    s.push(`<g>`);
                    for (const lbl of stopLabels) {
                        s.push(`<text x="${lbl.x}" y="${lbl.y}" font-size="8" fill="${lbl.color}" text-anchor="${lbl.anchor}" dominant-baseline="middle" style="pointer-events:none;user-select:none;">${this.esc(lbl.text)}</text>`);
                    }
                    s.push(`</g>`);
                }

                // Station labels (top axis, outside scaled group → no scaleY)
                s.push(`<g>`);
                for (const station of this.stations) {
                    const x = ml + this.kmToX(station.km);
                    const y = mt - 5;
                    const label = this.esc(station.code || station.name.substring(0, 8));
                    s.push(`<text x="${x}" y="${y}" font-size="11" fill="#374151" text-anchor="middle" transform="rotate(-45,${x},${y})">${label}</text>`);
                }
                s.push(`</g>`);

                // Time labels (left axis, outside scaled group → use scaleY for pixel Y)
                s.push(`<g>`);
                for (const tick of this.timeTicks) {
                    const y = mt + this.timeToY(tick.min) * sy;
                    s.push(`<text x="${ml - 5}" y="${y}" font-size="10" fill="#6b7280" text-anchor="end" dominant-baseline="middle">${this.esc(tick.label)}</text>`);
                }
                s.push(`</g>`);

                s.push(`</svg>`);
                return s.join('');
            },

            zoomIn()    { this.scaleY = Math.min(5, this.scaleY * 1.4); },
            zoomOut()   { this.scaleY = Math.max(0.3, this.scaleY / 1.4); },
            resetZoom() { this.scaleY = 1.0; },

            onWheel(e) {
                if (e.ctrlKey || e.metaKey) {
                    if (e.deltaY < 0) this.zoomIn(); else this.zoomOut();
                }
            },

            exportPdf() {
                // Render at a large reference width so the SVG has high detail.
                // scaleY=1 preserves correct time proportions.
                const origWidth  = this.plotWidth;
                const origScaleY = this.scaleY;
                this.plotWidth = 2800;
                this.scaleY    = 1.0;
                let svgStr = this.renderSvg();
                const vbW  = this.svgWidth;    // capture rendered dimensions
                const vbH  = this.svgHeight;   // before restoring state
                this.plotWidth = origWidth;
                this.scaleY    = origScaleY;

                // Replace the fixed-pixel SVG root with a scalable viewBox version.
                // preserveAspectRatio="xMinYMin meet" scales down proportionally to fit the page.
                svgStr = svgStr.replace(
                    /^<svg\b[^>]*>/,
                    '<svg viewBox="0 0 ' + vbW + ' ' + vbH + '"'
                    + ' preserveAspectRatio="xMinYMin meet"'
                    + ' xmlns="http://www.w3.org/2000/svg"'
                    + ' style="display:block;width:100%;height:100%;">'
                );

                const sep      = ' \u00B7 ';
                const rawTitle = 'Bildfahrplan'
                    + (this.lineName ? sep + this.lineName : '')
                    + sep + this.selectedDate;
                const safe = function(s) {
                    return s.replace(/&/g, '&amp;').replace(/</g, '&lt;');
                };

                // @page size: A3 landscape pre-selects the largest standard paper in the print dialog.
                // The SVG fills the remaining height via flexbox so nothing is clipped.
                // All closing tags use <\/ to prevent Livewire middleware from matching them
                // during PHP response str_replace injection.
                const css = [
                    '*{box-sizing:border-box;margin:0;padding:0}',
                    '@page{size:A3 landscape;margin:8mm}',
                    'html,body{width:100%;height:100%;overflow:hidden}',
                    'body{font-family:Arial,sans-serif;display:flex;flex-direction:column}',
                    '.t{font-size:10px;font-weight:700;color:#374151;padding-bottom:2mm;flex-shrink:0}',
                    '.g{flex:1;min-height:0;display:flex;align-items:stretch}',
                    'svg{display:block;width:100%;height:100%}',
                ].join('');

                const html = '<!DOCTYPE html>'
                    + '<html lang="de"><head><meta charset="utf-8">'
                    + '<title>' + safe(rawTitle) + '<\/title>'
                    + '<style>' + css + '<\/style>'
                    + '<\/head>'
                    + '<body>'
                    + '<div class="t">' + safe(rawTitle) + '<\/div>'
                    + '<div class="g">' + svgStr + '<\/div>'
                    + '<\/body><\/html>';

                // Open the window immediately within the click-gesture so browsers allow it.
                // Then write the Blob content into it — avoids the "popup blocked due to missing
                // user activation" warning that occurs when window.open() follows async work.
                const win = window.open('', '_blank');
                if (!win) {
                    alert('Popup blockiert \u2013 bitte Popup-Blocker f\u00fcr diese Seite deaktivieren.');
                    return;
                }
                const blob = new Blob([html], { type: 'text/html' });
                const url  = URL.createObjectURL(blob);
                win.location.href = url;
                win.addEventListener('load', function () {
                    URL.revokeObjectURL(url);
                    setTimeout(function () { win.print(); }, 300);
                }, { once: true });
                win.focus();
            },

            init() {
                // If tpDataUpdated fired before this init() ran (race condition on first
                // component creation), the global listener stored it in window.__tpPending.
                if (window.__tpPending) {
                    const d = window.__tpPending;
                    window.__tpPending = null;
                    this.stations     = d.stations     || [];
                    this.trains       = d.trains       || [];
                    this.conflicts    = d.conflicts    || [];
                    this.meta         = d.meta         || {};
                    this.lineName     = d.lineName     || '';
                    this.selectedDate = d.selectedDate || '';
                }

                this.$nextTick(() => {
                    const container = this.$refs.svgContainer;
                    if (container) {
                        this.plotWidth = Math.max(600, container.clientWidth - this.marginLeft - this.marginRight - 20);
                    }
                });

                // For subsequent date changes the component already exists, so the event
                // fires after init() — $wire.on reliably receives it.
                this.$wire.on('tpDataUpdated', (payload) => {
                    this.stations     = payload.stations     || [];
                    this.trains       = payload.trains       || [];
                    this.conflicts    = payload.conflicts    || [];
                    this.meta         = payload.meta         || {};
                    this.lineName     = payload.lineName     || '';
                    this.selectedDate = payload.selectedDate || '';
                });
            },
        };
    }
    </script>

</x-filament-panels::page>
