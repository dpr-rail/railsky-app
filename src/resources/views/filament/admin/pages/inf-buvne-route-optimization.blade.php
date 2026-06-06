<x-filament-panels::page>

    {{-- ── Filter-Leiste ────────────────────────────────────────────── --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4 flex flex-wrap items-center gap-6">
        <div class="flex-1 min-w-48">
            @php $activeLine = $this->getActiveLine(); @endphp
            <p class="text-sm font-medium text-gray-700 dark:text-gray-300">
                {{ __('railsky.infrastructure.level_crossing.route_optimization.active_line') }}
            </p>
            <p class="font-semibold text-gray-900 dark:text-white">
                @if($activeLine)
                    {{ $activeLine->name }}
                    @if($activeLine->code)
                        <span class="text-gray-400 font-normal ml-1">({{ $activeLine->code }})</span>
                    @endif
                @else
                    <span class="text-amber-600">
                        {{ __('railsky.infrastructure.level_crossing.route_optimization.no_line_selected') }}
                    </span>
                @endif
            </p>
        </div>

        <div class="flex-1 min-w-64">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                {{ __('railsky.infrastructure.level_crossing.route_optimization.group_radius') }}:
                <strong class="text-primary-600">{{ number_format($groupRadiusM) }} m</strong>
            </label>
            <input
                type="range"
                wire:model.live="groupRadiusM"
                min="200"
                max="5000"
                step="100"
                class="w-full h-2 bg-gray-200 rounded-lg appearance-none cursor-pointer accent-primary-600"
            >
            <div class="flex justify-between text-xs text-gray-400 mt-1">
                <span>200 m</span>
                <span>5.000 m</span>
            </div>
        </div>
    </div>

    {{-- ── Keine Strecke gewählt ─────────────────────────────────────── --}}
    @if(!$activeLine)
        <div class="bg-amber-50 dark:bg-amber-900/20 rounded-xl p-6 text-center text-amber-700 dark:text-amber-300">
            <p class="text-lg font-semibold">{{ __('railsky.infrastructure.level_crossing.route_optimization.no_line_selected') }}</p>
            <p class="text-sm mt-1">Bitte wählen Sie eine Strecke über das globale Strecken-Auswahlmenü.</p>
        </div>

    {{-- ── Noch keine Analyse ────────────────────────────────────────── --}}
    @elseif(!$analysisRun)
        <div class="bg-blue-50 dark:bg-blue-900/20 rounded-xl p-6 text-center text-blue-700 dark:text-blue-300">
            <p class="text-lg font-semibold">
                {{ __('railsky.infrastructure.level_crossing.route_optimization.run_analysis_hint') }}
            </p>
            <p class="text-sm mt-1">
                Klicken Sie auf „Strecke analysieren", um die BÜ nach BÜV NE Anlage 6 zu prüfen.
            </p>
        </div>

    @else
        @php
            $stats     = $analysisResult['statistics'] ?? [];
            $groups    = $analysisResult['groups']     ?? [];
            $crossings = $analysisResult['crossings']  ?? collect();
        @endphp

        {{-- ── Statistik ──────────────────────────────────────────────── --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4 text-center">
                <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $stats['total_crossings'] ?? 0 }}</p>
                <p class="text-sm text-gray-500 mt-1">BÜ gesamt</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4 text-center">
                <p class="text-3xl font-bold {{ ($stats['groups_with_issues'] ?? 0) > 0 ? 'text-amber-600' : 'text-gray-900 dark:text-white' }}">
                    {{ $stats['groups_with_issues'] ?? 0 }}
                </p>
                <p class="text-sm text-gray-500 mt-1">Gruppen mit Auffälligkeiten</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4 text-center">
                <p class="text-3xl font-bold {{ ($stats['critical'] ?? 0) > 0 ? 'text-red-600' : 'text-gray-900 dark:text-white' }}">
                    {{ $stats['critical'] ?? 0 }}
                </p>
                <p class="text-sm text-gray-500 mt-1">Kritische Punkte</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4 text-center">
                <p class="text-3xl font-bold {{ ($stats['warnings'] ?? 0) > 0 ? 'text-amber-600' : 'text-gray-900 dark:text-white' }}">
                    {{ $stats['warnings'] ?? 0 }}
                </p>
                <p class="text-sm text-gray-500 mt-1">Warnungen</p>
            </div>
        </div>

        @if(empty($groups))
            <div class="bg-green-50 dark:bg-green-900/20 rounded-xl p-6 text-center text-green-700 dark:text-green-300">
                <p class="text-lg font-semibold">✓ Keine Auffälligkeiten im gewählten Radius ({{ number_format($groupRadiusM) }} m)</p>
                <p class="text-sm mt-1">Alle BÜ können nach Standardanordnung aufgestellt werden.</p>
            </div>
        @else

            {{-- ── Lineare SVG-Streckenansicht ──────────────────────────── --}}
            @php
                $allKms   = $crossings->pluck('km_position')->map(fn($k) => (float)$k);
                $minKm    = $allKms->min();
                $maxKm    = $allKms->max();
                $rangeKm  = max(0.001, $maxKm - $minKm);
                $svgW     = 900;
                $svgH     = 60;
                $pad      = 30;
                $lineY    = 30;

                // BÜ-Status-Farben
                $buStatuses = [];
                foreach($crossings as $bu) {
                    $buStatuses[$bu->id] = $this->getCrossingStatus($bu);
                }
            @endphp
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
                <h3 class="font-semibold text-gray-900 dark:text-white mb-3">Streckenübersicht</h3>
                <div class="overflow-x-auto">
                    <svg viewBox="0 0 {{ $svgW + 2*$pad }} {{ $svgH }}" class="w-full max-w-full" style="min-width:400px">
                        {{-- Grundlinie --}}
                        <line x1="{{ $pad }}" y1="{{ $lineY }}" x2="{{ $svgW + $pad }}" y2="{{ $lineY }}" stroke="#d1d5db" stroke-width="2"/>
                        {{-- Anfangs-/Endkilometer --}}
                        <text x="{{ $pad }}" y="{{ $svgH - 5 }}" font-size="9" fill="#9ca3af">km {{ number_format($minKm, 3, ',', '.') }}</text>
                        <text x="{{ $svgW + $pad }}" y="{{ $svgH - 5 }}" font-size="9" fill="#9ca3af" text-anchor="end">km {{ number_format($maxKm, 3, ',', '.') }}</text>

                        {{-- BÜ-Punkte --}}
                        @foreach($crossings as $bu)
                            @php
                                $x      = $pad + ($svgW * ((float)$bu->km_position - $minKm) / $rangeKm);
                                $status = $buStatuses[$bu->id] ?? 'ok';
                                $color  = match($status) {
                                    'critical' => '#dc2626',
                                    'warning'  => '#d97706',
                                    'info'     => '#3b82f6',
                                    default    => '#22c55e',
                                };
                            @endphp
                            <circle cx="{{ $x }}" cy="{{ $lineY }}" r="5" fill="{{ $color }}"/>
                            <title>{{ $bu->display_name }} · {{ $bu->km_formatted }}</title>
                        @endforeach
                    </svg>
                </div>
                <div class="flex flex-wrap gap-4 text-xs text-gray-500 mt-2">
                    <span><span class="inline-block w-3 h-3 rounded-full bg-red-600 mr-1"></span>Kritisch</span>
                    <span><span class="inline-block w-3 h-3 rounded-full bg-amber-600 mr-1"></span>Warnung</span>
                    <span><span class="inline-block w-3 h-3 rounded-full bg-blue-500 mr-1"></span>Hinweis</span>
                    <span><span class="inline-block w-3 h-3 rounded-full bg-green-500 mr-1"></span>Unauffällig</span>
                </div>
            </div>

            {{-- ── Empfehlungsgruppen ─────────────────────────────────────── --}}
            @foreach($groups as $group)
                @php
                    $buNames = implode(' + ', array_map(fn($bu) => $bu->display_name, $group['crossings']));
                    $kms     = array_map(fn($bu) => (float)$bu->km_position, $group['crossings']);
                    $distM   = (max($kms) - min($kms)) * 1000;
                    $recs    = $group['recommendations'];
                    $maxSev  = collect($recs)->reduce(fn($carry, $r) =>
                        ($r['severity'] === 'critical' || ($carry === 'critical')) ? 'critical'
                        : (($r['severity'] === 'warning' || ($carry === 'warning')) ? 'warning' : 'info'),
                        'info'
                    );
                    $groupBorderClass = match($maxSev) {
                        'critical' => 'border-red-400',
                        'warning'  => 'border-amber-400',
                        default    => 'border-blue-300',
                    };
                @endphp
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow border-l-4 {{ $groupBorderClass }} overflow-hidden">
                    <div class="px-6 py-3 bg-gray-50 dark:bg-gray-700 border-b border-gray-200 dark:border-gray-600">
                        <h3 class="font-semibold text-gray-900 dark:text-white">
                            {{ $buNames }}
                            <span class="ml-2 text-sm font-normal text-gray-500">({{ number_format($distM, 0) }} m Abstand)</span>
                        </h3>
                    </div>
                    <div class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($recs as $rec)
                            <div class="p-4 flex items-start gap-3 {{ $this->getSeverityClass($rec['severity']) }}">
                                <span class="text-base font-bold mt-0.5 shrink-0">{{ $this->getSeverityIcon($rec['severity']) }}</span>
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-baseline gap-2 mb-1">
                                        <p class="font-semibold text-sm text-gray-900 dark:text-white">{{ $rec['title'] }}</p>
                                        <span class="text-xs text-gray-400 font-mono">{{ $rec['regulation'] }}</span>
                                        @if($rec['direction'] === 'ri')
                                            <span class="text-xs px-1.5 py-0.5 rounded bg-gray-200 dark:bg-gray-600 text-gray-600 dark:text-gray-300">Richtung →</span>
                                        @else
                                            <span class="text-xs px-1.5 py-0.5 rounded bg-gray-200 dark:bg-gray-600 text-gray-600 dark:text-gray-300">Gegenrichtung ←</span>
                                        @endif
                                    </div>
                                    <p class="text-sm text-gray-700 dark:text-gray-300">{{ $rec['text'] }}</p>
                                    <p class="text-sm mt-1.5 font-medium text-gray-900 dark:text-white">
                                        Maßnahme: {{ $rec['action'] }}
                                    </p>
                                    @if(!empty($rec['data']))
                                        <div class="mt-2 flex flex-wrap gap-3 text-xs text-gray-500">
                                            @if(isset($rec['data']['sb1_m']) && $rec['data']['sb1_m'])
                                                <span>sb I = {{ $rec['data']['sb1_m'] }} m</span>
                                            @endif
                                            @if(isset($rec['data']['sbII_m']) && $rec['data']['sbII_m'])
                                                <span>sbII = {{ $rec['data']['sbII_m'] }} m</span>
                                            @endif
                                            @if(isset($rec['data']['veue_a_new_kmh']) && $rec['data']['veue_a_new_kmh'])
                                                <span>Opt. A: VEÜ_A max. <strong>{{ $rec['data']['veue_a_new_kmh'] }} km/h</strong></span>
                                            @endif
                                            @if(isset($rec['data']['lf67_combined_km']) && $rec['data']['lf67_combined_km'])
                                                <span>Opt. B: Lf 6/7 I bei <strong>km {{ number_format((float)$rec['data']['lf67_combined_km'], 3, ',', '.') }}</strong></span>
                                            @endif
                                            @if(isset($rec['data']['sa_b_m']))
                                                <span>Sa = {{ $rec['data']['sa_b_m'] }} m</span>
                                            @endif
                                            @if(isset($rec['data']['lf7_at_sa_km']) && $rec['data']['lf7_at_sa_km'])
                                                <span>→ Lf 7 bei <strong>km {{ number_format((float)$rec['data']['lf7_at_sa_km'], 3, ',', '.') }}</strong></span>
                                            @endif
                                            @if(isset($rec['data']['same_mast']) && $rec['data']['same_mast'])
                                                <span class="text-green-600">✓ Gemeinsamer Mast zulässig</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

        @endif

        {{-- ── Vollständige BÜ-Tabelle ──────────────────────────────────── --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden">
            <div class="px-6 py-3 bg-gray-50 dark:bg-gray-700 border-b border-gray-200 dark:border-gray-600">
                <h3 class="font-semibold text-gray-900 dark:text-white">Alle BÜ auf der Strecke</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-xs text-gray-500">
                            <th class="px-3 py-2 text-left">BÜ-Nr</th>
                            <th class="px-3 py-2 text-left">Bezeichnung</th>
                            <th class="px-3 py-2 text-right">km</th>
                            <th class="px-3 py-2 text-right">VEÜ Ri</th>
                            <th class="px-3 py-2 text-right">VEÜ GeRi</th>
                            <th class="px-3 py-2 text-right">Lf 7 Ri</th>
                            <th class="px-3 py-2 text-right">Lf 6 Ri</th>
                            <th class="px-3 py-2 text-right">Lf 7 GeRi</th>
                            <th class="px-3 py-2 text-right">Lf 6 GeRi</th>
                            <th class="px-3 py-2 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($crossings as $bu)
                            @php
                                $riResult   = $bu->sightResults->firstWhere('direction', 'ri');
                                $geriResult = $bu->sightResults->firstWhere('direction', 'geri');
                                $status     = $this->getCrossingStatus($bu);
                                $rowClass   = match($status) {
                                    'critical' => 'bg-red-50 dark:bg-red-900/10',
                                    'warning'  => 'bg-amber-50 dark:bg-amber-900/10',
                                    'info'     => 'bg-blue-50 dark:bg-blue-900/10',
                                    default    => '',
                                };
                            @endphp
                            <tr class="{{ $rowClass }}">
                                <td class="px-3 py-2 font-mono">{{ $bu->bu_number ?? '–' }}</td>
                                <td class="px-3 py-2">{{ $bu->designation ?? '–' }}</td>
                                <td class="px-3 py-2 text-right font-mono">
                                    {{ number_format((float)$bu->km_position, 3, ',', '.') }}
                                </td>
                                <td class="px-3 py-2 text-right">
                                    {{ $riResult?->veue_current_kmh ?? ($bu->veue_ri_kmh ?? '–') }} km/h
                                </td>
                                <td class="px-3 py-2 text-right">
                                    {{ $geriResult?->veue_current_kmh ?? ($bu->veue_geri_kmh ?? '–') }} km/h
                                </td>
                                <td class="px-3 py-2 text-right font-mono text-xs">
                                    @if($riResult?->lf7_current_km)
                                        {{ number_format((float)$riResult->lf7_current_km, 3, ',', '.') }}
                                    @else
                                        –
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-right font-mono text-xs">
                                    @if($riResult?->lf6_current_km)
                                        {{ number_format((float)$riResult->lf6_current_km, 3, ',', '.') }}
                                    @else
                                        –
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-right font-mono text-xs">
                                    @if($geriResult?->lf7_current_km)
                                        {{ number_format((float)$geriResult->lf7_current_km, 3, ',', '.') }}
                                    @else
                                        –
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-right font-mono text-xs">
                                    @if($geriResult?->lf6_current_km)
                                        {{ number_format((float)$geriResult->lf6_current_km, 3, ',', '.') }}
                                    @else
                                        –
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-center">
                                    @switch($status)
                                        @case('critical') <span title="Kritisch">⛔</span> @break
                                        @case('warning')  <span title="Warnung">⚠</span>  @break
                                        @case('info')     <span title="Hinweis">ℹ</span>   @break
                                        @default          <span title="Unauffällig" class="text-green-600">✓</span>
                                    @endswitch
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    @endif

</x-filament-panels::page>
