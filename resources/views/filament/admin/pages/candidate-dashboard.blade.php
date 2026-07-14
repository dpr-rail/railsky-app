<x-filament-panels::page>
    @php
        $viewData = $this->getViewData();
        $availableExams = $viewData['availableExams'];
        $myRegistrations = $viewData['myRegistrations'];
        $upcomingSessions = $viewData['upcomingSessions'];
        $certificates = $viewData['certificates'];

        // Calculate statistics
        $pendingRegistrations = $myRegistrations->whereIn('status', ['submitted', 'pending'])->count();
        $scheduledExams = $upcomingSessions->count();
        $completedExams = $myRegistrations->where('status', 'completed')->count();
        $validCertificates = $certificates->filter(fn($c) => $c->status === 'issued' && method_exists($c, 'isValid') && $c->isValid())->count();
    @endphp

    <div class="space-y-6">
        {{-- Statistics Cards --}}
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem;">
            {{-- Pending Registrations --}}
            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
                <div class="flex items-center gap-4">
                    <div class="flex-shrink-0 p-3 rounded-lg bg-yellow-100 dark:bg-yellow-900/30">
                        <svg class="text-yellow-600 dark:text-yellow-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.candidate_dashboard.pending_registrations') }}</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $pendingRegistrations }}</p>
                    </div>
                </div>
            </div>

            {{-- Scheduled Exams --}}
            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
                <div class="flex items-center gap-4">
                    <div class="flex-shrink-0 p-3 rounded-lg bg-blue-100 dark:bg-blue-900/30">
                        <svg class="text-blue-600 dark:text-blue-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.candidate_dashboard.upcoming_exams') }}</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $scheduledExams }}</p>
                    </div>
                </div>
            </div>

            {{-- Completed Exams --}}
            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
                <div class="flex items-center gap-4">
                    <div class="flex-shrink-0 p-3 rounded-lg bg-green-100 dark:bg-green-900/30">
                        <svg class="text-green-600 dark:text-green-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.candidate_dashboard.completed_exams') }}</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $completedExams }}</p>
                    </div>
                </div>
            </div>

            {{-- Valid Certificates --}}
            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
                <div class="flex items-center gap-4">
                    <div class="flex-shrink-0 p-3 rounded-lg bg-purple-100 dark:bg-purple-900/30">
                        <svg class="text-purple-600 dark:text-purple-400" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.pages.candidate_dashboard.valid_certificates') }}</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $validCertificates }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Available Exams --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">{{ __('railsky.pages.candidate_dashboard.available_exam_types') }}</h2>

            @if($availableExams->isEmpty())
                <p class="text-gray-500 dark:text-gray-400">{{ __('railsky.pages.candidate_dashboard.no_exam_types_available') }}</p>
            @else
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    @foreach($availableExams as $exam)
                        @php
                            $examType = $exam['examType'];
                            $nextSequence = $exam['nextSequence'];
                            $eligibility = $exam['eligibility'];
                        @endphp
                        <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                            <div class="flex items-start justify-between mb-3">
                                <div>
                                    <h3 class="font-semibold text-lg text-gray-900 dark:text-white">{{ $examType->name }}</h3>
                                    @if($examType->description)
                                        <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">{{ $examType->description }}</p>
                                    @endif
                                </div>
                            </div>

                            @if($nextSequence)
                                <div class="border-t border-gray-200 dark:border-gray-700 pt-3 mt-3">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('railsky.pages.candidate_dashboard.next_available') }}</span>
                                        <span class="text-sm font-semibold text-primary-600">{{ $nextSequence->name }}</span>
                                    </div>

                                    {{-- Eligibility Criteria --}}
                                    @if($eligibility)
                                        <div class="space-y-2 mb-3">
                                            <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">{{ __('railsky.pages.candidate_dashboard.eligibility_criteria') }}</p>

                                            @if(empty($eligibility['met_criteria']) && empty($eligibility['missing_criteria']))
                                                <p class="text-sm text-green-600 dark:text-green-400">{{ __('railsky.pages.candidate_dashboard.no_criteria_required') }}</p>
                                            @else
                                                {{-- Met Criteria --}}
                                                @foreach($eligibility['met_criteria'] as $met)
                                                    <div class="flex items-center gap-2 text-sm">
                                                        <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                        </svg>
                                                        <span class="text-gray-700 dark:text-gray-300">
                                                            @if($met['criterion']->trainingContentType)
                                                                {{ $met['criterion']->trainingContentType->name }}
                                                            @elseif($met['criterion']->trainingRoute)
                                                                {{ $met['criterion']->trainingRoute->name }}
                                                            @elseif($met['criterion']->trainingLocation)
                                                                {{ $met['criterion']->trainingLocation->name }}
                                                            @else
                                                                {{ __('railsky.labels.criterion') }}
                                                            @endif
                                                        </span>
                                                        <span class="text-green-600 dark:text-green-400 font-medium">
                                                            {{ $met['actual_completions'] }}/{{ $met['criterion']->minimum_completions }}
                                                        </span>
                                                    </div>
                                                @endforeach

                                                {{-- Missing Criteria --}}
                                                @foreach($eligibility['missing_criteria'] as $missing)
                                                    @if(isset($missing['type']) && $missing['type'] === 'prerequisite_sequence')
                                                        <div class="flex items-center gap-2 text-sm">
                                                            <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                            </svg>
                                                            <span class="text-gray-700 dark:text-gray-300">{{ $missing['message'] }}</span>
                                                        </div>
                                                    @else
                                                        <div class="flex items-center gap-2 text-sm">
                                                            <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                            </svg>
                                                            <span class="text-gray-700 dark:text-gray-300">
                                                                @if($missing['criterion']->trainingContentType)
                                                                    {{ $missing['criterion']->trainingContentType->name }}
                                                                @elseif($missing['criterion']->trainingRoute)
                                                                    {{ $missing['criterion']->trainingRoute->name }}
                                                                @elseif($missing['criterion']->trainingLocation)
                                                                    {{ $missing['criterion']->trainingLocation->name }}
                                                                @else
                                                                    {{ __('railsky.labels.criterion') }}
                                                                @endif
                                                            </span>
                                                            <span class="text-red-600 dark:text-red-400 font-medium">
                                                                {{ $missing['actual'] }}/{{ $missing['required'] }}
                                                            </span>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            @endif
                                        </div>

                                        {{-- Register Button --}}
                                        @if($eligibility['eligible'])
                                            <a href="{{ route('filament.admin.resources.exam-registrations.create', ['exam_type_id' => $examType->id, 'sequence_id' => $nextSequence->id]) }}"
                                               class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition-colors">
                                                {{ __('railsky.pages.candidate_dashboard.register_for', ['sequence' => $nextSequence->name]) }}
                                            </a>
                                        @else
                                            <div class="text-sm text-orange-600 dark:text-orange-400 font-medium">
                                                {{ __('railsky.pages.candidate_dashboard.complete_requirements_to_register') }}
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            @else
                                <div class="border-t border-gray-200 dark:border-gray-700 pt-3 mt-3">
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        @if($myRegistrations->where('exam_type_id', $examType->id)->whereIn('status', ['draft', 'submitted', 'approved', 'scheduled'])->count() > 0)
                                            <span class="text-blue-600 dark:text-blue-400">{{ __('railsky.pages.candidate_dashboard.pending_registration_for_exam') }}</span>
                                        @elseif($myRegistrations->where('exam_type_id', $examType->id)->where('status', 'completed')->count() > 0 && $certificates->where('exam_type_id', $examType->id)->count() > 0)
                                            <span class="text-green-600 dark:text-green-400">{{ __('railsky.pages.candidate_dashboard.exam_completed_certificate_available') }}</span>
                                        @else
                                            {{ __('railsky.pages.candidate_dashboard.no_sequences_available') }}
                                        @endif
                                    </p>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- My Registrations --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">{{ __('railsky.pages.candidate_dashboard.my_registrations') }}</h2>

            @if($myRegistrations->isEmpty())
                <p class="text-gray-500 dark:text-gray-400">{{ __('railsky.pages.candidate_dashboard.no_registrations_yet') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.candidate_dashboard.exam_type') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.candidate_dashboard.sequence') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.candidate_dashboard.status') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.candidate_dashboard.scheduled_date') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('railsky.pages.candidate_dashboard.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($myRegistrations as $registration)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-white">{{ $registration->examType->name }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-white">{{ $registration->examTypeSequence->name }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full
                                            @if($registration->status === 'approved') bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400
                                            @elseif($registration->status === 'rejected') bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400
                                            @elseif($registration->status === 'submitted') bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400
                                            @elseif($registration->status === 'scheduled') bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400
                                            @elseif($registration->status === 'completed') bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-400
                                            @else bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-400
                                            @endif">
                                            {{ ucfirst($registration->status) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">
                                        {{ $registration->examSession?->scheduled_date?->format('d.m.Y H:i') ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <a href="{{ route('filament.admin.resources.exam-registrations.view', $registration) }}"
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

        {{-- Upcoming Exam Sessions --}}
        @if($upcomingSessions->isNotEmpty())
            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">{{ __('railsky.pages.candidate_dashboard.upcoming_exam_sessions') }}</h2>

                <div class="space-y-4">
                    @foreach($upcomingSessions as $session)
                        <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                            <div class="flex items-start justify-between">
                                <div>
                                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ $session->examRegistration->examType->name }}</h3>
                                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                                        {{ $session->scheduled_date->format('l, d.m.Y \a\t H:i') }}
                                    </p>
                                    @if($session->location)
                                        <p class="text-sm text-gray-600 dark:text-gray-400">
                                            📍 {{ $session->location }}
                                        </p>
                                    @endif
                                </div>
                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">
                                    {{ ucfirst($session->status) }}
                                </span>
                            </div>

                            @if($session->examiners->isNotEmpty())
                                <div class="mt-3 pt-3 border-t border-gray-200 dark:border-gray-700">
                                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">{{ __('railsky.pages.candidate_dashboard.examiners_label') }}</p>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($session->examiners as $examiner)
                                            <span class="inline-flex items-center px-2 py-1 text-xs bg-gray-100 dark:bg-gray-700 rounded">
                                                {{ $examiner->examiner->first_name }} {{ $examiner->examiner->last_name }}
                                                ({{ ucfirst($examiner->role) }})
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- My Certificates --}}
        @if($certificates->isNotEmpty())
            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding: 1.5rem;">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">{{ __('railsky.pages.candidate_dashboard.my_certificates') }}</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($certificates as $certificate)
                        <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ $certificate->examType->name }}</h3>
                                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                                        {{ __('railsky.pages.candidate_dashboard.certificate_number_label') }} <span class="font-mono">{{ $certificate->certificate_number }}</span>
                                    </p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">
                                        {{ __('railsky.pages.candidate_dashboard.issued_label') }} {{ $certificate->issue_date->format('d.m.Y') }}
                                    </p>
                                    @if($certificate->valid_until)
                                        <p class="text-sm text-gray-600 dark:text-gray-400">
                                            {{ __('railsky.pages.candidate_dashboard.valid_until_label') }} {{ $certificate->valid_until->format('d.m.Y') }}
                                        </p>
                                    @endif
                                </div>
                                <div class="flex flex-col items-end gap-2">
                                    <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full
                                        @if($certificate->status === 'issued' && $certificate->isValid()) bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400
                                        @elseif($certificate->status === 'revoked') bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400
                                        @else bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-400
                                        @endif">
                                        @if($certificate->status === 'issued' && $certificate->isValid())
                                            {{ __('railsky.pages.candidate_dashboard.valid_status') }}
                                        @elseif($certificate->status === 'issued' && !$certificate->isValid())
                                            {{ __('railsky.labels.expired') }}
                                        @else
                                            {{ ucfirst($certificate->status) }}
                                        @endif
                                    </span>
                                    @if($certificate->pdf_path)
                                        <a href="{{ route('filament.admin.resources.exam-certificates.download', $certificate) }}"
                                           target="_blank"
                                           class="text-xs text-primary-600 hover:underline">
                                            {{ __('railsky.actions.download_pdf') }}
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
