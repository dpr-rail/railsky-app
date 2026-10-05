<style>
.st-wrap { overflow-x: auto; }
.st-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.st-table th { background: #f3f4f6; padding: 5px 8px; text-align: left; font-weight: 600;
    color: #374151; border-bottom: 2px solid #d1d5db; white-space: nowrap; font-size: 12px; }
.st-table td { padding: 3px 4px; border-bottom: 1px solid #e5e7eb; vertical-align: middle; }
.st-table tr:hover td { background: #f9fafb; }
.st-sel  { width: 100%; border: 1px solid #d1d5db; border-radius: 4px; padding: 3px 6px; font-size: 13px; background: #fff; color: #111827; }
.st-time { width: 78px; border: 1px solid #d1d5db; border-radius: 4px; padding: 3px 6px; font-size: 13px; background: #fff; color: #111827; }
.st-txt  { width: 100%; border: 1px solid #d1d5db; border-radius: 4px; padding: 3px 6px; font-size: 13px; background: #fff; color: #111827; }
.st-gleis { width: 52px; border: 1px solid #d1d5db; border-radius: 4px; padding: 3px 6px; font-size: 13px; background: #fff; color: #111827; }
.st-ro { padding: 3px 4px; font-size: 13px; color: #374151; white-space: nowrap; }
.st-empty { text-align: center; padding: 14px; color: #9ca3af; font-size: 12px; }
.st-warn-icon { display: inline-block; margin-left: 3px; font-size: 12px; cursor: pointer; }
.dark .st-table th { background: #1f2937; border-color: #374151; color: #d1d5db; }
.dark .st-table td { border-color: #374151; }
.dark .st-table tr:hover td { background: #111827; }
.dark .st-sel, .dark .st-time, .dark .st-txt, .dark .st-gleis
    { background: #1f2937; border-color: #374151; color: #d1d5db; }
.dark .st-ro { color: #d1d5db; }
</style>

@php
    use App\Models\InfElement;
    use App\Models\InfStopType;
    use App\Models\InfTravelTime;
    use App\Services\InfLineAccessService;
    use App\Services\InfTravelTimeResolverService;

    $line = app(InfLineAccessService::class)->getActiveLine();

    $stationOpts = $line
        ? InfElement::where('line_id', $line->id)
            ->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))
            ->orderBy('km_from')
            ->get(['id', 'code', 'name'])
            ->map(fn ($e) => ['v' => (string) $e->id, 'l' => "{$e->code} – {$e->name}"])
            ->values()
            ->toArray()
        : [];

    $stopTypeOpts = InfStopType::active()->orderBy('sort_order')->get()
        ->map(fn ($t) => ['v' => (string) $t->id, 'l' => "{$t->code} – {$t->label_de}"])
        ->values()
        ->toArray();

    // Track options grouped by parent operational-point ID: { "stationId": [{v, l}, ...] }
    $trackOptsMap = [];
    if ($line) {
        InfElement::where('line_id', $line->id)
            ->whereHas('elementType', fn ($q) => $q->where('code', 'track'))
            ->whereNotNull('parent_id')
            ->orderBy('km_from')
            ->get(['id', 'code', 'name', 'parent_id'])
            ->each(function ($e) use (&$trackOptsMap) {
                $trackOptsMap[(string) $e->parent_id][] = [
                    'v' => (string) $e->id,
                    'l' => $e->code ?: $e->name,
                ];
            });
    }


    // Travel time lookup map: "fromId:toId" => minutes
    $travelTimesMap = [];
    if ($line) {
        foreach (InfTravelTime::where('line_id', $line->id)->get(['from_element_id', 'to_element_id', 'travel_time_minutes']) as $tt) {
            $travelTimesMap["{$tt->from_element_id}:{$tt->to_element_id}"] = $tt->travel_time_minutes;
        }
    }

    // Required travel times (resolver-based, physics-aware when the line is configured for it):
    // "fromId:toId" => minutes. Computed only for the pairs present in the currently loaded
    // stops, using the trasse's own vehicle (fixed_template lines / no vehicle → same
    // InfTravelTime-based result as $travelTimesMap above). Used to flag deviations inline;
    // refreshed after "Fahrzeiten berechnen" via the stopsCalculated event.
    $requiredTravelTimesMap = [];
    if ($line) {
        $record = $getRecord();
        $vehicle = $record?->vehicleType;
        $initialStops = json_decode($getState() ?: '[]', true) ?: [];
        $elementIds = array_column($initialStops, 'element_id');

        if (count($elementIds) > 1) {
            $orderedElements = InfElement::whereIn('id', $elementIds)->get(['id', 'km_from'])->keyBy('id');
            $resolver = app(InfTravelTimeResolverService::class);

            for ($i = 1; $i < count($elementIds); $i++) {
                $from = $orderedElements->get($elementIds[$i - 1]);
                $to = $orderedElements->get($elementIds[$i]);
                if (! $from || ! $to) {
                    continue;
                }
                $direction = ((float) $from->km_from) <= ((float) $to->km_from) ? 'ascending' : 'descending';
                $requiredTravelTimesMap["{$from->id}:{$to->id}"] = $resolver->resolveSegmentMinutes($line, $from, $to, $direction, $vehicle);
            }
        }
    }
@endphp

<div
    x-data="stopsTablePicker(@js($getState() ?: '[]'), @js($stationOpts), @js($stopTypeOpts), @js($travelTimesMap), @js($trackOptsMap), @js($requiredTravelTimesMap), @js($isDisabled()))"
    x-init="init()"
>
    <div class="st-wrap">
        <table class="st-table">
            <thead>
                <tr>
                    <th style="min-width:190px;">{{ __('railsky.infrastructure.train_path.stops_table.col_station') }}</th>
                    <th>{{ __('railsky.infrastructure.train_path.stops_table.col_arrival_short') }}</th>
                    <th>{{ __('railsky.infrastructure.train_path.stops_table.col_departure_short') }}</th>
                    <th style="min-width:110px;">{{ __('railsky.infrastructure.train_path.stops_table.col_stop_type') }}</th>
                    <th style="min-width:90px;">{{ __('railsky.infrastructure.train_path.stops_table.col_zlm') }}</th>
                    @if(\App\Filament\Admin\Resources\InfTrainPathResource::$stopsPreviewHeader !== null)
                        <th style="min-width:80px;">{!! \App\Filament\Admin\Resources\InfTrainPathResource::$stopsPreviewHeader !!}</th>
                    @endif
                    <th style="min-width:90px;">{{ __('railsky.infrastructure.train_path.stops_table.col_track') }}</th>
                    <th style="min-width:46px; text-align:center;">{{ __('railsky.infrastructure.train_path.stops_table.col_trapezoid_sign_short') }}</th>
                    <th>{{ __('railsky.infrastructure.train_path.stops_table.col_remark') }}</th>
                </tr>
            </thead>
            <tbody wire:ignore>
                <template x-for="(stop, idx) in stops" :key="idx">
                    <tr>
                        {{-- Betriebsstelle (read-only) --}}
                        <td>
                            <span class="st-ro" x-text="stationLabel(stop.element_id)"></span>
                        </td>
                        {{-- Ankunft --}}
                        <td>
                            <input type="time" class="st-time"
                                x-model="stop.arrival_time"
                                :disabled="readOnly"
                                @change="onArrivalChange(idx)" />
                            <span x-show="!readOnly && segmentDeviation(idx) === 'underrun'"
                                class="st-warn-icon" :title="segmentDeviationTitle(idx)"
                                @click="resetToRequired(idx)">🛑</span>
                            <span x-show="!readOnly && segmentDeviation(idx) === 'overrun'"
                                class="st-warn-icon" :title="segmentDeviationTitle(idx)"
                                @click="resetToRequired(idx)">⚠️</span>
                        </td>
                        {{-- Abfahrt --}}
                        <td>
                            <input type="time" class="st-time"
                                x-model="stop.departure_time"
                                :disabled="readOnly"
                                @change="onDepartureChange(idx)" />
                        </td>
                        {{-- Haltart --}}
                        <td>
                            <select class="st-sel" x-model="stop.stop_type_id" :disabled="readOnly" @change="sync()">
                                <option value="">—</option>
                                @foreach($stopTypeOpts as $opt)
                                    <option value="{{ $opt['v'] }}">{{ $opt['l'] }}</option>
                                @endforeach
                            </select>
                        </td>
                        {{-- ZLM (free text, pre-filled from template) --}}
                        <td>
                            <input type="text" class="st-txt"
                                x-model="stop.zlm_text"
                                :disabled="readOnly"
                                @blur="sync()"
                                maxlength="200"
                                style="min-width:90px;" />
                        </td>
                        @if(\App\Filament\Admin\Resources\InfTrainPathResource::$stopsPreviewHeader !== null)
                            {{-- Read-only preview, recalculated by an optional add-on package; not persisted. --}}
                            <td>
                                <span class="st-ro" x-text="stop.stops_preview"></span>
                            </td>
                        @endif
                        {{-- Gleis (track dropdown — only tracks whose parent_id = stop.element_id) --}}
                        <td>
                            <select class="st-sel"
                                :disabled="readOnly"
                                @change="setTrack(idx, $event.target.value)"
                                style="min-width:90px;">
                                <option value="">—</option>
                                <template x-for="opt in tracksFor(stop.element_id)" :key="opt.v">
                                    <option :value="opt.v"
                                        :selected="opt.v === stop.track_element_id"
                                        x-text="opt.l"></option>
                                </template>
                            </select>
                        </td>
                        {{-- Trapeztafel --}}
                        <td style="text-align:center;">
                            <input type="checkbox"
                                x-model="stop.vor_trapeztafel"
                                :disabled="readOnly"
                                @change="sync()"
                                style="width:16px; height:16px; cursor:pointer;" />
                        </td>
                        {{-- Bemerkung --}}
                        <td>
                            <input type="text" class="st-txt"
                                x-model="stop.bemerkung"
                                :disabled="readOnly"
                                @blur="sync()" />
                        </td>
                    </tr>
                </template>
                <template x-if="stops.length === 0">
                    <tr>
                        <td colspan="9" class="st-empty">
                            {{ __('railsky.infrastructure.train_path.stops_table.no_route') }}
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    {{-- Hidden input synced to Filament form state --}}
    <input
        type="hidden"
        id="{{ $getId() }}"
        name="{{ $getName() }}"
        x-bind:value="JSON.stringify(stops)"
        @change.stop
    />
</div>

<script>
function stopsTablePicker(initialJson, stationOpts, stopTypeOpts, travelTimes, trackOptsMap, requiredTravelTimes, readOnly) {
    return {
        stops: [],
        stationOpts: stationOpts,
        stopTypeOpts: stopTypeOpts,
        travelTimes: travelTimes,
        trackOptsMap: trackOptsMap || {},
        requiredTravelTimes: requiredTravelTimes || {},
        readOnly: !!readOnly,
        _syncTimer: null,

        init() {
            this._load(initialJson);

            // Watch Livewire state: reload stops when the server changes them.
            // Two triggers:
            //  1. Empty value  → Von/Bis selects reset the table.
            //  2. Times differ → a server action (e.g. conflict resolution) shifted all stops.
            //     User-initiated syncs are skipped because the server echoes back the same
            //     times the client just sent, so the diff check returns false.
            try {
                this.$wire.watch('data.stops_json', (value) => {
                    if (!value || value === '[]') {
                        this.stops = [];
                        return;
                    }
                    try {
                        const incoming = JSON.parse(value);
                        if (incoming.length !== this.stops.length) {
                            this._load(value);
                            return;
                        }
                        const hasDiff = incoming.some((s, i) => {
                            const c = this.stops[i];
                            return !c
                                || (s.arrival_time   || '') !== (c.arrival_time   || '')
                                || (s.departure_time || '') !== (c.departure_time || '');
                        });
                        if (hasDiff) this._load(value);
                    } catch(e) { /* ignore parse errors */ }
                });
            } catch(e) {}

            // Use $wire.on() instead of window.addEventListener to avoid a race condition
            // where the window listener is removed (during Alpine re-init after modal close)
            // exactly when the stopsCalculated event fires. $wire.on() is managed by Livewire
            // and is guaranteed to be active after every component re-render.
            this.$wire.on('stopsCalculated', ({ json, requiredTravelTimesMap }) => {
                if (json) this._load(json);
                if (requiredTravelTimesMap) this.requiredTravelTimes = requiredTravelTimesMap;
            });
            this.$wire.on('stopsClear', () => {
                this.stops = [];
            });
        },

        stationLabel(id) {
            const opt = this.stationOpts.find(o => o.v == id);
            return opt ? opt.l : (id ? '?' : '—');
        },

        tracksFor(stationId) {
            return this.trackOptsMap[String(stationId)] || [];
        },

        getTravelMins(fromId, toId) {
            const key = `${fromId}:${toId}`;
            const rev  = `${toId}:${fromId}`;
            return this.travelTimes[key] ?? this.travelTimes[rev] ?? 5;
        },

        // Unlike getTravelMins() (autofill helper, always returns a number with a 5-min
        // fallback), this returns null when no reference value is known — absence means
        // "no comparison possible", not "assume 5 minutes".
        getRequiredMins(fromId, toId) {
            const key = `${fromId}:${toId}`;
            const rev  = `${toId}:${fromId}`;
            const v = this.requiredTravelTimes[key] ?? this.requiredTravelTimes[rev];
            return v === undefined ? null : v;
        },

        // Elapsed minutes between two "HH:MM" times, wrapping past midnight (operating day).
        minutesBetween(fromTime, toTime) {
            const [fh, fm] = fromTime.split(':').map(Number);
            const [th, tm] = toTime.split(':').map(Number);
            let diff = (th * 60 + tm) - (fh * 60 + fm);
            if (diff < 0) diff += 1440;
            return diff;
        },

        // Deviation of row idx's arrival time from the resolved required travel time to the
        // previous stop's departure (or arrival, if it's a pass-through). Returns 'underrun'
        // (faster than required — critical), 'overrun' (slower — extra buffer, unkritisch),
        // or null (matches exactly / no reference value known).
        segmentDeviation(idx) {
            if (idx === 0) return null;
            const prev = this.stops[idx - 1];
            const curr = this.stops[idx];
            const baseTime = prev.departure_time || prev.arrival_time;
            if (!baseTime || !curr.arrival_time) return null;
            const required = this.getRequiredMins(prev.element_id, curr.element_id);
            if (required === null) return null;
            const actual = this.minutesBetween(baseTime, curr.arrival_time);
            if (actual === required) return null;
            return actual < required ? 'underrun' : 'overrun';
        },

        segmentDeviationTitle(idx) {
            if (!this.segmentDeviation(idx)) return '';
            const prev = this.stops[idx - 1];
            const curr = this.stops[idx];
            const baseTime = prev.departure_time || prev.arrival_time;
            const actual = this.minutesBetween(baseTime, curr.arrival_time);
            const required = this.getRequiredMins(prev.element_id, curr.element_id);
            const diff = actual - required;
            return `Eingetragen ${actual} Min, benötigt ${required} Min (${diff > 0 ? '+' : ''}${diff} Min) — Klicken zum Übernehmen`;
        },

        // Click handler on the warning icon: resets this stop's arrival (and cascades onward,
        // same as any other manual arrival edit) to the streckenseitig ermittelte Fahrzeit.
        resetToRequired(idx) {
            const prev = this.stops[idx - 1];
            const curr = this.stops[idx];
            const baseTime = prev.departure_time || prev.arrival_time;
            const required = this.getRequiredMins(prev.element_id, curr.element_id);
            if (!baseTime || required === null) return;
            curr.arrival_time = this.addMins(baseTime, required);
            this.onArrivalChange(idx);
        },

        addMins(time, mins) {
            const [h, m] = time.split(':').map(Number);
            const total  = (h * 60 + m + mins) % 1440;
            return `${String(Math.floor(total / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`;
        },

        // When arrival time is manually edited: auto-adjust departure (+1 min), then cascade
        onArrivalChange(idx) {
            const stop = this.stops[idx];
            if (stop.arrival_time && idx < this.stops.length - 1) {
                stop.departure_time = this.addMins(stop.arrival_time, 1);
            }
            this._recalculateFrom(idx);
        },

        // When departure time is manually edited: cascade all subsequent stops
        onDepartureChange(idx) {
            this._recalculateFrom(idx);
        },

        // Called from @change on the Gleis select; sets track_element_id via the reactive array
        // (avoids the x-model + x-for race condition where x-model runs before x-for renders options)
        setTrack(idx, value) {
            this.stops[idx].track_element_id = value;
            this.onTrackChange(idx);
        },

        // Auto-set platform label from selected track element code, then sync to Livewire
        onTrackChange(idx) {
            const stop = this.stops[idx];
            const opt = this.tracksFor(stop.element_id).find(o => o.v === stop.track_element_id);
            stop.platform = opt ? opt.l : '';
            this.sync();
        },

        _recalculateFrom(changedIdx) {
            for (let i = changedIdx + 1; i < this.stops.length; i++) {
                const prev = this.stops[i - 1];
                const curr = this.stops[i];

                const baseTime = prev.departure_time || prev.arrival_time;
                if (!baseTime) break;

                // Prefer the resolver-based required time (respects the line's configured
                // calculation method — fixed template or physics) over the plain
                // InfTravelTime-only travelTimes map; only fall back to the latter (with its
                // 5-min default) when no resolver value is known for this pair.
                const required = this.getRequiredMins(prev.element_id, curr.element_id);
                const tMins = required !== null ? required : this.getTravelMins(prev.element_id, curr.element_id);
                curr.arrival_time = this.addMins(baseTime, tMins);

                if (i < this.stops.length - 1) {
                    curr.departure_time = this.addMins(curr.arrival_time, 1);
                } else {
                    curr.departure_time = '';
                }
            }
            this.sync();
        },

        _load(json) {
            try {
                const data = typeof json === 'string' ? JSON.parse(json) : (json || []);
                this.stops = data.map((s, i) => ({
                    element_id:             s.element_id             != null ? String(s.element_id)             : '',
                    arrival_time:           s.arrival_time           ? String(s.arrival_time).substring(0, 5)   : '',
                    departure_time:         s.departure_time         ? String(s.departure_time).substring(0, 5) : '',
                    stop_type_id:           s.stop_type_id != null ? String(s.stop_type_id) : '',
                    zlm_text:               s.zlm_text           || '',
                    stops_preview:          s.stops_preview      || '',
                    platform:               s.platform           || '',
                    track_element_id:       s.track_element_id   != null ? String(s.track_element_id) : '',
                    vor_trapeztafel:        !!s.vor_trapeztafel,
                    bemerkung:              s.bemerkung              || '',
                    sort_order:             s.sort_order             || (i + 1),
                }));
            } catch(e) {
                this.stops = [];
            }
        },

        _wireSetNow() {
            const payload = this.stops.map((s, i) => ({ ...s, sort_order: i + 1 }));
            this.$wire.set('data.stops_json', JSON.stringify(payload));
        },

        sync() {
            if (this.readOnly) return;
            clearTimeout(this._syncTimer);
            this._syncTimer = setTimeout(() => this._wireSetNow(), 100);
        },
    };
}
</script>
