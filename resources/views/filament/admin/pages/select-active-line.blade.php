<x-filament-panels::page>
    <div class="space-y-4">
        <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ __('railsky.pages.user_profile.active_line_description') }}
        </p>

        <div class="grid gap-3">
            @foreach($this->getAccessibleLines() as $line)
                <button
                    wire:click="selectLine({{ $line->id }})"
                    class="flex items-center gap-4 p-4 rounded-lg border transition-all
                        {{ $activeLineId === $line->id
                            ? 'border-primary-500 bg-primary-50 dark:bg-primary-950'
                            : 'border-gray-200 dark:border-gray-700 hover:border-primary-300 dark:hover:border-primary-700 hover:bg-gray-50 dark:hover:bg-gray-800'
                        }}"
                >
                    <div class="flex-shrink-0">
                        @if($activeLineId === $line->id)
                            <x-heroicon-s-check-circle class="w-6 h-6 text-primary-500" />
                        @else
                            <x-heroicon-o-arrow-path-rounded-square class="w-6 h-6 text-gray-400" />
                        @endif
                    </div>

                    <div class="flex-1 text-left">
                        <div class="font-medium text-gray-900 dark:text-white">
                            {{ $line->code }} - {{ $line->name }}
                        </div>
                        @if($line->effective_length_km)
                            <div class="text-sm text-gray-500 dark:text-gray-400">
                                {{ number_format($line->effective_length_km, 1, ',', '.') }} km
                            </div>
                        @endif
                    </div>

                    @if($activeLineId === $line->id)
                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-primary-100 text-primary-700 dark:bg-primary-900 dark:text-primary-300">
                            {{ __('railsky.labels.active') }}
                        </span>
                    @endif
                </button>
            @endforeach
        </div>

        @if($this->getAccessibleLines()->isEmpty())
            <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                <x-heroicon-o-exclamation-triangle class="w-12 h-12 mx-auto mb-4 text-yellow-500" />
                <p>{{ __('railsky.infrastructure.line_switcher.no_lines') }}</p>
            </div>
        @endif
    </div>
</x-filament-panels::page>
