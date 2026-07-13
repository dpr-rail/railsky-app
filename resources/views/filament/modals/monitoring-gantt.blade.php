@php
    if ($events->count() > 0) {
        $startDate = $events->min(function($e) { return $e['windowStart']; });
        $endDate = $events->max(function($e) { return $e['windowEnd']; });
        $totalDays = $startDate->diffInDays($endDate) ?: 1;

        $timelineEvents = $events->map(function($event) use ($startDate, $totalDays) {
            $percentageFromStart = $totalDays > 0 ? ($startDate->diffInDays($event['dueDate']) / $totalDays * 100) : 50;
            $windowStartPercent = $totalDays > 0 ? ($startDate->diffInDays($event['windowStart']) / $totalDays * 100) : 0;
            $windowWidth = $totalDays > 0 ? max(($event['windowStart']->diffInDays($event['windowEnd']) / $totalDays * 100), 5) : 10;

            return [
                'event' => $event['event'],
                'dueDate' => $event['dueDate'],
                'percentageFromStart' => max(0, min(100, $percentageFromStart)),
                'windowStart' => $event['windowStart'],
                'windowEnd' => $event['windowEnd'],
                'windowStartPercent' => max(0, min(100, $windowStartPercent)),
                'windowWidth' => max(2, min(100, $windowWidth)),
            ];
        });

        $segments = min(6, ceil($totalDays / 30));
    }
@endphp

