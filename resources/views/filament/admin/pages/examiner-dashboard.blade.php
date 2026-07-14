<x-filament-panels::page>
    @php
        $viewData = $this->getViewData();
        $upcomingSessions = $viewData['upcomingSessions'];
        $pendingApprovals = $viewData['pendingApprovals'];
        $completedSessions = $viewData['completedSessions'];
    @endphp

    <div class="space-y-6">
        {{-- Pending Approvals --}}
        @if($pendingApprovals->isNotEmpty())
            <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-6">
                <h2 class="text-xl font-semibold mb-4 text-yellow-800 dark:text-yellow-200">
                    {{ __('railsky.pages.examiner_dashboard.pending_approvals', ['count' => $pendingApprovals->count()]) }}
                </h2>

                <div class="space-y-3">
                    @foreach($pendingApprovals as $approval)
                        @php
                            $assessment = $approval->examAssessment;
                            $session = $assessment->examSession;
                            $candidate = $session->examRegistration->employee;
                        @endphp

                        <div class="bg-white dark:bg-gray-800 rounded-lg p-4 shadow">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <h3 class="font-semibold">
                                        {{ $candidate->first_name }} {{ $candidate->last_name }}
                                    </h3>
                                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                                        {{ $session->examRegistration->examType->name }}
                                        - {{ $session->scheduled_date->format('d.m.Y') }}
                                    </p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">
                                        {{ __('railsky.pages.examiner_dashboard.result_label') }} <span class="font-medium
                                            @if($assessment->result === 'passed') text-green-600
                                            @elseif($assessment->result === 'failed') text-red-600
                                            @else text-gray-600
                                            @endif">
                                            {{ ucfirst($assessment->result) }}
                                        </span>
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-500 mt-1">
                                        {{ __('railsky.pages.examiner_dashboard.approval_order_label') }} {{ $approval->approval_order }}
                                        ({{ ucfirst($approval->approver_type) }})
                                    </p>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <a href="{{ route('filament.admin.resources.exam-assessments.view', $assessment) }}"
                                       class="inline-flex items-center px-3 py-2 text-xs font-medium rounded-md bg-primary-600 text-white hover:bg-primary-700">
                                        {{ __('railsky.pages.examiner_dashboard.review_and_approve') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Upcoming Exam Sessions --}}
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <h2 class="text-xl font-semibold mb-4">{{ __('railsky.pages.examiner_dashboard.upcoming_exam_sessions') }}</h2>

            @if($upcomingSessions->isEmpty())
                <p class="text-gray-500">{{ __('railsky.pages.examiner_dashboard.no_upcoming_sessions') }}</p>
            @else
                <div class="space-y-4">
                    @foreach($upcomingSessions as $session)
                        @php
                            $candidate = $session->examRegistration->employee;
                            $myRole = $session->examiners->where('examiner_employee_id', auth()->user()->employee->id)->first()?->role;
                        @endphp

                        <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <div class="flex items-center gap-3">
                                        <h3 class="font-semibold">
                                            {{ $candidate->first_name }} {{ $candidate->last_name }}
                                        </h3>
                                        <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full
                                            @if($myRole === 'lead') bg-purple-100 text-purple-800
                                            @else bg-blue-100 text-blue-800
                                            @endif">
                                            {{ $myRole ? ucfirst($myRole) : __('railsky.pages.examiner_dashboard.examiner_role_default') }}
                                        </span>
                                    </div>

                                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                                        {{ $session->examRegistration->examType->name }}
                                        - {{ $session->examRegistration->examTypeSequence->name }}
                                    </p>

                                    <div class="flex items-center gap-4 mt-2 text-sm text-gray-600 dark:text-gray-400">
                                        <span>
                                            <svg class="inline w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                            </svg>
                                            {{ $session->scheduled_date->format('d.m.Y H:i') }}
                                        </span>

                                        @if($session->location)
                                            <span>
                                                <svg class="inline w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                </svg>
                                                {{ $session->location }}
                                            </span>
                                        @endif
                                    </div>

                                    @if($session->hasConflicts())
                                        <div class="mt-2 px-2 py-1 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded text-xs text-red-800 dark:text-red-200">
                                            {{ __('railsky.pages.examiner_dashboard.conflict_of_interest') }}
                                        </div>
                                    @endif

                                    @if($session->examiners->count() > 1)
                                        <div class="mt-3">
                                            <p class="text-xs font-medium mb-1">{{ __('railsky.pages.examiner_dashboard.other_examiners_label') }}</p>
                                            <div class="flex flex-wrap gap-2">
                                                @foreach($session->examiners->where('examiner_employee_id', '!=', auth()->user()->employee->id) as $examiner)
                                                    <span class="inline-flex items-center px-2 py-1 text-xs bg-gray-100 dark:bg-gray-700 rounded">
                                                        {{ $examiner->examiner->first_name }} {{ $examiner->examiner->last_name }}
                                                        ({{ ucfirst($examiner->role) }})
                                                    </span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <div class="flex flex-col gap-2">
                                    <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full
                                        @if($session->status === 'scheduled') bg-blue-100 text-blue-800
                                        @elseif($session->status === 'in_progress') bg-green-100 text-green-800
                                        @else bg-gray-100 text-gray-800
                                        @endif">
                                        {{ ucfirst($session->status) }}
                                    </span>

                                    @if($myRole === 'lead' && $session->status === 'in_progress' && !$session->assessment)
                                        <a href="{{ route('filament.admin.resources.exam-assessments.create', ['session_id' => $session->id]) }}"
                                           class="inline-flex items-center px-3 py-2 text-xs font-medium rounded-md bg-primary-600 text-white hover:bg-primary-700">
                                            {{ __('railsky.pages.examiner_dashboard.create_assessment') }}
                                        </a>
                                    @endif

                                    <a href="{{ route('filament.admin.resources.exam-sessions.view', $session) }}"
                                       class="inline-flex items-center px-3 py-2 text-xs font-medium rounded-md border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700">
                                        {{ __('railsky.pages.examiner_dashboard.view_details') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Completed Sessions --}}
        @if($completedSessions->isNotEmpty())
            <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
                <h2 class="text-xl font-semibold mb-4">{{ __('railsky.pages.examiner_dashboard.recently_completed_sessions') }}</h2>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead>
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('railsky.pages.examiner_dashboard.candidate_column') }}</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('railsky.pages.examiner_dashboard.exam_type_column') }}</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('railsky.pages.examiner_dashboard.date_column') }}</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('railsky.pages.examiner_dashboard.result_column') }}</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('railsky.pages.examiner_dashboard.status_column') }}</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('railsky.pages.examiner_dashboard.actions_column') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($completedSessions as $session)
                                @php
                                    $candidate = $session->examRegistration->employee;
                                    $assessment = $session->assessment;
                                @endphp
                                <tr>
                                    <td class="px-4 py-3 text-sm">
                                        {{ $candidate->first_name }} {{ $candidate->last_name }}
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        {{ $session->examRegistration->examType->name }}
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        {{ $session->scheduled_date->format('d.m.Y') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($assessment)
                                            <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full
                                                @if($assessment->result === 'passed') bg-green-100 text-green-800
                                                @elseif($assessment->result === 'failed') bg-red-100 text-red-800
                                                @else bg-gray-100 text-gray-800
                                                @endif">
                                                {{ ucfirst($assessment->result) }}
                                            </span>
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($assessment)
                                            <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full
                                                @if($assessment->status === 'approved') bg-green-100 text-green-800
                                                @else bg-gray-100 text-gray-800
                                                @endif">
                                                {{ ucfirst($assessment->status) }}
                                            </span>
                                        @else
                                            <span class="text-gray-400">{{ __('railsky.pages.examiner_dashboard.no_assessment') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        @if($assessment)
                                            <a href="{{ route('filament.admin.resources.exam-assessments.view', $assessment) }}"
                                               class="text-primary-600 hover:underline">
                                                {{ __('railsky.pages.examiner_dashboard.view_assessment') }}
                                            </a>
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
