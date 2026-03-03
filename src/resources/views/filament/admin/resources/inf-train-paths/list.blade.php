<x-filament-panels::page>

    {{-- Verkehrstagekalender-Filter --}}
    @php
        $calMonth    = \Carbon\Carbon::createFromFormat('Y-m', $calendarMonth ?: today()->format('Y-m'));
        $daysInMonth = $calMonth->daysInMonth;
        $todayStr    = today()->format('Y-m-d');
        $monthOptions = [];
        for ($i = -6; $i <= 18; $i++) {
            $m = today()->addMonths($i);
            $monthOptions[$m->format('Y-m')] = $m->translatedFormat('F Y');
        }
    @endphp

    <style>
    .tpCal-wrap   { background:#fff; border:1px solid #e5e7eb; border-radius:.75rem;
                    box-shadow:0 1px 3px rgba(0,0,0,.07); padding:.5rem .75rem .4rem; margin-bottom:1rem; }
    .dark .tpCal-wrap { background:#111827; border-color:#374151; }
    .tpCal-head   { display:flex; align-items:center; gap:.75rem; margin-bottom:.35rem; flex-wrap:wrap; }
    .tpCal-sel    { border:1px solid #d1d5db; border-radius:.375rem; background:#fff;
                    color:#111827; font-size:.8rem; padding:3px 8px; cursor:pointer; }
    .dark .tpCal-sel { background:#1f2937; border-color:#374151; color:#d1d5db; }
    .tpCal-label  { font-size:.75rem; color:#9ca3af; }
    .tpCal-label strong { color:#374151; }
    .dark .tpCal-label strong { color:#d1d5db; }
    .tpCal-clear  { font-size:.75rem; color:#ef4444; cursor:pointer; background:none; border:1px solid #fca5a5;
                    padding:2px 8px; border-radius:.25rem; line-height:1.4; }
    .tpCal-clear:hover { background:#fee2e2; }
    .tpCal-scroll { overflow-x:auto; }
    .tpCal-table  { border-collapse:collapse; white-space:nowrap; font-size:.75rem; }
    .tpCal-table th { padding:0 2px 3px; font-weight:400; color:#9ca3af; min-width:28px;
                      text-align:center; user-select:none; }
    .tpCal-table td { padding:1px 2px; text-align:center; }
    .tpCal-btn    { display:inline-flex; align-items:center; justify-content:center;
                    width:26px; height:26px; border-radius:.25rem; border:none;
                    background:transparent; color:#4b5563; font-size:.75rem; font-weight:500;
                    cursor:pointer; transition:background .15s; }
    .tpCal-btn:hover              { background:#f3f4f6; }
    .dark .tpCal-btn              { color:#9ca3af; }
    .dark .tpCal-btn:hover        { background:#1f2937; }
    .tpCal-btn.has-trains         { background:#dbeafe; color:#1d4ed8; font-weight:700; }
    .tpCal-btn.has-trains:hover   { background:#bfdbfe; }
    .dark .tpCal-btn.has-trains   { background:#1e3a5f; color:#93c5fd; }
    .tpCal-btn.is-today           { outline:2px solid #6366f1; outline-offset:-2px; }
    .tpCal-btn.is-selected        { background:#6366f1; color:#fff !important; font-weight:700; }
    .tpCal-btn.is-selected:hover  { background:#4f46e5; }
    </style>

    <div class="tpCal-wrap">
        <div class="tpCal-head">
            <select wire:model.live="calendarMonth" class="tpCal-sel">
                @foreach($monthOptions as $value => $label)
                    <option value="{{ $value }}" @selected($value === $calendarMonth)>{{ $label }}</option>
                @endforeach
            </select>

            @if($filterDate)
                <span class="tpCal-label">
                    Filter:&nbsp;<strong>{{ \Carbon\Carbon::parse($filterDate)->translatedFormat('d. F Y') }}</strong>
                </span>
                <button wire:click="clearDateFilter" class="tpCal-clear" title="Filter zurücksetzen">
                    × Filter löschen
                </button>
            @else
                <span class="tpCal-label">Verkehrstag anklicken, um Trassen zu filtern</span>
            @endif
        </div>

        <div class="tpCal-scroll">
            <table class="tpCal-table">
                <thead>
                    <tr>
                        @for($d = 1; $d <= $daysInMonth; $d++)
                            <th>{{ $calMonth->copy()->setDay($d)->isoFormat('dd') }}</th>
                        @endfor
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        @for($d = 1; $d <= $daysInMonth; $d++)
                            @php
                                $dateStr    = $calMonth->copy()->setDay($d)->format('Y-m-d');
                                $hasTrains  = in_array($dateStr, $datesWithTrains);
                                $isSelected = $dateStr === $filterDate;
                                $isToday    = $dateStr === $todayStr;
                                $classes    = 'tpCal-btn'
                                    . ($hasTrains  ? ' has-trains'  : '')
                                    . ($isToday    ? ' is-today'    : '')
                                    . ($isSelected ? ' is-selected' : '');
                            @endphp
                            <td>
                                <button
                                    wire:click="selectDate('{{ $dateStr }}')"
                                    class="{{ $classes }}"
                                    title="{{ $dateStr }}{{ $hasTrains ? ' · Trassen vorhanden' : '' }}"
                                >{{ $d }}</button>
                            </td>
                        @endfor
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{ $this->table }}

</x-filament-panels::page>