@if($events->count() > 0)
    <!-- Timeline Header with Scale -->
    <div class="bg-gradient-to-r from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-900 p-4 rounded-lg mb-4">
        <div class="flex justify-between items-center mb-2">
            <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                {{ __('railsky.modals.gantt.period_label', ['start' => $startDate->format('d.m.Y'), 'end' => $endDate->format('d.m.Y'), 'days' => $totalDays]) }}
            </h4>
            <div class="text-xs text-gray-500 dark:text-gray-400">
                {{ $events->count() }} {{ __('railsky.modals.gantt.events_suffix') }}
            </div>
        </div>

        <!-- Time Scale -->
        <div style="position: relative;">
            <div style="display: flex; justify-content: space-between; font-size: 12px; color: #6b7280; margin-bottom: 8px;">
                @for($i = 0; $i <= $segments; $i++)
                    @php
                        $segmentDate = $startDate->copy()->addDays($i * ($totalDays / $segments));
                    @endphp
                    @if($segmentDate->lte($endDate))
                        <div style="text-align: center;">
                            {{ $segmentDate->format('d.m') }}
                        </div>
                    @endif
                @endfor
            </div>

            <!-- Scale Bar -->
            <div style="position: relative; height: 12px; background: white; border-radius: 6px; box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);">
                @for($i = 0; $i <= $segments; $i++)
                    @php
                        $percent = ($i / $segments) * 100;
                    @endphp
                    <div style="position: absolute; top: 0; height: 12px; width: 2px; background: #d1d5db; left: {{ $percent }}%;"></div>
                @endfor
            </div>
        </div>
    </div>

    <!-- Events Timeline -->
    <div class="space-y-3 max-h-96 overflow-y-auto">
        @foreach($timelineEvents as $timelineEvent)
            @php
                $event = $timelineEvent['event'];
                $statusColor = match($event->status) {
                    'completed' => 'bg-green-500',
                    'in_progress' => 'bg-yellow-500',
                    'scheduled' => 'bg-orange-500',
                    'allocated' => 'bg-blue-500',
                    'cancelled' => 'bg-red-500',
                    default => 'bg-gray-500'
                };
                $windowColor = 'bg-blue-100 border-blue-300 dark:bg-blue-900/30 dark:border-blue-600';
            @endphp

            @php
                $isExecuted = !empty($event->executed_at);
                $isPlanned = !empty($event->planned_date) && empty($event->executed_at);

                if ($isExecuted) {
                    $rowStyle = 'background-color: rgba(34, 197, 94, 0.1); border-color: rgba(34, 197, 94, 0.3);';
                } elseif ($isPlanned) {
                    $rowStyle = 'background-color: rgba(249, 115, 22, 0.1); border-color: rgba(249, 115, 22, 0.3);';
                } else {
                    $rowStyle = 'background-color: white; border-color: #e5e7eb;';
                }
            @endphp
            <div class="group relative border rounded-lg p-4 hover:shadow-md transition-shadow" style="{{ $rowStyle }}">
                <!-- Event Header -->
                <div class="flex items-center mb-3">
                    <div class="flex items-center space-x-3">
                        <div class="flex-shrink-0">
                            <div class="w-3 h-3 {{ $statusColor }} rounded-full"></div>
                        </div>
                        <div>
                            <h5 class="font-medium text-gray-900 dark:text-gray-100">{{ $event->name }}</h5>
                        </div>
                    </div>
                </div>

                <!-- Gantt Bar -->
                <div style="position: relative;">
                    <!-- Background track -->
                    <div style="height: 32px; background: #f3f4f6; border-radius: 8px; position: relative; overflow: hidden;">

                        <!-- Time Window (Flexible period) -->
                        @if($timelineEvent['windowWidth'] > 0)
                            <div style="position: absolute; top: 0; height: 32px; background: rgba(59, 130, 246, 0.2); border: 2px dashed #3b82f6; border-radius: 8px; opacity: 0.6; display: flex; align-items: center; justify-content: center; left: {{ $timelineEvent['windowStartPercent'] }}%; width: {{ $timelineEvent['windowWidth'] }}%;"
                                 title="{{ __('railsky.modals.gantt.window_title', ['start' => $timelineEvent['windowStart']->format('d.m.Y'), 'end' => $timelineEvent['windowEnd']->format('d.m.Y')]) }}">
                                <span style="font-size: 10px; font-weight: 500; opacity: 0.8;">{{ __('railsky.modals.gantt.window_label') }}</span>
                            </div>
                        @endif

                        <!-- Status Points -->
                        @php
                            // Nur anzeigen wenn planned_date oder executed_at gesetzt sind
                            $hasPlannedDate = !empty($event->planned_date);
                            $hasExecutedAt = !empty($event->executed_at);
                        @endphp

                        @if($hasPlannedDate)
                            @php
                                $plannedDate = \Carbon\Carbon::parse($event->planned_date);
                                $plannedPercent = $totalDays > 0 ? ($startDate->diffInDays($plannedDate) / $totalDays * 100) : 50;
                                $plannedPercent = max(0, min(100, $plannedPercent));
                            @endphp
                            <!-- Orange dot for planned date -->
                            <div style="position: absolute; top: 8px; width: 12px; height: 12px; background: #f97316; border: 2px solid white; border-radius: 50%; box-shadow: 0 2px 4px rgba(0,0,0,0.2); left: {{ $plannedPercent }}%; transform: translateX(-50%);"
                                 title="{{ __('railsky.modals.gantt.planned_title', ['date' => $plannedDate->format('d.m.Y')]) }}">
                            </div>
                        @endif

                        @if($hasExecutedAt)
                            @php
                                $executedDate = \Carbon\Carbon::parse($event->executed_at);
                                $executedPercent = $totalDays > 0 ? ($startDate->diffInDays($executedDate) / $totalDays * 100) : 50;
                                $executedPercent = max(0, min(100, $executedPercent));
                            @endphp
                            <!-- Green dot for executed date -->
                            <div style="position: absolute; top: 8px; width: 12px; height: 12px; background: #10b981; border: 2px solid white; border-radius: 50%; box-shadow: 0 2px 4px rgba(0,0,0,0.2); left: {{ $executedPercent }}%; transform: translateX(-50%);"
                                 title="{{ __('railsky.modals.gantt.executed_title', ['date' => $executedDate->format('d.m.Y')]) }}">
                            </div>
                        @endif

                        <!-- Due Date Marker -->
                        <div style="position: absolute; top: 0; height: 32px; width: 4px; background: #1f2937; border-radius: 2px; opacity: 0.8; left: {{ $timelineEvent['percentageFromStart'] }}%;"
                             title="{{ __('railsky.modals.gantt.due_date_title', ['date' => $timelineEvent['dueDate']->format('d.m.Y')]) }}">
                        </div>

                        <!-- Progress indicator -->
                        <div style="position: absolute; bottom: -6px; font-size: 10px; font-weight: 500; color: #6b7280; transform: translateX(-50%); left: {{ $timelineEvent['percentageFromStart'] }}%;">
                            {{ $timelineEvent['dueDate']->format('d.m') }}
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Legend -->
    <div class="mt-6 p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg">
        <h6 class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-3">{{ __('railsky.modals.gantt.legend_heading') }}</h6>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-4 text-xs">
            <div class="flex items-center space-x-2">
                <div style="width: 12px; height: 12px; background: #10b981; border: 2px solid white; border-radius: 50%;"></div>
                <span class="text-gray-700 dark:text-gray-300">{{ __('railsky.modals.gantt.legend_executed') }}</span>
            </div>
            <div class="flex items-center space-x-2">
                <div style="width: 12px; height: 12px; background: #f97316; border: 2px solid white; border-radius: 50%;"></div>
                <span class="text-gray-700 dark:text-gray-300">{{ __('railsky.modals.gantt.legend_planned') }}</span>
            </div>
            <div class="flex items-center space-x-2">
                <div class="w-6 h-4 bg-blue-100 border-2 border-dashed border-blue-300 dark:bg-blue-900/30 dark:border-blue-600 rounded opacity-60"></div>
                <span class="text-gray-700 dark:text-gray-300">{{ __('railsky.modals.gantt.window_label') }}</span>
            </div>
            <div class="flex items-center space-x-2">
                <div class="w-1 h-4 bg-gray-900 dark:bg-gray-100 rounded-full"></div>
                <span class="text-gray-700 dark:text-gray-300">{{ __('railsky.modals.gantt.legend_due_date') }}</span>
            </div>
        </div>
    </div>
@else
    <div class="text-center py-12">
        <div class="text-gray-400 dark:text-gray-500">
            <svg class="mx-auto h-16 w-16 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
        </div>
        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2">{{ __('railsky.modals.gantt.no_events') }}</h3>
        <p class="text-gray-500 dark:text-gray-400">{{ __('railsky.modals.gantt.no_events_description') }}</p>
    </div>
@endif