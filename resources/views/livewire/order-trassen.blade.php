<div>
    {{-- Toggle buttons --}}
    <div class="flex items-center justify-between mb-4">
        <div class="flex items-center gap-3">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">{{ __('railsky.infrastructure.train_path_order.order_trassen.heading') }}</h3>
            @php
                $activePaths = $order->trainPaths->filter(fn($p) => !in_array($p->status, ['rejected','cancelled']));
                $processedCount = $activePaths->where('is_processed', true)->count();
                $totalCount = $activePaths->count();
                $allDone = $totalCount > 0 && $processedCount === $totalCount;
            @endphp
            @if($totalCount > 0)
                <span class="text-xs px-2 py-0.5 rounded-full {{ $allDone ? 'bg-success-100 text-success-700 dark:bg-success-400/20 dark:text-success-400' : 'bg-warning-100 text-warning-700 dark:bg-warning-400/20 dark:text-warning-400' }}">
                    {{ __('railsky.infrastructure.train_path_order.order_trassen.processed_count', ['processed' => $processedCount, 'total' => $totalCount]) }}
                </span>
            @endif
        </div>
        <div class="flex items-center gap-2">
            @if(!in_array($order->status, [\App\Models\InfTrainPathOrder::STATUS_CONFIRMED, \App\Models\InfTrainPathOrder::STATUS_REJECTED, \App\Models\InfTrainPathOrder::STATUS_CANCELLED]))
            <a href="{{ \App\Filament\Admin\Resources\InfTrainPathResource::getUrl('create', [
                'order_id'            => $order->id,
                'railway_operator_id' => $order->railway_operator_id,
            ]) }}"
               class="fi-btn fi-btn-size-sm fi-btn-color-success relative grid-flow-col items-center justify-center font-semibold outline-none transition duration-75 focus-visible:ring-2 inline-grid rounded-lg gap-1.5 px-3 py-1.5 text-sm shadow-sm bg-success-600 text-white hover:bg-success-500">
                {{ __('railsky.infrastructure.train_path_order.order_trassen.new_train_path') }}
            </a>
            @endif
            <div class="fi-btn-group flex rounded-lg overflow-hidden border border-gray-300 dark:border-gray-600">
                <button wire:click="setView('grouped')"
                        class="px-3 py-1.5 text-sm font-medium transition
                               {{ $viewMode === 'grouped' ? 'bg-primary-600 text-white' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700' }}">
                    {{ __('railsky.infrastructure.train_path_order.order_trassen.grouped_view') }}
                </button>
                <button wire:click="setView('flat')"
                        class="px-3 py-1.5 text-sm font-medium transition border-l border-gray-300 dark:border-gray-600
                               {{ $viewMode === 'flat' ? 'bg-primary-600 text-white' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700' }}">
                    {{ __('railsky.infrastructure.train_path_order.order_trassen.flat_view') }}
                </button>
            </div>
        </div>
    </div>

    @if(count($rows) === 0)
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('railsky.infrastructure.train_path_order.order_trassen.empty') }}</p>
    @elseif($viewMode === 'grouped')
        {{-- GROUPED VIEW: one row per InfTrainPath --}}
        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 dark:bg-gray-800 text-xs text-gray-500 dark:text-gray-400 uppercase">
                    <tr>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_actions') }}</th>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_train_number') }}</th>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_type') }}</th>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_start') }}</th>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_departure') }}</th>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_destination') }}</th>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_arrival') }}</th>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_operating_days') }}</th>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_status') }}</th>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_processed') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach($rows as $path)
                    @php
                        $firstStop = $path->stops->sortBy('sort_order')->first();
                        $lastStop  = $path->stops->sortBy('sort_order')->last();
                        $depTime   = $firstStop?->departure_time ? substr((string)$firstStop->departure_time, 0, 5) : '—';
                        $arrTime   = $lastStop?->arrival_time   ? substr((string)$lastStop->arrival_time, 0, 5) : '—';
                        $dayCount  = $path->operatingDays->count();
                        $firstDay  = $path->operatingDays->min('operating_date');
                        $lastDay   = $path->operatingDays->max('operating_date');
                        $terminalStatuses = [\App\Models\InfTrainPath::STATUS_CONFIRMED, \App\Models\InfTrainPath::STATUS_REJECTED, \App\Models\InfTrainPath::STATUS_CANCELLED];
                        $isProcessedDisplay = $path->is_processed && !in_array($path->status, $terminalStatuses);
                        $color     = $isProcessedDisplay ? 'success' : \App\Livewire\OrderTrassen::statusColor($path->status);
                        $label     = $isProcessedDisplay ? __('railsky.infrastructure.train_path_order.order_trassen.processed_label') : \App\Livewire\OrderTrassen::statusLabel($path->status);
                    @endphp
                    <tr class="bg-white dark:bg-gray-900 hover:bg-gray-50 dark:hover:bg-gray-800">
                        <td class="px-3 py-2 whitespace-nowrap">
                            @if(!in_array($order->status, [\App\Models\InfTrainPathOrder::STATUS_CONFIRMED, \App\Models\InfTrainPathOrder::STATUS_REJECTED, \App\Models\InfTrainPathOrder::STATUS_CANCELLED]))
                                <a href="{{ \App\Filament\Admin\Resources\InfTrainPathResource::getUrl('edit', ['record' => $path->id]) }}"
                                   title="{{ __('railsky.common.edit') }}"
                                   class="inline-flex items-center justify-center text-primary-600 hover:text-primary-500">
                                    <x-heroicon-o-pencil-square class="w-4 h-4" />
                                    <span class="sr-only">{{ __('railsky.common.edit') }}</span>
                                </a>
                            @else
                                <a href="{{ \App\Filament\Admin\Resources\InfTrainPathResource::getUrl('view', ['record' => $path->id]) }}"
                                   title="{{ __('railsky.infrastructure.train_path_order.order_trassen.view_locked') }}"
                                   class="inline-flex items-center justify-center text-primary-600 hover:text-primary-500">
                                    <x-heroicon-o-eye class="w-4 h-4" />
                                    <span class="sr-only">{{ __('railsky.infrastructure.train_path_order.order_trassen.view_locked') }}</span>
                                </a>
                            @endif
                        </td>
                        <td class="px-3 py-2 font-medium">{{ $path->train_number }}</td>
                        <td class="px-3 py-2 text-gray-500">{{ \App\Models\InfTrainPath::getTrainTypeOptions()[$path->train_type] ?? $path->train_type }}</td>
                        <td class="px-3 py-2">{{ $firstStop?->element?->name ?? '—' }}</td>
                        <td class="px-3 py-2 tabular-nums">{{ $depTime }}</td>
                        <td class="px-3 py-2">{{ $lastStop?->element?->name ?? '—' }}</td>
                        <td class="px-3 py-2 tabular-nums">{{ $arrTime }}</td>
                        <td class="px-3 py-2 text-xs">
                            {{ $dayCount }} {{ __('railsky.infrastructure.train_path_order.order_trassen.operating_days_short') }}
                            @if($firstDay)
                                <br><span class="text-gray-400">{{ \Carbon\Carbon::parse($firstDay)->format('d.m.Y') }}
                                @if($lastDay && $lastDay !== $firstDay)
                                    – {{ \Carbon\Carbon::parse($lastDay)->format('d.m.Y') }}
                                @endif
                                </span>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            <span class="fi-badge rounded-md text-xs font-medium px-2 py-0.5 bg-{{ $color }}-100 text-{{ $color }}-700 dark:bg-{{ $color }}-400/20 dark:text-{{ $color }}-400">
                                {{ $label }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-center">
                            @if($path->is_processed)
                                <span class="text-success-600 dark:text-success-400 font-bold text-sm">✓</span>
                            @else
                                <span class="text-gray-300 dark:text-gray-600 text-sm">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @else
        {{-- FLAT VIEW: one row per InfTrainPath × OperatingDay --}}
        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 dark:bg-gray-800 text-xs text-gray-500 dark:text-gray-400 uppercase">
                    <tr>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_operating_day') }}</th>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_train_number') }}</th>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_start') }}</th>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_departure') }}</th>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_destination') }}</th>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_arrival') }}</th>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_status') }}</th>
                        <th class="px-3 py-2">{{ __('railsky.infrastructure.train_path_order.order_trassen.col_actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach($rows as $row)
                    @php
                        $path      = $row['path'];
                        $day       = $row['day'];
                        $firstStop = $path->stops->sortBy('sort_order')->first();
                        $lastStop  = $path->stops->sortBy('sort_order')->last();
                        $depTime   = $firstStop?->departure_time ? substr((string)$firstStop->departure_time, 0, 5) : '—';
                        $arrTime   = $lastStop?->arrival_time   ? substr((string)$lastStop->arrival_time, 0, 5) : '—';
                        $terminalStatuses = [\App\Models\InfTrainPath::STATUS_CONFIRMED, \App\Models\InfTrainPath::STATUS_REJECTED, \App\Models\InfTrainPath::STATUS_CANCELLED];
                        $isProcessedDisplay = $path->is_processed && !in_array($path->status, $terminalStatuses);
                        $color     = $isProcessedDisplay ? 'success' : \App\Livewire\OrderTrassen::statusColor($path->status);
                        $label     = $isProcessedDisplay ? __('railsky.infrastructure.train_path_order.order_trassen.processed_label') : \App\Livewire\OrderTrassen::statusLabel($path->status);
                    @endphp
                    <tr class="bg-white dark:bg-gray-900 hover:bg-gray-50 dark:hover:bg-gray-800">
                        <td class="px-3 py-2 tabular-nums font-medium">
                            {{ \Carbon\Carbon::parse($day->operating_date)->translatedFormat('D, d.m.Y') }}
                        </td>
                        <td class="px-3 py-2">{{ $path->train_number }}</td>
                        <td class="px-3 py-2">{{ $firstStop?->element?->name ?? '—' }}</td>
                        <td class="px-3 py-2 tabular-nums">{{ $depTime }}</td>
                        <td class="px-3 py-2">{{ $lastStop?->element?->name ?? '—' }}</td>
                        <td class="px-3 py-2 tabular-nums">{{ $arrTime }}</td>
                        <td class="px-3 py-2">
                            <span class="fi-badge rounded-md text-xs font-medium px-2 py-0.5 bg-{{ $color }}-100 text-{{ $color }}-700 dark:bg-{{ $color }}-400/20 dark:text-{{ $color }}-400">
                                {{ $label }}
                            </span>
                        </td>
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-2">
                                @if(!in_array($order->status, [\App\Models\InfTrainPathOrder::STATUS_CONFIRMED, \App\Models\InfTrainPathOrder::STATUS_REJECTED, \App\Models\InfTrainPathOrder::STATUS_CANCELLED]))
                                    <a href="{{ \App\Filament\Admin\Resources\InfTrainPathResource::getUrl('edit', ['record' => $path->id]) }}"
                                       title="{{ __('railsky.common.edit') }}"
                                       class="inline-flex items-center justify-center text-primary-600 hover:text-primary-500">
                                        <x-heroicon-o-pencil-square class="w-4 h-4" />
                                        <span class="sr-only">{{ __('railsky.common.edit') }}</span>
                                    </a>
                                    @if(!in_array($path->status, ['cancelled', 'rejected']))
                                        <button wire:click="cancelOperatingDay({{ $day->id }})"
                                                wire:confirm="{{ __('railsky.infrastructure.train_path_order.order_trassen.cancel_day_confirm') }}"
                                                title="{{ __('railsky.infrastructure.train_path_order.order_trassen.cancel_day') }}"
                                                class="inline-flex items-center justify-center text-danger-600 dark:text-danger-400 hover:text-danger-500">
                                            <x-heroicon-o-x-circle class="w-4 h-4" />
                                            <span class="sr-only">{{ __('railsky.infrastructure.train_path_order.order_trassen.cancel_day') }}</span>
                                        </button>
                                    @endif
                                @else
                                    <a href="{{ \App\Filament\Admin\Resources\InfTrainPathResource::getUrl('view', ['record' => $path->id]) }}"
                                       title="{{ __('railsky.infrastructure.train_path_order.order_trassen.view_locked') }}"
                                       class="inline-flex items-center justify-center text-primary-600 hover:text-primary-500">
                                        <x-heroicon-o-eye class="w-4 h-4" />
                                        <span class="sr-only">{{ __('railsky.infrastructure.train_path_order.order_trassen.view_locked') }}</span>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
