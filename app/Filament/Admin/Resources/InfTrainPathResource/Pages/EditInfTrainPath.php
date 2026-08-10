<?php

namespace App\Filament\Admin\Resources\InfTrainPathResource\Pages;

use App\Filament\Admin\Resources\InfTrainPathOrderResource;
use App\Filament\Admin\Resources\InfTrainPathResource;
use App\Models\InfElement;
use App\Models\InfLineSection;
use App\Models\InfTrainPath;
use App\Models\InfTrainPathOrder;
use App\Models\InfTrainPathUmlauf;
use App\Services\InfLineAccessService;
use App\Services\InfTravelTimeValidationService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Livewire\Attributes\On;

class EditInfTrainPath extends EditRecord
{
    protected static string $resource = InfTrainPathResource::class;

    private array $pendingOperatingDates = [];

    private array $pendingStops = [];

    /**
     * Temporary storage for conflict data before opening the modal.
     * Used by the two-step flow: calculate_stops → dispatch event → openConflictModalNow.
     */
    public array $pendingConflictData = [];

    /**
     * Pre-computed Select options for the conflict modal.
     * Set from $pendingConflictData BEFORE mountAction() is called.
     * Uses zero-parameter closures (fn (): array => $this->...) to avoid
     * Get $get → makeGetUtility() → BelongsToContainer recursion in Filament 4.
     */
    public array $conflictResolutionOptions = [];

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $orderId = $this->getRecord()->order_id;
        if ($orderId) {
            $order = InfTrainPathOrder::find($orderId);
            if ($order && in_array($order->status, [
                InfTrainPathOrder::STATUS_CONFIRMED,
                InfTrainPathOrder::STATUS_REJECTED,
                InfTrainPathOrder::STATUS_CANCELLED,
            ])) {
                Notification::make()
                    ->warning()
                    ->title(__('railsky.infrastructure.train_path.messages.editing_locked'))
                    ->body(__('railsky.infrastructure.train_path.messages.editing_locked_body'))
                    ->send();
                $this->redirect(InfTrainPathOrderResource::getUrl('edit', ['record' => $orderId]));
            }
        }
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load existing operating days as JSON for the calendar field
        $dates = $this->getRecord()
            ->operatingDays()
            ->orderBy('operating_date')
            ->pluck('operating_date')
            ->map(fn ($d) => is_string($d) ? $d : $d->format('Y-m-d'))
            ->values()
            ->toArray();
        $data['operating_dates'] = json_encode($dates);

        // Load existing stops as JSON for the StopsTable field
        $stops = $this->getRecord()
            ->stops()
            ->orderBy('sort_order')
            ->with('zuglaufmeldungType')
            ->get()
            ->map(fn ($s) => [
                'element_id' => $s->element_id ? (string) $s->element_id : '',
                'arrival_time' => $s->arrival_time ? substr((string) $s->arrival_time, 0, 5) : '',
                'departure_time' => $s->departure_time ? substr((string) $s->departure_time, 0, 5) : '',
                'stop_type_id' => $s->stop_type_id ? (string) $s->stop_type_id : '',
                'zlm_text' => $s->zlm_text ?? $s->zuglaufmeldungType?->code ?? '',
                'schluessel_umlauf' => $s->schluessel_umlauf ?? '',
                'platform' => $s->platform ?? '',
                'track_element_id' => $s->track_element_id ? (string) $s->track_element_id : '',
                'vor_trapeztafel' => (bool) $s->vor_trapeztafel,
                'bemerkung' => $s->bemerkung ?? '',
                'sort_order' => $s->sort_order,
            ])
            ->values()
            ->toArray();
        $data['stops_json'] = json_encode($stops);

