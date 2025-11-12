<style>
    body {
        font-family: Arial, sans-serif;
        font-size: 10pt;
    }
    h1 {
        font-size: 16pt;
        text-align: center;
    }
    table {
        width: 100%;
        border-collapse: collapse;
    }
    td {
        border: 1px solid #000;
        padding: 5px;
    }
</style>

<h1>Test PDF - Behördenmeldung</h1>

<table>
    <tr>
        <td><strong>Mitarbeiter:</strong></td>
        <td>{{ $employee->first_name ?? '' }} {{ $employee->last_name ?? '' }}</td>
    </tr>
    <tr>
        <td><strong>Geburtsdatum:</strong></td>
        <td>{{ $employee->birth_date ? $employee->birth_date->format('d.m.Y') : '' }}</td>
    </tr>
    <tr>
        <td><strong>Report Type:</strong></td>
        <td>{{ $reportType ?? 'N/A' }}</td>
    </tr>
</table>

<p>Dies ist ein Test-PDF zur Überprüfung der TCPDF-Integration.</p>
