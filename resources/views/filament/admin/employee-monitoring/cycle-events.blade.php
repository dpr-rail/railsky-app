@php
    if (!isset($monitoringCycleId) || !$monitoringCycleId) {
        return;
    }

    // Load the monitoring cycle and its events
    $monitoringCycle = \App\Models\MonitoringCycle::with('events.eventType')->find($monitoringCycleId);
    if (!$monitoringCycle) {
        return;
    }

    $events = $monitoringCycle->events;

    // Generate timeline events similar to ManageMonitoringCycleEvents
    $startDate = now();
    $endDate = $startDate->copy()->addMonths($monitoringCycle->frequency_months ?? 12);

    $timelineEvents = [];
    $eventDescriptions = [];

    foreach ($events as $event) {
        if ($event->event_timing === 'absolute') {
            // Generate yearly occurrences for absolute events
            $currentYear = $startDate->year;
            $endYear = $endDate->year;

            for ($year = $currentYear; $year <= $endYear; $year++) {
                $dueDate = $event->calculateAbsoluteDateForYear($year);
                $windowStartDate = $event->calculateAbsoluteWindowStartDateForYear($year);

                if ($dueDate->between($startDate, $endDate)) {
                    $occurrence = $year - $currentYear + 1;

                    // Calculate window end
                    $windowEndDate = $dueDate->copy();
                    if ($event->window_duration_days) {
                        $windowEndDate = $windowStartDate->copy()->addDays($event->window_duration_days);
                    }

                    $timelineEvents[] = [
                        'event' => $event,
                        'dueDate' => $dueDate->toDateString(),
                        'windowStart' => $windowStartDate->toDateString(),
                        'windowEnd' => $windowEndDate->toDateString(),
                        'occurrence' => $occurrence,
                    ];

                    $eventDescriptions[$event->id] = $windowStartDate->format('d.m.Y') . ' - ' . $windowEndDate->format('d.m.Y');
                }
            }
        } else {
            // Relative events
            $dueDate = $startDate->copy()->addDays($event->due_after_days ?? 0);
            $windowStartDate = $startDate->copy()->addDays($event->window_start_days ?? $event->due_after_days ?? 0);
            $windowEndDate = $dueDate->copy();

            if ($event->window_duration_days) {
                $windowEndDate = $windowStartDate->copy()->addDays($event->window_duration_days);
            }

            $timelineEvents[] = [
                'event' => $event,
                'dueDate' => $dueDate->toDateString(),
                'windowStart' => $windowStartDate->toDateString(),
                'windowEnd' => $windowEndDate->toDateString(),
                'occurrence' => 1,
            ];

            $eventDescriptions[$event->id] = $windowStartDate->format('d.m.Y') . ' - ' . $windowEndDate->format('d.m.Y');
        }
    }
@endphp

