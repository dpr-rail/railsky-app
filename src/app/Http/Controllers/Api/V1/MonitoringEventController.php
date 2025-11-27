<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MonitoringEvent;
use App\Models\EmployeeMonitoringEventExecution;
use Illuminate\Http\Request;

class MonitoringEventController extends Controller
{
    /**
     * Get monitoring event templates that are used by employee executions
     *
     * Returns only templates that have at least one execution assigned to the tenant
     */
    public function index(Request $request)
    {
        $tenantId = $request->header('X-Tenant');
        $updatedSince = $request->query('updated_since');

        // Get all monitoring_event_ids from executions for this tenant
        // Note: tenant_id filtering is automatic via database connection
        $relevantEventIds = EmployeeMonitoringEventExecution::query()
            ->whereHas('employeeMonitoring.employee')
            ->whereNotNull('monitoring_event_id')
            ->distinct()
            ->pluck('monitoring_event_id');

        // Query MonitoringEvents with all fields including evaluation_criteria
        $query = MonitoringEvent::query()
            ->whereIn('id', $relevantEventIds)
            ->select([
                'id',
                'monitoring_cycle_id',
                'monitoring_event_type_id',
                'name',
                'description',
                'is_mandatory',
                'evaluation_criteria',  // JSON field with criteria
                'instructions',
                'observation_templates',
                'recommendation_templates',
                'required_documentation',
                'due_after_days',
                'due_before_days',
                'duration_minutes',
                'allows_early_completion',
                'reminder_days_before',
                'scheduling_type',
                'created_at',
                'updated_at',
            ]);

        if ($updatedSince) {
            $query->where('updated_at', '>', $updatedSince);
        }

        $events = $query->get();

        return response()->json([
            'data' => $events,
            'count' => $events->count(),
        ]);
    }

    public function complete(Request $request, $id)
    {
        return response()->json([]);
    }
}
