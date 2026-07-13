@php
    $competencyConfig = $layout->getCompetencyDisplayConfig();
    $layoutConfig = $layout->layout_config ?? [];
@endphp

<div class="certificate-preview-container" style="background: #f5f5f5; padding: 20px; border-radius: 8px;">
    {{-- Preview Notice --}}
    <div class="mb-4 p-3 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg">
        <div class="flex items-center gap-2 text-blue-700 dark:text-blue-300">
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span class="text-sm font-medium">{{ __('railsky.admin.certificate_layout_preview.preview_notice') }}</span>
        </div>
    </div>

    {{-- Certificate Paper --}}
    <div class="certificate-paper" style="background: white; max-width: 800px; margin: 0 auto; box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-radius: 4px; overflow: hidden;">

        {{-- Header --}}
        @if($layout->header_html)
            <div class="certificate-header" style="{{ $layoutConfig['header_style'] ?? 'text-align: center; padding: 30px 40px; border-bottom: 2px solid #e5e7eb;' }}">
                {!! \App\Helpers\HtmlSanitizer::sanitize($layout->header_html) !!}
            </div>
        @else
            <div class="certificate-header" style="text-align: center; padding: 30px 40px; background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); color: white;">
                <h1 style="margin: 0; font-size: 24px; font-weight: bold;">{{ __('railsky.admin.certificate_layout_preview.default_title') }}</h1>
                <p style="margin: 10px 0 0 0; font-size: 14px; opacity: 0.9;">{{ __('railsky.admin.certificate_layout_preview.default_subtitle') }}</p>
            </div>
        @endif

        {{-- Content --}}
        <div class="certificate-content" style="padding: 40px;">
            {{-- Certificate Number --}}
            <div style="text-align: right; margin-bottom: 20px;">
                <span style="font-size: 12px; color: #6b7280;">{{ __('railsky.admin.certificate_layout_preview.certificate_number_label') }}</span>
                <span style="font-size: 14px; font-weight: 600; color: #374151;">{{ $sampleData['certificate_number'] }}</span>
            </div>

            {{-- Employee Information --}}
            <div style="text-align: center; margin-bottom: 30px;">
                <p style="font-size: 14px; color: #6b7280; margin-bottom: 8px;">{{ __('railsky.admin.certificate_layout_preview.certifies_that') }}</p>
                <h2 style="font-size: 28px; font-weight: bold; color: #111827; margin: 0;">{{ $sampleData['employee']['name'] }}</h2>
                <p style="font-size: 14px; color: #6b7280; margin-top: 8px;">
                    {{ __('railsky.admin.certificate_layout_preview.personnel_no_label') }} {{ $sampleData['employee']['personnel_number'] }} |
                    {{ __('railsky.admin.certificate_layout_preview.date_of_birth_label') }} {{ $sampleData['employee']['date_of_birth'] }}
                </p>
            </div>

            {{-- Exam Type --}}
            <div style="text-align: center; margin-bottom: 30px; padding: 20px; background: #f9fafb; border-radius: 8px;">
                <p style="font-size: 14px; color: #6b7280; margin-bottom: 8px;">{{ __('railsky.admin.certificate_layout_preview.completed_intro') }}</p>
                <h3 style="font-size: 22px; font-weight: bold; color: #1e40af; margin: 0;">{{ $sampleData['exam_type']['name'] }}</h3>
                @if($sampleData['exam_type']['description'])
                    <p style="font-size: 13px; color: #6b7280; margin-top: 8px;">{{ $sampleData['exam_type']['description'] }}</p>
                @endif
            </div>

            {{-- Assessments --}}
            <div style="margin-bottom: 30px;">
                <h4 style="font-size: 16px; font-weight: 600; color: #374151; margin-bottom: 15px; border-bottom: 1px solid #e5e7eb; padding-bottom: 8px;">
                    {{ __('railsky.admin.certificate_layout_preview.completed_examinations_heading') }}
                </h4>
                <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <thead>
                        <tr style="background: #f9fafb;">
                            <th style="padding: 10px; text-align: left; border-bottom: 1px solid #e5e7eb; color: #6b7280;">{{ __('railsky.admin.certificate_layout_preview.th_exam_part') }}</th>
                            <th style="padding: 10px; text-align: left; border-bottom: 1px solid #e5e7eb; color: #6b7280;">{{ __('railsky.admin.certificate_layout_preview.th_date') }}</th>
                            <th style="padding: 10px; text-align: left; border-bottom: 1px solid #e5e7eb; color: #6b7280;">{{ __('railsky.admin.certificate_layout_preview.th_result') }}</th>
                            @if($competencyConfig['show_examiner_name'])
                                <th style="padding: 10px; text-align: left; border-bottom: 1px solid #e5e7eb; color: #6b7280;">{{ __('railsky.admin.certificate_layout_preview.th_examiners') }}</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sampleData['assessments'] as $assessment)
                            <tr>
                                <td style="padding: 10px; border-bottom: 1px solid #f3f4f6;">{{ $assessment['sequence_name'] }}</td>
                                <td style="padding: 10px; border-bottom: 1px solid #f3f4f6;">{{ $assessment['exam_date'] }}</td>
                                <td style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                                    <span style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 500; {{ $assessment['result'] === 'passed' ? 'background: #dcfce7; color: #166534;' : 'background: #fee2e2; color: #991b1b;' }}">
                                        @if($assessment['result'] === 'passed')
                                            <svg style="width: 12px; height: 12px;" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        @endif
                                        {{ ucfirst($assessment['result']) }}
                                    </span>
                                </td>
                                @if($competencyConfig['show_examiner_name'])
                                    <td style="padding: 10px; border-bottom: 1px solid #f3f4f6; font-size: 12px; color: #6b7280;">
                                        {{ implode(', ', array_column($assessment['examiners'], 'name')) }}
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Competencies Section --}}
            @if($competencyConfig['show_competencies'] && !empty($sampleData['competencies']))
                <div style="margin-bottom: 30px;">
                    <h4 style="font-size: 16px; font-weight: 600; color: #374151; margin-bottom: 15px; border-bottom: 1px solid #e5e7eb; padding-bottom: 8px;">
                        {{ $competencyConfig['competency_section_title'] ?? __('railsky.admin.certificate_layout_preview.default_competency_section_title') }}
                    </h4>

                    @if($competencyConfig['display_style'] === 'table')
                        {{-- Table Display --}}
                        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                            <thead>
                                <tr style="background: #f9fafb;">
                                    <th style="padding: 10px; text-align: left; border-bottom: 1px solid #e5e7eb; color: #6b7280;">{{ __('railsky.admin.certificate_layout_preview.th_competency') }}</th>
                                    <th style="padding: 10px; text-align: left; border-bottom: 1px solid #e5e7eb; color: #6b7280;">{{ __('railsky.admin.certificate_layout_preview.th_category') }}</th>
                                    @if($competencyConfig['show_assessment_date'])
                                        <th style="padding: 10px; text-align: left; border-bottom: 1px solid #e5e7eb; color: #6b7280;">{{ __('railsky.admin.certificate_layout_preview.th_assessed') }}</th>
                                    @endif
                                    @if($competencyConfig['show_pass_fail_status'])
                                        <th style="padding: 10px; text-align: center; border-bottom: 1px solid #e5e7eb; color: #6b7280;">{{ __('railsky.admin.certificate_layout_preview.th_status') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sampleData['competencies'] as $competency)
                                    <tr>
                                        <td style="padding: 10px; border-bottom: 1px solid #f3f4f6;">{{ $competency['name'] }}</td>
                                        <td style="padding: 10px; border-bottom: 1px solid #f3f4f6; color: #6b7280;">{{ $competency['category'] }}</td>
                                        @if($competencyConfig['show_assessment_date'])
                                            <td style="padding: 10px; border-bottom: 1px solid #f3f4f6;">{{ $competency['assessed_date'] }}</td>
                                        @endif
                                        @if($competencyConfig['show_pass_fail_status'])
                                            <td style="padding: 10px; border-bottom: 1px solid #f3f4f6; text-align: center;">
                                                <svg style="width: 16px; height: 16px; color: #22c55e;" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                                </svg>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @elseif($competencyConfig['display_style'] === 'grouped')
                        {{-- Grouped Display --}}
                        @php
                            $groupedCompetencies = collect($sampleData['competencies'])->groupBy('category');
                        @endphp
                        @foreach($groupedCompetencies as $category => $competencies)
                            <div style="margin-bottom: 15px;">
                                <h5 style="font-size: 13px; font-weight: 600; color: #4b5563; margin-bottom: 8px;">{{ $category }}</h5>
                                <ul style="{{ $layoutConfig['competency_list_style'] ?? 'list-style-type: none; padding: 0; margin: 0;' }}">
                                    @foreach($competencies as $competency)
                                        <li style="display: flex; align-items: center; gap: 8px; padding: 6px 0; border-bottom: 1px solid #f3f4f6;">
                                            @if($competencyConfig['show_pass_fail_status'])
                                                <svg style="width: 14px; height: 14px; color: #22c55e; flex-shrink: 0;" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                                </svg>
                                            @endif
                                            <span style="font-size: 13px;">{{ $competency['name'] }}</span>
                                            @if($competencyConfig['show_assessment_date'])
                                                <span style="font-size: 11px; color: #9ca3af; margin-left: auto;">{{ $competency['assessed_date'] }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    @else
                        {{-- List Display (default) --}}
                        <ul style="{{ $layoutConfig['competency_list_style'] ?? 'list-style-type: none; padding: 0; margin: 0;' }}">
                            @foreach($sampleData['competencies'] as $competency)
                                <li style="display: flex; align-items: center; gap: 8px; padding: 8px 0; border-bottom: 1px solid #f3f4f6;">
                                    @if($competencyConfig['show_pass_fail_status'])
                                        <svg style="width: 16px; height: 16px; color: #22c55e; flex-shrink: 0;" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                        </svg>
                                    @endif
                                    <div style="flex: 1;">
                                        <span style="font-size: 14px; color: #374151;">{{ $competency['name'] }}</span>
                                        <span style="font-size: 12px; color: #9ca3af;"> - {{ $competency['category'] }}</span>
                                    </div>
                                    @if($competencyConfig['show_assessment_date'])
                                        <span style="font-size: 12px; color: #9ca3af;">{{ $competency['assessed_date'] }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif

            {{-- Issue Information --}}
            <div style="margin-top: 40px; padding-top: 20px; border-top: 2px solid #e5e7eb;">
                <div style="display: flex; justify-content: space-between; align-items: flex-end;">
                    <div>
                        <p style="font-size: 12px; color: #6b7280; margin-bottom: 4px;">{{ __('railsky.admin.certificate_layout_preview.issue_date_label') }}</p>
                        <p style="font-size: 14px; font-weight: 600; color: #374151;">{{ $sampleData['issue_date'] }}</p>
                    </div>
                    <div style="text-align: center;">
                        <div style="width: 150px; border-bottom: 1px solid #374151; margin-bottom: 5px; height: 40px;"></div>
                        <p style="font-size: 11px; color: #6b7280;">{{ __('railsky.admin.certificate_layout_preview.authorized_signature_label') }}</p>
                    </div>
                    <div style="text-align: right;">
                        <p style="font-size: 12px; color: #6b7280; margin-bottom: 4px;">{{ __('railsky.admin.certificate_layout_preview.valid_until_label') }}</p>
                        <p style="font-size: 14px; font-weight: 600; color: #374151;">{{ $sampleData['valid_until'] }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Footer --}}
        @if($layout->footer_html)
            <div class="certificate-footer" style="{{ $layoutConfig['footer_style'] ?? 'text-align: center; padding: 20px 40px; background: #f9fafb; border-top: 1px solid #e5e7eb;' }}">
                {!! \App\Helpers\HtmlSanitizer::sanitize($layout->footer_html) !!}
            </div>
        @else
            <div class="certificate-footer" style="text-align: center; padding: 20px 40px; background: #f9fafb; border-top: 1px solid #e5e7eb;">
                <p style="font-size: 11px; color: #9ca3af; margin: 0;">
                    {{ __('railsky.admin.certificate_layout_preview.default_footer_text') }}
                    <br>
                    {{ __('railsky.admin.certificate_layout_preview.verification_label', ['number' => $sampleData['certificate_number']]) }}
                </p>
            </div>
        @endif
    </div>

    {{-- Layout Configuration Summary --}}
    <div class="mt-4 p-3 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg">
        <h5 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">{{ __('railsky.admin.certificate_layout_preview.layout_config_summary_heading') }}</h5>
        <div class="grid grid-cols-2 gap-2 text-xs text-gray-600 dark:text-gray-400">
            <div>
                <span class="font-medium">{{ __('railsky.admin.certificate_layout_preview.competencies_label') }}</span>
                {{ $competencyConfig['show_competencies'] ? __('railsky.admin.certificate_layout_preview.shown') : __('railsky.admin.certificate_layout_preview.hidden') }}
            </div>
            <div>
                <span class="font-medium">{{ __('railsky.admin.certificate_layout_preview.display_style_label') }}</span>
                {{ ucfirst($competencyConfig['display_style'] ?? 'list') }}
            </div>
            <div>
                <span class="font-medium">{{ __('railsky.admin.certificate_layout_preview.show_dates_label') }}</span>
                {{ $competencyConfig['show_assessment_date'] ? __('railsky.admin.permission_overview.options.yes') : __('railsky.admin.permission_overview.options.no') }}
            </div>
            <div>
                <span class="font-medium">{{ __('railsky.admin.certificate_layout_preview.show_examiner_label') }}</span>
                {{ $competencyConfig['show_examiner_name'] ? __('railsky.admin.permission_overview.options.yes') : __('railsky.admin.permission_overview.options.no') }}
            </div>
        </div>
    </div>
</div>
