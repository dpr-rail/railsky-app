@php
    $employee = $getRecord();
    $getTranslation = function($key, $fallback) {
        return \App\Models\Translation::getTranslation($key, $fallback);
    };
    $drivingLicense = $employee->drivingLicenses->first();
@endphp

<div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
    <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
            {{ $getTranslation('railsky.tabs.employee.driving_licenses', 'Führerscheine') }}
        </h3>
    </div>

    @if($drivingLicense)
        <div class="p-6">
            <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-6">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <h4 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2">
                            {{ $getTranslation('railsky.labels.driving_license', 'Triebfahrzeugführerschein') }}
                        </h4>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            {{ $getTranslation('railsky.labels.license_number', 'TFS Nummer') }}:
                            <span class="font-medium text-gray-900 dark:text-gray-100">
                                {{ $drivingLicense->license_number ?? $getTranslation('railsky.labels.not_available', 'N/A') }}
                            </span>
                        </p>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium
                        @if($drivingLicense->status === 'valid') bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200
                        @elseif($drivingLicense->status === 'expired') bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200
                        @else bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200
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

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ $getTranslation('railsky.labels.issue_date', 'Ausstellungsdatum') }}
                        </dt>
                        <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $drivingLicense->issue_date ? $drivingLicense->issue_date->format('d.m.Y') : $getTranslation('railsky.labels.not_available', 'N/A') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ $getTranslation('railsky.labels.expiry_date', 'Ablaufdatum') }}
                        </dt>
                        <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $drivingLicense->expiry_date ? $drivingLicense->expiry_date->format('d.m.Y') : $getTranslation('railsky.labels.not_available', 'N/A') }}
                        </dd>
                    </div>
                    @if($drivingLicense->issuing_authority)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ $getTranslation('railsky.labels.issuing_authority', 'Ausstellende Behörde') }}
                        </dt>
                        <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $drivingLicense->issuing_authority }}
                        </dd>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    @else
        <div class="text-center py-12">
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