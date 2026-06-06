<?php

namespace App\Filament\Admin\Widgets;

use App\Models\DeploymentLocation;
use App\Models\EmployeeFunction;
use App\Models\OperationalDivision;
use Filament\Widgets\Widget;

class EmployeeSearchWidget extends Widget
{
    public static function canView(): bool
    {
        return current_module_context() === 'personnel';
    }

    protected int|string|array $columnSpan = 'full';

    public string $last_name = '';

    public ?int $operational_division_id = null;

    public ?int $deployment_location_id = null;

    public ?int $employee_function_id = null;

    public string $status = 'active';

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('filament.admin.widgets.employee-search-widget', [
            'operationalDivisions' => OperationalDivision::pluck('name', 'id')->toArray(),
            'deploymentLocations' => DeploymentLocation::pluck('name', 'id')->toArray(),
            'employeeFunctions' => EmployeeFunction::pluck('name', 'id')->toArray(),
        ]);
    }

    public function search(): void
    {
        $filters = [
            'last_name' => $this->last_name,
            'operational_division_id' => $this->operational_division_id,
            'deployment_location_id' => $this->deployment_location_id,
            'employee_function_id' => $this->employee_function_id,
            'status' => $this->status,
        ];

        // Debug: Log what we're searching for
        \Log::info('EmployeeSearchWidget: Starting search with filters:', $filters);

        // Store search criteria in session for the employee list page
        session()->put('employee_search_filters', $filters);

        // Set flag to indicate we're coming from the search widget
        session()->put('from_employee_search', true);

        \Log::info('EmployeeSearchWidget: Session data stored, redirecting to employees page');

        // Redirect to employees page
        $this->redirect(route('filament.admin.resources.employees.index'));
    }

    public function clear(): void
    {
        $this->last_name = '';
        $this->operational_division_id = null;
        $this->deployment_location_id = null;
        $this->employee_function_id = null;
        $this->status = 'active'; // Status bleibt auf "aktiv"

        // Clear any existing session filters
        session()->forget('employee_search_filters');

        $this->redirect(route('filament.admin.resources.employees.index'));
    }
}
