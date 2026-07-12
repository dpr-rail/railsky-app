<?php

namespace App\Livewire;

use App\Models\LearningUnitType;
use App\Models\ProfessionalExperienceType;
use App\Models\TrainingRouteLocationDefaultLearningRequirement;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class TrainingRouteLocationDefaultsMatrix extends Component
{
    public ?int $trainingRouteId = null;

    public ?int $trainingLocationId = null;

    public array $learningUnitTypes = [];

    public array $experienceTypes = [];

    /**
     * [learningUnitTypeId][experienceTypeId] => ['repetitions' => ?int, 'return_trip' => bool]
     */
    public array $values = [];

    public function mount(?int $trainingRouteId = null, ?int $trainingLocationId = null): void
    {
        $this->trainingRouteId = $trainingRouteId;
        $this->trainingLocationId = $trainingLocationId;

        $this->loadData();
    }

    public function isRoute(): bool
    {
        return $this->trainingRouteId !== null;
    }

    protected function loadData(): void
    {
        $this->learningUnitTypes = LearningUnitType::active()->orderBy('name')->get(['id', 'name'])->toArray();
        $this->experienceTypes = ProfessionalExperienceType::active()->ordered()->get(['id', 'name'])->toArray();

        $this->values = [];

        $defaults = TrainingRouteLocationDefaultLearningRequirement::query()
            ->when($this->isRoute(), fn ($q) => $q->where('training_route_id', $this->trainingRouteId))
            ->when(! $this->isRoute(), fn ($q) => $q->where('training_location_id', $this->trainingLocationId))
            ->get();

        foreach ($defaults as $default) {
            $this->values[$default->learning_unit_type_id][$default->professional_experience_type_id] = [
                'repetitions' => $default->default_repetitions,
                'return_trip' => $default->default_return_trip,
            ];
        }
    }

    public function save(): void
    {
        DB::transaction(function () {
            foreach ($this->learningUnitTypes as $lut) {
                $lutId = $lut['id'];

                foreach ($this->experienceTypes as $exp) {
                    $expId = $exp['id'];
                    $cell = $this->values[$lutId][$expId] ?? null;
                    $reps = $cell['repetitions'] ?? null;

                    $query = TrainingRouteLocationDefaultLearningRequirement::query()
                        ->where('learning_unit_type_id', $lutId)
                        ->where('professional_experience_type_id', $expId)
                        ->when($this->isRoute(), fn ($q) => $q->where('training_route_id', $this->trainingRouteId))
                        ->when(! $this->isRoute(), fn ($q) => $q->where('training_location_id', $this->trainingLocationId));

                    if (blank($reps)) {
                        $query->delete();

                        continue;
                    }

                    $attributes = [
                        'training_route_id' => $this->trainingRouteId,
                        'training_location_id' => $this->trainingLocationId,
                        'learning_unit_type_id' => $lutId,
                        'professional_experience_type_id' => $expId,
                    ];

                    TrainingRouteLocationDefaultLearningRequirement::updateOrCreate($attributes, [
                        'default_repetitions' => (int) $reps,
                        'default_return_trip' => $this->isRoute() ? (bool) ($cell['return_trip'] ?? false) : false,
                    ]);
                }
            }
        });

        $this->loadData();

        Notification::make()
            ->title(__('railsky.training.messages.defaults_saved'))
            ->success()
            ->send();
    }

    public function render()
    {
        return view('livewire.training-route-location-defaults-matrix');
    }
}
