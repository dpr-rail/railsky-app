<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\EmployeeCompleteResource;
use App\Http\Resources\Api\V1\SecurityEventResource;
use App\Models\Employee;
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
                'operationalDivision',
                'deploymentLocation',
                'divisionAssignments.operationalDivision',
                'functionAssignments.employeeFunction',
                'qualifications.competencyType',
                'medicalExaminations.medicalExaminationType',
                'languageSkills.language',
                'monitorings',
                'suspensions.suspensionReason',
                'drivingLicenses',
                'additionalCertificates',
                'actionPlans',
                'actionPlans.tasks',
                'securityEvents',
            ])
            ->get();

        // Extract all related data from employees
        $qualifications = [];
        $drivingLicenses = [];
        $languageSkills = [];
        $additionalCertificates = [];
        $medicalExaminations = [];
        $functionAssignments = [];
        $divisionAssignments = [];
        $suspensions = [];
        $employeeMonitorings = [];
        $actionPlans = [];
        $actionPlanTasks = [];

        foreach ($employees as $employee) {
            if ($employee->qualifications) {
                foreach ($employee->qualifications as $qual) {
                    $qualifications[] = [
                        'id' => $qual->id,
                        'employee_id' => $qual->employee_id,
                        'qualification_type_id' => $qual->competency_type_id,
                        'qualification_type_name' => $qual->competencyType->name ?? null,
                        'certificate_number' => $qual->certificate_number,
                        'issue_date' => $qual->issue_date,
                        'expiry_date' => $qual->expiry_date,
                        'last_refresher_date' => $qual->last_refresher_date,
                        'issuing_authority' => $qual->issuing_authority,
                        'status' => $qual->status,
                        'notes' => $qual->notes,
                        'updated_at' => $qual->updated_at,
                    ];
                }
            }

            if ($employee->functionAssignments) {
                foreach ($employee->functionAssignments as $func) {
                    $functionAssignments[] = [
                        'id' => $func->id,
                        'employee_id' => $func->employee_id,
                        'function_id' => $func->employee_function_id,
                        'function_name' => $func->employeeFunction->name ?? null,
                        'start_date' => $func->assigned_at,
                        'end_date' => $func->valid_until,
                        'notes' => $func->notes,
                        'updated_at' => $func->updated_at,
                    ];
                }
            }

            if ($employee->medicalExaminations) {
                foreach ($employee->medicalExaminations as $exam) {
                    $medicalExaminations[] = [
                        'id' => $exam->id,
                        'employee_id' => $exam->employee_id,
                        'examination_type_id' => $exam->medical_examination_type_id,
                        'examination_type_name' => $exam->medicalExaminationType->name ?? null,
                        'examination_date' => $exam->examination_date,
                        'next_due_date' => $exam->next_due_date,
                        'result' => $exam->result,
                        'notes' => $exam->notes,
                        'updated_at' => $exam->updated_at,
                    ];
                }
            }

            if ($employee->languageSkills) {
                foreach ($employee->languageSkills as $lang) {
                    $languageSkills[] = [
                        'id' => $lang->id,
                        'employee_id' => $lang->employee_id,
                        'language_id' => $lang->language_id,
                        'language_name' => $lang->language->name ?? null,
                        'proficiency_level' => $lang->proficiency_level,
                        'notes' => $lang->notes,
                        'updated_at' => $lang->updated_at,
                    ];
                }
            }

            if ($employee->drivingLicenses) {
                foreach ($employee->drivingLicenses as $license) {
                    $drivingLicenses[] = [
                        'id' => $license->id,
                        'employee_id' => $license->employee_id,
                        'license_number' => $license->license_number,
                        'issue_date' => $license->issue_date,
                        'expiry_date' => $license->expiry_date,
                        'issuing_authority' => $license->issuing_authority,
                        'categories' => $license->categories,
                        'notes' => $license->notes,
                        'updated_at' => $license->updated_at,
                    ];
                }
            }

            if ($employee->additionalCertificates) {
                foreach ($employee->additionalCertificates as $cert) {
                    $additionalCertificates[] = [
                        'id' => $cert->id,
                        'employee_id' => $cert->employee_id,
                        'certificate_number' => $cert->certificate_number,
                        'issue_date' => $cert->issue_date,
                        'expiry_date' => $cert->expiry_date,
                        'issuing_authority' => $cert->issuing_authority,
                        'certificate_type' => $cert->certificate_type,
                        'notes' => $cert->notes,
                        'updated_at' => $cert->updated_at,
                    ];
                }
            }

            if ($employee->suspensions) {
                foreach ($employee->suspensions as $susp) {
                    $suspensions[] = [
                        'id' => $susp->id,
                        'employee_id' => $susp->employee_id,
                        'suspension_reason_id' => $susp->suspension_reason_id,
                        'suspension_reason_name' => $susp->suspensionReason->name ?? null,
                        'start_date' => $susp->start_date,
                        'end_date' => $susp->end_date,
                        'notes' => $susp->notes,
                        'updated_at' => $susp->updated_at,
                    ];
                }
            }

            if ($employee->divisionAssignments) {
                foreach ($employee->divisionAssignments as $div) {
                    $divisionAssignments[] = [
                        'id' => $div->id,
                        'employee_id' => $div->employee_id,
                        'division_id' => $div->operational_division_id,
                        'division_name' => $div->operationalDivision->name ?? null,
                        'start_date' => $div->start_date,
                        'end_date' => $div->end_date,
                        'updated_at' => $div->updated_at,
                    ];
                }
            }

            if ($employee->monitorings) {
                foreach ($employee->monitorings as $mon) {
                    $employeeMonitorings[] = [
                        'id' => $mon->id,
                        'employee_id' => $mon->employee_id,
                        'monitoring_cycle_id' => $mon->monitoring_cycle_id,
                        'notes' => $mon->notes,
                        'updated_at' => $mon->updated_at,
                    ];
                }
            }

            if ($employee->actionPlans) {
                foreach ($employee->actionPlans as $plan) {
                    $actionPlans[] = [
                        'id' => $plan->id,
                        'employee_id' => $plan->employee_id,
                        'title' => $plan->title,
                        'description' => $plan->description,
                        'status' => $plan->status,
                        'updated_at' => $plan->updated_at,
                    ];

                    if ($plan->tasks) {
                        foreach ($plan->tasks as $task) {
                            $actionPlanTasks[] = [
                                'id' => $task->id,
                                'action_plan_id' => $task->employee_action_plan_id,
                                'title' => $task->title,
                                'status' => $task->status,
                                'updated_at' => $task->updated_at,
                            ];
                        }
                    }
                }
            }
        }

        // Get involved persons for security events
        $securityEventInvolvedPersons = [];
        $securityEvents = $this->getAuthorizedSecurityEvents($user);
        $securityEventIds = collect($securityEvents)->pluck('id')->toArray();

        if (! empty($securityEventIds)) {
            $involvedPersons = \App\Models\SecurityEventInvolvedPerson::whereIn('security_event_id', $securityEventIds)
                ->with('employee')
                ->get();

            foreach ($involvedPersons as $ip) {
                $securityEventInvolvedPersons[] = [
                    'id' => $ip->id,
                    'security_event_id' => $ip->security_event_id,
                    'employee_id' => $ip->employee_id,
                    'employee_name' => $ip->employee ? ($ip->employee->first_name.' '.$ip->employee->last_name) : null,
                    'involvement_type' => $ip->involvement_type,
                    'responsibility_level' => $ip->responsibility_level,
                    'role_description' => $ip->role_description,
                    'actions_taken' => $ip->actions_taken,
                    'statement' => $ip->statement,
                    'statement_verified' => $ip->statement_verified,
                    'statement_date' => $ip->statement_date,
                    'notes' => $ip->notes,
                    'updated_at' => $ip->updated_at,
                ];
            }
        }

        return response()->json([
            'employees' => EmployeeCompleteResource::collection($employees),
            'monitoring_events' => $this->getAuthorizedMonitoringEvents($user),
            'qualifications' => $qualifications,
            'driving_licenses' => $drivingLicenses,
            'language_skills' => $languageSkills,
            'additional_certificates' => $additionalCertificates,
            'medical_examinations' => $medicalExaminations,
            'function_assignments' => $functionAssignments,
            'division_assignments' => $divisionAssignments,
            'suspensions' => $suspensions,
            'employee_monitorings' => $employeeMonitorings,
            'action_plans' => $actionPlans,
            'action_plan_tasks' => $actionPlanTasks,
            'security_events' => $securityEvents,
            'security_event_involved_persons' => $securityEventInvolvedPersons,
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
        if (! $user->hasRole('super_admin')) {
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
        if (! $user->hasRole('super_admin')) {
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
