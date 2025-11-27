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
                                        <th scope="col" class="sticky left-0 z-10 bg-gray-50 dark:bg-gray-800/50 px-4 py-2 text-left font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider border-r-2 border-gray-300 dark:border-gray-600" style="font-size: 10px;">
                                            Resource / Module·Feature
                                        </th>
                                        @php $columnIndex = 0; @endphp
                                        @foreach($billableItems as $moduleCode => $moduleData)
                                            {{-- Module Column --}}
                                            @php
                                                $module = $moduleData['module'];
                                                $isEven = $columnIndex % 2 === 0;
                                                $columnIndex++;
                                            @endphp
                                            <th scope="col" class="px-2 py-2 text-center font-medium text-gray-700 dark:text-gray-300 uppercase tracking-tight" style="vertical-align: middle; font-size: 10px; min-width: 100px; background-color: {{ $isEven ? '#bfdbfe' : '#e5e7eb' }};">
                                                <div class="flex flex-col items-center space-y-1">
                                                    <div class="font-bold" style="font-size: 11px;">{{ $module['name'] }}</div>
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded font-semibold bg-blue-600 text-white dark:bg-blue-700" style="font-size: 9px;">
                                                        Module
                                                    </span>
                                                    <div class="flex space-x-0.5 mt-0.5">
                                                        <button
                                                            wire:click="bulkGrantModule('{{ $module['code'] }}')"
                                                            class="font-medium text-green-600 hover:text-green-800 dark:text-green-400 dark:hover:text-green-300"
                                                            style="font-size: 9px;"
                                                            title="Grant all"
                                                        >
                                                            Grant
                                                        </button>
                                                        <span class="text-gray-400" style="font-size: 9px;">|</span>
                                                        <button
                                                            wire:click="bulkRevokeModule('{{ $module['code'] }}')"
                                                            class="font-medium text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300"
                                                            style="font-size: 9px;"
                                                            title="Revoke all"
                                                        >
                                                            Revoke
                                                        </button>
                                                    </div>
                                                </div>
                                            </th>

                                            {{-- Features of this Module --}}
                                            @foreach($moduleData['features'] as $feature)
                                                @php
                                                    $isEven = $columnIndex % 2 === 0;
                                                    $columnIndex++;
                                                @endphp
                                                <th scope="col" class="px-2 py-2 text-center font-medium text-gray-700 dark:text-gray-300 uppercase tracking-tight" style="vertical-align: middle; font-size: 10px; min-width: 100px; background-color: {{ $isEven ? '#bfdbfe' : '#e5e7eb' }};">
                                                    <div class="flex flex-col items-center space-y-1">
                                                        <div class="font-bold" style="font-size: 11px;">{{ $feature['name'] }}</div>
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded font-semibold bg-purple-600 text-white dark:bg-purple-700" style="font-size: 9px;">
                                                            Feature
                                                        </span>
                                                        <div class="flex space-x-0.5 mt-0.5">
                                                            <button
                                                                wire:click="bulkGrantModule('{{ $feature['code'] }}')"
                                                                class="font-medium text-green-600 hover:text-green-800 dark:text-green-400 dark:hover:text-green-300"
                                                                style="font-size: 9px;"
                                                                title="Grant all"
                                                            >
                                                                Grant
                                                            </button>
                                                            <span class="text-gray-400" style="font-size: 9px;">|</span>
                                                            <button
                                                                wire:click="bulkRevokeModule('{{ $feature['code'] }}')"
                                                                class="font-medium text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300"
                                                                style="font-size: 9px;"
                                                                title="Revoke all"
                                                            >
                                                                Revoke
                                                            </button>
                                                        </div>
                                                    </div>
                                                </th>
                                            @endforeach
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                                    @php $rowIndex = 0; @endphp
                                    @foreach($resources as $groupName => $groupResources)
                                        {{-- Group Header --}}
                                        <tr class="bg-gray-100 dark:bg-gray-800">
                                            <td colspan="999" class="px-6 py-2 text-sm font-semibold text-gray-900 dark:text-white">
                                                {{ $groupName ?: 'Ungrouped' }}
                                            </td>
                                        </tr>

                                        {{-- Resources in Group --}}
                                        @foreach($groupResources as $resource)
                                            @php
                                                $isEvenRow = $rowIndex % 2 === 0;
                                                $rowIndex++;
                                            @endphp
                                            <tr class="hover:bg-blue-50 dark:hover:bg-blue-950/30">
                                                <td class="sticky left-0 z-10 px-3 py-2 font-medium text-gray-900 dark:text-white border-r-2 border-gray-300 dark:border-gray-600" style="vertical-align: middle; font-size: 11px; background-color: {{ $isEvenRow ? '#ffffff' : '#f3f4f6' }};">
                                                    <div class="flex items-center space-x-1.5">
                                                        <span class="whitespace-nowrap">{{ $resource['resource_name'] }}</span>
                                                        @if($resource['is_system_resource'])
                                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded font-medium bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300" style="font-size: 9px;">
                                                                System
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="text-gray-500 dark:text-gray-400 mt-0.5" style="font-size: 9px;">
                                                        {{ $resource['resource_type'] }}
                                                    </div>
                                                </td>

                                                @php $columnIndex = 0; @endphp
                                                @foreach($billableItems as $moduleCode => $moduleData)
                                                    {{-- Module Column --}}
                                                    @php
                                                        $module = $moduleData['module'];
                                                        $key = $module['code'] . '_' . $resource['id'];
                                                        $hasPermission = isset($permissions[$key]) && $permissions[$key];
                                                        $isEvenCol = $columnIndex % 2 === 0;
                                                        $columnIndex++;
                                                        // Combine row and column banding colors
                                                        if ($isEvenRow && $isEvenCol) {
                                                            $bgColor = '#dbeafe'; // light blue
                                                        } elseif ($isEvenRow && !$isEvenCol) {
                                                            $bgColor = '#ffffff'; // white
                                                        } elseif (!$isEvenRow && $isEvenCol) {
                                                            $bgColor = '#bfdbfe'; // darker blue
                                                        } else {
                                                            $bgColor = '#f3f4f6'; // gray
                                                        }
                                                    @endphp
                                                    <td class="px-2 py-2" style="vertical-align: middle; text-align: center; background-color: {{ $bgColor }};">
                                                        @if($resource['is_system_resource'])
                                                            <span class="text-gray-400 dark:text-gray-600 font-bold" style="font-size: 10px;" title="System resource - always accessible">
                                                                —
                                                            </span>
                                                        @else
                                                            <input
                                                                type="checkbox"
                                                                wire:click="togglePermission('{{ $module['code'] }}', {{ $resource['id'] }})"
                                                                {{ $hasPermission ? 'checked' : '' }}
                                                                class="w-4 h-4 text-primary-600 border-gray-300 rounded focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-700 cursor-pointer"
                                                                style="margin: 0 auto; display: inline-block;"
                                                            />
                                                        @endif
                                                    </td>

                                                    {{-- Features of this Module --}}
                                                    @foreach($moduleData['features'] as $feature)
                                                        @php
                                                            $key = $feature['code'] . '_' . $resource['id'];
                                                            $hasPermission = isset($permissions[$key]) && $permissions[$key];
                                                            $isEvenCol = $columnIndex % 2 === 0;
                                                            $columnIndex++;
                                                            // Combine row and column banding colors
                                                            if ($isEvenRow && $isEvenCol) {
                                                                $bgColor = '#dbeafe'; // light blue
                                                            } elseif ($isEvenRow && !$isEvenCol) {
                                                                $bgColor = '#ffffff'; // white
                                                            } elseif (!$isEvenRow && $isEvenCol) {
                                                                $bgColor = '#bfdbfe'; // darker blue
                                                            } else {
                                                                $bgColor = '#f3f4f6'; // gray
                                                            }
                                                        @endphp
                                                        <td class="px-2 py-2" style="vertical-align: middle; text-align: center; background-color: {{ $bgColor }};">
                                                            @if($resource['is_system_resource'])
                                                                <span class="text-gray-400 dark:text-gray-600 font-bold" style="font-size: 10px;" title="System resource - always accessible">
                                                                    —
                                                                </span>
                                                            @else
                                                                <input
                                                                    type="checkbox"
                                                                    wire:click="togglePermission('{{ $feature['code'] }}', {{ $resource['id'] }})"
                                                                    {{ $hasPermission ? 'checked' : '' }}
                                                                    class="w-4 h-4 text-primary-600 border-gray-300 rounded focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-700 cursor-pointer"
                                                                    style="margin: 0 auto; display: inline-block;"
                                                                />
                                                            @endif
                                                        </td>
                                                    @endforeach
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
                    <div class="flex items-center space-x-2">
                        <div class="w-8 h-4 bg-blue-50/50 dark:bg-blue-950/20 border border-gray-200 dark:border-gray-700 rounded"></div>
                        <span class="text-gray-600 dark:text-gray-400">Banded columns</span>
                    </div>
                </div>
            </x-filament::card>
        @endif
    </div>
</x-filament-panels::page>
