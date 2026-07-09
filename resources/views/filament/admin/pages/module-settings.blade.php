<x-filament-panels::page>
    @if ($this->isSetupPending())
        <div class="mb-6 rounded-lg border border-primary-300 bg-primary-50 p-4 dark:border-primary-700 dark:bg-primary-950">
            <p class="text-sm font-medium text-primary-800 dark:text-primary-200">
                Willkommen bei Railsky! Bitte wählen Sie die Module und Features aus, die auf dieser Installation aktiv sein sollen.
                Sie können diese Auswahl jederzeit später auf dieser Seite ändern.
            </p>
        </div>
    @endif

    <form wire:submit="save">
        {{ $this->form }}

        <div class="mt-6">
            <x-filament::button type="submit">
                Speichern
            </x-filament::button>
        </div>
    </form>

    @php $disabledModules = $this->getDisabledModules(); @endphp
    @if ($disabledModules->isNotEmpty())
        <div class="mt-10 rounded-lg border border-danger-300 p-4 dark:border-danger-700">
            <h3 class="text-base font-semibold text-danger-700 dark:text-danger-400">Gefahrenzone: Daten-Löschung</h3>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Für deaktivierte Module können alle zugehörigen Daten unwiderruflich gelöscht werden. Diese Aktion kann nicht rückgängig gemacht werden.
            </p>

            <div class="mt-4 space-y-3">
                @foreach ($disabledModules as $module)
                    <div class="flex items-center justify-between rounded border border-gray-200 p-3 dark:border-gray-700">
                        <span class="text-sm font-medium">{{ $module->name }}</span>
                        <button
                            type="button"
                            wire:click="deleteModuleData('{{ $module->code }}')"
                            wire:confirm="Sie sind dabei, ALLE Daten für '{{ $module->name }}' unwiderruflich zu löschen. Diese Aktion kann NICHT rückgängig gemacht werden. Fortfahren?"
                            onclick="var confirmText = prompt('Bitte geben Sie LÖSCHEN ein (in Großbuchstaben), um die Löschung von {{ $module->name }} zu bestätigen:'); if (confirmText !== 'LÖSCHEN') { alert('Falsche Eingabe. Löschvorgang abgebrochen.'); event.preventDefault(); event.stopImmediatePropagation(); return false; }"
                            class="rounded-md bg-danger-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-danger-700"
                        >
                            Alle Daten unwiderruflich löschen
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</x-filament-panels::page>
