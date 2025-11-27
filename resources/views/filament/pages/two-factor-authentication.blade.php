<x-filament::page>
    <div class="space-y-6">
        @if(!$isEnabled)
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 shadow">
                <h2 class="text-lg font-semibold mb-4">Enable Two-Factor Authentication</h2>

                <div class="grid md:grid-cols-2 gap-6">
                    <div>
                        <h3 class="text-sm font-medium mb-2">1. Scan QR Code</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                            Scan this QR code with your authenticator app (Google Authenticator, Authy, etc.)
                        </p>

                        @if($qrCode)
                            <div class="bg-white p-4 inline-block rounded">
                                {!! $qrCode !!}
                            </div>
                        @endif

                        <div class="mt-4">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">Manual entry key:</p>
                            <code class="text-xs bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded">{{ $secretKey }}</code>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-medium mb-2">2. Enter Verification Code</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                            Enter the 6-digit code from your authenticator app
                        </p>

                        <form wire:submit.prevent="enable">
                            {{ $this->form }}

                            <div class="mt-4">
                                <x-filament::button type="submit" color="success">
                                    Enable 2FA
                                </x-filament::button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @else
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 shadow">
                <div class="flex items-center mb-4">
                    <x-heroicon-o-shield-check class="h-8 w-8 text-green-500 mr-3" />
                    <div>
                        <h2 class="text-lg font-semibold">Two-Factor Authentication is Enabled</h2>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            Your account is protected with two-factor authentication
                        </p>
                    </div>
                </div>

                <div class="bg-yellow-50 dark:bg-yellow-900/20 rounded p-4 mb-4">
                    <p class="text-sm text-yellow-800 dark:text-yellow-200">
                        <strong>Warning:</strong> Disabling 2FA will make your account less secure.
                        Only disable if you understand the risks.
                    </p>
                </div>

                <form wire:submit.prevent="disable" class="max-w-sm">
                    @foreach($this->getDisableFormSchema() as $field)
                        {{ $field }}
                    @endforeach

                    <div class="mt-4">
                        <x-filament::button type="submit" color="danger">
                            Disable 2FA
                        </x-filament::button>
                    </div>
                </form>
            </div>
        @endif

        <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-6">
            <h3 class="text-sm font-semibold mb-2">Recovery Codes</h3>
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Save these recovery codes in a secure location. They can be used to access your account if you lose your 2FA device.
            </p>
            <div class="mt-4">
                <x-filament::button color="gray" outlined>
                    Generate Recovery Codes
                </x-filament::button>
            </div>
        </div>
    </div>
</x-filament::page>