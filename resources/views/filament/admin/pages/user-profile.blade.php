<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div class="mt-6 flex gap-3">
            @foreach ($this->getFormActions() as $action)
                {{ $action }}
            @endforeach
        </div>
    </form>

    {{-- Mobile App Setup Section --}}
    <div class="mt-8">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">{{ __('railsky.admin.user_profile.mobile_app_heading') }}</h2>

        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
            @if(!$qrCodeSvg)
                <div class="text-center py-4 space-y-3">
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ __('railsky.admin.user_profile.qr_generate_instructions') }}
                    </p>
                    <div>
                        <x-filament::button wire:click="generateQrCode" icon="heroicon-o-qr-code">
                            {{ __('railsky.admin.user_profile.generate_qr_button') }}
                        </x-filament::button>
                    </div>
                </div>
            @else
                <div class="space-y-4">
                    <div class="flex justify-center py-4">
                        <div class="p-4 bg-white rounded-lg border-2 border-primary-500" style="display:inline-block;">
                            <style>.qr-svg-wrap svg { width: 220px !important; height: 220px !important; display: block; }</style>
                            <div class="qr-svg-wrap" style="width:220px; height:220px; overflow:hidden; line-height:0;">
                                {!! $qrCodeSvg !!}
                            </div>
                        </div>
                    </div>
                    <p class="text-xs text-center text-gray-500 dark:text-gray-400">{{ __('railsky.admin.user_profile.qr_security_info', ['expires' => $expiresAt]) }}</p>
                    <div class="flex justify-center gap-3">
                        <x-filament::button wire:click="generateQrCode" icon="heroicon-o-arrow-path" color="gray">
                            {{ __('railsky.admin.user_profile.regenerate_qr_button') }}
                        </x-filament::button>
                        <x-filament::button wire:click="clearQrCode" icon="heroicon-o-x-mark" color="danger" outlined>
                            {{ __('railsky.admin.user_profile.discard_qr_button') }}
                        </x-filament::button>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if($expiresAt)
        <script>
            (function() {
                const expiresAt = new Date('{{ $expiresAt }}');
                const totalSeconds = 5 * 60;

                function tick() {
                    const diff = Math.max(0, Math.floor((expiresAt - new Date()) / 1000));
                    if (diff === 0) { @this.call('clearQrCode'); return; }
                    setTimeout(tick, 1000);
                }
                tick();
            })();
        </script>
    @endif
</x-filament-panels::page>
