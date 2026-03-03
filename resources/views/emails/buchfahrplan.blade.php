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
        .footer { background: #f4f4f4; padding: 16px 32px; font-size: 12px; color: #999; border-top: 1px solid #e8e8e8; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <h1>Buchfahrplan &middot; Zug {{ $trainPath->train_number }}</h1>
        <p>{{ $trainPath->line?->name ?? '' }}</p>
    </div>
    <div class="body">
        <p>Sehr geehrte Damen und Herren,</p>

        @if($customMessage)
            <p>{{ $customMessage }}</p>
        @endif

        <p>im Anhang finden Sie den Buchfahrplan für:</p>

        <table class="info">
            <tr>
                <td>Zug</td>
                <td>{{ $trainPath->train_number }}</td>
            </tr>
            <tr>
                <td>Strecke</td>
                <td>{{ $trainPath->line?->name ?? '–' }}</td>
            </tr>
            <tr>
                <td>Zugtyp</td>
                <td>{{ \App\Models\InfTrainPath::getTrainTypeOptions()[$trainPath->train_type] ?? $trainPath->train_type }}</td>
            </tr>
            @if($trainPath->vehicle_type)
            <tr>
                <td>Fahrzeugtyp</td>
                <td>{{ $trainPath->vehicle_type }}</td>
            </tr>
            @endif
            <tr>
                <td>Status</td>
                <td>{{ ucfirst($trainPath->status) }}</td>
            </tr>
            <tr>
                <td>Verkehrstage</td>
                <td>{{ $trainPath->operatingDays->pluck('operating_date')->map(fn($d) => is_string($d) ? $d : $d->format('d.m.Y'))->implode(', ') }}</td>
            </tr>
        </table>

        <p>Bitte überprüfen Sie die Angaben und bestätigen Sie den Empfang.</p>
        <p>Mit freundlichen Grüßen</p>
    </div>
    <div class="footer">
        RailSky Infrastrukturmanagement &middot; Erstellt am {{ now()->format('d.m.Y H:i') }}
    </div>
</div>
</body>
</html>
