<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit-Log: Daten-Löschung</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
            color: white;
            padding: 30px;
            border-radius: 10px 10px 0 0;
            text-align: center;
        }
        .content {
            background: #fff;
            border: 2px solid #dc2626;
            border-top: none;
            padding: 30px;
            border-radius: 0 0 10px 10px;
        }
        .warning-box {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 15px;
            margin: 20px 0;
        }
        .info-section {
            background: #f3f4f6;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #d1d5db;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .label {
            font-weight: bold;
            color: #6b7280;
        }
        .value {
            color: #111827;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #d1d5db;
        }
        th {
            background: #f9fafb;
            font-weight: bold;
            color: #374151;
        }
        tr:hover {
            background: #f9fafb;
        }
        .total-row {
            background: #fef3c7;
            font-weight: bold;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding: 20px;
            color: #6b7280;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1 style="margin: 0; font-size: 28px;">🗑️ Daten-Löschung abgeschlossen</h1>
        <p style="margin: 10px 0 0 0; opacity: 0.9;">Audit-Log für unwiderrufliche Datenlöschung</p>
    </div>

    <div class="content">
        <div class="warning-box">
            <strong>⚠️ Wichtiger Hinweis:</strong>
            <p style="margin: 10px 0 0 0;">
                Die folgenden Daten wurden <strong>unwiderruflich gelöscht</strong> und können nicht wiederhergestellt werden.
                Dieser Audit-Log dient zur Dokumentation der Löschung gemäß DSGVO-Anforderungen.
            </p>
        </div>

        <div class="info-section">
            <h2 style="margin-top: 0; color: #111827;">Löschungs-Details</h2>

            <div class="info-row">
                <span class="label">Tenant:</span>
                <span class="value">{{ $auditLog['tenant_name'] }} (ID: {{ $auditLog['tenant_id'] }})</span>
            </div>

            <div class="info-row">
                <span class="label">Modul:</span>
                <span class="value">{{ $auditLog['module_code'] }}</span>
            </div>

            <div class="info-row">
                <span class="label">Zeitpunkt:</span>
                <span class="value">{{ \Carbon\Carbon::parse($auditLog['deletion_timestamp'])->format('d.m.Y H:i:s') }}</span>
            </div>

            <div class="info-row">
                <span class="label">Gelöscht von:</span>
                <span class="value">{{ $auditLog['deleted_by_user_email'] }} (User ID: {{ $auditLog['deleted_by_user_id'] }})</span>
            </div>

            <div class="info-row">
                <span class="label">Subscription gelöscht:</span>
                <span class="value">{{ $auditLog['subscription_deleted'] ? 'Ja' : 'Nein' }}</span>
            </div>
        </div>

        <h2 style="color: #111827;">Gelöschte Datensätze</h2>

        @if(count($auditLog['tables_affected']) > 0)
            <table>
                <thead>
                    <tr>
                        <th>Tabelle</th>
                        <th style="text-align: right;">Gelöschte Datensätze</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($auditLog['tables_affected'] as $table)
                        <tr>
                            <td>{{ $table['table_name'] }}</td>
                            <td style="text-align: right;">{{ number_format($table['records_deleted'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr class="total-row">
                        <td><strong>Gesamt</strong></td>
                        <td style="text-align: right;"><strong>{{ number_format($auditLog['total_records_deleted'], 0, ',', '.') }}</strong></td>
                    </tr>
                </tbody>
            </table>
        @else
            <p style="color: #6b7280; font-style: italic;">Keine Datensätze wurden gelöscht (Tabellen waren bereits leer).</p>
        @endif

        <div class="warning-box">
            <strong>📋 Aufbewahrung dieses Dokuments:</strong>
            <p style="margin: 10px 0 0 0;">
                Bitte bewahren Sie diesen Audit-Log für Ihre Unterlagen auf. Er dokumentiert die Löschung
                personenbezogener bzw. geschäftlicher Daten gemäß DSGVO Art. 17 (Recht auf Löschung).
            </p>
        </div>
    </div>

    <div class="footer">
        <p>RailSky Subscription Management System</p>
        <p style="font-size: 12px; margin-top: 10px;">
            Diese E-Mail wurde automatisch generiert und dient der Dokumentation.
        </p>
    </div>
</body>
</html>
