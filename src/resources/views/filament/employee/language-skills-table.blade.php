@php
    $employee = $getRecord();
    $getTranslation = function($key, $fallback) {
        return \App\Models\Translation::getTranslation($key, $fallback);
    };
    $languageSkills = $employee->languageSkills()->with(['language', 'proficiencyLevel'])->get();
@endphp

<div style="background-color: white; border-radius: 8px; border: 1px solid rgb(229 231 235);">
    <div style="padding: 16px 24px; border-bottom: 1px solid rgb(229 231 235);">
        <h3 style="font-size: 18px; font-weight: 600; color: rgb(17 24 39);">
            {{ $getTranslation('railsky.tabs.employee.language_skills', 'Sprachkenntnisse') }}
        </h3>
    </div>

    @if($languageSkills->count() > 0)
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead style="background-color: rgb(249 250 251); border-bottom: 1px solid rgb(229 231 235);">
                    <tr>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.language', 'Sprache') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.level', 'Niveau') }}
                        </th>
                        <th style="padding: 12px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $getTranslation('railsky.labels.certificate', 'Zertifikat') }}
                        </th>
                    </tr>
                </thead>
                <tbody style="background-color: white;">
                    @foreach($languageSkills as $skill)
                        <tr style="border-bottom: 1px solid rgb(229 231 235);">
                            <td style="padding: 16px 24px; font-size: 14px; font-weight: 500; color: rgb(17 24 39);">
                                {{ $skill->language->name ?? $getTranslation('railsky.labels.not_available', 'N/A') }}
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39);">
                                {{ $skill->proficiencyLevel->name ?? $getTranslation('railsky.labels.not_available', 'N/A') }}
                            </td>
                            <td style="padding: 16px 24px; font-size: 14px; color: rgb(17 24 39);">
                                {{ $skill->certificate ?? $getTranslation('railsky.labels.not_available', 'N/A') }}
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
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129" />
                </svg>
            </div>
            <h3 style="font-size: 18px; font-weight: 500; color: rgb(17 24 39); margin-bottom: 8px;">
                {{ $getTranslation('railsky.messages.no_language_skills', 'Keine Sprachkenntnisse vorhanden') }}
            </h3>
            <p style="color: rgb(107 114 128);">
                {{ $getTranslation('railsky.messages.no_language_skills_desc', 'Für diesen Mitarbeiter sind noch keine Sprachkenntnisse erfasst.') }}
            </p>
        </div>
    @endif
</div>