<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            {{ __('railsky.widgets.employee_search.title') }}
        </x-slot>

        <x-slot name="description">
            {{ __('railsky.widgets.employee_search.description') }}
        </x-slot>

        <div class="space-y-4">
            <form wire:submit="search">
                <div class="overflow-hidden border border-gray-200 dark:border-gray-700 rounded-lg">
                    <table class="w-full">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th style="padding: 0.75rem 1rem !important;" class="text-left text-sm font-semibold text-gray-700 dark:text-gray-300 border-r border-gray-200 dark:border-gray-700">
                                    {{ __('railsky.labels.last_name') }}
                                </th>
                                <th style="padding: 0.75rem 1rem !important;" class="text-left text-sm font-semibold text-gray-700 dark:text-gray-300 border-r border-gray-200 dark:border-gray-700">
                                    {{ __('railsky.labels.operational_division') }}
                                </th>
                                <th style="padding: 0.75rem 1rem !important;" class="text-left text-sm font-semibold text-gray-700 dark:text-gray-300 border-r border-gray-200 dark:border-gray-700">
                                    {{ __('railsky.labels.deployment_location') }}
                                </th>
                                <th style="padding: 0.75rem 1rem !important;" class="text-left text-sm font-semibold text-gray-700 dark:text-gray-300 border-r border-gray-200 dark:border-gray-700">
                                    {{ __('railsky.labels.employee_function') }}
                                </th>
                                <th style="padding: 0.75rem 1rem !important;" class="text-left text-sm font-semibold text-gray-700 dark:text-gray-300">
                                    {{ \App\Models\Translation::getTranslation('railsky.labels.status', app()->getLocale(), 'Status') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-900">
                            <tr>
                                <td style="padding: 1rem 1rem !important;" class="border-r border-gray-200 dark:border-gray-700">
                                    <input
                                        type="text"
                                        wire:model="last_name"
                                        placeholder="{{ __('railsky.placeholders.search_by_surname') }}"
                                        style="padding: 0.5rem 0.75rem !important;"
                                        class="block w-full border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                                    />
                                </td>
                                <td style="padding: 1rem 1rem !important;" class="border-r border-gray-200 dark:border-gray-700">
                                    <select
                                        wire:model="operational_division_id"
                                        style="padding: 0.5rem 0.75rem !important;"
                                        class="block w-full border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                                    >
                                        <option value="" class="text-gray-500">{{ __('railsky.placeholders.select_operational_division') }}</option>
                                        @foreach($operationalDivisions as $id => $name)
                                            <option value="{{ $id }}" class="text-gray-900 dark:text-white">{{ $name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td style="padding: 1rem 1rem !important;" class="border-r border-gray-200 dark:border-gray-700">
                                    <select
                                        wire:model="deployment_location_id"
                                        style="padding: 0.5rem 0.75rem !important;"
                                        class="block w-full border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                                    >
                                        <option value="" class="text-gray-500">{{ __('railsky.placeholders.select_deployment_location') }}</option>
                                        @foreach($deploymentLocations as $id => $name)
                                            <option value="{{ $id }}" class="text-gray-900 dark:text-white">{{ $name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td style="padding: 1rem 1rem !important;" class="border-r border-gray-200 dark:border-gray-700">
                                    <select
                                        wire:model="employee_function_id"
                                        style="padding: 0.5rem 0.75rem !important;"
                                        class="block w-full border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                                    >
                                        <option value="" class="text-gray-500">{{ __('railsky.placeholders.select_employee_function') }}</option>
                                        @foreach($employeeFunctions as $id => $name)
                                            <option value="{{ $id }}" class="text-gray-900 dark:text-white">{{ $name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td style="padding: 1rem 1rem !important;">
                                    <select
                                        wire:model="status"
                                        style="padding: 0.5rem 0.75rem !important;"
                                        class="block w-full border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                                    >
                                        <option value="">{{ \App\Models\Translation::getTranslation('railsky.placeholders.select_status', app()->getLocale(), 'Status auswählen...') }}</option>
                                        <option value="active" @if($status === 'active') selected @endif>{{ \App\Models\Translation::getTranslation('railsky.options.status.active', app()->getLocale(), 'Aktiv') }}</option>
                                        <option value="inactive" @if($status === 'inactive') selected @endif>{{ \App\Models\Translation::getTranslation('railsky.options.status.inactive', app()->getLocale(), 'Inaktiv') }}</option>
                                        <option value="suspended" @if($status === 'suspended') selected @endif>{{ \App\Models\Translation::getTranslation('railsky.options.status.suspended', app()->getLocale(), 'Gesperrt') }}</option>
                                        <option value="terminated" @if($status === 'terminated') selected @endif>{{ \App\Models\Translation::getTranslation('railsky.options.status.terminated', app()->getLocale(), 'Beendet') }}</option>
                                    </select>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Button Section -->
                <div class="flex justify-center gap-4 mt-8 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <button
                        type="submit"
                        style="padding: 0.875rem 2rem !important; font-size: 1rem !important; font-weight: 600 !important;"
                        class="bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white rounded-lg shadow-md hover:shadow-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-all duration-200 border-2 border-blue-600 hover:border-blue-700"
                    >
                        🔍 {{ __('railsky.actions.search') }}
                    </button>

                    <button
                        type="button"
                        wire:click="clear"
                        style="padding: 0.875rem 2rem !important; font-size: 1rem !important; font-weight: 600 !important;"
                        class="bg-gray-600 hover:bg-gray-700 active:bg-gray-800 text-white rounded-lg shadow-md hover:shadow-lg focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition-all duration-200 border-2 border-gray-600 hover:border-gray-700"
                    >
                        ✖️ {{ __('railsky.actions.clear') }}
                    </button>
                </div>
            </form>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>