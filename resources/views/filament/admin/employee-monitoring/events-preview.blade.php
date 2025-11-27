@php
    // Timeline events are now pre-calculated in the Resource class
    // $timelineEvents and $eventDescriptions are passed from the controller
    $uniqueId = uniqid();
@endphp

<!-- Preview Header -->
<div class="bg-green-50 dark:bg-green-900/20 p-4 rounded-lg border border-green-200 dark:border-green-800 mb-4">
    <h3 class="text-green-800 dark:text-green-200 text-sm font-medium mb-2">
        ✅ Events-Vorschau für "{{ $monitoringCycle->name }}"
    </h3>
    <p class="text-green-700 dark:text-green-300 text-xs">
        Diese Events werden automatisch erstellt, wenn Sie speichern.
        Zeitraum: {{ $startDate->format('d.m.Y') }} - {{ $endDate->format('d.m.Y') }} ({{ $monitoringCycle->frequency_months }} Monate)
    </p>
</div>

@if(count($timelineEvents) > 0)
    <!-- Events Table - Same style as monitoring cycle events -->
    <div class="space-y-4">
        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Geplante Events ({{ count($timelineEvents) }})</h3>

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
    </div>

    <!-- Frappe Gantt Chart - Same style as monitoring cycle events -->
    <div class="bg-white dark:bg-gray-900 rounded-lg p-6 mt-6">
        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Professional Gantt Chart</h3>
        <div id="gantt-preview-{{ $uniqueId }}" style="min-height: 200px; border: 1px solid #ccc;">
            <p class="text-gray-500 p-4">Lade Gantt Chart...</p>
        </div>
    </div>

    <link rel="stylesheet" href="{{ asset('css/frappe-gantt.css') }}">
    <script src="{{ asset('js/frappe-gantt.min.js') }}"></script>

    <script>
        console.log('=== Starting Gantt Chart Script for {{ $uniqueId }} ===');

        // Simple test first
        const testContainer = document.getElementById('gantt-preview-{{ $uniqueId }}');
        if (testContainer) {
            console.log('Container found:', testContainer);
            testContainer.innerHTML = '<p class="text-blue-500 p-4">JavaScript läuft - Container gefunden!</p>';
        } else {
            console.log('Container NOT found for {{ $uniqueId }}');
        }

        function initGantt_{{ $uniqueId }}() {
            console.log('=== Initializing Gantt {{ $uniqueId }} ===');

            const container = document.getElementById('gantt-preview-{{ $uniqueId }}');
            if (!container) {
                console.error('Container not found!');
                return;
            }

            // Update container to show we're processing
            container.innerHTML = '<p class="text-green-500 p-4">JavaScript läuft - Initialisiere Gantt Chart...</p>';

            // Check if Gantt library exists
            if (typeof Gantt === 'undefined') {
                console.error('Gantt library not loaded!');
                container.innerHTML = '<p class="text-red-500 p-4">Gantt library nicht gefunden!</p>';
                return;
            }

            console.log('Gantt library found!');

            const events = @json($timelineEvents);
            console.log('Timeline events data:', events);

            if (!events || events.length === 0) {
                container.innerHTML = '<p class="text-yellow-500 p-4">Keine Events gefunden!</p>';
                return;
            }

            // Create simple tasks for testing
            const tasks = [];
            events.forEach((event, index) => {
                tasks.push({
                    id: 'task_' + index,
                    name: event.event ? event.event.name : 'Test Event',
                    start: event.windowStart || '2025-09-25',
                    end: event.windowEnd || '2025-10-25',
                    progress: 50
                });
            });

            console.log('Tasks created:', tasks);

            try {
                container.innerHTML = ''; // Clear loading message
                const gantt = new Gantt(container, tasks, {
                    view_mode: 'Month',
                    date_format: 'DD.MM.YYYY'
                });
                console.log('Gantt chart created successfully!');
            } catch (error) {
                console.error('Error creating Gantt:', error);
                container.innerHTML = `<p class="text-red-500 p-4">Fehler: ${error.message}</p>`;
            }
        }

        // Try multiple ways to initialize
        console.log('Document ready state:', document.readyState);

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initGantt_{{ $uniqueId }});
        }

        // Try immediately
        initGantt_{{ $uniqueId }}();

        // Try with delays
        setTimeout(initGantt_{{ $uniqueId }}, 100);
        setTimeout(initGantt_{{ $uniqueId }}, 500);
        setTimeout(initGantt_{{ $uniqueId }}, 1000);
    </script>

@else
    <div class="bg-yellow-50 dark:bg-yellow-900/20 p-4 rounded-lg border border-yellow-200 dark:border-yellow-800">
        <p class="text-yellow-800 dark:text-yellow-200 text-sm">
            ⚠️ <strong>Hinweis:</strong> Für den ausgewählten Zeitraum werden keine Events erstellt.
        </p>
    </div>
@endif