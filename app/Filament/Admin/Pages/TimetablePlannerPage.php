<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfElement;
use App\Models\InfLine;
use App\Models\InfLineSection;
use App\Models\InfTrainPath;
use App\Models\InfTrainPathOperatingDay;
use App\Models\InfVehicleType;
use App\Services\InfBuchfahrplanPdfService;
use App\Services\InfFahrzeitberechnungService;
use App\Services\InfLineAccessService;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Forms;
use Filament\Pages\Page;

/**
 * Bildfahrplan (Train Path Planner).
 *
 * Displays a time-space diagram (X = km position proportional, Y = time downward 04:00–03:59).
 * Both travel directions are shown in one diagram (ascending ↘, descending ↙).
 * The right panel optionally shows the form for creating/editing a train path (handled in InfTrainPathResource).
 *
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class TimetablePlannerPage extends Page
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.admin.pages.timetable-planner';

    public ?InfLine $activeLine = null;

    public string $selectedDate;

    public string $calendarMonth;   // 'Y-m'

    public array $datesWithTrains = [];

    public array $diagramData = [];

    public static function getNavigationIcon(): string
    {
        return 'heroicon-o-chart-bar';
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.timetable.navigation.planner');
    }

    public function getTitle(): string
    {
        return __('railsky.timetable.navigation.planner');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.group');
    }

    public function mount(): void
    {
        $lineAccessService = app(InfLineAccessService::class);
        $this->activeLine = $lineAccessService->getActiveLine();
        $this->selectedDate = today()->format('Y-m-d');
        $this->calendarMonth = today()->format('Y-m');

        $this->loadDatesWithTrains();

        if ($this->activeLine) {
            $this->diagramData = $this->getDiagramData();
        }

    }

    // -------------------------------------------------------------------------
    // Header action: cross-order Buchfahrplan export for the selected date
    // -------------------------------------------------------------------------

    protected function getHeaderActions(): array
    {
        $page = $this;

        return [
            Actions\Action::make('exportBuchfahrplan')
                ->label('Buchfahrplan exportieren')
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->visible(fn () => $page->activeLine !== null)
                ->modalHeading(fn () => 'Buchfahrplan · '
                    .Carbon::parse($page->selectedDate)->translatedFormat('D, d. F Y'))
                ->modalDescription('Wählen Sie die Züge, die im Buchfahrplan erscheinen sollen.')
                ->modalSubmitActionLabel('PDF erstellen')
                ->form(function () use ($page) {
                    $options = $page->getTrainsForExport();

                    return [
                        Forms\Components\CheckboxList::make('train_path_ids')
                            ->label('Verfügbare Züge (alle Bestellungen + ohne Bestellung)')
                            ->options($options)
                            ->default(array_keys($options))
                            ->columns(1)
                            ->required(),
                    ];
                })
                ->action(function (array $data) use ($page) {
                    $ids = implode(',', array_filter($data['train_path_ids'] ?? []));
                    $page->redirect(
                        route('timetable.buchfahrplan.trains.pdf', [
                            'trains' => $ids,
                            'date' => $page->selectedDate,
                        ]),
                        navigate: false
                    );
                }),
        ];
    }

    /**
     * All confirmed/draft trains for the active line on the currently selected date.
     * Includes trains regardless of order assignment.
     */
    public function getTrainsForExport(): array
    {
        if (! $this->activeLine) {
            return [];
        }

        return InfTrainPath::where('line_id', $this->activeLine->id)
            ->whereIn('status', [InfTrainPath::STATUS_DRAFT, InfTrainPath::STATUS_CONFIRMED])
            ->whereHas('operatingDays', fn ($q) => $q->where('operating_date', $this->selectedDate))
            ->with(['order', 'operatingDays'])
            ->orderBy('train_number')
            ->get()
            ->mapWithKeys(function (InfTrainPath $tp) {
                $label = $tp->train_number
                    .($tp->vehicle_type ? " – {$tp->vehicle_type}" : '');

                $label .= $tp->order
                    ? " [{$tp->order->order_number}]"
                    : ' [ohne Bestellung]';

                return [$tp->id => $label];
            })
            ->toArray();
    }

    // -------------------------------------------------------------------------

    public function updatedSelectedDate(): void
    {
        // Always re-fetch active line from session-based service.
        // The public ?InfLine property may fail to deserialize across Livewire requests
        // when the connection is not yet established during Livewire hydration.
        $this->activeLine = app(InfLineAccessService::class)->getActiveLine();

        $this->calendarMonth = substr($this->selectedDate, 0, 7);
        $this->loadDatesWithTrains();
        $this->diagramData = $this->activeLine ? $this->getDiagramData() : [];

        // Push fresh data to Alpine via named parameters (most reliable Livewire 3 dispatch form).
        // window.__tpData is only executed once on page load and never re-executed by morphdom.
        $d = $this->diagramData;
        $this->dispatch('tpDataUpdated',
            stations: $d['stations'] ?? [],
            trains: $d['trains'] ?? [],
            conflicts: $d['conflicts'] ?? [],
            meta: $d['meta'] ?? [],
            lineName: $this->activeLine?->name ?? '',
            selectedDate: $this->selectedDate,
        );
    }

    public function updatedCalendarMonth(): void
    {
        $this->loadDatesWithTrains();
    }

    /** Load all dates in $calendarMonth that have at least one train path on the active line. */
    private function loadDatesWithTrains(): void
    {
        if (! $this->activeLine) {
            $this->datesWithTrains = [];

            return;
        }

        [$year, $month] = explode('-', $this->calendarMonth);
        $start = Carbon::createFromDate((int) $year, (int) $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $this->datesWithTrains = InfTrainPathOperatingDay::whereHas(
            'trainPath',
            fn ($q) => $q->where('line_id', $this->activeLine->id)
                ->whereIn('status', [InfTrainPath::STATUS_DRAFT, InfTrainPath::STATUS_CONFIRMED])
        )
            ->whereBetween('operating_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->pluck('operating_date')
            ->map(fn ($d) => is_string($d) ? $d : Carbon::parse($d)->format('Y-m-d'))
            ->unique()
            ->values()
            ->toArray();
    }

    /**
     * Get all data needed to render the Bildfahrplan SVG.
     *
     * Returns:
     * - stations: operational points with km positions and names
     * - trains: train paths with segments (x1,y1,x2,y2) in SVG coordinates
     * - conflicts: list of conflicting segment pairs (single-track collisions)
     * - meta: diagram bounds (minKm, maxKm, startTime, endTime)
     */
    public function getDiagramData(): array
    {
        if (! $this->activeLine) {
            return [];
        }

        $lineId = $this->activeLine->id;
        $date = $this->selectedDate;

        // Operating day: 04:00 current day → 03:59 next day (1440 minutes = 24h block starting at 240 min from midnight)
        $dayStartMinutes = 4 * 60; // 04:00

        // Load all operational stations (Betriebsstellen) on the line with their km positions.
        // Eager-load direct children of type "track" (Gleise) for multi-track rendering.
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

        // Build track-index lookup: stationId → [ trackElementId → ['index' => n, 'total' => m] ]
        // Used to offset stop points onto their track line instead of the station centre.
        $stationTrackMap = [];
        foreach ($stations as $station) {
            $tracks = $station['tracks'];
            $total = count($tracks);
            foreach ($tracks as $ti => $track) {
                $stationTrackMap[$station['id']][$track['id']] = ['index' => $ti, 'total' => $total];
            }
        }

        // Load all train paths on this date
        $trainPaths = InfTrainPath::where('line_id', $lineId)
            ->whereIn('status', [InfTrainPath::STATUS_DRAFT, InfTrainPath::STATUS_CONFIRMED])
            ->whereHas('operatingDays', fn ($q) => $q->where('operating_date', $date))
            ->with(['stops' => fn ($q) => $q->orderBy('sort_order'), 'stops.stopType', 'stops.zuglaufmeldungType', 'railwayOperator', 'umlauf', 'vehicleType'])
            ->get();

        // In-request memoisation of physics traces, keyed by direction/vehicle/km-range/date —
        // several trains often share vehicle + route (e.g. an Umlauf running there and back),
        // so the simulation only needs to run once per unique combination per page load.
        $physicsTraceCache = [];

        // Color palette: Umlauf colors are deliberately distinct (green, blue, purple, orange, teal, lime, pink, amber)
        $colors = ['#10B981', '#3B82F6', '#8B5CF6', '#F97316', '#06B6D4', '#84CC16', '#EC4899', '#F59E0B'];
        $colorMap = [];
        $colorIndex = 0;

        $trains = [];
        $allStopMinutes = []; // For determining diagram time bounds

        foreach ($trainPaths as $path) {
            $stops = $path->stops;
            if ($stops->isEmpty()) {
                continue;
            }

            // Primary: color per Umlauf; fallback: color per EVU; last fallback: 'internal'
            if ($path->umlauf_id) {
                $colorKey = 'umlauf_'.$path->umlauf_id;
            } else {
                $colorKey = 'evu_'.($path->railway_operator_id ?? 'internal');
            }
            if (! isset($colorMap[$colorKey])) {
                $colorMap[$colorKey] = $colors[$colorIndex % count($colors)];
                $colorIndex++;
            }
            $color = $colorMap[$colorKey];

            // Build segments between consecutive stops
            $segments = [];
            $stopPoints = [];

            foreach ($stops as $stop) {
                $km = (float) ($stop->element?->km_from ?? $stop->km_position ?? 0);

                // Convert time to minutes from midnight, adjusted for 04:00 operating day start
                $arrivalMin = $stop->arrival_time
                    ? $this->timeToMinutes((string) $stop->arrival_time, $dayStartMinutes)
                    : null;
                $departureMin = $stop->departure_time
                    ? $this->timeToMinutes((string) $stop->departure_time, $dayStartMinutes)
                    : null;

                // Resolve track index for offset rendering
                $trackInfo = null;
                if ($stop->track_element_id && isset($stationTrackMap[$stop->element_id][$stop->track_element_id])) {
                    $trackInfo = $stationTrackMap[$stop->element_id][$stop->track_element_id];
                }

                // Optional add-on hooks (see docs/extension-points.md) — Schlüsselumlauf is
                // blank unless the railsky/schluessel-umlauf package is installed and
                // registers InfBuchfahrplanPdfService::$stopColumnResolver. Same source the
                // Buchfahrplan/Fdl-table use, so the diagram, Buchfahrplan and Fdl-table all
                // show identical Zuglaufmeldung/Schlüsselumlauf text for the same stop.
                $stopExtra = InfBuchfahrplanPdfService::$stopColumnResolver
                    ? (InfBuchfahrplanPdfService::$stopColumnResolver)($stop)
                    : '';

                $stopPoints[] = [
                    'km' => $km,
                    'track_index' => $trackInfo ? $trackInfo['index'] : null,
                    'track_count' => $trackInfo ? $trackInfo['total'] : 0,
                    'arrival_min' => $arrivalMin,
                    'departure_min' => $departureMin,
                    'stop_code' => $stop->stopType?->code ?? '',
                    'zlm' => $stop->zlm_text ?: ($stop->zuglaufmeldungType?->code ?? ''),
                    'schluesselumlauf' => $stopExtra,
                ];

                if ($arrivalMin !== null) {
                    $allStopMinutes[] = $arrivalMin;
                }
                if ($departureMin !== null) {
                    $allStopMinutes[] = $departureMin;
                }
            }

            // Build travel segments (departure of one stop → arrival of next)
            for ($i = 0; $i < count($stopPoints) - 1; $i++) {
                $from = $stopPoints[$i];
                $to = $stopPoints[$i + 1];

                $fromMin = $from['departure_min'] ?? $from['arrival_min'];
                $toMin = $to['arrival_min'] ?? $to['departure_min'];

                if ($fromMin !== null && $toMin !== null) {
                    $segment = [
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

                    if ($this->activeLine->usesPhysicsCalculation() && $path->vehicleType) {
                        $points = $this->resolvePhysicsSegmentPoints(
                            $path->vehicleType,
                            $from['km'],
                            $to['km'],
                            $fromMin,
                            $toMin,
                            $physicsTraceCache,
                        );
                        if ($points) {
                            $segment['points'] = $points;
                        }
                    }

                    $segments[] = $segment;
                }

                // Dwell segment (arrival → departure at same stop) = vertical line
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

            $firstSeg = $segments[0] ?? null;
            $trains[] = [
                'id' => $path->id,
                'number' => $path->train_number,
                'type' => $path->train_type,
                'status' => $path->status,
                'color' => $color,
                'evu' => $path->railwayOperator?->short_code,
                'umlauf_id' => $path->umlauf_id,
                'umlauf_name' => $path->umlauf?->name,
                'first_departure_min' => $firstSeg ? $firstSeg['y1_min'] : null,
                'segments' => $segments,
                'stops' => $stopPoints,
            ];
        }

        // Sort trains by first departure minute for consistent Umlauf legend ordering
        usort($trains, function ($a, $b) {
            return ($a['first_departure_min'] ?? 9999) <=> ($b['first_departure_min'] ?? 9999);
        });

        // Single-track conflict detection
        $singleTrackSections = InfLineSection::where('line_id', $lineId)
            ->where('is_single_track', true)
            ->with(['fromElement', 'toElement'])
            ->get();

        $conflicts = $this->detectConflicts($trains, $singleTrackSections->toArray());

        // Determine diagram bounds
        $diagramStartMin = empty($allStopMinutes) ? 0 : max(0, min($allStopMinutes) - 10);
        $diagramEndMin = empty($allStopMinutes) ? 60 * 24 : min(60 * 24, max($allStopMinutes) + 10);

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

    /**
     * Build a downsampled, time-rescaled point list for a 'travel' segment on a
     * physics_calculation line, reflecting the vehicle's actual speed profile (Langsamfahr-
     * stellen, Steigungen) instead of a straight line between departure and arrival.
     *
     * The physics trace's own net time rarely matches the scheduled (allowance-inflated,
     * possibly hand-edited) elapsed time between $fromMin/$toMin, so the time axis is
     * rescaled proportionally to keep both curve endpoints anchored to the real schedule
     * while preserving the relative shape (where the train runs slower/faster).
     *
     * Returns null (→ caller falls back to a straight line) when the simulation yields no
     * usable trace, e.g. missing km/infrastructure data.
     *
     * @param  array<string, array{trace: array, net_s: float}>  $cache  passed by reference,
     *                                                                   keyed by "{direction}:{vehicleId}:{kmFrom}:{kmTo}:{date}" and shared across all
     *                                                                   segments/trains within a single getDiagramData() call.
     * @return array<int, array{0: float, 1: float}>|null list of [km, minutes-from-day-start] points
     */
    private function resolvePhysicsSegmentPoints(
        InfVehicleType $vehicle,
        float $kmFrom,
        float $kmTo,
        int $fromMin,
        int $toMin,
        array &$cache,
    ): ?array {
        if (abs($kmTo - $kmFrom) < 0.0001) {
            return null;
        }

        $direction = $kmTo >= $kmFrom ? 'ascending' : 'descending';
        $cacheKey = "{$direction}:{$vehicle->id}:{$kmFrom}:{$kmTo}:{$this->selectedDate}";

        if (! isset($cache[$cacheKey])) {
            $service = app(InfFahrzeitberechnungService::class);
            // km_from/km_to are passed in actual travel order (not sorted) — matching how
            // InfTravelTimeResolverService calls the same service — so the returned trace is
            // already ordered from the segment's real start to its real end.
            $result = $service->calculate(
                $this->activeLine,
                $direction,
                $kmFrom,
                $kmTo,
                $vehicle,
                (float) $this->activeLine->default_allowance_percent,
                (int) $this->activeLine->default_engineering_allowance_s,
                true,
                Carbon::parse($this->selectedDate),
            );
            $trace = $result['trace'] ?? [];
            $netS = empty($trace) ? 0.0 : (float) end($trace)['time_s'];
            $cache[$cacheKey] = ['trace' => $service->downsample($trace, 25), 'net_s' => $netS];
        }

        $trace = $cache[$cacheKey]['trace'];
        $netS = $cache[$cacheKey]['net_s'];

        if (empty($trace) || $netS <= 0) {
            return null;
        }

        $scale = (($toMin - $fromMin) * 60) / $netS;

        return array_map(
            fn ($point) => [$point['km'], $fromMin + ($point['time_s'] * $scale) / 60],
            $trace,
        );
    }

    /**
     * Convert time string (H:i:s or H:i) to minutes offset from operating day start (04:00).
     * Times before 04:00 (0:00–03:59) wrap to next day (24h+).
     */
    private function timeToMinutes(string $time, int $dayStartMinutes): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));
        $totalMinutes = $h * 60 + $m;

        // If time is before operating day start (e.g. 01:00 → next day)
        if ($totalMinutes < $dayStartMinutes) {
            $totalMinutes += 24 * 60;
        }

        return $totalMinutes - $dayStartMinutes; // offset from 04:00
    }

    /**
     * Detect conflicts on single-track sections between trains going in opposite directions.
     * A conflict exists if two trains occupy the same single-track section at overlapping times.
     *
     * Times are interpolated linearly from the segment endpoints so that only the
     * time a train actually spends ON the section is compared — not the full segment duration.
     */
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

            // Find all train segments that pass through this section,
            // and interpolate the exact entry/exit times on the section.
            $passingSections = [];
            foreach ($trains as $train) {
                foreach ($train['segments'] as $seg) {
                    if ($seg['type'] !== 'travel') {
                        continue;
                    }

                    $segKmMin = min($seg['x1_km'], $seg['x2_km']);
                    $segKmMax = max($seg['x1_km'], $seg['x2_km']);

                    // Section must overlap with the segment's km range
                    if ($segKmMin >= $kmMax || $segKmMax <= $kmMin) {
                        continue;
                    }

                    // km range where segment and section actually overlap
                    $overlapMin = max($segKmMin, $kmMin);
                    $overlapMax = min($segKmMax, $kmMax);

                    // Interpolate the times the train is at the overlap boundaries.
                    // Formula: time_at_km = y1 + (km - x1) / (x2 - x1) * (y2 - y1)
                    $kmDelta = $seg['x2_km'] - $seg['x1_km'];
                    $tAtMin = $seg['y1_min'] + ($overlapMin - $seg['x1_km']) / $kmDelta * ($seg['y2_min'] - $seg['y1_min']);
                    $tAtMax = $seg['y1_min'] + ($overlapMax - $seg['x1_km']) / $kmDelta * ($seg['y2_min'] - $seg['y1_min']);

                    $passingSections[] = [
                        'train_id' => $train['id'],
                        'train_number' => $train['number'],
                        'time_min' => min($tAtMin, $tAtMax),
                        'time_max' => max($tAtMin, $tAtMax),
                        'direction' => $seg['x2_km'] > $seg['x1_km'] ? 'asc' : 'desc',
                    ];
                }
            }

            // Check for overlapping times between trains going in opposite directions
            for ($i = 0; $i < count($passingSections); $i++) {
                for ($j = $i + 1; $j < count($passingSections); $j++) {
                    $a = $passingSections[$i];
                    $b = $passingSections[$j];

                    // Conflict = opposite direction AND time overlap on section
                    if ($a['direction'] !== $b['direction']
                        && $a['time_min'] < $b['time_max']
                        && $b['time_min'] < $a['time_max']) {
                        $conflicts[] = [
                            'section_km_min' => $kmMin,
                            'section_km_max' => $kmMax,
                            'time_min' => max($a['time_min'], $b['time_min']),
                            'time_max' => min($a['time_max'], $b['time_max']),
                            'train_a' => $a['train_number'],
                            'train_b' => $b['train_number'],
                        ];
                    }
                }
            }
        }

        return $conflicts;
    }
}
