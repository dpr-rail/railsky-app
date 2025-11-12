<style>
        @page {
            margin: 15mm;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            line-height: 1.3;
            color: #000;
        }

        .page-header {
            text-align: center;
            margin-bottom: 15px;
        }

        .page-header h1 {
            font-size: 12pt;
            font-weight: bold;
            margin: 0 0 10px 0;
        }

        .eu-flag {
            float: right;
            width: 60px;
            height: 40px;
        }

        .section {
            margin-bottom: 12px;
        }

        .section-title {
            font-weight: bold;
            font-size: 9pt;
            margin-bottom: 5px;
            background-color: #f0f0f0;
            padding: 3px 5px;
            border: 1px solid #000;
        }

        .field-group {
            border: 1px solid #000;
            padding: 5px;
            margin-bottom: 1px;
        }

        .field-label {
            font-size: 8pt;
            color: #666;
            margin-bottom: 2px;
        }

        .field-value {
            font-size: 9pt;
            min-height: 18px;
            border-bottom: 1px solid #ccc;
            padding: 2px 0;
        }

        .inline-field {
            display: inline-block;
            margin-right: 15px;
        }

        .checkbox-group {
            margin: 5px 0;
        }

        .checkbox {
            display: inline-block;
            width: 14px;
            height: 14px;
            border: 1px solid #000;
            margin-right: 5px;
            vertical-align: middle;
        }

        .checkbox.checked {
            background-color: #000;
        }

        .checkbox.checked::before {
            content: "✓";
            color: #fff;
            font-size: 10pt;
            font-weight: bold;
            display: block;
            text-align: center;
            line-height: 14px;
        }

        .photo-box {
            width: 35mm;
            height: 45mm;
            border: 1px solid #000;
            float: right;
            margin-left: 10px;
            background-color: #f9f9f9;
            text-align: center;
            padding-top: 15mm;
            color: #999;
            font-size: 8pt;
        }

        .signature-box {
            width: 50mm;
            height: 20mm;
            border: 1px solid #000;
            margin-top: 5px;
            background-color: #fafafa;
        }

        .two-column {
            overflow: hidden;
        }

        .column-left {
            float: left;
            width: 48%;
        }

        .column-right {
            float: right;
            width: 48%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table.data-table {
            border: 1px solid #000;
        }

        table.data-table td {
            border: 1px solid #000;
            padding: 4px;
            font-size: 8pt;
        }

        table.data-table th {
            border: 1px solid #000;
            padding: 4px;
            font-size: 8pt;
            background-color: #e0e0e0;
            font-weight: bold;
        }

        .footer {
            position: absolute;
            bottom: 15mm;
            left: 15mm;
            right: 15mm;
            font-size: 7pt;
            text-align: center;
            color: #666;
        }

        .page-break {
            page-break-after: always;
        }
    </style>


    <!-- PAGE 1 -->
    <div class="page-header">
        <div class="eu-flag">
            <svg width="60" height="40" viewBox="0 0 60 40" xmlns="http://www.w3.org/2000/svg">
                <rect width="60" height="40" fill="#003399"/>
                <circle cx="30" cy="20" r="1.5" fill="#FFCC00"/>
                <circle cx="30" cy="10" r="1.5" fill="#FFCC00"/>
                <circle cx="36" cy="12" r="1.5" fill="#FFCC00"/>
                <circle cx="40" cy="16" r="1.5" fill="#FFCC00"/>
                <circle cx="40" cy="24" r="1.5" fill="#FFCC00"/>
                <circle cx="36" cy="28" r="1.5" fill="#FFCC00"/>
                <circle cx="30" cy="30" r="1.5" fill="#FFCC00"/>
                <circle cx="24" cy="28" r="1.5" fill="#FFCC00"/>
                <circle cx="20" cy="24" r="1.5" fill="#FFCC00"/>
                <circle cx="20" cy="16" r="1.5" fill="#FFCC00"/>
                <circle cx="24" cy="12" r="1.5" fill="#FFCC00"/>
                <circle cx="42" cy="20" r="1.5" fill="#FFCC00"/>
            </svg>
        </div>
        <h1>Nachweis einer Zusatzbescheinigung</h1>
        <div style="clear: both;"></div>
    </div>

    <!-- Section 1: Arbeitgeber/Auftraggeber -->
    <div class="section">
        <div class="section-title">1. Arbeitgeber/Auftraggebe EVU/EIU</div>
        <div class="field-group">
            <div class="field-label">Name des Unternehmens</div>
            <div class="field-value">{{ $tenant->name }}</div>
        </div>
        <div class="field-group">
            <div class="checkbox-group">
                <span class="checkbox {{ $isEVU ? 'checked' : '' }}"></span> Verkehrsunternehmen/Halter
                <span style="margin-left: 30px;"></span>
                <span class="checkbox {{ !$isEVU ? 'checked' : '' }}"></span> Infrastrukturunternehmen
            </div>
        </div>
        <div class="field-group">
            <div class="field-label">Postanschrift</div>
            <div class="field-value">{{ $tenant->street ?? '' }} {{ $tenant->house_number ?? '' }}</div>
        </div>
        <div class="field-group">
            <div class="two-column">
                <div class="column-left">
                    <div class="field-label">Postleitzahl und Ort</div>
                    <div class="field-value">{{ $tenant->postal_code ?? '' }} {{ $tenant->city ?? '' }}</div>
                </div>
                <div class="column-right">
                    <div class="field-label">Land</div>
                    <div class="field-value">{{ $tenant->country ?? 'Deutschland' }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 2: Inhaber -->
    <div class="section">
        <div class="section-title">2. Inhaber</div>
        <div class="field-group">
            <div class="photo-box" style="float: right;">
                @if($employee->photo_path)
                    <img src="{{ storage_path('app/' . $employee->photo_path) }}" style="max-width: 100%; max-height: 100%;">
                @else
                    <div style="padding-top: 15mm;">Passfoto<br>35mm x 45mm</div>
                @endif
            </div>
            <div class="field-label">Triebfahrzeugführerscheinnummer</div>
            <div class="field-value" style="letter-spacing: 3px;">
                @if($drivingLicense)
                    @foreach(str_split($drivingLicense->license_number) as $char)
                        <span style="display: inline-block; width: 12px; text-align: center; border: 1px solid #ccc; margin: 0 1px;">{{ $char }}</span>
                    @endforeach
                @endif
            </div>
        </div>
        <div class="field-group">
            <div class="field-label">Vorname</div>
            <div class="field-value">{{ $employee->first_name }}</div>
        </div>
        <div class="field-group">
            <div class="field-label">Name</div>
            <div class="field-value">{{ $employee->last_name }}</div>
        </div>
        <div class="field-group">
            <div class="two-column">
                <div class="column-left">
                    <div class="field-label">Geburtsort</div>
                    <div class="field-value">{{ $employee->birth_place }}</div>
                </div>
                <div class="column-right">
                    <div class="field-label">Geburtsdatum</div>
                    <div class="field-value">{{ $employee->birth_date->format('d.m.Y') }}</div>
                </div>
            </div>
        </div>
        <div class="field-group">
            <div class="field-label">Staatsangehörigkeit</div>
            <div class="field-value">{{ $employee->nationality_name ?? '' }}</div>
        </div>
        <div class="field-group" style="margin-top: 10px;">
            <div class="signature-box" style="float: left;">
                @if($employee->signature_path)
                    <img src="{{ storage_path('app/' . $employee->signature_path) }}" style="max-width: 100%; max-height: 100%;">
                @endif
            </div>
            <div style="float: left; margin-left: 10px; font-size: 7pt; color: #666;">
                Unterschrift
            </div>
            <div style="clear: both;"></div>
        </div>
    </div>

    <!-- Section 3: Klasse -->
    <div class="section">
        <div class="section-title">3. Klasse</div>
        <div class="field-group">
            <div class="checkbox-group">
                <strong>A</strong>
                <span style="margin-left: 10px;">
                    <span class="checkbox {{ $certificate->class_a ? 'checked' : '' }}"></span>
                </span>
                @for($i = 0; $i < 4; $i++)
                    <span class="checkbox" style="margin-left: 8px;"></span>
                @endfor

                <span style="margin-left: 30px;"><strong>B</strong></span>
                <span style="margin-left: 10px;">
                    <span class="checkbox {{ $certificate->class_b === 'B' ? 'checked' : '' }}"></span>
                    <span class="checkbox {{ $certificate->class_b === 'B1' ? 'checked' : '' }}" style="margin-left: 8px;"></span>
                    <span class="checkbox {{ $certificate->class_b === 'B2' ? 'checked' : '' }}" style="margin-left: 8px;"></span>
                </span>
            </div>
        </div>
    </div>

    <!-- Section 4: Zusätzliche Angaben -->
    <div class="section">
        <div class="section-title">4. Zusätzliche Angaben</div>
        <div class="field-group">
            <div class="field-value" style="min-height: 40px;">{{ $certificate->additional_info ?? '' }}</div>
        </div>
    </div>

    <!-- Section 5: Einschränkungen -->
    <div class="section">
        <div class="section-title">5. Einschränkungen</div>
        <div class="field-group">
            <div class="field-value" style="min-height: 40px;">{{ $certificate->restrictions ?? '' }}</div>
        </div>
    </div>

    <!-- Section 6: Sprachkenntnisse -->
    <div class="section">
        <div class="section-title">6. Sprachkenntnisse</div>
        <div class="field-group">
            <div class="field-value" style="min-height: 40px;">
                @if($certificate->language_skills)
                    @foreach($certificate->language_skills as $skill)
                        {{ $skill['language'] ?? '' }}: {{ $skill['level'] ?? '' }}
                        @if(!$loop->last), @endif
                    @endforeach
                @endif
            </div>
        </div>
    </div>

    <div class="footer">
        <strong>Seite 1 von 2</strong>
    </div>

    <div class="page-break"></div>

    <!-- PAGE 2 -->
    <div class="page-header">
        <div class="eu-flag">
            <svg width="60" height="40" viewBox="0 0 60 40" xmlns="http://www.w3.org/2000/svg">
                <rect width="60" height="40" fill="#003399"/>
                <circle cx="30" cy="20" r="1.5" fill="#FFCC00"/>
                <circle cx="30" cy="10" r="1.5" fill="#FFCC00"/>
                <circle cx="36" cy="12" r="1.5" fill="#FFCC00"/>
                <circle cx="40" cy="16" r="1.5" fill="#FFCC00"/>
                <circle cx="40" cy="24" r="1.5" fill="#FFCC00"/>
                <circle cx="36" cy="28" r="1.5" fill="#FFCC00"/>
                <circle cx="30" cy="30" r="1.5" fill="#FFCC00"/>
                <circle cx="24" cy="28" r="1.5" fill="#FFCC00"/>
                <circle cx="20" cy="24" r="1.5" fill="#FFCC00"/>
                <circle cx="20" cy="16" r="1.5" fill="#FFCC00"/>
                <circle cx="24" cy="12" r="1.5" fill="#FFCC00"/>
                <circle cx="42" cy="20" r="1.5" fill="#FFCC00"/>
            </svg>
        </div>
        <h1>Nachweis einer Zusatzbescheinigung</h1>
        <div style="clear: both;"></div>
    </div>

    <!-- Section 7: Fahrzeuge -->
    <div class="section">
        <div class="section-title">7. Fahrzeuge</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 60%;">Beschreibung</th>
                    <th style="width: 40%;">Hinweise</th>
                </tr>
            </thead>
            <tbody>
                @if(isset($vehicles) && count($vehicles) > 0)
                    @foreach($vehicles as $vehicle)
                        <tr>
                            <td>{{ $vehicle['description'] ?? '' }}</td>
                            <td>{{ $vehicle['notes'] ?? '' }}</td>
                        </tr>
                    @endforeach
                @else
                    @for($i = 0; $i < 8; $i++)
                        <tr>
                            <td style="height: 20px;">&nbsp;</td>
                            <td>&nbsp;</td>
                        </tr>
                    @endfor
                @endif
            </tbody>
        </table>
    </div>

    <!-- Section 8: Infrastruktur -->
    <div class="section">
        <div class="section-title">8. Infrastruktur</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 60%;">Beschreibung</th>
                    <th style="width: 40%;">Hinweise</th>
                </tr>
            </thead>
            <tbody>
                @if(isset($infrastructure) && count($infrastructure) > 0)
                    @foreach($infrastructure as $infra)
                        <tr>
                            <td>{{ $infra['description'] ?? '' }}</td>
                            <td>{{ $infra['notes'] ?? '' }}</td>
                        </tr>
                    @endforeach
                @else
                    @for($i = 0; $i < 12; $i++)
                        <tr>
                            <td style="height: 18px;">&nbsp;</td>
                            <td>&nbsp;</td>
                        </tr>
                    @endfor
                @endif
            </tbody>
        </table>
    </div>

    <!-- Additional Fields -->
    <div class="section">
        <div class="field-group">
            <div class="field-label">Datum, ab dem der Triebfahrzeugführer keine Fahrzeuge mehr für das EVU/EIU führt</div>
            <div class="field-value">{{ $endDate ?? '' }}</div>
        </div>
    </div>

    <div class="section">
        <div class="field-group">
            <div class="field-label">Ausstellende Organisationseinheit des Unternehmens</div>
            <div class="field-value">{{ $issuingUnit ?? '' }}</div>
        </div>
    </div>

    <div class="section">
        <div class="field-group">
            <div class="field-label">Postanschrift</div>
            <div class="field-value">{{ $issuingAddress ?? '' }}</div>
        </div>
    </div>

    <div class="section">
        <div class="field-group">
            <div class="two-column">
                <div class="column-left">
                    <div class="field-label">Telefon</div>
                    <div class="field-value">{{ $issuingPhone ?? '' }}</div>
                </div>
                <div class="column-right">
                    <div class="field-label">Fax</div>
                    <div class="field-value">{{ $issuingFax ?? '' }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="field-group">
            <div class="field-label">E-Mail</div>
            <div class="field-value">{{ $issuingEmail ?? '' }}</div>
        </div>
    </div>

    <div class="section" style="margin-top: 20px;">
        <div class="two-column">
            <div class="column-left">
                <div class="field-label">Ausstellungsdatum</div>
                <div class="field-value">{{ $certificate->issue_date?->format('d.m.Y') ?? '' }}</div>
            </div>
            <div class="column-right">
                <div class="signature-box" style="width: 100%; height: 25mm;">
                    @if($issuerSignature)
                        <img src="{{ $issuerSignature }}" style="max-width: 100%; max-height: 100%;">
                    @endif
                </div>
                <div style="font-size: 7pt; color: #666; text-align: center; margin-top: 2px;">
                    Unterschrift
                </div>
            </div>
        </div>
    </div>

    <div class="footer">
        <strong>Seite 2 von 2</strong>
    </div>
