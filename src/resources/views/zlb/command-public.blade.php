<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>ZLB-Befehl</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f3f4f6;
            min-height: 100vh;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 16px;
        }
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.12);
            width: 100%;
            max-width: 480px;
            overflow: hidden;
        }
        .header {
            background: #1e3a5f;
            color: white;
            padding: 20px;
            text-align: center;
        }
        .header h1 { font-size: 1.25rem; font-weight: 700; }
        .header p { font-size: 0.8rem; opacity: 0.75; margin-top: 4px; }
        .body { padding: 24px; }
        label { display: block; font-size: 0.85rem; font-weight: 600; color: #374151; margin-bottom: 6px; }
        input[type=text], input[type=tel], input[type=number], select {
            width: 100%;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 1.1rem;
            outline: none;
            transition: border-color 0.15s;
            -webkit-appearance: none;
        }
        input:focus, select:focus { border-color: #1e3a5f; }
        .pin-input {
            letter-spacing: 0.4em;
            text-align: center;
            font-weight: 700;
            font-size: 1.5rem;
        }
        .btn {
            display: block;
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            transition: background 0.15s;
        }
        .btn-primary { background: #1e3a5f; color: white; }
        .btn-primary:hover { background: #162d4a; }
        .btn-success { background: #16a34a; color: white; }
        .btn-success:hover { background: #15803d; }
        .btn-danger { background: #dc2626; color: white; }
        .btn-danger:hover { background: #b91c1c; }
        .btn-outline { background: transparent; border: 2px solid #d1d5db; color: #374151; }
        .btn-outline:hover { background: #f9fafb; }
        .field { margin-bottom: 18px; }
        .error { color: #dc2626; font-size: 0.8rem; margin-top: 5px; }
        .alert { border-radius: 8px; padding: 14px; margin-bottom: 18px; font-size: 0.9rem; }
        .alert-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; }
        .alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #15803d; }
        .alert-warning { background: #fffbeb; border: 1px solid #fde68a; color: #b45309; }
        .alert-danger { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; }
        .section-title { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: #6b7280; margin-bottom: 10px; }
        .command-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 16px;
        }
        .command-section { margin-bottom: 12px; }
        .command-section-label { font-weight: 700; color: #1e3a5f; font-size: 0.85rem; }
        .command-section-content { font-size: 0.9rem; color: #374151; margin-top: 3px; }
        .radio-group { display: flex; flex-direction: column; gap: 10px; }
        .radio-option {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        .radio-option input[type=radio] { width: auto; }
        .radio-option:has(input:checked) { border-color: #1e3a5f; background: #eff6ff; }
        .sub-fields { margin-top: 12px; display: none; }
        .spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #e5e7eb;
            border-top-color: #1e3a5f;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            vertical-align: middle;
            margin-right: 8px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .gap { height: 12px; }
    </style>
</head>
<body>
<div class="card">
    <div class="header">
        <h1>🚂 ZLB-Befehl</h1>
        <p>{{ __('railsky.zlb.public.subtitle') }}</p>
    </div>

    <div class="body">

        {{-- Success flash --}}
        @if(session('success'))
            <div class="alert alert-success">✅ {{ session('success') }}</div>
        @endif

        {{-- ==========================================
             STEP: PIN ENTRY
             ========================================== --}}
        @if($step === 'pin_entry')
            <p class="alert alert-info">{{ __('railsky.zlb.public.pin_instructions') }}</p>

            <form method="POST" action="{{ route('zlb.command.verify') }}">
                @csrf
                <div class="field">
                    <label>{{ __('railsky.zlb.public.train_number_label') }}</label>
                    <input type="text" name="train_number" value="{{ old('train_number') }}"
                           placeholder="z.B. 7001" maxlength="20" autocomplete="off" required>
                    @error('train_number') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('railsky.zlb.public.pin_label') }}</label>
                    <input type="text" name="pin" class="pin-input"
                           placeholder="######" maxlength="10"
                           inputmode="numeric" autocomplete="one-time-code" required>
                    @error('pin') <p class="error">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn btn-primary">{{ __('railsky.zlb.public.verify_pin') }}</button>
            </form>

        {{-- ==========================================
             STEP: LOCATION FORM
             ========================================== --}}
        @elseif($step === 'location_form')
            <div class="alert alert-info">
                <strong>{{ __('railsky.zlb.public.location_instructions') }}</strong><br>
                <small>{{ __('railsky.zlb.public.train') }}: {{ $command->zug_oder_sperrfahrt_nummer }}</small>
            </div>

            <form method="POST" action="{{ route('zlb.command.location') }}" id="locationForm">
                @csrf

                <p class="section-title">{{ __('railsky.zlb.public.my_position') }}</p>

                <div class="radio-group">
                    <label class="radio-option">
                        <input type="radio" name="location_type" value="km"
                               onchange="showFields('km')" {{ old('location_type') === 'km' ? 'checked' : '' }}>
                        📍 {{ __('railsky.zlb.public.location_km') }}
                    </label>
                    <div id="fields_km" class="sub-fields" style="padding-left:10px">
                        <div class="field">
                            <label>km</label>
                            <input type="number" name="location_km" step="0.001" placeholder="z.B. 45.300"
                                   value="{{ old('location_km') }}">
                            @error('location_km') <p class="error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <label class="radio-option">
                        <input type="radio" name="location_type" value="station_track"
                               onchange="showFields('station_track')" {{ old('location_type') === 'station_track' ? 'checked' : '' }}>
                        🏭 {{ __('railsky.zlb.public.location_station') }}
                    </label>
                    <div id="fields_station_track" class="sub-fields" style="padding-left:10px">
                        <div class="field">
                            <label>{{ __('railsky.zlb.labels.station') }}</label>
                            <input type="text" name="location_station" maxlength="100"
                                   placeholder="{{ __('railsky.zlb.public.station_placeholder') }}"
                                   value="{{ old('location_station') }}">
                        </div>
                        <div class="field">
                            <label>{{ __('railsky.zlb.labels.track') }}</label>
                            <input type="text" name="location_track" maxlength="20"
                                   placeholder="z.B. Gleis 2" value="{{ old('location_track') }}">
                        </div>
                    </div>

                    <label class="radio-option">
                        <input type="radio" name="location_type" value="before_signal"
                               onchange="showFields('before_signal')" {{ old('location_type') === 'before_signal' ? 'checked' : '' }}>
                        🚦 {{ __('railsky.zlb.public.location_signal') }}
                    </label>
                    <div id="fields_before_signal" class="sub-fields" style="padding-left:10px">
                        <div class="field">
                            <label>{{ __('railsky.zlb.labels.signal') }}</label>
                            <input type="text" name="location_signal" maxlength="100"
                                   placeholder="z.B. Einfahrsignal N" value="{{ old('location_signal') }}">
                        </div>
                        <div class="field">
                            <label>km ({{ __('railsky.labels.optional') }})</label>
                            <input type="number" name="location_signal_km" step="0.001"
                                   value="{{ old('location_signal_km') }}">
                        </div>
                    </div>
                </div>

                <div class="gap"></div>
                <button type="submit" class="btn btn-primary">{{ __('railsky.zlb.public.submit_location') }}</button>
            </form>

        {{-- ==========================================
             STEP: WAITING FOR CONFIRMATION
             ========================================== --}}
        @elseif($step === 'waiting_confirmation')
            <div class="alert alert-warning" style="text-align:center">
                <span class="spinner"></span>
                {{ __('railsky.zlb.public.waiting_confirmation') }}
            </div>
            <p style="text-align:center; color:#6b7280; font-size:0.85rem; margin-bottom:20px">
                {{ __('railsky.zlb.public.page_auto_refreshes') }}
            </p>

            <div class="command-box">
                <p class="command-section-label">{{ __('railsky.zlb.public.your_location') }}</p>
                <p class="command-section-content">
                    @if($command->location_type === 'km') km {{ $command->location_km }}
                    @elseif($command->location_type === 'station_track') {{ $command->location_station }}, Gleis {{ $command->location_track }}
                    @elseif($command->location_type === 'before_signal') vor {{ $command->location_signal }}
                    @endif
                </p>
            </div>

            <meta http-equiv="refresh" content="5">

        {{-- ==========================================
             STEP: COMMAND VIEW
             ========================================== --}}
        @elseif($step === 'command_view')
            <div class="alert alert-success">✅ {{ __('railsky.zlb.public.command_confirmed') }}</div>

            <p class="section-title">{{ __('railsky.zlb.public.your_command') }} Nr. {{ $command->sequence_number }}</p>

            <div class="command-box">
                <div class="command-section">
                    <p class="command-section-label">{{ __('railsky.zlb.command.for_train') }}</p>
                    <p class="command-section-content" style="font-size:1.3rem; font-weight:700">{{ $command->zug_oder_sperrfahrt_nummer }}</p>
                </div>

                @if($command->a_speed_kmh || $command->a_auf_sicht)
                    <div class="command-section">
                        <p class="command-section-label">a) {{ __('railsky.zlb.command.section_a_title') }}</p>
                        <p class="command-section-content">
                            @if($command->a_auf_sicht) {{ __('railsky.zlb.command.auf_sicht') }}<br> @endif
                            @if($command->a_speed_kmh) max. {{ $command->a_speed_kmh }} km/h<br> @endif
                            @if($command->a_grund_number) Grund Nr. {{ $command->a_grund_number }}<br> @endif
                            @if($command->a_grund_text) {{ $command->a_grund_text }} @endif
                        </p>
                    </div>
                @endif

                @if($command->b_signal_type)
                    <div class="command-section">
                        <p class="command-section-label">b) {{ __('railsky.zlb.command.section_b_title') }}</p>
                        <p class="command-section-content">
                            {{ $command->b_signal_type }} {{ $command->b_signal_name }}<br>
                            @if($command->b_zuglaufstelle) in {{ $command->b_zuglaufstelle }} @endif
                        </p>
                    </div>
                @endif

                @if($command->c1_type)
                    <div class="command-section">
                        <p class="command-section-label">c) Nr. 1</p>
                        <p class="command-section-content">
                            {{ $command->c1_type }} Zug {{ $command->c1_zug_number }}
                            in {{ $command->c1_zuglaufstelle }}
                            @if($command->c1_anstatt_in) anstatt in {{ $command->c1_anstatt_in }} @endif
                        </p>
                    </div>
                @endif

                @if($command->d1_zuglaufstelle)
                    <div class="command-section">
                        <p class="command-section-label">d) Nr. 1</p>
                        <p class="command-section-content">
                            in {{ $command->d1_zuglaufstelle }}
                            @if($command->d1_gibt_ab) gibt ab @endif
                            @if($command->d1_holt_ein) holt ein @endif
                            @if($command->d1_own_messages) — {{ $command->d1_own_messages }} @endif
                        </p>
                    </div>
                @endif

                @if($command->e_bf_bft)
                    <div class="command-section">
                        <p class="command-section-label">e)</p>
                        <p class="command-section-content">
                            nach {{ $command->e_bf_bft }} Gleis {{ $command->e_einfahrgleis }}
                            aus Richtung {{ $command->e_aus_richtung }}
                            @if($command->e_uhr_erlaubt) Uhr erlaubt: {{ $command->e_uhr_erlaubt }} @endif
                        </p>
                    </div>
                @endif

                @if($command->f_freitext)
                    <div class="command-section">
                        <p class="command-section-label">f)</p>
                        <p class="command-section-content">{{ $command->f_freitext }}</p>
                    </div>
                @endif

                <hr style="border:none; border-top:1px solid #e5e7eb; margin:12px 0">
                <p style="font-size:0.75rem; color:#9ca3af; text-align:right">
                    {{ __('railsky.zlb.public.issued_at') }}: {{ $command->issued_at?->format('d.m.Y H:i') }}
                </p>
            </div>

            <div style="display:flex; flex-direction:column; gap:10px">
                <a href="{{ route('zlb.command.pdf') }}" target="_blank" class="btn btn-outline">
                    📄 {{ __('railsky.zlb.public.download_pdf') }}
                </a>
                <form method="POST" action="{{ route('zlb.command.complete') }}">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        ✅ {{ __('railsky.zlb.public.mark_completed') }}
                    </button>
                </form>
            </div>

        {{-- ==========================================
             STEP: COMPLETED
             ========================================== --}}
        @elseif($step === 'completed')
            <div class="alert alert-success" style="text-align:center">
                <div style="font-size:3rem; margin-bottom:8px">✅</div>
                <strong>{{ __('railsky.zlb.public.completed_title') }}</strong><br>
                <small>{{ __('railsky.zlb.public.completed_body') }}</small>
            </div>

        {{-- ==========================================
             STEP: REVOKED
             ========================================== --}}
        @elseif($step === 'revoked')
            <div class="alert alert-danger" style="text-align:center">
                <div style="font-size:3rem; margin-bottom:8px">⛔</div>
                <strong>{{ __('railsky.zlb.public.revoked_title') }}</strong><br>
                @if($command?->revocation_note)
                    <small>{{ $command->revocation_note }}</small>
                @endif
            </div>
            <p style="text-align:center; font-size:0.85rem; color:#6b7280">
                {{ __('railsky.zlb.public.contact_fdl') }}
            </p>
        @endif

    </div>
</div>

<script>
function showFields(type) {
    ['km', 'station_track', 'before_signal'].forEach(function(t) {
        var el = document.getElementById('fields_' + t);
        if (el) el.style.display = (t === type) ? 'block' : 'none';
    });
}

// Restore on page load
document.addEventListener('DOMContentLoaded', function() {
    var checked = document.querySelector('input[name=location_type]:checked');
    if (checked) showFields(checked.value);
});
</script>
</body>
</html>
