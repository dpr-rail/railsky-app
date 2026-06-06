<?php

namespace App\Filament\Admin\Resources\InfInspectionCycleResource\Pages;

use App\Filament\Admin\Resources\InfInspectionCycleResource;
use App\Models\InfInspectionCycle;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Resources\Pages\Page;

class InspectionCycleTimeline extends Page
{
    protected static string $resource = InfInspectionCycleResource::class;

    public InfInspectionCycle $record;

    public function getView(): string
    {
        return 'filament.admin.pages.inf-inspection-timeline';
    }

    public function mount($record): void
    {
        if ($record instanceof InfInspectionCycle) {
            $this->record = $record;
        } else {
            $this->record = InfInspectionCycle::findOrFail($record);
        }
    }

    public function getTitle(): string
    {
        return __('railsky.inspection.timeline.cycle_title', ['name' => $this->record->name]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back_to_events')
                ->label(__('railsky.inspection.resources.event.plural_label'))
                ->icon('heroicon-o-clipboard-document-list')
                ->url(fn (): string => static::getResource()::getUrl('events', ['record' => $this->record->id])),
            Actions\Action::make('back')
                ->label(__('railsky.actions.back'))
                ->icon('heroicon-o-arrow-left')
                ->url(fn (): string => static::getResource()::getUrl('edit', ['record' => $this->record->id])),
        ];
    }

    public function getViewData(): array
    {
        $cycle = $this->record->load(['events', 'elementType']);

        // The cycle defines inspection windows relative to a cycle start.
        // Use start of current month as a reference point so the Gantt
        // shows the full cycle template starting from today.
        $cycleStart = Carbon::now()->startOfMonth();
        $cycleEnd = $cycleStart->copy()->addMonths($cycle->cycle_duration_months);

        // Build timeline events from the cycle's event definitions (not per-element executions).
        $timelineEvents = [];
        foreach ($cycle->events as $event) {
            $windowStart = $cycleStart->copy()->addMonths($event->window_start_month);
            $windowEnd = $cycleStart->copy()->addMonths($event->window_end_month);

            $timelineEvents[] = [
                'event_name' => $event->name,
                'gantt_label' => $event->name,
                'window_start' => $windowStart->toDateString(),
                'window_end' => $windowEnd->toDateString(),
                'window_start_month' => $event->window_start_month,
                'window_end_month' => $event->window_end_month,
                'is_mandatory' => $event->is_mandatory,
                'status' => 'projected',
                'is_overdue' => false,
                'result' => null,
            ];
        }

        usort($timelineEvents, fn ($a, $b) => $a['window_start_month'] <=> $b['window_start_month']);

        return [
            'cycle' => $cycle,
            'timelineEvents' => $timelineEvents,
            'startDate' => $cycleStart->copy()->subMonth(),
            'endDate' => $cycleEnd->copy()->addMonth(),
            'cycleStart' => $cycleStart,
            'cycleEnd' => $cycleEnd,
        ];
    }
}
