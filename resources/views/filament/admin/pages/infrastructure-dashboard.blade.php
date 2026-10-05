<x-filament-panels::page>
    @php
        $data = $this->getViewData();
        extract($data);
    @endphp

    {{-- Active line banner --}}
    @if($activeLine)
        <div class="mb-4 flex items-center gap-2 rounded-lg bg-primary-50 dark:bg-primary-950/20 px-4 py-2 text-sm text-primary-700 dark:text-primary-300 ring-1 ring-primary-200 dark:ring-primary-800">
            <x-heroicon-o-map-pin class="h-4 w-4 shrink-0" />
            <span>Aktive Strecke: <strong>{{ $activeLine->code }} – {{ $activeLine->name }}</strong></span>
        </div>
    @endif

    {{-- KPI cards — eine Zeile, scrollbar bei sehr kleinen Screens ────── --}}
    @php
        $trainSvg = '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.75h16.5m-16.5 4.5h16.5M5.25 4.5h13.5a1.5 1.5 0 0 1 1.5 1.5v10.5a1.5 1.5 0 0 1-1.5 1.5H5.25a1.5 1.5 0 0 1-1.5-1.5V6a1.5 1.5 0 0 1 1.5-1.5ZM3 19.5l1.5-3h15l1.5 3M8.25 18.75a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm9 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z"/>';
        $kpis = [
            ['icon' => 'heroicon-o-calendar-days',       'color' => 'text-blue-500',                                                  'value' => $dueSoonCount,       'label' => 'Prüfungen fällig (30d)'],
            ['icon' => 'heroicon-o-exclamation-triangle', 'color' => $overdueCount        > 0 ? 'text-red-500'    : 'text-gray-300', 'value' => $overdueCount,       'label' => 'Prüfungen überfällig',  'danger' => $overdueCount > 0],
            ['icon' => 'heroicon-o-shield-exclamation',  'color' => $criticalDefectCount > 0 ? 'text-red-500'    : 'text-gray-300', 'value' => $criticalDefectCount,'label' => 'Krit. Mängel',          'danger' => $criticalDefectCount > 0],
            ['icon' => 'heroicon-o-wrench-screwdriver',  'color' => $openDefectCount     > 0 ? 'text-amber-500'  : 'text-gray-300', 'value' => $openDefectCount,    'label' => 'Offene Mängel'],
            ['icon' => 'heroicon-o-document-text',       'color' => $openOrderCount      > 0 ? 'text-indigo-500' : 'text-gray-300', 'value' => $openOrderCount,     'label' => 'Bestellungen offen'],
            ['svg'  => $trainSvg,                        'color' => 'text-emerald-500',                                              'value' => $activePathCount,    'label' => 'Aktive Trassen'],
        ];
    @endphp
    <div class="flex gap-3 mb-6 overflow-x-auto pb-1">
        @foreach($kpis as $kpi)
        <div style="min-width:120px; flex:1" class="rounded-lg bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 px-3 py-3 flex flex-col items-center justify-center text-center">
            @if(!empty($kpi['svg']))
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 mb-2 {{ $kpi['color'] }}">{!! $kpi['svg'] !!}</svg>
            @else
                <x-dynamic-component :component="$kpi['icon']" class="h-5 w-5 mb-2 {{ $kpi['color'] }}" />
            @endif
            <div class="text-2xl font-bold leading-none {{ (!empty($kpi['danger'])) ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">{{ $kpi['value'] }}</div>
            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 leading-tight">{{ $kpi['label'] }}</div>
        </div>
        @endforeach
    </div>

    {{-- Main content: 2-column layout ─────────────────────────────────── --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">

        {{-- Anstehende Prüfungen ─────────────────────────────────── --}}
        <div class="rounded-xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 dark:border-white/10">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                    <x-heroicon-o-calendar-days class="h-4 w-4 text-blue-500" />
                    Anstehende Prüfungen (30 Tage)
                </h3>
                <a href="{{ route('filament.admin.pages.inf-inspection-dashboard') }}"
                   class="text-xs text-primary-600 dark:text-primary-400 hover:underline">Alle →</a>
            </div>
            @if($upcomingInspections->isEmpty())
                <div class="px-5 py-8 text-center text-sm text-gray-400 dark:text-gray-500">
                    Keine anstehenden Prüfungen in den nächsten 30 Tagen.
                </div>
            @else
                <div class="divide-y divide-gray-50 dark:divide-white/5">
                    @foreach($upcomingInspections as $exec)
                        <div class="flex items-start gap-3 px-5 py-3 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                            <div class="flex-1 min-w-0">
                                <div class="text-sm font-medium text-gray-900 dark:text-white truncate">
                                    {{ $exec->element?->name ?? '–' }}
                                </div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $exec->inspectionCycle?->name ?? $exec->inspectionEvent?->name ?? '–' }}
                                </div>
                            </div>
                            <div class="shrink-0 text-right">
                                @php
                                    $days = now()->diffInDays($exec->planned_date, false);
                                    $color = $days < 0 ? 'text-red-600 dark:text-red-400' : ($days <= 7 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-600 dark:text-gray-400');
                                @endphp
                                <div class="text-xs font-medium {{ $color }}">
                                    {{ $exec->planned_date?->format('d.m.Y') ?? '–' }}
                                </div>
                                <div class="text-xs {{ $color }}">
                                    {{ $days < 0 ? abs($days).' Tage überfällig' : ($days === 0 ? 'heute' : 'in '.$days.' Tagen') }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Offene Mängel (kritische zuerst) ───────────────────────── --}}
        <div class="rounded-xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 dark:border-white/10">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                    <x-heroicon-o-wrench-screwdriver class="h-4 w-4 text-amber-500" />
                    Offene Mängel
                </h3>
                <a href="{{ route('filament.admin.resources.inf-defects.index') }}"
                   class="text-xs text-primary-600 dark:text-primary-400 hover:underline">Alle →</a>
            </div>
            @if($openDefects->isEmpty())
                <div class="px-5 py-8 text-center text-sm text-gray-400 dark:text-gray-500">
                    Keine offenen Mängel.
                </div>
            @else
                <div class="divide-y divide-gray-50 dark:divide-white/5">
                    @foreach($openDefects as $defect)
                        @php
                            $severityColor = match($defect->severity) {
                                'critical' => 'bg-red-100 text-red-700 dark:bg-red-950/40 dark:text-red-400',
                                'major'    => 'bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400',
                                default    => 'bg-blue-100 text-blue-700 dark:bg-blue-950/40 dark:text-blue-400',
                            };
                            $severityLabel = match($defect->severity) {
                                'critical' => 'Kritisch',
                                'major'    => 'Schwerwiegend',
                                default    => 'Gering',
                            };
                        @endphp
                        <div class="flex items-start gap-3 px-5 py-3 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                            <span class="mt-0.5 shrink-0 rounded-full px-2 py-0.5 text-xs font-medium {{ $severityColor }}">
                                {{ $severityLabel }}
                            </span>
                            <div class="flex-1 min-w-0">
                                <div class="text-sm font-medium text-gray-900 dark:text-white truncate">
                                    {{ $defect->title ?? $defect->description ?? '–' }}
                                </div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $defect->element?->name ?? '–' }}
                                    @if($defect->line) · {{ $defect->line->code }}@endif
                                </div>
                            </div>
                            <div class="shrink-0 text-xs text-gray-400 dark:text-gray-500">
                                {{ $defect->created_at?->format('d.m.Y') ?? '–' }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Second row: Orders & Train paths ─────────────────────────────── --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Offene Bestellungen ─────────────────────────────────────── --}}
        <div class="rounded-xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 dark:border-white/10">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                    <x-heroicon-o-document-text class="h-4 w-4 text-indigo-500" />
                    Offene Trassenbestellungen
                </h3>
                <a href="{{ route('filament.admin.resources.inf-train-path-orders.index') }}"
                   class="text-xs text-primary-600 dark:text-primary-400 hover:underline">Alle →</a>
            </div>
            @if($openOrders->isEmpty())
                <div class="px-5 py-8 text-center text-sm text-gray-400 dark:text-gray-500">
                    Keine offenen Bestellungen.
                </div>
            @else
                <div class="divide-y divide-gray-50 dark:divide-white/5">
                    @foreach($openOrders as $order)
                        @php
                            $statusColor = match($order->status) {
                                'open'                => 'bg-blue-100 text-blue-700 dark:bg-blue-950/40 dark:text-blue-400',
                                'offered'             => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-400',
                                'partially_confirmed' => 'bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400',
                                default               => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400',
                            };
                        @endphp
                        <div class="flex items-center gap-3 px-5 py-3 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                            <div class="flex-1 min-w-0">
                                <div class="text-sm font-medium text-gray-900 dark:text-white">
                                    {{ $order->order_number ?? '–' }}
                                </div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $order->line?->code ?? '–' }}
                                    @if($order->railwayOperator) · {{ $order->railwayOperator->name ?? $order->railwayOperator->short_name }}@endif
                                </div>
                            </div>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium {{ $statusColor }}">
                                {{ $order->status_label }}
                            </span>
                            <div class="shrink-0 text-xs text-gray-400 dark:text-gray-500">
                                {{ $order->created_at?->format('d.m.Y') ?? '–' }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Aktive Trassen (anstehende Fahrten) ────────────────────────── --}}
        <div class="rounded-xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 dark:border-white/10">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-4 w-4 text-emerald-500">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.75h16.5m-16.5 4.5h16.5M5.25 4.5h13.5a1.5 1.5 0 0 1 1.5 1.5v10.5a1.5 1.5 0 0 1-1.5 1.5H5.25a1.5 1.5 0 0 1-1.5-1.5V6a1.5 1.5 0 0 1 1.5-1.5ZM3 19.5l1.5-3h15l1.5 3M8.25 18.75a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm9 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z"/>
                    </svg>
                    Anstehende Trassen
                </h3>
                <a href="{{ route('filament.admin.resources.inf-train-paths.index') }}"
                   class="text-xs text-primary-600 dark:text-primary-400 hover:underline">Alle →</a>
            </div>
            @if($activePaths->isEmpty())
                <div class="px-5 py-8 text-center text-sm text-gray-400 dark:text-gray-500">
                    Keine anstehenden Trassen ab heute.
                </div>
            @else
                <div class="divide-y divide-gray-50 dark:divide-white/5">
                    @foreach($activePaths as $run)
                        @php
                            $statusColor = $run->status === 'confirmed'
                                ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400'
                                : 'bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400';
                            $statusLabel = $run->status === 'confirmed' ? 'Bestätigt' : 'Beantragt';
                            $depTime = $run->departure_time ? \Illuminate\Support\Str::substr($run->departure_time, 0, 5) : null;
                            $arrTime = $run->arrival_time  ? \Illuminate\Support\Str::substr($run->arrival_time,  0, 5) : null;
                        @endphp
                        <div class="flex items-center gap-3 px-5 py-3 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                            {{-- Date --}}
                            <div class="shrink-0 w-14 text-center">
                                <div class="text-xs font-semibold text-gray-900 dark:text-white">
                                    {{ $run->operating_date->format('d.m.') }}
                                </div>
                                <div class="text-xs text-gray-400 dark:text-gray-500">
                                    {{ $run->operating_date->format('Y') }}
                                </div>
                            </div>
                            {{-- Route --}}
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-1 text-sm font-medium text-gray-900 dark:text-white">
                                    <span class="truncate">{{ $run->from_name }}</span>
                                    @if($depTime)
                                        <span class="shrink-0 text-xs text-gray-500 dark:text-gray-400">({{ $depTime }})</span>
                                    @endif
                                    <x-heroicon-m-arrow-right class="h-3 w-3 shrink-0 text-gray-400" />
                                    <span class="truncate">{{ $run->to_name }}</span>
                                    @if($arrTime)
                                        <span class="shrink-0 text-xs text-gray-500 dark:text-gray-400">({{ $arrTime }})</span>
                                    @endif
                                </div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    Zug {{ $run->train_number ?? '–' }}
                                    @if($run->line_code) · {{ $run->line_code }}@endif
                                </div>
                            </div>
                            {{-- Status --}}
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium {{ $statusColor }}">
                                {{ $statusLabel }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>


    @if (\App\Filament\Admin\Widgets\SavedReportsWidget::canView())
        @livewire(\App\Filament\Admin\Widgets\SavedReportsWidget::class)
    @endif
</x-filament-panels::page>
