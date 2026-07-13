@php
    $statusBg = [
        'rejected' => 'bg-red-500',
        'pending' => 'bg-yellow-500',
        'confirmed' => 'bg-green-500',
    ];
    $selectedRow = $this->getSelectedRow();
    $selectedSections = $this->getSelectedRowSections();
    $maxSlotRows = collect($selectedSections)->max(fn ($s) => count($s['slots'])) ?? 0;
@endphp

<div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <div class="fi-section-header flex items-center justify-between gap-x-3 px-6 py-4 border-b border-gray-200 dark:border-gray-700">
        <div>
            <h3 class="text-base font-semibold leading-6 text-gray-950 dark:text-white">{{ __('railsky.training.deployment_matrix.title') }}</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                {{ __('railsky.training.help.matrix_click_instructions') }}
            </p>
        </div>
        {{ $this->recordLearningAction }}
    </div>

    <div class="flex flex-col md:flex-row">
        {{-- Left: overview list, grouped by route/location --}}
        <div class="md:w-96 flex-shrink-0 border-b md:border-b-0 md:border-r border-gray-200 dark:border-gray-700 max-h-[32rem] overflow-y-auto">
            <p class="px-3 py-2 text-xs text-gray-400 dark:text-gray-500 border-b border-gray-100 dark:border-gray-800">
                {{ __('railsky.training.help.matrix_fill_note_prefix') }}
                {{ __('railsky.training.deployment_matrix.matrix_color_legend_note') }}
            </p>
            @forelse($matrix as $node)
                @php $nodeRows = collect($overviewRows)->where('node_key', $node['key']); @endphp
                @if($nodeRows->isNotEmpty())
                    <div class="px-3 py-1.5 bg-gray-50 dark:bg-gray-800 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 sticky top-0">
                        {{ $node['label'] }}
                    </div>
                    @foreach($nodeRows as $row)
                        @php
                            $isSelected = $row['key'] === $selectedRowKey;
                            $isComplete = $row['total_count'] > 0 && $row['completed_count'] >= $row['total_count'];
                        @endphp
                        <button
                            type="button"
                            wire:click="selectRow('{{ $row['key'] }}')"
                            class="w-full text-left px-3 py-2 flex items-center justify-between gap-2 border-l-2 transition-colors
                                {{ $isSelected
                                    ? 'border-primary-500 bg-primary-50 dark:bg-primary-950/40'
                                    : 'border-transparent hover:bg-gray-50 dark:hover:bg-gray-800' }}"
                        >
                            <span class="text-sm text-gray-700 dark:text-gray-200 truncate">
                                {{ $row['lut_name'] }}
                                @if(str_starts_with($row['node_key'], 'route_'))
                                    <span class="text-gray-400 dark:text-gray-500">— {{ $row['direction'] === 'outbound' ? __('railsky.training.labels.outbound_short') : __('railsky.training.labels.return_short') }}</span>
                                @endif
                            </span>

                            <span class="flex items-center gap-1 flex-shrink-0">
                                <span class="flex items-center gap-px">
                                    @foreach($row['slot_states'] as $slot)
                                        <span class="relative inline-block h-3.5 w-3.5 rounded-sm border border-gray-300 dark:border-gray-600 overflow-hidden">
                                            @if($slot['status'] !== 'empty')
                                                <span class="absolute inset-x-0 bottom-0 {{ $statusBg[$slot['status']] }}" style="height: {{ $slot['fill_fraction'] * 100 }}%"></span>
                                            @endif
                                        </span>
                                    @endforeach
                                </span>
                                <span class="text-xs text-gray-400 dark:text-gray-500 whitespace-nowrap">
                                    {{ $row['completed_count'] }}/{{ $row['total_count'] }}
                                    @if($isComplete) <span class="text-green-600 dark:text-green-400">✓</span> @endif
                                </span>
                            </span>
                        </button>
                    @endforeach
                @endif
            @empty
                <p class="text-sm text-gray-400 p-4">{{ __('railsky.training.deployment_matrix.no_requirements_for_assignment') }}</p>
            @endforelse
        </div>

        {{-- Right: detail matrix for the selected row --}}
        <div class="flex-1 min-w-0 p-4 overflow-x-auto">
            @if($selectedRow)
                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">
                    {{ $selectedRow['node_label'] }} — {{ $selectedRow['lut_name'] }}
                    @if(str_starts_with($selectedRow['node_key'], 'route_'))
                        — {{ $selectedRow['direction'] === 'outbound' ? __('railsky.training.labels.outbound_full') : __('railsky.training.labels.return') }}
                    @endif
                    <span class="text-gray-400 dark:text-gray-500 font-normal">({{ $selectedRow['completed_count'] }}/{{ $selectedRow['total_count'] }})</span>
                </h4>

                <table class="border-collapse text-sm">
                    <thead>
                        <tr>
                            <th class="px-2 py-1 text-left text-xs font-normal text-gray-400"></th>
                            @foreach($selectedSections as $section)
                                <th class="px-2 py-1 text-center text-xs font-medium text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                    {{ $section['section_name'] ?? __('railsky.training.deployment_matrix.overall_fallback') }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @for($i = 0; $i < $maxSlotRows; $i++)
                            <tr>
                                <td class="px-2 py-1 text-xs text-gray-400">{{ $i + 1 }}</td>
                                @foreach($selectedSections as $section)
                                    <td class="px-2 py-1 text-center">
                                        @if($i < $section['required_repetitions'])
                                            @php
                                                $itemId = $section['assignment_route_location_item_id'];
                                                $slot = $section['slots'][$i] ?? null;
                                                $slotSelected = isset($selectedSlots["{$itemId}:{$i}"]);
                                            @endphp
                                            <button
                                                type="button"
                                                wire:click="toggleSlot({{ $itemId }}, {{ $i }})"
                                                @class([
                                                    'h-6 w-6 rounded-md cursor-pointer',
                                                    'bg-gray-100 dark:bg-gray-800 border border-gray-300 dark:border-gray-600' => is_null($slot['record'] ?? null),
                                                    'bg-yellow-500 dark:bg-yellow-600' => ($slot['record']['status'] ?? null) === 'pending_confirmation',
                                                    'bg-green-600 dark:bg-green-500' => ($slot['record']['status'] ?? null) === 'confirmed',
                                                    'bg-red-500 dark:bg-red-500' => ($slot['record']['status'] ?? null) === 'rejected',
                                                    'ring-2 ring-blue-500 ring-offset-1 dark:ring-offset-gray-900' => $slotSelected,
                                                ])
                                                title="{{ ($slot['record']['status'] ?? null) ? __('railsky.training.status.'.$slot['record']['status']) : __('railsky.training.status.open') }}"
                                            ></button>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endfor
                    </tbody>
                </table>

                <div class="flex items-center gap-4 text-xs text-gray-500 dark:text-gray-400 mt-3">
                    <span class="flex items-center gap-1"><span class="h-3 w-3 rounded bg-gray-100 dark:bg-gray-800 border border-gray-300 dark:border-gray-600 inline-block"></span> {{ __('railsky.training.status.open') }}</span>
                    <span class="flex items-center gap-1"><span class="h-3 w-3 rounded bg-yellow-500 dark:bg-yellow-600 inline-block"></span> {{ __('railsky.training.status.pending_confirmation') }}</span>
                    <span class="flex items-center gap-1"><span class="h-3 w-3 rounded bg-green-600 dark:bg-green-500 inline-block"></span> {{ __('railsky.training.status.confirmed') }}</span>
                    <span class="flex items-center gap-1"><span class="h-3 w-3 rounded bg-red-500 inline-block"></span> {{ __('railsky.training.status.rejected') }}</span>
                </div>
            @else
                <p class="text-sm text-gray-400">{{ __('railsky.training.deployment_matrix.no_requirement_selected') }}</p>
            @endif
        </div>
    </div>

    <x-filament-actions::modals />
</div>
