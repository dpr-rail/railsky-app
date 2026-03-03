<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 10mm 8mm 12mm 8mm; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8pt; color: #111; }

        /* Header */
        .header { display: table; width: 100%; border-bottom: 2pt solid #333; padding-bottom: 4pt; margin-bottom: 6pt; }
        .header-left  { display: table-cell; vertical-align: top; width: 65%; }
        .header-right { display: table-cell; vertical-align: top; text-align: right; font-size: 7pt; color: #555; }
        .title    { font-size: 12pt; font-weight: bold; margin-bottom: 2pt; }
        .subtitle { font-size: 9pt; color: #555; margin-top: 1pt; }

        /* Table */
        table { width: 100%; border-collapse: collapse; margin-top: 6pt; }
        th {
            background-color: #1e3a5f;
            color: #fff;
            padding: 3pt 2pt;
            text-align: center;
            font-size: 7pt;
            font-weight: bold;
            border: 0.5pt solid #0f2040;
        }
        td {
            padding: 2pt 3pt;
            border: 0.5pt solid #ddd;
            vertical-align: middle;
            font-size: 7.5pt;
        }
        tr:nth-child(even) td { background-color: #f8f9fa; }

        /* Date group separator */
        .date-row td {
            background-color: #e8eef6 !important;
            font-weight: bold;
            font-size: 7.5pt;
            color: #1e3a5f;
            padding-top: 4pt;
        }

        /* Column widths */
        .col-date   { width: 9%;  font-weight: bold; color: #1e3a5f; }
        .col-zug    { width: 8%;  font-weight: bold; }
        .col-typ    { width: 7%;  text-align: center; font-size: 7pt; }
        .col-start  { width: 9%;  }
        .col-dep    { width: 5%;  text-align: center; font-family: monospace; }
        .col-ziel   { width: 9%;  }
        .col-arr    { width: 5%;  text-align: center; font-family: monospace; }
        .col-evu    { width: 6%;  text-align: center; }
        .col-tfz    { width: 7%;  }
        .col-last   { width: 6%;  text-align: right; }
        .col-laenge { width: 6%;  text-align: right; }
        .col-bem    { width: 11%; font-size: 7pt; }
        .col-km     { width: 6%;  text-align: right; }
        .col-preis  { width: 6%;  text-align: right; }
        .col-ges    { width: 6%;  text-align: right; font-weight: bold; }

        /* Total row */
        .total-row td { background-color: #1e3a5f !important; color: #fff; font-weight: bold; font-size: 7.5pt; }

        /* Footer */
        .footer { margin-top: 8pt; font-size: 6.5pt; color: #888; border-top: 0.5pt solid #ccc; padding-top: 3pt; }
    </style>
</head>
<body>

    <div class="header">
        <div class="header-left">
            <div class="title">Bestellungsübersicht · {{ $order->order_number }}</div>
            <div class="subtitle">{{ $order->title }}</div>
            @if($order->notes)
                <div class="subtitle" style="margin-top:2pt; color:#777;">{{ $order->notes }}</div>
            @endif
        </div>
        <div class="header-right">
            @if($order->railwayOperator)
                <div><strong>EVU:</strong> {{ $order->railwayOperator->name }}</div>
            @endif
            <div><strong>Status:</strong>
                {{ match($order->status) {
                    'draft'               => 'Entwurf',
                    'requested'           => 'Angefragt',
                    'confirmed'           => 'Bestätigt',
                    'partially_confirmed' => 'Teilbestätigt',
                    'rejected'            => 'Abgelehnt',
                    default               => $order->status,
                } }}
            </div>
            @if($order->confirmed_at)
                <div><strong>Bestätigt:</strong> {{ \Carbon\Carbon::parse($order->confirmed_at)->format('d.m.Y') }}</div>
            @endif
            <div style="margin-top:4pt; font-size:6pt; color:#bbb;">
                Erstellt: {{ now()->format('d.m.Y H:i') }}
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="col-date">Verkehrstag</th>
                <th class="col-zug">Zugnummer</th>
                <th class="col-typ">Zugtyp</th>
                <th class="col-start">Start</th>
                <th class="col-dep">Abf.</th>
                <th class="col-ziel">Ziel</th>
                <th class="col-arr">Ank.</th>
                <th class="col-evu">EVU</th>
                <th class="col-tfz">Tfz</th>
                <th class="col-last">Zuglast</th>
                <th class="col-laenge">Länge</th>
                <th class="col-bem">Bemerkungen</th>
                <th class="col-km">Trassen-km</th>
                <th class="col-preis">Preis/km</th>
                <th class="col-ges">Gesamtpreis</th>
            </tr>
        </thead>
        <tbody>
            @forelse($grouped as $date => $trains)
                @foreach($trains as $i => $row)
                    <tr>
                        <td class="col-date">
                            @if($i === 0)
                                {{ \Carbon\Carbon::parse($date)->isoFormat('dd, DD.MM.YYYY') }}
                            @endif
                        </td>
                        <td class="col-zug">{{ $row['train_number'] }}</td>
                        <td class="col-typ">{{ $row['train_type'] }}</td>
                        <td class="col-start">{{ $row['start'] }}</td>
                        <td class="col-dep">{{ $row['dep_time'] }}</td>
                        <td class="col-ziel">{{ $row['ziel'] }}</td>
                        <td class="col-arr">{{ $row['arr_time'] }}</td>
                        <td class="col-evu">{{ $row['evu'] }}</td>
                        <td class="col-tfz">{{ $row['vehicle_type'] }}</td>
                        <td class="col-last">{{ $row['train_weight_t'] }}</td>
                        <td class="col-laenge">{{ $row['train_length_m'] }}</td>
                        <td class="col-bem">{{ $row['notes'] }}</td>
                        <td class="col-km">{{ $row['total_km'] }}</td>
                        <td class="col-preis">{{ $row['price_per_km'] }}</td>
                        <td class="col-ges">{{ $row['total_price'] }}</td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="15" style="text-align:center; color:#999; padding:8pt;">
                        Keine Trassen in dieser Bestellung.
                    </td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="14" style="text-align:right; padding-right:4pt;">Gesamtbetrag:</td>
                <td class="col-ges">{{ $grandTotal }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Bestellungsübersicht · RailSky · {{ now()->format('d.m.Y H:i') }}
        &nbsp;·&nbsp; Bestellnummer {{ $order->order_number }}
    </div>

</body>
</html>
