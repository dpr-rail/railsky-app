<x-filament-panels::page>
    @php
        $data = $this->getViewData();
    @endphp

    {{-- Statistics Cards - Row 1 --}}
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 1rem;">
        {{-- Total Assignments --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <div class="flex items-center gap-4">
                <div class="flex-shrink-0 p-3 rounded-lg bg-gray-100 dark:bg-gray-800">
                    <svg class="text-gray-600 dark:text-gray-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.training_manager_dashboard.total_assignments') }}</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $data['totalAssignments'] }}</p>
                </div>
            </div>
        </div>

        {{-- Active --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <div class="flex items-center gap-4">
                <div class="flex-shrink-0 p-3 rounded-lg bg-yellow-100 dark:bg-yellow-900/30">
                    <svg class="text-yellow-600 dark:text-yellow-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.training_manager_dashboard.active_assignments') }}</p>
                    <p class="text-2xl font-bold text-yellow-600 dark:text-yellow-400">{{ $data['activeAssignments'] }}</p>
                </div>
            </div>
        </div>

        {{-- Completed --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <div class="flex items-center gap-4">
                <div class="flex-shrink-0 p-3 rounded-lg bg-green-100 dark:bg-green-900/30">
                    <svg class="text-green-600 dark:text-green-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.training_manager_dashboard.completed_assignments') }}</p>
                    <p class="text-2xl font-bold text-green-600 dark:text-green-400">{{ $data['completedAssignments'] }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Statistics Cards - Row 2 --}}
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 1.5rem;">
        {{-- Average Progress --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <div class="flex items-center gap-4">
                <div class="flex-shrink-0 p-3 rounded-lg bg-blue-100 dark:bg-blue-900/30">
                    <svg class="text-blue-600 dark:text-blue-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.training_manager_dashboard.overall_progress') }}</p>
                    <p class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $data['overallProgress'] }}%</p>
                </div>
            </div>
        </div>

        {{-- Behind Schedule --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <div class="flex items-center gap-4">
                <div class="flex-shrink-0 p-3 rounded-lg bg-orange-100 dark:bg-orange-900/30">
                    <svg class="text-orange-600 dark:text-orange-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.training_manager_dashboard.behind_schedule') }}</p>
                    <p class="text-2xl font-bold text-orange-600 dark:text-orange-400">{{ $data['behindScheduleCount'] }}</p>
                </div>
            </div>
        </div>

        {{-- Bad Results Flagged --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <div class="flex items-center gap-4">
                <div class="flex-shrink-0 p-3 rounded-lg bg-red-100 dark:bg-red-900/30">
                    <svg class="text-red-600 dark:text-red-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.training_manager_dashboard.bad_results') }}</p>
                    <p class="text-2xl font-bold text-red-600 dark:text-red-400">{{ $data['badResultsCount'] }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Training Assignments Table --}}
    <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
        <div class="mb-4">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white">{{ __('railsky.pages.training_manager_dashboard.assignments_overview') }}</h2>
            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">{{ __('railsky.pages.training_manager_dashboard.assignments_overview_description') }}</p>
        </div>
        {{ $this->table }}
    </div>
</x-filament-panels::page>
