<div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <div class="fi-section-header flex items-center gap-x-3 px-6 py-4 border-b border-gray-200 dark:border-gray-700">
        <div class="flex-1 min-w-0">
            <h3 class="fi-section-header-heading text-base font-semibold leading-6 text-gray-950 dark:text-white truncate">
                TrassenFlix-Integration
            </h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                Verbindung zum TrassenFlix Trassenbuchungs-Webshop. Railsky ist die führende Quelle für Stammdaten (Strecken, Betriebsstellen, EVU-Kunden).
            </p>
        </div>
    </div>

    <div class="px-6 py-4">
        <form wire:submit="save">
            {{ $this->form }}

            <div class="mt-6 flex justify-end">
                <x-filament::button type="submit">
                    {{ __('railsky.common.save') }}
                </x-filament::button>
            </div>
        </form>
    </div>

    <x-filament-actions::modals />
</div>
