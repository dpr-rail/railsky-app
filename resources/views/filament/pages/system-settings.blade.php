<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div class="mt-6">
            <x-filament::button type="submit">
                {{ __('railsky.pages.system_settings.save_settings') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
