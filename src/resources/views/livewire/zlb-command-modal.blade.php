<div class="fixed inset-0 bg-black/60 flex items-start justify-center z-50 overflow-y-auto py-8">
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-2xl w-full max-w-3xl mx-4 my-4">

        {{-- Header --}}
        <div class="flex items-center justify-between p-5 border-b dark:border-gray-700">
            <div>
                <h2 class="text-lg font-bold">{{ __('railsky.zlb.command.title') }}</h2>
                @if($command)
                    <p class="text-xs text-gray-500 mt-0.5">
                        Nr. {{ $command->sequence_number }} —
                        {{ __('railsky.zlb.command.status') }}: {{ __('railsky.zlb.command.statuses.'.$command->status) }}
                    </p>
                @endif
            </div>
            <button wire:click="$dispatch('close-command-modal')"
                    class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-xl font-bold">✕</button>
        </div>

        {{-- Step: REVOKED --}}
        @if($step === 'revoked')
            <div class="p-6 text-center">
                <div class="text-5xl mb-3">⛔</div>
                <h3 class="text-lg font-semibold text-red-700 dark:text-red-400">{{ __('railsky.zlb.command.revoked_title') }}</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400 mt-2">{{ $command?->revocation_note }}</p>
            </div>

        {{-- Step: LOCATION CONFIRMED — show full command --}}
        @elseif($step === 'location_confirmed' && $command)
            <div class="p-5 space-y-4">
                <div class="bg-green-50 dark:bg-green-900/20 border border-green-300 dark:border-green-700 rounded p-3 text-sm text-green-800 dark:text-green-300">
                    ✅ {{ __('railsky.zlb.command.location_confirmed_note') }}
                    <span class="font-mono text-xs ml-2">{{ $command->location_confirmed_at?->format('H:i') }}</span>
                </div>

                {{-- Tf location summary --}}
                <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-700 rounded p-3 text-sm">
                    <p class="font-semibold text-blue-800 dark:text-blue-300">{{ __('railsky.zlb.command.tf_location') }}:</p>
                    @if($command->location_type === 'km')
                        km {{ $command->location_km }}
                    @elseif($command->location_type === 'station_track')
                        {{ $command->location_station }}, {{ __('railsky.zlb.labels.track') }} {{ $command->location_track }}
                    @elseif($command->location_type === 'before_signal')
                        {{ __('railsky.zlb.labels.before_signal') }} {{ $command->location_signal }} (km {{ $command->location_signal_km }})
                    @endif
                </div>

                {{-- Action buttons --}}
                <div class="flex gap-3 pt-2">
                    <button wire:click="revokeCommand"
                            wire:confirm="{{ __('railsky.zlb.confirms.revoke_command') }}"
                            class="px-4 py-2 text-sm bg-red-600 text-white rounded hover:bg-red-700">
                        ⛔ {{ __('railsky.zlb.actions.revoke') }}
                    </button>
                </div>
            </div>

        {{-- Step: LOCATION PENDING — poll for update --}}
        @elseif($step === 'location_pending' && $command)
            <div class="p-6 text-center" wire:poll.5000ms="pollForLocationUpdate">
                <div class="text-4xl mb-3 animate-pulse">📍</div>
                <h3 class="font-semibold mb-2">{{ __('railsky.zlb.command.location_pending_title') }}</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('railsky.zlb.command.location_pending_body') }}</p>

                @if($command->location_submitted_at)
                    <div class="mt-4 p-3 bg-gray-50 dark:bg-gray-700 rounded text-sm text-left">
                        <p class="font-semibold text-gray-700 dark:text-gray-300">{{ __('railsky.zlb.command.tf_reports') }}:</p>
                        @if($command->location_type === 'km')
                            <p class="mt-1">km <strong>{{ $command->location_km }}</strong></p>
                        @elseif($command->location_type === 'station_track')
                            <p class="mt-1">{{ $command->location_station }}, {{ __('railsky.zlb.labels.track') }} <strong>{{ $command->location_track }}</strong></p>
                        @elseif($command->location_type === 'before_signal')
                            <p class="mt-1">{{ __('railsky.zlb.labels.before_signal') }} <strong>{{ $command->location_signal }}</strong> (km {{ $command->location_signal_km }})</p>
                        @endif
                        <p class="text-xs text-gray-400 mt-1">{{ $command->location_submitted_at->format('H:i:s') }}</p>
                    </div>

                    <div class="flex justify-center gap-3 mt-4">
                        <button wire:click="confirmLocation"
                                class="px-4 py-2 text-sm bg-green-600 text-white rounded hover:bg-green-700">
                            ✅ {{ __('railsky.zlb.actions.confirm_location') }}
                        </button>
                        <button wire:click="rejectLocation"
                                class="px-4 py-2 text-sm bg-red-600 text-white rounded hover:bg-red-700">
                            ❌ {{ __('railsky.zlb.actions.reject_location') }}
                        </button>
                    </div>
                @else
                    <p class="text-xs text-gray-400 mt-3">{{ __('railsky.zlb.command.waiting_for_tf') }}</p>
                @endif
            </div>

        {{-- Step: SMS SENT — waiting --}}
        @elseif($step === 'sms' && $command)
            <div class="p-6 text-center" wire:poll.5000ms="pollForLocationUpdate">
                <div class="text-4xl mb-3">📱</div>
                <h3 class="font-semibold mb-2">{{ __('railsky.zlb.command.sms_sent_title') }}</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    {{ __('railsky.zlb.command.sms_sent_body', ['number' => $command->sms_phone_number]) }}
                </p>
                <p class="text-xs text-gray-400 mt-2 animate-pulse">{{ __('railsky.zlb.command.waiting_for_tf') }}</p>

                <div class="mt-4">
                    <button wire:click="revokeCommand"
                            wire:confirm="{{ __('railsky.zlb.confirms.revoke_command') }}"
                            class="px-3 py-1.5 text-xs bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300 rounded hover:bg-red-200 dark:hover:bg-red-800">
                        {{ __('railsky.zlb.actions.revoke') }}
                    </button>
                </div>
            </div>

        {{-- Step: FORM — create/edit the ZLB-Befehl --}}
        @else
            <div class="p-5 space-y-5 max-h-[75vh] overflow-y-auto">

                {{-- Train number --}}
                <div>
                    <label class="block text-sm font-semibold mb-1">{{ __('railsky.zlb.command.for_train') }}</label>
                    <input wire:model="zugNummer" type="text" maxlength="20"
                           class="border rounded px-3 py-2 w-40 dark:bg-gray-700 dark:border-gray-600"
                           placeholder="z.B. 7001">
                </div>

                {{-- ====================== --}}
                {{-- Section a)             --}}
                {{-- ====================== --}}
                <div class="border rounded-lg p-4 dark:border-gray-600">
                    <label class="flex items-center gap-2 font-semibold cursor-pointer mb-3">
                        <input type="checkbox" wire:model.live="sectionAEnabled" class="rounded">
                        a) {{ __('railsky.zlb.command.section_a_title') }}
                    </label>
                    @if($sectionAEnabled)
                        <div class="space-y-3">

                            {{-- Reason dropdown --}}
                            @if(count($reasonOptions) > 0)
                                <div>
                                    <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block font-medium">
                                        {{ __('railsky.zlb.command.select_reason') }}
                                    </label>
                                    <select wire:model.live="aSelectedReasonId"
                                            class="border rounded px-2 py-1.5 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                                        <option value="">— {{ __('railsky.zlb.command.reason_placeholder') }} —</option>
                                        @foreach($reasonOptions as $id => $label)
                                            <option value="{{ $id }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <div class="grid grid-cols-2 gap-3 pt-1">
                                <div>
                                    <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.grund_number') }}</label>
                                    <input wire:model="aGrundNumber" type="text" maxlength="10"
                                           class="border rounded px-2 py-1 w-24 text-sm dark:bg-gray-700 dark:border-gray-600">
                                </div>
                                <div class="col-span-1">
                                    <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.grund_text') }}</label>
                                    <input wire:model="aGrundText" type="text" maxlength="255"
                                           class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3 items-center">
                                <div>
                                    <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.speed_kmh') }}</label>
                                    <input wire:model="aSpeedKmh" type="number" min="0" max="300"
                                           class="border rounded px-2 py-1 w-28 text-sm dark:bg-gray-700 dark:border-gray-600"
                                           :disabled="aAufSicht">
                                </div>
                                <label class="flex items-center gap-2 text-sm mt-4">
                                    <input type="checkbox" wire:model.live="aAufSicht" class="rounded">
                                    {{ __('railsky.zlb.command.auf_sicht') }}
                                </label>
                            </div>

                            @if($aSelectedReasonId && isset($reasonMeta[$aSelectedReasonId]) && $reasonMeta[$aSelectedReasonId]['speed_type'] === 'variable')
                                <p class="text-xs text-amber-600 dark:text-amber-400">
                                    * {{ __('railsky.zlb.command.variable_speed_hint') }}
                                </p>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- ====================== --}}
                {{-- Section b)             --}}
                {{-- ====================== --}}
                <div class="border rounded-lg p-4 dark:border-gray-600">
                    <label class="flex items-center gap-2 font-semibold cursor-pointer mb-3">
                        <input type="checkbox" wire:model.live="sectionBEnabled" class="rounded">
                        b) {{ __('railsky.zlb.command.section_b_title') }}
                    </label>
                    @if($sectionBEnabled)
                        <div class="grid grid-cols-2 gap-3 mt-2">
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.signal_type') }}</label>
                                <select wire:model="bSignalType"
                                        class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                                    <option value="">—</option>
                                    <option value="Einfahrsignal">Einfahrsignal</option>
                                    <option value="Ausfahrsignal">Ausfahrsignal</option>
                                    <option value="Zwischensignal">Zwischensignal</option>
                                    <option value="Blocksignal">Blocksignal</option>
                                    <option value="Sperrsignal">Sperrsignal</option>
                                    <option value="Deckungssignal">Deckungssignal</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.signal_name') }}</label>
                                <input wire:model="bSignalName" type="text" maxlength="50"
                                       class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                            </div>
                            <div class="col-span-2">
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.labels.zuglaufstelle') }}</label>
                                <input wire:model="bZuglaufstelle" type="text" maxlength="100"
                                       class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                            </div>
                        </div>
                    @endif
                </div>

                {{-- ====================== --}}
                {{-- Section c) Nr. 1       --}}
                {{-- ====================== --}}
                <div class="border rounded-lg p-4 dark:border-gray-600">
                    <label class="flex items-center gap-2 font-semibold cursor-pointer mb-3">
                        <input type="checkbox" wire:model.live="sectionC1Enabled" class="rounded">
                        c) Nr. 1 — {{ __('railsky.zlb.command.section_c1_title') }}
                    </label>
                    @if($sectionC1Enabled)
                        <div class="grid grid-cols-2 gap-3 mt-2">
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.crossing_type') }}</label>
                                <select wire:model="c1Type"
                                        class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                                    <option value="">—</option>
                                    <option value="kreuzt_mit">kreuzt mit</option>
                                    <option value="ueberholt">überholt</option>
                                    <option value="wird_ueberholt_von">wird überholt von</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.other_train') }}</label>
                                <input wire:model="c1ZugNumber" type="text" maxlength="20"
                                       class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                            </div>
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.labels.zuglaufstelle') }}</label>
                                @if(count($stationOptions) > 0)
                                    <select wire:model="c1Zuglaufstelle"
                                            class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                                        <option value="">— {{ __('railsky.zlb.command.station_placeholder') }} —</option>
                                        @foreach($stationOptions as $name)
                                            <option value="{{ $name }}">{{ $name }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input wire:model="c1Zuglaufstelle" type="text" maxlength="100"
                                           class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                                @endif
                            </div>
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.anstatt_in') }}</label>
                                <input wire:model="c1AnstattIn" type="text" maxlength="100"
                                       class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                            </div>
                        </div>
                    @endif
                </div>

                {{-- ====================== --}}
                {{-- Section c) Nr. 2       --}}
                {{-- ====================== --}}
                <div class="border rounded-lg p-4 dark:border-gray-600">
                    <label class="flex items-center gap-2 font-semibold cursor-pointer mb-3">
                        <input type="checkbox" wire:model.live="sectionC2Enabled" class="rounded">
                        c) Nr. 2 — {{ __('railsky.zlb.command.section_c2_title') }}
                    </label>
                    @if($sectionC2Enabled)
                        <div class="grid grid-cols-2 gap-3 mt-2">
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.first_train') }}</label>
                                <input wire:model="c2FirstZugNumber" type="text" maxlength="20"
                                       class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                            </div>
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.second_train') }}</label>
                                <input wire:model="c2SecondZugNumber" type="text" maxlength="20"
                                       class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                            </div>
                            <div class="col-span-2">
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.labels.zuglaufstelle') }}</label>
                                @if(count($stationOptions) > 0)
                                    <select wire:model="c2Zuglaufstelle"
                                            class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                                        <option value="">— {{ __('railsky.zlb.command.station_placeholder') }} —</option>
                                        @foreach($stationOptions as $name)
                                            <option value="{{ $name }}">{{ $name }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input wire:model="c2Zuglaufstelle" type="text" maxlength="100"
                                           class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                {{-- ====================== --}}
                {{-- Section d) Nr. 1       --}}
                {{-- ====================== --}}
                <div class="border rounded-lg p-4 dark:border-gray-600">
                    <label class="flex items-center gap-2 font-semibold cursor-pointer mb-3">
                        <input type="checkbox" wire:model.live="sectionD1Enabled" class="rounded">
                        d) Nr. 1 — {{ __('railsky.zlb.command.section_d1_title') }}
                    </label>
                    @if($sectionD1Enabled)
                        <div class="grid grid-cols-2 gap-3 mt-2">
                            <div class="col-span-2">
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.labels.zuglaufstelle') }}</label>
                                @if(count($stationOptions) > 0)
                                    <select wire:model="d1Zuglaufstelle"
                                            class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                                        <option value="">— {{ __('railsky.zlb.command.station_placeholder') }} —</option>
                                        @foreach($stationOptions as $name)
                                            <option value="{{ $name }}">{{ $name }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input wire:model="d1Zuglaufstelle" type="text" maxlength="100"
                                           class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                                @endif
                            </div>
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" wire:model="d1GibtAb" class="rounded">
                                gibt ab
                            </label>
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" wire:model="d1HoltEin" class="rounded">
                                holt ein
                            </label>
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.own_messages') }}</label>
                                <input wire:model="d1OwnMessages" type="text" maxlength="200"
                                       class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                            </div>
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.other_train') }}</label>
                                <input wire:model="d1OtherZugNumber" type="text" maxlength="20"
                                       class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                            </div>
                        </div>
                    @endif
                </div>

                {{-- ====================== --}}
                {{-- Section d) Nr. 2       --}}
                {{-- ====================== --}}
                <div class="border rounded-lg p-4 dark:border-gray-600">
                    <label class="flex items-center gap-2 font-semibold cursor-pointer mb-3">
                        <input type="checkbox" wire:model.live="sectionD2Enabled" class="rounded">
                        d) Nr. 2 — {{ __('railsky.zlb.command.section_d2_title') }}
                    </label>
                    @if($sectionD2Enabled)
                        <div class="grid grid-cols-2 gap-3 mt-2">
                            <div class="col-span-2">
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.labels.zuglaufstelle') }}</label>
                                @if(count($stationOptions) > 0)
                                    <select wire:model="d2Zuglaufstelle"
                                            class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                                        <option value="">— {{ __('railsky.zlb.command.station_placeholder') }} —</option>
                                        @foreach($stationOptions as $name)
                                            <option value="{{ $name }}">{{ $name }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input wire:model="d2Zuglaufstelle" type="text" maxlength="100"
                                           class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                                @endif
                            </div>
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.own_messages') }}</label>
                                <input wire:model="d2OwnMessages" type="text" maxlength="200"
                                       class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                            </div>
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.other_train') }}</label>
                                <input wire:model="d2OtherZugNumber" type="text" maxlength="20"
                                       class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                            </div>
                        </div>
                    @endif
                </div>

                {{-- ====================== --}}
                {{-- Section e)             --}}
                {{-- ====================== --}}
                <div class="border rounded-lg p-4 dark:border-gray-600">
                    <label class="flex items-center gap-2 font-semibold cursor-pointer mb-3">
                        <input type="checkbox" wire:model.live="sectionEEnabled" class="rounded">
                        e) {{ __('railsky.zlb.command.section_e_title') }}
                    </label>
                    @if($sectionEEnabled)
                        <div class="grid grid-cols-2 gap-3 mt-2">
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.bf_bft') }}</label>
                                @if(count($stationOptions) > 0)
                                    <select wire:model="eBfBft"
                                            class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                                        <option value="">— {{ __('railsky.zlb.command.station_placeholder') }} —</option>
                                        @foreach($stationOptions as $name)
                                            <option value="{{ $name }}">{{ $name }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input wire:model="eBfBft" type="text" maxlength="100"
                                           class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                                @endif
                            </div>
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.einfahrgleis') }}</label>
                                <input wire:model="eEinfahrgleis" type="text" maxlength="50"
                                       class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                            </div>
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.aus_richtung') }}</label>
                                <input wire:model="eAusRichtung" type="text" maxlength="100"
                                       class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                            </div>
                            <label class="flex items-center gap-2 text-sm mt-4">
                                <input type="checkbox" wire:model="eUeberRangierhalttafel" class="rounded">
                                über Rangierhalttafel
                            </label>
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.weiche') }}</label>
                                <input wire:model="eWeicheNumber" type="text" maxlength="20"
                                       class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                            </div>
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">{{ __('railsky.zlb.command.uhr_erlaubt') }}</label>
                                <input wire:model="eUhrErlaubt" type="text" maxlength="10"
                                       class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600"
                                       placeholder="z.B. 14:25">
                            </div>
                        </div>
                    @endif
                </div>

                {{-- ====================== --}}
                {{-- Section f)             --}}
                {{-- ====================== --}}
                <div class="border rounded-lg p-4 dark:border-gray-600">
                    <label class="flex items-center gap-2 font-semibold cursor-pointer mb-3">
                        <input type="checkbox" wire:model.live="sectionFEnabled" class="rounded">
                        f) {{ __('railsky.zlb.command.section_f_title') }}
                    </label>
                    @if($sectionFEnabled)
                        <div class="space-y-3 mt-2">

                            {{-- Station selection for pre-defined messages --}}
                            @if(count($stationConfigOptions) > 0)
                                <div>
                                    <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">
                                        {{ __('railsky.zlb.command.f_station_for_messages') }}
                                    </label>
                                    <select wire:model.live="fStationConfigId"
                                            class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600">
                                        <option value="">— {{ __('railsky.zlb.command.f_station_placeholder') }} —</option>
                                        @foreach($stationConfigOptions as $id => $name)
                                            <option value="{{ $id }}">{{ $name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Suggested messages --}}
                                @if(count($locationMessageSuggestions) > 0)
                                    <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-700 rounded p-3">
                                        <p class="text-xs font-medium text-blue-700 dark:text-blue-300 mb-2">
                                            {{ __('railsky.zlb.command.f_suggested_messages') }}:
                                        </p>
                                        <div class="space-y-1">
                                            @foreach($locationMessageSuggestions as $msg)
                                                <button type="button"
                                                        wire:click="selectLocationMessage('{{ addslashes($msg) }}')"
                                                        class="block w-full text-left text-xs px-2 py-1.5 bg-white dark:bg-gray-700 border border-blue-200 dark:border-blue-600 rounded hover:bg-blue-100 dark:hover:bg-blue-800 transition-colors">
                                                    {{ $msg }}
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                @elseif($fStationConfigId)
                                    <p class="text-xs text-gray-400 dark:text-gray-500">
                                        {{ __('railsky.zlb.command.f_no_messages_for_station') }}
                                    </p>
                                @endif
                            @endif

                            {{-- Freitext --}}
                            <div>
                                <label class="text-xs text-gray-600 dark:text-gray-400 mb-1 block">
                                    {{ __('railsky.zlb.command.freitext_label') }}
                                </label>
                                <textarea wire:model="fFreitext" rows="3" maxlength="1000"
                                          class="border rounded px-2 py-1 w-full text-sm dark:bg-gray-700 dark:border-gray-600"
                                          placeholder="{{ __('railsky.zlb.command.freitext_placeholder') }}"></textarea>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- SMS Section --}}
                <div class="border border-amber-300 dark:border-amber-700 rounded-lg p-4 bg-amber-50 dark:bg-amber-900/10">
                    <h4 class="font-semibold text-amber-800 dark:text-amber-300 mb-2">
                        📱 {{ __('railsky.zlb.command.sms_section_title') }}
                    </h4>
                    <div class="flex gap-3 items-end">
                        <div>
                            <label class="text-xs text-gray-600 mb-1 block">{{ __('railsky.zlb.command.mobile_number') }}</label>
                            <input wire:model="smsPhoneNumber" type="tel"
                                   class="border rounded px-3 py-2 w-44 text-sm dark:bg-gray-700 dark:border-gray-600"
                                   placeholder="+49 170 ...">
                        </div>
                    </div>
                </div>

            </div>{{-- end form content --}}

            {{-- Footer buttons --}}
            <div class="flex justify-between items-center p-4 border-t dark:border-gray-700 gap-3">
                <button wire:click="saveDraft"
                        class="px-4 py-2 text-sm text-gray-700 bg-gray-100 dark:bg-gray-700 dark:text-gray-300 rounded hover:bg-gray-200 dark:hover:bg-gray-600">
                    💾 {{ __('railsky.zlb.actions.save_draft') }}
                </button>
                <div class="flex gap-2">
                    @if($command && $command->status !== \App\Models\ZlbCommand::STATUS_DRAFT)
                        <button wire:click="revokeCommand"
                                wire:confirm="{{ __('railsky.zlb.confirms.revoke_command') }}"
                                class="px-4 py-2 text-sm bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300 rounded hover:bg-red-200">
                            ⛔ {{ __('railsky.zlb.actions.revoke') }}
                        </button>
                    @endif
                    <button wire:click="sendSms"
                            wire:loading.attr="disabled"
                            wire:target="sendSms"
                            class="px-5 py-2 text-sm bg-blue-600 text-white rounded hover:bg-blue-700 font-medium disabled:opacity-60 disabled:cursor-not-allowed">
                        <span wire:loading.remove wire:target="sendSms">📱 {{ __('railsky.zlb.actions.send_sms') }}</span>
                        <span wire:loading wire:target="sendSms" class="flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            {{ __('railsky.zlb.actions.sending_sms') }}
                        </span>
                    </button>
                </div>
            </div>
        @endif

    </div>
</div>