        // Pre-fill Von/Bis/Abfahrt from existing stops so "Laufweg berechnen" works on edit
        if (! empty($stops)) {
            $first = $stops[0];
            $last = $stops[count($stops) - 1];
            $data['from_station_id'] = $first['element_id'] ?: null;
            $data['to_station_id'] = $last['element_id'] ?: null;
            $data['initial_departure_time'] = $first['departure_time'] ?: null;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $activeLine = app(InfLineAccessService::class)->getActiveLine();
        if ($activeLine) {
            $data['line_id'] = $activeLine->id;
        }

        if (isset($data['operating_dates'])) {
            $decoded = json_decode($data['operating_dates'], true);
            $this->pendingOperatingDates = is_array($decoded) ? $decoded : [];
            unset($data['operating_dates']);
        }

        if (isset($data['stops_json'])) {
            $decoded = json_decode($data['stops_json'], true);
            $this->pendingStops = is_array($decoded) ? $decoded : [];
            unset($data['stops_json']);
        }

        $linkToId = $data['link_to_train_path_id'] ?? null;
        unset($data['link_to_train_path_id']);

        if ($linkToId) {
            $this->linkToUmlauf((int) $linkToId);
        }

        return $data;
    }

    private function linkToUmlauf(int $otherTrainPathId): void
    {
        $self = $this->record;
        $other = InfTrainPath::find($otherTrainPathId);
        if (! $other) {
            return;
        }

        if ($self->umlauf_id && $other->umlauf_id) {
            // Both have Umläufe → merge other's into self's, then delete other
            if ($self->umlauf_id !== $other->umlauf_id) {
                InfTrainPath::where('umlauf_id', $other->umlauf_id)
                    ->update(['umlauf_id' => $self->umlauf_id]);
                InfTrainPathUmlauf::find($other->umlauf_id)?->delete();
            }
        } elseif ($self->umlauf_id) {
            // Self has Umlauf → add other to it
            $other->update(['umlauf_id' => $self->umlauf_id]);
        } elseif ($other->umlauf_id) {
            // Other has Umlauf → join it
            $self->update(['umlauf_id' => $other->umlauf_id]);
        } else {
            // Neither has Umlauf → create new one
            $umlauf = InfTrainPathUmlauf::create(['line_id' => $self->line_id]);
            $self->update(['umlauf_id' => $umlauf->id]);
            $other->update(['umlauf_id' => $umlauf->id]);
        }
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        // Sync operating days
        $record->operatingDays()->delete();
        foreach ($this->pendingOperatingDates as $date) {
            $record->operatingDays()->create(['operating_date' => $date]);
        }

        // Sync stops: delete existing, recreate from table
        $record->stops()->delete();
        foreach ($this->pendingStops as $idx => $stop) {
            $elementId = isset($stop['element_id']) && $stop['element_id'] !== '' ? (int) $stop['element_id'] : null;
            if (! $elementId) {
                continue;
            }

            $record->stops()->create([
                'element_id' => $elementId,
                'arrival_time' => $stop['arrival_time'] ?: null,
                'departure_time' => $stop['departure_time'] ?: null,
                'stop_type_id' => isset($stop['stop_type_id']) && $stop['stop_type_id'] !== '' ? (int) $stop['stop_type_id'] : null,
                'zlm_text' => $stop['zlm_text'] ?: null,
                'schluessel_umlauf' => $stop['schluessel_umlauf'] ?: null,
                'platform' => $stop['platform'] ?: null,
                'track_element_id' => isset($stop['track_element_id']) && $stop['track_element_id'] !== '' ? (int) $stop['track_element_id'] : null,
                'vor_trapeztafel' => (bool) ($stop['vor_trapeztafel'] ?? false),
                'bemerkung' => $stop['bemerkung'] ?: null,
                'sort_order' => $idx + 1,
            ]);
        }

        app(InfTravelTimeValidationService::class)->validateAndFlag($record);
    }

