<x-filament-panels::page>
    <div class="space-y-6">
        @if(! $isEnabled)
            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
                <h2 class="text-lg font-semibold mb-4">{{ __('railsky.two_factor_setup.enable_heading') }}</h2>

                <div class="grid md:grid-cols-2 gap-6">
                    <div>
                        <h3 class="text-sm font-medium mb-2">{{ __('railsky.two_factor_setup.step_1_heading') }}</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                            {{ __('railsky.two_factor_setup.step_1_text') }}
                        </p>

                        @if($qrCodeSvg)
                            <div class="p-4 bg-white rounded-lg border-2 border-primary-500" style="display:inline-block;">
                                <style>.qr-svg-wrap svg { width: 200px !important; height: 200px !important; display: block; }</style>
                                <div class="qr-svg-wrap" style="width:200px; height:200px; overflow:hidden; line-height:0;">
                                    {!! $qrCodeSvg !!}
                                </div>
                            </div>
                        @endif

                        <div class="mt-4">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">{{ __('railsky.two_factor_setup.manual_entry_label') }}</p>
                            <code class="text-xs bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded">{{ $secretKey }}</code>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-medium mb-2">{{ __('railsky.two_factor_setup.step_2_heading') }}</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                            {{ __('railsky.two_factor_setup.step_2_text') }}
                        </p>

                        <form wire:submit="enable">
                            {{ $this->form }}

                            <div class="mt-4">
                                <x-filament::button type="submit" color="success">
                                    {{ __('railsky.two_factor_setup.enable_button') }}
                                </x-filament::button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @else
            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
                <div class="flex items-center mb-4">
                    <x-heroicon-o-shield-check class="h-8 w-8 text-green-500 mr-3" />
                    <div>
                        <h2 class="text-lg font-semibold">{{ __('railsky.two_factor_setup.enabled_heading') }}</h2>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            {{ __('railsky.two_factor_setup.enabled_text') }}
                        </p>
                    </div>
                </div>

                <div class="bg-yellow-50 dark:bg-yellow-900/20 rounded p-4 mb-4">
                    <p class="text-sm text-yellow-800 dark:text-yellow-200">
                        <strong>{{ __('railsky.two_factor_setup.disable_warning_label') }}</strong> {{ __('railsky.two_factor_setup.disable_warning_text') }}
                    </p>
                </div>

                <form wire:submit="disable" class="max-w-sm">
                    {{ $this->disableForm }}

                    <div class="mt-4">
                        <x-filament::button type="submit" color="danger">
                            {{ __('railsky.two_factor_setup.disable_button') }}
                        </x-filament::button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-filament-panels::page>
