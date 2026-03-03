<x-filament-panels::page>

    {{-- External Libraries via CDN --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="https://cdn.plot.ly/plotly-3.0.1.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

    {{-- Pass PHP data to JavaScript --}}
    <script>
        window.__glmData = @json($chartData);
    </script>

    @php
        $charts       = $chartData['sensors']       ?? [];
        $gpsPoints    = $chartData['gps_points']    ?? [];
        $events       = $chartData['events']        ?? [];
        $hasGps       = count($gpsPoints) > 0;
        $hasCharts    = count($charts) > 0;
        $kmFrom       = $chartData['km_from']       ?? null;
        $kmTo         = $chartData['km_to']         ?? null;
        $rowCount     = $chartData['row_count']     ?? 0;
        $sampledCount = $chartData['sampled_count'] ?? 0;
    @endphp

    {{-- File tab bar (only when measurement has multiple files) --}}
    @if(count($files) > 1)
        @php
            $tabBg     = 'background:#f3f4f6;border:1px solid #e5e7eb;border-radius:0.75rem;padding:4px;display:flex;gap:4px;overflow-x:auto;margin-bottom:1rem;';
            $tabActive = 'display:flex;flex-direction:column;flex-shrink:0;border-radius:0.5rem;padding:8px 14px;font-size:0.875rem;font-weight:600;text-decoration:none;background:white;color:#111827;box-shadow:0 1px 3px rgba(0,0,0,.15);border:1px solid #d1d5db;';
            $tabInact  = 'display:flex;flex-direction:column;flex-shrink:0;border-radius:0.5rem;padding:8px 14px;font-size:0.875rem;font-weight:500;text-decoration:none;color:#6b7280;';
            $tabSep    = 'width:1px;align-self:stretch;margin:4px 2px;background:#d1d5db;flex-shrink:0;';
            $subStyle  = 'font-size:0.7rem;opacity:0.65;margin-top:1px;white-space:nowrap;';
        @endphp

        <div style="{{ $tabBg }}">

            {{-- Integrated view --}}
            <a href="{{ $baseUrl }}"
               style="{{ $fileId === null ? $tabActive : $tabInact }}">
                <span>Integriert</span>
                <span style="{{ $subStyle }}">alle {{ count($files) }} Dateien</span>
            </a>

            {{-- Separator --}}
            <div style="{{ $tabSep }}"></div>

            {{-- One tab per file --}}
            @foreach($files as $file)
                <a href="{{ $baseUrl }}?file_id={{ $file['id'] }}"
                   style="{{ $fileId === $file['id'] ? $tabActive : $tabInact }}">
                    <span style="max-width:14rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $file['name'] }}</span>
                    @if($file['km_from'] !== null && $file['km_to'] !== null)
                        <span style="{{ $subStyle }}">
                            km {{ number_format($file['km_from'], 3, ',', '.') }} – {{ number_format($file['km_to'], 3, ',', '.') }}
                        </span>
                    @endif
                </a>
            @endforeach

        </div>
    @endif

    {{-- Info bar --}}
    <div class="mb-4 flex flex-wrap items-center gap-4 text-sm text-gray-500 dark:text-gray-400">
        @if($kmFrom !== null && $kmTo !== null)
            <span class="font-medium text-gray-700 dark:text-gray-300">
                km {{ number_format($kmFrom, 3, ',', '.') }} – {{ number_format($kmTo, 3, ',', '.') }}
            </span>
        @endif
        <span>{{ number_format($rowCount) }} {{ __('railsky.track_geometry.labels.rows') }}</span>
        @if($sampledCount < $rowCount)
            <span class="text-yellow-600 dark:text-yellow-400">
                ({{ __('railsky.track_geometry.messages.downsampled', ['n' => number_format($sampledCount)]) }})
            </span>
        @endif
        <span>{{ count($charts) }} {{ __('railsky.track_geometry.labels.charts') }}</span>
        @if(count($events) > 0)
            <span class="text-blue-600 dark:text-blue-400">
                {{ count($events) }} {{ __('railsky.track_geometry.labels.events') }}
            </span>
        @endif
    </div>

    @if(!$hasCharts)
        <div class="rounded-lg border border-gray-200 bg-white p-8 text-center text-gray-500 dark:border-gray-700 dark:bg-gray-800">
            {{ __('railsky.track_geometry.messages.no_data') }}
        </div>
    @else

        {{-- Controls bar: chart toggles + export dropdown (Alpine.js, inline styles) --}}
        <div class="mb-4 flex flex-wrap items-center gap-x-6 gap-y-2 rounded-lg border border-gray-200 bg-white px-4 py-3 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <span class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                {{ __('railsky.track_geometry.labels.show') }}:
            </span>

            {{-- One checkbox per chart group --}}
            @foreach($charts as $chart)
                <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;font-size:0.875rem;color:inherit">
                    <input type="checkbox"
                           id="toggle-{{ $chart['code'] }}"
                           class="glm-chart-toggle"
                           data-chart="{{ $chart['code'] }}"
                           {{ $chart['default_visible'] ? 'checked' : '' }}>
                    {{ $chart['title'] }}
                </label>
            @endforeach

            {{-- Map toggle --}}
            @if($hasGps)
                <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;font-size:0.875rem;color:inherit">
                    <input type="checkbox" id="toggle-map" checked>
                    {{ __('railsky.track_geometry.labels.gps_map') }}
                </label>
            @endif

            {{-- Export dropdown (Alpine.js) --}}
            <div x-data="{ open: false }" @click.outside="open = false"
                 style="position:relative;margin-left:auto">
                <button type="button"
                        @click="open = !open"
                        class="fi-btn fi-btn-size-sm fi-color-gray fi-btn-color-gray"
                        style="display:inline-flex;align-items:center;gap:6px">
                    <x-heroicon-o-arrow-down-tray class="h-4 w-4"/>
                    <span>{{ __('railsky.track_geometry.actions.export_charts') }}</span>
                    <x-heroicon-o-chevron-down class="h-3 w-3"/>
                </button>

                <div x-show="open"
                     x-transition
                     style="position:absolute;right:0;top:calc(100% + 4px);z-index:50;min-width:9rem;background:white;border:1px solid #e5e7eb;border-radius:0.5rem;box-shadow:0 4px 12px rgba(0,0,0,.12);overflow:hidden"
                     @class(['dark:bg-gray-800 dark:border-gray-700' => true])>
                    <button type="button"
                            id="glm-export-png"
                            @click="open = false"
                            style="display:flex;width:100%;align-items:center;gap:8px;padding:8px 16px;font-size:0.875rem;text-align:left;background:none;border:none;cursor:pointer"
                            class="hover:bg-gray-50 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300">
                        <x-heroicon-o-photo class="h-4 w-4 shrink-0"/>
                        PNG
                    </button>
                    <button type="button"
                            id="glm-export-pdf"
                            @click="open = false"
                            style="display:flex;width:100%;align-items:center;gap:8px;padding:8px 16px;font-size:0.875rem;text-align:left;background:none;border:none;cursor:pointer;border-top:1px solid #e5e7eb"
                            class="hover:bg-gray-50 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300">
                        <x-heroicon-o-document class="h-4 w-4 shrink-0"/>
                        PDF
                    </button>
                </div>
            </div>
        </div>

        {{-- One chart card per group --}}
        <div class="space-y-4" id="glm-charts-container">
            @foreach($charts as $chart)
                <div id="card-{{ $chart['code'] }}"
                     class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900"
                     style="{{ $chart['default_visible'] ? '' : 'display:none' }}">
                    <div class="flex items-center justify-between border-b border-gray-200 px-4 py-2 dark:border-gray-700">
                        <h3 class="font-medium text-gray-800 dark:text-gray-200">
                            {{ $chart['title'] }}
                            @if($chart['unit'])
                                <span class="ml-1 text-xs text-gray-500">[{{ $chart['unit'] }}]</span>
                            @endif
                        </h3>
                        <div class="flex items-center gap-2">
                            @foreach($chart['thresholds'] as $threshold)
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium text-white"
                                      style="background-color: {{ $threshold['color'] }}">
                                    {{ $threshold['label'] }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                    <div id="chart-{{ $chart['code'] }}" style="height: 380px;"></div>
                </div>
            @endforeach
        </div>

        {{-- GPS Map --}}
        @if($hasGps)
            <div id="card-map"
                 class="mt-6 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="border-b border-gray-200 px-4 py-2 dark:border-gray-700">
                    <h3 class="font-medium text-gray-800 dark:text-gray-200">
                        {{ __('railsky.track_geometry.labels.gps_map') }}
                        <span class="ml-2 text-xs text-gray-500">{{ number_format(count($gpsPoints)) }} {{ __('railsky.track_geometry.labels.points') }}</span>
                    </h3>
                </div>
                <div id="glm-map" style="height: 400px;"></div>
            </div>
        @endif

    @endif

    {{-- GLM Sections Table — computed violation sections; user can promote individual ones to InfDefect --}}
    @php
        $glmSectionsTotalCount = $record->sections()->count();
        $glmSections = $record->sections()
            ->orderByRaw("CASE severity WHEN 'critical' THEN 0 WHEN 'major' THEN 1 ELSE 2 END")
            ->orderBy('km_from')
            ->limit(500)
            ->get();
    @endphp
    @if($glmSections->isNotEmpty())
        <div id="card-glm-sections" style="margin-top:1.5rem;overflow:hidden;border-radius:0.5rem;border:1px solid #e5e7eb;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.08);">
            <div style="display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #e5e7eb;padding:0.625rem 1rem;">
                <h3 style="font-size:0.875rem;font-weight:600;color:#1f2937;margin:0;">
                    {{ __('railsky.track_geometry.labels.glm_sections') }}
                    <span style="margin-left:0.5rem;font-size:0.75rem;font-weight:400;color:#6b7280;">
                        {{ number_format($glmSectionsTotalCount) }}
                        @if($glmSectionsTotalCount > 500)
                            &mdash; {{ __('railsky.track_geometry.labels.defects_showing_top', ['n' => 500]) }}
                        @endif
                    </span>
                </h3>
            </div>
            <div style="overflow-x:auto;">
                <table style="width:100%;font-size:0.8125rem;border-collapse:collapse;">
                    <thead>
                        <tr style="border-bottom:1px solid #e5e7eb;background:#f9fafb;text-align:left;">
                            <th style="padding:0.5rem 0.75rem;font-size:0.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:#6b7280;white-space:nowrap;">{{ __('railsky.track_geometry.labels.severity') }}</th>
                            <th style="padding:0.5rem 0.75rem;font-size:0.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:#6b7280;white-space:nowrap;">{{ __('railsky.track_geometry.labels.sensor') }}</th>
                            <th style="padding:0.5rem 0.75rem;font-size:0.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:#6b7280;white-space:nowrap;">{{ __('railsky.track_geometry.labels.section_km') }}</th>
                            <th style="padding:0.5rem 0.75rem;font-size:0.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:#6b7280;white-space:nowrap;text-align:right;">{{ __('railsky.track_geometry.labels.section_length_m') }}</th>
                            <th style="padding:0.5rem 0.75rem;font-size:0.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:#6b7280;white-space:nowrap;text-align:right;">Min / Max</th>
                            <th style="padding:0.5rem 0.75rem;font-size:0.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:#6b7280;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($glmSections as $section)
                            @php
                                $sevBg   = match($section->severity) {
                                    'critical' => '#FEE2E2', 'major' => '#FEF3C7', default => '#E0F2FE'
                                };
                                $sevFg   = match($section->severity) {
                                    'critical' => '#991B1B', 'major' => '#92400E', default => '#0369A1'
                                };
                                $rowBg   = $loop->even ? '#f9fafb' : '#fff';
                                $unit    = $section->sensor_unit ? " {$section->sensor_unit}" : '';
                            @endphp
                            <tr style="background:{{ $rowBg }};border-bottom:1px solid #f3f4f6;">
                                {{-- Severity badge --}}
                                <td style="padding:0.5rem 0.75rem;white-space:nowrap;">
                                    <span style="display:inline-flex;align-items:center;border-radius:9999px;padding:0.125rem 0.5rem;font-size:0.7rem;font-weight:600;background:{{ $sevBg }};color:{{ $sevFg }};">
                                        {{ __('railsky.track_geometry.defect.severity.' . $section->severity) }}
                                    </span>
                                </td>
                                {{-- Sensor --}}
                                <td style="padding:0.5rem 0.75rem;white-space:nowrap;font-family:monospace;font-size:0.75rem;color:#374151;">
                                    {{ $section->sensor_code }}
                                    @if($section->sensor_name && $section->sensor_name !== $section->sensor_code)
                                        <span style="color:#9ca3af;font-family:inherit;"> {{ $section->sensor_name }}</span>
                                    @endif
                                </td>
                                {{-- km range --}}
                                <td style="padding:0.5rem 0.75rem;white-space:nowrap;font-family:monospace;font-size:0.75rem;color:#374151;">
                                    {{ number_format((float) $section->km_from, 3, ',', '.') }}
                                    @if($section->km_from != $section->km_to)
                                        &nbsp;–&nbsp;{{ number_format((float) $section->km_to, 3, ',', '.') }}
                                    @endif
                                </td>
                                {{-- Section length --}}
                                <td style="padding:0.5rem 0.75rem;white-space:nowrap;font-family:monospace;font-size:0.75rem;color:#374151;text-align:right;">
                                    {{ number_format((float) $section->section_length_m, 0, ',', '.') }}&thinsp;m
                                </td>
                                {{-- Min / Max --}}
                                <td style="padding:0.5rem 0.75rem;white-space:nowrap;font-family:monospace;font-size:0.75rem;color:#374151;text-align:right;">
                                    {{ number_format((float) $section->value_min, 2, ',', '.') }}{{ $unit }}
                                    &nbsp;/&nbsp;
                                    {{ number_format((float) $section->value_max, 2, ',', '.') }}{{ $unit }}
                                </td>
                                {{-- Action --}}
                                <td style="padding:0.5rem 0.75rem;white-space:nowrap;text-align:right;">
                                    @if($section->isPromoted())
                                        <a href="{{ $this->defectManageUrl($section->inf_defect_id) }}"
                                           style="display:inline-flex;align-items:center;gap:4px;border-radius:4px;border:1px solid #d1fae5;background:#ecfdf5;padding:0.25rem 0.625rem;font-size:0.75rem;font-weight:500;color:#065f46;text-decoration:none;">
                                            ✓ {{ __('railsky.track_geometry.actions.manage_defect') }}
                                        </a>
                                    @else
                                        <button
                                            wire:click="promoteToDefect({{ $section->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="promoteToDefect({{ $section->id }})"
                                            type="button"
                                            style="display:inline-flex;align-items:center;gap:4px;border-radius:4px;border:1px solid #d1d5db;background:#fff;padding:0.25rem 0.625rem;font-size:0.75rem;font-weight:500;color:#374151;cursor:pointer;"
                                            onmouseover="this.style.background='#f9fafb'"
                                            onmouseout="this.style.background='#fff'">
                                            ↗ {{ __('railsky.track_geometry.actions.promote_to_defect') }}
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <script>
    (function () {
        const data       = window.__glmData || {};
        const charts     = data.sensors     || [];
        const gpsPoints  = data.gps_points  || [];
        const events     = data.events      || [];
        const gaps       = data.gaps        || [];   // [[km_start, km_end], ...]
        const isDark     = document.documentElement.classList.contains('dark');

        const textColor  = isDark ? '#9CA3AF' : '#374151';
        const gridColor  = isDark ? '#374151' : '#E5E7EB';
        const paperBg    = isDark ? '#111827' : '#ffffff';
        const plotBg     = isDark ? '#1F2937' : '#f9fafb';

        const TRACE_COLORS = [
            'rgb(255, 99, 132)',
            'rgb(54, 162, 235)',
            'rgb(75, 192, 192)',
            'rgb(255, 159, 64)',
            'rgb(153, 102, 255)',
        ];

        // Track which chart IDs have been rendered
        const renderedCharts = new Set();
        const chartIds = charts.map(function (c) { return 'chart-' + c.code; });

        // ---------------------------------------------------------------
        // Gap coordinate compression
        // Gaps are rendered as a fixed narrow strip (DISPLAY_GAP_KM) instead
        // of their true km width, so large gaps don't dominate the chart.
        // All x-coordinates are remapped through mapX().
        // ---------------------------------------------------------------
        var DISPLAY_GAP_KM = 0.050;

        function buildGapRemap() {
            if (!gaps.length) return null;
            var sg = gaps.slice().sort(function (a, b) { return a[0] - b[0]; });
            var entries = [], cumShift = 0;
            sg.forEach(function (g) {
                cumShift += (g[1] - g[0]) - DISPLAY_GAP_KM;
                entries.push({ gapStart: g[0], gapEnd: g[1], cumAfter: cumShift });
            });

            function toDisplay(km) {
                var shift = 0;
                for (var i = 0; i < entries.length; i++) {
                    var e = entries[i];
                    if (km <= e.gapStart) break;
                    if (km < e.gapEnd) {
                        // Inside gap: proportional interpolation
                        var ps = i > 0 ? entries[i - 1].cumAfter : 0;
                        return (e.gapStart - ps) + ((km - e.gapStart) / (e.gapEnd - e.gapStart)) * DISPLAY_GAP_KM;
                    }
                    shift = e.cumAfter;
                }
                return km - shift;
            }

            // Pre-compute display-space gap rectangles [[dStart, dEnd], ...]
            var displayGaps = entries.map(function (e, i) {
                var ps = i > 0 ? entries[i - 1].cumAfter : 0;
                var dStart = e.gapStart - ps;
                return [dStart, dStart + DISPLAY_GAP_KM];
            });

            return { toDisplay: toDisplay, displayGaps: displayGaps, sortedGaps: sg };
        }

        var gapMap = buildGapRemap();
        var mapX   = gapMap ? gapMap.toDisplay : function (km) { return km; };

        // ---------------------------------------------------------------
        // Tick generation: always produces explicit tickVals/tickTexts so
        // we never rely on Plotly's auto-format (which can be unreliable
        // across versions).
        //
        // For the gap case, per-segment ticks show original km in display
        // coordinates.  For the no-gap case, uniform ticks across the full
        // data range with density appropriate for the initial 1-km viewport.
        //
        // The interval is always chosen for ≤ 8 ticks in the initial view
        // (min(fullSpan, 1 km)), ensuring good density after pan/zoom.
        // ---------------------------------------------------------------
        function pickInterval(span) {
            var STEPS = [0.001, 0.002, 0.005, 0.01, 0.02, 0.05, 0.1, 0.2, 0.5, 1, 2, 5, 10];
            for (var si = 0; si < STEPS.length; si++) {
                if (span / STEPS[si] <= 8) return STEPS[si];
            }
            return STEPS[STEPS.length - 1];
        }

        function buildAxisTicks(dataMin, dataMax) {
            var realSpan = dataMax - dataMin;
            if (realSpan < 1e-9) return null;

            var tickMap = {};
            function addTick(origKm) {
                origKm = Math.round(origKm * 1e6) / 1e6;
                var dkm = mapX(origKm);
                var key = dkm.toFixed(8);
                if (!tickMap[key]) tickMap[key] = { val: dkm, text: origKm.toFixed(3) };
            }

            if (gapMap) {
                // Gap case: generate ticks per data segment, skip gap interiors
                var sg = gapMap.sortedGaps;
                var segs = [];
                var segStart = dataMin;
                sg.forEach(function (g) {
                    var segEnd = Math.min(g[0], dataMax);
                    if (segEnd > segStart + 1e-6) segs.push([segStart, segEnd]);
                    segStart = Math.max(g[1], dataMin);
                });
                if (dataMax > segStart + 1e-6) segs.push([segStart, dataMax]);
                if (!segs.length) return null;

                var totalRealSpan = segs.reduce(function (s, seg) {
                    return s + (seg[1] - seg[0]);
                }, 0);
                // Interval sized for ≤ 8 ticks in a 1-km window (or total span if smaller)
                var interval = pickInterval(Math.min(totalRealSpan, 1.0));

                segs.forEach(function (seg) {
                    addTick(seg[0]);
                    addTick(seg[1]);
                    var km = Math.round(Math.ceil(seg[0] / interval) * interval * 1e6) / 1e6;
                    while (km <= seg[1] + interval * 0.001) {
                        addTick(km);
                        km = Math.round((km + interval) * 1e6) / 1e6;
                    }
                });
            } else {
                // No-gap case: uniform ticks for the full range
                var interval = pickInterval(Math.min(realSpan, 1.0));
                addTick(dataMin);
                addTick(dataMax);
                var km = Math.round(Math.ceil(dataMin / interval) * interval * 1e6) / 1e6;
                var count = 0;
                while (km <= dataMax + interval * 0.001 && count < 300) {
                    addTick(km);
                    km = Math.round((km + interval) * 1e6) / 1e6;
                    count++;
                }
            }

            var sorted = Object.values(tickMap).sort(function (a, b) { return a.val - b.val; });
            if (!sorted.length) return null;
            return {
                tickVals:  sorted.map(function (t) { return t.val; }),
                tickTexts: sorted.map(function (t) { return t.text; })
            };
        }

        // ---------------------------------------------------------------
        // Insert null-y break points at original gap boundaries.
        // After mapX() is applied in plotTraces the nulls land at the
        // correct compressed positions.
        // ---------------------------------------------------------------
        function insertGapNulls(traceData) {
            if (!gaps.length) return traceData;
            var extra = [];
            gaps.forEach(function (g) {
                extra.push([g[0], null]);
                extra.push([g[1], null]);
            });
            return traceData.concat(extra).sort(function (a, b) { return a[0] - b[0]; });
        }

        // ---------------------------------------------------------------
        // Gap shapes + annotations (narrow strips in display coordinates)
        // ---------------------------------------------------------------
        var _gapRects = gapMap ? gapMap.displayGaps : gaps.map(function (g) { return [g[0], g[1]]; });

        var gapShapes = _gapRects.map(function (dg) {
            return {
                type: 'rect', xref: 'x', yref: 'paper',
                x0: dg[0], x1: dg[1], y0: 0, y1: 1,
                fillcolor: 'rgba(251, 191, 36, 0.30)',
                line: { width: 1, color: 'rgba(251, 191, 36, 0.8)', dash: 'dot' }
            };
        });

        var gapAnnotations = _gapRects.map(function (dg, i) {
            var origGap = gaps[i];
            var label = origGap
                ? 'fehlt<br>km\u00a0' + origGap[0].toFixed(3) + '\u2013' + origGap[1].toFixed(3)
                : 'fehlt';
            return {
                x: (dg[0] + dg[1]) / 2,
                y: 0.5,
                xref: 'x', yref: 'paper',
                text: label,
                showarrow: false,
                textangle: -90,
                font: { size: 9, color: '#92400E', family: 'sans-serif' },
                bgcolor: 'rgba(254, 243, 199, 0.90)',
                bordercolor: 'rgba(251, 191, 36, 0.8)',
                borderwidth: 1,
                borderpad: 3
            };
        });

        // ---------------------------------------------------------------
        // Event shapes – mapped to compressed display coordinates
        // ---------------------------------------------------------------
        const eventShapes = [];
        const eventAnnotations = [];
        events.forEach(function (ev) {
            const km = ev[0], label = ev[1] || '';
            if (!label) return;
            const dkm = mapX(km);
            eventShapes.push({
                type: 'line', xref: 'x', yref: 'paper',
                x0: dkm, x1: dkm, y0: 0, y1: 1,
                line: { color: '#6366F1', width: 1, dash: 'dot' }
            });
            eventAnnotations.push({
                x: dkm, y: 1, xref: 'x', yref: 'paper',
                text: label, showarrow: false, textangle: -90,
                xanchor: 'left', yanchor: 'top',
                font: { size: 9, color: '#6366F1' }
            });
        });

        // ---------------------------------------------------------------
        // Y-axis range – priority order:
        //   1. display_min / display_max set explicitly on the sensor model
        //      (10 % margin added so the boundary lines are fully visible).
        //   2. Critical (Sofortmaßnahme) threshold bounds – only when BOTH
        //      a min_value AND a max_value threshold are configured (20 % margin).
        //   3. Plotly autorange (return null).
        // ---------------------------------------------------------------
        function computeYRange(chart) {
            var dMin = chart.display_min, dMax = chart.display_max;

            if (dMin !== null && dMin !== undefined && dMax !== null && dMax !== undefined) {
                var span   = dMax - dMin;
                var margin = span > 0 ? span * 0.10 : Math.abs(dMax) * 0.10 || 1;
                return [dMin - margin, dMax + margin];
            }

            // Fall back to critical thresholds (both bounds must be present)
            var yMin = Infinity, yMax = -Infinity;
            (chart.thresholds || []).forEach(function (t) {
                if (t.severity !== 'critical') return;
                if (t.min_value !== null && t.min_value !== undefined) {
                    yMin = Math.min(yMin, t.min_value);
                }
                if (t.max_value !== null && t.max_value !== undefined) {
                    yMax = Math.max(yMax, t.max_value);
                }
            });
            if (yMin === Infinity || yMax === -Infinity) return null; // autorange

            var span   = yMax - yMin;
            var margin = span > 0 ? span * 0.20 : Math.abs(yMax) * 0.20 || 1;
            return [yMin - margin, yMax + margin];
        }

        // ---------------------------------------------------------------
        // Render a single chart group
        // ---------------------------------------------------------------
        function renderChart(chart) {
            const el = document.getElementById('chart-' + chart.code);
            if (!el) return;

            const traces = chart.traces || [];
            if (!traces.length) return;

            // Collect original km range from trace data
            let firstKm = 0, maxKm = 0;
            for (var ti = 0; ti < traces.length; ti++) {
                if (traces[ti].data && traces[ti].data.length) {
                    const xs = traces[ti].data.map(function (d) { return d[0]; });
                    firstKm = xs[0];
                    maxKm = Math.max.apply(null, xs);
                    break;
                }
            }
            // Display-space equivalents (after gap compression)
            const dFirstKm = mapX(firstKm);
            const dMaxKm   = mapX(maxKm);

            // Store full DISPLAY range for export
            el._glmFullRange = [dFirstKm, dMaxKm];

            const plotTraces = traces.map(function (trace, ti) {
                const d = insertGapNulls(trace.data || []);
                const unit = trace.unit || chart.unit || '';
                return {
                    x: d.map(function (p) { return mapX(p[0]); }),   // compressed display x
                    y: d.map(function (p) { return p[1]; }),
                    // customdata carries the original km for the hover label
                    customdata: d.map(function (p) { return p[0]; }),
                    hovertemplate: 'km %{customdata:.3f}<br>' + trace.name + ': %{y:.4f}'
                        + (unit ? ' ' + unit : '') + '<extra></extra>',
                    mode: 'lines',
                    connectgaps: false,
                    name: trace.name + (trace.unit ? ' [' + trace.unit + ']' : ''),
                    line: { width: 1, color: TRACE_COLORS[ti % TRACE_COLORS.length] }
                };
            });

            // Threshold lines span the full display range
            const thresholdShapes = [];
            (chart.thresholds || []).forEach(function (t) {
                if (t.min_value !== null && t.min_value !== undefined) {
                    thresholdShapes.push({
                        type: 'line', xref: 'x', yref: 'y',
                        x0: dFirstKm, x1: dMaxKm, y0: t.min_value, y1: t.min_value,
                        line: { color: t.color || 'red', width: 2, dash: 'dashdot' }
                    });
                }
                if (t.max_value !== null && t.max_value !== undefined) {
                    thresholdShapes.push({
                        type: 'line', xref: 'x', yref: 'y',
                        x0: dFirstKm, x1: dMaxKm, y0: t.max_value, y1: t.max_value,
                        line: { color: t.color || 'red', width: 2, dash: 'dashdot' }
                    });
                }
            });

            const yRange      = computeYRange(chart);
            const axisTicks   = buildAxisTicks(firstKm, maxKm);

            Plotly.newPlot(el, plotTraces, {
                margin: { t: 10, r: 20, b: 60, l: 55 },
                paper_bgcolor: paperBg,
                plot_bgcolor: plotBg,
                dragmode: 'pan',
                xaxis: {
                    title: { text: 'km', font: { color: textColor } },
                    color: textColor,
                    tickcolor: textColor,
                    tickfont: { color: textColor },
                    gridcolor: gridColor,
                    tickmode:  axisTicks ? 'array' : 'auto',
                    tickvals:  axisTicks ? axisTicks.tickVals  : undefined,
                    ticktext:  axisTicks ? axisTicks.tickTexts : undefined,
                    tickangle: -30,
                    range: [dFirstKm, Math.min(dFirstKm + 1, dMaxKm)]
                },
                yaxis: {
                    title: { text: chart.unit || '', font: { color: textColor } },
                    color: textColor,
                    tickcolor: textColor,
                    tickfont: { color: textColor },
                    gridcolor: gridColor,
                    range: yRange || undefined,
                    autorange: yRange ? false : true
                },
                shapes: thresholdShapes.concat(eventShapes).concat(gapShapes),
                annotations: eventAnnotations.concat(gapAnnotations),
                showlegend: true,
                legend: {
                    orientation: 'h', xanchor: 'center', x: 0.5,
                    yanchor: 'bottom', y: -0.25,
                    font: { size: 11, color: textColor }, bgcolor: 'rgba(0,0,0,0)'
                }
            }, {
                responsive: true,
                displayModeBar: true,
                modeBarButtonsToRemove: ['select2d', 'lasso2d'],
                scrollZoom: true
            });

            // Store data x-range on the element for constraint checks and sync clamping
            el._dataXMin = dFirstKm;
            el._dataXMax = dMaxKm;

            // Prevent panning beyond the data range.
            // Uses a per-element flag to avoid triggering itself recursively.
            el._constraining = false;
            el.on('plotly_relayout', function (eventData) {
                if (el._constraining) return;
                var x0 = eventData['xaxis.range[0]'];
                var x1 = eventData['xaxis.range[1]'];
                if (typeof x0 !== 'number' && typeof x1 !== 'number') return;

                var nx0 = typeof x0 === 'number' ? x0 : null;
                var nx1 = typeof x1 === 'number' ? x1 : null;
                var needClamp = false;

                if (nx0 !== null && nx0 < dFirstKm) { nx0 = dFirstKm; needClamp = true; }
                if (nx1 !== null && nx1 > dMaxKm)   { nx1 = dMaxKm;   needClamp = true; }

                if (needClamp) {
                    var upd = {};
                    if (nx0 !== null) upd['xaxis.range[0]'] = nx0;
                    if (nx1 !== null) upd['xaxis.range[1]'] = nx1;
                    el._constraining = true;
                    Plotly.relayout(el, upd).then(function () { el._constraining = false; });
                }
            });

            renderedCharts.add(chart.code);
        }

        // Render all initially-visible charts
        charts.forEach(function (chart) {
            if (chart.default_visible) {
                renderChart(chart);
            }
        });

        // ---------------------------------------------------------------
        // Synchronize x-axis pan/zoom (only among rendered, visible charts)
        // Clamp synced range to the slave's data bounds so that the slave's
        // pan-constraint listener never needs to fire an extra relayout.
        // ---------------------------------------------------------------
        function syncCharts(masterChartId, slaveChartIds) {
            const masterEl = document.getElementById(masterChartId);
            if (!masterEl) return;
            masterEl.on('plotly_relayout', function (eventData) {
                const x0 = eventData['xaxis.range[0]'];
                const x1 = eventData['xaxis.range[1]'];
                if (x0 !== undefined && x1 !== undefined) {
                    slaveChartIds.forEach(function (slaveId) {
                        const slaveEl = document.getElementById(slaveId);
                        // Only sync if rendered and card is visible
                        const card = document.getElementById('card-' + slaveId.replace('chart-', ''));
                        if (!slaveEl || !card || card.style.display === 'none') return;
                        if (slaveEl._constraining) return;

                        // Clamp to slave's data range to avoid triggering its constraint
                        var sx0 = slaveEl._dataXMin !== undefined ? Math.max(x0, slaveEl._dataXMin) : x0;
                        var sx1 = slaveEl._dataXMax !== undefined ? Math.min(x1, slaveEl._dataXMax) : x1;
                        Plotly.relayout(slaveEl, { 'xaxis.range': [sx0, sx1] });
                    });
                }
            });
        }

        chartIds.forEach(function (id, i) {
            syncCharts(id, chartIds.filter(function (_, j) { return j !== i; }));
        });

        // ---------------------------------------------------------------
        // Chart toggle checkboxes
        // ---------------------------------------------------------------
        document.querySelectorAll('.glm-chart-toggle').forEach(function (checkbox) {
            checkbox.addEventListener('change', function () {
                const code = this.dataset.chart;
                const card = document.getElementById('card-' + code);
                const chartEl = document.getElementById('chart-' + code);
                if (!card) return;

                if (this.checked) {
                    card.style.display = 'block';
                    // Render lazily if not yet rendered
                    if (!renderedCharts.has(code)) {
                        const chart = charts.find(function (c) { return c.code === code; });
                        if (chart) renderChart(chart);
                    } else if (chartEl) {
                        // Trigger resize in case the container size changed
                        Plotly.relayout(chartEl, { autosize: true });
                    }
                } else {
                    card.style.display = 'none';
                }
            });
        });

        // Map toggle
        const mapToggle = document.getElementById('toggle-map');
        if (mapToggle) {
            mapToggle.addEventListener('change', function () {
                const mapCard = document.getElementById('card-map');
                if (mapCard) mapCard.style.display = this.checked ? 'block' : 'none';
            });
        }


        // ---------------------------------------------------------------
        // Export helpers
        // ---------------------------------------------------------------

        // Collect all visible chart elements with their metadata
        function visibleCharts() {
            return charts.filter(function (chart) {
                const card = document.getElementById('card-' + chart.code);
                return card && card.style.display !== 'none';
            });
        }

        // Expand a chart to full range, capture PNG dataURL, restore 1-km view
        function captureChart(chart, imgWidth, imgHeight) {
            const chartEl = document.getElementById('chart-' + chart.code);
            if (!chartEl) return Promise.resolve(null);
            const fullRange = chartEl._glmFullRange;
            if (!fullRange) return Promise.resolve(null);

            return Plotly.relayout(chartEl, { 'xaxis.range': fullRange })
                .then(function () {
                    return Plotly.toImage(chartEl, { format: 'png', width: imgWidth, height: imgHeight, scale: 2 });
                })
                .then(function (url) {
                    // Restore 1-km view
                    Plotly.relayout(chartEl, {
                        'xaxis.range': [fullRange[0], Math.min(fullRange[0] + 1, fullRange[1])]
                    });
                    return url;
                });
        }

        // PNG export – one file per chart
        function exportPng() {
            visibleCharts().forEach(function (chart) {
                captureChart(chart, 5000, 800).then(function (url) {
                    if (!url) return;
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = chart.code + '_chart.png';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                });
            });
        }

        // PDF export – all visible charts sequentially on A4 landscape pages
        function exportPdf() {
            const visible = visibleCharts();
            if (!visible.length) return;

            // A4 landscape in mm: 297 × 210
            const pageW = 297, pageH = 210;
            const margin = 10;
            const titleH = 8;   // mm reserved for chart title
            const imgW = pageW - 2 * margin;
            const imgH = pageH - 2 * margin - titleH;

            // px dimensions for Plotly capture (72 dpi equivalent, scale=2)
            const pxW = Math.round(imgW * 3.78);   // 1 mm ≈ 3.78 px at 96 dpi
            const pxH = Math.round(imgH * 3.78);

            // Build promises sequentially so pages stay in order
            var chain = Promise.resolve();
            var doc = null;

            visible.forEach(function (chart, i) {
                chain = chain.then(function () {
                    return captureChart(chart, pxW, pxH);
                }).then(function (url) {
                    if (!url) return;

                    if (!doc) {
                        // jsPDF loaded as UMD under window.jspdf
                        const { jsPDF } = window.jspdf;
                        doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
                    } else {
                        doc.addPage();
                    }

                    // Title
                    const title = chart.title + (chart.unit ? '  [' + chart.unit + ']' : '');
                    doc.setFontSize(10);
                    doc.setTextColor(55, 65, 81);   // gray-700
                    doc.text(title, margin, margin + 5);

                    // Image
                    doc.addImage(url, 'PNG', margin, margin + titleH, imgW, imgH);
                });
            });

            chain.then(function () {
                if (doc) {
                    const measurementName = (data.measurement_name || 'glm').replace(/[^a-z0-9_-]/gi, '_');
                    doc.save(measurementName + '_charts.pdf');
                }
            });
        }

        // ---------------------------------------------------------------
        // Export buttons (Alpine.js handles the dropdown open/close)
        // ---------------------------------------------------------------
        const exportPngBtn = document.getElementById('glm-export-png');
        const exportPdfBtn = document.getElementById('glm-export-pdf');

        if (exportPngBtn) exportPngBtn.addEventListener('click', exportPng);
        if (exportPdfBtn) exportPdfBtn.addEventListener('click', exportPdf);

        // ---------------------------------------------------------------
        // Leaflet Map with 3 tile layers + layer switcher
        // ---------------------------------------------------------------
        if (gpsPoints.length > 0 && typeof L !== 'undefined') {
            const mapEl = document.getElementById('glm-map');
            if (mapEl) {
                const firstValid = gpsPoints.find(function (p) { return p[0] && p[1]; });
                if (firstValid) {
                    const map = L.map('glm-map', {
                        center: [firstValid[0], firstValid[1]], zoom: 14, maxZoom: 22
                    });

                    const osmHot = L.tileLayer(
                        'https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png', {
                            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                            maxZoom: 20
                        }
                    ).addTo(map);

                    const esriAerial = L.tileLayer(
                        'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                            attribution: '&copy; Esri &mdash; Maxar, Earthstar Geographics', maxZoom: 22
                        }
                    );

                    const openRailwayMap = L.tileLayer(
                        'https://{s}.tiles.openrailwaymap.org/standard/{z}/{x}/{y}.png', {
                            attribution: '&copy; <a href="https://www.openrailwaymap.org/">OpenRailwayMap</a>, OpenStreetMap contributors',
                            maxZoom: 19
                        }
                    );

                    L.control.layers({
                        'OSM High-Res': osmHot,
                        'Luftbilder': esriAerial,
                        'OpenRailwayMap': openRailwayMap
                    }).addTo(map);

                    const latLngs = [];
                    gpsPoints.forEach(function (p) {
                        if (!p[0] || !p[1]) return;
                        latLngs.push([p[0], p[1]]);

                        // Build tooltip: station + all sensor deviations
                        var tooltipHtml = '<strong>km\u00a0' + parseFloat(p[3]).toFixed(3) + '</strong>';
                        var devs = p[4] || [];
                        devs.forEach(function (d) {
                            // d: [name, value, unit, severity, color]
                            var style = d[3] !== 'ok'
                                ? 'color:' + d[4] + ';font-weight:600'
                                : 'color:#374151';
                            tooltipHtml += '<br><span style="' + style + '">'
                                + d[0] + ':\u00a0' + d[1]
                                + (d[2] ? '\u00a0' + d[2] : '')
                                + '</span>';
                        });

                        L.circleMarker([p[0], p[1]], {
                            radius: 4, color: p[2] || 'blue',
                            fillColor: p[2] || 'blue', fillOpacity: 0.85, weight: 1
                        }).addTo(map).bindTooltip(tooltipHtml, { sticky: true });
                    });

                    if (latLngs.length > 1) {
                        L.polyline(latLngs, { color: 'blue', weight: 2 }).addTo(map);
                    }
                    if (latLngs.length > 0) {
                        try { map.fitBounds(L.latLngBounds(latLngs), { padding: [20, 20] }); } catch (e) {}
                    }
                }
            }
        }
    })();
    </script>

</x-filament-panels::page>
