<x-filament-panels::page>
    @php
        $data = $this->getViewData();
    @endphp

    {{-- Statistics Cards --}}
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-bottom: 1.5rem;">
        {{-- Pending Confirmations --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <div class="flex items-center gap-4">
                <div class="flex-shrink-0 p-3 rounded-lg bg-yellow-100 dark:bg-yellow-900/30">
                    <svg class="text-yellow-600 dark:text-yellow-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.trainer_dashboard.pending_confirmations') }}</p>
                    <p class="text-2xl font-bold text-yellow-600 dark:text-yellow-400">{{ $data['pendingTotal'] }}</p>
                </div>
            </div>
        </div>

        {{-- Pending Content --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <div class="flex items-center gap-4">
                <div class="flex-shrink-0 p-3 rounded-lg bg-blue-100 dark:bg-blue-900/30">
                    <svg class="text-blue-600 dark:text-blue-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.trainer_dashboard.pending_content') }}</p>
                    <p class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $data['pendingContent'] }}</p>
                </div>
            </div>
        </div>

        {{-- Pending Route/Location --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <div class="flex items-center gap-4">
                <div class="flex-shrink-0 p-3 rounded-lg bg-purple-100 dark:bg-purple-900/30">
                    <svg class="text-purple-600 dark:text-purple-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"></path>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.trainer_dashboard.pending_routes') }}</p>
                    <p class="text-2xl font-bold text-purple-600 dark:text-purple-400">{{ $data['pendingRoute'] }}</p>
                </div>
            </div>
        </div>

        {{-- Confirmed Today --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <div class="flex items-center gap-4">
                <div class="flex-shrink-0 p-3 rounded-lg bg-green-100 dark:bg-green-900/30">
                    <svg class="text-green-600 dark:text-green-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.trainer_dashboard.confirmed_today') }}</p>
                    <p class="text-2xl font-bold text-green-600 dark:text-green-400">{{ $data['confirmedToday'] }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Pending Learning Records Table --}}
    <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
        <div class="mb-4">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white">{{ __('railsky.pages.trainer_dashboard.pending_records') }}</h2>
            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">{{ __('railsky.pages.trainer_dashboard.pending_records_description') }}</p>
        </div>
        {{ $this->table }}
    </div>
</x-filament-panels::page>
