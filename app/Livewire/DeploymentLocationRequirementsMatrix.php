<?php

namespace App\Livewire;

use App\Models\DeploymentLocationRouteRequirement;
use App\Models\LearningUnitType;
use App\Models\ProfessionalExperienceType;
use App\Models\TrainingLocation;
use App\Models\TrainingRoute;
use App\Models\TrainingRouteLocationDefaultLearningRequirement;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class DeploymentLocationRequirementsMatrix extends Component
{
    public int $deploymentLocationId;

    public array $routes = [];

    public array $locations = [];

    public array $learningUnitTypes = [];

    public array $experienceTypes = [];

    /**
     * [rowKey][experienceTypeId][learningUnitTypeId] => ['repetitions' => ?int, 'return_trip' => bool]
     */
    public array $values = [];

    /**
     * Route/location default templates, same shape as $values. Never auto-applied — only copied
     * into empty cells of $values via applyDefaults(), so an unrelated route/location's template
     * can't accidentally get saved as a real requirement for this deployment location.
     */
    public array $defaults = [];

    public function mount(int $deploymentLocationId): void
    {
        $this->deploymentLocationId = $deploymentLocationId;
        $this->loadData();
    }

    protected function loadData(): void
    {
        $this->routes = TrainingRoute::active()->orderBy('name')->get(['id', 'name', 'code'])->toArray();
        $this->locations = TrainingLocation::active()->orderBy('name')->get(['id', 'name', 'code'])->toArray();
        $this->learningUnitTypes = LearningUnitType::active()->orderBy('name')->get(['id', 'name'])->toArray();
        $this->experienceTypes = ProfessionalExperienceType::active()->ordered()->get(['id', 'name'])->toArray();

        $this->values = [];

        $requirements = DeploymentLocationRouteRequirement::where('deployment_location_id', $this->deploymentLocationId)
            ->with('learningRequirements')
            ->get();

        foreach ($requirements as $req) {
            $rowKey = $req->training_route_id ? 'route_'.$req->training_route_id : 'location_'.$req->training_location_id;

            foreach ($req->learningRequirements as $learningReq) {
                $this->values[$rowKey][$req->professional_experience_type_id][$learningReq->learning_unit_type_id] = [
                    'repetitions' => $learningReq->required_repetitions,
                    'return_trip' => $learningReq->applies_to_return_trip,
                ];
            }
        }

        $this->defaults = [];

        foreach (TrainingRouteLocationDefaultLearningRequirement::all() as $default) {
            $rowKey = $default->training_route_id ? 'route_'.$default->training_route_id : 'location_'.$default->training_location_id;

            $this->defaults[$rowKey][$default->professional_experience_type_id][$default->learning_unit_type_id] = [
                'repetitions' => $default->default_repetitions,
                'return_trip' => $default->default_return_trip,
            ];
        }
    }

    /**
     * Copy the route/location default templates into every currently empty cell of $values.
     * Existing values (already saved or already edited) are left untouched.
     */
    public function applyDefaults(): void
    {
        foreach ($this->defaults as $rowKey => $byExperience) {
            foreach ($byExperience as $expId => $byLearningType) {
                foreach ($byLearningType as $lutId => $default) {
                    $current = $this->values[$rowKey][$expId][$lutId]['repetitions'] ?? null;

                    if (filled($current)) {
                        continue;
                    }

                    $this->values[$rowKey][$expId][$lutId] = $default;
                }
            }
        }
    }

    public function save(): void
    {
        DB::transaction(function () {
            $rows = collect($this->routes)->map(fn ($r) => ['type' => 'route', 'id' => $r['id']])
                ->concat(collect($this->locations)->map(fn ($l) => ['type' => 'location', 'id' => $l['id']]));

            foreach ($rows as $row) {
                $rowKey = $row['type'].'_'.$row['id'];

                foreach ($this->experienceTypes as $exp) {
                    $expId = $exp['id'];
                    $cellsForExp = $this->values[$rowKey][$expId] ?? [];
                    $hasAnyValue = collect($cellsForExp)->contains(fn ($c) => filled($c['repetitions'] ?? null));

                    $routeReq = DeploymentLocationRouteRequirement::where('deployment_location_id', $this->deploymentLocationId)
                        ->where('professional_experience_type_id', $expId)
                        ->where($row['type'] === 'route' ? 'training_route_id' : 'training_location_id', $row['id'])
                        ->first();

                    if (! $hasAnyValue) {
                        $routeReq?->delete();

                        continue;
                    }

                    $routeReq ??= DeploymentLocationRouteRequirement::create([
                        'deployment_location_id' => $this->deploymentLocationId,
                        'training_route_id' => $row['type'] === 'route' ? $row['id'] : null,
                        'training_location_id' => $row['type'] === 'location' ? $row['id'] : null,
                        'professional_experience_type_id' => $expId,
                    ]);

                    foreach ($this->learningUnitTypes as $lut) {
                        $lutId = $lut['id'];
                        $cell = $cellsForExp[$lutId] ?? null;
                        $reps = $cell['repetitions'] ?? null;

                        if (blank($reps)) {
                            $routeReq->learningRequirements()->where('learning_unit_type_id', $lutId)->delete();

                            continue;
                        }

                        $routeReq->learningRequirements()->updateOrCreate(
                            ['learning_unit_type_id' => $lutId],
                            [
                                'required_repetitions' => (int) $reps,
                                'applies_to_return_trip' => $row['type'] === 'route' ? (bool) ($cell['return_trip'] ?? false) : false,
                            ]
                        );
                    }
                }
            }
        });

        $this->loadData();

        Notification::make()
            ->title(__('railsky.notifications.requirements_saved'))
            ->success()
            ->send();
    }

    public function render()
    {
        return view('livewire.deployment-location-requirements-matrix');
    }
}
