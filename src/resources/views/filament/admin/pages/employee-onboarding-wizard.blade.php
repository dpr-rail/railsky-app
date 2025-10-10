<x-filament-panels::page>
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
</x-filament-panels::page>