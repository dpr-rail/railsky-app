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
            if (!Auth::check()) {
                return response()->json(['error' => 'Unauthenticated'], 401);
            }

            $user = Auth::user();
            if (!$user || !$user->tenant_id) {
                return response()->json(['error' => 'No tenant found'], 404);
            }

            $tenant = $user->tenant;

            // Create tenant as root node
            $root = [
                'name' => $tenant ? $tenant->name : 'Organization',
                'employee_number' => null,
                'position' => __('railsky.hierarchy.root'),
                'department' => null,
                'subordinates_count' => 0,
                'children' => []
            ];

            // Get all operational divisions (no tenant_id needed - separate DB per tenant)
            $operationalDivisions = \App\Models\OperationalDivision::with(['employees' => function($query) {
                    $query->with(['subordinates', 'operationalDivision', 'deploymentLocation']);
                }])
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
                    'children' => []
                ];

                // Get root employees for this division (those without supervisors)
                $rootEmployees = $division->employees->filter(function($employee) {
                    return is_null($employee->supervisor_id);
                });

                // Build employee nodes under this division
                foreach ($rootEmployees as $employee) {
                    $divisionNode['children'][] = $this->buildEmployeeNode($employee);
                }

                // Add division node to root if it has employees
                if (!empty($divisionNode['children'])) {
                    $root['children'][] = $divisionNode;
                    $root['subordinates_count'] += $divisionNode['subordinates_count'];
                }
            }

            // If no divisions with employees, show root employees directly
            if (empty($root['children'])) {
                $rootEmployees = Employee::whereNull('supervisor_id')
                    ->with([
                        'subordinates' => function($query) {
                            $query->with(['subordinates', 'operationalDivision', 'deploymentLocation']);
                        },
                        'operationalDivision',
                        'deploymentLocation'
                    ])
                    ->get();

                foreach ($rootEmployees as $employee) {
                    $root['children'][] = $this->buildEmployeeNode($employee);
                    $root['subordinates_count']++;
                }
            }

            return response()->json($root);
        } catch (\Exception $e) {
            \Log::error('Error generating hierarchy data: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Failed to generate hierarchy data: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Recursively build employee node with children
     */
    private function buildEmployeeNode(Employee $employee): array
    {
        $node = [
            'id' => $employee->id,
            'name' => $employee->first_name . ' ' . $employee->last_name,
            'employee_number' => $employee->employee_number,
            'position' => $employee->position,
            'department' => $employee->department,
            'operational_division' => $employee->operationalDivision ? $employee->operationalDivision->name : null,
            'deployment_location' => $employee->deploymentLocation ? $employee->deploymentLocation->name : null,
            'subordinates_count' => $employee->subordinates->count(),
            'passport_photo' => $employee->passport_photo ? asset('storage/' . $employee->passport_photo) : null,
        ];

        // Add children if they exist
        if ($employee->subordinates->isNotEmpty()) {
            $node['children'] = $employee->subordinates->map(function($subordinate) {
                return $this->buildEmployeeNode($subordinate);
            })->toArray();
        }

        return $node;
    }
}
