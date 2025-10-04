<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Employee Information -->
        <x-filament::section>
            <x-slot name="heading">
                Mitarbeiter-Timeline
            </x-slot>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div>
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Mitarbeiter</h3>
                    <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                        {{ $record->employee->first_name }} {{ $record->employee->last_name }}
                    </p>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        Nr: {{ $record->employee->employee_number }}
                    </p>
                </div>
                <div>
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Überwachungszyklus</h3>
                    <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                        {{ $record->monitoringCycle->name ?? 'Kein Zyklus zugeordnet' }}
                    </p>
                    @if($record->monitoringCycle)
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            Dauer: {{ $record->monitoringCycle->frequency_months }} Monate
                        </p>
                    @endif
                </div>
                <div>
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Zeitraum</h3>
                    <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                        {{ $startDate->format('d.m.Y') }} - {{ $endDate->format('d.m.Y') }}
                    </p>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        Status: {{ $record->status }}
                    </p>
                </div>
            </div>
        </x-filament::section>

        @if($events->count() > 0)
            <!-- Events Table -->
            <x-filament::section>
                <x-slot name="heading">
                    Geplante Events ({{ $events->count() }})
                </x-slot>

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
                                    Fälligkeitsdatum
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
                            @foreach($timelineEvents as $timelineEvent)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800 border-b-2 border-gray-400 dark:border-gray-500" style="border-bottom: 2px solid #9ca3af !important;">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-100 border-r-2 border-gray-400 dark:border-gray-500" style="border-right: 2px solid #9ca3af !important; padding: 5px !important;">
                                        {{ $timelineEvent['event']->name }}
                                        @if($timelineEvent['occurrence'] > 1)
                                            <span class="text-xs text-gray-500">({{ $timelineEvent['occurrence'] }}.)</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 border-r-2 border-gray-400 dark:border-gray-500" style="border-right: 2px solid #9ca3af !important; padding: 5px !important;">
                                        {{ $timelineEvent['event']->eventType->name ?? 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 border-r-2 border-gray-400 dark:border-gray-500" style="border-right: 2px solid #9ca3af !important; padding: 5px !important;">
                                        {{ \Carbon\Carbon::parse($timelineEvent['dueDate'])->format('d.m.Y') }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400 border-r-2 border-gray-400 dark:border-gray-500" style="border-right: 2px solid #9ca3af !important; padding: 5px !important;">
                                        {{ $eventDescriptions[$timelineEvent['event']->id . '_' . $timelineEvent['occurrence']] ?? 'Gesamter Zeitraum' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 border-r-2 border-gray-400 dark:border-gray-500" style="border-right: 2px solid #9ca3af !important; padding: 5px !important;">
                                        @if($timelineEvent['event']->is_mandatory)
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
                                        @if($timelineEvent['event']->duration_minutes)
                                            {{ floor($timelineEvent['event']->duration_minutes / 60) }}h {{ $timelineEvent['event']->duration_minutes % 60 }}min
                                        @else
                                            -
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
                    Timeline Visualisierung
                </x-slot>

                <div class="bg-white dark:bg-gray-900 rounded-lg p-6">
                    <div id="gantt-timeline"></div>
                </div>
            </x-filament::section>

            @push('styles')
                <link rel="stylesheet" href="{{ asset('css/frappe-gantt.css') }}">
            @endpush

            @push('scripts')
                <script src="{{ asset('js/frappe-gantt.min.js') }}"></script>
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const ganttContainer = document.getElementById('gantt-timeline');
                    if (!ganttContainer) return;

                    // Timeline events from server
                    const timelineEventsData = @json($timelineEvents);
                    const startDate = new Date('{{ $startDate->toISOString() }}');
                    const endDate = new Date('{{ $endDate->toISOString() }}');

                    console.log('Timeline Events:', timelineEventsData);
                    console.log('Date Range:', startDate, 'to', endDate);

                    const tasks = [];

                    timelineEventsData.forEach((timelineEvent, index) => {
                        const event = timelineEvent.event;

                        // Convert dates to Frappe Gantt format
                        const taskStart = new Date(timelineEvent.windowStart);
                        const taskEnd = new Date(timelineEvent.windowEnd);
                        const dueDate = new Date(timelineEvent.dueDate);

                        // Create event name with occurrence number
                        const eventName = event.name + (timelineEvent.occurrence > 1 ? ` (${timelineEvent.occurrence}.)` : '');

                        // Window task (background)
                        tasks.push({
                            id: 'window_' + event.id + '_' + timelineEvent.occurrence,
                            name: eventName + ' (Zeitfenster)',
                            start: taskStart.toISOString().split('T')[0],
                            end: taskEnd.toISOString().split('T')[0],
                            progress: 0,
                            custom_class: event.is_mandatory ? 'bar-milestone-mandatory' : 'bar-milestone-optional'
                        });

                        // Due date milestone
                        tasks.push({
                            id: 'due_' + event.id + '_' + timelineEvent.occurrence,
                            name: eventName + ' (Fällig)',
                            start: dueDate.toISOString().split('T')[0],
                            end: dueDate.toISOString().split('T')[0],
                            progress: 100,
                            custom_class: event.is_mandatory ? 'bar-milestone-mandatory-due' : 'bar-milestone-optional-due'
                        });
                    });

                    console.log('Generated Tasks:', tasks);

                    if (tasks.length === 0) {
                        ganttContainer.innerHTML = '<p class="text-center text-gray-500 py-8">Keine Events für die Timeline verfügbar.</p>';
                        return;
                    }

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
            <x-filament::section>
                <div class="text-center py-8">
                    <div class="text-gray-400 dark:text-gray-500">
                        <svg class="mx-auto h-12 w-12" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M34 14l-10 10m0 0l-10-10m10 10V6m-9 28h18a2 2 0 002-2V8a2 2 0 00-2-2H12a2 2 0 00-2 2v22a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">Keine Events</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Diesem Überwachungszyklus sind noch keine Events zugeordnet oder der Zeitraum enthält keine Events.
                    </p>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>