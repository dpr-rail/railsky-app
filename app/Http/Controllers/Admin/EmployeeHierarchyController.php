<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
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

            $tenant = current_tenant();

            // Create installation as root node
            $root = [
                'name' => $tenant->name,
                'employee_number' => null,
                'position' => __('railsky.hierarchy.root'),
                'department' => null,
                'subordinates_count' => 0,
                'children' => [],
            ];

            // Get all operational divisions (no tenant_id needed - separate DB per tenant).
            // Every division is shown, including ones without any employee yet — the admin
            // needs to see the full Betriebsteil structure, not just the staffed part of it.
            $operationalDivisions = \App\Models\OperationalDivision::with(['employees' => function ($query) {
                $query->with(['subordinates', 'operationalDivision', 'deploymentLocation']);
            }])
                ->orderBy('name')
                ->get();

            // Build operational division nodes
            foreach ($operationalDivisions as $division) {
                $divisionNode = [
                    'name' => $division->name,
                    'employee_number' => null,
                    'position' => $division->type === 'eiu' ? 'Eisenbahninfrastrukturunternehmen' : 'Eisenbahnverkehrsunternehmen',
                    'department' => null,
                    'operational_division' => null,
                    'deployment_location' => null,
                    'subordinates_count' => $division->employees->count(),
                    'passport_photo' => null,
                    'is_empty' => $division->employees->isEmpty(),
                    'children' => [],
                ];

                // Get root employees for this division (those without supervisors)
                $rootEmployees = $division->employees->filter(function ($employee) {
                    return is_null($employee->supervisor_id);
                });

                // Build employee nodes under this division
                foreach ($rootEmployees as $employee) {
                    $divisionNode['children'][] = $this->buildEmployeeNode($employee);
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
                        $query->with(['subordinates', 'operationalDivision', 'deploymentLocation']);
                    },
                    'operationalDivision',
                    'deploymentLocation',
                ])
                ->get();

            if ($unassignedEmployees->isNotEmpty()) {
                $unassignedNode = [
                    'name' => __('railsky.hierarchy.unassigned'),
                    'employee_number' => null,
                    'position' => null,
                    'department' => null,
                    'operational_division' => null,
                    'deployment_location' => null,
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
                            $query->with(['subordinates', 'operationalDivision', 'deploymentLocation']);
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
            'employee_number' => $employee->employee_number,
            'position' => $employee->position,
            'department' => $employee->department,
            'operational_division' => $employee->operationalDivision ? $employee->operationalDivision->name : null,
            'deployment_location' => $employee->deploymentLocation ? $employee->deploymentLocation->name : null,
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
