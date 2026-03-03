<?php

namespace App\Filament\Admin\Resources\InfTrainPathResource\Pages;

use App\Filament\Admin\Resources\InfTrainPathResource;
use App\Models\InfTrainPath;
use App\Models\InfTrainPathOperatingDay;
use App\Services\InfLineAccessService;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfTrainPaths extends ListRecords
{
    protected static string $resource = InfTrainPathResource::class;

    protected string $view = 'filament.admin.resources.inf-train-paths.list';

    public string $filterDate = '';

    public string $calendarMonth = '';

    public array $datesWithTrains = [];

    public function mount(): void
    {
        parent::mount();
        $this->calendarMonth = today()->format('Y-m');
        $this->loadDatesWithTrains();
    }

    public function updatedCalendarMonth(): void
    {
        $this->loadDatesWithTrains();
    }

    public function selectDate(string $date): void
    {
        // Nochmaliger Klick auf selbes Datum hebt Filter auf
        $this->filterDate = ($this->filterDate === $date) ? '' : $date;

        if ($this->filterDate) {
            $this->calendarMonth = substr($this->filterDate, 0, 7);
        }

        $this->loadDatesWithTrains();
    }

    public function clearDateFilter(): void
    {
        $this->filterDate = '';
        $this->loadDatesWithTrains();
    }

    private function loadDatesWithTrains(): void
    {
        $line = app(InfLineAccessService::class)->getActiveLine();

        if (! $line || ! $this->calendarMonth) {
            $this->datesWithTrains = [];

            return;
        }

        [$year, $month] = explode('-', $this->calendarMonth);
        $start = Carbon::createFromDate((int) $year, (int) $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $this->datesWithTrains = InfTrainPathOperatingDay::whereHas(
            'trainPath',
            fn ($q) => $q->where('line_id', $line->id)
                ->whereIn('status', [InfTrainPath::STATUS_DRAFT, InfTrainPath::STATUS_CONFIRMED])
        )
            ->whereBetween('operating_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->pluck('operating_date')
            ->map(fn ($d) => is_string($d) ? $d : Carbon::parse($d)->format('Y-m-d'))
            ->unique()
            ->values()
            ->toArray();
    }

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
