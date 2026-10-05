<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 14px; color: #333; margin: 0; padding: 0; background: #f4f4f4; }
        .wrapper { max-width: 600px; margin: 30px auto; background: #fff; border-radius: 6px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .header { background: #1e3a5f; color: #fff; padding: 22px 32px; }
        .header h1 { margin: 0; font-size: 19px; }
        .body { padding: 26px 32px; }
        .body p { margin: 0 0 14px; line-height: 1.6; }
        table.info { width: 100%; border-collapse: collapse; margin: 14px 0 22px; }
        table.info td { padding: 7px 10px; border-bottom: 1px solid #eee; font-size: 13px; }
        table.info td:first-child { color: #666; width: 40%; }
        a.button { display: inline-block; background: #1e3a5f; color: #fff; padding: 9px 16px; border-radius: 4px; text-decoration: none; font-size: 13px; }
        .footer { background: #f4f4f4; padding: 14px 32px; font-size: 12px; color: #999; border-top: 1px solid #e8e8e8; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header"><h1>{{ $reportName }}</h1></div>
    <div class="body">
        <p>{{ __('railsky.report_schedules.mail.intro') }}</p>
        <table class="info">
            @if ($datasetLabel)
                <tr><td>{{ __('railsky.report_schedules.mail.dataset') }}</td><td>{{ $datasetLabel }}</td></tr>
            @endif
            <tr><td>{{ __('railsky.report_schedules.mail.rows') }}</td><td>{{ $rows }}</td></tr>
            <tr><td>{{ __('railsky.report_schedules.mail.schedule') }}</td><td>{{ $timing }}</td></tr>
            <tr><td>{{ __('railsky.report_schedules.mail.attachment') }}</td><td>{{ $filename }}</td></tr>
        </table>
        <p><a class="button" href="{{ $openUrl }}">{{ __('railsky.report_schedules.mail.open') }}</a></p>
        <p style="font-size:12px;color:#777">{{ __('railsky.report_schedules.mail.permissions_note') }}</p>
    </div>
    <div class="footer">{{ __('railsky.report_schedules.mail.footer') }}</div>
</div>
</body>
</html>
