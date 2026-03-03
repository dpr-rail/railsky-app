<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>ZLB-Befehl Nr. {{ $command->sequence_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; margin: 15mm; }
        .header { border-bottom: 2pt solid #1e3a5f; margin-bottom: 12px; padding-bottom: 8px; }
        .header-top { display: flex; justify-content: space-between; align-items: flex-start; }
        h1 { font-size: 14pt; color: #1e3a5f; margin: 0; }
        .subtitle { font-size: 8pt; color: #666; margin-top: 3px; }
        .meta-box { text-align: right; font-size: 8pt; }
        .section { margin-bottom: 10px; border: 0.5pt solid #ccc; border-radius: 3px; overflow: hidden; }
        .section-header { background: #1e3a5f; color: white; padding: 4px 8px; font-size: 8pt; font-weight: bold; }
        .section-body { padding: 8px; }
        .field { margin-bottom: 5px; }
        .field-label { font-size: 7pt; color: #888; }
        .field-value { font-size: 9pt; font-weight: bold; }
        .train-number { font-size: 18pt; font-weight: bold; color: #1e3a5f; text-align: center; padding: 10px; border: 1.5pt solid #1e3a5f; border-radius: 4px; margin-bottom: 12px; }
        .footer { margin-top: 20px; padding-top: 8px; border-top: 0.5pt solid #ccc; font-size: 7pt; color: #999; display: flex; justify-content: space-between; }
        .signature-area { margin-top: 20px; display: flex; gap: 40px; }
        .signature-box { flex: 1; border-top: 0.5pt solid #333; padding-top: 4px; font-size: 7pt; color: #666; }
    </style>
</head>
<body>

<div class="header">
    <h1>ZLB-Befehl (Ril 436)</h1>
    <div class="subtitle">Vordruck 436.0001V04 — elektronisch erzeugt</div>
</div>

<div class="train-number">Zug / Sperrfahrt: {{ $command->zug_oder_sperrfahrt_nummer }}</div>

<div style="font-size:8pt; margin-bottom:10px; color:#444">
    Befehl Nr. {{ $command->sequence_number }} |
    Zugleitstrecke: {{ $configuration->name }} |
    Ausgestellt: {{ $command->issued_at?->format('d.m.Y H:i') }} |
    Ausgestellt von: {{ $command->issuedBy?->name ?? '—' }}
</div>

@if($command->a_speed_kmh || $command->a_auf_sicht || $command->a_grund_text)
<div class="section">
    <div class="section-header">a) Geschwindigkeit / Fahrt auf Sicht</div>
    <div class="section-body">
        @if($command->a_auf_sicht)<div class="field"><span class="field-value">Fahrt auf Sicht</span></div>@endif
        @if($command->a_speed_kmh)<div class="field"><span class="field-label">Höchstgeschwindigkeit:</span> <span class="field-value">{{ $command->a_speed_kmh }} km/h</span></div>@endif
        @if($command->a_grund_number)<div class="field"><span class="field-label">Grund Nr.:</span> {{ $command->a_grund_number }}</div>@endif
        @if($command->a_grund_text)<div class="field"><span class="field-label">Begründung:</span> {{ $command->a_grund_text }}</div>@endif
    </div>
</div>
@endif

@if($command->b_signal_type)
<div class="section">
    <div class="section-header">b) Signal</div>
    <div class="section-body">
        <div class="field"><span class="field-label">Signal:</span> <span class="field-value">{{ $command->b_signal_type }} {{ $command->b_signal_name }}</span></div>
        @if($command->b_zuglaufstelle)<div class="field"><span class="field-label">Zuglaufstelle:</span> {{ $command->b_zuglaufstelle }}</div>@endif
    </div>
</div>
@endif

@if($command->c1_type)
<div class="section">
    <div class="section-header">c) Nr. 1 — Kreuzung / Überholung</div>
    <div class="section-body">
        <div class="field"><span class="field-value">{{ $command->c1_type }}</span> Zug <span class="field-value">{{ $command->c1_zug_number }}</span></div>
        <div class="field"><span class="field-label">in:</span> {{ $command->c1_zuglaufstelle }}</div>
        @if($command->c1_anstatt_in)<div class="field"><span class="field-label">anstatt in:</span> {{ $command->c1_anstatt_in }}</div>@endif
    </div>
</div>
@endif

@if($command->d1_zuglaufstelle)
<div class="section">
    <div class="section-header">d) Nr. 1 — Zuglaufmeldungen</div>
    <div class="section-body">
        <div class="field"><span class="field-label">In:</span> <span class="field-value">{{ $command->d1_zuglaufstelle }}</span>
            @if($command->d1_gibt_ab) | gibt ab @endif
            @if($command->d1_holt_ein) | holt ein @endif
        </div>
        @if($command->d1_own_messages)<div class="field">{{ $command->d1_own_messages }}</div>@endif
    </div>
</div>
@endif

@if($command->e_bf_bft)
<div class="section">
    <div class="section-header">e) Einfahrt</div>
    <div class="section-body">
        <div class="field"><span class="field-label">Nach:</span> <span class="field-value">{{ $command->e_bf_bft }}</span>, Gleis <span class="field-value">{{ $command->e_einfahrgleis }}</span></div>
        @if($command->e_aus_richtung)<div class="field"><span class="field-label">aus Richtung:</span> {{ $command->e_aus_richtung }}</div>@endif
        @if($command->e_uhr_erlaubt)<div class="field"><span class="field-label">Uhr erlaubt:</span> {{ $command->e_uhr_erlaubt }}</div>@endif
    </div>
</div>
@endif

@if($command->f_freitext)
<div class="section">
    <div class="section-header">f) Weiteres</div>
    <div class="section-body">{{ $command->f_freitext }}</div>
</div>
@endif

<div class="signature-area">
    <div class="signature-box">Unterschrift Zugleiter / Fahrdienstleiter</div>
    <div class="signature-box">Datum, Uhrzeit</div>
    <div class="signature-box">Unterschrift Triebfahrzeugführer</div>
</div>

<div class="footer">
    <span>Railsky — {{ now()->format('d.m.Y H:i') }}</span>
    <span>ZLB-Befehl Nr. {{ $command->sequence_number }} | Zug {{ $command->zug_oder_sperrfahrt_nummer }}</span>
</div>

</body>
</html>
