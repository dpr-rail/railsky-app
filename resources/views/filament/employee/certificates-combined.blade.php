@php
    $employee = $getRecord();
    $getTranslation = function($key, $fallback) {
        return \App\Models\Translation::getTranslation($key, $fallback);
    };
    $drivingLicense = $employee->drivingLicenses->first();
    $additionalCertificate = $employee->additionalCertificates->first();
@endphp

<div class="fi-section-content-ctn">
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;" class="grid-layout">

        <!-- Führerschein Card -->
        <div class="fi-section rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="fi-section-header px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="fi-section-header-heading text-lg font-semibold text-gray-900 dark:text-gray-100">
                    {{ $getTranslation('railsky.tabs.employee.driving_licenses', 'Führerscheine') }}
                </h3>
            </div>

            @if($drivingLicense)
                <div class="fi-section-content" style="padding: 1.5rem;">
                    <div style="background-color: rgb(249 250 251); border-radius: 0.5rem; padding: 1.5rem; border: 1px solid rgb(229 231 235);">
                        <div style="margin-bottom: 1rem; display: flex; align-items: flex-start; justify-content: space-between;">
                            <div>
                                <h4 style="font-size: 1.125rem; font-weight: 500; color: rgb(17 24 39); margin-bottom: 0.5rem;">
                                    {{ $getTranslation('railsky.labels.driving_license', 'Triebfahrzeugführerschein') }}
                                </h4>
                                <p style="font-size: 0.875rem; color: rgb(75 85 99);">
                                    {{ $getTranslation('railsky.labels.license_number', 'TFS Nummer') }}:
                                    <span style="font-weight: 500; color: rgb(17 24 39);">
                                        {{ $drivingLicense->license_number ?? $getTranslation('railsky.labels.not_available', 'N/A') }}
                                    </span>
                                </p>
                            </div>
                            <span style="display: inline-flex; align-items: center; padding: 0.25rem 0.75rem; border-radius: 0.375rem; font-size: 0.75rem; font-weight: 500;
                                @if($drivingLicense->status === 'valid') background-color: rgb(34 197 94); color: white;
                                @elseif($drivingLicense->status === 'expired') background-color: rgb(239 68 68); color: white;
                                @else background-color: rgb(107 114 128); color: white;
                                @endif">
                                @if($drivingLicense->status === 'valid')
                                    {{ $getTranslation('railsky.status.valid', 'Gültig') }}
                                @elseif($drivingLicense->status === 'expired')
                                    {{ $getTranslation('railsky.status.expired', 'Abgelaufen') }}
                                @else
                                    {{ $getTranslation('railsky.labels.not_available', 'N/A') }}
                                @endif
                            </span>
                        </div>

                        <dl style="display: flex; flex-direction: column; gap: 1rem;">
                            <div>
                                <dt style="font-size: 0.875rem; font-weight: 500; color: rgb(107 114 128);">
                                    {{ $getTranslation('railsky.labels.issue_date', 'Ausstellungsdatum') }}
                                </dt>
                                <dd style="margin-top: 0.25rem; font-size: 0.875rem; color: rgb(17 24 39);">
                                    {{ $drivingLicense->issue_date ? $drivingLicense->issue_date->format('d.m.Y') : $getTranslation('railsky.labels.not_available', 'N/A') }}
                                </dd>
                            </div>
                            <div>
                                <dt style="font-size: 0.875rem; font-weight: 500; color: rgb(107 114 128);">
                                    {{ $getTranslation('railsky.labels.expiry_date', 'Ablaufdatum') }}
                                </dt>
                                <dd style="margin-top: 0.25rem; font-size: 0.875rem; color: rgb(17 24 39);">
                                    {{ $drivingLicense->expiry_date ? $drivingLicense->expiry_date->format('d.m.Y') : $getTranslation('railsky.labels.not_available', 'N/A') }}
                                </dd>
                            </div>
                            @if($drivingLicense->issuing_authority)
                            <div>
                                <dt style="font-size: 0.875rem; font-weight: 500; color: rgb(107 114 128);">
                                    {{ $getTranslation('railsky.labels.issuing_authority', 'Ausstellende Behörde') }}
                                </dt>
                                <dd style="margin-top: 0.25rem; font-size: 0.875rem; color: rgb(17 24 39);">
                                    {{ $drivingLicense->issuing_authority }}
                                </dd>
                            </div>
                            @endif
                        </dl>
                    </div>
                </div>
            @else
                <div class="fi-section-content py-12 text-center">
                    <div class="text-gray-400 dark:text-gray-500">
                        <svg class="mx-auto h-16 w-16 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V4a2 2 0 012-2h2a2 2 0 012 2v2m-6 0a2 2 0 002 2h2a2 2 0 002-2m-6 0h4" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2">
                        {{ $getTranslation('railsky.messages.no_driving_licenses', 'Kein Führerschein vorhanden') }}
                    </h3>
                    <p class="text-gray-500 dark:text-gray-400">
                        {{ $getTranslation('railsky.messages.no_driving_licenses_desc', 'Für diesen Mitarbeiter ist kein Führerschein erfasst.') }}
                    </p>
                </div>
            @endif
        </div>

        <!-- Zusatzbescheinigung Card -->
        <div class="fi-section rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="fi-section-header px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="fi-section-header-heading text-lg font-semibold text-gray-900 dark:text-gray-100">
                    {{ $getTranslation('railsky.tabs.employee.additional_certificates', 'Zusatzbescheinigungen') }}
                </h3>
            </div>

            @if($additionalCertificate)
                <div class="fi-section-content" style="padding: 1.5rem;">
                    <div style="background-color: rgb(249 250 251); border-radius: 0.5rem; padding: 1.5rem; border: 1px solid rgb(229 231 235);">
                        <div style="margin-bottom: 1rem; display: flex; align-items: flex-start; justify-content: space-between;">
                            <div>
                                <h4 style="font-size: 1.125rem; font-weight: 500; color: rgb(17 24 39); margin-bottom: 0.5rem;">
                                    {{ $getTranslation('railsky.labels.additional_certificate', 'Zusatzbescheinigung') }}
                                </h4>
                                @if($additionalCertificate->certificate_number)
                                <p style="font-size: 0.875rem; color: rgb(75 85 99);">
                                    {{ $getTranslation('railsky.labels.certificate_number', 'Zertifikatsnummer') }}:
                                    <span style="font-weight: 500; color: rgb(17 24 39);">
                                        {{ $additionalCertificate->certificate_number }}
                                    </span>
                                </p>
                                @endif
                            </div>
                            <span style="display: inline-flex; align-items: center; padding: 0.25rem 0.75rem; border-radius: 0.375rem; font-size: 0.75rem; font-weight: 500;
                                @if($additionalCertificate->status === 'valid') background-color: rgb(34 197 94); color: white;
                                @elseif($additionalCertificate->status === 'expired') background-color: rgb(239 68 68); color: white;
                                @elseif($additionalCertificate->status === 'expiring') background-color: rgb(251 191 36); color: white;
                                @elseif($additionalCertificate->status === 'suspended') background-color: rgb(249 115 22); color: white;
                                @elseif($additionalCertificate->status === 'revoked') background-color: rgb(220 38 38); color: white;
                                @else background-color: rgb(107 114 128); color: white;
                                @endif">
                                @if($additionalCertificate->status === 'valid')
                                    {{ $getTranslation('railsky.status.valid', 'Gültig') }}
                                @elseif($additionalCertificate->status === 'expired')
                                    {{ $getTranslation('railsky.status.expired', 'Abgelaufen') }}
                                @elseif($additionalCertificate->status === 'expiring')
                                    {{ $getTranslation('railsky.status.expiring', 'Läuft ab') }}
                                @elseif($additionalCertificate->status === 'suspended')
                                    {{ $getTranslation('railsky.status.suspended', 'Ausgesetzt') }}
                                @elseif($additionalCertificate->status === 'revoked')
                                    {{ $getTranslation('railsky.status.revoked', 'Widerrufen') }}
                                @else
                                    {{ $getTranslation('railsky.labels.not_available', 'N/A') }}
                                @endif
                            </span>
                        </div>

                        <dl style="display: flex; flex-direction: column; gap: 1rem;">
                            <div>
                                <dt style="font-size: 0.875rem; font-weight: 500; color: rgb(107 114 128);">
                                    {{ $getTranslation('railsky.labels.issue_date', 'Ausstellungsdatum') }}
                                </dt>
                                <dd style="margin-top: 0.25rem; font-size: 0.875rem; color: rgb(17 24 39);">
                                    {{ $additionalCertificate->issue_date ? $additionalCertificate->issue_date->format('d.m.Y') : $getTranslation('railsky.labels.not_available', 'N/A') }}
                                </dd>
                            </div>
                            @if($additionalCertificate->expiry_date)
                            <div>
                                <dt style="font-size: 0.875rem; font-weight: 500; color: rgb(107 114 128);">
                                    {{ $getTranslation('railsky.labels.expiry_date', 'Ablaufdatum') }}
                                </dt>
                                <dd style="margin-top: 0.25rem; font-size: 0.875rem; color: rgb(17 24 39);">
                                    {{ $additionalCertificate->expiry_date->format('d.m.Y') }}
                                </dd>
                            </div>
                            @endif
                            <div>
                                <dt style="font-size: 0.875rem; font-weight: 500; color: rgb(107 114 128);">
                                    {{ $getTranslation('railsky.labels.classes', 'Klassen') }}
                                </dt>
                                <dd style="margin-top: 0.25rem; font-size: 0.875rem; color: rgb(17 24 39);">
                                    {{ $additionalCertificate->classes_display ?? $getTranslation('railsky.labels.not_available', 'N/A') }}
                                </dd>
                            </div>
                            @if($additionalCertificate->issuing_authority)
                            <div>
                                <dt style="font-size: 0.875rem; font-weight: 500; color: rgb(107 114 128);">
                                    {{ $getTranslation('railsky.labels.issuing_authority', 'Ausstellende Behörde') }}
                                </dt>
                                <dd style="margin-top: 0.25rem; font-size: 0.875rem; color: rgb(17 24 39);">
                                    {{ $additionalCertificate->issuing_authority }}
                                </dd>
                            </div>
                            @endif
                            @if($additionalCertificate->formatted_language_skills)
                            <div>
                                <dt style="font-size: 0.875rem; font-weight: 500; color: rgb(107 114 128);">
                                    {{ $getTranslation('railsky.labels.language_skills', 'Sprachkenntnisse') }}
                                </dt>
                                <dd style="margin-top: 0.25rem; font-size: 0.875rem; color: rgb(17 24 39);">
                                    {{ $additionalCertificate->formatted_language_skills }}
                                </dd>
                            </div>
                            @endif
                        </dl>
                    </div>
                </div>
            @else
                <div class="fi-section-content py-12 text-center">
                    <div class="text-gray-400 dark:text-gray-500">
                        <svg class="mx-auto h-16 w-16 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2">
                        {{ $getTranslation('railsky.messages.no_additional_certificates', 'Keine Zusatzbescheinigung vorhanden') }}
                    </h3>
                    <p class="text-gray-500 dark:text-gray-400">
                        {{ $getTranslation('railsky.messages.no_additional_certificates_desc', 'Für diesen Mitarbeiter ist keine Zusatzbescheinigung erfasst.') }}
                    </p>
                </div>
            @endif
        </div>
    </div>
</div>

<style>
@media (max-width: 1024px) {
    .grid-layout {
        grid-template-columns: 1fr !important;
    }
}
</style>