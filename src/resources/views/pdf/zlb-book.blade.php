<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Zugmeldebuch {{ $book->date->format('d.m.Y') }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 7pt; margin: 10mm; }
        h1 { font-size: 11pt; text-align: center; margin-bottom: 6px; }
        .meta { text-align: center; font-size: 8pt; margin-bottom: 10px; color: #444; }
        table { width: 100%; border-collapse: collapse; font-size: 6.5pt; }
        th, td { border: 0.5pt solid #555; padding: 2px 3px; vertical-align: middle; }
        thead th { background: #e8e8e8; font-weight: bold; text-align: center; }
        .occupied { background: #ffcccc; }
        .free { background: #ccffcc; }
        .remark { font-style: italic; color: #333; }
        .train-num { font-weight: bold; text-align: center; }
    </style>
</head>
<body>

<h1>Zugmeldebuch — {{ $configuration->name }}</h1>
<div class="meta">
    Datum: {{ $book->date->format('d.m.Y') }} |
    Zugleiter: {{ $book->zugleiter?->name ?? '—' }} |
    Beginn: {{ $book->started_at?->format('H:i') ?? '—' }} |
    Schluss: {{ $book->closed_at?->format('H:i') ?? '—' }}
</div>

<table>
    <thead>
        <tr>
            <th rowspan="2">Zug</th>
            @foreach($stations as $station)
                @if(!$loop->first)<th rowspan="2">—</th>@endif
                <th colspan="{{ $station->is_staffed ? 4 : 2 }}">{{ $station->station_name }}</th>
            @endforeach
            <th rowspan="2">Vermerke</th>
        </tr>
        <tr>
            @foreach($stations as $station)
                @if($station->is_staffed)
                    <th>Fe</th><th>Ak</th><th>Ve</th><th>Rü</th>
                @else
                    <th colspan="2">Ak</th>
                @endif
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($entries as $entry)
            <tr>
                <td class="train-num">{{ $entry->direction_arrow }} {{ $entry->train_number }}</td>
                @foreach($stations as $station)
                    @if(!$loop->first)
                        <td class="{{ $entry->isSectionOccupied($station->id) ? 'occupied' : 'free' }}"></td>
                    @endif
                    @if($station->is_staffed)
                        @php
                            $fe = $entry->getMessageForStation($station->id, 'Fe');
                            $ak = $entry->getMessageForStation($station->id, 'Ak');
                            $ve = $entry->getMessageForStation($station->id, 'Ve');
                            $ru = $entry->getMessageForStation($station->id, 'Rueckmeldung');
                        @endphp
                        <td class="text-center">{{ $fe?->formatted_time ?? '' }}</td>
                        <td class="text-center">{{ $ak?->formatted_time ?? '' }}</td>
                        <td class="text-center">{{ $ve?->formatted_time ?? '' }}</td>
                        <td class="text-center">{{ $ru?->formatted_time ?? '' }}</td>
                    @else
                        @php $ak = $entry->getMessageForStation($station->id, 'Ak'); @endphp
                        <td class="text-center" colspan="2">{{ $ak?->formatted_time ?? '' }}</td>
                    @endif
                @endforeach
                <td class="remark">
                    @foreach($entry->remarks as $r) {{ $r->remark_text }} @endforeach
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

<div style="margin-top:15px; font-size:7pt; color:#666">
    Erstellt: {{ now()->format('d.m.Y H:i') }} — Railsky
</div>
</body>
</html>
