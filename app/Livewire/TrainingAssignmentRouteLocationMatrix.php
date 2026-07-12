<?php

namespace App\Livewire;

use App\Forms\Components\SignaturePad;
use App\Models\Employee;
use App\Models\TrainingAssignment;
use App\Services\LearningRecordService;
use App\Services\TrainingProgressService;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class TrainingAssignmentRouteLocationMatrix extends Component implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;

    public int $trainingAssignmentId;

    public array $matrix = [];

    /**
     * One entry per (route/location, learning unit type, direction) combination that actually
     * applies. Each has a per-slot-index aggregate across that combination's sections/columns:
     * status (empty/pending/confirmed/rejected, worst-first) and fill_fraction (how many of the
     * relevant sections have any record at that slot index) — this is what the overview list
     * renders as one colored/partially-filled square per repetition.
     */
    public array $overviewRows = [];

    public ?string $selectedRowKey = null;

    /** @var array<string, bool> keyed "itemId:slotIndex", scoped to the currently selected row */
    public array $selectedSlots = [];

    public function mount(int $trainingAssignmentId): void
    {
        $this->trainingAssignmentId = $trainingAssignmentId;
        $this->loadMatrix();
    }

    protected function loadMatrix(): void
    {
        $assignment = TrainingAssignment::findOrFail($this->trainingAssignmentId);
        $this->matrix = app(TrainingProgressService::class)->buildRouteLocationMatrix($assignment);
        $this->overviewRows = $this->buildOverviewRows();

        if ($this->selectedRowKey === null || ! collect($this->overviewRows)->contains('key', $this->selectedRowKey)) {
            $this->selectedRowKey = $this->overviewRows[0]['key'] ?? null;
        }

        $this->selectedSlots = [];
    }

    protected function buildOverviewRows(): array
    {
        $rows = [];

        foreach ($this->matrix as $node) {
            foreach ($node['learning_unit_types'] as $lut) {
                foreach (['outbound', 'return'] as $direction) {
                    $slotsField = $direction === 'outbound' ? 'outbound_slots' : 'return_slots';

                    $relevantSections = collect($lut['sections'])
                        ->filter(fn ($s) => $direction === 'outbound' || $s['applies_to_return_trip'])
                        ->values();

                    if ($relevantSections->isEmpty()) {
                        continue;
                    }

                    $maxRows = $relevantSections->max(fn ($s) => count($s[$slotsField]));

                    // No section in this group actually requires any repetitions (0 or null) —
                    // nothing to show or record here, so skip the row entirely.
                    if ($maxRows === 0) {
                        continue;
                    }

                    $slotStates = [];
                    $completedCount = 0;

                    for ($i = 0; $i < $maxRows; $i++) {
                        $sectionsAtRow = $relevantSections->filter(fn ($s) => $i < count($s[$slotsField]));
                        $totalCount = $sectionsAtRow->count();
                        $filledSlots = $sectionsAtRow
                            ->map(fn ($s) => $s[$slotsField][$i])
                            ->filter(fn ($slot) => $slot['record'] !== null);
                        $filledCount = $filledSlots->count();

                        $status = 'empty';

                        if ($filledCount > 0) {
                            if ($filledSlots->contains(fn ($slot) => $slot['record']['status'] === 'rejected')) {
                                $status = 'rejected';
                            } elseif ($filledSlots->contains(fn ($slot) => $slot['record']['status'] === 'pending_confirmation')) {
                                $status = 'pending';
                            } else {
                                $status = 'confirmed';
                            }
                        }

                        if ($status === 'confirmed' && $filledCount === $totalCount) {
                            $completedCount++;
                        }

                        $slotStates[] = [
                            'status' => $status,
                            'fill_fraction' => $totalCount > 0 ? round($filledCount / $totalCount, 2) : 0,
                        ];
                    }

                    $rows[] = [
                        'key' => "{$node['key']}:{$lut['learning_unit_type_id']}:{$direction}",
                        'node_key' => $node['key'],
                        'node_label' => $node['label'],
                        'lut_id' => $lut['learning_unit_type_id'],
                        'lut_name' => $lut['name'],
                        'direction' => $direction,
                        'slot_states' => $slotStates,
                        'completed_count' => $completedCount,
                        'total_count' => $maxRows,
                    ];
                }
            }
        }

        return $rows;
    }

    public function selectRow(string $rowKey): void
    {
        $this->selectedRowKey = $rowKey;
        $this->selectedSlots = [];
    }

    public function getSelectedRow(): ?array
    {
        return collect($this->overviewRows)->firstWhere('key', $this->selectedRowKey);
    }

    /**
     * Sections for the selected row, ordered along the direction of travel: ascending sequence
     * for outbound, reversed for return (the train passes through the same sections in the
     * opposite order on the way back).
     */
    public function getSelectedRowSections(): array
    {
        $row = $this->getSelectedRow();

        if (! $row) {
            return [];
        }

        $node = collect($this->matrix)->firstWhere('key', $row['node_key']);
        $lut = collect($node['learning_unit_types'] ?? [])->firstWhere('learning_unit_type_id', $row['lut_id']);
        $slotsField = $row['direction'] === 'outbound' ? 'outbound_slots' : 'return_slots';

        $sections = collect($lut['sections'] ?? [])
            ->filter(fn ($s) => $row['direction'] === 'outbound' || $s['applies_to_return_trip']);

        $sections = $row['direction'] === 'return'
            ? $sections->sortByDesc('section_sequence')
            : $sections->sortBy('section_sequence');

        return $sections->values()->map(fn ($s) => [
            'assignment_route_location_item_id' => $s['assignment_route_location_item_id'],
            'section_name' => $s['section_name'],
            'required_repetitions' => $s['required_repetitions'],
            'slots' => $s[$slotsField],
        ])->all();
    }

    public function toggleSlot(int $itemId, int $slotIndex): void
    {
        if (! $this->isSlotEmpty($itemId, $slotIndex)) {
            return;
        }

        $slotKey = "{$itemId}:{$slotIndex}";

        if (isset($this->selectedSlots[$slotKey])) {
            unset($this->selectedSlots[$slotKey]);
        } else {
            $this->selectedSlots[$slotKey] = true;
        }
    }

    protected function isSlotEmpty(int $itemId, int $slotIndex): bool
    {
        foreach ($this->getSelectedRowSections() as $section) {
            if ($section['assignment_route_location_item_id'] === $itemId) {
                return ($section['slots'][$slotIndex]['record'] ?? null) === null;
            }
        }

        return false;
    }

    public function recordLearningAction(): Action
    {
        return Action::make('recordLearning')
            ->label(fn () => count($this->selectedSlots) > 1
                ? count($this->selectedSlots).' Sitzungen erfassen'
                : 'Lernsitzung erfassen')
            ->icon('heroicon-o-plus-circle')
            ->color('success')
            ->disabled(fn () => empty($this->selectedSlots))
            ->modalHeading('Lernsitzung erfassen')
            ->modalSubmitActionLabel('Erfassen')
            ->modalWidth('xl')
            ->form([
                DatePicker::make('completed_date')
                    ->label('Datum')
                    ->required()
                    ->default(now())
                    ->maxDate(now()),

                TextInput::make('train_number')
                    ->label('Zugnummer')
                    ->placeholder('optional'),

                Radio::make('trainer_type')
                    ->label('Trainer Type')
                    ->options([
                        'internal' => 'Internal Trainer (Employee)',
                        'external' => 'External Trainer',
                    ])
                    ->default('internal')
                    ->required()
                    ->live(),

                Select::make('trainer_employee_id')
                    ->label('Internal Trainer')
                    ->options(fn () => Employee::where('id', '!=', Auth::user()->employee_id ?? 0)
                        ->get()
                        ->pluck('full_name', 'id'))
                    ->searchable()
                    ->preload()
                    ->visible(fn (Get $get) => $get('trainer_type') === 'internal')
                    ->required(fn (Get $get) => $get('trainer_type') === 'internal'),

                TextInput::make('external_trainer_name')
                    ->label('Trainer Name')
                    ->visible(fn (Get $get) => $get('trainer_type') === 'external')
                    ->required(fn (Get $get) => $get('trainer_type') === 'external'),

                TextInput::make('external_trainer_company')
                    ->label('Trainer Company')
                    ->visible(fn (Get $get) => $get('trainer_type') === 'external'),

                SignaturePad::make('external_trainer_signature')
                    ->label('Unterschrift')
                    ->helperText('Bitte mit Maus oder Finger unterschreiben')
                    ->visible(fn (Get $get) => $get('trainer_type') === 'external')
                    ->required(fn (Get $get) => $get('trainer_type') === 'external')
                    ->canvasHeight(200)
                    ->columnSpanFull(),

                Textarea::make('trainee_notes')
                    ->label('Notes')
                    ->rows(2)
                    ->columnSpanFull(),
            ])
            ->action(function (array $data): void {
                $assignment = TrainingAssignment::findOrFail($this->trainingAssignmentId);
                $service = app(LearningRecordService::class);
                $row = $this->getSelectedRow();
                $isReturnTrip = $row && $row['direction'] === 'return';

                $basePayload = [
                    'training_assignment_id' => $this->trainingAssignmentId,
                    'trainee_employee_id' => $assignment->employee_id,
                    'completed_date' => $data['completed_date'],
                    'is_return_trip' => $isReturnTrip,
                    'train_number' => $data['train_number'] ?? null,
                    'trainer_employee_id' => $data['trainer_type'] === 'internal' ? $data['trainer_employee_id'] : null,
                    'external_trainer_name' => $data['trainer_type'] === 'external' ? $data['external_trainer_name'] : null,
                    'external_trainer_company' => $data['trainer_type'] === 'external' ? ($data['external_trainer_company'] ?? null) : null,
                    'external_trainer_signature' => $data['trainer_type'] === 'external' ? ($data['external_trainer_signature'] ?? null) : null,
                    'trainee_notes' => $data['trainee_notes'] ?? null,
                ];

                $count = 0;

                foreach (array_keys($this->selectedSlots) as $slotKey) {
                    [$itemId] = explode(':', $slotKey);

                    $service->createRouteLocationLearningRecord([
                        ...$basePayload,
                        'training_assignment_route_location_item_id' => (int) $itemId,
                    ]);

                    $count++;
                }

                $this->loadMatrix();

                Notification::make()
                    ->title($count > 1
                        ? __('railsky.training.messages.learning_records_recorded', ['count' => $count])
                        : __('railsky.training.messages.learning_recorded'))
                    ->body($data['trainer_type'] === 'internal'
                        ? __('railsky.training.messages.waiting_for_trainer_confirmation')
                        : __('railsky.training.messages.learning_record_confirmed'))
                    ->success()
                    ->send();
            });
    }

    public function render()
    {
        return view('livewire.training-assignment-route-location-matrix');
    }
}
