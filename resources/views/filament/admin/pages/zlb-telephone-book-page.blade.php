<x-filament-panels::page>

    @php
        $configurations = $this->getConfigurations();
        $configuration  = $this->getSelectedConfiguration();
        $book           = $this->getSelectedBook();

        // Only staffed stations are relevant for Betriebsstelle selection
        $staffedStations = $configuration
            ? $configuration->stationConfigs->filter(fn ($s) => $s->is_staffed)->values()
            : collect();
    @endphp

    <div class="space-y-4">

        {{-- ===== PAGE HEADER ===== --}}
        <div class="flex items-center gap-4 flex-wrap">

            {{-- Configuration: shown as label when single, selector when multiple --}}
            @if($configurations->count() > 1)
                <select wire:change="selectConfiguration($event.target.value)"
                        class="border rounded px-3 py-2 text-sm dark:bg-gray-800 dark:border-gray-600">
                    <option value="">{{ __('railsky.zlb.labels.select_configuration') }}</option>
                    @foreach($configurations as $config)
                        <option value="{{ $config->id }}" {{ $this->selectedConfigurationId == $config->id ? 'selected' : '' }}>
                            {{ $config->name }}
                        </option>
                    @endforeach
                </select>
            @elseif($configurations->count() === 1)
                <span class="font-semibold text-sm">{{ $configurations->first()->name }}</span>
            @endif

            {{-- Betriebsstelle: only shown when multiple staffed stations exist --}}
            @if($configuration && $staffedStations->count() > 1)
                <select wire:change="selectStation($event.target.value)"
                        class="border rounded px-3 py-2 text-sm dark:bg-gray-800 dark:border-gray-600">
                    <option value="">{{ __('railsky.zlb.labels.select_station') }}</option>
                    @foreach($staffedStations as $station)
                        <option value="{{ $station->id }}" {{ $this->selectedStationConfigId == $station->id ? 'selected' : '' }}>
                            {{ $station->station_name }}
                        </option>
                    @endforeach
                </select>
            @elseif($configuration && $staffedStations->count() === 1)
                {{-- Single staffed station: auto-selected, shown as label --}}
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ $staffedStations->first()->station_name }}
                </span>
            @endif

            {{-- Book date badge --}}
            @if($book)
                <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium
                    bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                    ● {{ $book->date->format('d.m.Y') }}
                </span>
            @endif

            {{-- + Neuer Eintrag button --}}
            @if($book)
                <div class="ml-auto">
                    <button wire:click="openEntryForm"
                            class="px-3 py-2 bg-blue-600 text-white rounded text-sm hover:bg-blue-700">
                        + {{ __('railsky.zlb.actions.new_entry') }}
                    </button>
                </div>
            @endif
        </div>

        {{-- ===== ENTRY FORM ===== --}}
        @if($showEntryForm && $book)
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

        {{-- ===== ENTRIES TABLE ===== --}}
        @if($book)
            <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-lg shadow overflow-hidden">
                <table class="min-w-full text-sm border-collapse">
                    <thead class="bg-gray-100 dark:bg-gray-700 text-xs">
                        <tr class="border-b dark:border-gray-600">
                            {{-- Column 1: Wortlaut des Gesprächs --}}
                            <th class="px-3 py-2 text-left font-semibold border-r dark:border-gray-600">
                                {{ __('railsky.zlb.labels.wortlaut') }}
                            </th>
                            {{-- Column 2: Abgabe durch --}}
                            <th class="px-3 py-2 text-left font-semibold border-r dark:border-gray-600 w-40">
                                {{ __('railsky.zlb.labels.abgabe_durch') }}
                            </th>
                            {{-- Column 3: Zeit (U / M sub-columns) --}}
                            <th colspan="2" class="px-3 py-2 text-center font-semibold border-r dark:border-gray-600 w-20">
                                {{ __('railsky.zlb.labels.time') }}
                            </th>
                            {{-- Column 4: Annahme durch --}}
                            <th class="px-3 py-2 text-left font-semibold border-r dark:border-gray-600 w-40">
                                {{ __('railsky.zlb.labels.annahme_durch') }}
                            </th>
                            {{-- Actions --}}
                            <th class="px-2 py-2 text-center font-semibold w-24">
                                {{ __('railsky.labels.actions') }}
                            </th>
                        </tr>
                        {{-- Zeit sub-column labels U / M --}}
                        <tr class="border-b dark:border-gray-600 text-gray-500 dark:text-gray-400">
                            <th class="border-r dark:border-gray-600"></th>
                            <th class="border-r dark:border-gray-600"></th>
                            <th class="px-2 py-0.5 text-center font-normal border-r dark:border-gray-600 w-10">U</th>
                            <th class="px-2 py-0.5 text-center font-normal border-r dark:border-gray-600 w-10">M</th>
                            <th class="border-r dark:border-gray-600"></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        @forelse($book->entries->sortBy('sequence_number') as $entry)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50
                                {{ $entry->isInvalidated() ? 'opacity-40' : '' }}">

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
                                <td colspan="6" class="py-10 text-center text-gray-400 text-sm">
                                    {{ __('railsky.zlb.messages.no_telephone_entries') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @elseif($configuration && $staffedStations->count() > 1 && !$this->selectedStationConfigId)
            <div class="py-10 text-center text-gray-500">
                {{ __('railsky.zlb.messages.select_station') }}
            </div>
        @elseif(!$configuration)
            <div class="py-10 text-center text-gray-500">
                {{ __('railsky.zlb.messages.select_configuration') }}
            </div>
        @endif

    </div>

</x-filament-panels::page>
