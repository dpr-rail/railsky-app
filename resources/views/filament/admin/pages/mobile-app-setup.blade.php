<x-filament-panels::page>
    <div class="space-y-4">
        {{-- Instructions Card --}}
        <x-filament::card>
            <div class="space-y-3">
                <h3 class="text-lg font-semibold">{{ __('railsky.pages.mobile_app_setup.how_to_use_heading') }}</h3>
                <ol class="list-decimal list-inside space-y-1 text-sm">
                    <li>{{ __('railsky.pages.mobile_app_setup.step_1') }}</li>
                    <li>{{ __('railsky.pages.mobile_app_setup.step_2') }}</li>
                    <li>{{ __('railsky.pages.mobile_app_setup.step_3') }}</li>
                    <li>{{ __('railsky.pages.mobile_app_setup.step_4') }}</li>
                    <li>{{ __('railsky.pages.mobile_app_setup.step_5') }}</li>
                </ol>
            </div>
        </x-filament::card>

        {{-- QR-Code Section --}}
        <x-filament::card>
            @if (!$qrCodeSvg)
                {{-- Generate Button --}}
                <div class="text-center py-6 space-y-3">
                    <div>
                        <h3 class="text-base font-medium mb-1">{{ __('railsky.pages.mobile_app_setup.no_qr_heading') }}</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            {{ __('railsky.pages.mobile_app_setup.no_qr_description') }}
                        </p>
                    </div>
                    <div>
                        <x-filament::button
                            wire:click="generateQrCode"
                            icon="heroicon-o-qr-code">
                            {{ __('railsky.pages.mobile_app_setup.generate_button') }}
                        </x-filament::button>
                    </div>
                </div>
            @else
                {{-- QR-Code Display --}}
                <div class="space-y-4">
                    {{-- Countdown Timer --}}
                    <x-filament::section
                        :heading="__('railsky.pages.mobile_app_setup.expires_in', ['time' => $expiresAt])"
                        :description="__('railsky.pages.mobile_app_setup.valid_duration')"
                        icon="heroicon-o-clock">
                        <div class="space-y-2">
                            <div class="text-2xl font-bold text-center" id="countdown">5:00</div>
                            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                <div id="countdown-bar"
                                     class="bg-primary-600 h-2 rounded-full transition-all duration-1000"
                                     style="width: 100%">
                                </div>
                            </div>
                        </div>
                    </x-filament::section>

                    {{-- QR-Code Display --}}
                    <div class="flex justify-center py-4">
                        <div class="p-4 bg-white rounded-lg border-2 border-primary-500">
                            <div style="max-width: 250px; max-height: 250px;">
                                {!! $qrCodeSvg !!}
                            </div>
                        </div>
                    </div>

                    {{-- Security Info --}}
                    <x-filament::section
                        :heading="__('railsky.pages.mobile_app_setup.security_features_heading')"
                        icon="heroicon-o-shield-check"
                        icon-color="success">
                        <ul class="text-sm space-y-1">
                            <li>✓ {{ __('railsky.pages.mobile_app_setup.security_feature_encrypted') }}</li>
                            <li>✓ {{ __('railsky.pages.mobile_app_setup.security_feature_single_use') }}</li>
                            <li>✓ {{ __('railsky.pages.mobile_app_setup.security_feature_device_bound') }}</li>
                        </ul>
                    </x-filament::section>

                    {{-- Action Buttons --}}
                    <div class="flex justify-center gap-3">
                        <x-filament::button
                            wire:click="generateQrCode"
                            icon="heroicon-o-arrow-path"
                            color="gray">
                            {{ __('railsky.pages.mobile_app_setup.generate_new_button') }}
                        </x-filament::button>
                        <x-filament::button
                            wire:click="clearQrCode"
                            icon="heroicon-o-x-mark"
                            color="danger"
                            outlined>
                            {{ __('railsky.pages.mobile_app_setup.clear_button') }}
                        </x-filament::button>
                    </div>
                </div>
            @endif
        </x-filament::card>

        {{-- FAQ Card --}}
        <x-filament::card>
            <h3 class="text-lg font-semibold mb-3">{{ __('railsky.pages.mobile_app_setup.faq_heading') }}</h3>
            <div class="space-y-3">
                <div>
                    <h4 class="font-medium mb-1">{{ __('railsky.pages.mobile_app_setup.faq_expired_question') }}</h4>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ __('railsky.pages.mobile_app_setup.faq_expired_answer') }}
                    </p>
                </div>
                <div>
                    <h4 class="font-medium mb-1">{{ __('railsky.pages.mobile_app_setup.faq_multiple_devices_question') }}</h4>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ __('railsky.pages.mobile_app_setup.faq_multiple_devices_answer') }}
                    </p>
                </div>
                <div>
                    <h4 class="font-medium mb-1">{{ __('railsky.pages.mobile_app_setup.faq_secure_question') }}</h4>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ __('railsky.pages.mobile_app_setup.faq_secure_answer') }}
                    </p>
                </div>
            </div>
        </x-filament::card>
    </div>

    {{-- Countdown Timer JavaScript --}}
    @if ($expiresAt)
        <script>
            (function() {
                const expiresAt = new Date('{{ $expiresAt }}');
                const countdownElement = document.getElementById('countdown');
                const countdownBar = document.getElementById('countdown-bar');

                if (!countdownElement || !countdownBar) return;

                const totalSeconds = 5 * 60;

                function updateCountdown() {
                    const now = new Date();
                    const diff = Math.max(0, Math.floor((expiresAt - now) / 1000));

                    if (diff === 0) {
                        @this.call('clearQrCode');
                        return;
                    }

                    const minutes = Math.floor(diff / 60);
                    const seconds = diff % 60;
                    countdownElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;

                    const percentage = (diff / totalSeconds) * 100;
                    countdownBar.style.width = `${percentage}%`;

                    setTimeout(updateCountdown, 1000);
                }

                updateCountdown();
            })();
        </script>
    @endif

    <style>
        .qr-code-container svg,
        [style*="max-width: 250px"] svg {
            max-width: 250px;
            max-height: 250px;
            width: 100%;
            height: auto;
        }
    </style>
</x-filament-panels::page>
