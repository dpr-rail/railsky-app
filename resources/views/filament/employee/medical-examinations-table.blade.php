@php
    $employee = $getRecord();
    $medicalExaminations = $employee->medicalExaminations()->with('medicalExaminationType')->get();
@endphp

<div style="background-color: white; border-radius: 8px; border: 1px solid rgb(229 231 235);">
    <div style="padding: 16px 24px; border-bottom: 1px solid rgb(229 231 235);">
        <h3 style="font-size: 18px; font-weight: 600; color: rgb(17 24 39);">
            {{ __('railsky.tabs.employee.medical_examinations') }}
        </h3>
    </div>

    @if($medicalExaminations->count() > 0)
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead style="background-color: rgb(249 250 251); border-bottom: 1px solid rgb(229 231 235);">
                    <tr>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ __('railsky.labels.examination_type') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ __('railsky.labels.examination_date') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ __('railsky.labels.next_examination_date') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ __('railsky.labels.result') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ __('railsky.labels.doctor') }}
                        </th>
                    </tr>
                </thead>
                <tbody style="background-color: white;">
                    @foreach($medicalExaminations as $examination)
                        @php
                            $isUpcoming = $examination->next_examination_date && $examination->next_examination_date < now()->addDays(60);
                        @endphp
                        <tr style="border-bottom: 1px solid rgb(229 231 235);">
                            <td style="padding: 16px 24px;">
                                <div style="font-size: 14px; font-weight: 500; color: rgb(17 24 39);">
                                    {{ $examination->medicalExaminationType->name ?? __('railsky.labels.not_available') }}
                                </div>
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39); white-space: nowrap;">
                                {{ $examination->examination_date ? $examination->examination_date->format('d.m.Y') : __('railsky.labels.not_available') }}
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; white-space: nowrap;">
                                @if($examination->next_examination_date)
                                    <span style="@if($isUpcoming) color: rgb(234 88 12); font-weight: 500; @else color: rgb(17 24 39); @endif">
                                        {{ $examination->next_examination_date->format('d.m.Y') }}
                                    </span>
                                    @if($isUpcoming)
                                        <div style="font-size: 12px; color: rgb(251 146 60);">
                                            {{ __('railsky.labels.upcoming') }}
                                        </div>
                                    @endif
                                @else
                                    <span style="color: rgb(107 114 128);">N/A</span>
                                @endif
                            </td>
                            <td style="padding: 16px 24px; white-space: nowrap;">
                                @if($examination->result)
                                    <span style="display: inline-flex; align-items: center; padding: 6px 12px; border-radius: 9999px; font-size: 12px; font-weight: 500; border: 1px solid;
                                        @if($examination->result === 'fit' || $examination->result === 'passed') background-color: rgb(220 252 231); color: rgb(22 101 52); border-color: rgb(134 239 172);
                                        @elseif($examination->result === 'unfit' || $examination->result === 'failed') background-color: rgb(254 226 226); color: rgb(153 27 27); border-color: rgb(252 165 165);
                                        @elseif($examination->result === 'conditional' || $examination->result === 'pending') background-color: rgb(255 251 235); color: rgb(146 64 14); border-color: rgb(251 191 36);
                                        @else background-color: rgb(243 244 246); color: rgb(55 65 81); border-color: rgb(209 213 219);
                                        @endif">
                                        @if($examination->result === 'fit')
                                            {{ __('railsky.medical.fit') }}
                                        @elseif($examination->result === 'unfit')
                                            {{ __('railsky.medical.unfit') }}
                                        @elseif($examination->result === 'conditional')
                                            {{ __('railsky.medical.conditional') }}
                                        @elseif($examination->result === 'pending')
                                            {{ __('railsky.medical.pending') }}
                                        @elseif($examination->result === 'passed')
                                            {{ __('railsky.medical.passed') }}
                                        @elseif($examination->result === 'failed')
                                            {{ __('railsky.medical.failed') }}
                                        @else
                                            {{ ucfirst($examination->result) }}
                                        @endif
                                    </span>
                                @else
                                    <span style="color: rgb(107 114 128);">{{ __('railsky.labels.not_available') }}</span>
                                @endif
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39);">
                                {{ $examination->doctor_name ?? __('railsky.labels.not_available') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div style="text-align: center; padding: 48px 0;">
            <div style="color: rgb(156 163 175);">
                <svg style="margin: 0 auto; height: 64px; width: 64px; margin-bottom: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <h3 style="font-size: 18px; font-weight: 500; color: rgb(17 24 39); margin-bottom: 8px;">
                {{ __('railsky.messages.no_medical_examinations') }}
            </h3>
            <p style="color: rgb(107 114 128);">
                {{ __('railsky.messages.no_medical_examinations_desc') }}
            </p>
        </div>
    @endif
</div>