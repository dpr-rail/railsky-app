<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 14px; color: #333; margin: 0; padding: 0; background: #f4f4f4; }
        .wrapper { max-width: 600px; margin: 30px auto; background: #fff; border-radius: 6px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .header { background: #1e3a5f; color: #fff; padding: 24px 32px; }
        .header h1 { margin: 0; font-size: 20px; font-weight: bold; }
        .header p { margin: 4px 0 0; font-size: 13px; color: #9db8d2; }
        .body { padding: 28px 32px; }
        .body p { margin: 0 0 16px; line-height: 1.6; }
        table.info { width: 100%; border-collapse: collapse; margin: 16px 0 24px; }
        table.info td { padding: 7px 10px; border-bottom: 1px solid #eee; font-size: 13px; }
        table.info td:first-child { color: #666; width: 40%; }
        table.info td:last-child { font-weight: bold; }
        .attachments { background: #f0f4f8; border-radius: 4px; padding: 12px 16px; margin: 16px 0; font-size: 13px; }
        .attachments ul { margin: 6px 0 0; padding-left: 18px; }
        .footer { background: #f4f4f4; padding: 16px 32px; font-size: 12px; color: #999; border-top: 1px solid #e8e8e8; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <h1>Buchfahrplan &middot; Tagesexport {{ \Carbon\Carbon::parse($dateFilter)->format('d.m.Y') }}</h1>
        <p>{{ $lineName }}@if($operatorName) &middot; {{ $operatorName }}@endif</p>
    </div>
    <div class="body">
        <p>Sehr geehrte Damen und Herren,</p>

        @if($customMessage)
            <p>{{ $customMessage }}</p>
        @endif

        <p>im Anhang finden Sie den Buchfahrplan für den Verkehrstag:</p>

        <table class="info">
            <tr>
                <td>Datum</td>
                <td>{{ \Carbon\Carbon::parse($dateFilter)->translatedFormat('l, d.m.Y') }}</td>
            </tr>
            <tr>
                <td>Strecke</td>
                <td>{{ $lineName }}</td>
            </tr>
            @if($operatorName)
            <tr>
                <td>EVU-Kunde</td>
                <td>{{ $operatorName }}</td>
            </tr>
            @endif
            <tr>
                <td>Anzahl Trassen</td>
                <td>{{ $trainCount }}</td>
            </tr>
        </table>

        <div class="attachments">
            <strong>Anhänge:</strong>
            <ul>
                <li>Buchfahrplan_{{ str_replace('-', '', $dateFilter) }}.pdf
                    @if($bildfahrplanMode === 'combined')
                        <span style="color:#666;font-size:12px;">(inkl. Bildfahrplan als erste Seite)</span>
                    @endif
                </li>
                @if($bildfahrplanMode === 'separate')
                    <li>Bildfahrplan_{{ str_replace('-', '', $dateFilter) }}.pdf</li>
                @endif
            </ul>
        </div>

        <p>Bitte überprüfen Sie die Angaben und bestätigen Sie den Empfang.</p>
        <p>Mit freundlichen Grüßen</p>
    </div>
    <div class="footer">
        RailSky Infrastrukturmanagement &middot; Erstellt am {{ now()->format('d.m.Y H:i') }}
    </div>
</div>
</body>
</html>
