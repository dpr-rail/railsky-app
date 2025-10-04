@php
    use Carbon\Carbon;

    // Calculate timeline data - use exact months calculation
    $endDate = $startDate->copy()->addMonths($cycle->frequency_months);
    $totalDays = $startDate->diffInDays($endDate);
    $timelineEvents = collect();

    foreach($events as $event) {
        // Calculate due dates for this event
        $dueDate = $event->calculateDueDate($startDate, $endDate);
        $allDueDates = $event->scheduling_type === 'absolute' ?
            $event->calculateAllAbsoluteDueDates($startDate, $endDate) :
            [$dueDate];

        foreach($allDueDates as $date) {
            if ($date) {
                $dayFromStart = $startDate->diffInDays($date);
                $percentageFromStart = ($dayFromStart / $totalDays) * 100;

                // Calculate time window
                $windowStart = $date;
                $windowEnd = $date;

                // For relative events, show the flexibility window
                if ($event->scheduling_type === 'relative') {
                    if ($event->due_after_days && $event->due_before_days) {
                        $windowStart = $startDate->copy()->addDays($event->due_after_days);
                        $windowEnd = $endDate->copy()->subDays($event->due_before_days);
                    } elseif ($event->due_after_days) {
                        $windowStart = $startDate->copy()->addDays($event->due_after_days);
                        $windowEnd = $endDate;
                    } elseif ($event->due_before_days) {
                        $windowStart = $startDate;
                        $windowEnd = $endDate->copy()->subDays($event->due_before_days);
                    } else {
                        $windowStart = $startDate;
                        $windowEnd = $endDate;
                    }
                }

                $windowStartPercent = ($startDate->diffInDays($windowStart) / $totalDays) * 100;
                $windowEndPercent = ($startDate->diffInDays($windowEnd) / $totalDays) * 100;
                $windowWidth = $windowEndPercent - $windowStartPercent;

                $timelineEvents->push([
                    'event' => $event,
                    'dueDate' => $date,
                    'percentageFromStart' => $percentageFromStart,
                    'windowStart' => $windowStart,
                    'windowEnd' => $windowEnd,
                    'windowStartPercent' => $windowStartPercent,
                    'windowWidth' => max($windowWidth, 2), // Minimum 2% width for visibility
                ]);
            }
        }
    }

    // Sort by due date
    $timelineEvents = $timelineEvents->sortBy('dueDate');
@endphp

