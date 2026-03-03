<?php

namespace App\Services;

use App\Models\InfElement;
use App\Models\InfLine;
use App\Models\InfLineSection;
use App\Models\InfTrainPath;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

/**
 * Generates a Bildfahrplan (graphic timetable / space-time diagram) PDF.
 * Logic adapted from TimetablePlannerPage::getDiagramData().
 *
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfBildfahrplanPdfService
{
    /**
     * Build the DomPDF object for the Bildfahrplan of the given line and date.
     */
    public function buildPdf(InfLine $line, string $date): \Barryvdh\DomPDF\PDF
    {
        $data = $this->getDiagramData($line, $date);

        return Pdf::loadView('pdf.bildfahrplan', array_merge($data, [
            'line' => $line,
            'date' => $date,
        ]))
            ->setPaper('a3', 'landscape')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
                'defaultFont' => 'DejaVu Sans',
            ]);
    }

    /**
     * Return a download response.
     */
    public function generatePdf(InfLine $line, string $date): Response
    {
        $filename = 'Bildfahrplan_'.str_replace('-', '', $date).'.pdf';

        return $this->buildPdf($line, $date)->download($filename);
    }

    /**
     * Return raw PDF bytes (for email attachments).
     */
    public function generatePdfRaw(InfLine $line, string $date): string
    {
        return $this->buildPdf($line, $date)->output();
    }

    // -------------------------------------------------------------------------
    // Diagram data — adapted from TimetablePlannerPage::getDiagramData()
    // -------------------------------------------------------------------------

    public function getDiagramData(InfLine $line, string $date): array
    {
        $lineId = $line->id;
        $dayStartMinutes = 4 * 60; // 04:00

        // Operational stations with km positions
        $stations = InfElement::where('line_id', $lineId)
            ->whereNotNull('km_from')
            ->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))
            ->with(['children' => fn ($q) => $q
                ->whereHas('elementType', fn ($q2) => $q2->where('code', 'track'))
                ->orderBy('code'),
            ])
            ->orderBy('km_from')
            ->get(['id', 'code', 'name', 'km_from', 'allows_crossing', 'allows_overtaking'])
            ->map(fn ($e) => [
                'id' => $e->id,
                'code' => $e->code ?? '',
                'name' => $e->name ?? '',
                'km' => (float) $e->km_from,
                'allows_crossing' => (bool) $e->allows_crossing,
                'allows_overtaking' => (bool) $e->allows_overtaking,
                'tracks' => $e->children->map(fn ($t) => [
                    'id' => $t->id,
                    'code' => $t->code ?? '',
                    'name' => $t->name ?? '',
                ])->values()->toArray(),
            ])
            ->values()
            ->toArray();

        if (empty($stations)) {
            return ['stations' => [], 'trains' => [], 'conflicts' => [], 'meta' => []];
        }

        $minKm = $stations[0]['km'];
        $maxKm = end($stations)['km'];
        $kmRange = max($maxKm - $minKm, 1);

        // Track-index lookup: stationId → [ trackElementId → ['index', 'total'] ]
        $stationTrackMap = [];
        foreach ($stations as $station) {
            $tracks = $station['tracks'];
            $total = count($tracks);
            foreach ($tracks as $ti => $track) {
                $stationTrackMap[$station['id']][$track['id']] = ['index' => $ti, 'total' => $total];
            }
        }

        // Train paths on this date
        $trainPaths = InfTrainPath::where('line_id', $lineId)
            ->whereIn('status', [InfTrainPath::STATUS_DRAFT, InfTrainPath::STATUS_CONFIRMED])
            ->whereHas('operatingDays', fn ($q) => $q->where('operating_date', $date))
            ->with(['stops' => fn ($q) => $q->orderBy('sort_order'), 'stops.stopType', 'railwayOperator'])
            ->get();

        $colors = ['#3B82F6', '#10B981', '#F59E0B', '#8B5CF6', '#EF4444', '#06B6D4', '#84CC16', '#F97316'];
        $evuColors = [];
        $colorIndex = 0;

        $trains = [];
        $allStopMinutes = [];

        foreach ($trainPaths as $path) {
            $stops = $path->stops;
            if ($stops->isEmpty()) {
                continue;
            }

            $evuKey = $path->railway_operator_id ?? 'internal';
            if (! isset($evuColors[$evuKey])) {
                $evuColors[$evuKey] = $colors[$colorIndex % count($colors)];
                $colorIndex++;
            }
            $color = $evuColors[$evuKey];

            $segments = [];
            $stopPoints = [];

            foreach ($stops as $stop) {
                $km = (float) ($stop->element?->km_from ?? $stop->km_position ?? 0);

                $arrivalMin = $stop->arrival_time
                    ? $this->timeToMinutes((string) $stop->arrival_time, $dayStartMinutes)
                    : null;
                $departureMin = $stop->departure_time
                    ? $this->timeToMinutes((string) $stop->departure_time, $dayStartMinutes)
                    : null;

                $trackInfo = null;
                if ($stop->track_element_id && isset($stationTrackMap[$stop->element_id][$stop->track_element_id])) {
                    $trackInfo = $stationTrackMap[$stop->element_id][$stop->track_element_id];
                }

                $stopPoints[] = [
                    'km' => $km,
                    'track_index' => $trackInfo ? $trackInfo['index'] : null,
                    'track_count' => $trackInfo ? $trackInfo['total'] : 0,
                    'arrival_min' => $arrivalMin,
                    'departure_min' => $departureMin,
                    'stop_code' => $stop->stopType?->code ?? '',
                ];

                if ($arrivalMin !== null) {
                    $allStopMinutes[] = $arrivalMin;
                }
                if ($departureMin !== null) {
                    $allStopMinutes[] = $departureMin;
                }
            }

            for ($i = 0; $i < count($stopPoints) - 1; $i++) {
                $from = $stopPoints[$i];
                $to = $stopPoints[$i + 1];
                $fromMin = $from['departure_min'] ?? $from['arrival_min'];
                $toMin = $to['arrival_min'] ?? $to['departure_min'];

                if ($fromMin !== null && $toMin !== null) {
                    $segments[] = [
                        'x1_km' => $from['km'],
                        'x1_track_index' => $from['track_index'],
                        'x1_track_count' => $from['track_count'],
                        'y1_min' => $fromMin,
                        'x2_km' => $to['km'],
                        'x2_track_index' => $to['track_index'],
                        'x2_track_count' => $to['track_count'],
                        'y2_min' => $toMin,
                        'type' => 'travel',
                    ];
                }

                // Dwell segment
                if ($to['arrival_min'] !== null && $to['departure_min'] !== null && $to['arrival_min'] < $to['departure_min']) {
                    $segments[] = [
                        'x1_km' => $to['km'],
                        'x1_track_index' => $to['track_index'],
                        'x1_track_count' => $to['track_count'],
                        'y1_min' => $to['arrival_min'],
                        'x2_km' => $to['km'],
                        'x2_track_index' => $to['track_index'],
                        'x2_track_count' => $to['track_count'],
                        'y2_min' => $to['departure_min'],
                        'type' => 'dwell',
                        'stop_code' => $to['stop_code'],
                    ];
                }
            }

            $trains[] = [
                'id' => $path->id,
                'number' => $path->train_number,
                'type' => $path->train_type,
                'status' => $path->status,
                'color' => $color,
                'evu' => $path->railwayOperator?->short_code,
                'segments' => $segments,
                'stops' => $stopPoints,
            ];
        }

        // Single-track conflict detection
        $singleTrackSections = InfLineSection::where('line_id', $lineId)
            ->where('is_single_track', true)
            ->with(['fromElement', 'toElement'])
            ->get();

        $conflicts = $this->detectConflicts($trains, $singleTrackSections->toArray());

        $diagramStartMin = empty($allStopMinutes) ? 0 : max(0, min($allStopMinutes) - 10);
        $diagramEndMin = empty($allStopMinutes) ? 1440 : min(1440, max($allStopMinutes) + 10);

        return [
            'stations' => $stations,
            'trains' => $trains,
            'conflicts' => $conflicts,
            'meta' => [
                'min_km' => $minKm,
                'max_km' => $maxKm,
                'km_range' => $kmRange,
                'start_min' => $diagramStartMin,
                'end_min' => $diagramEndMin,
                'day_start_minutes' => $dayStartMinutes,
            ],
        ];
    }

    // -------------------------------------------------------------------------
    // Internals
    // -------------------------------------------------------------------------

    private function timeToMinutes(string $time, int $dayStartMinutes): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));
        $totalMinutes = $h * 60 + $m;

        if ($totalMinutes < $dayStartMinutes) {
            $totalMinutes += 24 * 60;
        }

        return $totalMinutes - $dayStartMinutes;
    }

    private function detectConflicts(array $trains, array $singleTrackSections): array
    {
        $conflicts = [];

        foreach ($singleTrackSections as $section) {
            $fromKm = (float) ($section['from_element']['km_from'] ?? 0);
            $toKm = (float) ($section['to_element']['km_from'] ?? 0);
            $kmMin = min($fromKm, $toKm);
            $kmMax = max($fromKm, $toKm);

            if ($kmMax <= $kmMin) {
                continue;
            }

            $passingSections = [];

            foreach ($trains as $train) {
                foreach ($train['segments'] as $seg) {
                    if ($seg['type'] !== 'travel') {
                        continue;
                    }

                    $segKmMin = min($seg['x1_km'], $seg['x2_km']);
                    $segKmMax = max($seg['x1_km'], $seg['x2_km']);

                    if ($segKmMin >= $kmMax || $segKmMax <= $kmMin) {
                        continue;
                    }

                    $overlapMin = max($segKmMin, $kmMin);
                    $overlapMax = min($segKmMax, $kmMax);

                    if ($segKmMax - $segKmMin < 0.001) {
                        continue;
                    }

                    $tStart = $seg['y1_min'];
                    $tEnd = $seg['y2_min'];
                    $ratio1 = ($overlapMin - $segKmMin) / ($segKmMax - $segKmMin);
                    $ratio2 = ($overlapMax - $segKmMin) / ($segKmMax - $segKmMin);

                    if ($seg['x1_km'] > $seg['x2_km']) {
                        $ratio1 = 1 - $ratio1;
                        $ratio2 = 1 - $ratio2;
                    }

                    $tEntry = $tStart + $ratio1 * ($tEnd - $tStart);
                    $tExit = $tStart + $ratio2 * ($tEnd - $tStart);
                    if ($tEntry > $tExit) {
                        [$tEntry, $tExit] = [$tExit, $tEntry];
                    }

                    $passingSections[] = [
                        'train_id' => $train['id'],
                        'color' => $train['color'],
                        'number' => $train['number'],
                        'dir' => $seg['x2_km'] > $seg['x1_km'] ? 'asc' : 'desc',
                        't_entry' => $tEntry,
                        't_exit' => $tExit,
                    ];
                }
            }

            for ($i = 0; $i < count($passingSections); $i++) {
                for ($j = $i + 1; $j < count($passingSections); $j++) {
                    $a = $passingSections[$i];
                    $b = $passingSections[$j];

                    if ($a['dir'] === $b['dir']) {
                        continue;
                    }
                    if ($a['t_exit'] <= $b['t_entry'] || $b['t_exit'] <= $a['t_entry']) {
                        continue;
                    }

                    $conflicts[] = [
                        'section_km_min' => $kmMin,
                        'section_km_max' => $kmMax,
                        'time_min' => min($a['t_entry'], $b['t_entry']),
                        'time_max' => max($a['t_exit'], $b['t_exit']),
                        'train_a' => $a['number'],
                        'train_b' => $b['number'],
                    ];
                }
            }
        }

        return $conflicts;
    }
}
