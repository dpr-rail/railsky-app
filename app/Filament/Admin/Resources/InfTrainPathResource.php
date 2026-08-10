<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfTrainPathResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Forms\Components\OperatingDaysCalendar;
use App\Forms\Components\StopsTable;
use App\Mail\BuchfahrplanMail;
use App\Models\EmailLog;
use App\Models\InfElement;
use App\Models\InfLineSection;
use App\Models\InfRailwayOperator;
use App\Models\InfSectionKey;
use App\Models\InfTimetableLocationMessage;
use App\Models\InfTimetablePrice;
use App\Models\InfTimetableStopDefault;
use App\Models\InfTrainPath;
use App\Models\InfTrainPathOrder;
use App\Models\InfVehicleType;
use App\Services\InfLineAccessService;
use App\Services\InfTravelTimeResolverService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Actions as SchemaActions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Mail;

class InfTrainPathResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?string $model = InfTrainPath::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-map';

    protected static ?int $navigationSort = 30;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.resources.train_path.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.infrastructure.resources.train_path.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.infrastructure.resources.train_path.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.group');
    }

    public static function form(Schema $schema): Schema
    {
        $stationQuery = fn (?int $excludeId = null) => ($line = app(InfLineAccessService::class)->getActiveLine())
            ? InfElement::where('line_id', $line->id)
                ->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))
                ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
                ->orderBy('km_from')
                ->get()
                ->mapWithKeys(fn ($e) => [$e->id => "{$e->code} – {$e->name}"])
            : [];

        return $schema->columns(1)->schema([
            // Zeile 1: Zugkennzeichen
            Grid::make(6)->schema([
                Forms\Components\TextInput::make('train_number')
                    ->label(t('railsky.infrastructure.train_path.labels.train_number'))->required()->maxLength(50),
                Forms\Components\Select::make('train_type')
                    ->label(t('railsky.infrastructure.labels.train_type'))
                    ->options(InfTrainPath::getTrainTypeOptions())
                    ->required()->live(),
                Forms\Components\TextInput::make('vehicle_type')
                    ->label(t('railsky.infrastructure.train_path.labels.vehicle_type'))->maxLength(100)->placeholder('z.B. VT 642'),
                Forms\Components\Select::make('vehicle_type_id')
                    ->label(t('railsky.infrastructure.train_path.labels.vehicle_type_id'))
                    ->options(fn () => InfVehicleType::active()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->visible(fn () => app(InfLineAccessService::class)->getActiveLine()?->usesPhysicsCalculation())
                    ->required(fn () => app(InfLineAccessService::class)->getActiveLine()?->usesPhysicsCalculation()),
                Forms\Components\TextInput::make('train_length_m')
                    ->label(t('railsky.infrastructure.train_path.labels.length_m'))->numeric()->step(0.1),
                Forms\Components\TextInput::make('train_weight_t')
                    ->label(t('railsky.infrastructure.train_path.labels.weight_t'))->numeric()->step(0.1),
                Forms\Components\TextInput::make('max_speed_kmh')
                    ->label(t('railsky.infrastructure.train_path.labels.max_speed_kmh'))->numeric()->minValue(1)->maxValue(300),
            ]),

            // Zeile 2: EVU + Notizen
            Grid::make(6)->schema([
                Forms\Components\Select::make('railway_operator_id')
                    ->label(t('railsky.infrastructure.train_path.labels.railway_operator'))
                    ->options(InfRailwayOperator::active()->orderBy('name')->get()->pluck('display_name', 'id'))
                    ->searchable()->required()->live(),
                Forms\Components\Select::make('order_id')
                    ->label(t('railsky.infrastructure.train_path.labels.order'))
                    ->options(fn (Get $get) => $get('railway_operator_id')
                        ? InfTrainPathOrder::where('railway_operator_id', $get('railway_operator_id'))
                            ->whereIn('status', [InfTrainPathOrder::STATUS_OPEN, InfTrainPathOrder::STATUS_OFFERED, InfTrainPathOrder::STATUS_PARTIALLY_CONFIRMED])
                            ->pluck('title', 'id')
                        : [])
                    ->searchable()->nullable(),
                Forms\Components\Textarea::make('notes')
                    ->label(t('railsky.labels.notes'))->rows(1)->columnSpan(4),
            ]),

            // Verkehrstage-Kalender (volle Breite)
            OperatingDaysCalendar::make('operating_dates')
                ->label(t('railsky.infrastructure.train_path.labels.operating_days')),

            // Von / Bis / Abfahrt für automatische Halt-Berechnung (nur beim Anlegen sichtbar)
            Grid::make(3)->schema([
                Forms\Components\Select::make('from_station_id')
                    ->label(t('railsky.infrastructure.train_path.labels.from_station'))
                    ->options(fn (Get $get) => $stationQuery((int) $get('to_station_id') ?: null))
                    ->searchable()
                    ->required(fn (\Livewire\Component $livewire) => $livewire instanceof Pages\CreateInfTrainPath)
                    ->dehydrated(false)
                    ->live()
                    ->afterStateUpdated(function (Set $set, \Livewire\Component $livewire) {
                        $set('stops_json', '[]');
                        $livewire->dispatch('stopsClear');
                    }),
                Forms\Components\Select::make('to_station_id')
                    ->label(t('railsky.infrastructure.train_path.labels.to_station'))
                    ->options(fn (Get $get) => $stationQuery((int) $get('from_station_id') ?: null))
                    ->searchable()
                    ->required(fn (\Livewire\Component $livewire) => $livewire instanceof Pages\CreateInfTrainPath)
                    ->dehydrated(false)
                    ->live()
                    ->afterStateUpdated(function (Set $set, \Livewire\Component $livewire) {
                        $set('stops_json', '[]');
                        $livewire->dispatch('stopsClear');
                    }),
                Forms\Components\TimePicker::make('initial_departure_time')
                    ->label(t('railsky.infrastructure.train_path.labels.departure_from'))
                    ->seconds(false)
                    ->required(fn (\Livewire\Component $livewire) => $livewire instanceof Pages\CreateInfTrainPath)
                    ->dehydrated(false)
                    ->hintAction(
                        Actions\Action::make('calculate_stops')
                            ->label(t('railsky.infrastructure.train_path.labels.calculate_stops'))
                            ->icon('heroicon-o-calculator')
                            ->color('info')
                            ->action(function (Get $get, Set $set, \Livewire\Component $livewire) {
                                $fromId = (int) $get('from_station_id');
                                $toId = (int) $get('to_station_id');
                                $depTime = $get('initial_departure_time');

                                if (! $fromId || ! $toId || ! $depTime) {
                                    Notification::make()->warning()
                                        ->title(__('railsky.infrastructure.train_path.messages.missing_route_input'))
                                        ->send();

                                    return;
                                }

                                // Preserve existing per-station edits so they survive recalculation
                                $existingByStation = collect(json_decode($get('stops_json') ?? '[]', true) ?: [])
                                    ->keyBy('element_id');

                                $line = app(InfLineAccessService::class)->getActiveLine();
                                if (! $line) {
                                    return;
                                }

                                $allStations = InfElement::where('line_id', $line->id)
                                    ->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))
                                    ->whereNotNull('km_from')
                                    ->orderBy('km_from')
                                    ->get(['id', 'km_from']);

                                $fromIdx = $allStations->search(fn ($e) => $e->id === $fromId);
                                $toIdx = $allStations->search(fn ($e) => $e->id === $toId);

                                if ($fromIdx === false || $toIdx === false) {
                                    return;
                                }

                                $direction = $fromIdx <= $toIdx ? 'ascending' : 'descending';

                                // Vehicle for physics-based travel time calculation (per-trasse only, no line default)
                                $vehicleTypeId = (int) $get('vehicle_type_id');
                                $vehicle = $vehicleTypeId ? InfVehicleType::find($vehicleTypeId) : null;
                                $travelTimeResolver = app(InfTravelTimeResolverService::class);
                                $requiredTravelTimesMap = [];

                                // Pre-load ZLM templates for all stations on this line
                                $zlmMessages = InfTimetableLocationMessage::where('is_active', true)
                                    ->whereIn('element_id', $allStations->pluck('id'))
                                    ->whereIn('direction', [$direction, 'both'])
                                    ->with('zuglaufmeldungType')
                                    ->orderBy('sort_order')
                                    ->get()
                                    ->keyBy('element_id');

                                // Pre-load stop-type and platform defaults per station + direction
                                $stopDefaults = InfTimetableStopDefault::where('is_active', true)
                                    ->whereIn('element_id', $allStations->pluck('id'))
                                    ->whereIn('direction', [$direction, 'both'])
                                    ->get()
                                    ->keyBy('element_id');

                                // Pre-load track elements grouped by parent station, keyed by code
                                // so we can resolve default_platform (string) → track_element_id (FK)
                                $tracksByStation = InfElement::whereIn('parent_id', $allStations->pluck('id'))
                                    ->whereHas('elementType', fn ($q) => $q->where('code', 'track'))
                                    ->get(['id', 'code', 'parent_id'])
                                    ->groupBy('parent_id')
                                    ->map(fn ($tracks) => $tracks->keyBy('code'));

                                // Schlüsselumlauf: one best key per segment, selected by km-range overlap.
                                // Each key covers one or more consecutive line sections; we compute its
                                // overall km range. For each operational-point segment we pick the ONE
                                // key whose range contains the segment midpoint (= the dominant key).
                                // If multiple keys qualify we prefer the one whose home station is
                                // closest to the segment start (in travel direction).
                                $allLineKeys = InfSectionKey::where('line_id', $line->id)
                                    ->active()
                                    ->with([
                                        'homeStation:id,km_from',
                                        'lineSections.fromElement:id,km_from',
                                        'lineSections.toElement:id,km_from',
                                    ])
                                    ->get();

                                // Build km-range index: code → ['min_km', 'max_km', 'home_km']
                                $keyRanges = [];
                                foreach ($allLineKeys as $key) {
                                    $kms = [];
                                    foreach ($key->lineSections as $ls) {
                                        if ($ls->fromElement?->km_from !== null) {
                                            $kms[] = (float) $ls->fromElement->km_from;
                                        }
                                        if ($ls->toElement?->km_from !== null) {
                                            $kms[] = (float) $ls->toElement->km_from;
                                        }
                                    }
                                    if (empty($kms)) {
                                        continue;
                                    }
                                    $keyRanges[$key->code] = [
                                        'min_km' => min($kms),
                                        'max_km' => max($kms),
                                        'home_km' => $key->homeStation?->km_from !== null
                                            ? (float) $key->homeStation->km_from : null,
                                    ];
                                }

                                // $segmentBestKeys[i] = chosen key for stationList[i]→stationList[i+1]
                                // Filled by greedy algorithm below (after $stationList is available).
                                $segmentBestKeys = [];

                                // Build station list in travel direction:
                                // For ascending (Von km < Bis km): slice ascending
                                // For descending (Von km > Bis km): slice then sort descending by km
                                $minIdx = min($fromIdx, $toIdx);
                                $maxIdx = max($fromIdx, $toIdx);
                                $slice = $allStations->slice($minIdx, $maxIdx - $minIdx + 1)->values();

                                if ($direction === 'descending') {
                                    $slice = $slice->sortByDesc('km_from')->values();
                                }
                                $stations = $slice;

                                $addMins = static function (string $time, int $minutes): string {
                                    [$h, $m] = array_map('intval', explode(':', substr($time, 0, 5)));
                                    $total = ($h * 60 + $m + $minutes) % 1440;

                                    return sprintf('%02d:%02d', intdiv($total, 60), $total % 60);
                                };

                                $stops = [];
                                $currentTime = substr($depTime, 0, 5);
                                $count = $stations->count();
                                $stationList = $stations->values(); // sequential 0…n-1 for index access

                                // ── Greedy Schlüsselumlauf ────────────────────────────────────────
                                // For each segment compute the km midpoint, then determine which keys
                                // cover it. Greedily keep the active key as long as possible; only
                                // switch when the current key no longer reaches the next segment.
                                // Among candidates for a forced switch, prefer the one with the
                                // furthest reach (maximises key hold = minimises total exchanges).
                                $numSegs = $count - 1;

                                // km midpoint per segment
                                $segMid = [];
                                for ($i = 0; $i < $numSegs; $i++) {
                                    $segMid[$i] = ((float) ($stationList[$i]->km_from ?? 0)
                                                 + (float) ($stationList[$i + 1]->km_from ?? 0)) / 2.0;
                                }

                                // For each key: first and last segment index it covers (consecutive)
                                $keySegRange = [];
                                foreach ($keyRanges as $code => $r) {
                                    $first = $last = null;
                                    for ($i = 0; $i < $numSegs; $i++) {
                                        if ($r['min_km'] <= $segMid[$i] && $r['max_km'] >= $segMid[$i]) {
                                            if ($first === null) {
                                                $first = $i;
                                            }
                                            $last = $i;
                                        }
                                    }
                                    if ($first !== null) {
                                        $keySegRange[$code] = ['first' => $first, 'last' => $last];
                                    }
                                }

                                // Greedy assignment
                                $activeKey = null;
                                for ($i = 0; $i < $numSegs; $i++) {
                                    // Keep current key if it still covers this segment
                                    if ($activeKey !== null
                                        && isset($keySegRange[$activeKey])
                                        && $keySegRange[$activeKey]['last'] >= $i) {
                                        $segmentBestKeys[$i] = $activeKey;

                                        continue;
                                    }
                                    // Must switch: find candidates covering segment $i
                                    $candidates = array_filter(
                                        $keySegRange,
                                        fn ($r) => $r['first'] <= $i && $r['last'] >= $i
                                    );
                                    if (empty($candidates)) {
                                        $segmentBestKeys[$i] = null;
                                        $activeKey = null;

                                        continue;
                                    }
                                    // Primary: most total sections covered (last−first+1 desc)
                                    // Secondary: furthest reach (last desc)
                                    // Tertiary: home station closest to segment start
                                    $startKm = (float) ($stationList[$i]->km_from ?? 0);
                                    uksort($candidates, function ($a, $b) use ($candidates, $keyRanges, $startKm) {
                                        $covA = $candidates[$a]['last'] - $candidates[$a]['first'] + 1;
                                        $covB = $candidates[$b]['last'] - $candidates[$b]['first'] + 1;
                                        if ($covB !== $covA) {
                                            return $covB <=> $covA;
                                        }
                                        $reachDiff = $candidates[$b]['last'] <=> $candidates[$a]['last'];
                                        if ($reachDiff !== 0) {
                                            return $reachDiff;
                                        }
                                        $da = isset($keyRanges[$a]['home_km']) && $keyRanges[$a]['home_km'] !== null
                                            ? abs($keyRanges[$a]['home_km'] - $startKm) : PHP_FLOAT_MAX;
                                        $db = isset($keyRanges[$b]['home_km']) && $keyRanges[$b]['home_km'] !== null
                                            ? abs($keyRanges[$b]['home_km'] - $startKm) : PHP_FLOAT_MAX;

                                        return $da <=> $db ?: strcmp($a, $b);
                                    });
                                    $activeKey = array_key_first($candidates);
                                    $segmentBestKeys[$i] = $activeKey;
                                }

                                foreach ($stationList as $idx => $station) {
                                    if ($idx === 0) {
                                        $arrival = null;
                                        $departure = $currentTime;
                                    } else {
                                        $prev = $stationList[$idx - 1];
                                        $tMins = $travelTimeResolver->resolveSegmentMinutes($line, $prev, $station, $direction, $vehicle);
                                        $requiredTravelTimesMap["{$prev->id}:{$station->id}"] = $tMins;
                                        $arrival = $addMins($currentTime, $tMins);

                                        if ($idx === $count - 1) {
                                            $departure = null;
                                            $currentTime = $arrival;
                                        } else {
                                            $departure = $addMins($arrival, 1);
                                            $currentTime = $departure;
                                        }
                                    }

                                    $zlmText = $zlmMessages->get($station->id)?->zuglaufmeldungType?->code;
                                    $default = $stopDefaults->get($station->id);

                                    // Resolve default track element: find child track whose code = default_platform
                                    $defaultPlatform = $default?->default_platform;
                                    $defaultTrackId = null;
                                    if ($defaultPlatform) {
                                        $defaultTrackId = (string) ($tracksByStation->get($station->id)?->get($defaultPlatform)?->id ?? '');
                                    }

                                    // Schlüsselumlauf: one key per segment, show only transition
                                    $prevKey = $idx > 0 ? ($segmentBestKeys[$idx - 1] ?? null) : null;
                                    $nextKey = $idx < $count - 1 ? ($segmentBestKeys[$idx] ?? null) : null;

                                    $skParts = [];
                                    if ($nextKey !== null && $nextKey !== $prevKey) {
                                        $skParts[] = "$nextKey nehmen";
                                    }
                                    if ($prevKey !== null && $prevKey !== $nextKey) {
                                        $skParts[] = "$prevKey abgeben";
                                    }
                                    if ($prevKey !== null && $prevKey === $nextKey) {
                                        $skParts[] = "$prevKey behalten";
                                    }

                                    $stops[] = [
                                        'element_id' => $station->id,
                                        'arrival_time' => $arrival,
                                        'departure_time' => $departure,
                                        'stop_type_id' => $existingByStation->has((string) $station->id)
                                            ? ($existingByStation->get((string) $station->id)['stop_type_id'] ?? null)
                                            : ($default?->stop_type_id ? (string) $default->stop_type_id : null),
                                        'zlm_text' => $zlmText,
                                        'schluessel_umlauf' => $skParts ? implode(', ', $skParts) : null,
                                        'platform' => $default?->default_platform,
                                        'track_element_id' => $defaultTrackId ?: null,
                                        'vor_trapeztafel' => false,
                                        'bemerkung' => $existingByStation->get((string) $station->id)['bemerkung'] ?? null,
                                        'sort_order' => $idx + 1,
                                    ];
                                }

                                // ── Single-track conflict check (delegates to static helper) ──────
                                $excludeId = property_exists($livewire, 'record') ? ($livewire->record?->id ?? null) : null;
                                $conflictResult = static::computeConflictsForStops($stops, $line->id, $excludeId);
                                // Get stops back with any injected bemerkung notes
                                $stops = json_decode($conflictResult['pending_stops_json'], true);
                                if ($conflictResult['shift_earlier'] > 0) {
                                    // Show conflict info as toast notification instead of modal
                                    // (mountAction from form actions causes infinite loops in Filament 4)
                                    \Log::info('calculate_stops: Conflict detected', [
                                        'shift_earlier' => $conflictResult['shift_earlier'],
                                    ]);
                                    Notification::make()
                                        ->warning()
                                        ->title(__('railsky.infrastructure.train_path.messages.crossing_conflict_detected'))
                                        ->body($conflictResult['result']."\n\n".__('railsky.infrastructure.train_path.help.check_conflicts_hint'))
                                        ->persistent()
                                        ->send();
                                }
                                // ──────────────────────────────────────────────────────────────────

                                if ($travelTimeResolver->usesFixedTemplateFallback($line, $vehicle)) {
                                    Notification::make()
                                        ->warning()
                                        ->title(__('railsky.infrastructure.train_path.messages.no_vehicle_for_physics_calculation'))
                                        ->send();
                                }

                                $json = json_encode($stops);
                                $set('stops_json', $json);
                                $livewire->dispatch('stopsCalculated', json: $json, requiredTravelTimesMap: $requiredTravelTimesMap);
                            })
                    ),
            ]),

            // "Konflikte prüfen" button directly above the stops table.
            // Uses the same 2-step event approach as auto-opening: store data → dispatch event → listener mounts modal.
            // mountAction() doesn't work reliably from form schema actions.
            SchemaActions::make([
                Actions\Action::make('show_conflict_modal')
                    ->label(t('railsky.infrastructure.train_path.labels.check_conflicts'))
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('warning')
                    ->action(function (Get $get, \Livewire\Component $livewire): void {
                        $stops = json_decode($get('stops_json') ?? '[]', true) ?: [];
                        $line = app(InfLineAccessService::class)->getActiveLine();
                        if (count($stops) < 2 || ! $line) {
                            Notification::make()->warning()
                                ->title(__('railsky.infrastructure.train_path.messages.please_calculate_route_first'))
                                ->send();

                            return;
                        }

                        $excludeId = $livewire instanceof Pages\EditInfTrainPath
                            ? $livewire->record?->id
                            : null;

                        $conflictData = static::computeConflictsForStops($stops, $line->id, $excludeId);

                        // Two-step approach: store data + dispatch event to self
                        \Log::info('show_conflict_modal: Dispatching event', [
                            'shift_earlier' => $conflictData['shift_earlier'],
                            'component_class' => get_class($livewire),
                        ]);
                        $livewire->pendingConflictData = $conflictData;
                        $livewire->dispatch('openConflictModal')->self();
                    }),
            ])->hidden(function (\Livewire\Component $livewire) {
                // Only show on Create or Edit page
                if (! ($livewire instanceof Pages\CreateInfTrainPath || $livewire instanceof Pages\EditInfTrainPath)) {
                    return true;
                }
                // Hide when no stops exist yet
                $stopsJson = $livewire->data['stops_json'] ?? '[]';
                $stops = json_decode($stopsJson, true) ?: [];

                return count($stops) < 1;
            }),

            // Halte als HTML-Tabelle (volle Breite, keine Karten)
            StopsTable::make('stops_json')
                ->label(t('railsky.infrastructure.train_path.labels.stops')),

            // Umlauf-Verknüpfung (nur auf Edit-Seite)
            Section::make(__('railsky.infrastructure.train_path.sections.umlauf'))
                ->collapsible()
                ->compact()
                ->schema([
                    Forms\Components\Placeholder::make('current_umlauf')
                        ->label(t('railsky.infrastructure.train_path.labels.current_umlauf'))
                        ->content(fn ($record) => $record?->umlauf?->name
                            ? $record->umlauf->name
                            : ($record?->umlauf_id
                                ? __('railsky.infrastructure.train_path.labels.umlauf_number', ['id' => $record->umlauf_id])
                                : __('railsky.infrastructure.train_path.labels.no_umlauf'))),

                    Forms\Components\Select::make('link_to_train_path_id')
                        ->label(t('railsky.infrastructure.train_path.labels.link_train_path'))
                        ->options(function ($record) {
                            if (! $record) {
                                return [];
                            }
                            $myDates = $record->operatingDays->pluck('operating_date')->toArray();

                            return InfTrainPath::where('id', '!=', $record->id)
                                ->where('line_id', $record->line_id)
                                ->where('railway_operator_id', $record->railway_operator_id)
                                ->whereHas('operatingDays', fn ($q) => $q->whereIn('operating_date', $myDates))
                                ->with(['operatingDays', 'umlauf'])
                                ->get()
                                ->mapWithKeys(fn ($p) => [
                                    $p->id => $p->train_number.' ('
                                        .$p->operatingDays->pluck('operating_date')->join(', ').')'
                                        .($p->umlauf ? ' [Umlauf: '.($p->umlauf->name ?? "#{$p->umlauf_id}").']' : ''),
                                ]);
                        })
                        ->searchable()
                        ->placeholder(__('railsky.infrastructure.train_path.labels.select_train_path_placeholder'))
                        ->helperText(t('railsky.infrastructure.train_path.help.link_train_path_hint'))
                        ->dehydrated(false),
                ])
                ->hiddenOn('create'),

            // Entgelt (eingeklappt) — nur lesende Anzeige, Preise kommen aus der Preiskonfiguration
            Section::make(__('railsky.infrastructure.train_path.sections.fee'))->collapsed()->compact()->schema([
                Grid::make(2)->schema([
                    Forms\Components\TextInput::make('total_km')
                        ->label(t('railsky.infrastructure.train_path.labels.total_km'))
                        ->disabled()
                        ->dehydrated(false)
                        ->placeholder('—'),
                    Forms\Components\TextInput::make('total_price')
                        ->label(t('railsky.infrastructure.train_path.labels.total_fee'))
                        ->disabled()
                        ->dehydrated(false)
                        ->prefix('€')
                        ->placeholder(__('railsky.infrastructure.train_path.help.total_fee_pending')),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query, $livewire) {
                $query->where('line_id', app(InfLineAccessService::class)->getActiveLine()?->id)
                    ->with([
                        'stops' => fn ($q) => $q->orderBy('sort_order'),
                        'stops.element' => fn ($q) => $q->select(['id', 'code', 'name']),
                        'operatingDays' => fn ($q) => $q->select(['train_path_id', 'operating_date'])->orderBy('operating_date'),
                    ])
                    ->withCount('operatingDays');

                if (property_exists($livewire, 'filterDate') && $livewire->filterDate) {
                    $query->whereHas('operatingDays', fn ($q) => $q->where('operating_date', $livewire->filterDate));
                }

                return $query;
            })
            ->columns([
                Tables\Columns\TextColumn::make('train_number')
                    ->label(t('railsky.infrastructure.train_path.labels.train_number_short'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('train_type')
                    ->label(t('railsky.infrastructure.labels.type'))
                    ->formatStateUsing(fn ($state) => InfTrainPath::getTrainTypeOptions()[$state] ?? $state),
                Tables\Columns\TextColumn::make('vehicle_type')
                    ->label(t('railsky.infrastructure.train_path.labels.vehicle'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('start_station')
                    ->label(t('railsky.infrastructure.train_path.labels.start'))
                    ->getStateUsing(fn ($record) => $record->stops->first()?->element?->code ?? '–'),
                Tables\Columns\TextColumn::make('departure')
                    ->label(t('railsky.infrastructure.train_path.labels.departure'))
                    ->getStateUsing(fn ($record) => $record->stops->first()?->departure_time
                        ? substr($record->stops->first()->departure_time, 0, 5)
                        : '–'),
                Tables\Columns\TextColumn::make('end_station')
                    ->label(t('railsky.infrastructure.train_path.labels.destination'))
                    ->getStateUsing(fn ($record) => $record->stops->sortBy('sort_order')->last()?->element?->code ?? '–'),
                Tables\Columns\TextColumn::make('railwayOperator.short_code')
                    ->label(t('railsky.infrastructure.train_path.labels.railway_operator_short'))
                    ->placeholder('–'),
                Tables\Columns\TextColumn::make('operating_days_info')
                    ->label(t('railsky.infrastructure.train_path.labels.operating_days'))
                    ->getStateUsing(function ($record) {
                        $count = $record->operating_days_count ?? 0;
                        if ($count === 0) {
                            return '–';
                        }
                        $first = $record->operatingDays->first()?->operating_date;
                        if (! $first) {
                            return (string) $count;
                        }
                        $date = $first instanceof \Carbon\Carbon ? $first : \Carbon\Carbon::parse($first);

                        return "{$count} (ab {$date->format('d.m.Y')})";
                    }),
                Tables\Columns\BadgeColumn::make('status')
                    ->label(t('railsky.labels.status'))
                    ->colors([
                        'gray' => 'draft',
                        'warning' => 'requested',
                        'success' => 'confirmed',
                        'danger' => ['rejected', 'cancelled'],
                    ])
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'draft' => __('railsky.timetable.path_status.draft'),
                        'requested' => __('railsky.timetable.path_status.requested'),
                        'confirmed' => __('railsky.timetable.path_status.confirmed'),
                        'rejected' => __('railsky.timetable.path_status.rejected'),
                        'cancelled' => __('railsky.timetable.path_status.cancelled'),
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('total_price')
                    ->label(t('railsky.infrastructure.train_path.sections.fee'))
                    ->money('EUR')
                    ->placeholder('–'),
                Tables\Columns\IconColumn::make('travel_time_warning')
                    ->label(t('railsky.infrastructure.train_path.labels.travel_time_warning'))
                    ->icon(fn (?string $state): ?string => match ($state) {
                        'underrun' => 'heroicon-o-no-symbol',
                        'overrun' => 'heroicon-o-exclamation-triangle',
                        default => null,
                    })
                    ->color(fn (?string $state): ?string => match ($state) {
                        'underrun' => 'danger',
                        'overrun' => 'warning',
                        default => null,
                    })
                    ->tooltip(fn ($record) => $record->travel_time_warning_notes),
            ])
            ->defaultSort('train_number')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => __('railsky.timetable.path_status.draft'),
                        'requested' => __('railsky.timetable.path_status.requested'),
                        'confirmed' => __('railsky.timetable.path_status.confirmed'),
                        'rejected' => __('railsky.timetable.path_status.rejected'),
                        'cancelled' => __('railsky.timetable.path_status.cancelled'),
                    ]),
                Tables\Filters\SelectFilter::make('train_type')
                    ->options(InfTrainPath::getTrainTypeOptions()),
            ])
            ->recordActions([
                Actions\Action::make('request')
                    ->label(t('railsky.infrastructure.train_path.labels.request'))
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->visible(fn (InfTrainPath $record) => $record->status === InfTrainPath::STATUS_DRAFT)
                    ->action(fn (InfTrainPath $record) => $record->updateQuietly(['status' => InfTrainPath::STATUS_REQUESTED])),
                Actions\Action::make('confirm')
                    ->label(t('railsky.infrastructure.train_path.labels.confirm'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (InfTrainPath $record) => $record->status === InfTrainPath::STATUS_REQUESTED)
                    ->action(function (InfTrainPath $record) {
                        $record->updateQuietly([
                            'status' => InfTrainPath::STATUS_CONFIRMED,
                            'confirmed_at' => now(),
                            'confirmed_by_id' => auth()->id(),
                        ]);
                        // Always recalculate price from config (no manual override allowed)
                        $priceConfig = InfTimetablePrice::findForLine($record->line_id, $record->train_type);
                        if ($priceConfig) {
                            $record->updateQuietly(['price_per_km' => $priceConfig->price_per_km]);
                            $record->recalculateTotalKm();
                        }
                        Notification::make()->success()->title(__('railsky.infrastructure.train_path.messages.confirmed'))->send();
                    }),
                Actions\Action::make('reject')
                    ->label(t('railsky.infrastructure.train_path.labels.reject'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (InfTrainPath $record) => $record->status === InfTrainPath::STATUS_REQUESTED)
                    ->form([
                        Forms\Components\Textarea::make('rejected_reason')
                            ->label(t('railsky.infrastructure.train_path.labels.rejection_reason'))
                            ->required(),
                    ])
                    ->action(function (InfTrainPath $record, array $data) {
                        $record->updateQuietly([
                            'status' => InfTrainPath::STATUS_REJECTED,
                            'rejected_reason' => $data['rejected_reason'],
                        ]);
                        Notification::make()->warning()->title(__('railsky.infrastructure.train_path.messages.rejected'))->send();
                    }),
                Actions\Action::make('buchfahrplan_pdf')
                    ->label(t('railsky.infrastructure.train_path.labels.buchfahrplan_pdf'))
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->url(fn (InfTrainPath $record) => route('timetable.buchfahrplan.pdf', $record))
                    ->openUrlInNewTab(),
                Actions\Action::make('send_buchfahrplan')
                    ->label(t('railsky.infrastructure.train_path.labels.send_by_email'))
                    ->icon('heroicon-o-envelope')
                    ->color('info')
                    ->visible(fn (InfTrainPath $record) => $record->railwayOperator?->email !== null)
                    ->form([
                        Forms\Components\TextInput::make('recipient_email')
                            ->label(t('railsky.infrastructure.train_path.labels.recipient_email'))
                            ->email()
                            ->required()
                            ->default(fn (InfTrainPath $record) => $record->railwayOperator?->email),
                        Forms\Components\Textarea::make('message')
                            ->label(t('railsky.infrastructure.train_path.labels.message_optional'))
                            ->rows(3),
                    ])
                    ->action(function (InfTrainPath $record, array $data) {
                        $recipient = $data['recipient_email'];
                        $subject = "Buchfahrplan Zug {$record->train_number}".($record->line?->name ? " · {$record->line->name}" : '');

                        try {
                            Mail::to($recipient)->send(new BuchfahrplanMail($record, $data['message'] ?? ''));

                            EmailLog::record(
                                subject: $subject,
                                recipientEmail: $recipient,
                                mailatableType: BuchfahrplanMail::class,
                                related: $record,
                                attachmentNames: ["Buchfahrplan_{$record->train_number}.pdf"],
                                bodyPreview: $data['message'] ?? null,
                            );

                            Notification::make()
                                ->success()
                                ->title(__('railsky.infrastructure.train_path.messages.buchfahrplan_sent'))
                                ->body(__('railsky.infrastructure.train_path.messages.sent_to', ['recipient' => $recipient]))
                                ->send();
                        } catch (\Throwable $e) {
                            EmailLog::recordFailure(
                                subject: $subject,
                                recipientEmail: $recipient,
                                errorMessage: $e->getMessage(),
                                mailatableType: BuchfahrplanMail::class,
                                related: $record,
                            );

                            Notification::make()
                                ->danger()
                                ->title(__('railsky.infrastructure.train_path.messages.send_failed'))
                                ->body($e->getMessage())
                                ->send();
                        }
                    }),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** Shifts all stop times of a train path by $deltaMinutes (positive = later, negative = earlier). */
    public static function shiftTrainStops(InfTrainPath $record, int $deltaMinutes): void
    {
        foreach ($record->stops()->get() as $stop) {
            $shift = static function (?string $t, int $d): ?string {
                if (! $t) {
                    return null;
                }
                [$h, $m] = array_map('intval', explode(':', substr($t, 0, 5)));
                $total = (($h * 60 + $m + $d) % 1440 + 1440) % 1440;

                return sprintf('%02d:%02d', intdiv($total, 60), $total % 60);
            };
            $stop->update([
                'arrival_time' => $shift($stop->arrival_time ? substr((string) $stop->arrival_time, 0, 5) : null, $deltaMinutes),
                'departure_time' => $shift($stop->departure_time ? substr((string) $stop->departure_time, 0, 5) : null, $deltaMinutes),
            ]);
        }
    }

    /** Shifts all stop times in an in-memory stops array by $deltaMinutes (used on Create page). */
    public static function shiftStopsArray(array $stops, int $deltaMinutes): array
    {
        $shift = static function (?string $t, int $d): ?string {
            if (! $t) {
                return null;
            }
            [$h, $m] = array_map('intval', explode(':', substr($t, 0, 5)));
            $total = (($h * 60 + $m + $d) % 1440 + 1440) % 1440;

            return sprintf('%02d:%02d', intdiv($total, 60), $total % 60);
        };

        return array_map(fn ($s) => array_merge($s, [
            'arrival_time' => $shift($s['arrival_time'] ?: null, $deltaMinutes),
            'departure_time' => $shift($s['departure_time'] ?: null, $deltaMinutes),
        ]), $stops);
    }

    /**
     * Removes conflict notes (parts starting with "⚠ Kreuzung") from stop bemerkung fields.
     * Call before re-running computeConflictsForStops to prevent stale duplicate notes.
     */
    public static function clearConflictNotes(array $stops): array
    {
        return array_map(function (array $stop) {
            $bemerkung = $stop['bemerkung'] ?? '';
            if (! $bemerkung) {
                return $stop;
            }
            $parts = array_filter(
                array_map('trim', explode(';', $bemerkung)),
                fn ($p) => ! str_starts_with($p, '⚠ Kreuzung')
            );
            $stop['bemerkung'] = implode('; ', $parts) ?: null;

            return $stop;
        }, $stops);
    }

    /**
     * Checks an in-memory stops array against single-track sections on the line.
     * Injects conflict notes into stop bemerkung fields.
     * Returns data structured for mountAction('check_conflicts_create', $result):
     *   result, shift_earlier, shift_later, conflicts_json, pending_stops_json
     */
    public static function computeConflictsForStops(array $stops, int $lineId, ?int $excludeTrainId = null): array
    {
        $empty = fn (string $msg) => [
            'result' => $msg,
            'shift_earlier' => 0,
            'shift_later' => 0,
            'conflicts_json' => '[]',
            'pending_stops_json' => json_encode($stops),
        ];

        if (count($stops) < 2) {
            return $empty('Zu wenige Halte für Konfliktprüfung.');
        }

        $elemData = InfElement::where('line_id', $lineId)
            ->whereNotNull('km_from')
            ->get(['id', 'km_from', 'code', 'name']);
        $elemKmMap = $elemData->pluck('km_from', 'id');
        $elemLabelMap = $elemData->mapWithKeys(fn ($e) => [$e->id => ($e->code ?: $e->name) ?? '?']);

        $toMins = static function (string $t): int {
            [$h, $m] = array_map('intval', explode(':', substr($t, 0, 5)));
            $total = $h * 60 + $m;
            if ($total < 4 * 60) {
                $total += 24 * 60;
            }

            return $total;
        };

        // Formats an absolute minute value (may exceed 1440 for overnight) as HH:MM
        $fmtMins = static function (int $mins): string {
            $m = (($mins % 1440) + 1440) % 1440;

            return sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        };

        $ourSegs = [];
        for ($i = 0; $i < count($stops) - 1; $i++) {
            $fKm = (float) ($elemKmMap[$stops[$i]['element_id']] ?? 0);
            $tKm = (float) ($elemKmMap[$stops[$i + 1]['element_id']] ?? 0);
            $ts = $stops[$i]['departure_time'] ?: ($stops[$i]['arrival_time'] ?: null);
            $te = $stops[$i + 1]['arrival_time'] ?: ($stops[$i + 1]['departure_time'] ?: null);
            if (! $ts || ! $te) {
                continue;
            }
            $ourSegs[] = [
                'from_idx' => $i,
                'to_idx' => $i + 1,
                'km_min' => min($fKm, $tKm),
                'km_max' => max($fKm, $tKm),
                'dir' => $tKm > $fKm ? 'asc' : 'desc',
                't_start' => $toMins($ts),
                't_end' => $toMins($te),
            ];
        }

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
            return $empty('✓ Keine eingleisigen Abschnitte auf dieser Linie definiert.');
        }

        $existingTrains = InfTrainPath::where('line_id', $lineId)
            ->whereIn('status', [InfTrainPath::STATUS_DRAFT, InfTrainPath::STATUS_REQUESTED, InfTrainPath::STATUS_CONFIRMED])
            ->when($excludeTrainId, fn ($q) => $q->where('id', '!=', $excludeTrainId))
            ->with(['stops' => fn ($q) => $q->orderBy('sort_order')
                ->select(['id', 'train_path_id', 'element_id', 'arrival_time', 'departure_time', 'sort_order'])])
            ->get(['id', 'train_number', 'line_id']);

        $conflictMessages = [];
        $maxShiftEarlier = 0;
        $maxShiftEarlierData = [];
        $maxShiftLater = 0;
        $maxShiftLaterData = [];
        $conflictsByTrain = [];

        foreach ($existingTrains as $existing) {
            $existStops = $existing->stops;
            if ($existStops->count() < 2) {
                continue;
            }

            $exSegs = [];
            for ($si = 0; $si < $existStops->count() - 1; $si++) {
                $fId = $existStops[$si]->element_id;
                $tId = $existStops[$si + 1]->element_id;
                $fKm = (float) ($elemKmMap[$fId] ?? 0);
                $tKm = (float) ($elemKmMap[$tId] ?? 0);
                if ($fKm === 0.0 && $tKm === 0.0) {
                    continue;
                }
                $ts = $existStops[$si]->departure_time
                    ? substr((string) $existStops[$si]->departure_time, 0, 5)
                    : ($existStops[$si]->arrival_time ? substr((string) $existStops[$si]->arrival_time, 0, 5) : null);
                $te = $existStops[$si + 1]->arrival_time
                    ? substr((string) $existStops[$si + 1]->arrival_time, 0, 5)
                    : ($existStops[$si + 1]->departure_time ? substr((string) $existStops[$si + 1]->departure_time, 0, 5) : null);
                if (! $ts || ! $te) {
                    continue;
                }
                $exSegs[] = [
                    'km_min' => min($fKm, $tKm),
                    'km_max' => max($fKm, $tKm),
                    'dir' => $tKm > $fKm ? 'asc' : 'desc',
                    't_start' => $toMins($ts),
                    't_end' => $toMins($te),
                    'from_label' => $elemLabelMap[$fId] ?? '?',
                ];
            }

            foreach ($ourSegs as $our) {
                foreach ($exSegs as $ex) {
                    if ($our['dir'] === $ex['dir']) {
                        continue;
                    }
                    if ($our['km_max'] <= $ex['km_min'] || $our['km_min'] >= $ex['km_max']) {
                        continue;
                    }
                    if ($our['t_end'] <= $ex['t_start'] || $our['t_start'] >= $ex['t_end']) {
                        continue;
                    }
                    $kmOvMin = max($our['km_min'], $ex['km_min']);
                    $kmOvMax = min($our['km_max'], $ex['km_max']);
                    foreach ($stBands as $band) {
                        if ($band['min_km'] < $kmOvMax && $band['max_km'] > $kmOvMin) {
                            $se = $our['t_end'] - $ex['t_start'] + 1;
                            $sl = $ex['t_end'] - $our['t_start'] + 1;
                            $ourFromLabel = $elemLabelMap[$stops[$our['from_idx']]['element_id'] ?? 0] ?? '?';
                            $ourToLabel = $elemLabelMap[$stops[$our['to_idx']]['element_id'] ?? 0] ?? '?';

                            // Kreuzungsbahnhof (Betriebsstelle, nicht Abschnitt):
                            // — eigene Trasse früher / Gegenzug später:
                            //   eigene Trasse fährt zuerst durch → Gegenzug wartet an SEINER
                            //   Einfahrt = unserem Ausfahrtspunkt → Kreuzung in ourToLabel
                            // — eigene Trasse später / Gegenzug früher:
                            //   Gegenzug fährt zuerst durch → eigene Trasse wartet an ihrer
                            //   Einfahrt = ourFromLabel → Kreuzung in ourFromLabel
                            $crossingStationEarlier = $ourToLabel;   // shift own earlier / conflict later
                            $crossingStationLater = $ourFromLabel; // shift own later   / conflict earlier

                            if ($se > $maxShiftEarlier) {
                                $maxShiftEarlier = $se;
                                $maxShiftEarlierData = [
                                    'from_label' => $ourFromLabel,
                                    'old_time' => $fmtMins($our['t_start']),
                                    'new_time' => $fmtMins($our['t_start'] - $se),
                                    'crossing' => $crossingStationEarlier,
                                ];
                            }
                            if ($sl > $maxShiftLater) {
                                $maxShiftLater = $sl;
                                $maxShiftLaterData = [
                                    'from_label' => $ourFromLabel,
                                    'old_time' => $fmtMins($our['t_start']),
                                    'new_time' => $fmtMins($our['t_start'] + $sl),
                                    'crossing' => $crossingStationLater,
                                ];
                            }
                            $tid = $existing->id;
                            if (! isset($conflictsByTrain[$tid])) {
                                $conflictsByTrain[$tid] = [
                                    'train_id' => $tid,
                                    'train_number' => $existing->train_number,
                                    'shift_to_later' => 0,
                                    'shift_to_earlier' => 0,
                                    'crossing_later_station' => $crossingStationEarlier,
                                    'crossing_earlier_station' => $crossingStationLater,
                                    'their_from_label' => $ex['from_label'],
                                    'their_from_time' => $fmtMins($ex['t_start']),
                                ];
                            }
                            if ($se > $conflictsByTrain[$tid]['shift_to_later']) {
                                $conflictsByTrain[$tid]['shift_to_later'] = $se;
                                $conflictsByTrain[$tid]['crossing_later_station'] = $crossingStationEarlier;
                                $conflictsByTrain[$tid]['their_from_label'] = $ex['from_label'];
                                $conflictsByTrain[$tid]['their_from_time'] = $fmtMins($ex['t_start']);
                            }
                            if ($sl > $conflictsByTrain[$tid]['shift_to_earlier']) {
                                $conflictsByTrain[$tid]['shift_to_earlier'] = $sl;
                                $conflictsByTrain[$tid]['crossing_earlier_station'] = $crossingStationLater;
                            }
                            $msg = "⚠ Kreuzung mit Zug {$existing->train_number}: {$ourFromLabel}→{$ourToLabel} (eingleisig {$band['from_label']}–{$band['to_label']}) — {$se} Min. früher oder {$sl} Min. später";
                            $short = "⚠ Kreuzung Zug {$existing->train_number}: {$ourFromLabel}→{$ourToLabel}";
                            if (! in_array($msg, $conflictMessages)) {
                                $conflictMessages[] = $msg;
                            }
                            // Inject note into stop bemerkung
                            $prev = $stops[$our['to_idx']]['bemerkung'] ?? '';
                            if (! str_contains($prev, $short)) {
                                $stops[$our['to_idx']]['bemerkung'] = $prev ? "$prev; $short" : $short;
                            }
                            break;
                        }
                    }
                }
            }
        }

        if (empty($conflictMessages)) {
            return $empty('✓ Keine Kreuzungskonflikte gefunden.');
        }

        return [
            'result' => implode("\n", $conflictMessages),
            'shift_earlier' => $maxShiftEarlier,
            'shift_earlier_from_label' => $maxShiftEarlierData['from_label'] ?? '',
            'shift_earlier_old_time' => $maxShiftEarlierData['old_time'] ?? '',
            'shift_earlier_new_time' => $maxShiftEarlierData['new_time'] ?? '',
            'shift_earlier_crossing' => $maxShiftEarlierData['crossing'] ?? '',
            'shift_later' => $maxShiftLater,
            'shift_later_from_label' => $maxShiftLaterData['from_label'] ?? '',
            'shift_later_old_time' => $maxShiftLaterData['old_time'] ?? '',
            'shift_later_new_time' => $maxShiftLaterData['new_time'] ?? '',
            'shift_later_crossing' => $maxShiftLaterData['crossing'] ?? '',
            'conflicts_json' => json_encode(array_values($conflictsByTrain)),
            'pending_stops_json' => json_encode($stops),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfTrainPaths::route('/'),
            'create' => Pages\CreateInfTrainPath::route('/create'),
            'edit' => Pages\EditInfTrainPath::route('/{record}/edit'),
        ];
    }
}
