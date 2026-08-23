<x-filament-panels::page>
    @if ($showAuthorityReportConfirmation)
        <x-filament::section>
            <x-slot name="heading">
                {{ t('onboarding.confirmation.title') }}
            </x-slot>

            <div class="space-y-4">
                <div class="flex items-start gap-3 rounded-lg bg-success-50 p-4 text-sm text-success-700 dark:bg-success-500/10 dark:text-success-400">
                    <x-heroicon-o-check-circle class="h-5 w-5 flex-shrink-0" />
                    <p>{{ t('onboarding.confirmation.employee_created_body', ['name' => $employee?->full_name ?? '']) }}</p>
                </div>

                @if ($authorityReport)
                    <div class="flex items-start gap-3 rounded-lg bg-info-50 p-4 text-sm text-info-700 dark:bg-info-500/10 dark:text-info-400">
                        <x-heroicon-o-document-text class="h-5 w-5 flex-shrink-0" />
                        <p>{{ t('onboarding.confirmation.authority_report_created') }}</p>
                    </div>
                @elseif ($authorityReportError)
                    <div class="flex items-start gap-3 rounded-lg bg-warning-50 p-4 text-sm text-warning-700 dark:bg-warning-500/10 dark:text-warning-400">
                        <x-heroicon-o-exclamation-triangle class="h-5 w-5 flex-shrink-0" />
                        <div>
                            <p>{{ t('onboarding.confirmation.authority_report_error', ['error' => $authorityReportError]) }}</p>
                            <a
                                href="{{ \App\Filament\Admin\Resources\AuthorityReportSettingResource::getUrl('index') }}"
                                class="mt-1 inline-block font-medium underline"
                            >
                                {{ __('railsky.admin.authority_report_settings.navigation_label') }}
                            </a>
                        </div>
                    </div>
                @endif

                <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ t('onboarding.help.authority_notification_info') }}
                </p>
            </div>
        </x-filament::section>
    @else
        <style>
            /* Make wizard step labels smaller to fit all on one line */
            .fi-sc-wizard-header {
                gap: 0.25rem !important;
                overflow-x: auto !important;
            }

            .fi-sc-wizard-header-step {
                flex-shrink: 0 !important;
            }

            .fi-sc-wizard-header-step-btn {
                padding: 0.375rem 0.5rem !important;
                gap: 0.375rem !important;
            }

            .fi-sc-wizard-header-step-icon-ctn {
                width: 1.25rem !important;
                height: 1.25rem !important;
                flex-shrink: 0 !important;
            }

            .fi-sc-wizard-header-step-icon-ctn svg {
                width: 1.25rem !important;
                height: 1.25rem !important;
            }

            .fi-sc-wizard-header-step-number {
                font-size: 0.625rem !important;
                line-height: 1rem !important;
            }

            .fi-sc-wizard-header-step-label {
                font-size: 0.65rem !important;
                line-height: 0.9rem !important;
                white-space: normal !important;
                font-weight: 500 !important;
                word-break: break-word !important;
                text-align: center !important;
                max-width: 100px !important;
            }

            .fi-sc-wizard-header-step-description {
                display: none !important;
            }

            .fi-sc-wizard-header-step-text {
                gap: 0 !important;
            }

            .fi-sc-wizard-header-step-separator {
                width: 0.75rem !important;
                margin: 0 0.125rem !important;
            }

            /* Responsive: even more compact on smaller screens */
            @media (max-width: 1280px) {
                .fi-sc-wizard-header-step-label {
                    font-size: 0.6rem !important;
                    line-height: 0.85rem !important;
                }

                .fi-sc-wizard-header-step-btn {
                    padding: 0.25rem 0.375rem !important;
                }

                .fi-sc-wizard-header-step-icon-ctn {
                    width: 1rem !important;
                    height: 1rem !important;
                }

                .fi-sc-wizard-header-step-icon-ctn svg {
                    width: 1rem !important;
                    height: 1rem !important;
                }
            }
        </style>

        {{ $this->form }}
    @endif
</x-filament-panels::page>