<div class="space-y-6">
    @if($events->count() > 0)
        <!-- Events Table -->
        <div class="space-y-4">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Events für {{ $monitoringCycle->name }}</h3>

            <div class="overflow-hidden border-2 border-gray-400 dark:border-gray-500 rounded-lg shadow-lg">
                <table class="min-w-full divide-y-2 divide-gray-400 dark:divide-gray-500 border-collapse border-2 border-gray-400 dark:border-gray-500">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr class="border-b-2 border-gray-400 dark:border-gray-500" style="border-bottom: 2px solid #9ca3af !important;">
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider border-r-2 border-b-2 border-gray-400 dark:border-gray-500" style="border-right: 2px solid #9ca3af !important; border-bottom: 2px solid #9ca3af !important; padding: 5px !important;">
                                Event
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider border-r-2 border-b-2 border-gray-400 dark:border-gray-500" style="border-right: 2px solid #9ca3af !important; border-bottom: 2px solid #9ca3af !important; padding: 5px !important;">
                                Typ
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider border-r-2 border-b-2 border-gray-400 dark:border-gray-500" style="border-right: 2px solid #9ca3af !important; border-bottom: 2px solid #9ca3af !important; padding: 5px !important;">
                                Zeitfenster
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider border-r-2 border-b-2 border-gray-400 dark:border-gray-500" style="border-right: 2px solid #9ca3af !important; border-bottom: 2px solid #9ca3af !important; padding: 5px !important;">
                                Mandatory
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider border-b-2 border-gray-400 dark:border-gray-500" style="border-bottom: 2px solid #9ca3af !important; padding: 5px !important;">
                                Dauer
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-900 divide-y-2 divide-gray-400 dark:divide-gray-500">
                        @foreach($events as $event)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800 border-b-2 border-gray-400 dark:border-gray-500" style="border-bottom: 2px solid #9ca3af !important;">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-100 border-r-2 border-gray-400 dark:border-gray-500" style="border-right: 2px solid #9ca3af !important; padding: 5px !important;">
                                    {{ $event->name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 border-r-2 border-gray-400 dark:border-gray-500" style="border-right: 2px solid #9ca3af !important; padding: 5px !important;">
                                    {{ $event->eventType->name ?? 'N/A' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400 border-r-2 border-gray-400 dark:border-gray-500" style="border-right: 2px solid #9ca3af !important; padding: 5px !important;">
                                    {{ $eventDescriptions[$event->id] ?? 'Gesamter Zeitraum' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 border-r-2 border-gray-400 dark:border-gray-500" style="border-right: 2px solid #9ca3af !important; padding: 5px !important;">
                                    @if($event->is_mandatory)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100">
                                            Pflicht
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-100">
                                            Optional
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400" style="padding: 5px !important;">
                                    @if($event->duration_minutes)
                                        {{ floor($event->duration_minutes / 60) }}h {{ $event->duration_minutes % 60 }}min
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Frappe Gantt Chart -->
        <div class="bg-white dark:bg-gray-900 rounded-lg p-6 border border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Gantt Timeline</h3>
            <div id="gantt-{{ $monitoringCycleId }}"></div>
        </div>

        @push('styles')
            <link rel="stylesheet" href="{{ asset('css/frappe-gantt.css') }}">
        @endpush

        @push('scripts')
            <script src="{{ asset('js/frappe-gantt.min.js') }}"></script>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const ganttContainer = document.getElementById('gantt-{{ $monitoringCycleId }}');
                if (!ganttContainer) return;

                // Timeline events from server
                const timelineEventsData = @json($timelineEvents);
                const startDate = new Date('{{ $startDate->toISOString() }}');
                const endDate = new Date('{{ $endDate->toISOString() }}');

                const timelineEvents = Array.isArray(timelineEventsData)
                    ? timelineEventsData
                    : Object.values(timelineEventsData);

                const tasks = [];

                timelineEvents.forEach((timelineEvent, index) => {
                    const event = timelineEvent.event;

                    // Convert dates to Frappe Gantt format
                    const taskStart = new Date(timelineEvent.windowStart);
                    const taskEnd = new Date(timelineEvent.windowEnd);
                    const dueDate = new Date(timelineEvent.dueDate);

                    // Create event name with occurrence number
                    const eventName = event.name + (timelineEvent.occurrence > 1 ? ` (${timelineEvent.occurrence}.)` : '');

                    // Window task (background)
                    tasks.push({
                        id: 'window_' + event.id + '_' + index,
                        name: eventName + ' (Zeitfenster)',
                        start: taskStart.toISOString().split('T')[0],
                        end: taskEnd.toISOString().split('T')[0],
                        progress: 0,
                        custom_class: event.is_mandatory ? 'bar-milestone-mandatory' : 'bar-milestone-optional'
                    });

                    // Due date milestone
                    tasks.push({
                        id: 'due_' + event.id + '_' + index,
                        name: eventName + ' (Fällig)',
                        start: dueDate.toISOString().split('T')[0],
                        end: dueDate.toISOString().split('T')[0],
                        progress: 100,
                        custom_class: event.is_mandatory ? 'bar-milestone-mandatory-due' : 'bar-milestone-optional-due'
                    });
                });

                // Create Gantt chart
                const gantt = new Gantt(ganttContainer, tasks, {
                    header_height: 50,
                    column_width: 30,
                    step: 24,
                    view_modes: ['Quarter Day', 'Half Day', 'Day', 'Week', 'Month'],
                    bar_height: 20,
                    bar_corner_radius: 3,
                    arrow_curve: 5,
                    padding: 18,
                    view_mode: 'Month',
                    date_format: 'DD.MM.YYYY',
                    language: 'de',
                    custom_popup_html: function(task) {
                        const isWindow = task.id.startsWith('window_');
                        const isDue = task.id.startsWith('due_');

                        let content = '<div class="details-container">';
                        content += `<h5>${task.name}</h5>`;
                        content += `<p>Start: ${task._start.toLocaleDateString('de-DE')}</p>`;
                        content += `<p>Ende: ${task._end.toLocaleDateString('de-DE')}</p>`;

                        if (isDue) {
                            content += '<p><strong>Fälligkeitstermin</strong></p>';
                        } else if (isWindow) {
                            content += '<p><strong>Durchführungszeitraum</strong></p>';
                        }

                        content += '</div>';
                        return content;
                    }
                });

                // Custom CSS for task styling
                const style = document.createElement('style');
                style.textContent = `
                    .bar-milestone-mandatory { fill: #ef4444 !important; opacity: 0.3; }
                    .bar-milestone-optional { fill: #3b82f6 !important; opacity: 0.3; }
                    .bar-milestone-mandatory-due { fill: #dc2626 !important; opacity: 0.9; }
                    .bar-milestone-optional-due { fill: #2563eb !important; opacity: 0.9; }
                    .gantt .grid-row:nth-child(even) { fill: #f9fafb; }
                    .gantt .grid-row:nth-child(odd) { fill: #ffffff; }
                `;
                document.head.appendChild(style);
            });
            </script>
        @endpush

    @else
        <div class="text-center py-8">
            <div class="text-gray-400 dark:text-gray-500">
                <svg class="mx-auto h-12 w-12" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M34 14l-10 10m0 0l-10-10m10 10V6m-9 28h18a2 2 0 002-2V8a2 2 0 00-2-2H12a2 2 0 00-2 2v22a2 2 0 002 2z" />
                </svg>
            </div>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">Keine Events</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Diesem Überwachungszyklus sind noch keine Events zugeordnet.</p>
        </div>
    @endif
</div>