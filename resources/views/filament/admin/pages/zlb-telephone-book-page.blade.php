<x-filament-panels::page>

    @php
        $configurations = $this->getConfigurations();
        $configuration  = $this->getSelectedConfiguration();

        // Use staffed stations; if none are marked staffed, fall back to all stations
        $allStations    = $configuration ? $configuration->stationConfigs->values() : collect();
        $staffed        = $allStations->filter(fn ($s) => $s->is_staffed);
        $staffedStations = $staffed->isNotEmpty() ? $staffed->values() : $allStations;

        $entries        = $this->getDisplayEntries();
    @endphp

    <div class="space-y-4">

        {{-- ===== NO CONFIG ===== --}}
        @if(!$configuration && $configurations->isEmpty())
            <div class="py-12 text-center text-gray-500 dark:text-gray-400">
                <x-heroicon-o-phone class="mx-auto h-10 w-10 mb-3 text-gray-300 dark:text-gray-600" />
                <p class="font-medium">{{ __('railsky.zlb.messages.no_configuration') }}</p>
                <p class="text-sm mt-1">{{ __('railsky.zlb.messages.no_configuration_hint') }}</p>
            </div>
        @elseif(!$configuration && $configurations->isNotEmpty())
            <div class="py-12 text-center text-gray-500 dark:text-gray-400">
                <x-heroicon-o-map-pin class="mx-auto h-10 w-10 mb-3 text-gray-300 dark:text-gray-600" />
                <p class="font-medium">{{ __('railsky.zlb.messages.no_config_for_active_line') }}</p>
                <p class="text-sm mt-1">{{ __('railsky.zlb.messages.no_config_for_active_line_hint') }}</p>
            </div>
        @else

        {{-- ===== PAGE HEADER ===== --}}
        <div class="flex items-center gap-4 flex-wrap">

            {{-- Config name (read-only — line is set globally) --}}
            @if($configuration)
                <span class="font-semibold text-sm text-gray-700 dark:text-gray-300">
                    {{ $configuration->name }}
                </span>
            @endif

            {{-- Station selector: only when multiple stations --}}
            @if($staffedStations->count() > 1)
                <select wire:change="selectStation($event.target.value)"
                        class="border rounded px-3 py-2 text-sm dark:bg-gray-800 dark:border-gray-600">
                    <option value="">{{ __('railsky.zlb.labels.select_station') }}</option>
                    @foreach($staffedStations as $station)
                        <option value="{{ $station->id }}" {{ $this->selectedStationConfigId == $station->id ? 'selected' : '' }}>
                            {{ $station->station_name }}
                        </option>
                    @endforeach
                </select>
            @elseif($staffedStations->count() === 1)
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ $staffedStations->first()->station_name }}
                </span>
            @endif

            {{-- + Neuer Eintrag button (available as soon as station is selected) --}}
            @if($this->selectedStationConfigId)
                <div class="ml-auto">
                    <button wire:click="openEntryForm"
                            class="px-3 py-2 bg-blue-600 text-white rounded text-sm hover:bg-blue-700">
                        + {{ __('railsky.zlb.actions.new_entry') }}
                    </button>
                </div>
            @endif
        </div>

        {{-- ===== ENTRY FORM ===== --}}
        @if($showEntryForm && $this->selectedStationConfigId)
            <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-lg p-5 shadow-sm">
                <h3 class="font-semibold mb-4 text-sm">{{ __('railsky.zlb.forms.new_telephone_entry') }}</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                    {{-- Wortlaut des Gesprächs --}}
                    <div class="sm:col-span-2">
                        <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1 font-medium">
                            {{ __('railsky.zlb.labels.wortlaut') }} *
                        </label>
                        <textarea wire:model="messageText" rows="3" maxlength="1000"
                                  class="border rounded px-3 py-2 w-full text-sm dark:bg-gray-700 dark:border-gray-600"
                                  placeholder="{{ __('railsky.zlb.labels.wortlaut_placeholder') }}"></textarea>
                        @error('messageText') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- Abgabe durch --}}
                    <div>
                        <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1 font-medium">
                            {{ __('railsky.zlb.labels.abgabe_durch') }} *
                        </label>
                        <input wire:model="conversationPartner" type="text" maxlength="100"
                               class="border rounded px-3 py-2 w-full text-sm dark:bg-gray-700 dark:border-gray-600"
                               placeholder="{{ __('railsky.zlb.labels.abgabe_durch_placeholder') }}">
                        @error('conversationPartner') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- Zeit (U / M) --}}
                    <div>
                        <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1 font-medium">
                            {{ __('railsky.zlb.labels.time') }} *
                        </label>
                        <div class="flex gap-2">
                            <div>
                                <span class="block text-[10px] text-gray-500 mb-0.5">U</span>
                                <input wire:model="entryHour" type="number" min="0" max="23"
                                       class="border rounded px-2 py-2 w-16 text-center text-sm dark:bg-gray-700 dark:border-gray-600">
                            </div>
                            <div>
                                <span class="block text-[10px] text-gray-500 mb-0.5">M</span>
                                <input wire:model="entryMinute" type="number" min="0" max="59"
                                       class="border rounded px-2 py-2 w-16 text-center text-sm dark:bg-gray-700 dark:border-gray-600">
                            </div>
                        </div>
                    </div>

                    {{-- Annahme durch --}}
                    <div>
                        <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1 font-medium">
                            {{ __('railsky.zlb.labels.annahme_durch') }} *
                        </label>
                        <input wire:model="entryReceivedBy" type="text" maxlength="100"
                               class="border rounded px-3 py-2 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                        @error('entryReceivedBy') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                </div>

                <div class="flex justify-end gap-2 mt-4">
                    <button wire:click="$set('showEntryForm', false)"
                            class="px-4 py-2 text-sm text-gray-600 bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600">
                        {{ __('railsky.labels.cancel') }}
                    </button>
                    <button wire:click="saveEntry"
                            class="px-5 py-2 text-sm bg-blue-600 text-white rounded hover:bg-blue-700">
                        {{ __('railsky.labels.save') }}
                    </button>
                </div>
            </div>
        @endif

        {{-- ===== SELECT STATION PROMPT ===== --}}
        @if($staffedStations->count() > 1 && !$this->selectedStationConfigId)
            <div class="py-10 text-center text-gray-500">
                {{ __('railsky.zlb.messages.select_station') }}
            </div>
        @elseif($this->selectedStationConfigId)

            {{-- ===== FILTER TOOLBAR ===== --}}
            <div class="flex items-center gap-3 flex-wrap text-sm">

                {{-- Toggle invalidated --}}
                <button wire:click="toggleInvalidated"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded border text-xs font-medium transition-colors
                            {{ $showAllInvalidated
                                ? 'bg-amber-100 border-amber-300 text-amber-800 dark:bg-amber-900/30 dark:border-amber-700 dark:text-amber-300'
                                : 'bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400' }}">
                    <x-heroicon-o-eye class="h-3.5 w-3.5" />
                    {{ $showAllInvalidated ? 'Alle ungültigen ausblenden' : 'Ungültige Einträge anzeigen' }}
                </button>

                {{-- Date range filter --}}
                <div class="flex items-center gap-2">
                    <span class="text-xs text-gray-500">von</span>
                    <input wire:model.live="filterFrom" type="date"
                           class="border rounded px-2 py-1 text-xs dark:bg-gray-800 dark:border-gray-600">
                    <span class="text-xs text-gray-500">bis</span>
                    <input wire:model.live="filterTo" type="date"
                           class="border rounded px-2 py-1 text-xs dark:bg-gray-800 dark:border-gray-600">
                    @if($filterFrom || $filterTo)
                        <button wire:click="clearDateFilter"
                                class="text-xs text-red-500 hover:text-red-700 underline">
                            × Filter zurücksetzen
                        </button>
                    @endif
                </div>

                <span class="ml-auto text-xs text-gray-400">
                    {{ $entries->count() }} Einträge
                </span>
            </div>

            {{-- ===== ENTRIES TABLE ===== --}}
            <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-lg shadow overflow-hidden">
                <table class="min-w-full text-sm border-collapse">
                    <thead class="bg-gray-100 dark:bg-gray-700 text-xs">
                        <tr class="border-b dark:border-gray-600">
                            <th class="px-3 py-2 text-left font-semibold border-r dark:border-gray-600 w-20">Datum</th>
                            <th class="px-3 py-2 text-left font-semibold border-r dark:border-gray-600">
                                {{ __('railsky.zlb.labels.wortlaut') }}
                            </th>
                            <th class="px-3 py-2 text-left font-semibold border-r dark:border-gray-600 w-40">
                                {{ __('railsky.zlb.labels.abgabe_durch') }}
                            </th>
                            <th colspan="2" class="px-3 py-2 text-center font-semibold border-r dark:border-gray-600 w-20">
                                {{ __('railsky.zlb.labels.time') }}
                            </th>
                            <th class="px-3 py-2 text-left font-semibold border-r dark:border-gray-600 w-40">
                                {{ __('railsky.zlb.labels.annahme_durch') }}
                            </th>
                            <th class="px-2 py-2 text-center font-semibold w-24">
                                {{ __('railsky.labels.actions') }}
                            </th>
                        </tr>
                        <tr class="border-b dark:border-gray-600 text-gray-500 dark:text-gray-400">
                            <th class="border-r dark:border-gray-600"></th>
                            <th class="border-r dark:border-gray-600"></th>
                            <th class="border-r dark:border-gray-600"></th>
                            <th class="px-2 py-0.5 text-center font-normal border-r dark:border-gray-600 w-10">U</th>
                            <th class="px-2 py-0.5 text-center font-normal border-r dark:border-gray-600 w-10">M</th>
                            <th class="border-r dark:border-gray-600"></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">

                        @php $lastDate = null; @endphp

                        @forelse($entries as $entry)
                            @php $entryDate = $entry->telephoneBook->date->format('d.m.Y'); @endphp

                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50
                                {{ $entry->isInvalidated() ? 'opacity-50' : '' }}">

                                {{-- Date (only shown when it changes) --}}
                                <td class="px-3 py-2 border-r dark:border-gray-600 text-xs text-gray-500 whitespace-nowrap">
                                    @if($entryDate !== $lastDate)
                                        {{ $entryDate }}
                                        @php $lastDate = $entryDate; @endphp
                                    @endif
                                </td>

                                {{-- Wortlaut --}}
                                <td class="px-3 py-2 border-r dark:border-gray-600 max-w-sm">
                                    <p class="{{ $entry->isInvalidated() ? 'line-through italic text-gray-400' : '' }}"
                                       title="{{ $entry->message_text }}">
                                        {{ $entry->message_text }}
                                    </p>
                                    @if($entry->isInvalidated())
                                        <p class="text-xs text-red-500 mt-0.5 not-italic no-underline">
                                            ⛔ {{ $entry->invalidation_reason }}
                                            ({{ $entry->invalidated_at?->format('H:i') }})
                                        </p>
                                    @endif
                                </td>

                                {{-- Abgabe durch --}}
                                <td class="px-3 py-2 border-r dark:border-gray-600 whitespace-nowrap">
                                    {{ $entry->conversation_partner }}
                                </td>

                                {{-- Zeit: U --}}
                                <td class="px-2 py-2 border-r dark:border-gray-600 text-center font-mono font-semibold">
                                    {{ sprintf('%02d', $entry->time_hour) }}
                                </td>

                                {{-- Zeit: M --}}
                                <td class="px-2 py-2 border-r dark:border-gray-600 text-center font-mono font-semibold">
                                    {{ sprintf('%02d', $entry->time_minute) }}
                                </td>

                                {{-- Annahme durch --}}
                                <td class="px-3 py-2 border-r dark:border-gray-600 whitespace-nowrap text-gray-600 dark:text-gray-400">
                                    {{ $entry->notes ?? '—' }}
                                </td>

                                {{-- Actions --}}
                                <td class="px-2 py-2 text-center">
                                    @if($entry->isValid())
                                        @if($this->invalidatingEntryId === $entry->id)
                                            <div class="text-left space-y-1">
                                                <input wire:model="invalidationReason" type="text"
                                                       class="border rounded px-2 py-1 text-xs w-40 dark:bg-gray-700 dark:border-gray-600"
                                                       placeholder="{{ __('railsky.zlb.labels.invalidation_reason') }}">
                                                <div class="flex gap-1">
                                                    <button wire:click="confirmInvalidation"
                                                            class="px-2 py-1 text-xs bg-red-600 text-white rounded hover:bg-red-700">
                                                        ⛔ {{ __('railsky.labels.confirm') }}
                                                    </button>
                                                    <button wire:click="cancelInvalidation"
                                                            class="px-2 py-1 text-xs bg-gray-200 dark:bg-gray-600 rounded">
                                                        {{ __('railsky.labels.cancel') }}
                                                    </button>
                                                </div>
                                            </div>
                                        @else
                                            <button wire:click="startInvalidation({{ $entry->id }})"
                                                    class="text-xs text-red-500 hover:text-red-700 underline">
                                                {{ __('railsky.zlb.actions.invalidate') }}
                                            </button>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-gray-400 text-sm">
                                    {{ __('railsky.zlb.messages.no_telephone_entries') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @endif {{-- selectedStationConfigId --}}

        @endif {{-- config found --}}

    </div>

</x-filament-panels::page>
