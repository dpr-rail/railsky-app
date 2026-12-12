<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeploymentLocation;
use App\Models\Employee;
use App\Models\OperationalDivision;
use App\Models\Settings;
use Illuminate\Support\Facades\Auth;

class EmployeeHierarchyController extends Controller
{
    /**
     * Get the organization hierarchy data for OrgChart.js
     */
    public function getHierarchyData()
    {
        try {
            // Ensure user is authenticated
            if (! Auth::check()) {
                return response()->json(['error' => 'Unauthenticated'], 401);
            }

            $user = Auth::user();
            if (! $user) {
                return response()->json(['error' => 'Unauthenticated'], 401);
            }

            $tenant = Settings::current();

            // Create installation as root node
            $root = [
                'name' => $tenant->name,
                'node_type' => 'company',
                'employee_number' => null,
                'position' => __('railsky.hierarchy.root'),
                'department' => null,
                'supervisor_name' => null,
                'subordinates_count' => 0,
                'children' => [],
            ];

            // Get all operational divisions.
            // Every division is shown, including ones without any employee yet — the admin
            // needs to see the full Betriebsteil structure, not just the staffed part of it.
            $operationalDivisions = OperationalDivision::with(['employees' => function ($query) {
                $query->with(['subordinates', 'operationalDivision', 'deploymentLocation', 'supervisor']);
            }])
                ->orderBy('name')
                ->get();

            // Build operational division nodes
            foreach ($operationalDivisions as $division) {
                $divisionNode = [
                    'name' => $division->name,
                    'node_type' => 'division',
                    'employee_number' => null,
                    'position' => $division->type === 'eiu' ? 'Eisenbahninfrastrukturunternehmen' : 'Eisenbahnverkehrsunternehmen',
                    'department' => null,
                    'operational_division' => null,
                    'deployment_location' => null,
                    'supervisor_name' => null,
                    'subordinates_count' => $division->employees->count(),
                    'passport_photo' => null,
                    'is_empty' => $division->employees->isEmpty(),
                    'children' => [],
                ];

                // Get root employees for this division (those without supervisors)
                $rootEmployees = $division->employees->filter(function ($employee) {
                    return is_null($employee->supervisor_id);
                });

                // Group the division's root employees by deployment location, so each
                // Einsatzstelle gets its own node in the chart instead of being collapsed
                // into a text label on the employee node.
                $rootEmployeesByLocation = $rootEmployees->groupBy('deployment_location_id');

                // Every deployment location belonging to this division gets a node, even
                // when it currently has no root employees — mirrors how divisions are
                // always shown regardless of staffing.
                $deploymentLocations = DeploymentLocation::forDivision($division->id)
                    ->with('supervisor')
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get();

                foreach ($deploymentLocations as $location) {
                    $locationEmployees = $rootEmployeesByLocation->get($location->id, collect());

                    $locationNode = [
                        'name' => $location->name,
                        'node_type' => 'location',
                        'employee_number' => null,
                        'position' => __('railsky.hierarchy.deployment_location'),
                        'department' => null,
                        'operational_division' => null,
                        'deployment_location' => null,
                        // The Einsatzstelle's supervisor_id is what Employee::boot() also uses to
                        // auto-assign supervisors to employees created at this location.
                        'supervisor_name' => $location->supervisor ? $location->supervisor->first_name.' '.$location->supervisor->last_name : null,
                        'subordinates_count' => $locationEmployees->count(),
                        'passport_photo' => null,
                        'is_empty' => $locationEmployees->isEmpty(),
                        'children' => $locationEmployees->map(fn ($employee) => $this->buildEmployeeNode($employee))->toArray(),
                    ];

                    $divisionNode['children'][] = $locationNode;
                }

                // Root employees without a deployment location stay directly under the
                // division, as before.
                $employeesWithoutLocation = $rootEmployeesByLocation->get(null, collect());
                foreach ($employeesWithoutLocation as $employee) {
                    $divisionNode['children'][] = $this->buildEmployeeNode($employee);
                }

                // A division has no supervisor field of its own — but the root employee(s)
                // sitting directly under it (no location, no supervisor above them) are its
                // de facto leadership, so surface their name(s) the same way.
                if ($employeesWithoutLocation->isNotEmpty()) {
                    $divisionNode['supervisor_name'] = $employeesWithoutLocation
                        ->map(fn ($employee) => $employee->first_name.' '.$employee->last_name)
                        ->implode(', ');
                }

                // Always add the division node, even when it has no employees yet.
                $root['children'][] = $divisionNode;
                $root['subordinates_count'] += $divisionNode['subordinates_count'];
            }

            // Employees not assigned to any operational division at all would otherwise never
            // appear in the chart — surface them under a synthetic "unassigned" group instead
            // of silently dropping them.
            $unassignedEmployees = Employee::whereNull('operational_division_id')
                ->whereNull('supervisor_id')
                ->with([
                    'subordinates' => function ($query) {
                        $query->with(['subordinates', 'operationalDivision', 'deploymentLocation', 'supervisor']);
                    },
                    'operationalDivision',
                    'deploymentLocation',
                ])
                ->get();

            if ($unassignedEmployees->isNotEmpty()) {
                $unassignedNode = [
                    'name' => __('railsky.hierarchy.unassigned'),
                    'node_type' => 'group',
                    'employee_number' => null,
                    'position' => null,
                    'department' => null,
                    'operational_division' => null,
                    'deployment_location' => null,
                    'supervisor_name' => null,
                    'subordinates_count' => $unassignedEmployees->count(),
                    'passport_photo' => null,
                    'is_empty' => false,
                    'children' => $unassignedEmployees->map(fn ($employee) => $this->buildEmployeeNode($employee))->toArray(),
                ];

                $root['children'][] = $unassignedNode;
                $root['subordinates_count'] += $unassignedNode['subordinates_count'];
            }

            // No divisions and no unassigned root employees at all yet — nothing to group by,
            // so fall back to whatever root-level employees exist (covers the very first setup
            // before any Betriebsteil has been created).
            if (empty($root['children'])) {
                $rootEmployees = Employee::whereNull('supervisor_id')
                    ->with([
                        'subordinates' => function ($query) {
                            $query->with(['subordinates', 'operationalDivision', 'deploymentLocation', 'supervisor']);
                        },
                        'operationalDivision',
                        'deploymentLocation',
                    ])
                    ->get();

                foreach ($rootEmployees as $employee) {
                    $root['children'][] = $this->buildEmployeeNode($employee);
                    $root['subordinates_count']++;
                }
            }

            return response()->json($root);
        } catch (\Exception $e) {
            \Log::error('Error generating hierarchy data: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Failed to generate hierarchy data: '.$e->getMessage()], 500);
        }
    }

    /**
     * Recursively build employee node with children
     */
    private function buildEmployeeNode(Employee $employee): array
    {
        $node = [
            'id' => $employee->id,
            'name' => $employee->first_name.' '.$employee->last_name,
            'node_type' => 'employee',
            'employee_number' => $employee->employee_number,
            'position' => $employee->position,
            'department' => $employee->department,
            'operational_division' => $employee->operationalDivision ? $employee->operationalDivision->name : null,
            'deployment_location' => $employee->deploymentLocation ? $employee->deploymentLocation->name : null,
            'supervisor_name' => $employee->supervisor ? $employee->supervisor->first_name.' '.$employee->supervisor->last_name : null,
            'subordinates_count' => $employee->subordinates->count(),
            'passport_photo' => $employee->passport_photo ? asset('storage/'.$employee->passport_photo) : null,
        ];

        // Add children if they exist
        if ($employee->subordinates->isNotEmpty()) {
            $node['children'] = $employee->subordinates->map(function ($subordinate) {
                return $this->buildEmployeeNode($subordinate);
            })->toArray();
        }

        return $node;
    }
}
