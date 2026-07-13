<div>
    <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
        {{ $this->isRoute() ? __('railsky.training.deployment_matrix.defaults_description_route') : __('railsky.training.deployment_matrix.defaults_description_location') }}
    </p>

    <div class="overflow-x-auto">
        <table class="min-w-full border-collapse text-sm">
            <thead>
                <tr>
                    <th class="px-2 py-1 text-left border-b border-gray-200 dark:border-gray-700">{{ __('railsky.training.labels.learning_unit_type') }}</th>
                    @forelse($experienceTypes as $exp)
                        <th class="px-2 py-1 text-center border-b border-l border-gray-200 dark:border-gray-700 font-medium text-gray-700 dark:text-gray-300 whitespace-nowrap">
                            {{ $exp['name'] }}
                        </th>
                    @empty
                        <th class="px-2 py-1 text-center border-b border-gray-200 dark:border-gray-700 text-gray-400">
                            {{ __('railsky.training.deployment_matrix.no_experience_types') }}
                        </th>
                    @endforelse
                </tr>
            </thead>
            <tbody>
                @forelse($learningUnitTypes as $lut)
                    <tr>
                        <td class="px-2 py-1 border-t border-gray-100 dark:border-gray-800 whitespace-nowrap">
                            {{ $lut['name'] }}
                        </td>
                        @foreach($experienceTypes as $exp)
                            <td class="border-t border-l border-gray-100 dark:border-gray-800 px-1 py-1 text-center align-top">
                                <div class="flex flex-col items-center gap-0.5">
                                    <input
                                        type="number"
                                        min="0"
                                        wire:model="values.{{ $lut['id'] }}.{{ $exp['id'] }}.repetitions"
                                        class="w-20 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-center text-sm py-1.5"
                                    />
                                    @if($this->isRoute())
                                        <label class="flex items-center gap-1 text-[10px] text-gray-400 dark:text-gray-500 whitespace-nowrap" title="{{ __('railsky.training.help.return_trip_toggle_long') }}">
                                            <input
                                                type="checkbox"
                                                wire:model="values.{{ $lut['id'] }}.{{ $exp['id'] }}.return_trip"
                                                class="h-3 w-3 rounded border-gray-300 dark:border-gray-700"
                                            />
                                            {{ __('railsky.training.labels.return_separate_short') }}
                                        </label>
                                    @endif
                                </div>
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 1 + count($experienceTypes) }}" class="px-2 py-6 text-center text-gray-400">
                            {{ __('railsky.training.deployment_matrix.no_active_learning_unit_types') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex justify-end">
        <button
            type="button"
            wire:click="save"
            wire:loading.attr="disabled"
            class="fi-btn fi-btn-size-sm fi-color-primary fi-btn-color-primary inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium rounded-lg"
        >
            <span wire:loading.remove>{{ __('railsky.actions.save') }}</span>
            <span wire:loading>{{ __('railsky.saving') }}</span>
        </button>
    </div>
</div>
