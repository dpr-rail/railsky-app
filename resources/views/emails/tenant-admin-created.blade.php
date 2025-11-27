<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to {{ config('app.name') }}</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 8px 8px 0 0;
            text-align: center;
        }
        .content {
            background: #ffffff;
            padding: 30px;
            border: 1px solid #e5e7eb;
            border-top: none;
        }
        .credentials-box {
            background: #f9fafb;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .credentials-box h3 {
            margin-top: 0;
            color: #1f2937;
        }
        .credential-item {
            margin: 15px 0;
        }
        .credential-label {
            font-weight: 600;
            color: #6b7280;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .credential-value {
            font-size: 16px;
            color: #111827;
            font-family: 'Courier New', monospace;
            background: white;
            padding: 10px;
            border-radius: 4px;
            border: 1px solid #d1d5db;
            margin-top: 5px;
        }
        .button {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            text-decoration: none;
            border-radius: 6px;
            margin: 20px 0;
            font-weight: 600;
        }
        .footer {
            background: #f9fafb;
            padding: 20px 30px;
            border: 1px solid #e5e7eb;
            border-top: none;
            border-radius: 0 0 8px 8px;
            text-align: center;
            font-size: 14px;
            color: #6b7280;
        }
        .warning {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .warning strong {
            color: #92400e;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1 style="margin: 0;">🎉 Willkommen bei {{ config('app.name') }}</h1>
    </div>

    <div class="content">
        <p>Hallo <strong>{{ $tenantName }}</strong>,</p>

        <p>Ihr Tenant-Konto wurde erfolgreich erstellt! Sie können sich jetzt bei Ihrer persönlichen RailSky-Instanz anmelden.</p>

        <div class="credentials-box">
            <h3>🔐 Ihre Zugangsdaten</h3>

            <div class="credential-item">
                <div class="credential-label">Login-URL</div>
                <div class="credential-value">{{ $loginUrl }}</div>
            </div>

            <div class="credential-item">
                <div class="credential-label">E-Mail-Adresse</div>
                <div class="credential-value">{{ $email }}</div>
            </div>

            <div class="credential-item">
                <div class="credential-label">Passwort</div>
                <div class="credential-value">{{ $password }}</div>
            </div>
        </div>

        <div class="warning">
            <strong>⚠️ Wichtiger Sicherheitshinweis:</strong><br>
            Bitte ändern Sie Ihr Passwort nach dem ersten Login in den Einstellungen.
            Bewahren Sie Ihre Zugangsdaten sicher auf und teilen Sie diese niemals mit Dritten.
        </div>

        <p style="text-align: center;">
            <a href="{{ $loginUrl }}" class="button">Jetzt anmelden</a>
        </p>

        <h3>📋 Nächste Schritte</h3>
        <ol>
            <li>Melden Sie sich mit Ihren Zugangsdaten an</li>
            <li>Ändern Sie Ihr Passwort in den Einstellungen</li>
            <li>Richten Sie Ihr Profil ein</li>
            <li>Erkunden Sie die verfügbaren Module</li>
        </ol>

        <p>Bei Fragen oder Problemen wenden Sie sich bitte an unseren Support.</p>

        <p style="margin-top: 30px;">
            Mit freundlichen Grüßen,<br>
            <strong>Ihr {{ config('app.name') }} Team</strong>
        </p>
    </div>

    <div class="footer">
        <p>Diese E-Mail wurde automatisch generiert. Bitte antworten Sie nicht auf diese E-Mail.</p>
        <p>&copy; {{ date('Y') }} {{ config('app.name') }}. Alle Rechte vorbehalten.</p>
    </div>
</body>
</html>
