<x-filament-panels::page>
    @php
        $data = $this->getViewData();
    @endphp

    {{-- Statistics Cards --}}
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-bottom: 1.5rem;">
        {{-- Total Assignments --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <div class="flex items-center gap-4">
                <div class="flex-shrink-0 p-3 rounded-lg bg-gray-100 dark:bg-gray-800">
                    <svg class="text-gray-600 dark:text-gray-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.trainee_dashboard.total_assignments') }}</p>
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
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.trainee_dashboard.active') }}</p>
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
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.trainee_dashboard.completed') }}</p>
                    <p class="text-2xl font-bold text-green-600 dark:text-green-400">{{ $data['completedAssignments'] }}</p>
                </div>
            </div>
        </div>

        {{-- Overall Progress --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <div class="flex items-center gap-4">
                <div class="flex-shrink-0 p-3 rounded-lg bg-blue-100 dark:bg-blue-900/30">
                    <svg class="text-blue-600 dark:text-blue-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.trainee_dashboard.overall_progress') }}</p>
                    <p class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $data['overallProgress'] }}%</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Exam Eligibility Section --}}
    @if($data['examEligibility']->isNotEmpty())
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1rem; margin-bottom: 1.5rem;">
            <div class="mb-3">
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ __('railsky.pages.trainee_dashboard.exam_eligibility') }}</h2>
            </div>

            <div class="space-y-3">
                @foreach($data['examEligibility'] as $examData)
                    <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-3">
                        {{-- Header Row --}}
                        <div class="flex items-center justify-between gap-4 flex-wrap">
                            <div class="flex items-center gap-3">
                                <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $examData['examType']->name }}</span>
                                @if($examData['nextSequence'])
                                    <span class="text-xs text-gray-500 dark:text-gray-400">→ {{ $examData['nextSequence']->name }}</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-2">
                                @if($examData['hasPendingRegistration'])
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                                        {{ __('railsky.pages.trainee_dashboard.registration_pending') }}
                                    </span>
                                @elseif($examData['eligibility'] && $examData['eligibility']['eligible'])
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400">
                                        {{ __('railsky.pages.trainee_dashboard.eligible') }}
                                    </span>
                                    <a href="{{ route('filament.admin.resources.exam-registrations.create', ['exam_type_id' => $examData['examType']->id]) }}"
                                       class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-primary-600 text-white hover:bg-primary-700">
                                        {{ __('railsky.pages.trainee_dashboard.register') }}
                                    </a>
                                @elseif($examData['nextSequence'])
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400">
                                        {{ __('railsky.pages.trainee_dashboard.not_eligible') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400">
                                        {{ __('railsky.pages.trainee_dashboard.no_exam') }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Criteria (compact) --}}
                        @if($examData['nextSequence'] && $examData['eligibility'])
                            @php
                                $allCriteria = array_merge(
                                    array_map(fn($c) => ['data' => $c, 'met' => true], $examData['eligibility']['met_criteria']),
                                    array_map(fn($c) => ['data' => $c, 'met' => false], $examData['eligibility']['missing_criteria'])
                                );
                            @endphp

                            @if(count($allCriteria) > 0)
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach($allCriteria as $criterionWrapper)
                                        @php
                                            $criterionData = $criterionWrapper['data'];
                                            $isMet = $criterionWrapper['met'];

                                            if (isset($criterionData['type']) && $criterionData['type'] === 'prerequisite_sequence') {
                                                $criterionName = $criterionData['sequence']->name ?? __('railsky.labels.prerequisite_exam');
                                                $actual = 0;
                                                $required = 1;
                                            } else {
                                                $criterion = $criterionData['criterion'];
                                                $criterionName = match($criterion->criterion_type) {
                                                    'training_content' => $criterion->trainingContentType?->name ?? __('railsky.labels.content'),
                                                    'training_route' => $criterion->trainingRoute?->name ?? __('railsky.labels.route'),
                                                    'training_location' => $criterion->trainingLocation?->name ?? __('railsky.labels.location'),
                                                    'previous_exam' => $criterion->prerequisiteExamType?->name ?? __('railsky.labels.exam'),
                                                    default => __('railsky.labels.criterion'),
                                                };
                                                $actual = $isMet ? $criterionData['actual_completions'] : $criterionData['actual'];
                                                $required = $isMet ? $criterion->minimum_completions : $criterionData['required'];
                                            }
                                            $percentage = $required > 0 ? min(100, round(($actual / $required) * 100)) : 100;
                                        @endphp

                                        <div class="inline-flex items-center gap-1.5 px-2 py-1 rounded text-xs {{ $isMet ? 'bg-green-50 dark:bg-green-900/20' : 'bg-red-50 dark:bg-red-900/20' }}">
                                            <div class="w-1.5 h-1.5 rounded-full {{ $isMet ? 'bg-green-500' : 'bg-red-500' }}"></div>
                                            <span class="text-gray-700 dark:text-gray-300">{{ $criterionName }}</span>
                                            <span class="{{ $isMet ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }} font-medium">{{ $actual }}/{{ $required }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        @elseif($examData['hasPendingRegistration'])
                            <p class="mt-2 text-xs text-blue-600 dark:text-blue-400">Status: {{ ucfirst($examData['pendingRegistration']->status) }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Training Assignments Table --}}
    <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
        <div class="mb-4">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white">{{ __('railsky.pages.trainee_dashboard.my_assignments') }}</h2>
            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">{{ __('railsky.pages.trainee_dashboard.assignments_description') }}</p>
        </div>
        {{ $this->table }}
    </div>
</x-filament-panels::page>
