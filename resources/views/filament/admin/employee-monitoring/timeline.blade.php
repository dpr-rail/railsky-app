<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Employee Information -->
        <x-filament::section>
            <x-slot name="heading">
                Überwachungs-Timeline
            </x-slot>

            <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                <tr>
                    <td style="padding: 5px; font-weight: 600; color: #6b7280; width: 200px;">Mitarbeiter:</td>
                    <td style="padding: 5px; color: #111827; font-weight: 500;">
                        {{ $record->employee->first_name }} {{ $record->employee->last_name }}
                        <span style="color: #6b7280; font-weight: 400; margin-left: 8px;">(Nr: {{ $record->employee->employee_number }})</span>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 5px; font-weight: 600; color: #6b7280;">Überwachungszyklus:</td>
                    <td style="padding: 5px; color: #111827; font-weight: 500;">
                        {{ $record->monitoringCycle->name ?? 'Kein Zyklus zugeordnet' }}
                        @if($record->monitoringCycle)
                            <span style="color: #6b7280; font-weight: 400; margin-left: 8px;">(Dauer: {{ $record->monitoringCycle->frequency_months }} Monate)</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding: 5px; font-weight: 600; color: #6b7280;">Zeitraum:</td>
                    <td style="padding: 5px; color: #111827; font-weight: 500;">
                        {{ $startDate->format('d.m.Y') }} – {{ $endDate->format('d.m.Y') }}
                    </td>
                </tr>
                <tr>
                    <td style="padding: 5px; font-weight: 600; color: #6b7280;">Status:</td>
                    <td style="padding: 5px;">
                        <span style="display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 500;
                            {{ $record->status === 'active' ? 'background-color: #dcfce7; color: #166534;' : 'background-color: #f3f4f6; color: #374151;' }}">
                            {{ ucfirst($record->status) }}
                        </span>
                    </td>
                </tr>
            </table>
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
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider border-r-2 border-b-2 border-gray-400 dark:border-gray-500" style="border-right: 2px solid #9ca3af !important; border-bottom: 2px solid #9ca3af !important; padding: 5px !important;">
                                    Ausgeführt am
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider border-b-2 border-gray-400 dark:border-gray-500" style="border-bottom: 2px solid #9ca3af !important; padding: 5px !important;">
                                    Dauer
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-900 divide-y-2 divide-gray-400 dark:divide-gray-500">
                            @foreach($timelineEvents as $timelineEvent)
                                @php
                                    $status = $timelineEvent['status'] ?? 'initial';
                                    $rowClass = '';
                                    $textClass = 'text-gray-900 dark:text-gray-100';

                                    if ($status === 'completed' || $timelineEvent['completed_at']) {
                                        $rowClass = 'bg-green-50 dark:bg-green-900/20';
                                        $textClass = 'text-green-900 dark:text-green-100';
                                    } elseif ($status === 'in_progress') {
                                        $rowClass = 'bg-yellow-50 dark:bg-yellow-900/20';
                                        $textClass = 'text-yellow-900 dark:text-yellow-100';
                                    } elseif ($status === 'cancelled') {
                                        $rowClass = 'bg-gray-100 dark:bg-gray-800';
                                        $textClass = 'text-gray-500 dark:text-gray-400';
                                    } elseif (\Carbon\Carbon::parse($timelineEvent['dueDate'])->isPast() && $status !== 'completed') {
                                        $rowClass = 'bg-red-50 dark:bg-red-900/20';
                                        $textClass = 'text-red-900 dark:text-red-100';
                                    }
                                @endphp
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800 border-b-2 border-gray-400 dark:border-gray-500 {{ $rowClass }}" style="border-bottom: 2px solid #9ca3af !important;">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium {{ $textClass }} border-r-2 border-gray-400 dark:border-gray-500" style="border-right: 2px solid #9ca3af !important; padding: 5px !important;">
                                        {{ $timelineEvent['event']->name }}
                                        @if($timelineEvent['occurrence'] > 1)
                                            <span class="text-xs text-gray-500">({{ $timelineEvent['occurrence'] }}.)</span>
                                        @endif
                                        @if($status === 'completed' || $timelineEvent['completed_at'])
                                            <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100">
                                                ✓ Abgeschlossen
                                            </span>
                                        @elseif($status === 'in_progress')
                                            <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100">
                                                ⟳ In Bearbeitung
                                            </span>
                                        @elseif($status === 'cancelled')
                                            <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-100">
                                                ✗ Storniert
                                            </span>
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
                                    <td class="px-6 py-4 whitespace-nowrap text-sm {{ $textClass }} border-r-2 border-gray-400 dark:border-gray-500" style="border-right: 2px solid #9ca3af !important; padding: 5px !important;">
                                        @if($timelineEvent['executed_at'])
                                            {{ \Carbon\Carbon::parse($timelineEvent['executed_at'])->format('d.m.Y H:i') }}
                                        @elseif($timelineEvent['completed_at'])
                                            {{ \Carbon\Carbon::parse($timelineEvent['completed_at'])->format('d.m.Y H:i') }}
                                        @else
                                            <span class="text-gray-400 dark:text-gray-600">-</span>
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

                    <!-- Legend (below chart) -->
                    <div style="margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid #e5e7eb;">
                        <table style="border-collapse: collapse; font-size: 0.875rem;">
                            <tr>
                                <td style="padding: 5px; font-weight: 600; color: #374151;">Balken (Status):</td>
                                <td style="padding: 5px;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <div style="width: 32px; height: 4px; background-color: #10b981; border-radius: 2px;"></div>
                                        <span style="color: #374151;">Durchgeführt</span>
                                    </div>
                                </td>
                                <td style="padding: 5px;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <div style="width: 32px; height: 4px; background-color: #f59e0b; border-radius: 2px;"></div>
                                        <span style="color: #374151;">Geplant</span>
                                    </div>
                                </td>
                                <td style="padding: 5px;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <div style="width: 32px; height: 4px; background-color: #ef4444; border-radius: 2px;"></div>
                                        <span style="color: #374151;">Pflicht (offen)</span>
                                    </div>
                                </td>
                                <td style="padding: 5px;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <div style="width: 32px; height: 4px; background-color: #3b82f6; border-radius: 2px;"></div>
                                        <span style="color: #374151;">Optional (offen)</span>
                                    </div>
                                </td>
                                <td style="padding: 5px;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <div style="width: 32px; height: 4px; background-color: #6b7280; border-radius: 2px;"></div>
                                        <span style="color: #374151;">Storniert</span>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 5px; font-weight: 600; color: #374151;">Punkte (Daten):</td>
                                <td style="padding: 5px;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <div style="width: 12px; height: 12px; background-color: #ef4444; border-radius: 50%;"></div>
                                        <span style="color: #374151;">Fälligkeitsdatum</span>
                                    </div>
                                </td>
                                <td style="padding: 5px;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <div style="width: 12px; height: 12px; background-color: #f97316; border-radius: 50%;"></div>
                                        <span style="color: #374151;">Geplant am</span>
                                    </div>
                                </td>
                                <td style="padding: 5px;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <div style="width: 12px; height: 12px; background-color: #10b981; border-radius: 50%;"></div>
                                        <span style="color: #374151;">Durchgeführt am</span>
                                    </div>
                                </td>
                                <td style="padding: 5px;"></td>
                                <td style="padding: 5px;"></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </x-filament::section>

            @push('styles')
                <link rel="stylesheet" href="{{ asset('css/frappe-gantt.css') }}">
                <style>
                    /* Override Frappe Gantt CSS variables for colored bars */
                    #gantt-timeline .bar-wrapper.bar-completed rect:not(.bar-progress):not(.handle) {
                        fill: #10b981 !important;
                        stroke: #059669 !important;
                        stroke-width: 1 !important;
                    }
                    #gantt-timeline .bar-wrapper.bar-in-progress rect:not(.bar-progress):not(.handle) {
                        fill: #f59e0b !important;
                        stroke: #d97706 !important;
                        stroke-width: 1 !important;
                    }
                    #gantt-timeline .bar-wrapper.bar-cancelled rect:not(.bar-progress):not(.handle) {
                        fill: #6b7280 !important;
                        stroke: #4b5563 !important;
                        stroke-width: 1 !important;
                    }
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
                    #gantt-timeline .grid-row.row-completed {
                        fill: rgba(16, 185, 129, 0.2) !important;
                    }
                    #gantt-timeline .grid-row.row-in-progress {
                        fill: rgba(245, 158, 11, 0.2) !important;
                    }
                    #gantt-timeline .grid-row.row-cancelled {
                        fill: rgba(107, 114, 128, 0.2) !important;
                    }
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
                    if (!ganttContainer) return;

                    // Timeline events from server (with status information)
                    const timelineEventsData = @json($timelineEvents);
                    const startDate = new Date('{{ $startDate->toISOString() }}');
                    const endDate = new Date('{{ $endDate->toISOString() }}');

                    console.log('Timeline Events with status:', timelineEventsData);
                    console.log('Date Range:', startDate, 'to', endDate);

                    const tasks = [];

                    timelineEventsData.forEach((timelineEvent, index) => {
                        const event = timelineEvent.event;

                        // Skip if event is null or undefined
                        if (!event) {
                            console.warn('Skipping timeline event with missing event object:', timelineEvent);
                            return;
                        }

                        const status = timelineEvent.status || 'initial';
                        const isMandatory = timelineEvent.is_mandatory || event.is_mandatory;

                        console.log('Event:', event.name, 'Status:', status, 'Planned:', timelineEvent.planned_at, 'Executed:', timelineEvent.executed_at);

                        // Convert dates to Frappe Gantt format
                        const taskStart = new Date(timelineEvent.windowStart);
                        const taskEnd = new Date(timelineEvent.windowEnd);
                        const dueDate = new Date(timelineEvent.dueDate);

                        // Create event name with occurrence number
                        const eventName = event.name + (timelineEvent.occurrence > 1 ? ` (${timelineEvent.occurrence}.)` : '');

                        // Determine CSS classes based on execution status
                        let barClass;

                        // Priority 1: If executed, show green
                        if (timelineEvent.executed_at || timelineEvent.completed_at) {
                            barClass = 'bar-completed';
                        }
                        // Priority 2: If planned, show orange
                        else if (timelineEvent.planned_at) {
                            barClass = 'bar-in-progress';
                        }
                        // Priority 3: If cancelled, show grey
                        else if (status === 'cancelled') {
                            barClass = 'bar-cancelled';
                        }
                        // Priority 4: Show based on mandatory status
                        else {
                            barClass = isMandatory ? 'bar-milestone-mandatory' : 'bar-milestone-optional';
                        }

                        // ONE task per event showing the window
                        const task = {
                            id: 'event_' + event.id + '_' + timelineEvent.occurrence,
                            name: eventName,
                            start: taskStart.toISOString().split('T')[0],
                            end: taskEnd.toISOString().split('T')[0],
                            progress: status === 'completed' ? 100 : (status === 'in_progress' ? 50 : 0),
                            custom_class: barClass,
                            dueDate: dueDate.toISOString().split('T')[0],
                            executedDate: timelineEvent.executed_at || timelineEvent.completed_at || null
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
                            if (task.progress) {
                                details += `Fortschritt: ${task.progress}%<br>`;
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

                        // Abbreviate month names in lower-text elements (not upper-text which shows years)
                        const lowerTexts = document.querySelectorAll('#gantt-timeline .lower-text');
                        console.log(`Found ${lowerTexts.length} lower text elements (months) to abbreviate`);

                        lowerTexts.forEach((element, index) => {
                            const originalText = element.textContent.trim();
                            if (!originalText) return; // Skip empty elements

                            console.log(`Month element ${index}: "${originalText}"`);

                            let newText = originalText;

                            // Replace full month names with abbreviations
                            for (const [fullName, abbrev] of Object.entries(monthMapping)) {
                                if (newText.includes(fullName)) {
                                    newText = newText.replace(fullName, abbrev);
                                    console.log(`  Matched "${fullName}" -> replacing with "${abbrev}"`);
                                }
                            }

                            if (newText !== originalText) {
                                console.log(`Abbreviating: "${originalText}" -> "${newText}"`);
                                element.textContent = newText;
                            }
                        });

                        console.log('✓ Month names abbreviated');

                        // Color the grid rows based on bar status
                        setTimeout(() => {
                            const allBars = document.querySelectorAll('#gantt-timeline .bar-wrapper');
                            const allGridRows = document.querySelectorAll('#gantt-timeline .grid-row');

                            console.log('\n🎨 Coloring grid rows:');
                            console.log('Found', allBars.length, 'bars and', allGridRows.length, 'grid rows');

                            allBars.forEach((wrapper, index) => {
                                const classes = wrapper.getAttribute('class');
                                const gridRow = allGridRows[index];

                                if (!gridRow) return;

                                // Determine row class based on bar class
                                if (classes.includes('bar-completed')) {
                                    gridRow.classList.add('row-completed');
                                    console.log(`Row ${index}: COMPLETED (green)`);
                                } else if (classes.includes('bar-in-progress')) {
                                    gridRow.classList.add('row-in-progress');
                                    console.log(`Row ${index}: IN_PROGRESS (orange)`);
                                } else if (classes.includes('bar-cancelled')) {
                                    gridRow.classList.add('row-cancelled');
                                    console.log(`Row ${index}: CANCELLED (grey)`);
                                } else if (classes.includes('bar-milestone-mandatory')) {
                                    gridRow.classList.add('row-milestone-mandatory');
                                    console.log(`Row ${index}: MANDATORY (red)`);
                                } else if (classes.includes('bar-milestone-optional')) {
                                    gridRow.classList.add('row-milestone-optional');
                                    console.log(`Row ${index}: OPTIONAL (blue)`);
                                }
                            });

                            console.log('✓ Grid rows colored');
                        }, 50);

                        // Apply colors directly via JavaScript using inline styles (higher priority than CSS)
                        setTimeout(() => {
                            const allBars = document.querySelectorAll('#gantt-timeline .bar-wrapper');
                            console.log('\n🎨 Applying colors to bars via inline styles:');

                            allBars.forEach((wrapper, index) => {
                                const taskId = wrapper.getAttribute('data-id');
                                const classes = wrapper.getAttribute('class');

                                // Find all rect elements inside this wrapper
                                const barElements = wrapper.querySelectorAll('rect');

                                let color, stroke;

                                // Determine color based on class
                                if (classes.includes('bar-completed')) {
                                    color = '#10b981';
                                    stroke = '#059669';
                                    console.log(`Bar ${index} (${taskId}): COMPLETED -> Green`);
                                } else if (classes.includes('bar-in-progress')) {
                                    color = '#f59e0b';
                                    stroke = '#d97706';
                                    console.log(`Bar ${index} (${taskId}): IN_PROGRESS -> Orange`);
                                } else if (classes.includes('bar-cancelled')) {
                                    color = '#6b7280';
                                    stroke = '#4b5563';
                                    console.log(`Bar ${index} (${taskId}): CANCELLED -> Grey`);
                                } else if (classes.includes('bar-milestone-mandatory')) {
                                    color = '#ef4444';
                                    stroke = '#dc2626';
                                    console.log(`Bar ${index} (${taskId}): MANDATORY -> Red`);
                                } else if (classes.includes('bar-milestone-optional')) {
                                    color = '#3b82f6';
                                    stroke = '#2563eb';
                                    console.log(`Bar ${index} (${taskId}): OPTIONAL -> Blue`);
                                }

                                // Apply color using inline styles with !important flag (highest priority)
                                barElements.forEach((rect, rectIndex) => {
                                    const rectClass = rect.getAttribute('class') || '';

                                    // Don't color progress bars or handles
                                    if (!rectClass.includes('progress') && !rectClass.includes('handle')) {
                                        rect.style.setProperty('fill', color, 'important');
                                        rect.style.setProperty('stroke', stroke, 'important');
                                        rect.style.setProperty('stroke-width', '1', 'important');
                                        console.log(`  ✓ Applied inline style with !important to rect ${rectIndex}: fill=${color}, stroke=${stroke}`);
                                    }
                                });
                            });

                            console.log('✓ All colors applied via inline styles');
                        }, 100);

                        // Add markers after abbreviating
                        addDateMarkers(gantt, timelineEventsData);
                    }, 300);
                });

                /**
                 * Add date markers (dots) to the Gantt chart
                 * - Green dots for due dates (planned execution)
                 * - Orange dots for actual execution dates
                 */
                function addDateMarkers(gantt, timelineEventsData) {
                    const svg = gantt.$svg;
                    if (!svg) {
                        console.error('❌ SVG element not found in Gantt object');
                        return;
                    }

                    console.log('🔍 Adding date markers to Gantt chart...');
                    console.log('📊 SVG:', svg);
                    console.log('📋 Events:', timelineEventsData.length);

                    timelineEventsData.forEach((timelineEvent, index) => {
                        const event = timelineEvent.event;

                        // Skip if event is null or undefined
                        if (!event) {
                            console.warn('Skipping marker for timeline event with missing event object');
                            return;
                        }

                        const taskId = 'event_' + event.id + '_' + timelineEvent.occurrence;

                        // Find the bar wrapper using data-id
                        const barWrapper = svg.querySelector(`g.bar-wrapper[data-id="${taskId}"]`);
                        if (!barWrapper) {
                            console.warn(`Bar wrapper not found for: ${taskId}`);
                            return;
                        }

                        // Find the actual bar element
                        const barElement = barWrapper.querySelector('.bar');
                        if (!barElement) {
                            console.warn(`Bar element not found for: ${taskId}`);
                            return;
                        }

                        // Get bar position
                        const barY = parseFloat(barElement.getAttribute('y')) + (parseFloat(barElement.getAttribute('height')) / 2);
                        const barX = parseFloat(barElement.getAttribute('x'));
                        const barWidth = parseFloat(barElement.getAttribute('width'));

                        const windowStart = new Date(timelineEvent.windowStart);
                        const windowEnd = new Date(timelineEvent.windowEnd);
                        const windowDuration = windowEnd - windowStart;

                        // Add red dot for due date (Fälligkeitsdatum)
                        const dueDate = new Date(timelineEvent.dueDate);
                        const dueOffset = dueDate - windowStart;
                        const dueRatio = dueOffset / windowDuration;
                        const dueDateX = barX + (barWidth * dueRatio);
                        addMarker(svg, dueDateX, barY, 'date-marker-due', `Fälligkeitsdatum: ${dueDate.toLocaleDateString('de-DE')}`);

                        // Add orange dot for planned date (Geplant am)
                        if (timelineEvent.planned_at) {
                            const plannedDate = new Date(timelineEvent.planned_at);
                            const plannedOffset = plannedDate - windowStart;
                            const plannedRatio = plannedOffset / windowDuration;
                            const plannedDateX = barX + (barWidth * plannedRatio);
                            addMarker(svg, plannedDateX, barY, 'date-marker-planned', `Geplant am: ${plannedDate.toLocaleDateString('de-DE')}`);
                        }

                        // Add green dot for executed date (Durchgeführt am)
                        if (timelineEvent.executed_at) {
                            const executedDate = new Date(timelineEvent.executed_at);
                            const execOffset = executedDate - windowStart;
                            const execRatio = execOffset / windowDuration;
                            const executedDateX = barX + (barWidth * execRatio);
                            addMarker(svg, executedDateX, barY, 'date-marker-executed', `Durchgeführt am: ${executedDate.toLocaleDateString('de-DE')}`);
                        } else if (timelineEvent.completed_at) {
                            const completedDate = new Date(timelineEvent.completed_at);
                            const compOffset = completedDate - windowStart;
                            const compRatio = compOffset / windowDuration;
                            const completedDateX = barX + (barWidth * compRatio);
                            addMarker(svg, completedDateX, barY, 'date-marker-executed', `Abgeschlossen am: ${completedDate.toLocaleDateString('de-DE')}`);
                        }
                    });

                    console.log('✅ Date markers added successfully');
                }

                /**
                 * Add a marker (circle) to the SVG at the specified position
                 */
                function addMarker(svg, x, y, cssClass, tooltip) {
                    const markerGroup = document.createElementNS('http://www.w3.org/2000/svg', 'g');
                    markerGroup.setAttribute('class', 'date-marker');

                    const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
                    circle.setAttribute('cx', x);
                    circle.setAttribute('cy', y);
                    circle.setAttribute('r', '6');
                    circle.setAttribute('class', cssClass);

                    // Add tooltip
                    const title = document.createElementNS('http://www.w3.org/2000/svg', 'title');
                    title.textContent = tooltip;
                    markerGroup.appendChild(title);
                    markerGroup.appendChild(circle);

                    svg.appendChild(markerGroup);
                }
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