<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Info Section -->
        <x-filament::section>
            <x-slot name="heading">
                {{ __('railsky.inspection.timeline.heading') }}
            </x-slot>

            <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                @if(isset($cycle))
                    <tr>
                        <td style="padding: 5px; font-weight: 600; color: #6b7280; width: 200px;">{{ __('railsky.infrastructure.labels.element_type') }}:</td>
                        <td style="padding: 5px; color: #111827; font-weight: 500;">
                            {{ $cycle->elementType->name_de ?? $cycle->elementType->name ?? '–' }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 5px; font-weight: 600; color: #6b7280; width: 200px;">{{ __('railsky.inspection.resources.cycle.label') }}:</td>
                        <td style="padding: 5px; color: #111827; font-weight: 500;">
                            {{ $cycle->name }}
                            <span style="color: #6b7280; font-weight: 400; margin-left: 8px;">({{ __('railsky.inspection.labels.cycle_duration_months') }}: {{ $cycle->cycle_duration_months }} {{ __('railsky.inspection.timeline.months') }})</span>
                        </td>
                    </tr>
                @endif
                <tr>
                    <td style="padding: 5px; font-weight: 600; color: #6b7280;">{{ __('railsky.inspection.timeline.period') }}:</td>
                    <td style="padding: 5px; color: #111827; font-weight: 500;">
                        {{ $startDate->format('d.m.Y') }} &ndash; {{ $endDate->format('d.m.Y') }}
                    </td>
                </tr>
            </table>
        </x-filament::section>

        @if(count($timelineEvents) > 0)
            <!-- Events Table -->
            <x-filament::section>
                <x-slot name="heading">
                    {{ __('railsky.inspection.timeline.events_heading') }} ({{ count($timelineEvents) }})
                </x-slot>

                <div class="overflow-hidden border-2 border-gray-400 dark:border-gray-500 rounded-lg shadow-lg">
                    <table class="min-w-full divide-y-2 divide-gray-400 dark:divide-gray-500 border-collapse border-2 border-gray-400 dark:border-gray-500">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr style="border-bottom: 2px solid #9ca3af !important;">
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider" style="border-right: 2px solid #9ca3af !important; border-bottom: 2px solid #9ca3af !important; padding: 5px !important;">
                                    {{ __('railsky.inspection.resources.event.label') }}
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider" style="border-right: 2px solid #9ca3af !important; border-bottom: 2px solid #9ca3af !important; padding: 5px !important;">
                                    {{ __('railsky.inspection.labels.time_window') }}
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider" style="border-right: 2px solid #9ca3af !important; border-bottom: 2px solid #9ca3af !important; padding: 5px !important;">
                                    Status
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider" style="border-bottom: 2px solid #9ca3af !important; padding: 5px !important;">
                                    {{ __('railsky.inspection.labels.is_mandatory') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-900 divide-y-2 divide-gray-400 dark:divide-gray-500">
                            @foreach($timelineEvents as $timelineEvent)
                                @php
                                    $rowClass = $timelineEvent['is_mandatory']
                                        ? 'bg-red-50 dark:bg-red-900/10'
                                        : 'bg-blue-50 dark:bg-blue-900/10';
                                @endphp
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800 {{ $rowClass }}" style="border-bottom: 2px solid #9ca3af !important;">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-100" style="border-right: 2px solid #9ca3af !important; padding: 5px !important;">
                                        {{ $timelineEvent['event_name'] }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400" style="border-right: 2px solid #9ca3af !important; padding: 5px !important;">
                                        {{ __('railsky.inspection.timeline.month') }} {{ $timelineEvent['window_start_month'] }}
                                        &ndash;
                                        {{ __('railsky.inspection.timeline.month') }} {{ $timelineEvent['window_end_month'] }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm" style="border-right: 2px solid #9ca3af !important; padding: 5px !important;">
                                        @if($timelineEvent['is_overdue'] ?? false)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-200 text-red-900 dark:bg-red-700 dark:text-red-100">Überfällig</span>
                                        @elseif($timelineEvent['status'] === 'projected')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">Prognose</span>
                                        @elseif($timelineEvent['status'] === 'scheduled')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-800 dark:text-blue-100">Geplant</span>
                                        @elseif($timelineEvent['status'] === 'in_progress')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-700 dark:text-yellow-100">In Bearbeitung</span>
                                        @elseif($timelineEvent['status'] === 'completed' && ($timelineEvent['result'] ?? null) === 'passed')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-700 dark:text-green-100">Bestanden</span>
                                        @elseif($timelineEvent['status'] === 'completed' && ($timelineEvent['result'] ?? null) === 'failed')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100">Nicht bestanden</span>
                                        @elseif($timelineEvent['status'] === 'completed' && ($timelineEvent['result'] ?? null) === 'conditional')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-900 dark:bg-yellow-600 dark:text-yellow-100">Bedingt bestanden</span>
                                        @elseif($timelineEvent['status'] === 'completed')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-700 dark:text-green-100">Abgeschlossen</span>
                                        @elseif($timelineEvent['status'] === 'cancelled')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400">Storniert</span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">{{ $timelineEvent['status'] }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm" style="padding: 5px !important;">
                                        @if($timelineEvent['is_mandatory'])
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100">
                                                {{ __('railsky.inspection.timeline.mandatory') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-800 dark:text-blue-100">
                                                {{ __('railsky.inspection.timeline.optional') }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>

            <!-- Frappe Gantt Chart -->
            <x-filament::section>
                <x-slot name="heading">
                    {{ __('railsky.inspection.timeline.visualization') }}
                </x-slot>

                <div class="bg-white dark:bg-gray-900 rounded-lg p-6">
                    <div id="gantt-timeline"></div>

                    <!-- Legend -->
                    <div style="margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid #e5e7eb; font-size: 0.875rem;">
                        <span style="font-weight: 600; color: #374151; display: block; margin-bottom: 0.5rem;">{{ __('railsky.inspection.timeline.legend_bars') }}:</span>
                        <div style="display: flex; flex-wrap: wrap; gap: 0.75rem 1.5rem; align-items: center;">
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                <div style="width: 28px; height: 10px; background-color: #d1d5db; border-radius: 3px; border: 1px solid #9ca3af;"></div>
                                <span style="color: #374151;">Prognose</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                <div style="width: 28px; height: 10px; background-color: #93c5fd; border-radius: 3px;"></div>
                                <span style="color: #374151;">Geplant (optional)</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                <div style="width: 28px; height: 10px; background-color: #fb923c; border-radius: 3px;"></div>
                                <span style="color: #374151;">Geplant (Pflicht)</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                <div style="width: 28px; height: 10px; background-color: #fbbf24; border-radius: 3px;"></div>
                                <span style="color: #374151;">In Bearbeitung</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                <div style="width: 28px; height: 10px; background-color: #4ade80; border-radius: 3px;"></div>
                                <span style="color: #374151;">Bestanden</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                <div style="width: 28px; height: 10px; background-color: #fde047; border-radius: 3px;"></div>
                                <span style="color: #374151;">Bedingt bestanden</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                <div style="width: 28px; height: 10px; background-color: #ef4444; border-radius: 3px;"></div>
                                <span style="color: #374151;">Nicht bestanden</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                <div style="width: 28px; height: 10px; background-color: #dc2626; border-radius: 3px;"></div>
                                <span style="color: #374151;">Überfällig</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                <div style="width: 28px; height: 10px; background-color: #9ca3af; border-radius: 3px;"></div>
                                <span style="color: #374151;">Storniert</span>
                            </div>
                        </div>
                        <div style="display: flex; flex-wrap: wrap; gap: 0.75rem 1.5rem; align-items: center; margin-top: 0.5rem; padding-top: 0.5rem; border-top: 1px dashed #e5e7eb;">
                            <span style="font-weight: 600; color: #374151;">Marker:</span>
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                <svg width="20" height="16" viewBox="0 0 20 16">
                                    <line x1="10" y1="0" x2="10" y2="16" stroke="#1e3a5f" stroke-width="2"/>
                                    <circle cx="10" cy="0" r="4" fill="#1e3a5f" stroke="#fff" stroke-width="1.5"/>
                                </svg>
                                <span style="color: #374151;">Plandatum</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                <svg width="20" height="16" viewBox="0 0 20 16">
                                    <line x1="10" y1="0" x2="10" y2="16" stroke="#15803d" stroke-width="2"/>
                                    <circle cx="10" cy="0" r="4" fill="#15803d" stroke="#fff" stroke-width="1.5"/>
                                </svg>
                                <span style="color: #374151;">Durchführungsdatum</span>
                            </div>
                        </div>
                    </div>
                </div>
            </x-filament::section>

            @push('styles')
                <link rel="stylesheet" href="{{ asset('css/frappe-gantt.css') }}">
                <style>
                    /* Projected (not yet in DB) */
                    #gantt-timeline .bar-wrapper.bar-projected rect:not(.bar-progress):not(.handle) { fill: #d1d5db !important; stroke: #9ca3af !important; }
                    #gantt-timeline .bar-wrapper.bar-projected .bar-label { fill: #374151 !important; }
                    /* Scheduled optional */
                    #gantt-timeline .bar-wrapper.bar-scheduled-optional rect:not(.bar-progress):not(.handle) { fill: #93c5fd !important; stroke: #3b82f6 !important; }
                    #gantt-timeline .bar-wrapper.bar-scheduled-optional .bar-label { fill: #1e3a5f !important; }
                    /* Scheduled mandatory */
                    #gantt-timeline .bar-wrapper.bar-scheduled-mandatory rect:not(.bar-progress):not(.handle) { fill: #fb923c !important; stroke: #f97316 !important; }
                    #gantt-timeline .bar-wrapper.bar-scheduled-mandatory .bar-label { fill: #ffffff !important; }
                    /* In progress */
                    #gantt-timeline .bar-wrapper.bar-in-progress rect:not(.bar-progress):not(.handle) { fill: #fbbf24 !important; stroke: #f59e0b !important; }
                    #gantt-timeline .bar-wrapper.bar-in-progress .bar-label { fill: #1f2937 !important; }
                    /* Completed passed */
                    #gantt-timeline .bar-wrapper.bar-completed-passed rect:not(.bar-progress):not(.handle) { fill: #4ade80 !important; stroke: #22c55e !important; }
                    #gantt-timeline .bar-wrapper.bar-completed-passed .bar-label { fill: #14532d !important; }
                    /* Completed failed */
                    #gantt-timeline .bar-wrapper.bar-completed-failed rect:not(.bar-progress):not(.handle) { fill: #ef4444 !important; stroke: #dc2626 !important; }
                    #gantt-timeline .bar-wrapper.bar-completed-failed .bar-label { fill: #ffffff !important; }
                    /* Completed conditional */
                    #gantt-timeline .bar-wrapper.bar-completed-conditional rect:not(.bar-progress):not(.handle) { fill: #fde047 !important; stroke: #facc15 !important; }
                    #gantt-timeline .bar-wrapper.bar-completed-conditional .bar-label { fill: #713f12 !important; }
                    /* Overdue */
                    #gantt-timeline .bar-wrapper.bar-overdue rect:not(.bar-progress):not(.handle) { fill: #dc2626 !important; stroke: #b91c1c !important; }
                    #gantt-timeline .bar-wrapper.bar-overdue .bar-label { fill: #ffffff !important; }
                    /* Cancelled */
                    #gantt-timeline .bar-wrapper.bar-cancelled rect:not(.bar-progress):not(.handle) { fill: #9ca3af !important; stroke: #6b7280 !important; }
                    #gantt-timeline .bar-wrapper.bar-cancelled .bar-label { fill: #374151 !important; }
                    /* Boundary task: invisible */
                    #gantt-timeline .bar-wrapper.bar-boundary rect { fill: none !important; stroke: none !important; }
                    #gantt-timeline .bar-wrapper.bar-boundary .bar-label { display: none !important; }
                </style>
            @endpush

            @push('scripts')
                <script src="{{ asset('js/frappe-gantt.min.js') }}"></script>
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const ganttContainer = document.getElementById('gantt-timeline');
                    if (!ganttContainer) return;

                    const timelineEventsData = @json($timelineEvents);
                    const cycleEndDate = '{{ $cycleEnd->toDateString() }}';
                    const cycleStartDate = '{{ $cycleStart->toDateString() }}';

                    const tasks = [];

                    timelineEventsData.forEach((evt, index) => {
                        tasks.push({
                            id: 'task_' + index,
                            name: evt.gantt_label || evt.event_name,
                            start: evt.window_start,
                            end: evt.window_end,
                            progress: 0,
                            custom_class: evt.bar_class || 'bar-projected',
                            window_start_month: evt.window_start_month,
                            window_end_month: evt.window_end_month,
                            status: evt.status,
                            result: evt.result,
                            is_overdue: evt.is_overdue,
                            planned_date: evt.planned_date,
                            executed_at: evt.executed_at,
                        });
                    });

                    if (tasks.length === 0) {
                        ganttContainer.innerHTML = '<p class="text-center text-gray-500 py-8">{{ __("railsky.inspection.timeline.no_events") }}</p>';
                        return;
                    }

                    // Boundary task: forces Frappe Gantt to render the full cycle duration.
                    // The bar is made invisible via CSS (.bar-boundary) but its date range
                    // is still used by the library to determine the visible timeline extent.
                    tasks.push({
                        id: 'task_boundary',
                        name: ' ',
                        start: cycleEndDate,
                        end: cycleEndDate,
                        progress: 0,
                        custom_class: 'bar-boundary',
                    });

                    if (typeof Gantt === 'undefined') {
                        ganttContainer.innerHTML = '<p class="text-center text-red-500 py-8">Gantt library could not be loaded.</p>';
                        return;
                    }

                    const startDate = new Date(cycleStartDate);
                    const endDate   = new Date(cycleEndDate);
                    const containerWidth = ganttContainer.clientWidth || 1200;
                    const monthsDiff = Math.ceil((endDate - startDate) / (1000 * 60 * 60 * 24 * 30));
                    const columnWidth = Math.max(12, Math.min(Math.floor((containerWidth - 100) / Math.max(monthsDiff, 1)), 40));

                    let gantt;
                    try {
                        gantt = new Gantt(ganttContainer, tasks, {
                            header_height: 50,
                            column_width: columnWidth,
                            bar_height: 20,
                            bar_corner_radius: 3,
                            padding: 18,
                            view_mode: 'Month',
                            date_format: 'YYYY-MM-DD',
                            language: 'de',
                            view_mode_select: false,
                            infinite_padding: false,
                            scroll_to: 'start',
                            readonly: true,
                            readonly_dates: true,
                            readonly_progress: true,
                            popup_on: 'hover',
                            popup: function(options) {
                                const task = options.task;
                                if (task.id === 'task_boundary') return;
                                options.set_title(task.name);
                                const statusLabels = {
                                    'projected':  'Prognose',
                                    'scheduled':  'Geplant',
                                    'in_progress':'In Bearbeitung',
                                    'cancelled':  'Storniert',
                                };
                                let statusLabel = statusLabels[task.status] || task.status || '';
                                if (task.is_overdue) {
                                    statusLabel = 'Überfällig';
                                } else if (task.status === 'completed') {
                                    if (task.result === 'passed') statusLabel = 'Bestanden';
                                    else if (task.result === 'failed') statusLabel = 'Nicht bestanden';
                                    else if (task.result === 'conditional') statusLabel = 'Bedingt bestanden';
                                    else statusLabel = 'Abgeschlossen';
                                }
                                let dateInfo = '';
                                if (task.executed_at) {
                                    dateInfo = ' | Durchgeführt: ' + task.executed_at;
                                } else if (task.planned_date) {
                                    dateInfo = ' | Plandatum: ' + task.planned_date;
                                }
                                options.set_subtitle(
                                    '{{ __("railsky.inspection.timeline.month") }} ' + task.window_start_month +
                                    ' – {{ __("railsky.inspection.timeline.month") }} ' + task.window_end_month +
                                    ' | ' + statusLabel + dateInfo
                                );
                            }
                        });
                    } catch (error) {
                        ganttContainer.innerHTML = '<p class="text-center text-red-500 py-8">Error: ' + error.message + '</p>';
                        return;
                    }

                    setTimeout(() => {
                        // Hide boundary row completely
                        const allBars     = document.querySelectorAll('#gantt-timeline .bar-wrapper');
                        const allGridRows = document.querySelectorAll('#gantt-timeline .grid-row');

                        allBars.forEach((wrapper, index) => {
                            const gridRow = allGridRows[index];
                            if (wrapper.getAttribute('data-id') === 'task_boundary') {
                                if (gridRow) gridRow.style.display = 'none';
                                wrapper.style.display = 'none';
                                return;
                            }
                            // Color grid rows
                            const classes = wrapper.getAttribute('class') || '';
                            if (gridRow) {
                                if (classes.includes('bar-mandatory')) gridRow.classList.add('row-mandatory');
                                else if (classes.includes('bar-optional')) gridRow.classList.add('row-optional');
                            }
                        });

                        // Apply bar colors via inline styles (overrides theme defaults)
                        const colorMap = {
                            'bar-projected':             ['#d1d5db', '#9ca3af'],
                            'bar-scheduled-optional':    ['#93c5fd', '#3b82f6'],
                            'bar-scheduled-mandatory':   ['#fb923c', '#f97316'],
                            'bar-in-progress':           ['#fbbf24', '#f59e0b'],
                            'bar-completed-passed':      ['#4ade80', '#22c55e'],
                            'bar-completed-failed':      ['#ef4444', '#dc2626'],
                            'bar-completed-conditional': ['#fde047', '#facc15'],
                            'bar-overdue':               ['#dc2626', '#b91c1c'],
                            'bar-cancelled':             ['#9ca3af', '#6b7280'],
                        };
                        document.querySelectorAll('#gantt-timeline .bar-wrapper').forEach(wrapper => {
                            const classes = wrapper.getAttribute('class') || '';
                            for (const [barCls, [color, stroke]] of Object.entries(colorMap)) {
                                if (classes.includes(barCls)) {
                                    wrapper.querySelectorAll('rect').forEach(rect => {
                                        const rc = rect.getAttribute('class') || '';
                                        if (!rc.includes('progress') && !rc.includes('handle')) {
                                            rect.style.setProperty('fill', color, 'important');
                                            rect.style.setProperty('stroke', stroke, 'important');
                                        }
                                    });
                                    break;
                                }
                            }
                        });

                        // Draw planned/executed date markers on bars
                        const svgEl = ganttContainer.querySelector('svg');
                        if (svgEl) {
                            const taskMap = {};
                            tasks.forEach(t => { taskMap[t.id] = t; });

                            const drawMarker = (svgEl, cx, cy, color, label) => {
                                // Vertical tick line
                                const line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
                                line.setAttribute('x1', cx); line.setAttribute('x2', cx);
                                line.setAttribute('y1', cy - 8); line.setAttribute('y2', cy + 8);
                                line.setAttribute('stroke', color);
                                line.setAttribute('stroke-width', '2');
                                line.setAttribute('class', 'date-marker-line');
                                // Dot on top of tick
                                const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
                                circle.setAttribute('cx', cx);
                                circle.setAttribute('cy', cy - 8);
                                circle.setAttribute('r', 4);
                                circle.setAttribute('fill', color);
                                circle.setAttribute('stroke', '#ffffff');
                                circle.setAttribute('stroke-width', '1.5');
                                circle.setAttribute('class', 'date-marker-dot');
                                const title = document.createElementNS('http://www.w3.org/2000/svg', 'title');
                                title.textContent = label;
                                circle.appendChild(title);
                                svgEl.appendChild(line);
                                svgEl.appendChild(circle);
                            };

                            document.querySelectorAll('#gantt-timeline .bar-wrapper').forEach(wrapper => {
                                const taskId = wrapper.getAttribute('data-id');
                                if (taskId === 'task_boundary') return;
                                const task = taskMap[taskId];
                                if (!task) return;

                                const markerDate = task.executed_at || task.planned_date;
                                if (!markerDate) return;

                                const barRect = wrapper.querySelector('rect:not(.bar-progress):not(.handle)');
                                if (!barRect) return;

                                const bx = parseFloat(barRect.getAttribute('x'));
                                const bw = parseFloat(barRect.getAttribute('w') || barRect.getAttribute('width'));
                                const by = parseFloat(barRect.getAttribute('y'));
                                const bh = parseFloat(barRect.getAttribute('height'));

                                const windowMs   = new Date(task.start).getTime();
                                const windowEndMs = new Date(task.end).getTime();
                                const markerMs   = new Date(markerDate).getTime();
                                const duration   = windowEndMs - windowMs;
                                if (duration <= 0 || bw <= 0) return;

                                const clampedMs = Math.max(windowMs, Math.min(windowEndMs, markerMs));
                                const ratio = (clampedMs - windowMs) / duration;
                                const cx = bx + ratio * bw;
                                const cy = by + bh / 2;

                                const isExecuted = !!task.executed_at;
                                const color = isExecuted ? '#15803d' : '#1e3a5f';
                                const label = isExecuted
                                    ? 'Durchgeführt: ' + task.executed_at
                                    : 'Plandatum: ' + task.planned_date;
                                drawMarker(svgEl, cx, cy, color, label);
                            });
                        }

                        // Abbreviate month names in header
                        const monthMapping = {
                            'Januar':'J','Februar':'F','März':'M','April':'A','Mai':'M',
                            'Juni':'J','Juli':'J','August':'A','September':'S',
                            'Oktober':'O','November':'N','Dezember':'D',
                            'January':'J','February':'F','March':'M','May':'M',
                            'June':'J','July':'J','October':'O','December':'D',
                            'Jan':'J','Feb':'F','Mar':'M','Apr':'A','Jun':'J',
                            'Jul':'J','Aug':'A','Sep':'S','Oct':'O','Nov':'N','Dec':'D',
                        };
                        document.querySelectorAll('#gantt-timeline .lower-text').forEach(el => {
                            const text = el.textContent.trim();
                            let newText = text;
                            for (const [full, abbrev] of Object.entries(monthMapping)) {
                                newText = newText.replace(full, abbrev);
                            }
                            if (newText !== text) el.textContent = newText;
                        });
                    }, 300);
                });
                </script>
            @endpush

        @else
            <x-filament::section>
                <div class="text-center py-8">
                    <div class="text-gray-400 dark:text-gray-500">
                        <svg class="mx-auto h-12 w-12" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M34 14l-10 10m0 0l-10-10m10 10V6m-9 28h18a2 2 0 002-2V8a2 2 0 00-2-2H12a2 2 0 00-2 2v22a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">{{ __('railsky.inspection.timeline.no_events') }}</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('railsky.inspection.timeline.no_events_description') }}
                    </p>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
