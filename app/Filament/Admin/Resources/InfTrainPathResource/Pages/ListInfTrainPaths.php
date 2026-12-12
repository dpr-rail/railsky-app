<?php

namespace App\Filament\Admin\Resources\InfTrainPathResource\Pages;

use App\Filament\Admin\Resources\InfTrainPathResource;
use App\Models\InfTrainPath;
use App\Models\InfTrainPathOperatingDay;
use App\Models\Settings;
use App\Services\InfLineAccessService;
use App\Services\ReservailSyncService;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Notifications\Notification;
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
        return [
            Actions\Action::make('pull_reservail')
                ->label('Reservail-Bestellungen abholen')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('warning')
                ->action(function () {
                    $tenant = Settings::current();
                    if (! $tenant) {
                        Notification::make()->danger()->title(__('railsky.infrastructure.train_path_order.messages.no_tenant_context'))->send();

                        return;
                    }

                    $settings = $tenant->reservail_settings ?? [];
                    $since = $settings['last_pull_at'] ?? null;

                    $result = app(ReservailSyncService::class)->pullForTenant($tenant, $since);

                    if ($result['error']) {
                        Notification::make()
                            ->danger()
                            ->title(__('railsky.infrastructure.train_path_order.messages.reservail_error_title'))
                            ->body($result['error'])
                            ->send();

                        return;
                    }

                    if ($result['imported'] === 0 && $result['cancelled'] === 0) {
                        $body = __('railsky.infrastructure.train_path_order.messages.no_new_orders');
                    } else {
                        $body = __('railsky.infrastructure.train_path_order.messages.reservail_imported', ['count' => $result['imported']]);
                        if ($result['cancelled'] > 0) {
                            $body .= ' | '.__('railsky.infrastructure.train_path_order.messages.reservail_cancelled_count', ['count' => $result['cancelled']]);
                        }
                    }

                    Notification::make()
                        ->success()
                        ->title(__('railsky.infrastructure.train_path_order.messages.reservail_synced'))
                        ->body($body)
                        ->send();

                    $this->redirect(request()->header('Referer'));
                }),

            Actions\CreateAction::make(),
        ];
    }
}
