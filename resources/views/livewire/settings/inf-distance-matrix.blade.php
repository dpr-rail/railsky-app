<div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <div class="flex flex-wrap items-center gap-3 px-6 py-4 border-b border-gray-200 dark:border-gray-700">
        <div class="flex-1 min-w-0">
            <h3 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('railsky.infrastructure.pricing.distance_table.label') }}</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ __('railsky.infrastructure.pricing.messages.matrix_help') }}</p>
        </div>
        <select wire:model.live="lineId" class="fi-input rounded-lg border-gray-300 text-sm dark:bg-gray-800 dark:border-gray-600">
            @foreach($lines as $id => $name)
                <option value="{{ $id }}">{{ $name }}</option>
            @endforeach
        </select>
        <x-filament::button color="gray" icon="heroicon-o-calculator" wire:click="calculate"
            wire:confirm="{{ __('railsky.infrastructure.pricing.messages.matrix_calculate_confirm') }}">
            {{ __('railsky.infrastructure.pricing.messages.generate_distances') }}
        </x-filament::button>
        <x-filament::button icon="heroicon-o-check" wire:click="save">{{ __('railsky.infrastructure.pricing.messages.matrix_save') }}</x-filament::button>
    </div>

    <div class="overflow-auto max-h-[70vh] p-4">
        @if($points->count() < 2)
            <p class="text-sm text-gray-500">{{ __('railsky.infrastructure.pricing.messages.matrix_no_points') }}</p>
        @else
            <table class="text-xs border-separate border-spacing-0">
                <thead>
                    <tr>
                        <th class="sticky top-0 left-0 z-20 bg-white dark:bg-gray-900 border-b border-r border-gray-200 dark:border-gray-700"></th>
                        @foreach($points as $col)
                            <th class="sticky top-0 z-10 bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-700 px-2 py-2 font-medium text-gray-700 dark:text-gray-300 whitespace-nowrap min-w-24 text-center"
                                title="{{ $col->name }}">{{ $col->code ?: $col->name }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($points as $row)
                        <tr>
                            <th class="sticky left-0 z-10 bg-white dark:bg-gray-900 border-r border-gray-200 dark:border-gray-700 px-3 py-1 text-left font-medium text-gray-700 dark:text-gray-300 whitespace-nowrap">{{ $row->name }}</th>
                            @foreach($points as $col)
                                <td class="p-0.5 border-b border-gray-100 dark:border-gray-800 {{ $row->id === $col->id ? 'bg-gray-100 dark:bg-gray-800' : '' }}">
                                    @if($row->id !== $col->id)
                                        <input type="text" inputmode="decimal" wire:model.blur="matrix.{{ $row->id }}.{{ $col->id }}"
                                            class="w-24 rounded border-gray-300 px-2 py-1 text-right text-xs dark:bg-gray-800 dark:border-gray-600" placeholder="km">
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
