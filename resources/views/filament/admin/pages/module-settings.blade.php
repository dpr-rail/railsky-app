<x-filament-panels::page>
    @if ($this->isSetupPending())
        <div class="mb-6 rounded-lg border border-primary-300 bg-primary-50 p-4 dark:border-primary-700 dark:bg-primary-950">
            <p class="text-sm font-medium text-primary-800 dark:text-primary-200">
                {{ __('railsky.admin.module_settings.welcome_banner') }}
            </p>
        </div>
    @endif

    <form wire:submit="save">
        {{ $this->form }}

        <div class="mt-6">
            <x-filament::button type="submit">
                {{ __('railsky.common.save') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
