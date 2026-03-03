<?php

namespace App\Services;

use App\Models\InfElement;
use App\Models\InfLine;
use App\Models\InfSpeedRestriction;
use Barryvdh\DomPDF\Facade\Pdf;

class SpeedRestrictionPdfService
{
    /**
     * Generate a PDF document for all active speed restrictions on a line.
     */
    public function generateForLine(InfLine $line): \Barryvdh\DomPDF\PDF
    {
        $restrictions = InfSpeedRestriction::where('line_id', $line->id)
            ->where('status', InfSpeedRestriction::STATUS_ACTIVE)
            ->currentlyValid()
            ->with(['element', 'icon', 'createdBy', 'approvedBy'])
            ->get();

        // Get first and last operational points for direction labels
        // Query all operational points on this line, including external references
        $operationalPoints = InfElement::where('line_id', $line->id)
            ->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))
            ->whereNotNull('name')
            ->where('name', '!=', '')
            ->orderBy('km_from')
            ->get();

        $firstOp = $operationalPoints->first();
        $lastOp = $operationalPoints->last();

        // Fallback to line's configured start/end points, then to translations
        $firstOpName = $firstOp?->name
            ?? $line->beginsInOperationalPoint?->name
            ?? __('railsky.infrastructure.speed_restrictions.pdf.start');
        $lastOpName = $lastOp?->name
            ?? $line->endsInOperationalPoint?->name
            ?? __('railsky.infrastructure.speed_restrictions.pdf.end');

        // Split by direction - ascending keeps km_from/km_to as is
        $ascending = $restrictions->filter(function ($r) {
            return in_array($r->direction, [
                InfSpeedRestriction::DIRECTION_ASCENDING,
                InfSpeedRestriction::DIRECTION_BOTH,
            ]);
        })->sortBy('km_from')->values();

        // Descending: swap km_from/km_to for "both" direction entries
        $descending = $restrictions->filter(function ($r) {
            return in_array($r->direction, [
                InfSpeedRestriction::DIRECTION_DESCENDING,
                InfSpeedRestriction::DIRECTION_BOTH,
            ]);
        })->map(function ($r) {
            // Clone for descending to avoid modifying the original
            $clone = clone $r;
            if ($r->direction === InfSpeedRestriction::DIRECTION_BOTH) {
                // Swap km_from and km_to for display
                $clone->display_km_from = $r->km_to;
                $clone->display_km_to = $r->km_from;
            } else {
                $clone->display_km_from = $r->km_from;
                $clone->display_km_to = $r->km_to;
            }

            return $clone;
        })->sortByDesc('display_km_from')->values();

        // Operational point entries: grouped by operational point, sorted by operational point km
        $operationalPointEntries = $restrictions->filter(function ($r) {
            return $r->direction === InfSpeedRestriction::DIRECTION_OPERATIONAL_POINT;
        })->sortBy(fn ($r) => $r->element?->km_from ?? 0)->values();

        $data = [
            'line' => $line,
            'ascending' => $ascending,
            'descending' => $descending,
            'operationalPointEntries' => $operationalPointEntries,
            'generatedAt' => now(),
            'totalCount' => $restrictions->count(),
            'ascendingLabel' => $firstOpName.' - '.$lastOpName,
            'descendingLabel' => $lastOpName.' - '.$firstOpName,
        ];

        $pdf = Pdf::loadView('pdf.speed-restrictions', $data);

        $pdf->setPaper('A4', 'portrait');
        $pdf->setOption('isRemoteEnabled', true);
        $pdf->setOption('defaultFont', 'DejaVu Sans');

        return $pdf;
    }

    /**
     * Generate filename for the PDF.
     */
    public function generateFilename(InfLine $line): string
    {
        return sprintf(
            'La_%s_%s.pdf',
            $line->code,
            now()->format('Y-m-d_H-i')
        );
    }

    /**
     * Format validity period for display.
     */
    public static function formatValidity(?string $from, ?string $to): string
    {
        if (! $from && ! $to) {
            return '-';
        }

        $fromDate = $from ? \Carbon\Carbon::parse($from) : null;
        $toDate = $to ? \Carbon\Carbon::parse($to) : null;

        $parts = [];

        if ($fromDate) {
            $parts[] = __('railsky.labels.from').': '.self::formatDateTime($fromDate);
        }

        if ($toDate) {
            $parts[] = __('railsky.labels.to').': '.self::formatDateTime($toDate);
        }

        return implode(' | ', $parts);
    }

    /**
     * Format a datetime, showing time only if not midnight.
     */
    public static function formatDateTime(\Carbon\Carbon $dt): string
    {
        // If time is 00:00 (midnight), show only date
        if ($dt->format('H:i') === '00:00') {
            return $dt->format('d.m.Y');
        }

        return $dt->format('d.m.Y H:i');
    }
}
