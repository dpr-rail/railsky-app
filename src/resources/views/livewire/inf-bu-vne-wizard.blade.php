{{-- BÜV NE Berechnungs-Wizard --}}
<div class="w-full p-6" x-data="{}">

    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
            {{ __('railsky.infrastructure.level_crossing.wizard.title') }}:
            {{ $bu->display_name }}
        </h1>
        <p class="text-sm text-gray-500 mt-1">
            {{ $bu->line?->name }} | {{ $bu->km_formatted }} |
            {{ __('railsky.infrastructure.level_crossing.calc_type.' . $calcType) }}
        </p>
    </div>

    {{-- Step Progress Bar --}}
    <div class="flex items-center mb-8">
        @foreach(range(1, $maxStep) as $s)
            <div class="flex items-center {{ $s < $maxStep ? 'flex-1' : '' }}">
                <button
                    wire:click="goToStep({{ $s }})"
                    class="flex items-center justify-center w-10 h-10 rounded-full border-2 font-bold text-sm
                        {{ $step === $s ? 'bg-primary-600 border-primary-600 text-white' :
                           ($step > $s ? 'bg-green-500 border-green-500 text-white' :
                                         'bg-white border-gray-300 text-gray-500') }}"
                >
                    @if($step > $s)
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    @else
                        {{ $s }}
                    @endif
                </button>
                @if($s < $maxStep)
                    <div class="flex-1 h-0.5 mx-2 {{ $step > $s ? 'bg-green-500' : 'bg-gray-200' }}"></div>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Step Labels --}}
    <div class="flex justify-between text-xs text-gray-500 mb-6 -mt-4">
        <span>{{ __('railsky.infrastructure.level_crossing.wizard.steps.1') }}</span>
        <span>{{ __('railsky.infrastructure.level_crossing.wizard.steps.2') }}</span>
        <span>{{ __('railsky.infrastructure.level_crossing.wizard.steps.3') }}</span>
        <span>{{ __('railsky.infrastructure.level_crossing.wizard.steps.4') }}</span>
        <span>{{ __('railsky.infrastructure.level_crossing.wizard.steps.5') }}</span>
    </div>

    {{-- Flash message --}}
    @if(session()->has('message'))
        <div class="mb-4 p-4 bg-green-100 text-green-800 rounded-lg">
            {{ session('message') }}
        </div>
    @endif

    {{-- ── STEP 1: Ausgangsdaten ──────────────────────────────────────────── --}}
    @if($step === 1)
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-6">
            <h2 class="text-lg font-semibold mb-4">{{ __('railsky.infrastructure.level_crossing.wizard.steps.1') }}</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- Berechnungspfad (read-only) --}}
                <div class="col-span-2 p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg text-sm">
                    <strong>{{ __('railsky.infrastructure.level_crossing.fields.calculation_type') }}:</strong>
                    {{ __('railsky.infrastructure.level_crossing.calc_type.' . $calcType) }}
                    @if($calcType === 'strasse')
                        — sa<sub>soll</sub> = t<sub>a</sub> × v<sub>E</sub> / 3,6 | t<sub>a</sub> aus Anlage 3 BÜV NE (abhängig von v<sub>St</sub> und Sperrstrecke d<sub>p</sub>)
                    @elseif($calcType === 'privatweg')
                        — v<sub>Str</sub> = 10 km/h (fest) | sa<sub>soll</sub> = t<sub>a</sub> × v<sub>E</sub> / 3,6 | t<sub>a</sub> aus Anlage 3 BÜV NE
                    @else
                        — Gehgeschwindigkeit 5 km/h | sa<sub>soll</sub> = (v<sub>E</sub> / v<sub>Fu</sub>) × (d + d<sub>s</sub>)
                    @endif
                </div>

                {{-- 1. VEÜ Richtung + Gegenrichtung --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        VEÜ Richtung [km/h] *
                    </label>
                    <input type="number" wire:model.blur="veueRiKmh"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:ring-primary-500"
                        min="1" step="5">
                    @error('veueRiKmh') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        VEÜ Gegenrichtung [km/h] *
                    </label>
                    <input type="number" wire:model.blur="veueGeriKmh"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:ring-primary-500"
                        min="1" step="5">
                    @error('veueGeriKmh') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>


                {{-- 2. Kreuzungswinkel Alpha --}}
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Kreuzungswinkel α [°]
                        <span class="font-normal text-gray-400 ml-1">(Standard: 90° = rechtwinklig)</span>
                    </label>
                    <div class="flex items-center gap-3">
                        <input type="number" wire:model.blur="crossingAngleDeg"
                            class="w-40 rounded-lg border-gray-300 shadow-sm focus:ring-primary-500"
                            min="10" max="90" step="1">
                        <p class="text-xs text-gray-500">
                            Winkel im QI zwischen Straßenachse und Gleisachse.
                            90° = rechtwinklig, kleinere Werte = schräge Kreuzung.
                        </p>
                    </div>
                </div>

                {{-- 3. Bremstafel nach Anlage 5 BÜV NE --}}
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Bremsweg der Strecke (BÜV NE Anlage 5)
                    </label>
                    <select wire:model.live="brakingTableM"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:ring-primary-500 text-sm">
                        @foreach(\App\Services\InfBuVneCalculationService::BRAKING_TABLES as $m => $info)
                            <option value="{{ $m }}">{{ $m }} m – {{ $info['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- 3. Straßengeschwindigkeit --}}
                @if($calcType === 'strasse')
                    <div class="col-span-2">
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Straßengeschwindigkeit v<sub>St</sub> [km/h]
                            <span class="text-gray-400 font-normal ml-1">(bestimmt die Zeilen in Schritt 2)</span>
                        </p>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1">
                                    rechts der Bahn (rdb) — QI + QIV
                                </label>
                                <select wire:model.live="vstRdbKmh"
                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:ring-primary-500 text-sm">
                                    @foreach([50 => '50 km/h', 40 => '40 km/h', 30 => '30 km/h', 20 => '20 km/h', 10 => '10 km/h'] as $v => $lbl)
                                        <option value="{{ $v }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1">
                                    links der Bahn (ldb) — QII + QIII
                                </label>
                                <select wire:model.live="vstLdbKmh"
                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:ring-primary-500 text-sm">
                                    @foreach([50 => '50 km/h', 40 => '40 km/h', 30 => '30 km/h', 20 => '20 km/h', 10 => '10 km/h'] as $v => $lbl)
                                        <option value="{{ $v }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Schritt 2 zeigt nur die gewählte Geschwindigkeit + 10 km/h je Seite</p>
                    </div>
                @elseif($calcType === 'privatweg')
                    <div class="col-span-2 p-3 bg-gray-50 dark:bg-gray-700 rounded-lg text-sm text-gray-600 dark:text-gray-300">
                        Straßengeschwindigkeit: <strong>10 km/h</strong> (fest nach BÜV NE für Privatwege)
                    </div>
                @elseif($calcType === 'fussweg')
                    <div class="col-span-2 p-3 bg-gray-50 dark:bg-gray-700 rounded-lg text-sm text-gray-600 dark:text-gray-300">
                        Fußgängergeschwindigkeit: <strong>5 km/h</strong> (fest nach BÜV NE)
                    </div>
                @endif

                {{-- 4. Längsneigung --}}
                <div class="col-span-2">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Längsneigung (Zuschlag wenn &gt;7 %)</p>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Neigung links der Bahn, ldb (%)</label>
                            <input type="number" wire:model.blur="gradeLdbPct"
                                class="w-full rounded-lg border-gray-300 shadow-sm" step="0.1">
                            @if(abs($gradeLdbPct ?? 0) > 7)
                                <p class="mt-1 text-xs text-orange-500">⚠ Zuschlag aktiv (+20 %)</p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Neigung rechts der Bahn, rdb (%)</label>
                            <input type="number" wire:model.blur="gradeRdbPct"
                                class="w-full rounded-lg border-gray-300 shadow-sm" step="0.1">
                            @if(abs($gradeRdbPct ?? 0) > 7)
                                <p class="mt-1 text-xs text-orange-500">⚠ Zuschlag aktiv (+20 %)</p>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- 5. Sperrstrecke --}}
                @if($calcType !== 'fussweg')
                    <div class="col-span-2 p-4 bg-amber-50 dark:bg-amber-900/20 rounded-lg">
                        <p class="text-sm font-medium text-amber-800 dark:text-amber-300 mb-3">
                            Sperrstrecke d<sub>p</sub> [m] — örtlich ermittelt, auf volle Meter aufgerundet
                        </p>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1">
                                    links der Bahn (ldb) — QII + QIII
                                </label>
                                <input type="number" step="0.1" min="1" max="30"
                                    wire:model.blur="blockingDistanceLdb"
                                    class="w-full rounded-lg border-amber-300 shadow-sm focus:ring-amber-500 text-sm">
                                @if($blockingDistanceLdb > 0)
                                    @php $katLdb = \App\Services\InfBuVneCalculationService::categorizeDp((float)$blockingDistanceLdb); @endphp
                                    <p class="mt-1 text-xs text-amber-700">→ Anlage-3-Kategorie: <strong>≤ {{ $katLdb }} m</strong></p>
                                @else
                                    <p class="mt-1 text-xs text-gray-400">Standardwert 6 m wird verwendet</p>
                                @endif
                            </div>
                            <div>
                                <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1">
                                    rechts der Bahn (rdb) — QI + QIV
                                </label>
                                <input type="number" step="0.1" min="1" max="30"
                                    wire:model.blur="blockingDistanceRdb"
                                    class="w-full rounded-lg border-amber-300 shadow-sm focus:ring-amber-500 text-sm">
                                @if($blockingDistanceRdb > 0)
                                    @php $katRdb = \App\Services\InfBuVneCalculationService::categorizeDp((float)$blockingDistanceRdb); @endphp
                                    <p class="mt-1 text-xs text-amber-700">→ Anlage-3-Kategorie: <strong>≤ {{ $katRdb }} m</strong></p>
                                @else
                                    <p class="mt-1 text-xs text-gray-400">Standardwert 6 m wird verwendet</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

            </div>
        </div>
    @endif

    {{-- ── STEP 2: Messungen ─────────────────────────────────────────────── --}}
    @if($step === 2)
        <div class="space-y-6">
            @foreach(['I' => ['label' => 'Richtung / rechts der Bahn (rdb)', 'dir' => 'ri'], 'II' => ['label' => 'Richtung / links der Bahn (ldb)', 'dir' => 'ri'], 'III' => ['label' => 'Gegenrichtung / links der Bahn (ldb)', 'dir' => 'geri'], 'IV' => ['label' => 'Gegenrichtung / rechts der Bahn (rdb)', 'dir' => 'geri']] as $q => $qInfo)
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5">
                    <div class="flex justify-between items-center mb-3">
                        <h3 class="font-semibold text-gray-900 dark:text-white">
                            Quadrant {{ $q }} – {{ $qInfo['label'] }}
                        </h3>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-xs text-gray-500 border-b bg-gray-50">
                                    <th class="text-left py-2 px-2">v<sub>St</sub> [km/h]</th>
                                    <th class="text-left py-2 px-2">l<sub>a</sub> [m]<br><span class="font-normal text-gray-400">Sehpunkt</span></th>
                                    <th class="text-left py-2 px-2 bg-blue-50">sa Soll [m]</th>
                                    <th class="text-left py-2 px-2">sa Ist [m]<br><span class="font-normal text-gray-400">gemessen</span></th>
                                    <th class="text-left py-2 px-2">sa Ist n.Verb. [m]</th>
                                    <th class="text-left py-2 px-2 bg-blue-50">mögl. VEÜ<br><span class="font-normal text-xs text-gray-400">Ist / n.Verb.</span></th>
                                    <th class="text-left py-2 px-2 bg-blue-50">erf. sa [m]<br><span class="font-normal text-xs text-gray-400">Ist / n.Verb.</span></th>
                                    <th class="w-6"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($measurements[$q] as $idx => $row)
                                    @php
                                        $saIst  = (float)($row['sa_ist_current_m'] ?? 0);
                                        $saSoll = (float)($row['sa_soll_m'] ?? 0);
                                        $rowBg  = ($saIst > 0 && $saSoll > 0)
                                            ? ($saIst >= $saSoll ? 'bg-green-50' : 'bg-red-50')
                                            : '';
                                    @endphp
                                    <tr class="border-b border-gray-100 {{ $rowBg }}">
                                        {{-- vSt: fix, read-only --}}
                                        <td class="py-2 px-2 font-medium text-gray-700">
                                            {{ $row['vst_kmh'] }} km/h
                                        </td>
                                        {{-- la: aus Anlage 3, read-only --}}
                                        <td class="py-2 px-2 text-gray-500 font-mono">
                                            {{ number_format((float)($row['ia_m'] ?? 0), 0) }} m
                                        </td>
                                        {{-- sa Soll: berechnet --}}
                                        <td class="py-2 px-2 bg-blue-50 font-mono font-medium">
                                            {{ $saSoll > 0 ? number_format($saSoll, 1) : '–' }}
                                        </td>
                                        {{-- sa Ist: User-Eingabe --}}
                                        <td class="py-2 px-2">
                                            <input type="number" step="0.1" min="0"
                                                wire:model="measurements.{{ $q }}.{{ $idx }}.sa_ist_current_m"
                                                wire:change="calcRowLive('{{ $q }}', {{ $idx }})"
                                                class="w-24 rounded border-gray-300 text-sm py-1 px-2"
                                                placeholder="messen">
                                        </td>
                                        {{-- sa Ist nach Verbesserung --}}
                                        <td class="py-2 px-2">
                                            <input type="number" step="0.1" min="0"
                                                wire:model="measurements.{{ $q }}.{{ $idx }}.sa_ist_improved_m"
                                                wire:change="calcRowLive('{{ $q }}', {{ $idx }})"
                                                class="w-24 rounded border-gray-300 text-sm py-1 px-2"
                                                placeholder="opt.">
                                        </td>
                                        {{-- mögliche VEÜ: aktuell / nach Verbesserung --}}
                                        <td class="py-2 px-2 bg-blue-50 font-mono text-sm">
                                            <span>{{ $row['veue_current_kmh'] ? $row['veue_current_kmh'] . ' km/h' : '–' }}</span>
                                            @if(!empty($row['veue_improved_kmh']))
                                                <br><span class="text-green-700 font-medium">{{ $row['veue_improved_kmh'] }} km/h</span>
                                            @endif
                                        </td>
                                        {{-- erf. sa: aktuell / nach Verbesserung --}}
                                        <td class="py-2 px-2 bg-blue-50 font-mono text-sm">
                                            <span>{{ isset($row['erforderl_sa_m']) && $row['erforderl_sa_m'] > 0 ? number_format((float)$row['erforderl_sa_m'], 1) : '–' }}</span>
                                            @if(!empty($row['erforderl_sa_imp_m']))
                                                <br><span class="text-green-700 font-medium">{{ number_format((float)$row['erforderl_sa_imp_m'], 1) }}</span>
                                            @endif
                                        </td>
                                        {{-- Löschen nur für 5 km/h-Zeile --}}
                                        <td class="py-2">
                                            @if((int)($row['vst_kmh'] ?? 0) === 5)
                                                <button wire:click="removeMeasurementRow('{{ $q }}', {{ $idx }})"
                                                    class="text-red-400 hover:text-red-600 text-xs" title="5 km/h entfernen">×</button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- ── STEP 3: Berechnungsergebnis ──────────────────────────────────── --}}
    @if($step === 3)
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-6">
            <h2 class="text-lg font-semibold mb-4">Berechnungsergebnisse</h2>

            @foreach([
                'ri'   => ['label' => 'Richtung',      'quadrants' => ['I' => 'Ri/rdb', 'II' => 'Ri/ldb'],     'veue' => $veueEffectiveRi,   'veue_imp' => $veueEffectiveRiImp,   'nominal' => $veueRiKmh],
                'geri' => ['label' => 'Gegenrichtung', 'quadrants' => ['III' => 'GeRi/rdb', 'IV' => 'GeRi/ldb'], 'veue' => $veueEffectiveGeri, 'veue_imp' => $veueEffectiveGeriImp, 'nominal' => $veueGeriKmh],
            ] as $dirGroup)
                {{-- Richtungs-Header mit maßgebender VEÜ --}}
                <div class="mb-1 mt-4 flex items-center gap-3 flex-wrap">
                    <h3 class="font-semibold text-gray-800 dark:text-gray-200">{{ $dirGroup['label'] }}</h3>
                    @if($dirGroup['veue'])
                        <span class="text-sm font-medium px-2 py-0.5 rounded
                            {{ $dirGroup['veue'] < ($dirGroup['nominal'] ?? 0)
                               ? 'bg-amber-100 text-amber-800'
                               : 'bg-green-100 text-green-800' }}">
                            VEÜ Ist: {{ $dirGroup['veue'] }} km/h
                        </span>
                    @endif
                    @if($dirGroup['veue_imp'] && $dirGroup['veue_imp'] !== $dirGroup['veue'])
                        <span class="text-sm font-medium px-2 py-0.5 rounded bg-blue-100 text-blue-800">
                            VEÜ n.Verb.: {{ $dirGroup['veue_imp'] }} km/h
                        </span>
                    @endif
                </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-4">
                @foreach($dirGroup['quadrants'] as $q => $qLabel)
                    <div>
                        <h3 class="font-medium text-gray-700 mb-2">Quadrant {{ $q }} ({{ $qLabel }})</h3>
                        @if(empty($calcResults[$q]))
                            <p class="text-gray-400 text-sm">Keine Messreihen eingegeben</p>
                        @else
                            <div class="overflow-x-auto">
                                <table class="text-xs w-full">
                                    <thead>
                                        <tr class="text-gray-400 border-b">
                                            <th class="text-left py-1 pr-2">v<sub>St</sub></th>
                                            <th class="text-left py-1 pr-2">sa Soll</th>
                                            <th class="text-left py-1 pr-2">sa Ist</th>
                                            <th class="text-left py-1 pr-2">mögl. VEÜ</th>
                                            <th class="text-left py-1 pr-2 text-blue-500">n.Verb.</th>
                                            <th class="text-left py-1">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($calcResults[$q] as $row)
                                            <tr class="border-b {{ $row['status'] === 'green' ? 'bg-green-50' : ($row['status'] === 'yellow' ? 'bg-yellow-50' : ($row['status'] === 'red' ? 'bg-red-50' : '')) }}">
                                                <td class="py-1 pr-2 text-gray-500">{{ $row['vst_kmh'] ?? '–' }}</td>
                                                <td class="py-1 pr-2">{{ number_format($row['sa_soll_m'], 1) }} m</td>
                                                <td class="py-1 pr-2">{{ $row['sa_ist_current_m'] ? number_format($row['sa_ist_current_m'], 1).' m' : '–' }}</td>
                                                <td class="py-1 pr-2">{{ $row['veue_possible'] ?? '–' }} km/h</td>
                                                <td class="py-1 pr-2 text-blue-700 font-medium">
                                                    {{ isset($row['veue_possible_imp']) ? $row['veue_possible_imp'].' km/h' : '–' }}
                                                </td>
                                                <td class="py-1">
                                                    @if($row['status'] === 'green')
                                                        <span class="text-green-600">✓ OK</span>
                                                    @elseif($row['status'] === 'yellow')
                                                        <span class="text-yellow-600">⚠ n.Verb.</span>
                                                    @elseif($row['status'] === 'red')
                                                        <span class="text-red-600">✗ Def.</span>
                                                    @else
                                                        <span class="text-gray-400">–</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>{{-- end grid Quadranten --}}
            @endforeach{{-- end Richtungs-Loop --}}
        </div>
    @endif

    {{-- ── STEP 4: Nahe BÜ + Signale ─────────────────────────────────────── --}}
    @if($step === 4)
        <div class="space-y-4">
            {{-- Signal-Positionen --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-6">
                <h2 class="text-lg font-semibold mb-4">Signal-Positionen</h2>

                @foreach(['ri' => 'Richtung', 'geri' => 'Gegenrichtung'] as $dir => $dirLabel)
                    @php $pos = $signalPositions[$dir] ?? []; @endphp
                    <div class="mb-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                        <h3 class="font-medium text-gray-700 dark:text-gray-300 mb-2">{{ $dirLabel }}</h3>

                        @if($pos['no_signals_needed'] ?? false)
                            <p class="text-green-600 text-sm">✓ Keine Geschwindigkeitsreduzierung erforderlich (VEÜ = Liniengeschwindigkeit)</p>
                        @elseif(empty($pos) || $pos['lf6_km'] === null)
                            <p class="text-gray-400 text-sm">Keine Signalberechnung möglich (VEÜ oder Streckengeschwindigkeit fehlt)</p>
                        @else
                            @php
                                $bue4          = $pos['bue4_positions'] ?? [];
                                $bue4Positions = $bue4['positions']     ?? [];

                                // Alle Signale in eine sortierbare Liste packen
                                $sigItems = [];
                                if (!empty($pos['lf6_km'])) {
                                    $sigItems[] = ['km' => (float)$pos['lf6_km'], 'type' => 'lf6'];
                                }
                                if (!empty($pos['lf7_km'])) {
                                    $sigItems[] = ['km' => (float)$pos['lf7_km'], 'type' => 'lf7'];
                                }
                                if (!empty($pos['lf7_bue_km'])) {
                                    $sigItems[] = ['km' => (float)$pos['lf7_bue_km'], 'type' => 'lf7bue'];
                                }
                                foreach ($bue4Positions as $tafel) {
                                    $sigItems[] = ['km' => (float)$tafel['km'], 'type' => 'bue4', 'tafel' => $tafel];
                                }

                                // Ri: aufsteigend nach km | GeRi: absteigend nach km
                                usort($sigItems, fn($a, $b) =>
                                    $dir === 'ri'
                                        ? $a['km'] <=> $b['km']
                                        : $b['km'] <=> $a['km']
                                );
                            @endphp

                            {{-- Zweipunktzeichen-Option (vor der sortierten Liste) --}}
                            @if($bue4['can_use_single'] ?? false)
                                <div class="mb-2">
                                    <label class="flex items-center gap-2 text-xs text-amber-700 cursor-pointer">
                                        <input type="checkbox"
                                            wire:model.live="{{ $dir === 'ri' ? 'bue4SingleRi' : 'bue4SingleGeri' }}"
                                            class="rounded border-gray-300 text-amber-600">
                                        Zweipunktzeichen verwenden
                                        <span class="text-gray-500">(max. sa = {{ $bue4['max_sa_m'] }} m ≤ 300 m → eine Tafel zulässig)</span>
                                    </label>
                                </div>
                            @endif

                            <dl class="grid grid-cols-2 gap-2 text-sm">
                                @foreach($sigItems as $item)
                                    @if($item['type'] === 'lf6')
                                        <dt class="text-gray-500">Lf 6 (Ankündesignal):</dt>
                                        <dd class="font-mono">
                                            km {{ number_format($item['km'], 3, ',', '.') }}
                                            <span class="text-gray-400">({{ $pos['lf6_dist_m'] }} m vor BÜ)</span>
                                            &rarr; <strong>{{ $pos['lf6_speed_kmh'] }} km/h</strong>
                                        </dd>

                                    @elseif($item['type'] === 'lf7')
                                        <dt class="text-gray-500">Lf 7 (Beginn VEÜ):</dt>
                                        <dd class="font-mono">
                                            km {{ number_format($item['km'], 3, ',', '.') }}
                                            <span class="text-gray-400">({{ $pos['lf7_dist_m'] }} m vor BÜ)</span>
                                            &rarr; <strong>{{ $pos['lf7_speed_kmh'] }} km/h</strong>
                                        </dd>
                                        {{-- Bremsweg direkt nach Lf7 anzeigen --}}
                                        @if(!empty($pos['sb_m']))
                                            <dt class="text-gray-400 text-xs pl-3">↳ Bremsweg (sb):</dt>
                                            <dd class="font-mono text-xs text-gray-500">
                                                {{ $pos['sb_m'] }} m
                                                <span class="text-gray-400">
                                                    (Anlage 5: VE {{ $pos['line_speed_kmh'] ?? '?' }} km/h
                                                    &rarr; VEÜ {{ $pos['lf7_speed_kmh'] ?? '?' }} km/h)
                                                </span>
                                            </dd>
                                        @endif

                                    @elseif($item['type'] === 'lf7bue')
                                        <dt class="text-gray-500">Lf 7 + BÜ (Hochsignal.):</dt>
                                        <dd class="font-mono">
                                            km {{ number_format($item['km'], 3, ',', '.') }}
                                            &rarr; <strong>{{ $pos['lf7_bue_speed_kmh'] }} km/h</strong>
                                            <span class="text-gray-400">(Wiedererhöhung auf Liniengeschwindigkeit)</span>
                                        </dd>

                                    @elseif($item['type'] === 'bue4')
                                        @php $tafel = $item['tafel']; @endphp
                                        <dt class="text-gray-500">
                                            Bü 4 – vSt {{ $tafel['vst_kmh'] }} km/h:
                                            @if($tafel['two_dots'])
                                                <span class="text-xs text-amber-600">(Zweipunkt)</span>
                                            @endif
                                        </dt>
                                        <dd class="font-mono">
                                            km {{ number_format((float)$tafel['km'], 3, ',', '.') }}
                                            <span class="text-gray-400">({{ $tafel['sa_m'] }} m vor BÜ)</span>
                                            @if($tafel['two_dots'])
                                                <span class="text-xs text-amber-600 block">
                                                    Pfeifsignal ~{{ round($tafel['sa_m'] / 2) }} m vor BÜ wiederholen
                                                </span>
                                            @endif
                                        </dd>
                                    @endif
                                @endforeach

                                @if($pos['overlap_warning'] ?? false)
                                    <dt class="col-span-2 text-orange-500">
                                        ⚠ Überlappung mit BÜ #{{ $pos['overlap_with'] }}
                                        ({{ $pos['overlap_dist_m'] }} m) – Lf7+BÜ-Zusatzschild entfällt
                                    </dt>
                                @endif
                            </dl>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Variante B: Lf7+BÜ-Zusatzschild --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-6">
                <h3 class="font-semibold mb-3">Signalvariante</h3>
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" wire:model.live="useSpeedRaise"
                        class="mt-1 rounded border-gray-300 text-primary-600">
                    <span class="text-sm">
                        <strong>Variante B:</strong> Lf 7 + Zusatzschild BÜ (Höhersignalisierung) –
                        Wiedererhöhung auf Liniengeschwindigkeit direkt am BÜ.
                        <span class="text-gray-500">Nur möglich wenn kein naher BÜ die Signalfolge stört.</span>
                    </span>
                </label>
            </div>

            {{-- ── Handlungsempfehlungen nach BÜV NE Anlage 6 ──────────────── --}}
            @if(!empty($optimizationRecommendations))
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-6">
                    <h3 class="font-semibold mb-4 text-gray-900 dark:text-white">
                        Handlungsempfehlungen nach BÜV NE
                        <span class="ml-2 text-sm font-normal text-gray-500">({{ count($optimizationRecommendations) }})</span>
                    </h3>
                    <div class="space-y-3">
                        @foreach($optimizationRecommendations as $rec)
                            @php
                                $borderClass = match($rec['severity']) {
                                    'critical' => 'border-red-400 bg-red-50 dark:bg-red-900/20',
                                    'warning'  => 'border-amber-400 bg-amber-50 dark:bg-amber-900/20',
                                    default    => 'border-blue-300 bg-blue-50 dark:bg-blue-900/20',
                                };
                                $iconClass = match($rec['severity']) {
                                    'critical' => 'text-red-600',
                                    'warning'  => 'text-amber-600',
                                    default    => 'text-blue-600',
                                };
                                $icon = match($rec['severity']) {
                                    'critical' => '⛔',
                                    'warning'  => '⚠',
                                    default    => 'ℹ',
                                };
                            @endphp
                            <div class="border-l-4 {{ $borderClass }} rounded-r-lg p-4">
                                <div class="flex items-start gap-3">
                                    <span class="{{ $iconClass }} text-base font-bold mt-0.5 shrink-0">{{ $icon }}</span>
                                    <div class="flex-1 min-w-0">
                                        <p class="font-semibold text-sm text-gray-900 dark:text-white">
                                            {{ $rec['title'] }}
                                            <span class="ml-2 text-xs font-normal text-gray-400">{{ $rec['regulation'] }}</span>
                                        </p>
                                        <p class="text-sm mt-1 text-gray-700 dark:text-gray-300">{{ $rec['text'] }}</p>
                                        <p class="text-sm mt-2 font-medium text-gray-900 dark:text-white">
                                            Maßnahme: {{ $rec['action'] }}
                                        </p>
                                        {{-- Detailwerte je Regeltyp --}}
                                        @if(!empty($rec['data']))
                                            <div class="mt-2 flex flex-wrap gap-3 text-xs text-gray-500">
                                                @if(isset($rec['data']['sb1_m']) && $rec['data']['sb1_m'])
                                                    <span>sb I = {{ $rec['data']['sb1_m'] }} m</span>
                                                @endif
                                                @if(isset($rec['data']['sbII_m']) && $rec['data']['sbII_m'])
                                                    <span>sbII = {{ $rec['data']['sbII_m'] }} m</span>
                                                @endif
                                                @if(isset($rec['data']['veue_a_new_kmh']) && $rec['data']['veue_a_new_kmh'])
                                                    <span>Option A: VEÜ max. <strong>{{ $rec['data']['veue_a_new_kmh'] }} km/h</strong></span>
                                                @endif
                                                @if(isset($rec['data']['lf67_combined_km']) && $rec['data']['lf67_combined_km'])
                                                    <span>Option B: Lf 6/7 I bei <strong>km {{ number_format((float)$rec['data']['lf67_combined_km'], 3, ',', '.') }}</strong></span>
                                                @endif
                                                @if(isset($rec['data']['lf7_at_sa_km']) && $rec['data']['lf7_at_sa_km'])
                                                    <span>Lf 7 bei <strong>km {{ number_format((float)$rec['data']['lf7_at_sa_km'], 3, ',', '.') }}</strong></span>
                                                    <span>Sa = {{ $rec['data']['sa_b_m'] }} m</span>
                                                @endif
                                                @if(isset($rec['data']['dist_between_m']))
                                                    <span>Abstand Tafeln: {{ $rec['data']['dist_between_m'] }} m</span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Nahe BÜ --}}
            @if(!empty($nearbyBue))
                <div class="bg-orange-50 dark:bg-orange-900/20 rounded-xl p-4">
                    <h3 class="font-semibold text-orange-800 dark:text-orange-200 mb-2">
                        ⚠ Nahe Bahnübergänge in der Signalreichweite
                    </h3>
                    <ul class="space-y-1 text-sm">
                        @foreach($nearbyBue as $nearby)
                            <li>
                                <strong>BÜ {{ $nearby['bu_number'] }}</strong>
                                {{ $nearby['designation'] }}
                                – km {{ number_format((float)$nearby['km'], 3, ',', '.') }}
                                ({{ number_format($nearby['dist_m'], 0) }} m entfernt)
                            </li>
                        @endforeach
                    </ul>
                    @if($hasOverlap)
                        <div class="mt-3 p-3 bg-orange-100 rounded text-orange-700 text-sm">
                            Signalbereiche überlappen – kombinierte Anordnung nach BÜV NE erforderlich.
                            Bitte Signalpositionen des benachbarten BÜ manuell abstimmen.
                        </div>
                    @endif
                </div>
            @else
                <div class="bg-green-50 dark:bg-green-900/20 rounded-xl p-4 text-sm text-green-700">
                    ✓ Keine nahen Bahnübergänge in der Signalreichweite – Standardanordnung möglich
                </div>
            @endif
        </div>
    @endif

    {{-- ── STEP 5: SVG-Vorschau + Übernehmen ───────────────────────────── --}}
    @if($step === 5)
        <div class="space-y-4">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-6">
                <h2 class="text-lg font-semibold mb-4">Vorschau</h2>

                @if(!empty($svgData))
                    @include('components.buvne-crossing-svg', ['data' => $svgData])
                @else
                    <p class="text-gray-400">SVG-Daten werden geladen…</p>
                @endif
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-6">
                <h2 class="text-lg font-semibold mb-2">Zusammenfassung</h2>
                <p class="text-sm text-gray-500 mb-4">
                    Alle Berechnungsergebnisse, Sichtflächenmessungen und Signal-Positionen
                    werden im System gespeichert.
                </p>

                <button
                    wire:click="saveAll"
                    wire:loading.attr="disabled"
                    class="px-6 py-3 bg-primary-600 text-white font-semibold rounded-xl hover:bg-primary-700 disabled:opacity-50"
                >
                    <span wire:loading.remove>{{ __('railsky.infrastructure.level_crossing.wizard.save_all') }}</span>
                    <span wire:loading>{{ __('railsky.infrastructure.level_crossing.wizard.saving') }}</span>
                </button>
            </div>
        </div>
    @endif

    {{-- Navigation Buttons (sticky bottom) --}}
    <div class="sticky bottom-0 z-10 flex justify-between mt-6 pt-4 pb-2 bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-700">
        <button
            @if($step <= 1) disabled @endif
            wire:click="prevStep"
            class="px-5 py-2.5 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 disabled:opacity-40 font-medium"
        >
            ← {{ __('railsky.infrastructure.level_crossing.wizard.prev') }}
        </button>

        <div class="flex items-center gap-3">
            <span class="text-sm text-gray-500">Schritt {{ $step }} / {{ $maxStep }}</span>
            @if($step < $maxStep)
                <button
                    wire:click="nextStep"
                    wire:loading.attr="disabled"
                    wire:target="nextStep"
                    class="px-6 py-2.5 bg-primary-600 text-white rounded-lg hover:bg-primary-700 font-semibold disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="nextStep">{{ __('railsky.infrastructure.level_crossing.wizard.next') }} →</span>
                    <span wire:loading wire:target="nextStep">…</span>
                </button>
            @endif
        </div>
    </div>
</div>
