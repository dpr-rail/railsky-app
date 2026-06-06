<?php

namespace App\Http\Controllers;

use App\Models\InfLevelCrossing;
use App\Services\InfBuVneRouteOptimizationService;
use App\Services\InfLineAccessService;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * PDF-Download für BÜ-Streckenoptimierung nach BÜV NE Anlage 6
 *
 * Module: Infrastructure | Feature: inf_level_crossing
 */
class InfBuVneOptimizationPdfController extends Controller
{
    public function download(InfBuVneRouteOptimizationService $service, InfLineAccessService $lineService)
    {
        $lineId = request()->integer('line_id');
        $radiusM = max(200, min(5000, request()->integer('radius', 1000)));

        $activeLine = $lineService->getActiveLine();

        if (! $activeLine || $activeLine->id !== $lineId) {
            abort(403, 'Keine aktive Strecke oder falsche Strecke.');
        }

        $crossings = InfLevelCrossing::with(['sightResults', 'element'])
            ->where('inf_line_id', $lineId)
            ->where('is_active', true)
            ->orderBy('km_position')
            ->get();

        $result = $service->analyzeRoute($crossings, $radiusM);

        $pdf = Pdf::loadView('pdf.buvne-route-optimization', [
            'line' => $activeLine,
            'result' => $result,
            'radiusM' => $radiusM,
            'date' => now()->format('d.m.Y'),
        ])
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isRemoteEnabled' => false,
                'dpi' => 150,
                'isHtml5ParserEnabled' => true,
            ]);

        $filename = now()->format('Y-m-d').' '.$activeLine->name.' BÜ Streckenoptimierung.pdf';

        return $pdf->download($filename);
    }
}
