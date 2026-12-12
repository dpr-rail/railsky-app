<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfElement;
use App\Models\InfLine;
use App\Models\InfVehicleType;
use App\Services\InfFahrzeitberechnungService;
use App\Services\InfLineAccessService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

/**
 * Interactive travel time calculation page (Fahrzeitrechnung).
 * Standalone — not connected to train paths/timetables in this phase.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfFahrzeitberechnungPage extends Page
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?int $navigationSort = 35;

    protected string $view = 'filament.admin.pages.inf-fahrzeit-berechnung';

    // --- Input properties ---
    public ?int $lineId = null;

    public ?int $fromElementId = null;

    public ?int $toElementId = null;

    public ?int $vehicleTypeId = null;

    public string $calculationDate = '';

    public float $allowancePercent = 3.0;

    public int $engineeringAllowanceS = 0;

    public bool $includeRestrictions = true;

    // --- Result properties ---
    public array $segmentTable = [];

    public array $speedElements = [];

    public array $summary = [];

    /** Chart payload of the last calculation, rendered into the page for the Plotly script. */
    public array $chartData = [];

    public bool $isCalculating = false;

    public ?string $errorMessage = null;

    public bool $hasResult = false;

    public ?InfLine $activeLine = null;

    // --- Derived data for selects ---
    public array $operationalPointsForSelect = [];

    public array $vehicleTypesForSelect = [];

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return 'heroicon-o-calculator';
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.vehicle_types.fahrzeit.navigation_label');
    }

    public function getTitle(): string
    {
        return __('railsky.vehicle_types.fahrzeit.navigation_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.group');
    }

    public function mount(): void
    {
        $this->calculationDate = now()->toDateString();

        // The line comes exclusively from the globally active line (set via the
        // user-menu switcher) — this page never offers its own independent picker.
        $lineAccessService = app(InfLineAccessService::class);
        $this->activeLine = $lineAccessService->getActiveLine();

        if ($this->activeLine) {
            $this->lineId = $this->activeLine->id;
            $this->loadOperationalPoints();
        }

        $this->vehicleTypesForSelect = InfVehicleType::active()
            ->orderBy('code')
            ->get()
            ->mapWithKeys(fn ($v) => [$v->id => $v->code.' – '.$v->name])
            ->toArray();
    }

    public function updatedFromElementId(): void
    {
        $this->resetResult();
    }

    public function updatedToElementId(): void
    {
        $this->resetResult();
    }

    public function updatedVehicleTypeId(): void
    {
        $this->resetResult();
    }

    public function calculate(): void
    {
        $this->validate([
            'lineId' => 'required|integer',
            'fromElementId' => 'required|integer|different:toElementId',
            'toElementId' => 'required|integer',
            'vehicleTypeId' => 'required|integer',
            'allowancePercent' => 'required|numeric|min:0|max:50',
            'engineeringAllowanceS' => 'required|integer|min:0',
        ]);

        $this->isCalculating = true;
        $this->errorMessage = null;
        $this->hasResult = false;

        try {
            $line = InfLine::findOrFail($this->lineId);
            $vehicle = InfVehicleType::findOrFail($this->vehicleTypeId);
            $from = InfElement::findOrFail($this->fromElementId);
            $to = InfElement::findOrFail($this->toElementId);

            // Derive direction from km positions — no manual selection needed
            $kmFrom = (float) $from->km_from;
            $kmTo = (float) $to->km_from;
            $direction = $kmFrom <= $kmTo ? 'ascending' : 'descending';

            /** @var InfFahrzeitberechnungService $service */
            $service = app(InfFahrzeitberechnungService::class);

            $result = $service->calculate(
                $line,
                $direction,
                $kmFrom,
                $kmTo,
                $vehicle,
                $this->allowancePercent,
                $this->engineeringAllowanceS,
                $this->includeRestrictions,
                Carbon::parse($this->calculationDate)
            );

            $chartData = $service->buildChartData($result);
            $this->segmentTable = $service->buildSegmentTable($result, $from, $to);
            $this->speedElements = $result['speed_elements'] ?? [];
            $this->summary = $result['summary'];
            $this->chartData = $chartData;
            $this->hasResult = true;

            $this->dispatch('fahrzeitChartReady', data: $chartData);

        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        } finally {
            $this->isCalculating = false;
        }
    }

    private function loadOperationalPoints(): void
    {
        if (! $this->lineId) {
            $this->operationalPointsForSelect = [];

            return;
        }

        $opTypeId = DB::table('inf_element_types')
            ->where('code', 'operational_point')
            ->value('id');

        if (! $opTypeId) {
            $this->operationalPointsForSelect = [];

            return;
        }

        $this->operationalPointsForSelect = InfElement::where('line_id', $this->lineId)
            ->where('element_type_id', $opTypeId)
            ->where('state', 'operational')
            ->orderBy('km_from')
            ->get()
            ->mapWithKeys(fn ($el) => [$el->id => $el->name.' ('.number_format($el->km_from, 3, '.', '').' km)'])
            ->toArray();
    }

    private function resetResult(): void
    {
        $this->segmentTable = [];
        $this->speedElements = [];
        $this->summary = [];
        $this->chartData = [];
        $this->hasResult = false;
        $this->errorMessage = null;
    }

    public function getVehicleInfoProperty(): ?InfVehicleType
    {
        if (! $this->vehicleTypeId) {
            return null;
        }

        return InfVehicleType::find($this->vehicleTypeId);
    }
}