    /**
     * Livewire event listener — mounts the conflict modal after calculate_stops
     * completes. This two-step approach is needed because mountAction() doesn't
     * work reliably when called from within a form schema action (hintAction).
     * The form action dispatches 'openConflictModal' event → this method runs
     * in a separate Livewire request → mounts the modal action.
     */
    #[On('openConflictModal')]
    public function openConflictModalNow(): void
    {
        if (! empty($this->pendingConflictData)) {
            // CRITICAL: Clear data BEFORE mountAction to prevent infinite loop!
            $data = $this->pendingConflictData;
            $this->pendingConflictData = [];

            // Pre-compute Select options and store in a public property.
            // The form's Select uses fn(): array => $this->conflictResolutionOptions
            // (zero-parameter closure, no Get $get → no makeGetUtility() call →
            // no BelongsToContainer traversal → no infinite recursion).
            $this->conflictResolutionOptions = $this->buildResolutionOptions(
                (int) ($data['shift_earlier'] ?? 0),
                (int) ($data['shift_later'] ?? 0),
                json_decode($data['conflicts_json'] ?? '[]', true) ?: [],
                $data['shift_earlier_from_label'] ?? '',
                $data['shift_earlier_old_time'] ?? '',
                $data['shift_earlier_new_time'] ?? '',
                $data['shift_earlier_crossing'] ?? '',
                $data['shift_later_from_label'] ?? '',
                $data['shift_later_old_time'] ?? '',
                $data['shift_later_new_time'] ?? '',
                $data['shift_later_crossing'] ?? '',
            );

            try {
                $this->mountAction('check_conflicts_form', $data);
            } catch (\Exception $e) {
                \Log::error('mountAction failed', ['error' => $e->getMessage()]);
                Notification::make()
                    ->danger()
                    ->title(__('railsky.infrastructure.train_path.messages.modal_open_error'))
                    ->body($e->getMessage())
                    ->send();
            }
        }
    }

    /** Builds the resolution options array from conflict data. */
    private function buildResolutionOptions(
        int $shiftEarlier,
        int $shiftLater,
        array $conflicts,
        string $earlierFromLabel = '',
        string $earlierOldTime = '',
        string $earlierNewTime = '',
        string $earlierCrossing = '',
        string $laterFromLabel = '',
        string $laterOldTime = '',
        string $laterNewTime = '',
        string $laterCrossing = '',
    ): array {
        $options = ['none' => 'Keine Maßnahme'];

        if ($shiftEarlier > 0) {
            $hint = ($earlierFromLabel && $earlierNewTime)
                ? " (Abfahrt {$earlierFromLabel} {$earlierNewTime} statt {$earlierOldTime}"
                  .($earlierCrossing ? "; Kreuzung in {$earlierCrossing}" : '').')'
                : '';
            $options['shift_self_earlier'] = "Eigene Trasse {$shiftEarlier} Min. vorverlegen{$hint}";
        }

        if ($shiftLater > 0) {
            $hint = ($laterFromLabel && $laterNewTime)
                ? " (Abfahrt {$laterFromLabel} {$laterNewTime} statt {$laterOldTime}"
                  .($laterCrossing ? "; Kreuzung in {$laterCrossing}" : '').')'
                : '';
            $options['shift_self_later'] = "Eigene Trasse {$shiftLater} Min. verschieben{$hint}";
        }

        foreach ($conflicts as $c) {
            $theirLabel = $c['their_from_label'] ?? '';
            $theirOldTime = $c['their_from_time'] ?? '';

            // "Verschieben" = foreign train shifted LATER → valid to show departure time,
            // the train simply waits longer at its station (no upstream constraint violated).
            if ($theirLabel && $theirOldTime && ($c['shift_to_later'] ?? 0) > 0) {
                [$h, $m] = array_map('intval', explode(':', $theirOldTime));
                $newMins = (($h * 60 + $m + $c['shift_to_later']) % 1440 + 1440) % 1440;
                $newTime = sprintf('%02d:%02d', intdiv($newMins, 60), $newMins % 60);
                $crossing = $c['crossing_later_station'] ?? '';
                $laterHint = " (Abfahrt {$theirLabel} {$newTime} statt {$theirOldTime}"
                           .($crossing ? "; Kreuzung in {$crossing}" : '').')';
            } else {
                $crossing = $c['crossing_later_station'] ?? '';
                $laterHint = $crossing ? " (Kreuzung dann in {$crossing})" : '';
            }

            // "Vorverlegen" = foreign train shifted EARLIER → do NOT show a segment departure
            // time: at an intermediate stop the departure depends on the upstream arrival,
            // so an earlier departure at that stop would require the whole prior run to shift.
            $crossingEarlier = $c['crossing_earlier_station'] ?? '';
            $earlierHint = $crossingEarlier ? " (Kreuzung dann in {$crossingEarlier})" : '';

            $options["train_{$c['train_id']}_later"]
                = "Zug {$c['train_number']} um {$c['shift_to_later']} Min. verschieben{$laterHint}";
            $options["train_{$c['train_id']}_earlier"]
                = "Zug {$c['train_number']} um {$c['shift_to_earlier']} Min. vorverlegen{$earlierHint}";
        }

        return $options;
    }

    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction(),

