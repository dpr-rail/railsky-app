@php
    $employee = $getRecord();
    $getTranslation = function($key, $fallback) {
        return \App\Models\Translation::getTranslation($key, $fallback);
    };
    $qualifications = $employee->qualifications()->with('qualificationType')->get();
@endphp

<div style="background-color: white; border-radius: 8px; border: 1px solid rgb(229 231 235);">
    <div style="padding: 16px 24px; border-bottom: 1px solid rgb(229 231 235);">
        <h3 style="font-size: 18px; font-weight: 600; color: rgb(17 24 39);">
            {{ $getTranslation('railsky.tabs.employee.qualifications', 'Qualifikationen') }}
        </h3>
    </div>

    @if($qualifications->count() > 0)
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead style="background-color: rgb(249 250 251); border-bottom: 1px solid rgb(229 231 235);">
                    <tr>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.qualification_type', 'Qualifikationstyp') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.issue_date', 'Ausstellungsdatum') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.expiry_date', 'Ablaufdatum') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.status', 'Status') }}
                        </th>
                    </tr>
                </thead>
                <tbody style="background-color: white;">
                    @foreach($qualifications as $qualification)
                        @php
                            $isExpired = $qualification->expiry_date && $qualification->expiry_date < now();
                            $isExpiringSoon = $qualification->expiry_date && $qualification->expiry_date < now()->addDays(30) && !$isExpired;
                        @endphp
                        <tr style="border-bottom: 1px solid rgb(229 231 235);">
                            <td style="padding: 16px 24px;">
                                <div style="font-size: 14px; font-weight: 500; color: rgb(17 24 39);">
                                    {{ $qualification->qualificationType->name ?? $getTranslation('railsky.labels.not_available', 'N/A') }}
                                </div>
                                @if($qualification->certificate_number)
                                    <div style="font-size: 14px; color: rgb(107 114 128);">
                                        {{ $getTranslation('railsky.labels.certificate_number', 'Zertifikatsnummer') }}: {{ $qualification->certificate_number }}
                                    </div>
                                @endif
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39); white-space: nowrap;">
                                {{ $qualification->issue_date ? $qualification->issue_date->format('d.m.Y') : $getTranslation('railsky.labels.not_available', 'N/A') }}
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39); white-space: nowrap;">
                                {{ $qualification->expiry_date ? $qualification->expiry_date->format('d.m.Y') : $getTranslation('railsky.labels.not_available', 'N/A') }}
                            </td>
                            <td style="padding: 16px 24px; white-space: nowrap;">
                                <span style="display: inline-flex; align-items: center; padding: 6px 12px; border-radius: 9999px; font-size: 12px; font-weight: 500; border: 1px solid;
                                    @if($isExpired) background-color: rgb(254 226 226); color: rgb(153 27 27); border-color: rgb(252 165 165);
                                    @elseif($isExpiringSoon) background-color: rgb(255 251 235); color: rgb(146 64 14); border-color: rgb(251 191 36);
                                    @elseif($qualification->status === 'active' || $qualification->status === 'valid') background-color: rgb(220 252 231); color: rgb(22 101 52); border-color: rgb(134 239 172);
                                    @elseif($qualification->status === 'inactive' || $qualification->status === 'invalid') background-color: rgb(254 226 226); color: rgb(153 27 27); border-color: rgb(252 165 165);
                                    @elseif($qualification->status === 'pending' || $qualification->status === 'suspended') background-color: rgb(255 251 235); color: rgb(146 64 14); border-color: rgb(251 191 36);
                                    @else background-color: rgb(243 244 246); color: rgb(55 65 81); border-color: rgb(209 213 219);
                                    @endif">
                                    @if($isExpired)
                                        {{ $getTranslation('railsky.labels.expired', 'Abgelaufen') }}
                                    @elseif($isExpiringSoon)
                                        {{ $getTranslation('railsky.labels.expiring_soon', 'Läuft bald ab') }}
                                    @else
                                        {{ ucfirst($qualification->status) }}
                                    @endif
                                </span>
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
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                </svg>
            </div>
            <h3 style="font-size: 18px; font-weight: 500; color: rgb(17 24 39); margin-bottom: 8px;">
                {{ $getTranslation('railsky.messages.no_qualifications', 'Keine Qualifikationen vorhanden') }}
            </h3>
            <p style="color: rgb(107 114 128);">
                {{ $getTranslation('railsky.messages.no_qualifications_desc', 'Diesem Mitarbeiter sind noch keine Qualifikationen zugeordnet.') }}
            </p>
        </div>
    @endif
</div>