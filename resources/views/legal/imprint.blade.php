<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Impressum — {{ $installationName }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f3f4f6;
            color: #1f2937;
            padding: 32px 16px;
        }
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            max-width: 640px;
            margin: 0 auto;
            padding: 32px;
        }
        h1 { font-size: 1.25rem; margin-bottom: 1rem; }
        .content { white-space: pre-line; line-height: 1.6; font-size: 0.95rem; }
        .empty { color: #6b7280; font-style: italic; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Impressum — {{ $installationName }}</h1>
        @if($imprintText)
            <div class="content">{{ $imprintText }}</div>
        @else
            <p class="empty">Für diese Installation wurde noch kein Impressum hinterlegt.</p>
        @endif
    </div>
</body>
</html>
