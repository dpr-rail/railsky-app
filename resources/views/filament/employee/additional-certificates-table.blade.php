@php
    $employee = $getRecord();
    $getTranslation = function($key, $fallback) {
        return \App\Models\Translation::getTranslation($key, $fallback);
    };
    $additionalCertificate = $employee->additionalCertificates->first();
@endphp

<div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
    <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
            {{ $getTranslation('railsky.tabs.employee.additional_certificates', 'Zusatzbescheinigungen') }}
        </h3>
    </div>

    @if($additionalCertificate)
        <div class="p-6">
            <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-6">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <h4 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2">
                            {{ $getTranslation('railsky.labels.additional_certificate', 'Zusatzbescheinigung') }}
                        </h4>
                        @if($additionalCertificate->certificate_number)
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            {{ $getTranslation('railsky.labels.certificate_number', 'Zertifikatsnummer') }}:
                            <span class="font-medium text-gray-900 dark:text-gray-100">
                                {{ $additionalCertificate->certificate_number }}
                            </span>
                        </p>
                        @endif
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium
                        @if($additionalCertificate->status === 'valid') bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200
                        @elseif($additionalCertificate->status === 'expired') bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200
                        @elseif($additionalCertificate->status === 'expiring') bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200
                        @else bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200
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

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ $getTranslation('railsky.labels.issue_date', 'Ausstellungsdatum') }}
                        </dt>
                        <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $additionalCertificate->issue_date ? $additionalCertificate->issue_date->format('d.m.Y') : $getTranslation('railsky.labels.not_available', 'N/A') }}
                        </dd>
                    </div>
                    @if($additionalCertificate->expiry_date)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ $getTranslation('railsky.labels.expiry_date', 'Ablaufdatum') }}
                        </dt>
                        <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $additionalCertificate->expiry_date->format('d.m.Y') }}
                        </dd>
                    </div>
                    @endif
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ $getTranslation('railsky.labels.classes', 'Klassen') }}
                        </dt>
                        <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $additionalCertificate->classes_display ?? $getTranslation('railsky.labels.not_available', 'N/A') }}
                        </dd>
                    </div>
                    @if($additionalCertificate->issuing_authority)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ $getTranslation('railsky.labels.issuing_authority', 'Ausstellende Behörde') }}
                        </dt>
                        <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $additionalCertificate->issuing_authority }}
                        </dd>
                    </div>
                    @endif
                </div>

                @if($additionalCertificate->formatted_language_skills)
                <div class="mt-4">
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        {{ $getTranslation('railsky.labels.language_skills', 'Sprachkenntnisse') }}
                    </dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                        {{ $additionalCertificate->formatted_language_skills }}
                    </dd>
                </div>
                @endif
            </div>
        </div>
    @else
        <div class="text-center py-12">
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