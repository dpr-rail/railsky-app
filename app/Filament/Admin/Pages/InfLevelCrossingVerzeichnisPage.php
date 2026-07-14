<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfLevelCrossing;
use App\Models\InfLevelCrossingSign;
use App\Models\InfLine;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class InfLevelCrossingVerzeichnisPage extends Page
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_level_crossing';

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?int $navigationSort = 51;

    protected string $view = 'filament.admin.pages.inf-level-crossing-verzeichnis';

    // Use full page width – the table is very wide (48 columns)
    public function getMaxContentWidth(): \Filament\Support\Enums\Width|string|null
    {
        return \Filament\Support\Enums\Width::Full;
    }

    // ─── Filters ──────────────────────────────────────────────────────────

    public ?string $selectedRoadType = null;

    public ?string $selectedSecurity = null;

    // ─── Navigation ───────────────────────────────────────────────────────

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.level_crossing.verzeichnis.navigation_label');
    }

    public function getTitle(): string
    {
        return __('railsky.infrastructure.level_crossing.verzeichnis.navigation_label');
    }

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return 'heroicon-o-table-cells';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.infrastructure');
    }

    // ─── Data ─────────────────────────────────────────────────────────────

    public function getLines(): Collection
    {
        return InfLine::active()->orderBy('name')->get();
    }

    public function getCrossings(): Collection
    {
        $service = app(InfLineAccessService::class);
        $activeLine = $service->getActiveLine();

        $query = InfLevelCrossing::with(['line', 'element', 'sightMeasurements', 'sightResults', 'signs'])
            ->where('is_active', true);

        if ($activeLine) {
            $query->where('inf_line_id', $activeLine->id);
        } else {
            $query->whereIn('inf_line_id', $service->getAccessibleLines()->pluck('id'));
        }

        if ($this->selectedRoadType) {
            $query->where('road_type', $this->selectedRoadType);
        }
        if ($this->selectedSecurity) {
            $query->where('technical_security', $this->selectedSecurity);
        }

        return $query->orderBy('km_position')->get();
    }

    // ─── Actions ──────────────────────────────────────────────────────────

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_pdf')
                ->label(t('railsky.infrastructure.level_crossing.verzeichnis.export_pdf'))
                ->icon('heroicon-o-document-text')
                ->color('primary')
                ->url(route('buvne.verzeichnis.pdf'))
                ->openUrlInNewTab(),

            Action::make('export_excel')
                ->label(t('railsky.infrastructure.level_crossing.verzeichnis.export_excel'))
                ->icon('heroicon-o-table-cells')
                ->color('success')
                ->action(function () {
                    $crossings = $this->getCrossings();

                    return $this->exportExcel($crossings);
                }),

            Action::make('renumber')
                ->label('Neu nummerieren')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('BÜ-Nummern neu vergeben')
                ->modalDescription('Alle BÜ der aktuellen Strecke(n) werden nach Kilometrierung aufsteigend mit 1, 2, 3, ... nummeriert.')
                ->action(function () {
                    $service = app(\App\Services\InfLineAccessService::class);
                    $activeLine = $service->getActiveLine();
                    $lineIds = $activeLine
                        ? [$activeLine->id]
                        : $service->getAccessibleLines()->pluck('id')->all();

                    foreach ($lineIds as $lineId) {
                        \App\Models\InfLevelCrossing::renumberForLine($lineId);
                    }

                    \Filament\Notifications\Notification::make()
                        ->success()
                        ->title(__('railsky.infrastructure.level_crossing.verzeichnis.numbers_updated'))
                        ->send();
                }),
        ];
    }

    // ─── Nachweisung column constants ─────────────────────────────────────

    /** la values for the 5 sight sub-columns per quadrant */
    const LA_VALUES = [4.0, 6.0, 16.0, 22.0, 41.0];

    /** Quadrants in display order */
    const QUADRANTS = ['I', 'II', 'III', 'IV'];

    /**
     * Builds the ordered data row for a single BÜ (55 physical columns).
     *
     * Column layout:
     *  1–6   : BÜ-Nr., Art, Privatweg, Bezeichnung, km, Sicherung
     *  7–16  : 6a–6j (Signalabstände Ri/Geri)
     *  17–18 : Sperrstrecke ldb/rdb
     *  19–38 : Sicht Q-I…Q-IV × la 4,6,16,22,41
     *  39    : Unübersichtlichkeit
     *  40    : Kfz-Kennzahl
     *  41–42 : Bild 201 r.d.B./l.d.B.
     *  43–44 : Bild 150/151 r.d.B./l.d.B.
     *  45–46 : Bild 276 r.d.B./l.d.B.
     *  47–48 : Bild 274 r.d.B./l.d.B.
     *  49–50 : Sonstige r.d.B./l.d.B.
     *  51    : Warnbaken einstr. 75m
     *  52    : Warnbaken zweistr. 125m
     *  53    : Warnbaken dreistr. 175m
     *  54    : Bemerkungen
     *  55    : BÜ-Nr. (Wiederholung)
     */
    private function buildDataRow(InfLevelCrossing $bu): array
    {
        $ri = $bu->getSightResultByDirection('ri');
        $geri = $bu->getSightResultByDirection('geri');
        $row = [];

        $row[] = $bu->bu_number ?? '';
        $row[] = $bu->road_type ? str_replace(['wirtschaftsweg_', '_'], [' ', ' '], $bu->road_type) : '';
        $row[] = $bu->is_private_way ? 'ja' : '';
        $row[] = $bu->designation ?? '';
        $row[] = number_format((float) $bu->km_position, 3, ',', '.');
        $row[] = $bu->technical_security ? strtoupper($bu->technical_security) : '';

        $row[] = $ri?->lf6_current_km !== null ? number_format((float) $ri->lf6_current_km, 3, ',', '.') : '';
        $row[] = $ri?->lf7_current_km !== null ? number_format((float) $ri->lf7_current_km, 3, ',', '.') : '';
        $row[] = $ri?->bue4_near_current_km !== null ? number_format((float) $ri->bue4_near_current_km, 3, ',', '.') : '';
        $row[] = $ri?->bue4_far_current_km !== null ? number_format((float) $ri->bue4_far_current_km, 3, ',', '.') : '';
        $row[] = ($ri?->veue_current_kmh ?? $bu->veue_ri_kmh) ?? '';
        $row[] = ($geri?->veue_current_kmh ?? $bu->veue_geri_kmh) ?? '';
        $row[] = $geri?->bue4_near_current_km !== null ? number_format((float) $geri->bue4_near_current_km, 3, ',', '.') : '';
        $row[] = $geri?->bue4_far_current_km !== null ? number_format((float) $geri->bue4_far_current_km, 3, ',', '.') : '';
        $row[] = $geri?->lf7_current_km !== null ? number_format((float) $geri->lf7_current_km, 3, ',', '.') : '';
        $row[] = $geri?->lf6_current_km !== null ? number_format((float) $geri->lf6_current_km, 3, ',', '.') : '';

        $row[] = $bu->blocking_distance_ldb_m !== null ? number_format((float) $bu->blocking_distance_ldb_m, 0) : '';
        $row[] = $bu->blocking_distance_rdb_m !== null ? number_format((float) $bu->blocking_distance_rdb_m, 0) : '';

        foreach (self::QUADRANTS as $q) {
            foreach (self::LA_VALUES as $la) {
                $row[] = $bu->getSightCellValue($q, $la);
            }
        }

        $row[] = $bu->visibility_reason ?? '';
        $row[] = $bu->vehicle_traffic_k !== null ? number_format((float) $bu->vehicle_traffic_k, 0) : '';

        $s201 = $bu->getSignByType(InfLevelCrossingSign::TYPE_BILD_201);
        $s150 = $bu->getSignByType(InfLevelCrossingSign::TYPE_BILD_150);
        $s151 = $bu->getSignByType(InfLevelCrossingSign::TYPE_BILD_151);
        $s276 = $bu->getSignByType(InfLevelCrossingSign::TYPE_BILD_276);
        $s274 = $bu->getSignByType(InfLevelCrossingSign::TYPE_BILD_274);
        $sSonst = $bu->getSignByType(InfLevelCrossingSign::TYPE_SONSTIGE);
        $wb1 = $bu->getSignByType(InfLevelCrossingSign::TYPE_WARNBAKE_1);
        $wb2 = $bu->getSignByType(InfLevelCrossingSign::TYPE_WARNBAKE_2);
        $wb3 = $bu->getSignByType(InfLevelCrossingSign::TYPE_WARNBAKE_3);

        $row[] = $s201 ? ($s201->count_rdb ?? 0) : '';
        $row[] = $s201 ? ($s201->count_ldb ?? 0) : '';

        $s150rdb = ($s150 ? ($s150->count_rdb ?? 0) : 0) + ($s151 ? ($s151->count_rdb ?? 0) : 0);
        $s150ldb = ($s150 ? ($s150->count_ldb ?? 0) : 0) + ($s151 ? ($s151->count_ldb ?? 0) : 0);
        $row[] = $s150rdb > 0 ? $s150rdb : '';
        $row[] = $s150ldb > 0 ? $s150ldb : '';

        $row[] = $s276 ? ($s276->count_rdb ?? 0) : '';
        $row[] = $s276 ? ($s276->count_ldb ?? 0) : '';

        $srAny = $bu->getSightResultByDirection('ri') ?? $bu->getSightResultByDirection('geri');
        $row[] = $srAny?->road_speed_rdb_kmh ? ($srAny->road_speed_rdb_kmh.' km/h') : '';
        $row[] = $srAny?->road_speed_ldb_kmh ? ($srAny->road_speed_ldb_kmh.' km/h') : '';

        $row[] = $sSonst ? ($sSonst->count_rdb ?? 0) : '';
        $row[] = $sSonst ? ($sSonst->count_ldb ?? 0) : '';

        $row[] = $wb1 ? (($wb1->count_rdb ?? 0) + ($wb1->count_ldb ?? 0)) : '';
        $row[] = $wb2 ? (($wb2->count_rdb ?? 0) + ($wb2->count_ldb ?? 0)) : '';
        $row[] = $wb3 ? (($wb3->count_rdb ?? 0) + ($wb3->count_ldb ?? 0)) : '';

        $row[] = $bu->remarks ?? '';
        $row[] = $bu->bu_number ?? '';

        return $row; // 55 values
    }

    // ─── Excel export ─────────────────────────────────────────────────────

    public function exportExcel(Collection $crossings): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $lineName = $crossings->isNotEmpty() ? ($crossings->first()->line?->name ?? 'Strecke') : 'Strecke';
        $filename = now()->format('Y-m-d').' '.$lineName.' BÜ Nachweis.xlsx';

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('BÜ-Nachweisung');

        // 55 physical columns (A–BC)
        $totalCols = 55;
        $lastColLetter = Coordinate::stringFromColumnIndex($totalCols); // BC

        // ── Helper styles ──────────────────────────────────────────────────
        $styleTitle = [
            'font' => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ];
        $styleNum = [
            'font' => ['bold' => true, 'size' => 7, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF374151']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF6B7280']]],
        ];
        $styleGrp = [
            'font' => ['bold' => true, 'size' => 8, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF3B82F6']]],
        ];
        $styleDark = [
            'font' => ['bold' => true, 'size' => 8, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E40AF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF3B82F6']]],
        ];
        $styleSub = [
            'font' => ['bold' => true, 'size' => 7, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1D4ED8']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF93C5FD']]],
        ];
        $styleLa = [
            'font' => ['bold' => true, 'size' => 7, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF3B82F6']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFBFDBFE']]],
        ];

        // ── Row 1: Title ───────────────────────────────────────────────────
        $lineInfo = $crossings->isNotEmpty() ? ($crossings->first()->line?->name ?? '–') : '–';
        $sheet->setCellValue('A1',
            'BÜ-Nachweisung (BÜV NE / Ril 815) | Strecke: '.$lineInfo.' | Stand: '.now()->format('d.m.Y')
        );
        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->getStyle('A1')->applyFromArray($styleTitle);
        $sheet->getRowDimension(1)->setRowHeight(18);

        // ── Row 2: Column numbers ──────────────────────────────────────────
        // Single cells for 1–8a and 9–28; merged cells (colspan=2) for 31–35; colspan=3 for 36
        $numMap = [
            1 => '1', 2 => '2', 3 => '3', 4 => '3b', 5 => '4', 6 => '5',
            7 => '6a', 8 => '6b', 9 => '6c', 10 => '6d', 11 => '6e',
            12 => '6f', 13 => '6g', 14 => '6h', 15 => '6i', 16 => '6j',
            17 => '7', 18 => '8a',
        ];
        for ($n = 9, $ci = 19; $n <= 28; $n++, $ci++) {
            $numMap[$ci] = (string) $n;
        }
        $numMap[39] = '29';
        $numMap[40] = '30';
        foreach ($numMap as $ci => $lbl) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($ci).'2', $lbl);
        }
        // Merged number cells: 31(41-42), 32(43-44), 33(45-46), 34(47-48), 35(49-50), 36(51-53)
        foreach ([41 => '31', 43 => '32', 45 => '33', 47 => '34', 49 => '35'] as $ci => $lbl) {
            $a = Coordinate::stringFromColumnIndex($ci);
            $b = Coordinate::stringFromColumnIndex($ci + 1);
            $sheet->setCellValue("{$a}2", $lbl);
            $sheet->mergeCells("{$a}2:{$b}2");
        }
        $sheet->setCellValue(Coordinate::stringFromColumnIndex(51).'2', '36');
        $sheet->mergeCells(Coordinate::stringFromColumnIndex(51).'2:'.Coordinate::stringFromColumnIndex(53).'2');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex(54).'2', '37');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex(55).'2', '38');
        $sheet->getStyle("A2:{$lastColLetter}2")->applyFromArray($styleNum);
        $sheet->getRowDimension(2)->setRowHeight(12);

        // ── Rows 3–7: Multi-level header ───────────────────────────────────
        // Simple columns (1–6, 17–18, 39–40, 54–55): span rows 3–7 (rowspan=5)
        $simple = [
            1 => "BÜ-\nNr.",        2 => "Art des\nWeges",
            3 => 'Priv.',            4 => "Bezeich-\nnung",
            5 => "Lage\nkm",        6 => "Siche-\nrung",
            17 => "Sperr.\nl.d.B.\n[m]", 18 => "Sperr.\nr.d.B.\n[m]",
            39 => "Unüber-\nsichtl.", 40 => "Kfz-\nKennzahl",
            54 => 'Bemerk.',          55 => "BÜ-\nNr.",
        ];
        foreach ($simple as $ci => $lbl) {
            $col = Coordinate::stringFromColumnIndex($ci);
            $sheet->setCellValue("{$col}3", $lbl);
            $sheet->mergeCells("{$col}3:{$col}7");
            $sheet->getStyle("{$col}3")->applyFromArray($styleGrp);
        }

        // Signal group headers (row 3 only, span 5 cols each)
        $sheet->setCellValue('G3', 'Signalabstände Ri');
        $sheet->mergeCells('G3:K3');
        $sheet->getStyle('G3:K3')->applyFromArray($styleDark);

        $sheet->setCellValue('L3', 'Signalabstände Geri');
        $sheet->mergeCells('L3:P3');
        $sheet->getStyle('L3:P3')->applyFromArray($styleDark);

        // Signal sub-labels (row 4, span rows 4–7)
        $sigSubs = [7 => "Lf6 Ri\n[km]", 8 => "Lf7 Ri\n[km]", 9 => "Bü4\n[km]", 10 => "Bü4\n[km]",
            11 => "VEÜ Ri\n[km/h]", 12 => "VEÜ Geri\n[km/h]", 13 => "Bü4\n[km]", 14 => "Bü4\n[km]",
            15 => "Lf7 Geri\n[km]", 16 => "Lf6 Geri\n[km]"];
        foreach ($sigSubs as $ci => $lbl) {
            $col = Coordinate::stringFromColumnIndex($ci);
            $sheet->setCellValue("{$col}4", $lbl);
            $sheet->mergeCells("{$col}4:{$col}7");
            $sheet->getStyle("{$col}4")->applyFromArray($styleSub);
        }

        // Sight: row 3 = "Sichtverhältnisse in Richtung/Gegenrichtung"
        $sRI = Coordinate::stringFromColumnIndex(19); // S
        $sRE = Coordinate::stringFromColumnIndex(28); // AB
        $sGI = Coordinate::stringFromColumnIndex(29); // AC
        $sGE = Coordinate::stringFromColumnIndex(38); // AL
        $sheet->setCellValue("{$sRI}3", 'Sichtverhältnisse in Richtung');
        $sheet->mergeCells("{$sRI}3:{$sRE}3");
        $sheet->getStyle("{$sRI}3:{$sRE}3")->applyFromArray($styleGrp);
        $sheet->setCellValue("{$sGI}3", 'Sichtverhältnisse in Gegenrichtung');
        $sheet->mergeCells("{$sGI}3:{$sGE}3");
        $sheet->getStyle("{$sGI}3:{$sGE}3")->applyFromArray($styleGrp);

        // Sight: row 4 = quadrant headers (rechts/I…links/IV)
        $qHeaders = [19 => 'rechts / I', 24 => 'links / II', 29 => 'rechts / III', 34 => 'links / IV'];
        foreach ($qHeaders as $startCI => $lbl) {
            $a = Coordinate::stringFromColumnIndex($startCI);
            $b = Coordinate::stringFromColumnIndex($startCI + 4);
            $sheet->setCellValue("{$a}4", $lbl);
            $sheet->mergeCells("{$a}4:{$b}4");
            $sheet->getStyle("{$a}4:{$b}4")->applyFromArray($styleSub);
        }

        // Sight: row 5 = "bei einem Abstand vom Andreaskreuz in Meter"
        $sheet->setCellValue("{$sRI}5", 'bei einem Abstand vom Andreaskreuz in Meter');
        $sheet->mergeCells("{$sRI}5:{$sRE}5");
        $sheet->getStyle("{$sRI}5:{$sRE}5")->applyFromArray($styleSub);
        $sheet->setCellValue("{$sGI}5", 'bei einem Abstand vom Andreaskreuz in Meter');
        $sheet->mergeCells("{$sGI}5:{$sGE}5");
        $sheet->getStyle("{$sGI}5:{$sGE}5")->applyFromArray($styleSub);

        // Sight: row 6 = la values
        $laLabels = [4, 6, 16, 22, 41];
        for ($qi = 0; $qi < 4; $qi++) {
            foreach ($laLabels as $k => $la) {
                $col = Coordinate::stringFromColumnIndex(19 + $qi * 5 + $k);
                $sheet->setCellValue("{$col}6", (string) $la);
                $sheet->getStyle("{$col}6")->applyFromArray($styleLa);
            }
        }

        // Sight: row 7 = "Soll-/Istsicht auf die Strecke in m"
        $sheet->setCellValue("{$sRI}7", 'Soll-/Istsicht auf die Strecke in m');
        $sheet->mergeCells("{$sRI}7:{$sRE}7");
        $sheet->getStyle("{$sRI}7:{$sRE}7")->applyFromArray($styleSub);
        $sheet->setCellValue("{$sGI}7", 'Soll-/Istsicht auf die Strecke in m');
        $sheet->mergeCells("{$sGI}7:{$sGE}7");
        $sheet->getStyle("{$sGI}7:{$sGE}7")->applyFromArray($styleSub);

        // Sign group headers (rows 3–6, each colspan=2) + sub-labels in row 7
        $signGroups = [
            41 => 'Bild 201 StVO',    43 => 'Bild 150/151 StVO',
            45 => 'Bild 276 StVO',    47 => 'Bild 274 StVO',
            49 => 'Sonstige StVO',
        ];
        foreach ($signGroups as $ci => $lbl) {
            $a = Coordinate::stringFromColumnIndex($ci);
            $b = Coordinate::stringFromColumnIndex($ci + 1);
            $sheet->setCellValue("{$a}3", $lbl);
            $sheet->mergeCells("{$a}3:{$b}6");
            $sheet->getStyle("{$a}3:{$b}6")->applyFromArray($styleGrp);
            // row 7 sub-labels
            $sheet->setCellValue("{$a}7", 'r.d.B.');
            $sheet->setCellValue("{$b}7", 'l.d.B.');
            $sheet->getStyle("{$a}7:{$b}7")->applyFromArray($styleSub);
        }

        // Warnbaken group header (rows 3–6, colspan=3) + sub-labels in row 7
        $wbA = Coordinate::stringFromColumnIndex(51);
        $wbB = Coordinate::stringFromColumnIndex(52);
        $wbC = Coordinate::stringFromColumnIndex(53);
        $sheet->setCellValue("{$wbA}3", 'Warnbaken');
        $sheet->mergeCells("{$wbA}3:{$wbC}6");
        $sheet->getStyle("{$wbA}3:{$wbC}6")->applyFromArray($styleGrp);
        $sheet->setCellValue("{$wbA}7", "einstr.\n75m");
        $sheet->setCellValue("{$wbB}7", "zweistr.\n125m");
        $sheet->setCellValue("{$wbC}7", "dreistr.\n175m");
        $sheet->getStyle("{$wbA}7:{$wbC}7")->applyFromArray($styleSub);

        $sheet->getRowDimension(3)->setRowHeight(18);
        $sheet->getRowDimension(4)->setRowHeight(14);
        $sheet->getRowDimension(5)->setRowHeight(14);
        $sheet->getRowDimension(6)->setRowHeight(12);
        $sheet->getRowDimension(7)->setRowHeight(18);

        // ── Row 8+: Data ──────────────────────────────────────────────────
        $sightColors = ['green' => 'FFD1FAE5', 'yellow' => 'FFFEF9C3', 'red' => 'FFFEE2E2'];
        $sightFontColors = ['green' => 'FF166534', 'yellow' => 'FF854D0E', 'red' => 'FF991B1B'];

        $dataRow = 8;
        foreach ($crossings as $bu) {
            $values = $this->buildDataRow($bu);
            foreach ($values as $ci0 => $value) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($ci0 + 1).$dataRow, $value);
            }

            if ($dataRow % 2 === 0) {
                $sheet->getStyle("A{$dataRow}:{$lastColLetter}{$dataRow}")
                    ->getFill()->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFF8FAFC');
            }

            foreach (self::QUADRANTS as $qi => $q) {
                foreach (self::LA_VALUES as $li => $la) {
                    $col = Coordinate::stringFromColumnIndex(19 + $qi * 5 + $li);
                    $status = $bu->getSightCellStatus($q, $la);
                    if (isset($sightColors[$status])) {
                        $sheet->getStyle("{$col}{$dataRow}")->applyFromArray([
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $sightColors[$status]]],
                            'font' => ['bold' => true, 'color' => ['argb' => $sightFontColors[$status]]],
                            'alignment' => ['wrapText' => true, 'horizontal' => Alignment::HORIZONTAL_CENTER],
                        ]);
                    }
                }
            }

            $sheet->getStyle("A{$dataRow}:{$lastColLetter}{$dataRow}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE5E7EB']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $dataRow++;
        }

        // ── Column widths ─────────────────────────────────────────────────
        $widths = [
            1 => 8, 2 => 14, 3 => 6, 4 => 14, 5 => 9, 6 => 8,
            7 => 9, 8 => 9, 9 => 9, 10 => 9, 11 => 7, 12 => 7, 13 => 9, 14 => 9, 15 => 9, 16 => 9,
            17 => 7, 18 => 7,
        ];
        for ($ci = 19; $ci <= 38; $ci++) {
            $widths[$ci] = 7;
        }
        $widths[39] = 18;
        $widths[40] = 7;
        for ($ci = 41; $ci <= 50; $ci++) {
            $widths[$ci] = 6;
        }
        $widths[51] = 8;
        $widths[52] = 9;
        $widths[53] = 9;
        $widths[54] = 18;
        $widths[55] = 8;
        foreach ($widths as $ci => $w) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($ci))->setWidth($w);
        }

        // Center all; left-align text columns
        $sheet->getStyle("A8:{$lastColLetter}".($dataRow - 1))
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        foreach ([2, 4, 39, 54] as $ci) {
            $col = Coordinate::stringFromColumnIndex($ci);
            $sheet->getStyle("{$col}8:{$col}".($dataRow - 1))
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        }

        $sheet->freezePane('B8');

        // ── Stream download ───────────────────────────────────────────────
        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    // ─── Road type / security options (for filter dropdowns) ─────────────

    public function getRoadTypeOptions(): array
    {
        return \App\Filament\Admin\Resources\InfLevelCrossingResource::roadTypeOptions();
    }

    public function getSecurityOptions(): array
    {
        return \App\Filament\Admin\Resources\InfLevelCrossingResource::technicalSecurityOptions();
    }

    // ─── Sight status color helpers ───────────────────────────────────────

    public function getSightStatusBgClass(string $status): string
    {
        return match ($status) {
            'green' => 'bg-green-50 text-green-800',
            'yellow' => 'bg-yellow-50 text-yellow-800',
            'red' => 'bg-red-50 text-red-800',
            default => 'text-gray-400',
        };
    }
}
