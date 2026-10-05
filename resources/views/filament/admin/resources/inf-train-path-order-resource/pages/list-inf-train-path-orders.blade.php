<x-filament-panels::page>

    {{-- Strecken-Schnellnavigation --}}
    @if(count($lineStats) > 1)
    <div class="flex flex-wrap gap-2 mb-4">
        @foreach($lineStats as $line)
        <button
            wire:click="switchLine({{ $line['id'] }})"
            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-sm font-medium transition-colors
                   {{ $line['is_active']
                      ? 'bg-primary-600 text-white shadow-sm'
                      : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700' }}">
            {{ $line['name'] }}
            @if($line['pending'] > 0)
            <span class="ml-0.5 inline-flex items-center justify-center w-5 h-5 rounded-full text-xs font-bold
                         {{ $line['is_active'] ? 'bg-white text-primary-700' : 'bg-red-500 text-white' }}">
                {{ $line['pending'] }}
            </span>
            @endif
        </button>
        @endforeach
    </div>
    @endif

    {{-- View-Toggle --}}
    <div class="flex items-center gap-2 mb-4">
        <button
            wire:click="setListViewMode('grouped')"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-medium border transition-colors
                   {{ $listViewMode === 'grouped'
                      ? 'bg-primary-600 text-white border-primary-600'
                      : 'bg-white text-gray-600 border-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-600' }}">
            <x-heroicon-o-squares-2x2 class="w-4 h-4" />
            Gruppenansicht
        </button>
        <button
            wire:click="setListViewMode('table')"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-medium border transition-colors
                   {{ $listViewMode === 'table'
                      ? 'bg-primary-600 text-white border-primary-600'
                      : 'bg-white text-gray-600 border-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-600' }}">
            <x-heroicon-o-table-cells class="w-4 h-4" />
            Tabellenansicht
        </button>
    </div>

    {{--
        wire:key on each branch below: without it, Livewire's DOM diffing tries to morph
        the previous branch's markup into the new one in place when $listViewMode changes.
        The two branches are structurally unrelated (hand-rolled tables vs. $this->content,
        which carries its own Alpine-driven table/action state) — a plain @if/@else swap with
        no key lets morphdom "reuse" nodes across that mismatch, corrupting the Alpine/Livewire
        wiring for the rest of the page (all wire:click stops responding after the first
        switch). A distinct wire:key per branch forces a clean teardown + remount instead.
    --}}
    @if($listViewMode === 'grouped')
        <div wire:key="list-orders-view-grouped">
        @php
            $grouped = $this->getGroupedOrders();

            $statusColors = [
                'open'                => ['border' => 'border-sky-400',    'bg' => 'bg-sky-50 dark:bg-sky-950',         'badge' => 'bg-sky-100 text-sky-800 dark:bg-sky-900 dark:text-sky-200'],
                'offered'             => ['border' => 'border-amber-400',  'bg' => 'bg-amber-50 dark:bg-amber-950',     'badge' => 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200'],
                'partially_confirmed' => ['border' => 'border-indigo-400', 'bg' => 'bg-indigo-50 dark:bg-indigo-950',   'badge' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900 dark:text-indigo-200'],
                'confirmed'           => ['border' => 'border-green-400',  'bg' => 'bg-green-50 dark:bg-green-950',     'badge' => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'],
                'rejected'            => ['border' => 'border-red-400',    'bg' => 'bg-red-50 dark:bg-red-950',         'badge' => 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200'],
                'cancelled'           => ['border' => 'border-gray-400',   'bg' => 'bg-gray-50 dark:bg-gray-900',       'badge' => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'],
            ];

            $statusLabels = [
                'open'                => 'In Bearbeitung',
                'offered'             => 'Angeboten',
                'partially_confirmed' => 'Teilbestätigt',
                'confirmed'           => 'Bestätigt',
                'rejected'            => 'Abgelehnt',
                'cancelled'           => 'Storniert',
            ];

            $pathStatusBadge = [
                'draft'     => 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300',
                'requested' => 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200',
                'confirmed' => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
                'rejected'  => 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
                'cancelled' => 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400',
            ];

            $pathStatusLabel = [
                'draft'     => 'In Bearbeitung',
                'requested' => 'Beantragt',
                'confirmed' => 'Bestätigt',
                'rejected'  => 'Abgelehnt',
                'cancelled' => 'Storniert',
            ];

            $autoExpand = ['open', 'offered', 'partially_confirmed'];
        @endphp

        @if(empty($grouped))
            <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-8 text-center text-gray-500 dark:text-gray-400">
                Keine Bestellungen für die aktive Strecke vorhanden.
            </div>
        @endif

        @foreach($grouped as $status => $orders)
        @php
            $colors  = $statusColors[$status] ?? $statusColors['cancelled'];
            $groupId = 'group-' . $status;
        @endphp

        <div class="mb-4 rounded-xl border-l-4 {{ $colors['border'] }} border border-gray-200 dark:border-gray-700 overflow-hidden shadow-sm">

            {{-- Gruppen-Kopfzeile --}}
            <button
                type="button"
                onclick="document.getElementById('{{ $groupId }}').classList.toggle('hidden')"
                class="w-full flex items-center justify-between px-4 py-3 {{ $colors['bg'] }} hover:opacity-90 transition-opacity text-left">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $colors['badge'] }}">
                        {{ $statusLabels[$status] ?? $status }}
                    </span>
                    <span class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $orders->count() }} {{ $orders->count() === 1 ? 'Bestellung' : 'Bestellungen' }}
                    </span>
                </div>
                <x-heroicon-o-chevron-down class="w-4 h-4 text-gray-400" />
            </button>

            {{-- Tabellenkörper --}}
            <div id="{{ $groupId }}" class="{{ in_array($status, $autoExpand) ? '' : 'hidden' }}">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap w-36">Bestellung</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap">EVU</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-400">Titel</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap">Erstellt</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap">Zugnr.</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap">Von / Ab</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap">Nach / An</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap">VT</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap">Trassen-Status</th>
                                <th class="px-3 py-2 text-right font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap">Trasse</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($orders as $order)
                                @php
                                    $paths        = $order->trainPaths;
                                    $rowspan      = max($paths->count(), 1);
                                    $orderEditUrl = \App\Filament\Admin\Resources\InfTrainPathOrderResource::getUrl('edit', ['record' => $order->id]);
                                    $newTrasseUrl = \App\Filament\Admin\Resources\InfTrainPathResource::getUrl('create', ['order_id' => $order->id]);
                                    $activePaths  = $paths->filter(fn($p) => !in_array($p->status, ['rejected','cancelled']));
                                    $allProcessed = $activePaths->isNotEmpty() && $activePaths->every(fn($p) => $p->is_processed);
                                    $showBF       = $order->reservail_source
                                                 && $order->reservail_order_id
                                                 && in_array($order->status, ['open','offered','partially_confirmed'])
                                                 && $allProcessed;
                                    $showReject   = $order->status === 'open';
                                    $bfLabel      = $order->reservail_no_offer
                                                 ? 'Buchfahrplan senden (Auslieferung)'
                                                 : 'Buchfahrplan senden (Angebot)';
                                @endphp

                                @if($paths->isEmpty())
                                {{-- Bestellung ohne Trassen --}}
                                <tr class="border-t-2 border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/30">
                                    <td class="px-3 py-2 align-top">
                                        <span class="block font-mono text-xs text-gray-500">#{{ $order->id }}</span>
                                        <div class="flex flex-col gap-1 mt-1.5">
                                            <a href="{{ $orderEditUrl }}"
                                               class="inline-flex items-center justify-center px-2 py-1 rounded border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700 whitespace-nowrap">
                                                Bearbeiten
                                            </a>
                                            @if($showBF)
                                            <button wire:click="openOrderModal({{ $order->id }}, 'buchfahrplan')"
                                                    class="inline-flex items-center justify-center px-2 py-1 rounded border border-sky-400 bg-sky-50 text-xs font-medium text-sky-700 hover:bg-sky-100 dark:bg-sky-950 dark:border-sky-700 dark:text-sky-300 whitespace-nowrap text-left">
                                                {{ $bfLabel }}
                                            </button>
                                            @endif
                                            @if($showReject)
                                            <button wire:click="openOrderModal({{ $order->id }}, 'reject')"
                                                    class="inline-flex items-center justify-center px-2 py-1 rounded border border-red-300 bg-red-50 text-xs font-medium text-red-700 hover:bg-red-100 dark:bg-red-950 dark:border-red-700 dark:text-red-300 whitespace-nowrap">
                                                Ablehnen
                                            </button>
                                            @endif
                                            @if(!in_array($order->status, ['confirmed','rejected','cancelled']))
                                            <a href="{{ $newTrasseUrl }}"
                                               class="inline-flex items-center justify-center px-2 py-1 rounded border border-green-400 bg-green-50 text-xs font-medium text-green-700 hover:bg-green-100 dark:bg-green-950 dark:border-green-700 dark:text-green-300 whitespace-nowrap">
                                                + Trasse
                                            </a>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-300 whitespace-nowrap align-top">
                                        {{ $order->railwayOperator?->name ?? '—' }}
                                    </td>
                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-300 max-w-xs align-top">
                                        <span class="line-clamp-2">{{ $order->title ?? $order->notes ?? '—' }}</span>
                                    </td>
                                    <td class="px-3 py-2 text-gray-500 whitespace-nowrap text-xs align-top">
                                        {{ $order->created_at?->format('d.m.Y') }}
                                    </td>
                                    <td colspan="6" class="px-3 py-2 text-gray-400 italic align-middle">
                                        Noch keine Trassen erfasst
                                    </td>
                                </tr>

                                @else
                                {{-- Bestellung mit Trassen --}}
                                @foreach($paths as $pathIndex => $path)
                                @php
                                    $firstStop  = $path->stops->first();
                                    $lastStop   = $path->stops->last();
                                    $vtCount    = $path->operatingDays->count();
                                    $vtFirst    = $path->operatingDays->min('operating_date');
                                    $vtLast     = $path->operatingDays->max('operating_date');
                                    $pathEditUrl     = \App\Filament\Admin\Resources\InfTrainPathResource::getUrl('edit', ['record' => $path->id]);
                                    $_terminalStatuses = ['confirmed', 'rejected', 'cancelled'];
                                    $_isProcessedDisplay = $path->is_processed && !in_array($path->status, $_terminalStatuses);
                                    $pBadge = $_isProcessedDisplay ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : ($pathStatusBadge[$path->status] ?? 'bg-gray-100 text-gray-600');
                                    $pLabel = $_isProcessedDisplay ? 'Bearbeitet' : ($pathStatusLabel[$path->status] ?? $path->status);
                                @endphp
                                <tr class="{{ $pathIndex === 0 ? 'border-t-2 border-gray-200 dark:border-gray-700' : 'border-t border-gray-100 dark:border-gray-800' }} hover:bg-gray-50 dark:hover:bg-gray-800/30">

                                    {{-- Bestellungs-Kopfspalten (nur erste Zeile, rowspan) --}}
                                    @if($pathIndex === 0)
                                    <td class="px-3 py-2 align-top" rowspan="{{ $rowspan }}">
                                        <span class="block font-mono text-xs text-gray-500">#{{ $order->id }}</span>
                                        <div class="flex flex-col gap-1 mt-1.5">
                                            <a href="{{ $orderEditUrl }}"
                                               class="inline-flex items-center justify-center px-2 py-1 rounded border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700 whitespace-nowrap">
                                                Bearbeiten
                                            </a>
                                            @if($showBF)
                                            <button wire:click="openOrderModal({{ $order->id }}, 'buchfahrplan')"
                                                    class="inline-flex items-center justify-center px-2 py-1 rounded border border-sky-400 bg-sky-50 text-xs font-medium text-sky-700 hover:bg-sky-100 dark:bg-sky-950 dark:border-sky-700 dark:text-sky-300 whitespace-nowrap text-left">
                                                {{ $bfLabel }}
                                            </button>
                                            @endif
                                            @if($showReject)
                                            <button wire:click="openOrderModal({{ $order->id }}, 'reject')"
                                                    class="inline-flex items-center justify-center px-2 py-1 rounded border border-red-300 bg-red-50 text-xs font-medium text-red-700 hover:bg-red-100 dark:bg-red-950 dark:border-red-700 dark:text-red-300 whitespace-nowrap">
                                                Ablehnen
                                            </button>
                                            @endif
                                            @if(!in_array($order->status, ['confirmed','rejected','cancelled']))
                                            <a href="{{ $newTrasseUrl }}"
                                               class="inline-flex items-center justify-center px-2 py-1 rounded border border-green-400 bg-green-50 text-xs font-medium text-green-700 hover:bg-green-100 dark:bg-green-950 dark:border-green-700 dark:text-green-300 whitespace-nowrap">
                                                + Trasse
                                            </a>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-300 whitespace-nowrap align-top" rowspan="{{ $rowspan }}">
                                        {{ $order->railwayOperator?->name ?? '—' }}
                                    </td>
                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-300 max-w-xs align-top" rowspan="{{ $rowspan }}">
                                        <span class="line-clamp-2 text-xs">{{ $order->title ?? $order->notes ?? '—' }}</span>
                                    </td>
                                    <td class="px-3 py-2 text-gray-500 whitespace-nowrap text-xs align-top" rowspan="{{ $rowspan }}">
                                        {{ $order->created_at?->format('d.m.Y') }}
                                    </td>
                                    @endif

                                    {{-- Trassen-Daten --}}
                                    <td class="px-3 py-2 font-medium text-gray-800 dark:text-gray-200 whitespace-nowrap">
                                        {{ $path->train_number }}
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        <span class="block text-gray-700 dark:text-gray-300 text-xs">{{ $firstStop?->element?->name ?? '—' }}</span>
                                        @if($firstStop?->departure_time)
                                        <span class="block text-gray-500 text-xs">{{ \Carbon\Carbon::parse($firstStop->departure_time)->format('H:i') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        <span class="block text-gray-700 dark:text-gray-300 text-xs">{{ $lastStop?->element?->name ?? '—' }}</span>
                                        @if($lastStop?->arrival_time)
                                        <span class="block text-gray-500 text-xs">{{ \Carbon\Carbon::parse($lastStop->arrival_time)->format('H:i') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap text-xs text-gray-500">
                                        @if($vtCount > 0)
                                            <span class="font-medium">{{ $vtCount }}×</span>
                                            @if($vtFirst)
                                            <span class="block text-gray-400">
                                                {{ \Carbon\Carbon::parse($vtFirst)->format('d.m.') }}
                                                @if($vtFirst !== $vtLast)–{{ \Carbon\Carbon::parse($vtLast)->format('d.m.Y') }}@endif
                                            </span>
                                            @endif
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $pBadge }}">
                                            {{ $pLabel }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2 text-right whitespace-nowrap">
                                        <a href="{{ $pathEditUrl }}"
                                           class="inline-flex items-center px-2.5 py-1 rounded border border-sky-300 bg-sky-50 text-xs font-medium text-sky-700 hover:bg-sky-100 dark:bg-sky-950 dark:border-sky-700 dark:text-sky-300 dark:hover:bg-sky-900">
                                            Bearbeiten
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endforeach
        </div>

    @else
        <div wire:key="list-orders-view-table">
            {{ $this->content }}
        </div>
    @endif

{{-- Inline-Modal für Buchfahrplan / Ablehnen --}}
<div x-data="{ get isOpen() { return $wire.modalOrderId !== null }, get type() { return $wire.modalType } }"
     x-show="isOpen"
     x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/50"
     @click.self="$wire.closeOrderModal()">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-md mx-4 p-6"
         @click.stop>
        <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-4"
            x-text="type === 'reject' ? 'Bestellung ablehnen' : 'Buchfahrplan an Reservail senden'">
        </h3>

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                <span x-show="type === 'reject'">Ablehnungsgrund <span class="text-red-500">*</span></span>
                <span x-show="type !== 'reject'">Kommentar für den Kunden (optional)</span>
            </label>
            <textarea wire:model="modalComment"
                      rows="3"
                      class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm px-3 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                      :placeholder="type === 'reject' ? 'Bitte Ablehnungsgrund angeben...' : 'Optional: Hinweis für den Kunden...'"></textarea>
        </div>

        <div class="flex items-center justify-end gap-3">
            <button wire:click="closeOrderModal"
                    class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-600">
                Abbrechen
            </button>
            <button wire:click="executeOrderAction"
                    x-show="type === 'reject'"
                    class="px-4 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-500 rounded-lg">
                Ablehnen
            </button>
            <button wire:click="executeOrderAction"
                    x-show="type !== 'reject'"
                    class="px-4 py-2 text-sm font-medium text-white bg-sky-600 hover:bg-sky-500 rounded-lg">
                Senden
            </button>
        </div>
    </div>
</div>

</x-filament-panels::page>
