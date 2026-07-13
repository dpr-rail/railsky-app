<div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <div class="fi-section-header flex items-center justify-between gap-x-3 px-6 py-4 border-b border-gray-200 dark:border-gray-700">
        <div>
            <h3 class="text-base font-semibold leading-6 text-gray-950 dark:text-white">{{ __('railsky.training.deployment_matrix.title') }}</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                {{ __('railsky.training.deployment_matrix.description') }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                wire:click="applyDefaults"
                wire:loading.attr="disabled"
                title="{{ __('railsky.training.deployment_matrix.apply_defaults_tooltip') }}"
                class="fi-btn fi-btn-size-sm fi-color-gray fi-btn-color-gray inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-700"
            >
                {{ __('railsky.training.deployment_matrix.apply_defaults_button') }}
            </button>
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

    <div class="overflow-x-auto p-4">
        @php $colCount = count($learningUnitTypes) * count($experienceTypes); @endphp
        <table class="min-w-full border-collapse text-sm">
            <thead>
                <tr>
                    <th rowspan="2" class="sticky left-0 z-10 bg-white dark:bg-gray-900 px-3 py-2 text-left border-b border-gray-200 dark:border-gray-700 align-bottom">
                        {{ __('railsky.training.deployment_matrix.route_location_header') }}
                    </th>
                    @forelse($learningUnitTypes as $lut)
                        <th colspan="{{ count($experienceTypes) }}" class="px-2 py-1 text-center border-b border-l border-gray-200 dark:border-gray-700 font-medium text-gray-700 dark:text-gray-300 whitespace-nowrap">
                            {{ $lut['name'] }}
                        </th>
                    @empty
                        <th class="px-3 py-2 text-center border-b border-gray-200 dark:border-gray-700 text-gray-400">
                            {{ __('railsky.training.deployment_matrix.no_learning_unit_types') }}
                        </th>
                    @endforelse
                </tr>
                <tr>
                    @foreach($learningUnitTypes as $lut)
                        @foreach($experienceTypes as $exp)
                            <th class="px-1 py-1 text-center border-l border-gray-100 dark:border-gray-800 text-xs font-normal text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                {{ $exp['name'] }}
                            </th>
                        @endforeach
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @if(count($routes))
                    <tr>
                        <td colspan="{{ 1 + $colCount }}" class="sticky left-0 bg-gray-50 dark:bg-gray-800 px-3 py-1 font-semibold text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            {{ __('railsky.training.deployment_matrix.routes_group') }}
                        </td>
                    </tr>
                    @foreach($routes as $route)
                        <tr>
                            <td class="sticky left-0 z-10 bg-white dark:bg-gray-900 px-3 py-1 border-t border-gray-100 dark:border-gray-800 whitespace-nowrap">
                                {{ $route['name'] }}
                            </td>
                            @foreach($learningUnitTypes as $lut)
                                @foreach($experienceTypes as $exp)
                                    <td class="border-t border-l border-gray-100 dark:border-gray-800 px-1 py-1 text-center align-top">
                                        <div class="flex flex-col items-center gap-0.5">
                                            <input
                                                type="number"
                                                min="0"
                                                wire:model="values.route_{{ $route['id'] }}.{{ $exp['id'] }}.{{ $lut['id'] }}.repetitions"
                                                placeholder="{{ $defaults['route_'.$route['id']][$exp['id']][$lut['id']]['repetitions'] ?? '' }}"
                                                class="w-20 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-center text-sm py-1.5 placeholder:text-gray-300 dark:placeholder:text-gray-600"
                                            />
                                            <label class="flex items-center gap-1 text-[10px] text-gray-400 dark:text-gray-500 whitespace-nowrap" title="{{ __('railsky.training.help.return_trip_toggle_long') }}">
                                                <input
                                                    type="checkbox"
                                                    wire:model="values.route_{{ $route['id'] }}.{{ $exp['id'] }}.{{ $lut['id'] }}.return_trip"
                                                    class="h-3 w-3 rounded border-gray-300 dark:border-gray-700"
                                                />
                                                {{ __('railsky.training.labels.return_separate_short') }}
                                            </label>
                                        </div>
                                    </td>
                                @endforeach
                            @endforeach
                        </tr>
                    @endforeach
                @endif

                @if(count($locations))
                    <tr>
                        <td colspan="{{ 1 + $colCount }}" class="sticky left-0 bg-gray-50 dark:bg-gray-800 px-3 py-1 font-semibold text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            {{ __('railsky.training.deployment_matrix.locations_group') }}
                        </td>
                    </tr>
                    @foreach($locations as $location)
                        <tr>
                            <td class="sticky left-0 z-10 bg-white dark:bg-gray-900 px-3 py-1 border-t border-gray-100 dark:border-gray-800 whitespace-nowrap">
                                {{ $location['name'] }}
                            </td>
                            @foreach($learningUnitTypes as $lut)
                                @foreach($experienceTypes as $exp)
                                    <td class="border-t border-l border-gray-100 dark:border-gray-800 px-1 py-1 text-center align-top">
                                        <input
                                            type="number"
                                            min="0"
                                            wire:model="values.location_{{ $location['id'] }}.{{ $exp['id'] }}.{{ $lut['id'] }}.repetitions"
                                            placeholder="{{ $defaults['location_'.$location['id']][$exp['id']][$lut['id']]['repetitions'] ?? '' }}"
                                            class="w-20 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-center text-sm py-1.5 placeholder:text-gray-300 dark:placeholder:text-gray-600"
                                        />
                                    </td>
                                @endforeach
                            @endforeach
                        </tr>
                    @endforeach
                @endif

                @if(! count($routes) && ! count($locations))
                    <tr>
                        <td colspan="{{ 1 + $colCount }}" class="px-3 py-6 text-center text-gray-400">
                            {{ __('railsky.training.deployment_matrix.no_routes_or_locations') }}
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
