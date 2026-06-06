<?php

namespace App\Services;

use App\Models\InfLevelCrossing;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/**
 * BÜV NE PDF-Exportservice
 *
 * Exports:
 * - BÜ-Verzeichnis (A3 Querformat, alle BÜ einer/mehrerer Strecken)
 * - BÜ-Pass (A4 Hochformat, 6 Abschnitte je BÜ)
 * - Anlage 4-1 (Sichtflächenermittlungsbogen, Straße-Variante)
 * - Ermittlungsblatt (typenabhängig: Privatweg / Fußweg / Straße)
 * - Anlage 14 (Verkehrszählblatt)
 */
class InfBuVnePdfService
{
    /**
     * BÜ-Verzeichnis als PDF (A3 Querformat)
     */
    public function exportVerzeichnis(Collection $crossings): Response
    {
        $pdf = Pdf::loadView('pdf.buv-verzeichnis', [
            'crossings' => $crossings,
            'date' => now()->format('d.m.Y'),
        ])
            ->setPaper('a2', 'landscape')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isRemoteEnabled' => false,
                'dpi' => 150,
                'isHtml5ParserEnabled' => true,
            ]);

        $lineName = $crossings->isNotEmpty() ? ($crossings->first()->line?->name ?? 'Strecke') : 'Strecke';
        $filename = now()->format('Y-m-d').' '.$lineName.' BÜ Nachweis.pdf';

        return $pdf->download($filename);
    }

    /**
     * Ermittlungsblatt als PDF – routet je nach calculation_type zur richtigen Formvariante.
     * - privatweg  → buv-ermittlung-privatweg (§11 Abs.4 BÜV-NE)
     * - fussweg    → buv-ermittlung-fussweg (Fußweg mit Umlaufsperren)
     * - alles andere → buv-anlage-4-1 (Straße, offizielles Layout)
     */
    public function exportErmittlungsblatt(InfLevelCrossing $bu): Response
    {
        $bu->loadMissing(['line', 'sightMeasurements', 'sightResults']);

        $calcService = app(InfBuVneCalculationService::class);

        // VE aus VzG-Streckengeschwindigkeit, Fallback auf VEÜ oder 50
        $veKmh = null;
        if ($bu->line) {
            $veKmh = $calcService->getVzgSpeedAt($bu->line, (float) $bu->km_position);
        }
        $veKmh = $veKmh
            ?? max((int) ($bu->veue_ri_kmh ?? 0), (int) ($bu->veue_geri_kmh ?? 0))
            ?: 50;

        // sb berechnen
        $brakingTableM = (int) ($bu->braking_table_m ?? 700);
        $sbRi = $bu->veue_ri_kmh ? (int) round($calcService->calcSb((int) $veKmh, (int) $bu->veue_ri_kmh, $brakingTableM)) : null;
        $sbGeri = $bu->veue_geri_kmh ? (int) round($calcService->calcSb((int) $veKmh, (int) $bu->veue_geri_kmh, $brakingTableM)) : null;

        $calcType = $bu->calculation_type;
        $view = match ($calcType) {
            'privatweg' => 'pdf.buv-ermittlung-privatweg',
            'fussweg' => 'pdf.buv-ermittlung-fussweg',
            default => 'pdf.buv-anlage-4-1',
        };

        $html = view($view, [
            'bu' => $bu,
            'veKmh' => $veKmh,
            'sbRi' => $sbRi,
            'sbGeri' => $sbGeri,
            'date' => now()->format('d.m.Y'),
            'user' => auth()->user(),
        ])->render();
        $html = $this->injectPageMargins($html);

        $pdf = Pdf::loadHtml($html)
            ->setPaper('a4', 'portrait')
            ->setOptions(['defaultFont' => 'DejaVu Sans']);

        $km = 'km_'.number_format((float) $bu->km_position, 3, ',', '.');
        $name = $bu->designation ? '_'.preg_replace('/[\/\\\\:*?"<>|#% ]/', '-', $bu->designation) : '';
        $filename = now()->format('Y-m-d').'_'.$km.$name.'.pdf';

        return $pdf->download($filename);
    }

    /**
     * BÜ-Pass als PDF (A4 Hochformat, 6 Abschnitte)
     *
     * @param  InfLevelCrossing|Collection  $input  Einzelner BÜ oder Collection
     */
    public function exportPass(InfLevelCrossing|Collection $input): Response
    {
        if ($input instanceof InfLevelCrossing) {
            $crossings = collect([$input]);
        } else {
            $crossings = $input;
        }

        // Relationen vorladen
        $crossings->loadMissing([
            'line',
            'sightMeasurements',
            'sightResults',
            'signs',
            'trafficCounts',
            'logEntries',
        ]);

        $calcService = app(InfBuVneCalculationService::class);

        // SVG-Daten + VE + sb für jeden BÜ
        $svgDataMap = [];
        $metaMap = [];
        foreach ($crossings as $bu) {
            $svgDataMap[$bu->id] = $calcService->buildSvgData($bu);

            $veKmh = null;
            if ($bu->line) {
                $veKmh = $calcService->getVzgSpeedAt($bu->line, (float) $bu->km_position);
            }
            $veKmh = $veKmh
                ?? max((int) ($bu->veue_ri_kmh ?? 0), (int) ($bu->veue_geri_kmh ?? 0))
                ?: 50;

            $brakingTableM = (int) ($bu->braking_table_m ?? 700);
            $metaMap[$bu->id] = [
                'veKmh' => $veKmh,
                'sbRi' => $bu->veue_ri_kmh ? (int) round($calcService->calcSb((int) $veKmh, (int) $bu->veue_ri_kmh, $brakingTableM)) : null,
                'sbGeri' => $bu->veue_geri_kmh ? (int) round($calcService->calcSb((int) $veKmh, (int) $bu->veue_geri_kmh, $brakingTableM)) : null,
            ];
        }

        $html = view('pdf.buv-pass', [
            'crossings' => $crossings,
            'svgDataMap' => $svgDataMap,
            'metaMap' => $metaMap,
            'date' => now()->format('d.m.Y'),
            'user' => auth()->user(),
        ])->render();
        $html = $this->injectPageMargins($html);

        $pdf = Pdf::loadHtml($html)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isRemoteEnabled' => false,
                'dpi' => 150,
            ]);

        $filename = $crossings->count() === 1
            ? 'bue-pass-'.($crossings->first()->bu_number ?? $crossings->first()->id).'.pdf'
            : 'bue-paesse-'.now()->format('Ymd').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Anlage 4-1 (Sichtflächenermittlungsbogen) als PDF für einen BÜ
     */
    public function exportAnlage41(InfLevelCrossing $bu): Response
    {
        $bu->loadMissing(['line', 'sightMeasurements', 'sightResults']);

        $pdf = Pdf::loadView('pdf.buv-anlage-4-1', [
            'bu' => $bu,
            'date' => now()->format('d.m.Y'),
        ])
            ->setPaper('a4', 'portrait')
            ->setOptions(['defaultFont' => 'DejaVu Sans']);

        return $pdf->download('anlage-4-1-bue-'.($bu->bu_number ?? $bu->id).'.pdf');
    }

    /**
     * Anlage 14 (Verkehrszählblatt) als PDF für einen BÜ
     */
    public function exportAnlage14(InfLevelCrossing $bu): Response
    {
        $bu->loadMissing(['line', 'trafficCounts']);

        $pdf = Pdf::loadView('pdf.buv-anlage-14', [
            'bu' => $bu,
            'date' => now()->format('d.m.Y'),
        ])
            ->setPaper('a4', 'portrait')
            ->setOptions(['defaultFont' => 'DejaVu Sans']);

        return $pdf->download('anlage-14-bue-'.($bu->bu_number ?? $bu->id).'.pdf');
    }

    /**
     * Seitenrand via body-padding (DomPDF unterstützt @page nicht zuverlässig,
     * body padding funktioniert wie im buv-verzeichnis.blade.php).
     */
    private function injectPageMargins(string $html): string
    {
        $css = '<style>body { padding: 15mm 15mm 18mm 15mm !important; }</style>';
        if (str_contains($html, '</head>')) {
            return str_replace('</head>', $css.'</head>', $html);
        }

        return $css.$html;
    }
}