            Actions\Action::make('save_and_process')
                ->label('Speichern und auf bearbeitet setzen')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->action(function () {
                    $this->save();
                    $this->getRecord()->update(['is_processed' => true]);
                    $this->redirectToNextOrOrder();
                }),

            $this->getCancelFormAction(),
        ];
    }

    private function redirectToNextOrOrder(): void
    {
        $record = $this->getRecord();
        $orderId = $record->order_id;

        if ($orderId) {
            $next = InfTrainPath::where('order_id', $orderId)
                ->where('id', '!=', $record->id)
                ->where('is_processed', false)
                ->whereNotIn('status', [InfTrainPath::STATUS_REJECTED, InfTrainPath::STATUS_CANCELLED])
                ->orderBy('train_number')
                ->first();

            if ($next) {
                $this->redirect(InfTrainPathResource::getUrl('edit', ['record' => $next->id]));

                return;
            }

            $this->redirect(InfTrainPathOrderResource::getUrl('edit', ['record' => $orderId]));

            return;
        }

        $this->redirect(InfTrainPathResource::getUrl('index'));
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->buildCopyForDayAction(),

            /**
             * Modal action for conflict resolution.
             * Cannot use ->visible(false) as it prevents DOM rendering and mountAction() fails.
             * extraModalFooterActions is intentionally NOT used — it causes infinite recursion in
             * Filament 4 because dynamic Action objects in footer actions trigger repeated schema
             * evaluation. Resolution choices are presented via a Select field in the form instead.
             */
            Actions\Action::make('check_conflicts_form')
                ->label('') // Empty label
                ->icon('heroicon-o-exclamation-triangle')
                ->color('warning')
                ->extraAttributes(['style' => 'display: none;']) // Hide visually but keep in DOM
                ->modalHeading('Kreuzungskonfliktprüfung')
                ->modalWidth('lg')
                ->requiresConfirmation(false)
                // Pre-fill form from the arguments passed to mountAction().
                // Resolution options are pre-computed in openConflictModalNow() and
                // stored in $this->conflictResolutionOptions (public property) so the
                // Select can use a zero-parameter closure without touching form state.
                ->fillForm(fn (array $arguments): array => [
                    'result' => $arguments['result'] ?? '',
                    'shift_earlier' => (int) ($arguments['shift_earlier'] ?? 0),
                    'shift_later' => (int) ($arguments['shift_later'] ?? 0),
                    'conflicts_json' => $arguments['conflicts_json'] ?? '[]',
                    'pending_stops_json' => $arguments['pending_stops_json'] ?? '[]',
                    'resolution' => 'none',
                ])
                ->form([
                    Forms\Components\Hidden::make('shift_earlier')->default(0),
                    Forms\Components\Hidden::make('shift_later')->default(0),
                    Forms\Components\Hidden::make('conflicts_json')->default('[]'),
                    Forms\Components\Hidden::make('pending_stops_json')->default('[]'),
                    // Textarea instead of Placeholder: reads form-data value directly,
                    // no closure needed → no makeGetUtility() call → no recursion.
                    Forms\Components\Textarea::make('result')
                        ->label('Befund')
                        ->disabled()
                        ->rows(5)
                        ->dehydrated(false),
                    // Zero-parameter closure: captures $this (Livewire component) via PHP arrow
                    // function, no Get $get → no BelongsToContainer traversal → no recursion.
                    Forms\Components\Select::make('resolution')
                        ->label('Maßnahme wählen')
                        ->options(fn (): array => $this->conflictResolutionOptions)
                        ->default('none')
                        ->visible(fn (): bool => count($this->conflictResolutionOptions) > 1),
                ])
                ->modalSubmitActionLabel('Anwenden')
                ->modalCancelActionLabel('Schließen')
                ->action(function (array $data, \Livewire\Component $livewire): void {
                    $resolution = $data['resolution'] ?? 'none';
                    if ($resolution === 'none') {
                        return;
                    }

                    if ($resolution === 'shift_self_earlier') {
                        $mins = (int) ($data['shift_earlier'] ?? 0);
                        if ($mins <= 0) {
                            return;
                        }
                        InfTrainPathResource::shiftTrainStops($livewire->record, -$mins);
                        Notification::make()->success()->title(__('railsky.infrastructure.train_path.messages.shift_self_earlier', ['mins' => $mins]))->send();
                        $livewire->redirect(request()->url());

                        return;
                    }

                    if ($resolution === 'shift_self_later') {
                        $mins = (int) ($data['shift_later'] ?? 0);
                        if ($mins <= 0) {
                            return;
                        }
                        InfTrainPathResource::shiftTrainStops($livewire->record, $mins);
                        Notification::make()->success()->title(__('railsky.infrastructure.train_path.messages.shift_self_later', ['mins' => $mins]))->send();
                        $livewire->redirect(request()->url());

                        return;
                    }

                    // Conflicting-train shifts
                    $conflicts = json_decode($data['conflicts_json'] ?? '[]', true) ?: [];
                    foreach ($conflicts as $c) {
                        $tid = $c['train_id'];
                        if ($resolution === "train_{$tid}_later") {
                            $conflicting = InfTrainPath::find($tid);
                            if ($conflicting) {
                                InfTrainPathResource::shiftTrainStops($conflicting, $c['shift_to_later']);
                                Notification::make()->success()
                                    ->title(__('railsky.infrastructure.train_path.messages.shift_train_later', ['train' => $c['train_number'], 'mins' => $c['shift_to_later']]))
                                    ->send();
                            }
                            $livewire->redirect(request()->url());

                            return;
                        }
                        if ($resolution === "train_{$tid}_earlier") {
                            $conflicting = InfTrainPath::find($tid);
                            if ($conflicting) {
                                InfTrainPathResource::shiftTrainStops($conflicting, -$c['shift_to_earlier']);
                                Notification::make()->success()
                                    ->title(__('railsky.infrastructure.train_path.messages.shift_train_earlier', ['train' => $c['train_number'], 'mins' => $c['shift_to_earlier']]))
                                    ->send();
                            }
                            $livewire->redirect(request()->url());

                            return;
                        }
                    }
                }),

            Actions\Action::make('reopen_trasse')
                ->label('Erneut überarbeiten')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Trasse erneut öffnen')
                ->modalDescription('Die Trasse wird auf "Angefragt" zurückgesetzt und als nicht bearbeitet markiert.')
                ->visible(fn () => $this->getRecord()->status === InfTrainPath::STATUS_REJECTED)
                ->action(function () {
                    $this->getRecord()->update([
                        'status' => InfTrainPath::STATUS_REQUESTED,
                        'is_processed' => false,
                    ]);
                    Notification::make()->success()->title(__('railsky.infrastructure.train_path.messages.reopened_for_editing'))->send();
                }),

            Actions\Action::make('reject_trasse')
                ->label('Ablehnen')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->form([
                    Forms\Components\Textarea::make('comment')
                        ->label('Ablehnungsgrund')
                        ->required()
                        ->rows(3)
                        ->maxLength(500),
                ])
                ->visible(fn () => ! in_array($this->getRecord()->status, [
                    InfTrainPath::STATUS_REJECTED,
                    InfTrainPath::STATUS_CANCELLED,
                    InfTrainPath::STATUS_CONFIRMED,
                ]))
                ->action(function (array $data) {
                    $this->getRecord()->update([
                        'status' => InfTrainPath::STATUS_REJECTED,
                        'rejected_reason' => $data['comment'],
                        'is_processed' => true,
                    ]);
                    Notification::make()->success()->title(__('railsky.infrastructure.train_path.messages.rejected'))->send();
                    $this->redirectToNextOrOrder();
                }),

            Actions\DeleteAction::make(),
        ];
    }

    /**
     * Computes single-track conflict data for the current record.
     * Returns an array suitable for passing as $arguments to mountAction('check_conflicts_form').
     */
    private function computeConflicts(): array
    {
        $record = $this->getRecord();
        $line = app(InfLineAccessService::class)->getActiveLine();

        $empty = fn (string $msg) => [
            'result' => $msg,
            'shift_earlier' => 0,
            'shift_later' => 0,
            'conflicts_json' => '[]',
        ];

        if (! $line) {
            return $empty('Keine aktive Linie ausgewählt.');
        }

        $stops = $record->stops()->orderBy('sort_order')->get();
        if ($stops->count() < 2) {
            return $empty('Zu wenige Halte für eine Konfliktprüfung.');
        }

        $elemData = InfElement::where('line_id', $line->id)
            ->whereNotNull('km_from')
            ->get(['id', 'km_from', 'code', 'name']);
        $elemKmMap = $elemData->pluck('km_from', 'id');
        $elemLabelMap = $elemData->mapWithKeys(fn ($e) => [$e->id => ($e->code ?: $e->name) ?? '?']);

        $toMins = static function (string $t): int {
            [$h, $m] = array_map('intval', explode(':', substr($t, 0, 5)));
            $total = $h * 60 + $m;

            return $total < 240 ? $total + 1440 : $total;
        };

        $fmtMins = static function (int $mins): string {
            $m = (($mins % 1440) + 1440) % 1440;

            return sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        };

        $ourSegs = [];
        $stopArr = $stops->values();
        for ($si = 0; $si < $stopArr->count() - 1; $si++) {
            $fId = $stopArr[$si]->element_id;
            $tId = $stopArr[$si + 1]->element_id;
            $fKm = (float) ($elemKmMap[$fId] ?? 0);
            $tKm = (float) ($elemKmMap[$tId] ?? 0);
            $ts = $stopArr[$si]->departure_time
                ? substr((string) $stopArr[$si]->departure_time, 0, 5)
                : ($stopArr[$si]->arrival_time ? substr((string) $stopArr[$si]->arrival_time, 0, 5) : null);
            $te = $stopArr[$si + 1]->arrival_time
                ? substr((string) $stopArr[$si + 1]->arrival_time, 0, 5)
                : ($stopArr[$si + 1]->departure_time ? substr((string) $stopArr[$si + 1]->departure_time, 0, 5) : null);
            if (! $ts || ! $te) {
                continue;
            }
            $ourSegs[] = [
                'km_min' => min($fKm, $tKm),
                'km_max' => max($fKm, $tKm),
                'dir' => $tKm > $fKm ? 'asc' : 'desc',
                't_start' => $toMins($ts),
                't_end' => $toMins($te),
                'from_label' => $elemLabelMap[$fId] ?? '?',
                'to_label' => $elemLabelMap[$tId] ?? '?',
            ];
        }

        $stBands = InfLineSection::where('line_id', $line->id)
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

        $existingTrains = InfTrainPath::where('line_id', $line->id)
            ->whereIn('status', [InfTrainPath::STATUS_DRAFT, InfTrainPath::STATUS_REQUESTED, InfTrainPath::STATUS_CONFIRMED])
            ->where('id', '!=', $record->id)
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
                            // se = mins to shift OUR train earlier = mins to shift conflicting train LATER
                            // sl = mins to shift OUR train later   = mins to shift conflicting train EARLIER
                            $se = $our['t_end'] - $ex['t_start'] + 1;
                            $sl = $ex['t_end'] - $our['t_start'] + 1;
                            $ourFromLabel = $our['from_label'];
                            $ourToLabel = $our['to_label'];

                            // Kreuzungsbahnhof (Betriebsstelle):
                            // — eigene Trasse früher / Gegenzug später → Gegenzug wartet an seiner
                            //   Einfahrt = unserem Ausfahrtspunkt → Kreuzung in ourToLabel
                            // — eigene Trasse später / Gegenzug früher → eigene Trasse wartet an
                            //   ihrer Einfahrt → Kreuzung in ourFromLabel
                            $crossingStationEarlier = $ourToLabel;
                            $crossingStationLater = $ourFromLabel;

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
                            $conflictMessages[] = "⚠ Kreuzung mit Zug {$existing->train_number}: {$ourFromLabel}→{$ourToLabel} (eingleisig {$band['from_label']}–{$band['to_label']}) — {$se} Min. früher oder {$sl} Min. später";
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
            'result' => implode("\n", array_unique($conflictMessages)),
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
        ];
    }

    /**
     * Copies this train path and assigns only one selected operating day to the copy.
     * The selected day is removed from the original, so the copy can be edited independently
     * to reflect the day's deviation from the regular schedule.
     */
    private function buildCopyForDayAction(): Actions\Action
    {
        return Actions\Action::make('copy_for_day')
            ->label('Tagesabweichung anlegen')
            ->icon('heroicon-o-document-duplicate')
            ->color('gray')
            ->modalHeading('Tagesabweichung als separate Trasse anlegen')
            ->modalDescription('Die Trasse wird kopiert. Die Kopie erhält nur den gewählten Verkehrstag; dieser wird aus der Originaltrasse entfernt. Danach können Sie die Kopie für diesen Tag frei bearbeiten.')
            ->form(function (): array {
                $dates = $this->getRecord()
                    ->operatingDays()
                    ->orderBy('operating_date')
                    ->pluck('operating_date')
                    ->map(fn ($d) => is_string($d) ? $d : $d->format('Y-m-d'))
                    ->mapWithKeys(fn ($d) => [$d => $d])
                    ->toArray();

                return [
                    Forms\Components\Select::make('operating_date')
                        ->label('Verkehrstag')
                        ->options($dates)
                        ->searchable()
                        ->required(),
                ];
            })
            ->action(function (array $data): void {
                $record = $this->getRecord();
                $date = $data['operating_date'] ?? null;
                if (! $date) {
                    return;
                }

                // Create a copy of the train path
                $copy = $record->replicate();
                $copy->status = InfTrainPath::STATUS_DRAFT;
                $copy->confirmed_at = null;
                $copy->confirmed_by_id = null;
                $copy->total_km = null;
                $copy->total_price = null;
                $copy->price_per_km = null;
                $copy->save();

                // Copy all stops to the new record
                foreach ($record->stops()->orderBy('sort_order')->get() as $stop) {
                    $copy->stops()->create($stop->only([
                        'element_id', 'arrival_time', 'departure_time', 'stop_type_id',
                        'zlm_text', 'schluessel_umlauf', 'platform', 'track_element_id',
                        'vor_trapeztafel', 'bemerkung', 'sort_order',
                    ]));
                }

                // Assign only the selected day to the copy
                $copy->operatingDays()->create(['operating_date' => $date]);

                // Remove the selected day from the original
                $record->operatingDays()->where('operating_date', $date)->delete();

                Notification::make()
                    ->success()
                    ->title(__('railsky.infrastructure.train_path.messages.daily_deviation_created', ['date' => $date]))
                    ->body(__('railsky.infrastructure.train_path.messages.redirecting_to_copy'))
                    ->send();

                $this->redirect(InfTrainPathResource::getUrl('edit', ['record' => $copy]));
            });
    }
}
