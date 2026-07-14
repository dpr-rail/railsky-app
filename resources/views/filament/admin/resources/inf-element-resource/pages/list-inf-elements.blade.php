<x-filament-panels::page>
    <div class="flex flex-col lg:flex-row gap-3 items-start">
        {{-- Element Type Filter Tree --}}
        <div class="w-full lg:w-64 flex-shrink-0 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="p-2 border-b border-gray-200 dark:border-gray-700 flex gap-2">
                <button
                    wire:click="showAllElementTypes"
                    class="flex-1 px-2 py-1.5 text-xs bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 rounded text-gray-700 dark:text-gray-300"
                >
                    {{ __('railsky.infrastructure.filters.show_all') }}
                </button>
                <button
                    wire:click="hideAllElementTypes"
                    class="flex-1 px-2 py-1.5 text-xs bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 rounded text-gray-700 dark:text-gray-300"
                >
                    {{ __('railsky.infrastructure.filters.hide_all') }}
                </button>
            </div>

            <div class="p-2 max-h-[32rem] overflow-y-auto" wire:loading.class="opacity-50">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-2 px-1">
                    {{ __('railsky.infrastructure.labels.element_type') }}
                </p>

                @foreach($elementTypesTree as $node)
                    @include('filament.admin.resources.inf-element-resource.pages.partials.element-type-tree-node', ['node' => $node, 'depth' => 0])
                @endforeach
            </div>
        </div>

        {{-- Elements Table --}}
        <div class="flex-1 min-w-0 w-full">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
