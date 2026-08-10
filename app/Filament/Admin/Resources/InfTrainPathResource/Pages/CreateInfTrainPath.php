<?php

namespace App\Filament\Admin\Resources\InfTrainPathResource\Pages;

use App\Filament\Admin\Resources\InfTrainPathResource;
use App\Models\InfTrainPath;
use App\Models\InfTrainPathUmlauf;
use App\Services\InfLineAccessService;
use App\Services\InfTravelTimeValidationService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Livewire\Attributes\On;

class CreateInfTrainPath extends CreateRecord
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
     * Used via fn(): array => $this->conflictResolutionOptions (no Get $get → no makeGetUtility
     * → no BelongsToContainer recursion).
     */
    public array $conflictResolutionOptions = [];

    /** When true, afterCreate() will redirect to a new Create page within the same Umlauf. */
    public bool $saveAndCreateNextInUmlauf = false;

    /** The umlauf_id to assign to newly created train paths in a sequence. */
    public ?int $pendingUmlaufId = null;

    public function mount(): void
    {
        parent::mount();

        // Pre-fill order_id and railway_operator_id from URL query params
        $prefill = array_filter([
            'order_id' => request()->query('order_id') ? (int) request()->query('order_id') : null,
            'railway_operator_id' => request()->query('railway_operator_id') ? (int) request()->query('railway_operator_id') : null,
        ]);

        if (! empty($prefill)) {
            $this->form->fill($prefill);
        }

        $this->pendingUmlaufId = request()->query('umlauf_id') ? (int) request()->query('umlauf_id') : null;
    }

    protected function getSaveFormActions(): array
    {
        $actions = parent::getSaveFormActions();

        $actions[] = \Filament\Actions\Action::make('saveAndCreateNext')
            ->label('Speichern und nächste Trasse im Umlauf erstellen')
            ->color('success')
            ->action(function () {
                $this->saveAndCreateNextInUmlauf = true;
                $this->create();
            });

        return $actions;
    }

    /**
     * Conflict-resolution modal — opened automatically by "Laufweg berechnen" when
     * single-track conflicts are detected. All data flows via $arguments (passed to
     * mountAction), which avoids the makeGetUtility-on-null error that occurs when
     * Get $get is used during programmatic action mounting.
     */
    protected function getHeaderActions(): array
    {
        return [
            // Modal action for conflict resolution.
            // Note: Cannot use ->visible(false) as it prevents DOM rendering and mountAction() fails.
            // extraModalFooterActions is intentionally NOT used — it causes infinite recursion in
            // Filament 4 because dynamic Action objects in footer actions trigger repeated schema
            // evaluation. Resolution choices are presented via a Select field in the form instead.
            Actions\Action::make('check_conflicts_create')
                ->label('') // Empty label so it doesn't show text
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

                    $stops = json_decode($data['pending_stops_json'] ?? '[]', true) ?: [];
                    $lineId = app(\App\Services\InfLineAccessService::class)->getActiveLine()?->id;

                    /** Re-runs conflict check after any shift, updates stops_json and shows result. */
                    $applyAndRecheck = function (array $newStops, string $successTitle) use ($livewire, $lineId): void {
                        $cleaned = InfTrainPathResource::clearConflictNotes($newStops);
                        $freshResult = $lineId
                            ? InfTrainPathResource::computeConflictsForStops($cleaned, $lineId)
                            : ['pending_stops_json' => json_encode($cleaned), 'shift_earlier' => 0];
                        $json = $freshResult['pending_stops_json'];
                        $livewire->data['stops_json'] = $json;
                        $livewire->dispatch('stopsCalculated', json: $json);
                        if (($freshResult['shift_earlier'] ?? 0) > 0) {
                            Notification::make()->warning()
                                ->title($successTitle.__('railsky.infrastructure.train_path.messages.conflicts_remaining_suffix'))
                                ->body(__('railsky.infrastructure.train_path.messages.recheck_hint'))
                                ->send();
                        } else {
                            Notification::make()->success()->title($successTitle.__('railsky.infrastructure.train_path.messages.conflicts_resolved_suffix'))->send();
                        }
                    };

                    if ($resolution === 'shift_self_earlier') {
                        $mins = (int) ($data['shift_earlier'] ?? 0);
                        if ($mins <= 0) {
                            return;
                        }
                        $applyAndRecheck(
                            InfTrainPathResource::shiftStopsArray($stops, -$mins),
                            __('railsky.infrastructure.train_path.messages.shift_self_earlier', ['mins' => $mins])
                        );

                        return;
                    }

                    if ($resolution === 'shift_self_later') {
                        $mins = (int) ($data['shift_later'] ?? 0);
                        if ($mins <= 0) {
                            return;
                        }
                        $applyAndRecheck(
                            InfTrainPathResource::shiftStopsArray($stops, $mins),
                            __('railsky.infrastructure.train_path.messages.shift_self_later', ['mins' => $mins])
                        );

                        return;
                    }

                    // Conflicting-train shifts — shift in DB, then recheck our in-memory stops
                    $conflicts = json_decode($data['conflicts_json'] ?? '[]', true) ?: [];
                    foreach ($conflicts as $c) {
                        $tid = $c['train_id'];
                        if ($resolution === "train_{$tid}_later") {
                            $conflicting = InfTrainPath::find($tid);
                            if ($conflicting) {
                                InfTrainPathResource::shiftTrainStops($conflicting, $c['shift_to_later']);
                            }
                            $applyAndRecheck($stops, __('railsky.infrastructure.train_path.messages.shift_train_later', ['train' => $c['train_number'], 'mins' => $c['shift_to_later']]));

                            return;
                        }
                        if ($resolution === "train_{$tid}_earlier") {
                            $conflicting = InfTrainPath::find($tid);
                            if ($conflicting) {
                                InfTrainPathResource::shiftTrainStops($conflicting, -$c['shift_to_earlier']);
                            }
                            $applyAndRecheck($stops, __('railsky.infrastructure.train_path.messages.shift_train_earlier', ['train' => $c['train_number'], 'mins' => $c['shift_to_earlier']]));

                            return;
                        }
                    }
                }),
        ];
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
        \Log::info('openConflictModalNow called', [
            'has_pending_data' => ! empty($this->pendingConflictData),
        ]);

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
                $this->mountAction('check_conflicts_create', $data);
                \Log::info('mountAction called successfully');
            } catch (\Exception $e) {
                \Log::error('mountAction failed', ['error' => $e->getMessage()]);
                Notification::make()
                    ->danger()
                    ->title(__('railsky.infrastructure.train_path.messages.modal_open_error'))
                    ->body($e->getMessage())
                    ->send();
            }
        } else {
            \Log::warning('openConflictModalNow called but no pending data');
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

    protected function mutateFormDataBeforeCreate(array $data): array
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

        // Remove the virtual field — it's not a DB column
        unset($data['link_to_train_path_id']);

        if ($this->pendingUmlaufId) {
            $data['umlauf_id'] = $this->pendingUmlaufId;
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $record = $this->getRecord();

        foreach ($this->pendingOperatingDates as $date) {
            $record->operatingDays()->create(['operating_date' => $date]);
        }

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

        if ($this->saveAndCreateNextInUmlauf) {
            // Ensure the record has an Umlauf — create one if needed
            $record->refresh();
            if (! $record->umlauf_id) {
                $umlauf = InfTrainPathUmlauf::create(['line_id' => $record->line_id]);
                $record->update(['umlauf_id' => $umlauf->id]);
                $this->pendingUmlaufId = $umlauf->id;
            } else {
                $this->pendingUmlaufId = $record->umlauf_id;
            }

            $params = array_filter([
                'order_id' => request()->query('order_id'),
                'umlauf_id' => $this->pendingUmlaufId,
            ]);

            $this->redirect(
                static::getResource()::getUrl('create', $params),
                navigate: false
            );
        }
    }
}
