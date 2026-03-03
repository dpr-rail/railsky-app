<x-filament-panels::page>

@php
    $configuration = $this->getSelectedConfiguration();
    $book          = $this->getSelectedBook();
    $stations      = $configuration
        ? $configuration->stationConfigs->sortBy('sort_order')->values()
        : collect();
    $startStation  = $stations->firstWhere('is_start_station', true);
    $hasRil408     = $startStation?->has_ril408_interface ?? false;
    $zlmTypes      = \App\Models\InfZuglaufmeldungType::active()->orderBy('sort_order')->get();
@endphp

<div class="space-y-4">

    {{-- ===== PAGE HEADER ===== --}}
    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-3 flex-wrap">
            @if($configuration)
                <h2 class="text-lg font-semibold">{{ $configuration->display_name }}</h2>
            @else
                <p class="text-gray-500">{{ __('railsky.zlb.messages.no_configurations') }}</p>
            @endif

            @if($book)
                <span class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium
                    bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                    ● {{ $book->date->format('d.m.Y') }}
                </span>
            @endif
        </div>

        @if($book)
            <div class="flex gap-2">
                @if(!$selectingRoute)
                    <button wire:click="enterRouteSelection"
                            class="inline-flex items-center gap-1 px-3 py-2 bg-blue-600 text-white rounded text-sm hover:bg-blue-700">
                        + {{ __('railsky.zlb.actions.new_train') }}
                    </button>
                @else
                    <button wire:click="cancelRouteSelection"
                            class="inline-flex items-center gap-1 px-3 py-2 bg-gray-400 text-white rounded text-sm hover:bg-gray-500">
                        {{ __('railsky.labels.cancel') }}
                    </button>
                @endif
            </div>
        @endif
    </div>

    {{-- ===== ROUTE SELECTION BANNER ===== --}}
    @if($selectingRoute)
        <div class="rounded-lg border-2 px-4 py-3 text-sm font-medium
            {{ $newStartStationId === null
                ? 'bg-blue-50 border-blue-300 text-blue-800 dark:bg-blue-950 dark:border-blue-700 dark:text-blue-200'
                : 'bg-green-50 border-green-300 text-green-800 dark:bg-green-950 dark:border-green-700 dark:text-green-200' }}">
            @if($newStartStationId === null)
                {{ __('railsky.zlb.messages.select_start_station') }}
            @else
                @php $startName = $stations->firstWhere('id', $newStartStationId)?->station_name ?? '#' . $newStartStationId; @endphp
                {{ __('railsky.zlb.messages.select_end_station', ['start' => $startName]) }}
            @endif
        </div>
    @endif

    {{-- ===== ACTIVE SECTION LOCKS BANNER ===== --}}
    @if($book && $book->getActiveSectionLocks()->isNotEmpty())
        <div class="bg-red-50 dark:bg-red-900/20 border border-red-300 dark:border-red-700 rounded-lg p-3">
            <p class="text-sm font-semibold text-red-700 dark:text-red-300 mb-1">
                ⛔ {{ __('railsky.zlb.labels.active_locks') }}
            </p>
            <ul class="text-xs text-red-600 dark:text-red-400 space-y-0.5">
                @foreach($book->getActiveSectionLocks() as $lock)
                    <li class="flex items-center justify-between">
                        <span>
                            {{ $lock->stationConfig->station_name }}:
                            {{ $lock->lock_type }}
                            @if($lock->reason_text) — {{ $lock->reason_text }} @endif
                            ({{ __('railsky.zlb.labels.since') }}: {{ $lock->locked_from->format('H:i') }})
                        </span>
                        <button wire:click="liftLock({{ $lock->id }})"
                                class="ml-3 text-xs underline text-red-700 hover:text-red-900">
                            {{ __('railsky.zlb.actions.lift_lock') }}
                        </button>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- =============================================
         MAIN ZUGMELDEBUCH TABLE
         ============================================= --}}
    @if($configuration && $book)
        @php
            $entries       = $book->entries;
            // Preload tracks for all stations once (avoids N+1 per entry row)
            $stationTracks = [];
            foreach ($stations as $_st) {
                $stationTracks[$_st->id] = $_st->getTracks();
            }
            // Preload default passing track per station and direction (Regelgleis).
            // Used for Belegtlinie/Freilinie coloring and Ak pre-selection.
            $defaultTracks = [];
            if ($configuration->inf_line_id ?? null) {
                foreach ($stations as $_st) {
                    $elId = $_st->infElement?->id;
                    if ($elId) {
                        foreach (['ascending', 'descending'] as $_dir) {
                            $defaultTracks[$_st->id][$_dir] = \App\Models\InfTimetableStopDefault
                                ::where('element_id', $elId)
                                ->where('line_id', $configuration->inf_line_id)
                                ->where('direction', $_dir)
                                ->value('default_platform');
                        }
                    }
                }
            }
        @endphp

        <div class="overflow-x-auto rounded-lg border dark:border-gray-700 shadow">
            <table class="min-w-full text-xs border-collapse">

                {{-- ====== 3-ROW TABLE HEADER ====== --}}
                <thead class="bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200">

                    {{-- ----- HEADER ROW 1: Group labels ----- --}}
                    <tr class="border-b dark:border-gray-600">

                        {{-- Zugnummer (rowspan=3) --}}
                        <th rowspan="3"
                            class="px-2 py-1 border-r dark:border-gray-600 font-semibold text-left min-w-[4rem] align-middle">
                            {{ __('railsky.zlb.labels.train_number') }}
                        </th>

                        {{-- Ril 408 group (only for start station with ril408 interface) --}}
                        @if($hasRil408)
                            <th colspan="8"
                                class="px-2 py-1 border-r dark:border-gray-600 text-center font-semibold
                                       bg-amber-50 dark:bg-amber-900/20 text-amber-800 dark:text-amber-300">
                                {{ __('railsky.zlb.labels.ril408_group') }}
                                (← {{ $startStation->station_name }})
                            </th>
                        @endif

                        {{-- Per-station: section bar + station header --}}
                        @foreach($stations as $station)
                            @php
                                $isStart   = $station->is_start_station;
                                $isEnd     = $station->is_end_station;
                                $isMiddle  = !$isStart && !$isEnd;
                                $stationCols = $isMiddle ? 6 : 4;

                                $staffedBg = $station->is_staffed
                                    ? 'bg-gray-200 dark:bg-gray-700'
                                    : 'bg-white dark:bg-gray-800';

                                $prevStation  = $stations->get($loop->index - 1);
                                $sectionIsZmb = $prevStation?->isZmbSection() ?? false;

                                // Route-selection highlighting
                                $isSelectedStart = $newStartStationId === $station->id;
                                $isTargetStation = $selectingRoute && $newStartStationId !== null && !$isSelectedStart;
                                $selBg = '';
                                if ($selectingRoute) {
                                    if ($isSelectedStart) {
                                        $selBg = 'bg-blue-200 dark:bg-blue-900 ring-2 ring-inset ring-blue-500';
                                    } elseif ($isTargetStation) {
                                        $selBg = 'bg-green-100 dark:bg-green-900/50 hover:bg-green-200 dark:hover:bg-green-900';
                                    } else {
                                        $selBg = 'bg-blue-50 dark:bg-blue-950/50 hover:bg-blue-100 dark:hover:bg-blue-900/50';
                                    }
                                }
                            @endphp

                            {{-- Narrow section bar column before each station (rowspan=3 spans all 3 header rows) --}}
                            <th rowspan="3"
                                class="w-4 p-0 border-r dark:border-gray-600 align-middle
                                       {{ $sectionIsZmb ? 'bg-amber-100 dark:bg-amber-900/40' : 'bg-gray-300 dark:bg-gray-600' }}">
                            </th>

                            {{-- Station name header --}}
                            <th colspan="{{ $stationCols }}"
                                @if($selectingRoute) wire:click="clickStation({{ $station->id }})" @endif
                                class="px-2 py-1 text-center font-semibold border-r dark:border-gray-600
                                       {{ $staffedBg }} {{ $selBg }}
                                       {{ $selectingRoute ? 'cursor-pointer select-none transition-colors' : '' }}">
                                {{ $station->station_name }}
                                @if(!$station->is_staffed)
                                    <span class="text-gray-400 font-normal text-[10px]">(unb.)</span>
                                @else
                                    <span class="text-gray-400 font-normal text-[10px]">(bes.)</span>
                                @endif
                                @if($sectionIsZmb && !$loop->first)
                                    <span class="ml-1 text-amber-600 dark:text-amber-400 font-normal text-[10px]">ZMB</span>
                                @endif
                                @if($isSelectedStart)
                                    <span class="ml-1 text-blue-600 font-normal text-xs">▶ Von</span>
                                @endif
                            </th>
                        @endforeach

                        {{-- Meldungen u. Vermerke (rowspan=3) --}}
                        <th rowspan="3"
                            class="px-2 py-1 text-center font-semibold min-w-[7rem] border-l dark:border-gray-600 align-middle">
                            {{ __('railsky.zlb.labels.remarks') }}
                        </th>

                        {{-- Actions (rowspan=3) --}}
                        <th rowspan="3"
                            class="px-2 py-1 text-center font-semibold min-w-[4rem] border-l dark:border-gray-600 align-middle">
                            {{ __('railsky.labels.actions') }}
                        </th>
                    </tr>

                    {{-- ----- HEADER ROW 2: Column sub-groups ----- --}}
                    <tr class="border-b dark:border-gray-600 text-gray-600 dark:text-gray-400">

                        @if($hasRil408)
                            <th colspan="2" class="px-1 py-0.5 border-r dark:border-gray-600 text-center bg-amber-50/60 dark:bg-amber-900/10">Annahme</th>
                            <th colspan="2" class="px-1 py-0.5 border-r dark:border-gray-600 text-center bg-amber-50/60 dark:bg-amber-900/10">Abgemeldet</th>
                            <th colspan="2" class="px-1 py-0.5 border-r dark:border-gray-600 text-center bg-amber-50/60 dark:bg-amber-900/10">Fahrerlaubnis</th>
                            <th colspan="2" class="px-1 py-0.5 border-r dark:border-gray-600 text-center bg-amber-50/60 dark:bg-amber-900/10">Rückmeldung</th>
                        @endif

                        @foreach($stations as $station)
                            @php
                                $isStart  = $station->is_start_station;
                                $isEnd    = $station->is_end_station;
                                $isMiddle = !$isStart && !$isEnd;
                                $bg = $station->is_staffed ? 'bg-gray-100 dark:bg-gray-700/50' : '';
                            @endphp

                            @if($isStart)
                                {{-- Start station: sonstige + right (Fe/Ak) --}}
                                <th colspan="2" class="px-1 py-0.5 border-r dark:border-gray-600 text-center {{ $bg }}">{{ __('railsky.zlb.labels.other_zlm') }}</th>
                                <th colspan="2" class="px-1 py-0.5 border-r dark:border-gray-600 text-center {{ $bg }}">Fe/Ak</th>
                            @elseif($isEnd)
                                {{-- End station: left (Ak/Fe) + sonstige --}}
                                <th colspan="2" class="px-1 py-0.5 border-r dark:border-gray-600 text-center {{ $bg }}">Ak/Fe</th>
                                <th colspan="2" class="px-1 py-0.5 border-r dark:border-gray-600 text-center {{ $bg }}">{{ __('railsky.zlb.labels.other_zlm') }}</th>
                            @else
                                {{-- Middle station: left (Ak/Fe) + sonstige + right (Fe/Ak) --}}
                                <th colspan="2" class="px-1 py-0.5 border-r dark:border-gray-600 text-center {{ $bg }}">Ak/Fe</th>
                                <th colspan="2" class="px-1 py-0.5 border-r dark:border-gray-600 text-center {{ $bg }}">{{ __('railsky.zlb.labels.other_zlm') }}</th>
                                <th colspan="2" class="px-1 py-0.5 border-r dark:border-gray-600 text-center {{ $bg }}">Fe/Ak</th>
                            @endif
                        @endforeach

                    </tr>

                    {{-- ----- HEADER ROW 3: Sub-column labels ----- --}}
                    <tr class="border-b dark:border-gray-600 text-gray-500 dark:text-gray-500">

                        @if($hasRil408)
                            @for($i = 0; $i < 4; $i++)
                                <th class="px-0.5 py-0.5 border-r dark:border-gray-600 text-center font-normal bg-amber-50/40 dark:bg-amber-900/5 w-5">U</th>
                                <th class="px-0.5 py-0.5 border-r dark:border-gray-600 text-center font-normal bg-amber-50/40 dark:bg-amber-900/5 w-5">M</th>
                            @endfor
                        @endif

                        @foreach($stations as $station)
                            @php
                                $isStart  = $station->is_start_station;
                                $isEnd    = $station->is_end_station;
                                $isMiddle = !$isStart && !$isEnd;
                                $bg = $station->is_staffed ? 'bg-gray-50 dark:bg-gray-800/30' : '';
                            @endphp

                            @if($isStart)
                                {{-- sonstige: Art | Zeit | right: U | M --}}
                                <th class="px-0.5 py-0.5 border-r dark:border-gray-600 text-center font-normal {{ $bg }} w-10">Art</th>
                                <th class="px-0.5 py-0.5 border-r dark:border-gray-600 text-center font-normal {{ $bg }} w-10">Zeit</th>
                                <th class="px-0.5 py-0.5 border-r dark:border-gray-600 text-center font-normal {{ $bg }} w-5">U</th>
                                <th class="px-0.5 py-0.5 border-r dark:border-gray-600 text-center font-normal {{ $bg }} w-5">M</th>
                            @elseif($isEnd)
                                {{-- left: U | M | sonstige: Art | Zeit --}}
                                <th class="px-0.5 py-0.5 border-r dark:border-gray-600 text-center font-normal {{ $bg }} w-5">U</th>
                                <th class="px-0.5 py-0.5 border-r dark:border-gray-600 text-center font-normal {{ $bg }} w-5">M</th>
                                <th class="px-0.5 py-0.5 border-r dark:border-gray-600 text-center font-normal {{ $bg }} w-10">Art</th>
                                <th class="px-0.5 py-0.5 border-r dark:border-gray-600 text-center font-normal {{ $bg }} w-10">Zeit</th>
                            @else
                                {{-- left: U | M | sonstige: Art | Zeit | right: U | M --}}
                                <th class="px-0.5 py-0.5 border-r dark:border-gray-600 text-center font-normal {{ $bg }} w-5">U</th>
                                <th class="px-0.5 py-0.5 border-r dark:border-gray-600 text-center font-normal {{ $bg }} w-5">M</th>
                                <th class="px-0.5 py-0.5 border-r dark:border-gray-600 text-center font-normal {{ $bg }} w-10">Art</th>
                                <th class="px-0.5 py-0.5 border-r dark:border-gray-600 text-center font-normal {{ $bg }} w-10">Zeit</th>
                                <th class="px-0.5 py-0.5 border-r dark:border-gray-600 text-center font-normal {{ $bg }} w-5">U</th>
                                <th class="px-0.5 py-0.5 border-r dark:border-gray-600 text-center font-normal {{ $bg }} w-5">M</th>
                            @endif
                        @endforeach

                    </tr>
                </thead>

                {{-- ====== TABLE BODY ====== --}}
                <tbody>
                    @forelse($entries as $entry)

                        {{-- Pre-compute section state per station for this entry --}}
                        @php
                            $sectionState    = []; // null | 'occupied' | 'locked' | 'free'
                            $entryOverview   = $entry->section_status_overview ?? [];
                            foreach ($stations as $st) {
                                $occ    = $entry->isSectionOccupied($st->id);
                                $locked = $book->isSectionLocked($st->id);
                                $hasAkOrVe = $entry->messages
                                    ->where('zlb_station_config_id', $st->id)
                                    ->whereIn('message_type', ['Ak', 'Ve'])
                                    ->isNotEmpty();
                                // Also treat as 'free' when overview explicitly records 'free'
                                // (covers inbound train start station where no Ak is received there)
                                $overviewFree = (($entryOverview[$st->id] ?? null) === 'free');
                                $sectionState[$st->id] = $locked
                                    ? 'locked'
                                    : ($occ ? 'occupied' : (($hasAkOrVe || $overviewFree) ? 'free' : null));
                            }
                            // Fe suppression: while any section is occupied, no further Fe allowed
                            $hasActiveFeSection = in_array('occupied', $sectionState);

                            // Wave line for Row C (white sine wave on green background)
                            // url() has no quotes so Blade {{ }} escaping doesn't break it
                            $waveSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="4"><path d="M0,2 Q5,0 10,2 Q15,4 20,2" stroke="white" stroke-width="1.5" fill="none"/></svg>';
                            $waveUrl = 'data:image/svg+xml,' . rawurlencode($waveSvg);
                            $waveLineCss = "height:4px;width:100%;background-image:url({$waveUrl});background-repeat:repeat-x;background-position:center;background-size:20px 4px;";
                            $greenBgCss  = 'background-color:rgb(0,170,0)';
                        @endphp

                        {{-- -------- ROW A: Besetzungszeile (occupation / signal line) -------- --}}
                        <tr class="border-t border-gray-200 dark:border-gray-700 h-8">

                            {{-- Train number cell (rowspan=3) --}}
                            <td rowspan="3"
                                class="px-2 py-0.5 border-r dark:border-gray-600 font-bold text-sm align-middle whitespace-nowrap">
                                <span class="text-gray-400 text-xs mr-0.5">{{ $entry->direction_arrow }}</span>{{ $entry->train_number }}
                                @if($entry->is_carryover)
                                    <span class="text-xs text-gray-400 font-normal">(Ü)</span>
                                @endif
                            </td>

                            {{-- Ril408: empty placeholder in Row A --}}
                            @if($hasRil408)
                                <td colspan="8" class="border-r dark:border-gray-600 bg-amber-50/20 dark:bg-amber-900/5"></td>
                            @endif

                            {{-- Per-station: section bar + station placeholder --}}
                            @foreach($stations as $station)
                                @php
                                    $state     = $sectionState[$station->id] ?? null;
                                    $prevSt    = $stations->get($loop->index - 1);
                                    $isZmb     = $prevSt?->isZmbSection() ?? false;
                                    $isStart   = $station->is_start_station;
                                    $isEnd     = $station->is_end_station;
                                    $isMiddle  = !$isStart && !$isEnd;
                                    $cols      = $isMiddle ? 6 : 4;
                                @endphp

                                    {{-- Section bar (Row A): full-cell Belegtlinie --}}
                                @php
                                    $trackList = $stationTracks[$station->id] ?? collect();
                                    $hasTracks = $trackList->count() > 1;

                                    // Use inline styles — dynamic Tailwind class strings are purged by JIT
                                    // Always pure red rgb(255,0,0) for occupied; gray for locked
                                    $redBg  = 'background-color:rgb(255,0,0)';
                                    $grayBg = 'background-color:#9ca3af';

                                    $secStyle = match(true) {
                                        $state === 'locked'   => $grayBg,
                                        $state === 'occupied' => $redBg,
                                        default               => '',
                                    };

                                    // Station cell: in occupied zone when any adjacent section is occupied.
                                    $nextSt      = $stations->get($loop->index + 1);
                                    $nextState   = $nextSt ? ($sectionState[$nextSt->id] ?? null) : null;
                                    $stOccupied  = ($state === 'occupied' || $nextState === 'occupied');
                                    $stLocked    = ($state === 'locked'   || $nextState === 'locked');

                                    $stStyle = match(true) {
                                        $stLocked   => 'background-color:#d1d5db',
                                        $stOccupied => $redBg,
                                        default     => '',
                                    };

                                    // Arrow appears only at the train's END station (not in section bars)
                                    $isTrainEndSt = ($station->id === $entry->end_station_config_id);

                                    // Determine which specific track the train uses at this station.
                                    // Priority: 1) track_code from most recent Fe/Ak message here
                                    //           2) default passing track (Regelgleis) for this direction
                                    //           3) null = highlight all tracks
                                    $entryTrackCode = null;
                                    if ($hasTracks && ($stOccupied || $stLocked)) {
                                        $tkMsg = $entry->messages
                                            ->where('zlb_station_config_id', $station->id)
                                            ->whereIn('message_type', ['Fe', 'Ak'])
                                            ->filter(fn($m) => $m->track_code !== null)
                                            ->sortByDesc('created_at')
                                            ->first();
                                        $entryTrackCode = $tkMsg?->track_code;

                                        if (!$entryTrackCode) {
                                            $tkDir = $entry->isOutbound() ? 'ascending' : 'descending';
                                            $entryTrackCode = $defaultTracks[$station->id][$tkDir] ?? null;
                                        }
                                    }
                                @endphp
                                {{-- Section bar: colored background + white center line when occupied --}}
                                <td class="w-4 p-0 border-r dark:border-gray-600 align-middle" style="{{ $secStyle }}">
                                    @if($state === 'locked')
                                        <div class="flex items-center justify-center h-full">
                                            <span style="color:white;font-size:8px;line-height:1">⛔</span>
                                        </div>
                                    @elseif($state === 'occupied')
                                        <div style="height:3px;background:white;width:100%;"></div>
                                    @endif
                                </td>

                                {{-- Station cell in Row A: Belegtlinie runs through the used track only.
                                     Single-track: full cell colored + white center line.
                                     Multi-track: only matching track row colored + white center line.
                                     At train's end station the line terminates with a direction arrow. --}}
                                <td colspan="{{ $cols }}" class="border-r dark:border-gray-600 p-0" style="{{ $hasTracks ? '' : $stStyle }}">
                                    @if($hasTracks)
                                        {{-- h-8 matches <tr class="h-8"> so flex-1 children split evenly --}}
                                        <div class="h-8 flex flex-col w-full">
                                            @foreach($trackList as $track)
                                                @php
                                                    $isActiveTrack = !$entryTrackCode || $track->code === $entryTrackCode;
                                                    $trkStyle = match(true) {
                                                        $isActiveTrack && $stLocked   => 'background-color:#d1d5db',
                                                        $isActiveTrack && $stOccupied => $redBg,
                                                        default                        => '',
                                                    };
                                                    $showTrackArrow = $isActiveTrack && $stOccupied && $isTrainEndSt;
                                                    $showTrackLine  = $isActiveTrack && $stOccupied;
                                                @endphp
                                                <div class="flex-1 border-b border-gray-200/30 dark:border-gray-700/30 last:border-b-0 flex items-center" style="{{ $trkStyle }}">
                                                    @if($showTrackArrow)
                                                        {{-- Line up to arrowhead at end station --}}
                                                        @if($entry->isOutbound())
                                                            <div style="height:3px;background:white;flex:1;"></div>
                                                            <span style="color:white;font-size:10px;font-weight:bold;line-height:1;padding-right:1px;">►</span>
                                                        @else
                                                            <span style="color:white;font-size:10px;font-weight:bold;line-height:1;padding-left:1px;">◄</span>
                                                            <div style="height:3px;background:white;flex:1;"></div>
                                                        @endif
                                                    @elseif($showTrackLine)
                                                        <div style="height:3px;background:white;width:100%;"></div>
                                                    @else
                                                        <span class="px-0.5" style="color:#e5e7eb;font-size:7px;line-height:1;">{{ $track->code ?? '' }}</span>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @elseif($stOccupied)
                                        {{-- Single-track occupied cell: white line, arrow at end station --}}
                                        <div class="h-8 flex items-center" style="width:100%;">
                                            @if($isTrainEndSt)
                                                @if($entry->isOutbound())
                                                    <div style="height:3px;background:white;flex:1;"></div>
                                                    <span style="color:white;font-size:12px;font-weight:bold;line-height:1;padding-right:2px;">►</span>
                                                @else
                                                    <span style="color:white;font-size:12px;font-weight:bold;line-height:1;padding-left:2px;">◄</span>
                                                    <div style="height:3px;background:white;flex:1;"></div>
                                                @endif
                                            @else
                                                <div style="height:3px;background:white;width:100%;"></div>
                                            @endif
                                        </div>
                                    @else
                                        <div class="h-8"></div>
                                    @endif
                                </td>

                            @endforeach

                            {{-- Remarks (rowspan=3) --}}
                            <td rowspan="3"
                                class="px-1 border-l dark:border-gray-600 max-w-[7rem] align-top pt-0.5 text-gray-600 dark:text-gray-400">
                                @foreach($entry->remarks as $remark)
                                    <p class="text-[10px] truncate leading-tight" title="{{ $remark->remark_text }}">{{ $remark->remark_text }}</p>
                                @endforeach
                            </td>

                            {{-- Actions (rowspan=3) --}}
                            <td rowspan="3"
                                class="px-1 border-l dark:border-gray-600 align-middle">
                                @if($book->isOpen())
                                    <div class="flex flex-col gap-0.5">
                                        <button wire:click="openRemarkModal({{ $entry->id }})"
                                                class="px-1 py-0.5 text-[10px] bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600"
                                                title="{{ __('railsky.zlb.actions.add_remark') }}">📝</button>
                                        <button wire:click="openCommandModal({{ $entry->id }})"
                                                class="px-1 py-0.5 text-[10px] bg-amber-100 dark:bg-amber-900/30 rounded hover:bg-amber-200"
                                                title="{{ __('railsky.zlb.actions.zlb_command') }}">📋</button>
                                    </div>
                                @endif
                            </td>
                        </tr>

                        {{-- -------- ROW B: Dateneingabe (message times + buttons) -------- --}}
                        <tr class="bg-white dark:bg-gray-900 h-6">

                            {{-- Ril408 data cells --}}
                            @if($hasRil408)
                                @php $ril408 = $entry->ril408Entries->first(); @endphp
                                <td class="px-0.5 border-r dark:border-gray-600 text-center font-mono text-[10px] bg-amber-50/40 dark:bg-amber-900/5">{{ $ril408?->annahme_h !== null ? sprintf('%02d', $ril408->annahme_h) : '' }}</td>
                                <td class="px-0.5 border-r dark:border-gray-600 text-center font-mono text-[10px] bg-amber-50/40 dark:bg-amber-900/5">{{ $ril408?->annahme_m !== null ? sprintf('%02d', $ril408->annahme_m) : '' }}</td>
                                <td class="px-0.5 border-r dark:border-gray-600 text-center font-mono text-[10px] bg-amber-50/40 dark:bg-amber-900/5">{{ $ril408?->gemeldete_abfahrt_h !== null ? sprintf('%02d', $ril408->gemeldete_abfahrt_h) : '' }}</td>
                                <td class="px-0.5 border-r dark:border-gray-600 text-center font-mono text-[10px] bg-amber-50/40 dark:bg-amber-900/5">{{ $ril408?->gemeldete_abfahrt_m !== null ? sprintf('%02d', $ril408->gemeldete_abfahrt_m) : '' }}</td>
                                <td class="px-0.5 border-r dark:border-gray-600 text-center font-mono text-[10px] bg-amber-50/40 dark:bg-amber-900/5">{{ $ril408?->abfahrt_h !== null ? sprintf('%02d', $ril408->abfahrt_h) : '' }}</td>
                                <td class="px-0.5 border-r dark:border-gray-600 text-center font-mono text-[10px] bg-amber-50/40 dark:bg-amber-900/5">{{ $ril408?->abfahrt_m !== null ? sprintf('%02d', $ril408->abfahrt_m) : '' }}</td>
                                <td class="px-0.5 border-r dark:border-gray-600 text-center font-mono text-[10px] bg-amber-50/40 dark:bg-amber-900/5">{{ $ril408?->rueckmeldung_h !== null ? sprintf('%02d', $ril408->rueckmeldung_h) : '' }}</td>
                                <td class="px-0.5 border-r dark:border-gray-600 text-center font-mono text-[10px] bg-amber-50/40 dark:bg-amber-900/5">{{ $ril408?->rueckmeldung_m !== null ? sprintf('%02d', $ril408->rueckmeldung_m) : '' }}</td>
                            @endif

                            {{-- Per-station data cells --}}
                            @foreach($stations as $station)
                                @php
                                    $trackList = $stationTracks[$station->id] ?? collect();
                                    $hasTracks = $trackList->count() > 1;
                                    $isStart  = $station->is_start_station;
                                    $isEnd    = $station->is_end_station;
                                    $isMiddle = !$isStart && !$isEnd;
                                    $bg       = $station->is_staffed ? 'bg-gray-50 dark:bg-gray-800/40' : '';
                                    $isLocked = $book->isSectionLocked($station->id);

                                    // Direction-dependent message types:
                                    $leftType  = $entry->isOutbound() ? 'Ak' : 'Fe';
                                    $rightType = $entry->isOutbound() ? 'Fe' : 'Ak';

                                    // Per-train range: only show buttons for stations within this train's route.
                                    // $showLeft  = train is NOT departing from this station (no incoming Ak at departure).
                                    // $showRight = train is NOT arriving at this station (no outgoing Fe at destination).
                                    $trainStartId = $entry->start_station_config_id;
                                    $trainEndId   = $entry->end_station_config_id;
                                    if ($trainStartId && $trainEndId) {
                                        $trainStartSt = $stations->firstWhere('id', $trainStartId);
                                        $trainEndSt   = $stations->firstWhere('id', $trainEndId);
                                        if ($trainStartSt && $trainEndSt) {
                                            $trainMinSo     = min($trainStartSt->sort_order, $trainEndSt->sort_order);
                                            $trainMaxSo     = max($trainStartSt->sort_order, $trainEndSt->sort_order);
                                            $isInTrainRange = ($station->sort_order >= $trainMinSo && $station->sort_order <= $trainMaxSo);
                                            $isTrainStart   = ($station->id === $trainStartId);
                                            $isTrainEnd     = ($station->id === $trainEndId);
                                        } else {
                                            $isInTrainRange = true;
                                            $isTrainStart   = $isStart;
                                            $isTrainEnd     = $isEnd;
                                        }
                                    } else {
                                        $isInTrainRange = true;
                                        $isTrainStart   = $isStart;
                                        $isTrainEnd     = $isEnd;
                                    }
                                    // Direction-aware suppression:
                                    // Outbound (left→right): at trainStart suppress left-Ak (no incoming);
                                    //                        at trainEnd   suppress right-Fe (no outgoing).
                                    // Inbound  (right→left): at trainStart suppress right-Ak (no incoming);
                                    //                        at trainEnd   suppress left-Fe  (no outgoing).
                                    if ($entry->isOutbound()) {
                                        $suppressLeft  = $isTrainStart;
                                        $suppressRight = $isTrainEnd;
                                    } else {
                                        $suppressLeft  = $isTrainEnd;
                                        $suppressRight = $isTrainStart;
                                    }
                                    $showLeft  = $isInTrainRange && !$isStart && !$suppressLeft;
                                    $showRight = $isInTrainRange && !$isEnd   && !$suppressRight;
                                    // Hide +Fe while a section is still occupied (train is moving)
                                    if ($hasActiveFeSection) {
                                        if ($leftType  === 'Fe') $showLeft  = false;
                                        if ($rightType === 'Fe') $showRight = false;
                                    }

                                    $leftMsg  = $showLeft  ? $entry->getMessageForStation($station->id, $leftType)  : null;
                                    $rightMsg = $showRight ? $entry->getMessageForStation($station->id, $rightType) : null;
                                    $zlmMsgs  = $isInTrainRange ? $entry->getZlmMessagesForStation($station->id) : collect();

                                    $leftColor  = ($leftType === 'Ak')
                                        ? 'text-green-700 dark:text-green-300'
                                        : 'text-blue-700 dark:text-blue-300';
                                    $rightColor = ($rightType === 'Fe')
                                        ? 'text-blue-700 dark:text-blue-300'
                                        : 'text-green-700 dark:text-green-300';

                                    $rightFeLocked = ($rightType === 'Fe' && $isLocked);
                                    $leftFeLocked  = ($leftType  === 'Fe' && $isLocked);
                                @endphp

                                {{-- Section bar (Row B): empty --}}
                                <td class="w-4 p-0 border-r dark:border-gray-600"></td>

                                @if(!$isInTrainRange)
                                    {{-- Station outside this train's route: empty placeholder --}}
                                    <td colspan="{{ $isMiddle ? 6 : 4 }}" class="border-r dark:border-gray-600"></td>

                                @elseif($isStart)
                                    {{-- SINGLE-TRACK START: sonstige (2 cols) + right Fe/Ak (2 cols) --}}
                                    <td colspan="2" class="border-r dark:border-gray-600 px-0.5 {{ $bg }}">
                                        @foreach($zlmMsgs as $zlm)
                                            <div class="text-[10px] text-orange-600 dark:text-orange-300 font-mono leading-tight">
                                                {{ $zlm->message_type }} {{ sprintf('%02d:%02d', $zlm->time_hour, $zlm->time_minute) }}
                                            </div>
                                        @endforeach
                                        @if($book->isOpen())
                                            <button wire:click="openMessageModal({{ $entry->id }}, {{ $station->id }}, 'zlm')"
                                                    class="text-[10px] text-gray-400 hover:text-orange-500">+Zlm</button>
                                        @endif
                                    </td>
                                    @if($rightMsg)
                                        <td class="px-0.5 border-r dark:border-gray-600 text-center font-mono text-[10px] {{ $rightColor }} {{ $bg }}">{{ sprintf('%02d', $rightMsg->time_hour) }}</td>
                                        <td class="px-0.5 border-r dark:border-gray-600 text-center font-mono text-[10px] {{ $rightColor }} {{ $bg }}">{{ sprintf('%02d', $rightMsg->time_minute) }}</td>
                                    @elseif($showRight && $book->isOpen())
                                        <td colspan="2" class="border-r dark:border-gray-600 text-center {{ $bg }}">
                                            <button wire:click="openMessageModal({{ $entry->id }}, {{ $station->id }}, '{{ $rightType }}')"
                                                    @if($rightFeLocked) disabled @endif
                                                    class="text-[10px] px-0.5 {{ $rightFeLocked ? 'text-gray-300 dark:text-gray-600 cursor-not-allowed' : ($rightType === 'Fe' ? 'text-gray-400 hover:text-blue-600' : 'text-gray-400 hover:text-green-600') }}">
                                                +{{ $rightType }}
                                            </button>
                                        </td>
                                    @else
                                        <td class="border-r dark:border-gray-600 {{ $bg }}"></td>
                                        <td class="border-r dark:border-gray-600 {{ $bg }}"></td>
                                    @endif

                                @elseif($isEnd)
                                    {{-- SINGLE-TRACK END: left Ak/Fe (2 cols) + sonstige (2 cols) --}}
                                    @if($leftMsg)
                                        <td class="px-0.5 border-r dark:border-gray-600 text-center font-mono text-[10px] {{ $leftColor }} {{ $bg }}">{{ sprintf('%02d', $leftMsg->time_hour) }}</td>
                                        <td class="px-0.5 border-r dark:border-gray-600 text-center font-mono text-[10px] {{ $leftColor }} {{ $bg }}">{{ sprintf('%02d', $leftMsg->time_minute) }}</td>
                                    @elseif($showLeft && $book->isOpen())
                                        <td colspan="2" class="border-r dark:border-gray-600 text-center {{ $bg }}">
                                            <button wire:click="openMessageModal({{ $entry->id }}, {{ $station->id }}, '{{ $leftType }}')"
                                                    @if($leftFeLocked) disabled @endif
                                                    class="text-[10px] px-0.5 {{ $leftFeLocked ? 'text-gray-300 dark:text-gray-600 cursor-not-allowed' : ($leftType === 'Ak' ? 'text-gray-400 hover:text-green-600' : 'text-gray-400 hover:text-blue-600') }}">
                                                +{{ $leftType }}
                                            </button>
                                        </td>
                                    @else
                                        <td class="border-r dark:border-gray-600 {{ $bg }}"></td>
                                        <td class="border-r dark:border-gray-600 {{ $bg }}"></td>
                                    @endif
                                    <td colspan="2" class="border-r dark:border-gray-600 px-0.5 {{ $bg }}">
                                        @foreach($zlmMsgs as $zlm)
                                            <div class="text-[10px] text-orange-600 dark:text-orange-300 font-mono leading-tight">
                                                {{ $zlm->message_type }} {{ sprintf('%02d:%02d', $zlm->time_hour, $zlm->time_minute) }}
                                            </div>
                                        @endforeach
                                        @if($book->isOpen())
                                            <button wire:click="openMessageModal({{ $entry->id }}, {{ $station->id }}, 'zlm')"
                                                    class="text-[10px] text-gray-400 hover:text-orange-500">+Zlm</button>
                                        @endif
                                    </td>

                                @else
                                    {{-- SINGLE-TRACK MIDDLE: left (2) + sonstige (2) + right (2) --}}
                                    @if($leftMsg)
                                        <td class="px-0.5 border-r dark:border-gray-600 text-center font-mono text-[10px] {{ $leftColor }} {{ $bg }}">{{ sprintf('%02d', $leftMsg->time_hour) }}</td>
                                        <td class="px-0.5 border-r dark:border-gray-600 text-center font-mono text-[10px] {{ $leftColor }} {{ $bg }}">{{ sprintf('%02d', $leftMsg->time_minute) }}</td>
                                    @elseif($showLeft && $book->isOpen())
                                        <td colspan="2" class="border-r dark:border-gray-600 text-center {{ $bg }}">
                                            <button wire:click="openMessageModal({{ $entry->id }}, {{ $station->id }}, '{{ $leftType }}')"
                                                    @if($leftFeLocked) disabled @endif
                                                    class="text-[10px] px-0.5 {{ $leftFeLocked ? 'text-gray-300 dark:text-gray-600 cursor-not-allowed' : ($leftType === 'Ak' ? 'text-gray-400 hover:text-green-600' : 'text-gray-400 hover:text-blue-600') }}">
                                                +{{ $leftType }}
                                            </button>
                                        </td>
                                    @else
                                        <td class="border-r dark:border-gray-600 {{ $bg }}"></td>
                                        <td class="border-r dark:border-gray-600 {{ $bg }}"></td>
                                    @endif
                                    <td colspan="2" class="border-r dark:border-gray-600 px-0.5 {{ $bg }}">
                                        @foreach($zlmMsgs as $zlm)
                                            <div class="text-[10px] text-orange-600 dark:text-orange-300 font-mono leading-tight">
                                                {{ $zlm->message_type }} {{ sprintf('%02d:%02d', $zlm->time_hour, $zlm->time_minute) }}
                                            </div>
                                        @endforeach
                                        @if($book->isOpen())
                                            <button wire:click="openMessageModal({{ $entry->id }}, {{ $station->id }}, 'zlm')"
                                                    class="text-[10px] text-gray-400 hover:text-orange-500">+Zlm</button>
                                        @endif
                                    </td>
                                    @if($rightMsg)
                                        <td class="px-0.5 border-r dark:border-gray-600 text-center font-mono text-[10px] {{ $rightColor }} {{ $bg }}">{{ sprintf('%02d', $rightMsg->time_hour) }}</td>
                                        <td class="px-0.5 border-r dark:border-gray-600 text-center font-mono text-[10px] {{ $rightColor }} {{ $bg }}">{{ sprintf('%02d', $rightMsg->time_minute) }}</td>
                                    @elseif($showRight && $book->isOpen())
                                        <td colspan="2" class="border-r dark:border-gray-600 text-center {{ $bg }}">
                                            <button wire:click="openMessageModal({{ $entry->id }}, {{ $station->id }}, '{{ $rightType }}')"
                                                    @if($rightFeLocked) disabled @endif
                                                    class="text-[10px] px-0.5 {{ $rightFeLocked ? 'text-gray-300 dark:text-gray-600 cursor-not-allowed' : ($rightType === 'Fe' ? 'text-gray-400 hover:text-blue-600' : 'text-gray-400 hover:text-green-600') }}">
                                                +{{ $rightType }}
                                            </button>
                                        </td>
                                    @else
                                        <td class="border-r dark:border-gray-600 {{ $bg }}"></td>
                                        <td class="border-r dark:border-gray-600 {{ $bg }}"></td>
                                    @endif

                                @endif

                            @endforeach

                        </tr>

                        {{-- -------- ROW C: Freilinie (green bg + white wave, mirroring Row A) -------- --}}
                        <tr class="h-6 border-b-2 border-gray-300 dark:border-gray-600">

                            @if($hasRil408)
                                <td colspan="8" class="border-r dark:border-gray-600"></td>
                            @endif

                            @foreach($stations as $station)
                                @php
                                    $state      = $sectionState[$station->id] ?? null;
                                    $isMiddle   = !$station->is_start_station && !$station->is_end_station;
                                    $cols       = $isMiddle ? 6 : 4;
                                    $trackListC = $stationTracks[$station->id] ?? collect();
                                    $hasTracksC = $trackListC->count() > 1;

                                    // Station cell free when any adjacent section is free
                                    // BUT not if any adjacent section is still occupied (avoid red+green overlap)
                                    $nextStC     = $stations->get($loop->index + 1);
                                    $nextStateC  = $nextStC ? ($sectionState[$nextStC->id] ?? null) : null;
                                    $stOccAdj    = ($state === 'occupied' || $nextStateC === 'occupied');
                                    $stFree      = !$stOccAdj && ($state === 'free' || $nextStateC === 'free');

                                    // Arrow only at train's end station
                                    $isFreeEndSt = ($station->id === $entry->end_station_config_id) && $stFree;

                                    // Section bar $isFree: normally the section ENTERING this station.
                                    // Special case: extend green to the section bar AT the train's departure
                                    // station (outbound). This station's own overview entry is never set
                                    // because Fe only marks the NEXT station, not the departure itself.
                                    // The cosmetic extension avoids a gray gap before the first green cell.
                                    $isTrainStartSt = ($station->id === $entry->start_station_config_id);
                                    $isFree = ($state === 'free') || ($isTrainStartSt && $stFree);

                                    // Active track for Freilinie
                                    $freeTrackCode = null;
                                    if ($hasTracksC && $stFree) {
                                        $freeMsg = $entry->messages
                                            ->where('zlb_station_config_id', $station->id)
                                            ->whereIn('message_type', ['Ak', 'Ve'])
                                            ->filter(fn($m) => $m->track_code !== null)
                                            ->sortByDesc('created_at')->first();
                                        $freeTrackCode = $freeMsg?->track_code;
                                        if (!$freeTrackCode) {
                                            $fDir = $entry->isOutbound() ? 'ascending' : 'descending';
                                            $freeTrackCode = $defaultTracks[$station->id][$fDir] ?? null;
                                        }
                                    }
                                @endphp

                                {{-- Section bar (Row C): green bg + white wave line --}}
                                <td class="w-4 p-0 border-r dark:border-gray-600 align-middle" style="{{ $isFree ? $greenBgCss : '' }}">
                                    @if($isFree)
                                        <div style="{{ $waveLineCss }}"></div>
                                    @endif
                                </td>

                                {{-- Station cell (Row C): green bg + white wave + arrow at end station --}}
                                <td colspan="{{ $cols }}" class="border-r dark:border-gray-600 p-0" style="{{ ($hasTracksC || !$stFree) ? '' : $greenBgCss }}">
                                    @if($hasTracksC && $stFree)
                                        <div class="h-6 flex flex-col w-full">
                                            @foreach($trackListC as $track)
                                                @php
                                                    $isActiveFreeTrack = !$freeTrackCode || $track->code === $freeTrackCode;
                                                    $trkFreeStyle = $isActiveFreeTrack ? $greenBgCss : '';
                                                    $showFreeArrow = $isActiveFreeTrack && $isFreeEndSt;
                                                @endphp
                                                <div class="flex-1 border-b border-gray-200/20 last:border-b-0 flex items-center" style="{{ $trkFreeStyle }}">
                                                    @if($showFreeArrow)
                                                        @if($entry->isOutbound())
                                                            <div style="{{ $waveLineCss }};flex:1;width:auto;"></div>
                                                            <span style="color:white;font-size:10px;font-weight:bold;line-height:1;padding-right:1px;">►</span>
                                                        @else
                                                            <span style="color:white;font-size:10px;font-weight:bold;line-height:1;padding-left:1px;">◄</span>
                                                            <div style="{{ $waveLineCss }};flex:1;width:auto;"></div>
                                                        @endif
                                                    @elseif($isActiveFreeTrack)
                                                        <div style="{{ $waveLineCss }}"></div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @elseif($stFree)
                                        {{-- Single-track: green bg + wave + optional arrow --}}
                                        <div class="h-6 flex items-center" style="width:100%;">
                                            @if($isFreeEndSt)
                                                @if($entry->isOutbound())
                                                    <div style="{{ $waveLineCss }};flex:1;width:auto;"></div>
                                                    <span style="color:white;font-size:12px;font-weight:bold;line-height:1;padding-right:2px;">►</span>
                                                @else
                                                    <span style="color:white;font-size:12px;font-weight:bold;line-height:1;padding-left:2px;">◄</span>
                                                    <div style="{{ $waveLineCss }};flex:1;width:auto;"></div>
                                                @endif
                                            @else
                                                <div style="{{ $waveLineCss }}"></div>
                                            @endif
                                        </div>
                                    @else
                                        <div class="h-6"></div>
                                    @endif
                                </td>
                            @endforeach

                        </tr>

                    @empty
                        <tr>
                            <td colspan="99" class="py-8 text-center text-gray-500 dark:text-gray-400 text-sm">
                                @if($selectingRoute)
                                    {{ __('railsky.zlb.messages.select_start_station') }}
                                @else
                                    {{ __('railsky.zlb.messages.no_entries') }}
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Section Lock buttons --}}
        @if($book->isOpen())
            <div class="flex flex-wrap gap-2 mt-2">
                <span class="text-xs text-gray-500 dark:text-gray-400 self-center">{{ __('railsky.zlb.labels.lock_section') }}:</span>
                @for($idx = 1; $idx < $stations->count(); $idx++)
                    @php
                        $prevSt  = $stations->get($idx - 1);
                        $currSt  = $stations->get($idx);
                        $isZmb   = $prevSt->isZmbSection();
                        $isLocked = $book->isSectionLocked($currSt->id);
                    @endphp
                    <button wire:click="openLockModal({{ $currSt->id }})"
                            class="px-2 py-1 text-xs rounded border
                                {{ $isLocked
                                    ? 'bg-red-100 border-red-400 text-red-700 dark:bg-red-900/30 dark:border-red-600 dark:text-red-300'
                                    : ($isZmb
                                        ? 'bg-amber-50 border-amber-300 text-amber-700 hover:bg-amber-100 dark:bg-amber-900/20 dark:border-amber-600 dark:text-amber-300'
                                        : 'bg-white border-gray-300 text-gray-600 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-600 dark:text-gray-300') }}">
                        {{ $prevSt->station_name }} → {{ $currSt->station_name }}
                        <span class="opacity-50 text-[10px]">{{ $isZmb ? ' ZMB' : ' ZLB' }}</span>
                        {{ $isLocked ? ' ⛔' : '' }}
                    </button>
                @endfor
            </div>
        @endif

    @elseif(!$configuration)
        <div class="py-12 text-center text-gray-500 dark:text-gray-400">
            <p>{{ __('railsky.zlb.messages.select_configuration') }}</p>
        </div>
    @endif

</div>{{-- end main space-y-4 --}}

{{-- =============================================
     MODALS
     ============================================= --}}

{{-- ===== New Train Number Modal ===== --}}
@if($showNewTrainForm && $newStartStationId && $newEndStationId)
    @php
        $startName = $stations->firstWhere('id', $newStartStationId)?->station_name ?? '#'.$newStartStationId;
        $endName   = $stations->firstWhere('id', $newEndStationId)?->station_name ?? '#'.$newEndStationId;
    @endphp
    <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl p-6 w-full max-w-sm mx-4">
            <h3 class="text-lg font-semibold mb-1">{{ __('railsky.zlb.forms.new_train') }}</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                {{ $startName }} → {{ $endName }}
            </p>
            <div>
                <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1">
                    {{ __('railsky.zlb.labels.train_number') }}
                </label>
                <input wire:model="newTrainNumber"
                       type="text"
                       maxlength="20"
                       autofocus
                       class="border rounded px-3 py-2 text-sm w-full dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                       placeholder="z.B. 7001"
                       wire:keydown.enter="addNewTrain">
            </div>
            <div class="flex justify-end gap-2 mt-4">
                <button wire:click="cancelRouteSelection"
                        class="px-4 py-2 text-sm text-gray-600 bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600">
                    {{ __('railsky.labels.cancel') }}
                </button>
                <button wire:click="addNewTrain"
                        class="px-4 py-2 text-sm bg-blue-600 text-white rounded hover:bg-blue-700">
                    {{ __('railsky.labels.save') }}
                </button>
            </div>
        </div>
    </div>
@endif

{{-- ===== Message Modal ===== --}}
@if($showMessageModal)
    <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl p-6 w-full max-w-sm mx-4">
            <h3 class="text-lg font-semibold mb-4">
                @if($activeMessageType === 'zlm')
                    {{ __('railsky.zlb.labels.other_zlm') }}
                @elseif($activeMessageType === 'Ak')
                    Ankunftsmeldung (Ak)
                @elseif($activeMessageType === 'Fe')
                    Fahrerlaubnis (Fe)
                @else
                    {{ $activeMessageType }}
                @endif
            </h3>

            <div class="space-y-4">

                {{-- ZLM type dropdown (only for sonstige ZLM) --}}
                @if($activeMessageType === 'zlm')
                    <div>
                        <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1">
                            {{ __('railsky.zlb.labels.message_type') }} *
                        </label>
                        <select wire:model="zlmTypeId"
                                class="border rounded px-3 py-2 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                            <option value="">— {{ __('railsky.zlb.labels.select_type') }} —</option>
                            @foreach($zlmTypes as $zlmType)
                                <option value="{{ $zlmType->id }}">
                                    {{ $zlmType->code }}{{ $zlmType->label ? ' — ' . $zlmType->label : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                {{-- Target station for multi-section Fe --}}
                @if($activeMessageType === 'Fe')
                    @php
                        $feActiveEntry = $book?->entries->firstWhere('id', $activeEntryId);
                        $feActiveSt    = $stations->firstWhere('id', $activeStationConfigId);
                        $feTrainEndId  = $feActiveEntry?->end_station_config_id;
                        if ($feActiveEntry && $feActiveSt) {
                            if ($feActiveEntry->isOutbound()) {
                                $feTargetOptions = $stations
                                    ->filter(fn($s) => $s->sort_order > $feActiveSt->sort_order)
                                    ->values();
                            } else {
                                $feTargetOptions = $stations
                                    ->filter(fn($s) => $s->sort_order < $feActiveSt->sort_order)
                                    ->sortByDesc('sort_order')
                                    ->values();
                            }
                            if ($feTrainEndId) {
                                $feTrainEnd = $stations->firstWhere('id', $feTrainEndId);
                                if ($feTrainEnd) {
                                    $feMinSo = min($feActiveSt->sort_order, $feTrainEnd->sort_order);
                                    $feMaxSo = max($feActiveSt->sort_order, $feTrainEnd->sort_order);
                                    $feTargetOptions = $feTargetOptions
                                        ->filter(fn($s) => $s->sort_order >= $feMinSo && $s->sort_order <= $feMaxSo)
                                        ->values();
                                }
                            }
                        } else {
                            $feTargetOptions = collect();
                        }
                    @endphp
                    @if($feTargetOptions->count() > 1)
                        <div>
                            <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1">
                                Bis Betriebsstelle
                                <span class="text-gray-400 font-normal">(leer = nächster Abschnitt)</span>
                            </label>
                            <select wire:model="messageToStationConfigId"
                                    class="border rounded px-3 py-2 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                                <option value="">— Einzelabschnitt —</option>
                                @foreach($feTargetOptions as $opt)
                                    <option value="{{ $opt->id }}">{{ $opt->station_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                @endif

                {{-- Time --}}
                <div class="flex gap-3 items-end">
                    <div>
                        <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1">{{ __('railsky.zlb.labels.hour') }}</label>
                        <input wire:model="messageHour" type="number" min="0" max="23"
                               class="border rounded px-3 py-2 w-20 text-center dark:bg-gray-700 dark:border-gray-600">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1">{{ __('railsky.zlb.labels.minute') }}</label>
                        <input wire:model="messageMinute" type="number" min="0" max="59"
                               class="border rounded px-3 py-2 w-20 text-center dark:bg-gray-700 dark:border-gray-600">
                    </div>
                </div>

                {{-- Track selection (shown for stations with multiple tracks) --}}
                @php
                    $activeStation = $stations->firstWhere('id', $activeStationConfigId);
                    $tracks = $activeStation ? $activeStation->getTracks() : collect();
                @endphp
                @if($tracks->count() > 1)
                    <div>
                        <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1">
                            {{ __('railsky.zlb.labels.track') }}
                        </label>
                        <select wire:model="activeTrackCode"
                                class="border rounded px-3 py-2 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                            <option value="">— {{ __('railsky.zlb.labels.track_select') }} —</option>
                            @foreach($tracks as $track)
                                <option value="{{ $track->code }}">{{ $track->name ?? $track->code }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

            </div>

            <div class="flex justify-end gap-2 mt-4">
                <button wire:click="$set('showMessageModal', false)"
                        class="px-4 py-2 text-sm text-gray-600 bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600">
                    {{ __('railsky.labels.cancel') }}
                </button>
                <button wire:click="saveMessage"
                        class="px-4 py-2 text-sm bg-blue-600 text-white rounded hover:bg-blue-700">
                    {{ __('railsky.labels.save') }}
                </button>
            </div>
        </div>
    </div>
@endif

{{-- ===== Remark Modal ===== --}}
@if($showRemarkModal)
    <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl p-6 w-full max-w-sm mx-4">
            <h3 class="text-lg font-semibold mb-4">{{ __('railsky.zlb.actions.add_remark') }}</h3>
            <textarea wire:model="remarkText" rows="3"
                      class="border rounded px-3 py-2 w-full text-sm dark:bg-gray-700 dark:border-gray-600"
                      placeholder="{{ __('railsky.zlb.labels.remark_text') }}"></textarea>
            <div class="flex justify-end gap-2 mt-4">
                <button wire:click="$set('showRemarkModal', false)"
                        class="px-4 py-2 text-sm text-gray-600 bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600">
                    {{ __('railsky.labels.cancel') }}
                </button>
                <button wire:click="saveRemark"
                        class="px-4 py-2 text-sm bg-blue-600 text-white rounded hover:bg-blue-700">
                    {{ __('railsky.labels.save') }}
                </button>
            </div>
        </div>
    </div>
@endif

{{-- ===== Section Lock Modal ===== --}}
@if($showLockModal)
    <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl p-6 w-full max-w-md mx-4">
            <h3 class="text-lg font-semibold mb-4">⛔ {{ __('railsky.zlb.actions.lock_section') }}</h3>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1">{{ __('railsky.zlb.labels.lock_type') }}</label>
                    <select wire:model="lockType"
                            class="border rounded px-3 py-2 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                        <option value="Ereignis">{{ __('railsky.zlb.lock_types.Ereignis') }}</option>
                        <option value="Baugleis">{{ __('railsky.zlb.lock_types.Baugleis') }}</option>
                        <option value="Inspektion">{{ __('railsky.zlb.lock_types.Inspektion') }}</option>
                        <option value="technische_Stoerung">{{ __('railsky.zlb.lock_types.technische_Stoerung') }}</option>
                        <option value="sonstige">{{ __('railsky.zlb.lock_types.sonstige') }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1">{{ __('railsky.zlb.labels.reason') }}</label>
                    <textarea wire:model="lockReasonText" rows="2"
                              class="border rounded px-3 py-2 w-full text-sm dark:bg-gray-700 dark:border-gray-600"></textarea>
                </div>
                <label class="flex items-center gap-2 text-sm cursor-pointer">
                    <input type="checkbox" wire:model="lockRequiresElevated" class="rounded">
                    {{ __('railsky.zlb.labels.requires_elevated_permission') }}
                </label>
            </div>
            <div class="flex justify-end gap-2 mt-4">
                <button wire:click="$set('showLockModal', false)"
                        class="px-4 py-2 text-sm text-gray-600 bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600">
                    {{ __('railsky.labels.cancel') }}
                </button>
                <button wire:click="saveLock"
                        class="px-4 py-2 text-sm bg-red-600 text-white rounded hover:bg-red-700">
                    ⛔ {{ __('railsky.zlb.actions.lock_section') }}
                </button>
            </div>
        </div>
    </div>
@endif

{{-- ===== ZLB-Befehl Modal (delegated to Livewire component) ===== --}}
@if($showCommandModal && $commandEntryId)
    @livewire('zlb-command-modal', [
        'bookId'   => $selectedBookId,
        'entryId'  => $commandEntryId,
    ], key('cmd-modal-'.$commandEntryId))
@endif

</x-filament-panels::page>