<div class="space-y-4">
    <div class="flex justify-between items-center">
        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Gantt Chart - Überwachungsevents</h3>
        <div class="text-sm text-gray-500 dark:text-gray-400">
            {{ $startDate->format('d.m.Y') }} - {{ $endDate->format('d.m.Y') }}
            ({{ $totalDays }} Tage)
        </div>
    </div>

    @if($timelineEvents->count() > 0)
        <div class="bg-white dark:bg-gray-900 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
            <!-- Timeline Header -->
            <div class="bg-gray-50 dark:bg-gray-800 px-4 py-3 border-b border-gray-200 dark:border-gray-700">
                <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400">
                    @php
                        // Use appropriate time segments based on cycle length
                        if ($totalDays <= 90) {
                            // Short cycles: weekly segments
                            $segmentType = 'week';
                            $segments = ceil($totalDays / 7);
                        } elseif ($totalDays <= 730) {
                            // Medium cycles (up to 2 years): monthly segments
                            $segmentType = 'month';
                            $segments = $cycle->frequency_months;
                        } else {
                            // Long cycles (over 2 years): quarterly segments
                            $segmentType = 'quarter';
                            $segments = ceil($cycle->frequency_months / 3);
                        }
                    @endphp
                    @for($i = 0; $i <= $segments; $i++)
                        @php
                            if ($segmentType === 'week') {
                                $segmentDate = $startDate->copy()->addWeeks($i);
                            } elseif ($segmentType === 'month') {
                                $segmentDate = $startDate->copy()->addMonths($i);
                            } else {
                                $segmentDate = $startDate->copy()->addMonths($i * 3);
                            }
                            $isVisible = $segmentDate->lte($endDate);
                        @endphp
                        @if($isVisible)
                            <div class="flex-1 text-center text-xs">
                                @if($segmentType === 'week')
                                    @if($i == 0)
                                        {{ $segmentDate->format('d.m.y') }}
                                    @else
                                        W{{ $i }}
                                    @endif
                                @elseif($segmentType === 'month')
                                    {{ $segmentDate->format('M y') }}
                                @else
                                    Q{{ ceil(($i * 3 + 1) / 3) }} {{ $segmentDate->format('Y') }}
                                @endif
                            </div>
                        @endif
                    @endfor
                </div>
                <div class="mt-2 relative h-2 bg-gray-200 dark:bg-gray-600 rounded">
                    @for($i = 0; $i <= $segments; $i++)
                        @php
                            if ($segmentType === 'week') {
                                $dayPosition = $i * 7;
                            } elseif ($segmentType === 'month') {
                                $dayPosition = $startDate->copy()->addMonths($i)->diffInDays($startDate);
                            } else {
                                $dayPosition = $startDate->copy()->addMonths($i * 3)->diffInDays($startDate);
                            }
                            $percent = min(($dayPosition / $totalDays) * 100, 100);
                        @endphp
                        <div class="absolute top-0 w-0.5 h-2 bg-gray-400 dark:bg-gray-500" style="left: {{ $percent }}%"></div>
                    @endfor
                </div>
            </div>

            <!-- Gantt Chart Grid -->
            <div class="relative">
                <!-- Grid Background -->
                <div class="absolute inset-0 pointer-events-none">
                    @for($i = 0; $i <= $segments; $i++)
                        @php
                            if ($segmentType === 'week') {
                                $dayPosition = $i * 7;
                            } elseif ($segmentType === 'month') {
                                $dayPosition = $startDate->copy()->addMonths($i)->diffInDays($startDate);
                            } else {
                                $dayPosition = $startDate->copy()->addMonths($i * 3)->diffInDays($startDate);
                            }
                            $percent = min(($dayPosition / $totalDays) * 100, 100);
                        @endphp
                        <div class="absolute top-0 bottom-0 w-px bg-gray-200 dark:bg-gray-600" style="left: {{ $percent }}%"></div>
                    @endfor
                </div>

                <!-- Event Rows -->
                <div class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($timelineEvents as $timelineEvent)
                        @php
                            $event = $timelineEvent['event'];
                            $colorClass = $event->is_mandatory ? 'bg-red-500' : 'bg-blue-500';
                            $lightColorClass = $event->is_mandatory ? 'bg-red-200 border-red-300 dark:bg-red-800 dark:border-red-600' : 'bg-blue-200 border-blue-300 dark:bg-blue-800 dark:border-blue-600';
                            $taskBarClass = $event->is_mandatory ? 'bg-red-600 dark:bg-red-500' : 'bg-blue-600 dark:bg-blue-500';
                        @endphp
                        <div class="py-2 px-4 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <div class="flex items-center">
                                <!-- Event Label (Fixed Width) -->
                                <div class="w-48 flex-shrink-0 pr-4">
                                    <div class="font-medium text-sm text-gray-900 dark:text-gray-100">
                                        {{ $event->name }}
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-2">
                                        {{ $event->eventType->name ?? 'N/A' }}
                                        @if($event->is_mandatory)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100">
                                                Pflicht
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <!-- Gantt Timeline (Flexible Width) -->
                                <div class="flex-1 relative h-8 bg-gray-50 dark:bg-gray-900 rounded">
                                    <!-- Time Window Background -->
                                    @if($timelineEvent['windowWidth'] > 0)
                                        <div class="absolute top-1 h-6 {{ $lightColorClass }} border-2 border-dashed rounded opacity-60"
                                             style="left: {{ $timelineEvent['windowStartPercent'] }}%; width: {{ $timelineEvent['windowWidth'] }}%;"
                                             title="Durchführungsfenster: {{ $timelineEvent['windowStart']->format('d.m.Y') }} - {{ $timelineEvent['windowEnd']->format('d.m.Y') }}">
                                        </div>
                                    @endif

                                    <!-- Task Bar (Event Duration) -->
                                    @php
                                        $taskWidth = max($event->duration_minutes ? ($event->duration_minutes / 60 / 24 / $totalDays * 100) : 0.2, 0.2);
                                        $taskStart = max($timelineEvent['percentageFromStart'] - ($taskWidth / 2), 0);
                                    @endphp
                                    <div class="absolute top-2 h-4 {{ $taskBarClass }} rounded shadow-sm"
                                         style="left: {{ $taskStart }}%; width: {{ $taskWidth }}%;"
                                         title="Event: {{ $event->name }} ({{ $timelineEvent['dueDate']->format('d.m.Y') }})">
                                    </div>

                                    <!-- Due Date Marker -->
                                    <div class="absolute top-0 h-8 w-0.5 bg-gray-800 dark:bg-white shadow-sm"
                                         style="left: {{ $timelineEvent['percentageFromStart'] }}%;"
                                         title="Fälligkeitsdatum: {{ $timelineEvent['dueDate']->format('d.m.Y') }}">
                                    </div>

                                    <!-- Date Label -->
                                    <div class="absolute -bottom-1 text-xs font-medium text-gray-700 dark:text-gray-300 whitespace-nowrap transform -translate-x-1/2"
                                         style="left: {{ $timelineEvent['percentageFromStart'] }}%;">
                                        {{ $timelineEvent['dueDate']->format('d.m') }}
                                    </div>
                                </div>

                                <!-- Duration Info -->
                                <div class="w-20 flex-shrink-0 text-xs text-gray-500 dark:text-gray-400 text-right ml-4">
                                    @if($event->duration_minutes)
                                        @php
                                            $hours = floor($event->duration_minutes / 60);
                                            $minutes = $event->duration_minutes % 60;
                                        @endphp
                                        @if($hours > 0)
                                            {{ $hours }}h {{ $minutes }}m
                                        @else
                                            {{ $minutes }}min
                                        @endif
                                    @else
                                        -
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Legend -->
            <div class="bg-gray-50 dark:bg-gray-800 px-4 py-3 border-t border-gray-200 dark:border-gray-700">
                <div class="flex flex-wrap items-center gap-6 text-xs text-gray-600 dark:text-gray-400">
                    <div class="flex items-center space-x-2">
                        <div class="w-4 h-2 bg-red-600 dark:bg-red-500 rounded shadow-sm"></div>
                        <span>Pflicht-Events</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <div class="w-4 h-2 bg-blue-600 dark:bg-blue-500 rounded shadow-sm"></div>
                        <span>Optionale Events</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <div class="w-8 h-3 bg-red-200 border-2 border-dashed border-red-300 dark:bg-red-800 dark:border-red-600 rounded opacity-60"></div>
                        <span>Durchführungsfenster</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <div class="w-0.5 h-4 bg-gray-800 dark:bg-white shadow-sm"></div>
                        <span>Fälligkeitsdatum</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <div class="w-px h-4 bg-gray-200 dark:bg-gray-600"></div>
                        <span>Zeitraster</span>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="text-center py-12 bg-white dark:bg-gray-900 rounded-lg border border-gray-200 dark:border-gray-700">
            <div class="text-gray-400 dark:text-gray-500">
                <svg class="mx-auto h-12 w-12" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3a2 2 0 012-2h6l2 2h6a2 2 0 012 2v4m-6 12l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2M3 7v10a2 2 0 002 2h42a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2z" />
                </svg>
            </div>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">Keine Events verfügbar</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Diesem Überwachungszyklus sind noch keine Events zugeordnet, um ein Gantt-Chart zu erstellen.</p>
        </div>
    @endif
</div>