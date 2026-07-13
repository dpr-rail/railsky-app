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

    @php $disabledModules = $this->getDisabledModules(); @endphp
    @if ($disabledModules->isNotEmpty())
        <div class="mt-10 rounded-lg border border-danger-300 p-4 dark:border-danger-700">
            <h3 class="text-base font-semibold text-danger-700 dark:text-danger-400">{{ __('railsky.admin.module_settings.danger_zone_heading') }}</h3>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ __('railsky.admin.module_settings.danger_zone_description') }}
            </p>

            <div class="mt-4 space-y-3">
                @foreach ($disabledModules as $module)
                    <div class="flex items-center justify-between rounded border border-gray-200 p-3 dark:border-gray-700">
                        <span class="text-sm font-medium">{{ $module->name }}</span>
                        <button
                            type="button"
                            wire:click="deleteModuleData('{{ $module->code }}')"
                            wire:confirm="{{ __('railsky.admin.module_settings.delete_confirm_prompt', ['module' => $module->name]) }}"
                            onclick="var confirmText = prompt('{{ __('railsky.admin.module_settings.delete_type_prompt', ['word' => __('railsky.admin.module_settings.delete_confirmation_word'), 'module' => $module->name]) }}'); if (confirmText !== '{{ __('railsky.admin.module_settings.delete_confirmation_word') }}') { alert('{{ __('railsky.admin.module_settings.delete_wrong_input') }}'); event.preventDefault(); event.stopImmediatePropagation(); return false; }"
                            class="rounded-md bg-danger-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-danger-700"
                        >
                            {{ __('railsky.admin.module_settings.delete_all_data_button') }}
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</x-filament-panels::page>
