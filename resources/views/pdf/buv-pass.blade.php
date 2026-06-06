<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
@@page { margin: 15mm 15mm 18mm 15mm; }
body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #111; }
.page { page-break-after: always; }
.page:last-child { page-break-after: avoid; }

/* Pass-Header */
.pass-header { border: 2px solid #1e3a8a; padding: 4mm; margin-bottom: 4mm; }
.pass-header h1 { font-size: 14pt; color: #1e3a8a; }
.pass-header h2 { font-size: 11pt; color: #374151; margin-top: 1mm; }
.pass-header p { font-size: 8pt; color: #6b7280; }

/* Section headers */
.section { margin-bottom: 5mm; }
.section-title { background: #1e3a8a; color: white; padding: 2px 6px; font-size: 10pt; font-weight: bold; margin-bottom: 2mm; }

/* Data grid */
.data-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 3mm; margin-bottom: 3mm; }
.data-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 3mm; margin-bottom: 3mm; }
.field { border-bottom: 1px solid #aaa; min-height: 7mm; padding-bottom: 1mm; }
.field-label { font-size: 7pt; color: #6b7280; margin-bottom: 0.5mm; }
.field-value { font-size: 9pt; }

/* Photos */
.photos { display: grid; grid-template-columns: 1fr 1fr; gap: 4mm; margin-bottom: 4mm; }
.photo-box { border: 1px solid #d1d5db; height: 80mm; display: flex; align-items: center; justify-content: center; background: #f9fafb; }
.photo-box img { max-width: 100%; max-height: 100%; object-fit: contain; }
.photo-placeholder { color: #9ca3af; text-align: center; font-size: 8pt; }

/* Badge */
.badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 7.5pt; font-weight: bold; }
.badge-ntg  { background: #fee2e2; color: #991b1b; }
.badge-ok   { background: #dcfce7; color: #166534; }
.badge-warn { background: #fef3c7; color: #92400e; }

/* Tables */
table { width: 100%; border-collapse: collapse; margin-top: 2mm; }
th { background: #dbeafe; color: #1e3a8a; font-size: 7.5pt; padding: 2px 4px; border: 1px solid #93c5fd; }
td { padding: 2px 4px; font-size: 8pt; border: 1px solid #d1d5db; }

.footer-info { margin-top: 4mm; font-size: 7pt; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 2mm; }
</style>
</head>
<body>

@foreach($crossings as $bu)

    {{-- ═══════════════════════════════════════════════════════════════════
         ABSCHNITT 1: BÜ-Datenblatt
    ════════════════════════════════════════════════════════════════════ --}}
    <div class="page">
        <div class="pass-header">
            <h1>BÜ-Pass – Bahnübergang</h1>
            <h2>{{ $bu->bu_number ?? '–' }}{{ $bu->designation ? ' – '.$bu->designation : '' }}</h2>
            <p>gemäß BÜV NE (VDV-Schrift 363) / Ril 815 | Stand: {{ $date }}</p>
        </div>

        <div class="section">
            <div class="section-title">Abschnitt 1: BÜ-Stammdaten</div>

            <div class="data-grid-3">
                <div>
                    <div class="field-label">BÜ-Nummer</div>
                    <div class="field field-value">{{ $bu->bu_number ?? '–' }}</div>
                </div>
                <div>
                    <div class="field-label">Bezeichnung</div>
                    <div class="field field-value">{{ $bu->designation ?? '–' }}</div>
                </div>
                <div>
                    <div class="field-label">km-Lage</div>
                    <div class="field field-value">km {{ number_format((float)$bu->km_position, 3, ',', '.') }}</div>
                </div>
                <div>
                    <div class="field-label">Strecke</div>
                    <div class="field field-value">{{ $bu->line?->code }} – {{ $bu->line?->name }}</div>
                </div>
                <div>
                    <div class="field-label">Art des Weges</div>
                    <div class="field field-value">{{ $bu->road_type }}</div>
                </div>
                <div>
                    <div class="field-label">Technische Sicherung</div>
                    <div class="field field-value">
                        <span class="badge {{ in_array($bu->technical_security, ['ntg']) ? 'badge-ntg' : (in_array($bu->technical_security, ['lzg', 'halbschranken']) ? 'badge-warn' : 'badge-ok') }}">
                            {{ strtoupper($bu->technical_security) }}
                        </span>
                    </div>
                </div>
                <div>
                    <div class="field-label">VEÜ Richtung</div>
                    <div class="field field-value">{{ $bu->veue_ri_kmh ? $bu->veue_ri_kmh.' km/h' : '–' }}</div>
                </div>
                <div>
                    <div class="field-label">VEÜ Gegenrichtung</div>
                    <div class="field field-value">{{ $bu->veue_geri_kmh ? $bu->veue_geri_kmh.' km/h' : '–' }}</div>
                </div>
                <div>
                    <div class="field-label">§11 EBO relevant</div>
                    <div class="field field-value">{{ $bu->ebo_par11_relevant ? 'Ja' : 'Nein' }}</div>
                </div>
                <div>
                    <div class="field-label">Im Bremsweg</div>
                    <div class="field field-value">{{ $bu->is_in_braking_distance ? 'Ja' : 'Nein' }}</div>
                </div>
                <div>
                    <div class="field-label">Längsneigung ldb</div>
                    <div class="field field-value">{{ $bu->grade_ldb_pct ? $bu->grade_ldb_pct.'%' : '–' }}</div>
                </div>
                <div>
                    <div class="field-label">Längsneigung rdb</div>
                    <div class="field field-value">{{ $bu->grade_rdb_pct ? $bu->grade_rdb_pct.'%' : '–' }}</div>
                </div>
            </div>

            @if($bu->visibility_reason)
                <div>
                    <div class="field-label">Sichthindernis</div>
                    <div class="field field-value">{{ $bu->visibility_reason }}</div>
                </div>
            @endif

            @if($bu->remarks)
                <div style="margin-top:2mm;">
                    <div class="field-label">Bemerkungen</div>
                    <div class="field field-value">{{ $bu->remarks }}</div>
                </div>
            @endif
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════
         ABSCHNITT 2: Fotos
    ════════════════════════════════════════════════════════════════════ --}}
    <div class="page">
        <div class="section-title">Abschnitt 2: Fotos – BÜ {{ $bu->bu_number }}</div>

        <div class="photos">
            @foreach(['photo_1_path', 'photo_2_path', 'photo_3_path', 'photo_4_path'] as $photoField)
                <div class="photo-box">
                    @if($bu->$photoField && file_exists(storage_path('app/public/'.$bu->$photoField)))
                        <img src="{{ storage_path('app/public/'.$bu->$photoField) }}" alt="Foto">
                    @else
                        <div class="photo-placeholder">
                            <div>📷</div>
                            <div>Kein Foto</div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════
         ABSCHNITT 3: Ermittlungsblatt (je nach BÜ-Typ)
    ════════════════════════════════════════════════════════════════════ --}}
    @php
        $buMeta    = $metaMap[$bu->id] ?? ['veKmh' => 50, 'sbRi' => null, 'sbGeri' => null];
        $buView    = match($bu->calculation_type) {
            'privatweg' => 'pdf.buv-ermittlung-privatweg',
            'fussweg'   => 'pdf.buv-ermittlung-fussweg',
            default     => 'pdf.buv-anlage-4-1',
        };
    @endphp
    <div class="page">
        <div class="section-title">Abschnitt 3: Sichtflächenermittlung – BÜ {{ $bu->bu_number }}</div>
        @include($buView, [
            'bu'       => $bu,
            'veKmh'    => $buMeta['veKmh'],
            'sbRi'     => $buMeta['sbRi'],
            'sbGeri'   => $buMeta['sbGeri'],
            'date'     => $date,
            'standalone' => false,
        ])
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════
         ABSCHNITT 4: Befundblatt
    ════════════════════════════════════════════════════════════════════ --}}
    <div class="page">
        <div class="section-title">Abschnitt 4: Befundblatt – BÜ {{ $bu->bu_number }}</div>

        <div class="data-grid">
            <div>
                <div class="field-label">Letzte Inspektion</div>
                <div class="field field-value">{{ $bu->last_inspection_date?->format('d.m.Y') ?? '–' }}</div>
            </div>
            <div>
                <div class="field-label">Prüfer</div>
                <div class="field field-value">{{ $bu->last_inspector ?? '–' }}</div>
            </div>
        </div>

        <div style="margin-top:2mm;">
            <div class="field-label">Befunde</div>
            <div class="field" style="min-height:30mm; padding:2mm;">{{ $bu->last_inspection_findings ?? '' }}</div>
        </div>
        <div style="margin-top:2mm;">
            <div class="field-label">Maßnahmen</div>
            <div class="field" style="min-height:20mm; padding:2mm;">{{ $bu->last_inspection_measures ?? '' }}</div>
        </div>

        @if($bu->logEntries->isNotEmpty())
            <div style="margin-top:4mm;">
                <p style="font-weight:bold; margin-bottom:1mm; font-size:9pt;">Betriebsjournal (letzte 10 Einträge)</p>
                <table>
                    <thead>
                        <tr>
                            <th>Art</th>
                            <th>Zeitpunkt</th>
                            <th>Beschreibung</th>
                            <th>Behoben</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($bu->logEntries->take(10) as $entry)
                            <tr>
                                <td>{{ $entry->label }}</td>
                                <td>{{ $entry->event_at?->format('d.m.Y H:i') ?? $entry->acceptance_date?->format('d.m.Y') ?? '–' }}</td>
                                <td>{{ mb_substr($entry->description ?? '', 0, 80) }}</td>
                                <td>{{ $entry->resolved_at?->format('d.m.Y') ?? '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════
         ABSCHNITT 5: Verkehrszählung (Anlage 14 Stil)
    ════════════════════════════════════════════════════════════════════ --}}
    <div class="page">
        <div class="section-title">Abschnitt 5: Verkehrszählung (Anlage 14) – BÜ {{ $bu->bu_number }}</div>
        @include('pdf.buv-anlage-14', ['bu' => $bu, 'date' => $date, 'standalone' => false])
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════
         ABSCHNITT 6: Lageplan
    ════════════════════════════════════════════════════════════════════ --}}
    <div class="page">
        <div class="section-title">Abschnitt 6: Lageplan – BÜ {{ $bu->bu_number }}</div>

        @if(isset($svgDataMap[$bu->id]) && !empty($svgDataMap[$bu->id]))
            <div style="margin-bottom:4mm;">
                <p style="font-size:8pt; color:#6b7280; margin-bottom:2mm;">Schematischer Lageplan (automatisch generiert)</p>
                @include('components.buvne-crossing-svg', ['data' => $svgDataMap[$bu->id]])
            </div>
        @endif

        @if($bu->site_plan_path && file_exists(storage_path('app/public/'.$bu->site_plan_path)))
            <div style="margin-top:4mm;">
                <p style="font-size:8pt; color:#6b7280; margin-bottom:2mm;">Lageplan (hochgeladen)</p>
                <img src="{{ storage_path('app/public/'.$bu->site_plan_path) }}"
                     style="max-width:100%; max-height:140mm; display:block; margin:0 auto;"
                     alt="Lageplan">
            </div>
        @elseif(!isset($svgDataMap[$bu->id]))
            <div style="border:1px dashed #d1d5db; height:80mm; display:flex; align-items:center; justify-content:center;">
                <p style="color:#9ca3af; font-size:8pt; text-align:center;">Kein Lageplan vorhanden</p>
            </div>
        @endif

        <div class="footer-info">
            BÜ-Pass | {{ $bu->display_name }} | Strecke {{ $bu->line?->code }} | km {{ number_format((float)$bu->km_position, 3, ',', '.') }} | Stand: {{ $date }}
            @if(isset($user) && $user) | Erstellt von: {{ $user->name }} @endif
        </div>
    </div>

@endforeach

</body>
</html>
