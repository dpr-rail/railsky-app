<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div class="mt-6 flex gap-3">
            <x-filament::button type="submit">{{ __('railsky.common.save') }}</x-filament::button>
            <x-filament::button type="button" color="gray" wire:click="testConnection">{{ __('railsky.admin.sso.test') }}</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
