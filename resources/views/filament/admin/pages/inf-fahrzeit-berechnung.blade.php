<x-filament-panels::page>

    {{-- Plotly.js CDN --}}
    <script src="{{ asset('vendor/plotly/3.0.1/plotly.min.js') }}"></script>

    {{-- Pass PHP data to JavaScript after calculation --}}
    @if($this->hasResult)
    <script>
        window.__fahrzeitData = @json($this->chartData);
        window.__fahrzeitSummary = @json($this->summary);
    </script>
    @endif

    <div class="space-y-6">

        {{-- No active line selected — this page always follows the global line
             switcher and never offers its own independent picker. --}}
        @if(!$this->activeLine)
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
            <div class="text-center py-12">
                <x-heroicon-o-map class="mx-auto h-12 w-12 text-gray-400" />
                <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">
                    {{ __('railsky.vehicle_types.fahrzeit.no_line_selected') }}
                </h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('railsky.vehicle_types.fahrzeit.select_line_first') }}
                </p>
                <div class="mt-6">
                    <a href="{{ url('/admin/select-active-line') }}"
                       class="inline-flex items-center rounded-md bg-primary-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-500">
                        <x-heroicon-s-map class="mr-1.5 h-5 w-5" />
                        {{ __('railsky.infrastructure.labels.select_line') }}
                    </a>
                </div>
            </div>
        </div>
        @else

        {{-- ═══════════════════════════════════════════════════════════
             INPUT PANEL
        ════════════════════════════════════════════════════════════ --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
            <h2 class="fi-section-header-heading text-base font-semibold leading-6 text-gray-950 dark:text-white mb-4">
                {{ __('railsky.vehicle_types.fahrzeit.input_heading') }}
            </h2>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">

                {{-- No line field here — the active line is already shown globally in the
                     topbar/user-menu switcher, this page just uses it silently. --}}

                {{-- Direction --}}
                <div>
                    <label class="fi-fo-field-wrp-label block text-sm font-medium leading-6 text-gray-950 dark:text-white mb-1">
                        {{ __('railsky.vehicle_types.fahrzeit.direction') }}
                    </label>
                    <select wire:model.live="direction"
                            class="fi-select-input block w-full rounded-lg border-gray-300 py-1.5 text-gray-950 shadow-sm dark:border-white/10 dark:bg-white/5 dark:text-white sm:text-sm sm:leading-6">
                        <option value="ascending">{{ __('railsky.vehicle_types.fahrzeit.direction_ascending') }}</option>
                        <option value="descending">{{ __('railsky.vehicle_types.fahrzeit.direction_descending') }}</option>
                    </select>
                </div>

                {{-- Vehicle type --}}
                <div>
                    <label class="fi-fo-field-wrp-label block text-sm font-medium leading-6 text-gray-950 dark:text-white mb-1">
                        {{ __('railsky.vehicle_types.fahrzeit.vehicle_type') }}
                    </label>
                    <select wire:model.live="vehicleTypeId"
                            class="fi-select-input block w-full rounded-lg border-gray-300 py-1.5 text-gray-950 shadow-sm dark:border-white/10 dark:bg-white/5 dark:text-white sm:text-sm sm:leading-6">
                        <option value="">– {{ __('railsky.vehicle_types.fahrzeit.select_vehicle') }} –</option>
                        @foreach($this->vehicleTypesForSelect as $id => $label)
                            <option value="{{ $id }}" @selected($this->vehicleTypeId == $id)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- From operational point --}}
                <div>
                    <label class="fi-fo-field-wrp-label block text-sm font-medium leading-6 text-gray-950 dark:text-white mb-1">
                        {{ __('railsky.vehicle_types.fahrzeit.from') }}
                    </label>
                    <select wire:model.live="fromElementId"
                            class="fi-select-input block w-full rounded-lg border-gray-300 py-1.5 text-gray-950 shadow-sm dark:border-white/10 dark:bg-white/5 dark:text-white sm:text-sm sm:leading-6"
                            @if(!$this->lineId) disabled @endif>
                        <option value="">– {{ __('railsky.vehicle_types.fahrzeit.select_op') }} –</option>
                        @foreach($this->operationalPointsForSelect as $id => $label)
                            <option value="{{ $id }}" @selected($this->fromElementId == $id)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- To operational point --}}
                <div>
                    <label class="fi-fo-field-wrp-label block text-sm font-medium leading-6 text-gray-950 dark:text-white mb-1">
                        {{ __('railsky.vehicle_types.fahrzeit.to') }}
                    </label>
                    <select wire:model.live="toElementId"
                            class="fi-select-input block w-full rounded-lg border-gray-300 py-1.5 text-gray-950 shadow-sm dark:border-white/10 dark:bg-white/5 dark:text-white sm:text-sm sm:leading-6"
                            @if(!$this->lineId) disabled @endif>
                        <option value="">– {{ __('railsky.vehicle_types.fahrzeit.select_op') }} –</option>
                        @foreach($this->operationalPointsForSelect as $id => $label)
                            @if($id != $this->fromElementId)
                                <option value="{{ $id }}" @selected($this->toElementId == $id)>{{ $label }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                {{-- Calculation date --}}
                <div>
                    <label class="fi-fo-field-wrp-label block text-sm font-medium leading-6 text-gray-950 dark:text-white mb-1">
                        {{ __('railsky.vehicle_types.fahrzeit.date') }}
                    </label>
                    <input type="date" wire:model="calculationDate"
                           class="fi-input block w-full rounded-lg border-gray-300 py-1.5 text-gray-950 shadow-sm dark:border-white/10 dark:bg-white/5 dark:text-white sm:text-sm sm:leading-6">
                </div>

                {{-- Allowance --}}
                <div>
                    <label class="fi-fo-field-wrp-label block text-sm font-medium leading-6 text-gray-950 dark:text-white mb-1">
                        {{ __('railsky.vehicle_types.fahrzeit.allowance') }}
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="number" wire:model="allowancePercent"
                               step="0.5" min="0" max="50"
                               class="fi-input block w-full rounded-lg border-gray-300 py-1.5 text-gray-950 shadow-sm dark:border-white/10 dark:bg-white/5 dark:text-white sm:text-sm sm:leading-6">
                        <span class="text-sm text-gray-500">%</span>
                    </div>
                </div>

                {{-- Engineering allowance --}}
                <div>
                    <label class="fi-fo-field-wrp-label block text-sm font-medium leading-6 text-gray-950 dark:text-white mb-1">
                        {{ __('railsky.vehicle_types.fahrzeit.engineering_allowance') }}
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="number" wire:model="engineeringAllowanceS"
                               step="1" min="0"
                               class="fi-input block w-full rounded-lg border-gray-300 py-1.5 text-gray-950 shadow-sm dark:border-white/10 dark:bg-white/5 dark:text-white sm:text-sm sm:leading-6">
                        <span class="text-sm text-gray-500">s</span>
                    </div>
                </div>

                {{-- Include La restrictions --}}
                <div class="flex items-end pb-1">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model.live="includeRestrictions"
                               class="fi-checkbox h-4 w-4 rounded border-gray-300 text-primary-600">
                        <span class="text-sm text-gray-700 dark:text-gray-300">
                            {{ __('railsky.vehicle_types.fahrzeit.include_restrictions') }}
                        </span>
                    </label>
                </div>
            </div>

            {{-- Calculate button --}}
            <div class="mt-5 flex items-center gap-3">
                <button wire:click="calculate"
                        wire:loading.attr="disabled"
                        wire:loading.class="opacity-50 cursor-not-allowed"
                        class="fi-btn fi-btn-size-md fi-btn-color-primary fi-color-primary fi-color fi-btn-outlined inline-flex items-center justify-center gap-1.5 rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 disabled:opacity-50">
                    <span wire:loading.remove wire:target="calculate">
                        <svg class="h-4 w-4 inline mr-1" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.59 14.37a6 6 0 0 1-5.84 7.38v-4.8m5.84-2.58a14.98 14.98 0 0 0 6.16-12.12A14.98 14.98 0 0 0 9.631 8.41m5.96 5.96a14.926 14.926 0 0 1-5.841 2.58m-.119-8.54a6 6 0 0 0-7.381 5.84h4.8m2.581-5.84a14.927 14.927 0 0 0-2.58 5.84m2.699 2.7c-.103.021-.207.041-.311.06a15.09 15.09 0 0 1-2.448-2.448 14.9 14.9 0 0 1 .06-.312m-2.24 2.39a4.493 4.493 0 0 0-1.757 4.306 4.493 4.493 0 0 0 4.306-1.758M16.5 9a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Z" />
                        </svg>
                        {{ __('railsky.vehicle_types.fahrzeit.calculate') }}
                    </span>
                    <span wire:loading wire:target="calculate" class="flex items-center gap-2">
                        <svg class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        {{ __('railsky.vehicle_types.fahrzeit.calculating') }}
                    </span>
                </button>

                @if($this->hasResult && !empty($this->summary))
                    <div class="flex items-center gap-4 text-sm">
                        <span class="text-gray-500">{{ __('railsky.vehicle_types.fahrzeit.total_distance') }}:</span>
                        <span class="font-medium">{{ number_format($this->summary['total_distance_km'], 3) }} km</span>
                        <span class="text-gray-500">{{ __('railsky.vehicle_types.fahrzeit.net_time') }}:</span>
                        <span class="font-medium">{{ $this->summary['total_net_min'] }} min</span>
                        <span class="text-gray-500">{{ __('railsky.vehicle_types.fahrzeit.total_time') }}:</span>
                        <span class="font-semibold text-primary-600">{{ $this->summary['total_min'] }} min</span>
                        <span class="text-gray-500">v<sub>max</sub>:</span>
                        <span class="font-medium">{{ $this->summary['max_speed_kmh'] }} km/h</span>
                    </div>
                @endif
            </div>

            {{-- Validation errors --}}
            @if($errors->any())
                <div class="mt-3 rounded-lg bg-danger-50 p-3 text-sm text-danger-700 dark:bg-danger-950 dark:text-danger-400">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Error message --}}
            @if($this->errorMessage)
                <div class="mt-3 rounded-lg bg-danger-50 p-3 text-sm text-danger-700 dark:bg-danger-950 dark:text-danger-400">
                    <strong>{{ __('railsky.vehicle_types.fahrzeit.error') }}:</strong> {{ $this->errorMessage }}
                </div>
            @endif
        </div>

        {{-- ═══════════════════════════════════════════════════════════
             CHART PANEL
        ════════════════════════════════════════════════════════════ --}}
        @if($this->hasResult)
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
            <h2 class="fi-section-header-heading text-base font-semibold leading-6 text-gray-950 dark:text-white mb-4">
                {{ __('railsky.vehicle_types.fahrzeit.chart_heading') }}
            </h2>

            <div id="fahrzeit-chart" style="width: 100%; height: 500px;"></div>

            <script>
            (function() {
                var data = window.__fahrzeitData || {};
                var traceData = data.trace || [];
                var mrspData  = data.mrsp  || [];
                var gradData  = data.gradient || [];

                // Speed trace
                var speedTrace = {
                    x: traceData.map(function(p) { return p.km; }),
                    y: traceData.map(function(p) { return p.v_kmh; }),
                    type: 'scatter',
                    mode: 'lines',
                    name: '{{ __('railsky.vehicle_types.fahrzeit.simulated') }}',
                    line: { color: '#2563eb', width: 2 },
                    xaxis: 'x',
                    yaxis: 'y'
                };

                // MRSP (step line)
                var mrspTrace = {
                    x: mrspData.map(function(p) { return p.km; }),
                    y: mrspData.map(function(p) { return p.speed_kmh; }),
                    type: 'scatter',
                    mode: 'lines',
                    name: 'MRSP',
                    line: { color: '#dc2626', width: 1.5, dash: 'dash' },
                    xaxis: 'x',
                    yaxis: 'y'
                };

                // Gradient bars
                var gradX = [], gradY = [];
                gradData.forEach(function(s) {
                    gradX.push(s.km, s.km_end, s.km_end, null);
                    gradY.push(s.permille, s.permille, null, null);
                });

                var gradTrace = {
                    x: gradX,
                    y: gradY,
                    type: 'scatter',
                    mode: 'lines',
                    fill: 'tozeroy',
                    name: '{{ __('railsky.vehicle_types.fahrzeit.gradient_label') }}',
                    line: { color: '#16a34a', width: 1 },
                    fillcolor: 'rgba(22,163,74,0.2)',
                    xaxis: 'x',
                    yaxis: 'y2'
                };

                var layout = {
                    grid: { rows: 2, columns: 1, pattern: 'independent', roworder: 'top to bottom' },
                    xaxis:  { title: 'km', domain: [0, 1], anchor: 'y' },
                    xaxis2: { title: 'km', domain: [0, 1], anchor: 'y2', matches: 'x' },
                    yaxis:  { title: '{{ __('railsky.vehicle_types.fahrzeit.speed_kmh') }}', domain: [0.35, 1.0] },
                    yaxis2: { title: '{{ __('railsky.vehicle_types.fahrzeit.gradient_permille') }}', domain: [0, 0.30], zeroline: true },
                    showlegend: true,
                    legend: { orientation: 'h', y: -0.05 },
                    margin: { t: 20, b: 40, l: 60, r: 20 },
                    paper_bgcolor: 'rgba(0,0,0,0)',
                    plot_bgcolor: 'rgba(0,0,0,0)',
                };

                // Add phase shading regions
                var phases = {};
                traceData.forEach(function(p) {
                    if (!phases[p.phase]) phases[p.phase] = {x: [], y: []};
                    phases[p.phase].x.push(p.km);
                    phases[p.phase].y.push(p.v_kmh);
                });

                Plotly.newPlot('fahrzeit-chart', [speedTrace, mrspTrace, gradTrace], layout, {
                    responsive: true,
                    displayModeBar: true,
                    modeBarButtonsToRemove: ['toImage']
                });
            })();
            </script>
        </div>

        {{-- ═══════════════════════════════════════════════════════════
             RESULTS TABLE
        ════════════════════════════════════════════════════════════ --}}
        @if(!empty($this->segmentTable))
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
            <h2 class="fi-section-header-heading text-base font-semibold leading-6 text-gray-950 dark:text-white mb-4">
                {{ __('railsky.vehicle_types.fahrzeit.results_heading') }}
            </h2>

            {{-- Vehicle info bar --}}
            @if($this->vehicleInfo)
            <div class="mb-3 flex flex-wrap gap-4 text-sm text-gray-600 dark:text-gray-400">
                <span><strong>{{ __('railsky.vehicle_types.fahrzeit.vehicle') }}:</strong> {{ $this->vehicleInfo->name }}</span>
                <span><strong>{{ __('railsky.vehicle_types.fahrzeit.mass') }}:</strong> {{ $this->vehicleInfo->mass_t }} t</span>
                <span><strong>{{ __('railsky.vehicle_types.fahrzeit.max_speed') }}:</strong> {{ $this->vehicleInfo->max_speed_kmh }} km/h</span>
                <span><strong>{{ __('railsky.vehicle_types.fahrzeit.allowance') }}:</strong> {{ $this->allowancePercent }}%</span>
                @if($this->engineeringAllowanceS > 0)
                <span><strong>{{ __('railsky.vehicle_types.fahrzeit.engineering_allowance') }}:</strong> {{ $this->engineeringAllowanceS }} s</span>
                @endif
                <span><strong>{{ __('railsky.vehicle_types.fahrzeit.date') }}:</strong> {{ $this->calculationDate }}</span>
            </div>
            @endif

            <div class="overflow-x-auto">
                <table class="fi-ta-table min-w-full divide-y divide-gray-200 dark:divide-white/10">
                    <thead>
                        <tr>
                            <th class="fi-ta-header-cell px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                {{ __('railsky.vehicle_types.fahrzeit.from') }}
                            </th>
                            <th class="fi-ta-header-cell px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                {{ __('railsky.vehicle_types.fahrzeit.to') }}
                            </th>
                            <th class="fi-ta-header-cell px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                {{ __('railsky.vehicle_types.fahrzeit.distance_km') }}
                            </th>
                            <th class="fi-ta-header-cell px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                {{ __('railsky.vehicle_types.fahrzeit.net_time') }}
                            </th>
                            <th class="fi-ta-header-cell px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                {{ __('railsky.vehicle_types.fahrzeit.allowance_label') }}
                            </th>
                            <th class="fi-ta-header-cell px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                {{ __('railsky.vehicle_types.fahrzeit.total_time') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach($this->segmentTable as $row)
                        <tr class="fi-ta-row">
                            <td class="fi-ta-cell px-3 py-2 text-sm text-gray-900 dark:text-white">{{ $row['from_label'] }}</td>
                            <td class="fi-ta-cell px-3 py-2 text-sm text-gray-900 dark:text-white">{{ $row['to_label'] }}</td>
                            <td class="fi-ta-cell px-3 py-2 text-sm text-right text-gray-700 dark:text-gray-300">{{ number_format($row['distance_km'], 3) }}</td>
                            <td class="fi-ta-cell px-3 py-2 text-sm text-right text-gray-700 dark:text-gray-300">{{ $row['net_min'] }} min</td>
                            <td class="fi-ta-cell px-3 py-2 text-sm text-right text-gray-500">+{{ $row['allowance_min'] }} min</td>
                            <td class="fi-ta-cell px-3 py-2 text-sm text-right font-semibold text-primary-600">{{ $row['total_min'] }} min</td>
                        </tr>
                        @endforeach
                    </tbody>
                    @if(!empty($this->summary))
                    <tfoot>
                        <tr class="border-t-2 border-gray-300 dark:border-white/20">
                            <td colspan="2" class="fi-ta-cell px-3 py-2 text-sm font-semibold text-gray-900 dark:text-white">
                                {{ __('railsky.vehicle_types.fahrzeit.total') }}
                            </td>
                            <td class="fi-ta-cell px-3 py-2 text-sm text-right font-semibold">
                                {{ number_format($this->summary['total_distance_km'], 3) }} km
                            </td>
                            <td class="fi-ta-cell px-3 py-2 text-sm text-right font-semibold">
                                {{ $this->summary['total_net_min'] }} min
                            </td>
                            <td></td>
                            <td class="fi-ta-cell px-3 py-2 text-sm text-right font-bold text-primary-600">
                                {{ $this->summary['total_min'] }} min
                            </td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
        @endif

        @endif

        @endif
    </div>
</x-filament-panels::page>
