@php
    $employee = $getRecord();
    $getTranslation = function($key, $fallback) {
        return \App\Models\Translation::getTranslation($key, $fallback);
    };
    $medicalExaminations = $employee->medicalExaminations()->with('medicalExaminationType')->get();
@endphp

<div style="background-color: white; border-radius: 8px; border: 1px solid rgb(229 231 235);">
    <div style="padding: 16px 24px; border-bottom: 1px solid rgb(229 231 235);">
        <h3 style="font-size: 18px; font-weight: 600; color: rgb(17 24 39);">
            {{ $getTranslation('railsky.tabs.employee.medical_examinations', 'Ärztliche Untersuchungen') }}
        </h3>
    </div>

    @if($medicalExaminations->count() > 0)
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead style="background-color: rgb(249 250 251); border-bottom: 1px solid rgb(229 231 235);">
                    <tr>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.examination_type', 'Untersuchungstyp') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.examination_date', 'Untersuchungsdatum') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.next_examination_date', 'Nächste Untersuchung') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.result', 'Ergebnis') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.doctor', 'Arzt') }}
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
                                    {{ $examination->medicalExaminationType->name ?? $getTranslation('railsky.labels.not_available', 'N/A') }}
                                </div>
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39); white-space: nowrap;">
                                {{ $examination->examination_date ? $examination->examination_date->format('d.m.Y') : $getTranslation('railsky.labels.not_available', 'N/A') }}
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; white-space: nowrap;">
                                @if($examination->next_examination_date)
                                    <span style="@if($isUpcoming) color: rgb(234 88 12); font-weight: 500; @else color: rgb(17 24 39); @endif">
                                        {{ $examination->next_examination_date->format('d.m.Y') }}
                                    </span>
                                    @if($isUpcoming)
                                        <div style="font-size: 12px; color: rgb(251 146 60);">
                                            {{ $getTranslation('railsky.labels.upcoming', 'Anstehend') }}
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
                                            {{ $getTranslation('railsky.medical.fit', 'Tauglich') }}
                                        @elseif($examination->result === 'unfit')
                                            {{ $getTranslation('railsky.medical.unfit', 'Untauglich') }}
                                        @elseif($examination->result === 'conditional')
                                            {{ $getTranslation('railsky.medical.conditional', 'Bedingt tauglich') }}
                                        @elseif($examination->result === 'pending')
                                            {{ $getTranslation('railsky.medical.pending', 'Ausstehend') }}
                                        @elseif($examination->result === 'passed')
                                            {{ $getTranslation('railsky.medical.passed', 'Bestanden') }}
                                        @elseif($examination->result === 'failed')
                                            {{ $getTranslation('railsky.medical.failed', 'Nicht bestanden') }}
                                        @else
                                            {{ ucfirst($examination->result) }}
                                        @endif
                                    </span>
                                @else
                                    <span style="color: rgb(107 114 128);">{{ $getTranslation('railsky.labels.not_available', 'N/A') }}</span>
                                @endif
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39);">
                                {{ $examination->doctor_name ?? $getTranslation('railsky.labels.not_available', 'N/A') }}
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
                {{ $getTranslation('railsky.messages.no_medical_examinations', 'Keine ärztlichen Untersuchungen vorhanden') }}
            </h3>
            <p style="color: rgb(107 114 128);">
                {{ $getTranslation('railsky.messages.no_medical_examinations_desc', 'Für diesen Mitarbeiter sind noch keine ärztlichen Untersuchungen erfasst.') }}
            </p>
        </div>
    @endif
</div>