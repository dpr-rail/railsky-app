<x-filament-panels::page>
    @if($this->line)
        {{-- Header Information --}}
        <x-filament::section>
            <x-slot name="heading">
                {{ __('railsky.infrastructure.speed_chart.view_page.chart_info') }}
            </x-slot>

            <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        {{ __('railsky.infrastructure.labels.line') }}
                    </dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-white font-semibold">
                        {{ $this->line->code }} @if($this->line->name)- {{ $this->line->name }}@endif
                    </dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        {{ __('railsky.labels.status') }}
                    </dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-white font-semibold">
                        {{ __('railsky.infrastructure.speed_chart.view_page.live_data') }}
                    </dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        {{ __('railsky.infrastructure.speed_chart.labels.generated_at') }}
                    </dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-white font-semibold">
                        {{ now()->format('d.m.Y H:i') }}
                    </dd>
                </div>
            </div>
        </x-filament::section>

        {{-- Custom styles for speed change lines --}}
        <style>
            .vzg-table {
                border-collapse: collapse;
                width: 100%;
            }
            .vzg-table th {
                border: 1px solid #d1d5db;
                padding: 0.5rem 1rem;
                text-align: left;
                font-weight: 600;
                background-color: #f3f4f6;
            }
            .vzg-table th.text-center {
                text-align: center;
            }
            .dark .vzg-table th {
                border-color: #4b5563;
                background-color: #1f2937;
            }
            .vzg-table td {
                padding: 0.375rem 1rem;
                border-left: 1px solid #d1d5db;
                border-right: 1px solid #d1d5db;
                border-top: none;
                border-bottom: none;
            }
            .vzg-table td.col-speed {
                text-align: center;
            }
            .dark .vzg-table td {
                border-color: #4b5563;
            }
            .vzg-table tbody tr:last-child td {
                border-bottom: 1px solid #d1d5db;
            }
            .dark .vzg-table tbody tr:last-child td {
                border-bottom-color: #4b5563;
            }
            /* Solid line for "nach passieren" - only on speed column */
            .vzg-table tr.speed-change-after td.col-speed {
                border-top: 2px solid #1f2937 !important;
            }
            .dark .vzg-table tr.speed-change-after td.col-speed {
                border-top-color: #fff !important;
            }
            /* Dashed line for "sofort" - only on speed column */
            .vzg-table tr.speed-change-immediate td.col-speed {
                border-top: 2px dashed #1f2937 !important;
                border-top-style: dashed !important;
            }
            .dark .vzg-table tr.speed-change-immediate td.col-speed {
                border-top-color: #fff !important;
            }
            /* Continuous symbol columns: zero vertical padding so SVGs connect across rows */
            .vzg-table td.col-tunnel,
            .vzg-table td.col-gradient {
                padding-top: 0 !important;
                padding-bottom: 0 !important;
                line-height: 0;
            }
            .vzg-table td.col-tunnel svg,
            .vzg-table td.col-gradient svg {
                display: block;
                margin: 0 auto;
            }
            /* Borderless group: Betriebsstellen | T | MN — only outer left+right borders */
            .vzg-table th.col-elements-group-start,
            .vzg-table td.col-elements-group-start {
                border-right: none !important;
            }
            .vzg-table th.col-elements-group-mid,
            .vzg-table td.col-elements-group-mid {
                border-left: none !important;
                border-right: none !important;
            }
            .vzg-table th.col-elements-group-end,
            .vzg-table td.col-elements-group-end {
                border-left: none !important;
            }
        </style>

        @foreach([
            ['label' => __('railsky.infrastructure.speed_restrictions.direction.ascending'), 'letter' => 'a', 'entries' => $this->ascendingEntries],
            ['label' => __('railsky.infrastructure.speed_restrictions.direction.descending'), 'letter' => 'b', 'entries' => $this->descendingEntries],
        ] as $directionData)
            {{-- Speed Chart Table per direction --}}
            <x-filament::section class="mt-6">
                <x-slot name="heading">
                    {{ __('railsky.infrastructure.speed_chart.pdf.direction') }} {{ $directionData['letter'] }}: {{ $directionData['label'] }}
                    <span class="text-sm font-normal text-gray-500 dark:text-gray-400 ml-2">
                        ({{ count($directionData['entries']) }} {{ __('railsky.infrastructure.speed_chart.labels.entries') }})
                    </span>
                </x-slot>

                <div class="overflow-x-auto">
                    <table class="vzg-table text-sm">
                        <thead>
                            <tr>
                                <th class="w-20">{{ __('railsky.infrastructure.speed_chart.pdf.col_ab_km') }}</th>
                                <th class="w-16 text-center">{{ __('railsky.infrastructure.speed_chart.pdf.col_kmh') }}</th>
                                <th class="col-elements-group-start">{{ __('railsky.infrastructure.speed_chart.pdf.col_betriebsstellen') }}</th>
                                <th class="w-5 text-center col-elements-group-mid">T</th>
                                <th class="w-6 text-center col-elements-group-end">{{ __('railsky.infrastructure.speed_chart.pdf.col_mn') }}</th>
                                <th class="w-20 text-center">{{ __('railsky.infrastructure.speed_chart.pdf.col_lage_km') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($directionData['entries'] as $entry)
                                @php
                                    $showSpeed = $entry['speed_changed'] ?? false;
                                    $speed = $entry['speed'] ?? null;
                                    $km = $entry['km'] ?? 0;
                                    // Elementtypen-Verwaltung: admin can hide the name outright per type
                                    // (e.g. for Lf-Signale, which never carry a meaningful one).
                                    $showName = $entry['show_name'] ?? true;
                                    $name = $showName ? ($entry['element_name'] ?? '') : '';
                                    $isOp = $entry['is_operational_point'] ?? false;
                                    $isTunnel = $entry['is_tunnel'] ?? false;
                                    $isTunnelEnd = $entry['is_tunnel_end'] ?? false;
                                    $isLc = $entry['is_level_crossing'] ?? false;
                                    $isGrad = $entry['is_gradient_change'] ?? false;
                                    $isGradEnd = ($entry['element_type'] ?? '') === 'gradient_end' || ($entry['is_gradient_end'] ?? false);
                                    $lageKm = $entry['lage_km'] ?? null;
                                    $isImmediate = $entry['is_immediate'] ?? false;
                                    $zigzagCount = $entry['zigzag_count'] ?? 0;
                                    $tunnelDisplay = $entry['tunnel_display'] ?? null;

                                    $showLageKm = $isOp || $isLc || $isTunnel || $isTunnelEnd || $isGrad || $isGradEnd || $lageKm !== null;

                                    $rowClass = '';
                                    if ($showSpeed) {
                                        $rowClass = $isImmediate ? 'speed-change-immediate' : 'speed-change-after';
                                    }
                                @endphp

                                <tr class="{{ $rowClass }} {{ $isOp ? 'font-semibold' : '' }}">
                                    <td class="font-mono text-gray-900 dark:text-white text-right">
                                        @if($showSpeed)
                                            {{ number_format($km, 1, ',', '') }}
                                        @endif
                                    </td>
                                    <td class="col-speed text-center">
                                        @if($showSpeed && $speed !== null)
                                            <span class="inline-flex items-center justify-center min-w-[2rem] px-2 py-0.5 rounded text-sm font-bold bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300">
                                                {{ $speed }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="col-elements-group-start text-gray-900 dark:text-white {{ $isOp ? 'font-bold' : '' }} {{ $isLc ? 'text-xs text-gray-500 dark:text-gray-400' : '' }}">
                                        @if($isTunnelEnd)
                                            {{-- tunnel exit row, no text --}}
                                        @elseif($isTunnel)
                                            <span class="text-gray-400">&#8851;</span> {{ $name }}
                                        @elseif($isGrad)
                                            <span class="text-gray-400">&#8599;</span> {{ $name }}
                                        @elseif($isGradEnd)
                                            {{-- gradient end pseudo-row, no name --}}
                                        @elseif($isLc && empty($name) && $showName)
                                            BÜ km {{ number_format($km, 3, ',', '') }}
                                        @else
                                            {{ $name }}
                                        @endif
                                    </td>
                                    <td class="col-tunnel col-elements-group-mid">
                                        @if($tunnelDisplay === 'start')
                                            <svg width="16" height="28" viewBox="0 0 16 28" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M 3,0 C 3,9 13,9 13,0" fill="none" stroke="currentColor" stroke-width="1.5"/>
                                                <line x1="8" y1="7" x2="8" y2="28" stroke="currentColor" stroke-width="1.5"/>
                                            </svg>
                                        @elseif($tunnelDisplay === 'end')
                                            <svg width="16" height="28" viewBox="0 0 16 28" xmlns="http://www.w3.org/2000/svg">
                                                <line x1="8" y1="0" x2="8" y2="21" stroke="currentColor" stroke-width="1.5"/>
                                                <path d="M 3,28 C 3,19 13,19 13,28" fill="none" stroke="currentColor" stroke-width="1.5"/>
                                            </svg>
                                        @elseif($tunnelDisplay === 'middle')
                                            <svg width="16" height="28" viewBox="0 0 16 28" xmlns="http://www.w3.org/2000/svg">
                                                <line x1="8" y1="0" x2="8" y2="28" stroke="currentColor" stroke-width="1.5"/>
                                            </svg>
                                        @endif
                                    </td>
                                    <td class="col-gradient col-elements-group-end">
                                        @if($zigzagCount >= 1)
                                            <svg width="{{ $zigzagCount === 1 ? 8 : 18 }}" height="28" viewBox="0 0 {{ $zigzagCount === 1 ? 8 : 18 }} 28" xmlns="http://www.w3.org/2000/svg">
                                                <polyline points="1,0 7,7 1,14 7,21 1,28" fill="none" stroke="currentColor" stroke-width="1.5"/>
                                                @if($zigzagCount >= 2)
                                                    <polyline points="11,0 17,7 11,14 17,21 11,28" fill="none" stroke="currentColor" stroke-width="1.5"/>
                                                @endif
                                            </svg>
                                        @endif
                                    </td>
                                    <td class="font-mono text-gray-900 dark:text-white text-center">
                                        @if($showLageKm)
                                            {{ number_format($lageKm ?? $km, 1, ',', '') }}
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                                        {{ __('railsky.infrastructure.speed_chart.view_page.no_entries') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endforeach

        {{-- Print Styles --}}
        <style>
            @media print {
                .fi-sidebar, .fi-topbar, .fi-header-actions, .fi-breadcrumbs { display: none !important; }
                .fi-main { margin: 0 !important; padding: 0 !important; }
                body { background: white !important; }
            }
        </style>
    @else
        {{-- No line selected --}}
        <x-filament::section>
            <div class="text-center py-12">
                <x-heroicon-o-document-chart-bar class="mx-auto h-12 w-12 text-gray-400" />
                <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">
                    {{ __('railsky.infrastructure.speed_chart.view_page.no_line_selected') }}
                </h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('railsky.infrastructure.speed_chart.view_page.select_line_first') }}
                </p>
                <div class="mt-6">
                    <a href="{{ url('/admin/select-active-line') }}"
                       class="inline-flex items-center rounded-md bg-primary-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-500">
                        <x-heroicon-s-map class="mr-1.5 h-5 w-5" />
                        {{ __('railsky.infrastructure.labels.select_line') }}
                    </a>
                </div>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
