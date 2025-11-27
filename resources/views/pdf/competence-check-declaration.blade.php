<style>
        @page {
            margin: 20mm;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            line-height: 1.4;
            color: #000;
        }

        .header {
            margin-bottom: 15px;
        }

        .header-title {
            text-align: center;
            font-size: 11pt;
            margin-bottom: 5px;
        }

        .header-right {
            float: right;
            width: 60px;
            text-align: right;
        }

        .header-right img {
            width: 50px;
            height: auto;
        }

        .header-subtitle {
            font-size: 8pt;
            color: #666;
            margin-bottom: 2px;
        }

        .page-title {
            font-size: 14pt;
            font-weight: bold;
            text-align: center;
            margin: 20px 0 10px 0;
            line-height: 1.3;
        }

        .page-subtitle {
            font-size: 10pt;
            text-align: center;
            margin-bottom: 20px;
            font-style: italic;
        }

        .contact-box {
            border: 1px solid #000;
            padding: 8px;
            margin-bottom: 15px;
            font-size: 9pt;
        }

        .contact-box div {
            margin: 2px 0;
        }

        .section-title {
            font-size: 11pt;
            font-weight: bold;
            margin: 15px 0 8px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        table.form-table {
            border: 1px solid #000;
        }

        table.form-table td {
            border: 1px solid #000;
            padding: 5px;
            font-size: 9pt;
        }

        table.form-table td.label {
            background-color: #f0f0f0;
            width: 45%;
        }

        table.form-table td.value {
            min-height: 20px;
        }

        .checkbox {
            display: inline-block;
            width: 15px;
            height: 15px;
            border: 1px solid #000;
            margin-right: 5px;
            vertical-align: middle;
        }

        .checkbox.checked::before {
            content: "✓";
            font-size: 12pt;
            font-weight: bold;
            display: block;
            text-align: center;
            line-height: 15px;
        }

        .footer-table {
            width: 100%;
            border: 1px solid #000;
            border-collapse: collapse;
            margin-top: 30px;
        }

        .footer-table td {
            border: 1px solid #000;
            padding: 5px;
            font-size: 8pt;
        }

        .signature-box {
            min-height: 60px;
            border: 1px solid #000;
            padding: 10px;
            margin-top: 20px;
        }

        .page-break {
            page-break-after: always;
        }
    </style>


    <!-- PAGE 1 -->
    <div class="header">
        <div class="header-right">
            <div style="border: 2px solid #000; padding: 5px; text-align: center; font-size: 8pt; background: #f0f0f0;">Bundesadler</div>
        </div>
        <div class="header-title">Erklärung zur regelmäßigen Überprüfung der</div>
        <div class="header-title">Fachkenntnisse</div>
        <div style="clear: both;"></div>
        <div class="header-subtitle" style="text-align: right; margin-top: 5px;">Eisenbahn-Bundesamt</div>
    </div>

    <div class="page-title">
        Erklärung zur regelmäßigen Überprüfung der<br>
        Fachkenntnisse nach § 11 Abs. 1 i.V.m. § 5 Abs. 1 S. 1 Nr. 5<br>
        TfV
    </div>

    <div class="page-subtitle">
        auch als Anlage zum Antrag auf Erteilung des Triebfahrzeugführerscheins<br>
        (Verlängerung, Änderung und Ersatz)
    </div>

    <div style="margin: 20px 0;">
        <strong style="font-size: 10pt;">Kontaktangaben zur Sicherheitsbehörde</strong>
    </div>

    <div class="contact-box">
        <div><strong>Eisenbahn-Bundesamt</strong></div>
        <div>Zentrale</div>
        <div>Referat 34 / Triebfahrzeugführerscheinstelle</div>
        <div>Heinemannstr. 6</div>
        <div>53175 Bonn</div>
    </div>

    <div class="section-title">1. Triebfahrzeugführer/-in</div>

    <table class="form-table">
        <tr>
            <td class="label">Nachname</td>
            <td class="value">{{ $employee->last_name }}</td>
        </tr>
        <tr>
            <td class="label">Vorname(n)</td>
            <td class="value">{{ $employee->first_name }}</td>
        </tr>
        <tr>
            <td class="label">Nummer des Triebfahrzeugführerscheins</td>
            <td class="value">DE {{ $drivingLicense->license_number ?? '' }}</td>
        </tr>
        <tr>
            <td colspan="2" style="background-color: #f9f9f9; font-size: 8pt;">
                Sollte sich die Anschrift der/des Triebfahrzeugführer/-in in letzter Zeit geändert haben, bittet das Eisenbahn-Bundesamt nachfolgend um Nennung der aktuellen Wohnanschrift:
            </td>
        </tr>
        <tr>
            <td class="label">Straße, Hausnummer</td>
            <td class="value">{{ $employee->street ?? '' }} {{ $employee->house_number ?? '' }}</td>
        </tr>
        <tr>
            <td class="label">PLZ, Ort</td>
            <td class="value">{{ $employee->postal_code ?? '' }} {{ $employee->city ?? '' }}</td>
        </tr>
        <tr>
            <td class="label">Land, wenn nicht Deutschland</td>
            <td class="value">{{ $employee->country !== 'DE' ? $employee->country : '' }}</td>
        </tr>
    </table>

    <div class="footer-table">
        <table style="border: none;">
            <tr>
                <td style="border: 1px solid #000; width: 60%; padding: 5px;">
                    Nachname, Vorname der/des Triebfahrzeugführer/-in:
                </td>
                <td style="border: 1px solid #000; width: 20%; padding: 5px;">
                    Datum:
                </td>
                <td style="border: 1px solid #000; width: 20%; padding: 5px; text-align: right;">
                    Seite 1<br>
                    <span style="font-size: 7pt;">Version 2024-08-08</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="page-break"></div>

    <!-- PAGE 2 -->
    <div class="header">
        <div class="header-right">
            <div style="border: 2px solid #000; padding: 5px; text-align: center; font-size: 8pt; background: #f0f0f0;">Bundesadler</div>
        </div>
        <div class="header-title">Erklärung zur regelmäßigen Überprüfung der</div>
        <div class="header-title">Fachkenntnisse</div>
        <div style="clear: both;"></div>
        <div class="header-subtitle" style="text-align: right; margin-top: 5px;">Eisenbahn-Bundesamt</div>
    </div>

    <div class="section-title">2. Regelmäßige Überprüfung der Fachkenntnisse</div>

    <table class="form-table">
        <tr>
            <td colspan="2" style="background-color: #f0f0f0;">
                <strong>Mit dieser Erklärung wird Folgendes bestätigt:</strong>
            </td>
        </tr>
        <tr>
            <td colspan="2" style="font-size: 9pt;">
                Die allgemeinen Fachkenntnisse der/des Triebfahrzeugführer/-in wurden gemäß § 11 Abs. 1 TfV regelmäßig und erfolgreich überprüft. Die letzte Überprüfung fand statt:
            </td>
        </tr>
        <tr>
            <td class="label">Datum:</td>
            <td class="value">{{ $execution->completed_at?->format('d.m.Y') ?? $execution->updated_at->format('d.m.Y') }}</td>
        </tr>
    </table>

    <div class="section-title">3. Angaben zum Einreichenden</div>

    <table class="form-table">
        <tr>
            <td colspan="3" style="background-color: #f0f0f0;">
                <strong>Dieses Formular wird eingereicht von:</strong>
            </td>
        </tr>
        <tr>
            <td style="width: 45%;">
                <span class="checkbox checked"></span> Ansprechperson im Eisenbahnverkehrsunternehmen:
            </td>
            <td style="width: 10%; text-align: center;">
                <span class="checkbox"></span>
            </td>
            <td style="width: 45%;">
                Andere:
            </td>
        </tr>
        <tr>
            <td class="label">Unternehmen:</td>
            <td colspan="2" class="value">{{ $tenant->name }}</td>
        </tr>
        <tr>
            <td class="label">Nachname</td>
            <td colspan="2" class="value">{{ $submitter->last_name ?? '' }}</td>
        </tr>
        <tr>
            <td class="label">Vorname(n)</td>
            <td colspan="2" class="value">{{ $submitter->first_name ?? '' }}</td>
        </tr>
    </table>

    <div class="signature-box">
        <div style="font-size: 9pt; margin-bottom: 5px;">
            Ich versichere, dass alle auf diesem Formblatt gemachten Angaben der Wahrheit entsprechen.
        </div>
        <div style="margin-top: 50px; overflow: hidden;">
            <div style="float: left; width: 48%;">
                <div style="border-top: 1px solid #000; padding-top: 3px; font-size: 8pt;">
                    Ort, Datum
                </div>
            </div>
            <div style="float: right; width: 48%;">
                <div style="border-top: 1px solid #000; padding-top: 3px; font-size: 8pt;">
                    Unterschrift des Einreichenden
                </div>
                <div style="margin-top: 10px; font-size: 8pt;">
                    Stempel des<br>Eisenbahnverkehrsunternehmens
                </div>
            </div>
        </div>
    </div>

    <div class="footer-table" style="margin-top: 30px;">
        <table style="border: none;">
            <tr>
                <td style="border: 1px solid #000; width: 60%; padding: 5px;">
                    Nachname, Vorname der/des Triebfahrzeugführer/-in:
                </td>
                <td style="border: 1px solid #000; width: 20%; padding: 5px;">
                    Datum:
                </td>
                <td style="border: 1px solid #000; width: 20%; padding: 5px; text-align: right;">
                    Seite 2<br>
                    <span style="font-size: 7pt;">Version 2024-08-08</span>
                </td>
            </tr>
        </table>
    </div>
