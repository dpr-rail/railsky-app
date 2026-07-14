<x-filament-panels::page>
    @php
        $viewData = $this->getViewData();
        $pendingRegistrations = $viewData['pendingRegistrations'];
        $upcomingSessions = $viewData['upcomingSessions'];
        $pendingAssessments = $viewData['pendingAssessments'];
        $draftCertificates = $viewData['draftCertificates'];
        $recentCertificates = $viewData['recentCertificates'];
        $statistics = $viewData['statistics'];
    @endphp

    <div class="space-y-6">
        {{-- Statistics Cards --}}
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem;">
            {{-- Pending Registrations --}}
            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
                <div class="flex items-center gap-4">
                    <div class="flex-shrink-0 p-3 rounded-lg bg-yellow-100 dark:bg-yellow-900/30">
                        <svg class="text-yellow-600 dark:text-yellow-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.exam_organization_manager_dashboard.pending_registrations') }}</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $statistics['pending_registrations'] }}</p>
                    </div>
                </div>
            </div>

            {{-- Upcoming Sessions --}}
            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
                <div class="flex items-center gap-4">
                    <div class="flex-shrink-0 p-3 rounded-lg bg-blue-100 dark:bg-blue-900/30">
                        <svg class="text-blue-600 dark:text-blue-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.exam_organization_manager_dashboard.upcoming_sessions') }}</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $statistics['upcoming_sessions'] }}</p>
                    </div>
                </div>
            </div>

            {{-- Pending Assessments --}}
            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
                <div class="flex items-center gap-4">
                    <div class="flex-shrink-0 p-3 rounded-lg bg-orange-100 dark:bg-orange-900/30">
                        <svg class="text-orange-600 dark:text-orange-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.exam_organization_manager_dashboard.pending_assessments') }}</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $statistics['pending_assessments'] }}</p>
                    </div>
                </div>
            </div>

            {{-- Draft Certificates --}}
            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
                <div class="flex items-center gap-4">
                    <div class="flex-shrink-0 p-3 rounded-lg bg-green-100 dark:bg-green-900/30">
                        <svg class="text-green-600 dark:text-green-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.exam_organization_manager_dashboard.draft_certificates') }}</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $statistics['draft_certificates'] }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Pending Registrations Table --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">{{ __('railsky.pages.exam_organization_manager_dashboard.pending_registrations') }}</h2>
                @if($pendingRegistrations->isNotEmpty())
                    <a href="{{ route('filament.admin.resources.exam-registrations.index', ['tableFilters[status][value]' => 'submitted']) }}"
                       class="text-sm text-primary-600 hover:underline">
                        {{ __('railsky.pages.exam_organization_manager_dashboard.view_all') }}
                    </a>
                @endif
            </div>

            @if($pendingRegistrations->isEmpty())
                <p class="text-gray-500 dark:text-gray-400">{{ __('railsky.pages.exam_organization_manager_dashboard.no_pending_registrations') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.candidate_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.exam_type_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.sequence_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.submitted_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.actions_column') }}</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($pendingRegistrations->take(10) as $registration)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-white">
                                        {{ $registration->employee->first_name }} {{ $registration->employee->last_name }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-white">{{ $registration->examType->name }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-white">{{ $registration->examTypeSequence->name }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">{{ $registration->created_at->format('d.m.Y') }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        <a href="{{ route('filament.admin.resources.exam-registrations.view', $registration) }}"
                                           class="text-primary-600 hover:underline">
                                            {{ __('railsky.pages.exam_organization_manager_dashboard.review_action') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Upcoming Sessions --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">{{ __('railsky.pages.exam_organization_manager_dashboard.upcoming_exam_sessions_heading') }}</h2>
                @if($upcomingSessions->isNotEmpty())
                    <a href="{{ route('filament.admin.resources.exam-sessions.index') }}"
                       class="text-sm text-primary-600 hover:underline">
                        {{ __('railsky.pages.exam_organization_manager_dashboard.view_all') }}
                    </a>
                @endif
            </div>

            @if($upcomingSessions->isEmpty())
                <p class="text-gray-500 dark:text-gray-400">{{ __('railsky.pages.exam_organization_manager_dashboard.no_upcoming_sessions') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.candidate_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.exam_type_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.date_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.location_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.examiners_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.status_column') }}</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($upcomingSessions->take(10) as $session)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-white">
                                        {{ $session->examRegistration->employee->first_name }} {{ $session->examRegistration->employee->last_name }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-white">
                                        {{ $session->examRegistration->examType->name }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-white">
                                        {{ $session->scheduled_date->format('d.m.Y H:i') }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">
                                        {{ $session->location ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($session->examiners as $examiner)
                                                <span class="inline-flex items-center px-2 py-0.5 text-xs bg-gray-100 dark:bg-gray-700 rounded">
                                                    {{ $examiner->examiner->first_name }} {{ $examiner->examiner->last_name }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">
                                            {{ ucfirst($session->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Pending Assessments --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">{{ __('railsky.pages.exam_organization_manager_dashboard.assessments_awaiting_approval') }}</h2>
                @if($pendingAssessments->isNotEmpty())
                    <a href="{{ route('filament.admin.resources.exam-assessments.index') }}"
                       class="text-sm text-primary-600 hover:underline">
                        {{ __('railsky.pages.exam_organization_manager_dashboard.view_all') }}
                    </a>
                @endif
            </div>

            @if($pendingAssessments->isEmpty())
                <p class="text-gray-500 dark:text-gray-400">{{ __('railsky.pages.exam_organization_manager_dashboard.no_assessments_awaiting') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.candidate_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.exam_type_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.date_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.result_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.approvals_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.actions_column') }}</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($pendingAssessments->take(10) as $assessment)
                                @php
                                    $session = $assessment->examSession;
                                    $candidate = $session->examRegistration->employee;
                                @endphp
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-white">
                                        {{ $candidate->first_name }} {{ $candidate->last_name }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-white">
                                        {{ $session->examRegistration->examType->name }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">
                                        {{ $session->scheduled_date->format('d.m.Y') }}
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full
                                            @if($assessment->result === 'passed') bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400
                                            @elseif($assessment->result === 'failed') bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400
                                            @else bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-400
                                            @endif">
                                            {{ ucfirst($assessment->result) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">
                                        {{ $assessment->approvals()->where('status', 'approved')->count() }} / {{ $assessment->approvals()->count() }}
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <a href="{{ route('filament.admin.resources.exam-assessments.view', $assessment) }}"
                                           class="text-primary-600 hover:underline">
                                            {{ __('railsky.pages.exam_organization_manager_dashboard.review_action') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Draft Certificates --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">{{ __('railsky.pages.exam_organization_manager_dashboard.draft_certificates') }}</h2>
                @if($draftCertificates->isNotEmpty())
                    <a href="{{ route('filament.admin.resources.exam-certificates.index', ['tableFilters[status][value]' => 'draft']) }}"
                       class="text-sm text-primary-600 hover:underline">
                        {{ __('railsky.pages.exam_organization_manager_dashboard.view_all') }}
                    </a>
                @endif
            </div>

            @if($draftCertificates->isEmpty())
                <p class="text-gray-500 dark:text-gray-400">{{ __('railsky.pages.exam_organization_manager_dashboard.no_draft_certificates') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.certificate_number_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.candidate_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.exam_type_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.created_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.actions_column') }}</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($draftCertificates as $certificate)
                                <tr>
                                    <td class="px-4 py-3 text-sm font-mono text-gray-900 dark:text-white">{{ $certificate->certificate_number }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-white">
                                        {{ $certificate->employee->first_name }} {{ $certificate->employee->last_name }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-white">{{ $certificate->examType->name }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">{{ $certificate->created_at->format('d.m.Y') }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        <a href="{{ route('filament.admin.resources.exam-certificates.view', $certificate) }}"
                                           class="text-primary-600 hover:underline">
                                            {{ __('railsky.pages.exam_organization_manager_dashboard.review_and_issue') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Recent Certificates --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">{{ __('railsky.pages.exam_organization_manager_dashboard.recently_issued_certificates') }}</h2>
                @if($recentCertificates->isNotEmpty())
                    <a href="{{ route('filament.admin.resources.exam-certificates.index', ['tableFilters[status][value]' => 'issued']) }}"
                       class="text-sm text-primary-600 hover:underline">
                        {{ __('railsky.pages.exam_organization_manager_dashboard.view_all') }}
                    </a>
                @endif
            </div>

            @if($recentCertificates->isEmpty())
                <p class="text-gray-500 dark:text-gray-400">{{ __('railsky.pages.exam_organization_manager_dashboard.no_certificates_issued') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.certificate_number_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.candidate_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.exam_type_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.issue_date_column') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.exam_organization_manager_dashboard.actions_column') }}</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($recentCertificates as $certificate)
                                <tr>
                                    <td class="px-4 py-3 text-sm font-mono text-gray-900 dark:text-white">{{ $certificate->certificate_number }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-white">
                                        {{ $certificate->employee->first_name }} {{ $certificate->employee->last_name }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-white">{{ $certificate->examType->name }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">{{ $certificate->issue_date->format('d.m.Y') }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        <a href="{{ route('filament.admin.resources.exam-certificates.view', $certificate) }}"
                                           class="text-primary-600 hover:underline">
                                            {{ __('railsky.actions.view') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
