<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Gantt Chart Timeline
        </x-slot>

        @if($timelineEvents->count() > 0)
            <!-- Timeline Header with Scale -->
            <div class="bg-gradient-to-r from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-900 p-4 rounded-lg mb-4">
                <div class="flex justify-between items-center mb-2">
                    <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                        Zeitraum: {{ $startDate->format('d.m.Y') }} - {{ $endDate->format('d.m.Y') }} ({{ $totalDays }} Tage)
                    </h4>
                    <div class="text-xs text-gray-500 dark:text-gray-400">
                        {{ $timelineEvents->count() }} Events
                    </div>
                </div>

                <!-- Time Scale -->
                <div class="relative">
                    <div class="flex justify-between text-xs text-gray-600 dark:text-gray-400 mb-2">
                        @for($i = 0; $i <= $segments; $i++)
                            @php
                                if ($segmentType === 'week') {
                                    $segmentDate = $startDate->copy()->addWeeks($i);
                                } elseif ($segmentType === 'month') {
                                    $segmentDate = $startDate->copy()->addMonths($i);
                                } else {
                                    $segmentDate = $startDate->copy()->addMonths($i * 3);
                                }
                            @endphp
                            @if($segmentDate->lte($endDate))
                                <div class="text-center">
                                    @if($segmentType === 'week')
                                        @if($i == 0)
                                            {{ $segmentDate->format('d.m') }}
                                        @else
                                            W{{ $i }}
                                        @endif
                                    @elseif($segmentType === 'month')
                                        {{ $segmentDate->format('M y') }}
                                    @else
                                        Q{{ ceil(($i * 3 + 1) / 3) }}
                                    @endif
                                </div>
                            @endif
                        @endfor
                    </div>

                    <!-- Scale Bar -->
                    <div class="relative h-3 bg-white dark:bg-gray-700 rounded-full shadow-inner">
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
                            <div class="absolute top-0 h-3 w-0.5 bg-gray-300 dark:bg-gray-600"
                                 style="left: {{ $percent }}%"></div>
                        @endfor
                    </div>
                </div>
            </div>

            <!-- Events Timeline -->
            <div class="space-y-3">
                @foreach($timelineEvents as $timelineEvent)
                    @php
                        $event = $timelineEvent['event'];
                        $isPriority = $event->is_mandatory;
                        $barColor = $isPriority ? 'bg-red-500' : 'bg-blue-500';
                        $windowColor = $isPriority ? 'bg-red-100 border-red-300 dark:bg-red-900/30 dark:border-red-600' : 'bg-blue-100 border-blue-300 dark:bg-blue-900/30 dark:border-blue-600';
                    @endphp

                    <div class="group relative bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg p-4 hover:shadow-md transition-shadow">
                        <!-- Event Header -->
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center space-x-3">
                                <div class="flex-shrink-0">
                                    <div class="w-3 h-3 {{ $barColor }} rounded-full"></div>
                                </div>
                                <div>
                                    <h5 class="font-medium text-gray-900 dark:text-gray-100">{{ $event->name }}</h5>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        {{ $event->eventType->name ?? 'N/A' }}
                                        @if($event->is_mandatory)
                                            <span class="ml-2 inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-800/30 dark:text-red-400">
                                                Pflicht
                                            </span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="text-right text-sm">
                                <div class="font-medium text-gray-900 dark:text-gray-100">
                                    {{ $timelineEvent['dueDate']->format('d.m.Y') }}
                                </div>
                                @if($event->duration_minutes)
                                    <div class="text-gray-500 dark:text-gray-400">
                                        {{ floor($event->duration_minutes / 60) }}h {{ $event->duration_minutes % 60 }}min
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Gantt Bar -->
                        <div class="relative">
                            <!-- Background track -->
                            <div class="h-8 bg-gray-100 dark:bg-gray-700 rounded-lg relative overflow-hidden">

                                <!-- Time Window (Flexible period) -->
                                @if($timelineEvent['windowWidth'] > 0)
                                    <div class="absolute top-0 h-8 {{ $windowColor }} border-2 border-dashed rounded-lg opacity-60 flex items-center justify-center"
                                         style="left: {{ $timelineEvent['windowStartPercent'] }}%; width: {{ $timelineEvent['windowWidth'] }}%;"
                                         title="Durchführungsfenster: {{ $timelineEvent['windowStart']->format('d.m.Y') }} - {{ $timelineEvent['windowEnd']->format('d.m.Y') }}">
                                        <span class="text-xs font-medium opacity-75">Zeitfenster</span>
                                    </div>
                                @endif

                                <!-- Task Bar -->
                                @php
                                    $taskWidth = max($event->duration_minutes ? 0.5 : 0.3, 0.3);
                                    $taskStart = max($timelineEvent['percentageFromStart'] - ($taskWidth / 2), 0);
                                @endphp
                                <div class="absolute top-1 h-6 {{ $barColor }} rounded shadow-lg flex items-center justify-center group-hover:shadow-xl transition-shadow"
                                     style="left: {{ $taskStart }}%; width: {{ $taskWidth }}%;"
                                     title="{{ $event->name }}: {{ $timelineEvent['dueDate']->format('d.m.Y') }}">
                                    <span class="text-xs font-medium text-white opacity-90">•</span>
                                </div>

                                <!-- Due Date Marker -->
                                <div class="absolute top-0 h-8 w-1 bg-gray-900 dark:bg-gray-100 shadow-lg rounded-full opacity-80"
                                     style="left: {{ $timelineEvent['percentageFromStart'] }}%;"
                                     title="Fälligkeitsdatum: {{ $timelineEvent['dueDate']->format('d.m.Y') }}">
                                </div>

                                <!-- Progress indicator -->
                                <div class="absolute -bottom-1 text-xs font-medium text-gray-600 dark:text-gray-400 transform -translate-x-1/2"
                                     style="left: {{ $timelineEvent['percentageFromStart'] }}%;">
                                    {{ $timelineEvent['dueDate']->format('d.m') }}
                                </div>
                            </div>

                            <!-- Event Description -->
                            @if($event->description)
                                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400 truncate">
                                    {{ $event->description }}
                                </p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Legend -->
            <div class="mt-6 p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg">
                <h6 class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-3">Legende</h6>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-xs">
                    <div class="flex items-center space-x-2">
                        <div class="w-4 h-3 bg-red-500 rounded"></div>
                        <span class="text-gray-700 dark:text-gray-300">Pflicht-Events</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <div class="w-4 h-3 bg-blue-500 rounded"></div>
                        <span class="text-gray-700 dark:text-gray-300">Optionale Events</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <div class="w-6 h-4 bg-blue-100 border-2 border-dashed border-blue-300 dark:bg-blue-900/30 dark:border-blue-600 rounded opacity-60"></div>
                        <span class="text-gray-700 dark:text-gray-300">Zeitfenster</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <div class="w-1 h-4 bg-gray-900 dark:bg-gray-100 rounded-full"></div>
                        <span class="text-gray-700 dark:text-gray-300">Fälligkeitsdatum</span>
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
                <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2">Keine Events verfügbar</h3>
                <p class="text-gray-500 dark:text-gray-400">Diesem Überwachungszyklus sind noch keine Events zugeordnet.</p>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>