<?php

namespace App\Filament\Admin\Resources\InfElementResource\Pages;

use App\Filament\Admin\Resources\InfElementResource;
use App\Models\InfElement;
use App\Models\InfInspectionCycle;
use App\Models\InfInspectionExecution;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Resources\Pages\Page;

class ElementInspectionTimeline extends Page
{
    protected static string $resource = InfElementResource::class;

    public InfElement $record;

    public function getView(): string
    {
        return 'filament.admin.pages.inf-inspection-timeline';
    }

    public function mount($record): void
    {
        if ($record instanceof InfElement) {
            $this->record = $record;
        } else {
            $this->record = InfElement::findOrFail($record);
        }
    }

    public function getTitle(): string
    {
        return __('railsky.inspection.timeline.element_title', ['name' => $this->record->display_name]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label(__('railsky.actions.back'))
                ->icon('heroicon-o-arrow-left')
                ->url(fn (): string => static::getResource()::getUrl('view', ['record' => $this->record->id])),
        ];
    }

    public function getViewData(): array
    {
        $element = $this->record->load('elementType');

        // Get all executions for this element
        $executions = InfInspectionExecution::where('element_id', $element->id)
            ->with(['inspectionEvent', 'inspectionCycle'])
            ->orderBy('window_start_date')
            ->get();

        $timelineEvents = [];

        // Add existing executions
        foreach ($executions as $execution) {
            $event = $execution->inspectionEvent;
            $cycle = $execution->inspectionCycle;
            if (! $event) {
                continue;
            }

            $windowStart = $execution->window_start_date ?? $execution->planned_date;
            $windowEnd = $execution->window_end_date ?? $execution->planned_date?->copy()->addMonths(3);

            if (! $windowStart || ! $windowEnd) {
                continue;
            }

            $isOverdue = in_array($execution->status, [
                InfInspectionExecution::STATUS_SCHEDULED,
                InfInspectionExecution::STATUS_IN_PROGRESS,
            ]) && $windowEnd->isPast();

            $timelineEvents[] = [
                'event_name' => $event->name,
                'cycle_name' => $cycle?->name ?? '',
                'gantt_label' => ($cycle?->name ?? '').' - '.$event->name,
                'window_start' => $windowStart->toDateString(),
                'window_end' => $windowEnd->toDateString(),
                'status' => $execution->status,
                'result' => $execution->result,
                'is_mandatory' => $event->is_mandatory,
                'is_projected' => false,
                'is_overdue' => $isOverdue,
                'bar_class' => $this->computeBarClass($execution->status, $execution->result, (bool) $event->is_mandatory, false, $isOverdue),
                'planned_date' => $execution->planned_date?->format('Y-m-d'),
                'executed_at' => $execution->executed_at?->format('Y-m-d'),
                'completed_at' => $execution->completed_at?->format('Y-m-d'),
            ];
        }

        // Add projected future events from all applicable cycles
        $applicableCycles = InfInspectionCycle::active()
            ->where('element_type_id', $element->element_type_id)
            ->where(function ($q) use ($element) {
                $q->whereNull('line_id')
                    ->orWhere('line_id', $element->line_id);
            })
            ->with('events')
            ->get();

        foreach ($applicableCycles as $cycle) {
            $pendingEvents = $cycle->getPendingEventsForElement($element);
            foreach ($pendingEvents as $item) {
                $timelineEvents[] = [
                    'event_name' => $item['event']->name,
                    'cycle_name' => $cycle->name,
                    'gantt_label' => $cycle->name.' - '.$item['event']->name,
                    'window_start' => $item['window_start_date']->toDateString(),
                    'window_end' => $item['window_end_date']->toDateString(),
                    'status' => 'projected',
                    'result' => null,
                    'is_mandatory' => $item['event']->is_mandatory,
                    'is_projected' => true,
                    'is_overdue' => false,
                    'bar_class' => 'bar-projected',
                    'planned_date' => null,
                    'executed_at' => null,
                    'completed_at' => null,
                ];
            }
        }

        // Sort by window_start
        usort($timelineEvents, fn ($a, $b) => strcmp($a['window_start'], $b['window_start']));

        // Calculate date range
        if (! empty($timelineEvents)) {
            $startDate = Carbon::parse(min(array_column($timelineEvents, 'window_start')))->subMonth();
            $endDate = Carbon::parse(max(array_column($timelineEvents, 'window_end')))->addMonth();
        } else {
            $startDate = now()->subMonth();
            $endDate = now()->addYear();
        }

        // Add relative month numbers (1-based offset from startDate)
        foreach ($timelineEvents as &$event) {
            $event['window_start_month'] = (int) Carbon::parse($event['window_start'])->diffInMonths($startDate) + 1;
            $event['window_end_month'] = (int) Carbon::parse($event['window_end'])->diffInMonths($startDate) + 1;
        }
        unset($event);

        return [
            'element' => $element,
            'timelineEvents' => $timelineEvents,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'cycleStart' => $startDate,
            'cycleEnd' => $endDate,
        ];
    }

    private function computeBarClass(string $status, ?string $result, bool $isMandatory, bool $isProjected, bool $isOverdue): string
    {
        if ($isProjected) {
            return 'bar-projected';
        }
        if ($isOverdue) {
            return 'bar-overdue';
        }
        if ($status === InfInspectionExecution::STATUS_CANCELLED) {
            return 'bar-cancelled';
        }
        if ($status === InfInspectionExecution::STATUS_COMPLETED) {
            return match ($result) {
                InfInspectionExecution::RESULT_FAILED => 'bar-completed-failed',
                InfInspectionExecution::RESULT_CONDITIONAL => 'bar-completed-conditional',
                default => 'bar-completed-passed',
            };
        }
        if ($status === InfInspectionExecution::STATUS_IN_PROGRESS) {
            return 'bar-in-progress';
        }

        // scheduled
        return $isMandatory ? 'bar-scheduled-mandatory' : 'bar-scheduled-optional';
    }
}
