<?php

namespace App\Services;

use App\Models\InfLine;
use App\Models\InfLineSection;
use App\Models\InfSpeedRestriction;
use App\Models\InfTrainPath;
use App\Models\InfTrainPathOrder;
use App\Models\InfTrainPathStop;
use App\Models\ZlbStationConfig;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/**
 * Generates Buchfahrplan (driver's timetable) PDF for one or more train paths.
 *
 * Column structure (VzG base + Buchfahrplan additions):
 * km | Betriebsstelle | VzG-Geschwindigkeit | Gleis | Vor Trapeztafel |
 * Ankunft | Abfahrt | Halt | Kreuzung mit Zug | Überholt Zug |
 * Wird überholt von Zug | ZLM durch | Bemerkung
 * — plus one optional trailing column, present only when an add-on package
 * sets $stopColumnResolver/$stopColumnHeader (see docs/extension-points.md).
 *
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfBuchfahrplanPdfService
{
    /**
     * Optional per-stop text column, set by an optional, separately-licensed
     * add-on package's service provider — never set in core. Column is
     * omitted entirely from the PDF unless both are set. See
     * docs/extension-points.md.
     */
    public static ?\Closure $stopColumnResolver = null;

    /** Header label (may contain HTML, e.g. <br>) for $stopColumnResolver's column. */
    public static ?string $stopColumnHeader = null;

    public function __construct(private SpeedChartPdfService $speedChartService) {}

    /**
     * Generate Buchfahrplan PDF for a single train path.
     */
    public function generate(InfTrainPath $trainPath, ?string $dateFilter = null): Response
    {
        $trainPath->load([
            'stops' => fn ($q) => $q->orderBy('sort_order'),
            'stops.element',
            'stops.stopType',
            'stops.zuglaufmeldungType',
            'line',
            'railwayOperator',
            'operatingDays',
        ]);

        $rows = $this->buildRows($trainPath, $dateFilter);
        $operatingDates = $this->filterOperatingDates($trainPath->operatingDays, $dateFilter);

        $pdf = Pdf::loadView('pdf.buchfahrplan', [
            'trainPath' => $trainPath,
            'rows' => $rows,
            'operatingDates' => $operatingDates,
            'hasStopColumn' => static::$stopColumnResolver !== null,
            'stopColumnHeader' => static::$stopColumnHeader,
        ])
            ->setPaper('a3', 'portrait')
            ->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => false]);

        $datePart = $dateFilter ? '_'.str_replace('-', '', $dateFilter) : '';
        $filename = "Buchfahrplan_{$trainPath->train_number}{$datePart}.pdf";

        return $pdf->download($filename);
    }

    /**
     * Generate a combined Buchfahrplan PDF (one train per page).
     *
     * @param  int[]|string[]  $trainPathIds
     * @param  string|null  $dateFilter  ISO date (Y-m-d); when set only that
     *                                   operating day is shown in each header
     *                                   and trains not running on that date are skipped.
     * @param  bool  $includeOverview  Prepend an overview page with all
     *                                 operating days and their trains.
     * @param  array|null  $diagramData  When set, a Bildfahrplan is prepended as
     *                                   the first page. Pass the result of
     *                                   InfBildfahrplanPdfService::getDiagramData().
     * @param  bool  $includeFdlTable  Insert a chronological, cross-train
     *                                 Fahrdienstleiter (dispatcher) page — see
     *                                 buildFahrdienstleiterEvents().
     */
    public function generateCombined(array $trainPathIds, ?string $dateFilter = null, bool $includeOverview = false, ?array $diagramData = null, bool $includeFdlTable = false): Response
    {
        $paths = InfTrainPath::whereIn('id', $trainPathIds)
            ->with([
                'stops' => fn ($q) => $q->orderBy('sort_order'),
                'stops.element',
                'stops.stopType',
                'stops.zuglaufmeldungType',
                'line',
                'railwayOperator',
                'operatingDays',
                'order.railwayOperator',
            ])
            ->orderBy('train_number')
            ->get();

        $order = $paths->first()?->order;

        $pages = $paths
            ->map(function (InfTrainPath $path) use ($dateFilter) {
                $operatingDates = $this->filterOperatingDates($path->operatingDays, $dateFilter);

                // Skip train entirely if it does not run on the requested date
                if ($dateFilter !== null && $operatingDates === '') {
                    return null;
                }

                return [
                    'trainPath' => $path,
                    'rows' => $this->buildRows($path, $dateFilter),
                    'operatingDates' => $operatingDates,
                ];
            })
            ->filter()
            ->values()
            ->toArray();

        // Build overview data: operating date → sorted list of train summaries
        $overviewByDate = [];
        if ($includeOverview) {
            foreach ($paths as $path) {
                $stops = $path->stops;
                $first = $stops->first();
                $last = $stops->last();

                $opDates = $path->operatingDays
                    ->pluck('operating_date')
                    ->map(fn ($d) => is_string($d) ? $d : $d->format('Y-m-d'));

                if ($dateFilter !== null) {
                    $opDates = $opDates->filter(fn ($d) => $d === $dateFilter);
                }

                foreach ($opDates as $date) {
                    $dep = $first?->departure_time ?? $first?->arrival_time ?? null;
                    $arr = $last?->arrival_time ?? $last?->departure_time ?? null;

                    $overviewByDate[$date][] = [
                        'train_id' => $path->id,
                        'train_number' => $path->train_number,
                        'start' => $first?->element?->name ?? '–',
                        'ziel' => $last?->element?->name ?? '–',
                        'abfahrt' => $dep ? substr((string) $dep, 0, 5) : '',
                        'ankunft' => $arr ? substr((string) $arr, 0, 5) : '',
                        'sort_key' => $dep ? substr((string) $dep, 0, 5) : '99:99',
                    ];
                }
            }

            ksort($overviewByDate);

            foreach ($overviewByDate as &$trains) {
                usort($trains, fn ($a, $b) => strcmp($a['sort_key'], $b['sort_key']));
            }
            unset($trains);
        }

        $fdlEvents = $includeFdlTable ? $this->buildFahrdienstleiterEvents($pages, $paths->first()?->line) : [];

        $pdf = Pdf::loadView('pdf.buchfahrplan-combined', [
            'pages' => $pages,
            'overviewByDate' => $overviewByDate,
            'fdlEvents' => $fdlEvents,
            'showFdlTable' => $includeFdlTable,
            'order' => $order,
            'diagramData' => $diagramData,
            'hasStopColumn' => static::$stopColumnResolver !== null,
            'stopColumnHeader' => static::$stopColumnHeader,
        ])
            ->setPaper('a3', 'portrait')
            ->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => false]);

        $nums = $paths->pluck('train_number')->implode('_');
        $datePart = $dateFilter ? '_'.str_replace('-', '', $dateFilter) : '';
        $filename = "Buchfahrplan_{$nums}{$datePart}.pdf";

        return $pdf->download($filename);
    }

    /**
     * Generate raw combined PDF bytes for multiple train paths (for email attachments).
     *
     * @param  int[]|string[]  $trainPathIds
     * @param  array|null  $diagramData  Optional Bildfahrplan data (prepends as first page).
     * @param  bool  $includeFdlTable  Insert a chronological, cross-train
     *                                 Fahrdienstleiter (dispatcher) page — see
     *                                 buildFahrdienstleiterEvents().
     */
    public function generateCombinedRaw(array $trainPathIds, ?string $dateFilter = null, bool $includeOverview = false, ?array $diagramData = null, bool $includeFdlTable = false): string
    {
        $paths = InfTrainPath::whereIn('id', $trainPathIds)
            ->with([
                'stops' => fn ($q) => $q->orderBy('sort_order'),
                'stops.element',
                'stops.stopType',
                'stops.zuglaufmeldungType',
                'line',
                'railwayOperator',
                'operatingDays',
                'order.railwayOperator',
            ])
            ->orderBy('train_number')
            ->get();

        $order = $paths->first()?->order;

        $pages = $paths
            ->map(function (InfTrainPath $path) use ($dateFilter) {
                $operatingDates = $this->filterOperatingDates($path->operatingDays, $dateFilter);

                if ($dateFilter !== null && $operatingDates === '') {
                    return null;
                }

                return [
                    'trainPath' => $path,
                    'rows' => $this->buildRows($path, $dateFilter),
                    'operatingDates' => $operatingDates,
                ];
            })
            ->filter()
            ->values()
            ->toArray();

        $overviewByDate = [];
        if ($includeOverview) {
            foreach ($paths as $path) {
                $stops = $path->stops;
                $first = $stops->first();
                $last = $stops->last();

                $opDates = $path->operatingDays
                    ->pluck('operating_date')
                    ->map(fn ($d) => is_string($d) ? $d : $d->format('Y-m-d'));

                if ($dateFilter !== null) {
                    $opDates = $opDates->filter(fn ($d) => $d === $dateFilter);
                }

                foreach ($opDates as $date) {
                    $dep = $first?->departure_time ?? $first?->arrival_time ?? null;
                    $arr = $last?->arrival_time ?? $last?->departure_time ?? null;

                    $overviewByDate[$date][] = [
                        'train_id' => $path->id,
                        'train_number' => $path->train_number,
                        'start' => $first?->element?->name ?? '–',
                        'ziel' => $last?->element?->name ?? '–',
                        'abfahrt' => $dep ? substr((string) $dep, 0, 5) : '',
                        'ankunft' => $arr ? substr((string) $arr, 0, 5) : '',
                        'sort_key' => $dep ? substr((string) $dep, 0, 5) : '99:99',
                    ];
                }
            }

            ksort($overviewByDate);

            foreach ($overviewByDate as &$trains) {
                usort($trains, fn ($a, $b) => strcmp($a['sort_key'], $b['sort_key']));
            }
            unset($trains);
        }

        $fdlEvents = $includeFdlTable ? $this->buildFahrdienstleiterEvents($pages, $paths->first()?->line) : [];

        return Pdf::loadView('pdf.buchfahrplan-combined', [
            'pages' => $pages,
            'overviewByDate' => $overviewByDate,
            'fdlEvents' => $fdlEvents,
            'showFdlTable' => $includeFdlTable,
            'order' => $order,
            'diagramData' => $diagramData,
            'hasStopColumn' => static::$stopColumnResolver !== null,
            'stopColumnHeader' => static::$stopColumnHeader,
        ])
            ->setPaper('a3', 'portrait')
            ->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => false])
            ->output();
    }

    /**
     * Generate raw PDF bytes (for email attachments).
     */
    public function generateRaw(InfTrainPath $trainPath): string
    {
        $trainPath->load([
            'stops' => fn ($q) => $q->orderBy('sort_order'),
            'stops.element',
            'stops.stopType',
            'stops.zuglaufmeldungType',
            'line',
            'railwayOperator',
            'operatingDays',
        ]);

        return Pdf::loadView('pdf.buchfahrplan', [
            'trainPath' => $trainPath,
            'rows' => $this->buildRows($trainPath),
            'operatingDates' => $this->filterOperatingDates($trainPath->operatingDays, null),
            'hasStopColumn' => static::$stopColumnResolver !== null,
            'stopColumnHeader' => static::$stopColumnHeader,
        ])
            ->setPaper('a3', 'portrait')
            ->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => false])
            ->output();
    }

    /** Raw PDF bytes for the order-summary sheet — used when pushing to Reservail. */
    public function generateForOrderRaw(InfTrainPathOrder $order): string
    {
        $order->load([
            'railwayOperator',
            'trainPaths' => fn ($q) => $q->with([
                'stops' => fn ($q2) => $q2->orderBy('sort_order')->with('element'),
                'operatingDays',
                'railwayOperator',
            ])->orderBy('train_number'),
        ]);

        $grouped = [];
        foreach ($order->trainPaths as $path) {
            $stops = $path->stops;
            $first = $stops->first();
            $depTime = $first?->departure_time ?? $first?->arrival_time ?? '99:99:00';
            foreach ($path->operatingDays->sortBy('operating_date') as $opDay) {
                $date = is_string($opDay->operating_date)
                    ? $opDay->operating_date
                    : $opDay->operating_date->format('Y-m-d');
                $last = $stops->last();
                $grouped[$date][] = [
                    'sort_time' => (string) $depTime,
                    'train_number' => $path->train_number,
                    'train_type' => InfTrainPath::getTrainTypeOptions()[$path->train_type] ?? $path->train_type,
                    'start' => $first?->element?->name ?? '—',
                    'ziel' => $last?->element?->name ?? '—',
                    'dep_time' => $first?->departure_time ? substr((string) $first->departure_time, 0, 5) : '',
                    'arr_time' => $last?->arrival_time ? substr((string) $last->arrival_time, 0, 5) : '',
                    'evu' => ($path->railwayOperator ?? $order->railwayOperator)?->short_code ?? '—',
                    'vehicle_type' => $path->vehicle_type ?? '',
                    'train_weight_t' => $path->train_weight_t !== null ? number_format((float) $path->train_weight_t, 0, ',', '.').' t' : '',
                    'train_length_m' => $path->train_length_m !== null ? number_format((float) $path->train_length_m, 0, ',', '.').' m' : '',
                    'notes' => $path->notes ?? '',
                    'total_km' => $path->total_km !== null ? number_format((float) $path->total_km, 3, ',', '.') : '',
                    'price_per_km' => $path->price_per_km !== null ? number_format((float) $path->price_per_km, 4, ',', '.') : '',
                    'total_price' => $path->total_price !== null ? number_format((float) $path->total_price, 2, ',', '.').' €' : '',
                    'total_price_raw' => (float) ($path->total_price ?? 0),
                ];
            }
        }
        ksort($grouped);
        foreach ($grouped as &$rows) {
            usort($rows, fn ($a, $b) => strcmp($a['sort_time'], $b['sort_time']));
        }
        unset($rows);

        $grandTotal = $order->trainPaths->sum('total_price');

        return Pdf::loadView('pdf.buchfahrplan-order', [
            'order' => $order,
            'grouped' => $grouped,
            'grandTotal' => number_format((float) $grandTotal, 2, ',', '.').' €',
        ])
            ->setPaper('a3', 'portrait')
            ->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => false])
            ->output();
    }

    /**
     * Generate order-summary PDF (Bestellungsübersicht).
     * Kept for direct-route access; no longer exposed in the Filament UI.
     */
    public function generateForOrder(InfTrainPathOrder $order): Response
    {
        $order->load([
            'railwayOperator',
            'trainPaths' => fn ($q) => $q->with([
                'stops' => fn ($q2) => $q2->orderBy('sort_order')->with('element'),
                'operatingDays',
                'railwayOperator',
            ])->orderBy('train_number'),
        ]);

        $grouped = [];
        foreach ($order->trainPaths as $path) {
            $stops = $path->stops;
            $first = $stops->first();
            $last = $stops->last();
            $depTime = $first?->departure_time ?? $first?->arrival_time ?? '99:99:00';

            foreach ($path->operatingDays->sortBy('operating_date') as $opDay) {
                $date = is_string($opDay->operating_date)
                    ? $opDay->operating_date
                    : $opDay->operating_date->format('Y-m-d');

                $grouped[$date][] = [
                    'sort_time' => (string) $depTime,
                    'train_number' => $path->train_number,
                    'train_type' => InfTrainPath::getTrainTypeOptions()[$path->train_type] ?? $path->train_type,
                    'start' => $first?->element?->name ?? '—',
                    'ziel' => $last?->element?->name ?? '—',
                    'dep_time' => $first?->departure_time ? substr((string) $first->departure_time, 0, 5) : '',
                    'arr_time' => $last?->arrival_time ? substr((string) $last->arrival_time, 0, 5) : '',
                    'evu' => ($path->railwayOperator ?? $order->railwayOperator)?->short_code ?? '—',
                    'vehicle_type' => $path->vehicle_type ?? '',
                    'train_weight_t' => $path->train_weight_t !== null ? number_format((float) $path->train_weight_t, 0, ',', '.').' t' : '',
                    'train_length_m' => $path->train_length_m !== null ? number_format((float) $path->train_length_m, 0, ',', '.').' m' : '',
                    'notes' => $path->notes ?? '',
                    'total_km' => $path->total_km !== null ? number_format((float) $path->total_km, 3, ',', '.') : '',
                    'price_per_km' => $path->price_per_km !== null ? number_format((float) $path->price_per_km, 4, ',', '.') : '',
                    'total_price' => $path->total_price !== null ? number_format((float) $path->total_price, 2, ',', '.').' €' : '',
                    'total_price_raw' => (float) ($path->total_price ?? 0),
                ];
            }
        }

        ksort($grouped);
        foreach ($grouped as &$rows) {
            usort($rows, fn ($a, $b) => strcmp($a['sort_time'], $b['sort_time']));
        }
        unset($rows);

        $grandTotal = $order->trainPaths->sum('total_price');

        $pdf = Pdf::loadView('pdf.buchfahrplan-order', [
            'order' => $order,
            'grouped' => $grouped,
            'grandTotal' => number_format((float) $grandTotal, 2, ',', '.').' €',
        ])
            ->setPaper('a3', 'portrait')
            ->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => false]);

        return $pdf->download("Bestellung_{$order->order_number}.pdf");
    }

    // -------------------------------------------------------------------------
    // Conflict detection
    // -------------------------------------------------------------------------

    /**
     * Detect crossing conflicts between the given train paths on single-track sections.
     *
     * Two trains conflict when they travel in opposite directions and their km/time
     * windows overlap on a section marked as single-track (is_single_track = true).
     * Planned crossings (computeCrossings) are NOT conflicts — this method only
     * flags unresolved/unplanned overlaps that the operator should be aware of
     * before generating the Buchfahrplan PDF.
     *
     * @param  int[]|string[]  $trainPathIds  IDs of the trains to check
     * @param  string|null  $dateFilter  ISO date (Y-m-d); when set only
     *                                   operating days matching this date are compared
     * @return array Empty = no conflicts. Each entry:
     *               [train_a_id, train_a_number, train_b_id, train_b_number, dates[], km_from, km_to, location]
     */
    public function detectExportConflicts(array $trainPathIds, ?string $dateFilter): array
    {
        if (count($trainPathIds) < 2) {
            return [];
        }

        $paths = InfTrainPath::whereIn('id', $trainPathIds)
            ->with([
                'stops' => fn ($q) => $q->orderBy('sort_order')->with('element:id,km_from,code,name'),
                'operatingDays',
            ])
            ->get(['id', 'train_number', 'line_id']);

        if ($paths->isEmpty() || $paths->count() < 2) {
            return [];
        }

        $lineId = $paths->first()->line_id;

        // Load single-track bands for this line
        $stBands = InfLineSection::where('line_id', $lineId)
            ->where('is_single_track', true)
            ->with(['fromElement:id,km_from,code,name', 'toElement:id,km_from,code,name'])
            ->get()
            ->map(fn ($s) => [
                'min_km' => min((float) ($s->fromElement?->km_from ?? 0), (float) ($s->toElement?->km_from ?? 0)),
                'max_km' => max((float) ($s->fromElement?->km_from ?? 0), (float) ($s->toElement?->km_from ?? 0)),
                'from_label' => ($s->fromElement?->code ?: $s->fromElement?->name) ?? '?',
                'to_label' => ($s->toElement?->code ?: $s->toElement?->name) ?? '?',
            ])
            ->filter(fn ($b) => $b['max_km'] > $b['min_km'])
            ->values();

        if ($stBands->isEmpty()) {
            return [];
        }

        $toMins = static function (string $t): int {
            [$h, $m] = array_map('intval', explode(':', substr($t, 0, 5)));
            $total = $h * 60 + $m;
            if ($total < 4 * 60) {
                $total += 24 * 60;
            }

            return $total;
        };

        // Pre-build per-train segment data
        $trainData = [];
        foreach ($paths as $path) {
            $stops = $path->stops;

            $opDates = $path->operatingDays
                ->pluck('operating_date')
                ->map(fn ($d) => is_string($d) ? $d : $d->format('Y-m-d'));

            if ($dateFilter !== null) {
                $opDates = $opDates->filter(fn ($d) => $d === $dateFilter);
            }

            if ($opDates->isEmpty()) {
                continue; // this train doesn't run on the requested date
            }

            $segs = [];
            for ($i = 0; $i < $stops->count() - 1; $i++) {
                $fKm = (float) ($stops[$i]->element?->km_from ?? 0);
                $tKm = (float) ($stops[$i + 1]->element?->km_from ?? 0);
                if ($fKm === 0.0 && $tKm === 0.0) {
                    continue;
                }
                $ts = $stops[$i]->departure_time
                    ? substr((string) $stops[$i]->departure_time, 0, 5)
                    : ($stops[$i]->arrival_time ? substr((string) $stops[$i]->arrival_time, 0, 5) : null);
                $te = $stops[$i + 1]->arrival_time
                    ? substr((string) $stops[$i + 1]->arrival_time, 0, 5)
                    : ($stops[$i + 1]->departure_time ? substr((string) $stops[$i + 1]->departure_time, 0, 5) : null);
                if (! $ts || ! $te) {
                    continue;
                }
                $segs[] = [
                    'km_min' => min($fKm, $tKm),
                    'km_max' => max($fKm, $tKm),
                    'dir' => $tKm > $fKm ? 'asc' : 'desc',
                    't_start' => $toMins($ts),
                    't_end' => $toMins($te),
                ];
            }

            $trainData[$path->id] = [
                'id' => $path->id,
                'train_number' => $path->train_number,
                'op_dates' => $opDates->values()->toArray(),
                'segs' => $segs,
            ];
        }

        // Compare every pair of trains
        $conflicts = [];
        $ids = array_keys($trainData);

        for ($i = 0; $i < count($ids); $i++) {
            for ($j = $i + 1; $j < count($ids); $j++) {
                $a = $trainData[$ids[$i]];
                $b = $trainData[$ids[$j]];

                $commonDates = array_values(array_intersect($a['op_dates'], $b['op_dates']));
                if (empty($commonDates)) {
                    continue;
                }

                // Check segment pairs for km + time overlap on single-track
                $conflictBand = null;
                foreach ($a['segs'] as $segA) {
                    foreach ($b['segs'] as $segB) {
                        if ($segA['dir'] === $segB['dir']) {
                            continue; // same direction — no crossing conflict
                        }
                        if ($segA['km_max'] <= $segB['km_min'] || $segA['km_min'] >= $segB['km_max']) {
                            continue;
                        }
                        if ($segA['t_end'] <= $segB['t_start'] || $segA['t_start'] >= $segB['t_end']) {
                            continue;
                        }
                        $kmOvMin = max($segA['km_min'], $segB['km_min']);
                        $kmOvMax = min($segA['km_max'], $segB['km_max']);
                        foreach ($stBands as $band) {
                            if ($band['min_km'] < $kmOvMax && $band['max_km'] > $kmOvMin) {
                                $conflictBand = $band;
                                break 3;
                            }
                        }
                    }
                }

                if ($conflictBand !== null) {
                    $conflicts[] = [
                        'train_a_id' => $a['id'],
                        'train_a_number' => $a['train_number'],
                        'train_b_id' => $b['id'],
                        'train_b_number' => $b['train_number'],
                        'dates' => $commonDates,
                        'km_from' => number_format($conflictBand['min_km'], 3, ',', '.'),
                        'km_to' => number_format($conflictBand['max_km'], 3, ',', '.'),
                        'location' => $conflictBand['from_label'].' → '.$conflictBand['to_label'],
                    ];
                }
            }
        }

        return $conflicts;
    }

    // -------------------------------------------------------------------------
    // Internals
    // -------------------------------------------------------------------------

    /**
     * Build the Buchfahrplan rows by merging all VzG infrastructure entries
     * (speed changes, tunnels, gradients, operational points) with the train's
     * stop data and any active Langsamfahrstellen (La) for the operating date.
     *
     * Each VzG row within the train's km range becomes a table row; Buchfahrplan-
     * specific columns (times, crossings, etc.) are populated only for rows whose
     * element matches an actual stop of this train. La rows are inserted at their
     * correct km positions and visually highlighted.
     */
    private function buildRows(InfTrainPath $trainPath, ?string $dateFilter = null): array
    {
        $stops = $trainPath->stops;

        if ($stops->isEmpty() || ! $trainPath->line) {
            return [];
        }

        $crossingInfo = $this->computeCrossings($trainPath);
        $direction = $this->trainDirection($stops);
        $vzgDirection = $direction === 'desc' ? 'descending' : 'ascending';

        // Build stop lookups: primary by element_id, secondary by rounded km_position
        $stopByElementId = [];
        $stopByKm = [];  // keyed by km rounded to 3 decimal places as string
        foreach ($stops as $stop) {
            if ($stop->element_id) {
                $stopByElementId[$stop->element_id] = $stop;
            }
            $stopKm = $stop->km_position ?? $stop->element?->km_from ?? null;
            if ($stopKm !== null) {
                $stopByKm[number_format((float) $stopKm, 3, '.', '')] = $stop;
            }
        }

        // Determine km range of this train path.
        // km_position on the stop record is the authoritative source (explicitly
        // set by the user); the element km_from is the fallback.
        // We accept km = 0.000 (valid for lines starting at km 0) and only
        // discard stops where neither source provides a value.
        $stopKms = $stops
            ->map(function ($s) {
                $km = $s->km_position ?? $s->element?->km_from ?? null;

                return $km !== null ? (float) $km : null;
            })
            ->filter(fn ($km) => $km !== null)
            ->sort()
            ->values();

        if ($stopKms->isEmpty()) {
            return [];
        }

        $kmMin = $stopKms->first();
        $kmMax = $stopKms->last();

        \Log::debug('Buchfahrplan buildRows km range', [
            'train_path_id' => $trainPath->id,
            'line_id' => $trainPath->line_id,
            'direction' => $direction,
            'kmMin' => $kmMin,
            'kmMax' => $kmMax,
            'stopKms' => $stopKms->toArray(),
        ]);

        // Load all VzG entries for the line and process them for the travel direction
        $rawEntries = $this->speedChartService->generateEntriesForLine($trainPath->line);
        $processedEntries = $this->speedChartService->processEntriesForVzg($rawEntries, $vzgDirection);

        // Keep only entries within this train's km range (small tolerance for rounding)
        $processedEntries = array_filter(
            $processedEntries,
            fn ($e) => ($e['km'] ?? 0) >= ($kmMin - 0.05) && ($e['km'] ?? 0) <= ($kmMax + 0.05)
        );

        // Build a speed-progression map so La end rows can show the resuming VzG speed.
        // Entries are in travel-direction order; we track the running speed at each km.
        $speedProgression = [];   // [ ['km' => float, 'speed' => int|null], ... ]
        $runningSpeedTmp = null;
        foreach ($processedEntries as $pe) {
            if (($pe['speed_changed'] ?? false) && ($pe['speed'] ?? null) !== null) {
                $runningSpeedTmp = (int) $pe['speed'];
            }
            if (($pe['km'] ?? null) !== null) {
                $speedProgression[] = ['km' => (float) $pe['km'], 'speed' => $runningSpeedTmp];
            }
        }

        // Returns the VzG speed in effect at $targetKm (in travel direction).
        $getVzgSpeedAt = function (float $targetKm) use ($speedProgression, $direction): ?int {
            $result = null;
            foreach ($speedProgression as $p) {
                if ($direction !== 'desc') {
                    // Ascending: entries go low→high km; update while km ≤ target
                    if ($p['km'] <= $targetKm + 0.005) {
                        $result = $p['speed'];
                    } else {
                        break;
                    }
                } else {
                    // Descending: entries go high→low km; update while km ≥ target
                    if ($p['km'] >= $targetKm - 0.005) {
                        $result = $p['speed'];
                    } else {
                        break;
                    }
                }
            }

            return $result;
        };

        $rows = [];

        foreach ($processedEntries as $entry) {
            $km = $entry['km'] ?? null;
            $elementId = $entry['element_id'] ?? null;

            // Match VzG entry to a train stop: prefer element_id, fall back to km position
            $stop = $elementId ? ($stopByElementId[$elementId] ?? null) : null;
            if ($stop === null && $km !== null) {
                $kmKey = number_format((float) $km, 3, '.', '');
                $stop = $stopByKm[$kmKey] ?? null;
            }
            $isStop = $stop !== null;
            $cx = $isStop ? ($crossingInfo[$stop->id] ?? []) : [];

            // Only populated when an optional add-on package is installed and
            // registers static::$stopColumnResolver — see docs/extension-points.md.
            // Blank in core.
            $extraColumn = ($isStop && static::$stopColumnResolver) ? (static::$stopColumnResolver)($stop) : '';
            $zlmDurch = '';
            if ($isStop) {
                $zlmDurch = $stop->zlm_text ?: ($stop->zuglaufmeldungType?->code ?? '');
            }

            $rows[] = [
                'km_sort' => (float) ($km ?? 0),
                // ── VzG columns ───────────────────────────────────────────
                'km' => $km !== null ? number_format((float) $km, 3, ',', '.') : '',
                'lage_km' => ($entry['lage_km'] ?? null) !== null
                                            ? number_format((float) $entry['lage_km'], 1, ',', '.')
                                            : '',
                // element_name already falls back to element_code in processEntriesForVzg()
                // when the element has no separate descriptive name (e.g. an Lf6/Lf7 level-
                // crossing signal). Since the code is shown in its own column right next to
                // this one, that fallback would otherwise print the same text twice — suppress
                // it whenever both are identical. On top of that, the element type's own
                // show_code/show_name toggles (Elementtypen-Verwaltung) let an admin hide
                // either one outright, regardless of content.
                'betriebsstelle' => ($entry['show_name'] ?? true)
                                            && ($entry['element_name'] ?? '') !== ($entry['element_code'] ?? null)
                                            ? ($entry['element_name'] ?? '')
                                            : '',
                'code' => ($entry['show_code'] ?? true) ? ($entry['element_code'] ?? '') : '',
                'vzg_speed' => ($entry['speed_changed'] ?? false) && ($entry['speed'] ?? null) !== null
                                            ? (string) $entry['speed']
                                            : '',
                'speed_changed' => $entry['speed_changed'] ?? false,
                'is_immediate' => $entry['is_immediate'] ?? false,
                'is_operational_point' => $entry['is_operational_point'] ?? false,
                'is_tunnel_end' => $entry['is_tunnel_end'] ?? false,
                'is_gradient_end' => $entry['is_gradient_end'] ?? false,
                'is_level_crossing' => $entry['is_level_crossing'] ?? false,
                'tunnel_display' => $entry['tunnel_display'] ?? null,
                'zigzag_count' => $entry['zigzag_count'] ?? 0,
                // ── Buchfahrplan columns (stops only) ─────────────────────
                'is_stop' => $isStop,
                'element_id' => $isStop ? $stop->element_id : null,
                'gleis' => $isStop ? ($stop->platform ?? '') : '',
                'vor_trapeztafel' => $isStop && $stop->vor_trapeztafel ? '▼' : '',
                'stop_type_code' => $isStop ? ($stop->stopType?->code ?? '') : '',
                'ankunft' => $isStop && $stop->arrival_time
                                            ? substr((string) $stop->arrival_time, 0, 5) : '',
                'abfahrt' => $isStop && $stop->departure_time
                                            ? substr((string) $stop->departure_time, 0, 5) : '',
                'kreuzung' => $cx['crossing'] ?? '',
                'ueberholt' => $cx['overtaking'] ?? '',
                'wird_ueberholt' => $cx['overtaken_by'] ?? '',
                'zlm_durch' => $zlmDurch,
                'stop_extra' => $extraColumn,
                'bemerkung' => $isStop ? ($stop->bemerkung ?? '') : '',
                'notes' => $isStop ? ($stop->notes ?? '') : '',
                // ── La flags ──────────────────────────────────────────────
                'is_la' => false,
                'la_type' => null,
                'la_is_end' => false,
                'la_is_signaled' => false,
                'la_code' => '',
            ];
        }

        // ── Merge active La / special-notice rows ────────────────────────────
        $checkDate = $dateFilter ?? now()->toDateString();
        $laEntries = $this->fetchLaEntries($trainPath->line_id, $vzgDirection, $checkDate, $kmMin, $kmMax);

        foreach ($laEntries as $la) {
            // Resolve km values — for operational_point entries km_from/km_to may be null;
            // fall back to the linked element's km_from.
            $laKmFrom = $la->km_from !== null ? (float) $la->km_from : (float) ($la->element?->km_from ?? 0);
            $laKmTo = $la->km_to !== null ? (float) $la->km_to : $laKmFrom;

            // For ascending travel: la starts at km_from, ends at km_to.
            // For descending travel: la starts at km_to, ends at km_from.
            $startKm = $direction === 'desc' ? $laKmTo : $laKmFrom;
            $endKm = $direction === 'desc' ? $laKmFrom : $laKmTo;

            // km_sort offset: place start row just before, end row just after
            // the VzG row at the same km.
            // In ascending sort (low→high): -epsilon before, +epsilon after.
            // In descending sort (high→low): +epsilon before, -epsilon after.
            $startKmSort = $direction === 'desc' ? $startKm + 0.00005 : $startKm - 0.00005;
            $endKmSort = $direction === 'desc' ? $endKm - 0.00005 : $endKm + 0.00005;

            // km range shown in travel direction order
            $startKmFmt = number_format($startKm, 3, ',', '.');
            $endKmFmt = number_format($endKm, 3, ',', '.');
            $desc = $la->description ? ' · '.$la->description : '';

            if ($la->restriction_type === InfSpeedRestriction::TYPE_SPEED && $la->speed_kmh) {
                $typeLabel = "La {$la->speed_kmh} km/h";
            } elseif ($la->code) {
                $typeLabel = $la->code;
            } else {
                $typeLabel = match ($la->restriction_type) {
                    'information' => 'Hinweis',
                    'warning' => 'Warnung',
                    default => 'La',
                };
            }

            $isPointRestriction = $la->direction === InfSpeedRestriction::DIRECTION_OPERATIONAL_POINT;

            $isPointRestriction = $la->direction === InfSpeedRestriction::DIRECTION_OPERATIONAL_POINT;
            $isSignaled = (bool) $la->is_signaled;

            // ── Start / single marker row ─────────────────────────────────
            $betriebsstelle = $isPointRestriction
                ? "{$typeLabel} km {$startKmFmt}{$desc}"
                : "{$typeLabel} km {$startKmFmt} – {$endKmFmt}{$desc}";

            $rows[] = array_merge($this->laBaseRow(), [
                'km_sort' => $startKmSort,
                'km' => number_format($startKm, 3, ',', '.'),
                'betriebsstelle' => $betriebsstelle,
                'vzg_speed' => $la->speed_kmh ? (string) $la->speed_kmh : '',
                'is_la' => true,
                'la_type' => $la->restriction_type,
                'la_is_end' => false,
                'la_is_signaled' => $isSignaled,
                'la_code' => $la->code ?? '',
            ]);

            // ── End marker row (range restrictions only) ──────────────────
            if (! $isPointRestriction) {
                $endLabel = $la->code ? "Ende La {$la->code}" : 'Ende La';
                $resumingSpeed = $getVzgSpeedAt($endKm);
                $rows[] = array_merge($this->laBaseRow(), [
                    'km_sort' => $endKmSort,
                    'km' => number_format($endKm, 3, ',', '.'),
                    'betriebsstelle' => $endLabel,
                    'vzg_speed' => $resumingSpeed !== null ? (string) $resumingSpeed : '',
                    'is_la' => true,
                    'la_type' => $la->restriction_type,
                    'la_is_end' => true,
                    'la_is_signaled' => $isSignaled,
                    'la_code' => $la->code ?? '',
                ]);
            }
        }

        // ── Sort all rows in the direction of travel ─────────────────────────
        if ($direction === 'desc') {
            usort($rows, fn ($a, $b) => $b['km_sort'] <=> $a['km_sort']);
        } else {
            usort($rows, fn ($a, $b) => $a['km_sort'] <=> $b['km_sort']);
        }

        return $rows;
    }

    /**
     * Build the chronological, cross-train Fahrdienstleiter (dispatcher) event list for
     * the day-export's optional Fdl page: one row per stop that actually requires an
     * action or report from the dispatcher, across ALL trains in $pages, sorted by time.
     *
     * A stop only becomes a row when at least one of these is non-empty: Zuglaufmeldung
     * (zlm_durch), Schlüsselumlauf-Handlung (stop_extra — populated only when the optional
     * railsky/schluessel-umlauf add-on is installed and the line has section keys defined,
     * see $stopColumnResolver above), a crossing/overtaking (kreuzung/ueberholt/
     * wird_ueberholt), or the stop's Betriebsstelle is a Ril408-interface boundary to a
     * neighbouring dispatcher (ZlbStationConfig.has_ril408_interface). Routine stops with
     * none of these are omitted — this is a task list, not a shortened copy of the full
     * Buchfahrplan.
     *
     * @param  array  $pages  The per-train array already built by generateCombined()/
     *                        generateCombinedRaw() (each entry: trainPath, rows, operatingDates).
     */
    private function buildFahrdienstleiterEvents(array $pages, ?InfLine $line): array
    {
        $ril408ElementIds = [];
        if ($line) {
            $ril408ElementIds = ZlbStationConfig::where('has_ril408_interface', true)
                ->whereHas('configuration', fn ($q) => $q->where('inf_line_id', $line->id))
                ->pluck('inf_element_id')
                ->filter()
                ->all();
        }

        $events = [];

        foreach ($pages as $page) {
            $trainNumber = $page['trainPath']->train_number ?? '';

            // buildRows() merges VzG entries with stop data by km/element — when two
            // different VzG-visible elements share the exact same km as one stop (e.g. a
            // switch right at a station's operational point), that ONE stop ends up
            // matched to two separate rows. All Buchfahrplan columns (times, ZLM,
            // crossing, etc.) are identical across them since they come from the same
            // InfTrainPathStop — only the Betriebsstelle name differs (one copy is often
            // blank). Collapse to one row per element_id first, so a single stop can't
            // produce duplicate Fdl events.
            $stopRowsByElement = [];
            foreach ($page['rows'] as $row) {
                if (! ($row['is_stop'] ?? false)) {
                    continue;
                }
                $key = $row['element_id'] ?? uniqid('', true);
                if (! isset($stopRowsByElement[$key])
                    || (empty($stopRowsByElement[$key]['betriebsstelle']) && ! empty($row['betriebsstelle']))) {
                    $stopRowsByElement[$key] = $row;
                }
            }

            foreach ($stopRowsByElement as $row) {
                $zlm = $row['zlm_durch'] ?? '';
                $schluesselumlauf = $row['stop_extra'] ?? '';

                $kreuzungTeile = [];
                if (! empty($row['kreuzung'])) {
                    $kreuzungTeile[] = "Kreuzung mit Zug {$row['kreuzung']}";
                }
                if (! empty($row['ueberholt'])) {
                    $kreuzungTeile[] = "Überholt Zug {$row['ueberholt']}";
                }
                if (! empty($row['wird_ueberholt'])) {
                    $kreuzungTeile[] = "Wird überholt von Zug {$row['wird_ueberholt']}";
                }
                $kreuzung = implode(' / ', $kreuzungTeile);

                $elementId = $row['element_id'] ?? null;
                $isRil408Boundary = $elementId !== null && in_array($elementId, $ril408ElementIds, true);
                $zugmeldungNachbar = $isRil408Boundary ? '→ Nachbar-Fdl' : '';

                // Only handlungsrelevante Halte — see method docblock.
                if ($zlm === '' && $schluesselumlauf === '' && $kreuzung === '' && $zugmeldungNachbar === '') {
                    continue;
                }

                $ankunft = $row['ankunft'] ?? '';
                $abfahrt = $row['abfahrt'] ?? '';
                $sortTime = $ankunft !== '' ? $ankunft : $abfahrt;

                $events[] = [
                    'ankunft' => $ankunft,
                    'abfahrt' => $abfahrt,
                    'sort_minutes' => $sortTime !== '' ? $this->toDaySortMinutes($sortTime) : PHP_INT_MAX,
                    'train_number' => $trainNumber,
                    'betriebsstelle' => ($row['betriebsstelle'] ?? '') ?: ($row['code'] ?? ''),
                    'gleis' => $row['gleis'] ?? '',
                    'zlm' => $zlm,
                    'schluesselumlauf' => $schluesselumlauf,
                    'kreuzung' => $kreuzung,
                    'zugmeldung_nachbar' => $zugmeldungNachbar,
                    'bemerkung' => $row['bemerkung'] ?? '',
                ];
            }
        }

        usort($events, function ($a, $b) {
            return $a['sort_minutes'] <=> $b['sort_minutes']
                ?: strcmp($a['train_number'], $b['train_number']);
        });

        return $events;
    }

    /**
     * Cross-midnight-safe sort key for an "HH:MM" time, matching the operating-day
     * convention used elsewhere (day starts at 04:00 — see
     * InfTrainPathStop::getArrivalMinutesSince0400() and detectExportConflicts()'s
     * local $toMins helper).
     */
    private function toDaySortMinutes(string $hhmm): int
    {
        [$h, $m] = array_map('intval', explode(':', substr($hhmm, 0, 5)));
        $total = $h * 60 + $m;
        if ($total < 4 * 60) {
            $total += 24 * 60;
        }

        return $total;
    }

    /**
     * Return a base row array with all fields empty/false, for La marker rows.
     * The caller overrides specific keys with array union (+).
     */
    private function laBaseRow(): array
    {
        return [
            'km_sort' => 0.0,
            'km' => '',
            'lage_km' => '',
            'betriebsstelle' => '',
            'code' => '',
            'vzg_speed' => '',
            'speed_changed' => false,
            'is_immediate' => false,
            'is_operational_point' => false,
            'is_tunnel_end' => false,
            'is_gradient_end' => false,
            'is_level_crossing' => false,
            'tunnel_display' => null,
            'zigzag_count' => 0,
            'is_stop' => false,
            'element_id' => null,
            'gleis' => '',
            'vor_trapeztafel' => '',
            'stop_type_code' => '',
            'ankunft' => '',
            'abfahrt' => '',
            'kreuzung' => '',
            'ueberholt' => '',
            'wird_ueberholt' => '',
            'zlm_durch' => '',
            'stop_extra' => '',
            'bemerkung' => '',
            'notes' => '',
            'is_la' => false,
            'la_type' => null,
            'la_is_end' => false,
            'la_is_signaled' => false,
            'la_code' => '',
        ];
    }

    /**
     * Fetch active InfSpeedRestriction entries (La, notices, warnings) valid on
     * the given date, for the given line, travel direction, and km range.
     */
    private function fetchLaEntries(
        int $lineId,
        string $vzgDirection,
        string $checkDate,
        float $kmMin,
        float $kmMax
    ): Collection {
        $results = InfSpeedRestriction::where('line_id', $lineId)
            ->whereIn('status', [InfSpeedRestriction::STATUS_APPROVED, InfSpeedRestriction::STATUS_ACTIVE])
            ->where(function ($q) use ($vzgDirection) {
                $q->where('direction', $vzgDirection)
                    ->orWhere('direction', InfSpeedRestriction::DIRECTION_BOTH)
                    ->orWhere('direction', InfSpeedRestriction::DIRECTION_OPERATIONAL_POINT);
            })
            ->where(function ($q) use ($checkDate) {
                $q->whereNull('valid_from')
                    ->orWhereDate('valid_from', '<=', $checkDate);
            })
            ->where(function ($q) use ($checkDate) {
                $q->whereNull('valid_to')
                    ->orWhereDate('valid_to', '>=', $checkDate);
            })
            ->where(function ($q) use ($kmMin, $kmMax) {
                $q->where(function ($inner) use ($kmMin, $kmMax) {
                    $inner->whereNotNull('km_from')
                        ->whereNotNull('km_to')
                        ->where('km_from', '<=', $kmMax + 0.05)
                        ->where('km_to', '>=', $kmMin - 0.05);
                })
                    ->orWhere(function ($inner) {
                        $inner->whereNull('km_from')->orWhereNull('km_to');
                    });
            })
            ->with('element')
            ->orderBy('km_from')
            ->get();

        \Log::debug('Buchfahrplan fetchLaEntries', [
            'line_id' => $lineId,
            'vzgDirection' => $vzgDirection,
            'checkDate' => $checkDate,
            'kmMin' => $kmMin,
            'kmMax' => $kmMax,
            'found' => $results->count(),
            'ids' => $results->pluck('id')->toArray(),
        ]);

        return $results;
    }

    /**
     * Return operating dates string, optionally filtered to a single date.
     */
    private function filterOperatingDates(Collection $operatingDays, ?string $dateFilter): string
    {
        return $operatingDays
            ->filter(function ($d) use ($dateFilter) {
                if ($dateFilter === null) {
                    return true;
                }
                $dateStr = is_string($d->operating_date)
                    ? $d->operating_date
                    : $d->operating_date->format('Y-m-d');

                return $dateStr === $dateFilter;
            })
            ->pluck('operating_date')
            ->map(fn ($d) => is_string($d)
                ? Carbon::parse($d)->format('d.m.Y')
                : $d->format('d.m.Y'))
            ->implode(', ');
    }

    /**
     * Pre-compute crossing / overtaking info for all stops.
     *
     * - Opposite-direction trains at the same station → Kreuzung (crossing)
     * - Same-direction trains at the same station → Überholen (overtaking)
     *
     * Direction is derived from the ascending/descending km sequence of each train.
     */
    private function computeCrossings(InfTrainPath $trainPath): array
    {
        $result = [];
        $operatingDates = $trainPath->operatingDays->pluck('operating_date');
        $thisDirection = $this->trainDirection($trainPath->stops);

        // Pre-load directions for all other candidate trains on the same line so we
        // don't fire per-stop direction queries inside the inner loop.
        $candidateDirections = InfTrainPath::where('line_id', $trainPath->line_id)
            ->where('id', '!=', $trainPath->id)
            ->whereIn('status', [InfTrainPath::STATUS_DRAFT, InfTrainPath::STATUS_CONFIRMED])
            ->with(['stops' => fn ($q) => $q->orderBy('sort_order'), 'stops.element'])
            ->get()
            ->mapWithKeys(fn ($tp) => [$tp->id => $this->trainDirection($tp->stops)])
            ->toArray();

        foreach ($trainPath->stops as $stop) {
            $result[$stop->id] = ['crossing' => '', 'overtaking' => '', 'overtaken_by' => ''];

            if (! $stop->element || (! $stop->arrival_time && ! $stop->departure_time)) {
                continue;
            }

            $timeStart = $stop->arrival_time ?? $stop->departure_time;
            $timeEnd = $stop->departure_time ?? $stop->arrival_time;

            foreach ($operatingDates as $date) {
                $others = InfTrainPathStop::where('element_id', $stop->element_id)
                    ->where('train_path_id', '!=', $trainPath->id)
                    ->whereHas('trainPath', fn ($q) => $q
                        ->whereHas('operatingDays', fn ($od) => $od->where('operating_date', $date))
                        ->whereIn('status', [InfTrainPath::STATUS_DRAFT, InfTrainPath::STATUS_CONFIRMED])
                    )
                    ->whereRaw('COALESCE(arrival_time, departure_time) <= ?', [$timeEnd])
                    ->whereRaw('COALESCE(departure_time, arrival_time) >= ?', [$timeStart])
                    ->with('trainPath')
                    ->get();

                foreach ($others as $other) {
                    $otherPathId = $other->train_path_id;
                    $otherNum = $other->trainPath->train_number;
                    $otherDir = $candidateDirections[$otherPathId] ?? 'unknown';

                    if ($thisDirection !== 'unknown' && $otherDir !== 'unknown'
                        && $thisDirection !== $otherDir) {
                        // ── Crossing (Kreuzung) ────────────────────────────────
                        if ($stop->element->allows_crossing
                            && empty($result[$stop->id]['crossing'])) {
                            $result[$stop->id]['crossing'] = $otherNum;
                        }
                    } else {
                        // ── Overtaking (Überholen) ─────────────────────────────
                        if ($stop->element->allows_overtaking) {
                            $thisDep = $stop->departure_time ?? $stop->arrival_time;
                            $otherDep = $other->departure_time ?? $other->arrival_time;

                            if ($thisDep && $otherDep) {
                                if ($thisDep < $otherDep
                                    && empty($result[$stop->id]['overtaking'])) {
                                    // This train departs first → it overtakes the other
                                    $result[$stop->id]['overtaking'] = $otherNum;
                                } elseif ($thisDep > $otherDep
                                    && empty($result[$stop->id]['overtaken_by'])) {
                                    // This train departs later → it is overtaken
                                    $result[$stop->id]['overtaken_by'] = $otherNum;
                                }
                            }
                        }
                    }
                }
            }
        }

        return $result;
    }

    /**
     * Determine ascending/descending direction of a train from its stop km sequence.
     */
    private function trainDirection(Collection $stops): string
    {
        $firstKm = null;
        $lastKm = null;

        foreach ($stops as $s) {
            $raw = $s->km_position ?? $s->element?->km_from ?? null;
            if ($raw !== null) {
                $km = (float) $raw;
                if ($firstKm === null) {
                    $firstKm = $km;
                }
                $lastKm = $km;
            }
        }

        if ($firstKm === null || $lastKm === null || abs($firstKm - $lastKm) < 0.001) {
            return 'unknown';
        }

        return $firstKm < $lastKm ? 'asc' : 'desc';
    }
}
