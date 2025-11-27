<x-filament-panels::page>
    <!-- Events Table -->
    <x-filament::section>
        <x-slot name="heading">
            Events für {{ $record->name }}
        </x-slot>

        <div class="space-y-4">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Überwachungsevents</h3>

            @if($events->count() > 0)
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
        <style>
            /* Override Frappe Gantt CSS variables for colored bars */
            #gantt-timeline .bar-wrapper.bar-milestone-mandatory rect:not(.bar-progress):not(.handle) {
                fill: #ef4444 !important;
                stroke: #dc2626 !important;
                stroke-width: 1 !important;
            }
            #gantt-timeline .bar-wrapper.bar-milestone-optional rect:not(.bar-progress):not(.handle) {
                fill: #3b82f6 !important;
                stroke: #2563eb !important;
                stroke-width: 1 !important;
            }

            /* White text for red (mandatory) bars */
            #gantt-timeline .bar-wrapper.bar-milestone-mandatory .bar-label {
                fill: #ffffff !important;
            }

            /* Colored row backgrounds (light transparent) */
            #gantt-timeline .grid-row.row-milestone-mandatory {
                fill: rgba(239, 68, 68, 0.2) !important;
            }
            #gantt-timeline .grid-row.row-milestone-optional {
                fill: rgba(59, 130, 246, 0.2) !important;
            }
        </style>
    @endpush

    @push('scripts')
        <script src="{{ asset('js/frappe-gantt.min.js') }}"></script>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ganttContainer = document.getElementById('gantt-timeline');
            if (!ganttContainer) {
                console.error('Gantt container #gantt-timeline not found');
                return;
            }

            // Timeline events from server
            const timelineEventsData = @json($timelineEvents);
            const startDate = new Date('{{ $startDate->toISOString() }}');
            const endDate = new Date('{{ $endDate->toISOString() }}');

            console.log('Timeline Events:', timelineEventsData);
            console.log('Date Range:', startDate, 'to', endDate);

            const tasks = [];

            timelineEventsData.forEach((timelineEvent, index) => {
                const event = timelineEvent.event;

                // Skip if event is null or undefined
                if (!event) {
                    console.warn('Skipping timeline event with missing event object:', timelineEvent);
                    return;
                }

                const isMandatory = event.is_mandatory;

                console.log('Event:', event.name, 'Mandatory:', isMandatory, 'Due:', timelineEvent.dueDate);

                // Convert dates to Frappe Gantt format
                const taskStart = new Date(timelineEvent.windowStart);
                const taskEnd = new Date(timelineEvent.windowEnd);
                const dueDate = new Date(timelineEvent.dueDate);

                // Create event name with occurrence number
                const eventName = event.name + (timelineEvent.occurrence > 1 ? ` (${timelineEvent.occurrence}.)` : '');

                // Determine CSS class based on mandatory status
                const barClass = isMandatory ? 'bar-milestone-mandatory' : 'bar-milestone-optional';

                // ONE task per event showing the window
                const task = {
                    id: 'event_' + event.id + '_' + timelineEvent.occurrence,
                    name: eventName,
                    start: taskStart.toISOString().split('T')[0],
                    end: taskEnd.toISOString().split('T')[0],
                    progress: 0,
                    custom_class: barClass,
                    dueDate: dueDate.toISOString().split('T')[0]
                };

                console.log('Task created:', task.name, 'Class:', barClass);
                tasks.push(task);
            });

            console.log('Generated Tasks:', tasks);

            if (tasks.length === 0) {
                ganttContainer.innerHTML = '<p class="text-center text-gray-500 py-8">Keine Events für die Timeline verfügbar.</p>';
                return;
            }

            // Check if Gantt library is loaded
            if (typeof Gantt === 'undefined') {
                console.error('Frappe Gantt library not loaded!');
                ganttContainer.innerHTML = '<p class="text-center text-red-500 py-8">Gantt library could not be loaded.</p>';
                return;
            }

            console.log('Creating Gantt chart with', tasks.length, 'tasks...');

            // Calculate optimal column width to fit entire cycle without scrolling
            const containerWidth = ganttContainer.clientWidth || 1200;
            const daysDiff = Math.ceil((endDate - startDate) / (1000 * 60 * 60 * 24));
            const monthsDiff = Math.ceil(daysDiff / 30);

            // Adjust column width to fit timeline (with some padding for labels)
            const optimalColumnWidth = Math.floor((containerWidth - 100) / monthsDiff);
            const columnWidth = Math.max(20, Math.min(optimalColumnWidth, 60)); // Between 20 and 60px

            console.log('Timeline range:', daysDiff, 'days,', monthsDiff, 'months');
            console.log('Container width:', containerWidth, 'Column width:', columnWidth);

            // Create Gantt chart
            let gantt;
            try {
                gantt = new Gantt(ganttContainer, tasks, {
                    header_height: 50,
                    column_width: columnWidth,
                    bar_height: 20,
                    bar_corner_radius: 3,
                    arrow_curve: 5,
                    padding: 18,
                    view_mode: 'Month',
                    date_format: 'DD.MM.YYYY',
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

                        options.set_title(task.name);

                        let subtitle = `${task._start.toLocaleDateString('de-DE')} - ${task._end.toLocaleDateString('de-DE')}`;
                        options.set_subtitle(subtitle);

                        let details = '';
                        if (task.dueDate) {
                            details += `Fälligkeitsdatum: ${new Date(task.dueDate).toLocaleDateString('de-DE')}<br>`;
                        }
                        options.set_details(details);
                    }
                });

                console.log('Gantt chart created successfully:', gantt);

            } catch (error) {
                console.error('Error creating Gantt chart:', error);
                ganttContainer.innerHTML = '<p class="text-center text-red-500 py-8">Error: ' + error.message + '</p>';
                return;
            }

            console.log('✓ Gantt chart rendered successfully');

            // Abbreviate month names to single letters
            setTimeout(() => {
                const monthMapping = {
                    'Januar': 'J', 'Jan': 'J',
                    'Februar': 'F', 'Feb': 'F',
                    'März': 'M', 'Mär': 'M', 'Mar': 'M',
                    'April': 'A', 'Apr': 'A',
                    'Mai': 'M',
                    'Juni': 'J', 'Jun': 'J',
                    'Juli': 'J', 'Jul': 'J',
                    'August': 'A', 'Aug': 'A',
                    'September': 'S', 'Sep': 'S', 'Sept': 'S',
                    'Oktober': 'O', 'Okt': 'O', 'Oct': 'O',
                    'November': 'N', 'Nov': 'N',
                    'Dezember': 'D', 'Dez': 'D', 'Dec': 'D',
                    // English names as fallback
                    'January': 'J',
                    'February': 'F',
                    'March': 'M',
                    'May': 'M',
                    'June': 'J',
                    'July': 'J',
                    'October': 'O',
                    'December': 'D'
                };

                // Abbreviate month names in lower-text elements
                const lowerTexts = document.querySelectorAll('#gantt-timeline .lower-text');
                console.log(`Found ${lowerTexts.length} lower text elements (months) to abbreviate`);

                lowerTexts.forEach((element) => {
                    const originalText = element.textContent.trim();
                    if (monthMapping[originalText]) {
                        element.textContent = monthMapping[originalText];
                    }
                });
            }, 100);
        });
        </script>
    @endpush
</x-filament-panels::page>