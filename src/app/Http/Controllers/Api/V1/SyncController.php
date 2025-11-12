<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\EmployeeCompleteResource;
use App\Http\Resources\Api\V1\SecurityEventResource;
use App\Models\Employee;
use App\Models\EmployeeMonitoringEvent;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SyncController extends Controller
{
    /**
     * Full sync - Get all authorized employees with complete details
     *
     * GET /api/v1/sync/full
     */
    public function fullSync(Request $request)
    {
        $user = $request->user();

        // Get all employees user is authorized to see
        $employees = $this->getAuthorizedEmployees($user)
            ->with([
                'contacts',
                'divisionAssignments.operationalDivision',
                'functionAssignments.employeeFunction',
                'qualifications.competencyType',
                'medicalExaminations.medicalExaminationType',
                'languageSkills.language',
                'monitorings',
                'monitoringEvents.monitoringEvent',
                'blockings.blockingType',
                'drivingLicenses',
                'additionalCertificates',
            ])
            ->get();

        // Get lookup tables
        $lookups = $this->getLookupTables($user);

        // Get user permissions
        $permissions = $this->getUserPermissions($user);

        return response()->json([
            'employees' => EmployeeCompleteResource::collection($employees),
            'monitoring_events' => $this->getAuthorizedMonitoringEvents($user),
            'security_events' => $this->getAuthorizedSecurityEvents($user),
            'lookups' => $lookups,
            'user_permissions' => $permissions,
            'sync_timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Delta sync - Get only changes since last sync
     *
     * GET /api/v1/sync/delta?since={timestamp}
     */
    public function deltaSync(Request $request)
    {
        $request->validate([
            'since' => 'required|date',
        ]);

        $user = $request->user();
        $since = $request->date('since');

        // Get updated employees
        $updatedEmployees = $this->getAuthorizedEmployees($user)
            ->where('updated_at', '>', $since)
            ->with([
                'contacts',
                'divisionAssignments',
                'functionAssignments',
                'qualifications',
                'medicalExaminations',
                'languageSkills',
                'monitorings',
                'monitoringEvents',
                'blockings',
                'drivingLicenses',
                'additionalCertificates',
            ])
            ->get();

        // Get deleted employees (soft deleted)
        $deletedEmployeeIds = Employee::onlyTrashed()
            ->where('updated_at', '>', $since)
            ->pluck('id');

        // Get newly visible employees (e.g., user got new division assignments)
        $newEmployeeIds = $this->getNewlyVisibleEmployees($user, $since);

        return response()->json([
            'updated_employees' => EmployeeCompleteResource::collection($updatedEmployees),
            'new_employee_ids' => $newEmployeeIds,
            'deleted_employee_ids' => $deletedEmployeeIds,
            'updated_monitoring_events' => $this->getUpdatedMonitoringEvents($user, $since),
            'updated_security_events' => $this->getUpdatedSecurityEvents($user, $since),
            'deleted_security_event_ids' => $this->getDeletedSecurityEvents($since),
            'sync_timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Initial sync - Get essential lookup tables and user permissions.
     * Now requires authentication to access tenant-specific lookup tables.
     *
     * GET /api/v1/sync/initial
     */
    public function initialSync(Request $request)
    {
        $user = $request->user();

        // Get authorized employees for this user with all relationships
        $employees = $this->getAuthorizedEmployees($user)
            ->with([
                'divisionAssignments',
                'functionAssignments',
                'qualifications',
                'medicalExaminations',
                'languageSkills',
                'monitorings',
                'suspensions',
                'drivingLicenses',
                'additionalCertificates',
                'actionPlans',
                'actionPlanTasks',
                'securityEvents',
            ])
            ->get();

        return response()->json([
            'employees' => EmployeeCompleteResource::collection($employees),
            'monitoring_events' => $this->getAuthorizedMonitoringEvents($user),
            'qualifications' => [],
            'driving_licenses' => [],
            'language_skills' => [],
            'additional_certificates' => [],
            'medical_examinations' => [],
            'function_assignments' => [],
            'division_assignments' => [],
            'suspensions' => [],
            'employee_monitorings' => [],
            'action_plans' => [],
            'action_plan_tasks' => [],
            'security_events' => $this->getAuthorizedSecurityEvents($user),
            'security_event_involved_persons' => [],
            'lookups' => $this->getLookupTables(),
            'user_permissions' => $this->getUserPermissions($user),
            'sync_timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Get lookup tables for offline use
     */
    protected function getLookupTables(): array
    {
        return [
            'qualification_types' => DB::table('qualification_types')->get(),
            'medical_examination_types' => DB::table('medical_examination_types')->get(),
            'monitoring_event_types' => DB::table('monitoring_event_types')
                ->get(),
            'suspension_reasons' => DB::table('suspension_reasons')->get(),
            'operational_divisions' => DB::table('operational_divisions')
                ->get(),
            'employee_functions' => DB::table('employee_functions')
                ->get(),
            'language_skills' => DB::table('language_skills')->get(),

            // Security Events lookups
            'event_types' => DB::table('event_types')->get(),
            'severity_levels' => DB::table('severity_levels')->get(),
            'event_statuses' => DB::table('event_statuses')->get(),
            'csm_classifications' => SecurityEvent::CSM_CLASSIFICATIONS,
            'involvement_types' => \App\Models\SecurityEventInvolvedPerson::INVOLVEMENT_TYPES,
            'responsibility_levels' => \App\Models\SecurityEventInvolvedPerson::RESPONSIBILITY_LEVELS,
        ];
    }


    /**
     * Get authorized employees based on user permissions
     */
    protected function getAuthorizedEmployees(User $user): Builder
    {
        $query = Employee::query();

        // SuperAdmin sees all
        if ($user->hasRole('super_admin')) {
            return $query;
        }

        // Tenant-Admin sees all in their tenant
        if ($user->hasRole('tenant_admin')) {
            return $query;
        }

        // Regular users: Filter by operational division assignments
        $userDivisionIds = $user->operationalDivisions()->pluck('operational_division_id');

        if ($userDivisionIds->isEmpty()) {
            return $query->whereRaw('1 = 0'); // No assignments → no employees
        }

        return $query->whereHas('divisionAssignments', function ($q) use ($userDivisionIds) {
            $q->whereIn('operational_division_id', $userDivisionIds);
        });
    }

    /**
     * Get authorized monitoring events for user
     */
    protected function getAuthorizedMonitoringEvents(User $user): array
    {
        $employeeIds = $this->getAuthorizedEmployees($user)->pluck('id');

        return \App\Models\EmployeeMonitoringEventExecution::whereHas('employeeMonitoring', function ($q) use ($employeeIds) {
            $q->whereIn('employee_id', $employeeIds);
        })
            ->with(['employeeMonitoring.employee'])
            ->get()
            ->toArray();
    }

    /**
     * Get updated monitoring events since timestamp
     */
    protected function getUpdatedMonitoringEvents(User $user, $since): array
    {
        $employeeIds = $this->getAuthorizedEmployees($user)->pluck('id');

        return \App\Models\EmployeeMonitoringEventExecution::whereHas('employeeMonitoring', function ($q) use ($employeeIds) {
            $q->whereIn('employee_id', $employeeIds);
        })
            ->where('updated_at', '>', $since)
            ->with(['employeeMonitoring.employee'])
            ->get()
            ->toArray();
    }

    /**
     * Get user permissions for client-side validation
     */
    protected function getUserPermissions(User $user): array
    {
        return [
            'can_create_employees' => $user->can('create', Employee::class),
            'can_update_employees' => $user->can('update', Employee::class),
            'can_delete_employees' => $user->can('delete', Employee::class),
            'can_conduct_monitoring' => $user->can('conductMonitoring', Employee::class),
            'can_create_security_events' => $user->can('create', SecurityEvent::class),
            'can_update_security_events' => $user->can('update', SecurityEvent::class),
            'can_view_security_events' => $user->can('viewAny', SecurityEvent::class),
            'is_super_admin' => $user->hasRole('super_admin'),
            'is_tenant_admin' => $user->hasRole('tenant_admin'),
            'assigned_divisions' => $user->operationalDivisions()->pluck('operational_divisions.id')->toArray(),
        ];
    }

    /**
     * Get newly visible employees (e.g., after user got new division assignments)
     */
    protected function getNewlyVisibleEmployees(User $user, $since): array
    {
        // This would require tracking user division assignment changes
        // For now, return empty array - can be implemented later
        return [];
    }

    /**
     * Get authorized security events for user
     */
    protected function getAuthorizedSecurityEvents(User $user): array
    {
        $query = SecurityEvent::with([
            'eventType',
            'severityLevel',
            'eventStatus',
            'reportedByEmployee',
            'assignedToEmployee',
            'closedByEmployee',
            'involvedPersons.employee',
        ]);

        // Filter based on user permissions
        if (!$user->hasRole('super_admin')) {
            // Get employee IDs user is authorized to see
            $employeeIds = $this->getAuthorizedEmployees($user)->pluck('id');

            // User can see security events where:
            // - They are the reporter
            // - They are assigned to investigate
            // - Any involved person is an employee they can see
            $query->where(function ($q) use ($user, $employeeIds) {
                $q->where('reported_by_employee_id', $user->employee_id)
                  ->orWhere('assigned_to_employee_id', $user->employee_id)
                  ->orWhereHas('involvedPersons', function ($q) use ($employeeIds) {
                      $q->whereIn('employee_id', $employeeIds);
                  });
            });
        }

        return SecurityEventResource::collection($query->get())->resolve();
    }

    /**
     * Get updated security events since timestamp
     */
    protected function getUpdatedSecurityEvents(User $user, $since): array
    {
        $query = SecurityEvent::with([
            'eventType',
            'severityLevel',
            'eventStatus',
            'reportedByEmployee',
            'assignedToEmployee',
            'closedByEmployee',
            'involvedPersons.employee',
        ])->where('updated_at', '>', $since);

        // Apply same filtering as getAuthorizedSecurityEvents
        if (!$user->hasRole('super_admin')) {
            $employeeIds = $this->getAuthorizedEmployees($user)->pluck('id');

            $query->where(function ($q) use ($user, $employeeIds) {
                $q->where('reported_by_employee_id', $user->employee_id)
                  ->orWhere('assigned_to_employee_id', $user->employee_id)
                  ->orWhereHas('involvedPersons', function ($q) use ($employeeIds) {
                      $q->whereIn('employee_id', $employeeIds);
                  });
            });
        }

        return SecurityEventResource::collection($query->get())->resolve();
    }

    /**
     * Get deleted security events since timestamp
     */
    protected function getDeletedSecurityEvents($since): array
    {
        return SecurityEvent::onlyTrashed()
            ->where('deleted_at', '>', $since)
            ->pluck('id')
            ->toArray();
    }
}
