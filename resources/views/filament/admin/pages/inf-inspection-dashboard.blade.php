<x-filament-panels::page>
    @php
        $data = $this->getDashboardData();
        $activeLine = $data['activeLine'];
        $overdueExecutions = $data['overdueExecutions'];
        $upcomingExecutions = $data['upcomingExecutions'];
        $defectsBySeverity = $data['defectsBySeverity'];
    @endphp

    {{-- Active Line Info --}}
    @if($activeLine)
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 0.75rem 1.5rem; margin-bottom: 1.5rem;">
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                {{ __('railsky.infrastructure.labels.active_line') }}:
                <span class="text-gray-900 dark:text-white font-semibold">{{ $activeLine->display_name }}</span>
            </p>
        </div>
    @endif

    {{-- Stats Grid --}}
    <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 1rem; margin-bottom: 1.5rem;">

        {{-- Total Elements --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1rem;">
            <div class="flex items-center gap-3">
                <div style="flex-shrink: 0; padding: 0.75rem; border-radius: 0.5rem; background-color: #eff6ff;">
                    <svg style="width: 20px; height: 20px; color: #3b82f6;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.infrastructure.labels.elements') }}</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $data['totalElements'] }}</p>
                </div>
            </div>
        </div>

        {{-- Due Soon --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1rem;">
            <div class="flex items-center gap-3">
                <div style="flex-shrink: 0; padding: 0.75rem; border-radius: 0.5rem; background-color: #fef9c3;">
                    <svg style="width: 20px; height: 20px; color: #ca8a04;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.inspection.labels.upcoming') }} (30d)</p>
                    <p class="text-2xl font-bold" style="color: #ca8a04;">{{ $data['dueSoon'] }}</p>
                </div>
            </div>
        </div>

        {{-- Overdue --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1rem;">
            <div class="flex items-center gap-3">
                <div style="flex-shrink: 0; padding: 0.75rem; border-radius: 0.5rem; background-color: {{ $data['overdue'] > 0 ? '#fee2e2' : '#f0fdf4' }};">
                    <svg style="width: 20px; height: 20px; color: {{ $data['overdue'] > 0 ? '#dc2626' : '#16a34a' }};" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.inspection.labels.overdue') }}</p>
                    <p class="text-2xl font-bold" style="color: {{ $data['overdue'] > 0 ? '#dc2626' : '#16a34a' }};">{{ $data['overdue'] }}</p>
                </div>
            </div>
        </div>

        {{-- Open Defects --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1rem;">
            <div class="flex items-center gap-3">
                <div style="flex-shrink: 0; padding: 0.75rem; border-radius: 0.5rem; background-color: {{ $data['openDefects'] > 0 ? '#fff7ed' : '#f0fdf4' }};">
                    <svg style="width: 20px; height: 20px; color: {{ $data['openDefects'] > 0 ? '#ea580c' : '#16a34a' }};" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.inspection.resources.defect.plural_label') }}</p>
                    <p class="text-2xl font-bold" style="color: {{ $data['openDefects'] > 0 ? '#ea580c' : '#16a34a' }};">{{ $data['openDefects'] }}</p>
                </div>
            </div>
        </div>

        {{-- Critical Defects --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1rem;">
            <div class="flex items-center gap-3">
                <div style="flex-shrink: 0; padding: 0.75rem; border-radius: 0.5rem; background-color: {{ $data['criticalDefects'] > 0 ? '#fee2e2' : '#f0fdf4' }};">
                    <svg style="width: 20px; height: 20px; color: {{ $data['criticalDefects'] > 0 ? '#dc2626' : '#16a34a' }};" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.inspection.options.severity.critical') }}</p>
                    <p class="text-2xl font-bold" style="color: {{ $data['criticalDefects'] > 0 ? '#dc2626' : '#16a34a' }};">{{ $data['criticalDefects'] }}</p>
                </div>
            </div>
        </div>

    </div>

    {{-- Tables Row --}}
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">

        {{-- Overdue Inspections --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="flex items-center justify-between" style="padding: 1rem 1.5rem; border-bottom: 1px solid #e5e7eb;">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                    ⚠️ {{ __('railsky.inspection.labels.overdue') }}
                </h3>
                @if($overdueExecutions->isNotEmpty())
                    <span style="display: inline-flex; align-items: center; padding: 0.125rem 0.625rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 500; background-color: #fee2e2; color: #991b1b;">
                        {{ $overdueExecutions->count() }}
                    </span>
                @endif
            </div>
            <div>
                @forelse($overdueExecutions as $execution)
                    <div style="padding: 0.75rem 1.5rem; border-bottom: 1px solid #f3f4f6;">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">
                                    {{ $execution->element->display_name ?? '—' }}
                                    <span class="text-gray-500 text-xs" style="margin-left: 0.25rem;">({{ $execution->element->elementType->name ?? '—' }})</span>
                                </p>
                                <p class="text-xs text-gray-500 dark:text-gray-400" style="margin-top: 0.125rem;">
                                    {{ $execution->inspectionEvent->name ?? '—' }}
                                </p>
                            </div>
                            <div style="text-align: right; flex-shrink: 0;">
                                <span style="display: inline-flex; align-items: center; padding: 0.125rem 0.5rem; border-radius: 0.25rem; font-size: 0.75rem; font-weight: 500; background-color: #fee2e2; color: #991b1b;">
                                    {{ $execution->planned_date ? $execution->planned_date->format('d.m.Y') : '—' }}
                                </span>
                                @if($execution->days_overdue > 0)
                                    <p class="text-xs" style="color: #dc2626; margin-top: 0.125rem;">+{{ $execution->days_overdue }}d</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div style="padding: 2rem 1.5rem; text-align: center;">
                        <p class="text-sm text-gray-500 dark:text-gray-400">✅ {{ __('railsky.inspection.messages.no_overdue') }}</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Upcoming Inspections --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="flex items-center justify-between" style="padding: 1rem 1.5rem; border-bottom: 1px solid #e5e7eb;">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                    📅 {{ __('railsky.inspection.labels.upcoming') }} (30 {{ __('railsky.labels.days') }})
                </h3>
                @if($upcomingExecutions->isNotEmpty())
                    <span style="display: inline-flex; align-items: center; padding: 0.125rem 0.625rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 500; background-color: #fef9c3; color: #854d0e;">
                        {{ $upcomingExecutions->count() }}
                    </span>
                @endif
            </div>
            <div>
                @forelse($upcomingExecutions as $execution)
                    <div style="padding: 0.75rem 1.5rem; border-bottom: 1px solid #f3f4f6;">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">
                                    {{ $execution->element->display_name ?? '—' }}
                                </p>
                                <p class="text-xs text-gray-500 dark:text-gray-400" style="margin-top: 0.125rem;">
                                    {{ $execution->inspectionEvent->name ?? '—' }}
                                </p>
                            </div>
                            <div style="text-align: right; flex-shrink: 0;">
                                <span style="display: inline-flex; align-items: center; padding: 0.125rem 0.5rem; border-radius: 0.25rem; font-size: 0.75rem; font-weight: 500; background-color: #fef9c3; color: #854d0e;">
                                    {{ $execution->planned_date ? $execution->planned_date->format('d.m.Y') : '—' }}
                                </span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div style="padding: 2rem 1.5rem; text-align: center;">
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('railsky.messages.no_entries') }}</p>
                    </div>
                @endforelse
            </div>
        </div>

    </div>

    {{-- Defects Summary by Severity --}}
    @if($defectsBySeverity->isNotEmpty())
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div style="padding: 1rem 1.5rem; border-bottom: 1px solid #e5e7eb;">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                    🔧 {{ __('railsky.inspection.resources.defect.plural_label') }}
                </h3>
            </div>
            <div style="padding: 1rem 1.5rem; display: flex; gap: 1.5rem;">
                @foreach(['critical' => ['#fee2e2', '#991b1b'], 'major' => ['#fef9c3', '#854d0e'], 'minor' => ['#dbeafe', '#1e40af']] as $severity => $colors)
                    @if(isset($defectsBySeverity[$severity]))
                        <div class="flex items-center gap-2">
                            <span style="display: inline-flex; align-items: center; padding: 0.125rem 0.625rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 500; background-color: {{ $colors[0] }}; color: {{ $colors[1] }};">
                                {{ __("railsky.inspection.options.severity.{$severity}") }}
                            </span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $defectsBySeverity[$severity] }}</span>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

</x-filament-panels::page>
