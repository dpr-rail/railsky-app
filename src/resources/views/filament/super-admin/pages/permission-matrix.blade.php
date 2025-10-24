<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Header Actions --}}
        <div class="flex justify-between items-center">
            <div>
                <h2 class="text-2xl font-bold">Module/Feature Permission Matrix</h2>
                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                    Define which modules and features have access to which resources
                </p>
            </div>
            <x-filament::button wire:click="refreshResources" icon="heroicon-o-arrow-path">
                Refresh Resources
            </x-filament::button>
        </div>

        @if(empty($billableItems))
            <x-filament::card>
                <div class="text-center py-12">
                    <div class="text-gray-400 dark:text-gray-600 mb-4">
                        <svg class="mx-auto h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">No Billable Items found</h3>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        Please create some modules or features first.
                    </p>
                </div>
            </x-filament::card>
        @elseif(empty($resources))
            <x-filament::card>
                <div class="text-center py-12">
                    <div class="text-gray-400 dark:text-gray-600 mb-4">
                        <svg class="mx-auto h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">No Resources discovered</h3>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        Click "Refresh Resources" to discover Filament Resources and Pages.
                    </p>
                </div>
            </x-filament::card>
        @else
            {{-- Permission Matrix Table --}}
            <div class="overflow-x-auto">
                <div class="min-w-full align-middle">
                    <x-filament::card class="p-0">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-800/50">
                                    <tr>
                                        <th scope="col" class="sticky left-0 z-10 bg-gray-50 dark:bg-gray-800/50 px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider border-r border-gray-200 dark:border-gray-700">
                                            Resource / Module·Feature
                                        </th>
                                        @foreach($billableItems as $item)
                                            <th scope="col" class="px-3 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider min-w-[120px]">
                                                <div class="flex flex-col items-center space-y-1">
                                                    <div class="font-semibold">{{ $item['name'] }}</div>
                                                    <div class="text-[10px] text-gray-400">
                                                        @if($item['item_type'] === 'module')
                                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                                                Module
                                                            </span>
                                                        @else
                                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200">
                                                                Feature
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="flex space-x-1 mt-1">
                                                        <button
                                                            wire:click="bulkGrantModule('{{ $item['code'] }}')"
                                                            class="text-xs text-green-600 hover:text-green-800 dark:text-green-400 dark:hover:text-green-300"
                                                            title="Grant all"
                                                        >
                                                            Grant All
                                                        </button>
                                                        <span class="text-gray-300">|</span>
                                                        <button
                                                            wire:click="bulkRevokeModule('{{ $item['code'] }}')"
                                                            class="text-xs text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300"
                                                            title="Revoke all"
                                                        >
                                                            Revoke All
                                                        </button>
                                                    </div>
                                                </div>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach($resources as $groupName => $groupResources)
                                        {{-- Group Header --}}
                                        <tr class="bg-gray-100 dark:bg-gray-800">
                                            <td colspan="{{ count($billableItems) + 1 }}" class="px-6 py-2 text-sm font-semibold text-gray-900 dark:text-white">
                                                {{ $groupName ?: 'Ungrouped' }}
                                            </td>
                                        </tr>

                                        {{-- Resources in Group --}}
                                        @foreach($groupResources as $resource)
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                                <td class="sticky left-0 z-10 bg-white dark:bg-gray-900 px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white border-r border-gray-200 dark:border-gray-700">
                                                    <div class="flex items-center space-x-2">
                                                        <span>{{ $resource['resource_name'] }}</span>
                                                        @if($resource['is_system_resource'])
                                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                                                System
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                                        {{ $resource['resource_type'] }}
                                                    </div>
                                                </td>

                                                @foreach($billableItems as $item)
                                                    @php
                                                        $key = $item['code'] . '_' . $resource['id'];
                                                        $hasPermission = isset($permissions[$key]) && $permissions[$key];
                                                    @endphp
                                                    <td class="px-3 py-4 whitespace-nowrap text-center">
                                                        @if($resource['is_system_resource'])
                                                            <span class="text-gray-400 dark:text-gray-600" title="System resource - always accessible">
                                                                <svg class="w-5 h-5 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                                </svg>
                                                            </span>
                                                        @else
                                                            <input
                                                                type="checkbox"
                                                                wire:click="togglePermission('{{ $item['code'] }}', {{ $resource['id'] }})"
                                                                {{ $hasPermission ? 'checked' : '' }}
                                                                class="w-5 h-5 text-primary-600 border-gray-300 rounded focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-700 cursor-pointer"
                                                            />
                                                        @endif
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </x-filament::card>
                </div>
            </div>

            {{-- Legend --}}
            <x-filament::card>
                <div class="flex items-center space-x-6 text-sm">
                    <div class="font-semibold text-gray-700 dark:text-gray-300">Legend:</div>
                    <div class="flex items-center space-x-2">
                        <input type="checkbox" checked disabled class="w-4 h-4">
                        <span class="text-gray-600 dark:text-gray-400">Access granted</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <input type="checkbox" disabled class="w-4 h-4">
                        <span class="text-gray-600 dark:text-gray-400">Access denied</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                            System
                        </span>
                        <span class="text-gray-600 dark:text-gray-400">No subscription required</span>
                    </div>
                </div>
            </x-filament::card>
        @endif
    </div>
</x-filament-panels::page>
