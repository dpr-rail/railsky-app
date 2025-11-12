<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\SubscriptionItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class TenantDataDeletionService
{
    /**
     * Delete all tenant data for a specific module
     *
     * @param Tenant $tenant
     * @param string $moduleCode (e.g., 'personnel_module', 'infrastructure_module')
     * @return array Audit log data
     */
    public function deleteModuleData(Tenant $tenant, string $moduleCode): array
    {
        $auditLog = [
            'tenant_id' => $tenant->id,
            'tenant_name' => $tenant->name,
            'module_code' => $moduleCode,
            'deletion_timestamp' => now()->toDateTimeString(),
            'deleted_by_user_id' => auth()->id(),
            'deleted_by_user_email' => auth()->user()->email,
            'tables_affected' => [],
            'total_records_deleted' => 0,
        ];

        DB::beginTransaction();

        try {
            // Determine which tables to delete based on module
            $tablesToDelete = $this->getModuleTables($moduleCode);

            foreach ($tablesToDelete as $tableName) {
                $deletedCount = $this->deleteTableRecords($tenant->id, $tableName);

                if ($deletedCount > 0) {
                    $auditLog['tables_affected'][] = [
                        'table_name' => $tableName,
                        'records_deleted' => $deletedCount,
                    ];
                    $auditLog['total_records_deleted'] += $deletedCount;
                }
            }

            // Mark subscription as permanently deleted
            $subscription = SubscriptionItem::where('tenant_id', $tenant->id)
                ->where('item_code', $moduleCode)
                ->first();

            if ($subscription) {
                $subscription->delete();
                $auditLog['subscription_deleted'] = true;
            }

            DB::commit();

            // Log the deletion
            Log::channel('audit')->critical('Module data permanently deleted', $auditLog);

            // Send email with audit log
            $this->sendAuditLogEmail($tenant, $auditLog);

            return $auditLog;

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Failed to delete module data', [
                'tenant_id' => $tenant->id,
                'module_code' => $moduleCode,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * Get tables associated with a specific module
     */
    private function getModuleTables(string $moduleCode): array
    {
        $moduleTables = [
            'personal_management' => [
                // Core Personnel Tables
                'employees',
                'employee_contacts',
                'employee_division_assignments',
                'employee_function_assignments',
                'employee_qualifications',

                // Medical/Psychological Examinations
                'medical_examinations',
                'psychological_examinations',

                // Monitoring & Events
                'employee_monitorings',
                'employee_monitoring_events',
                'employee_monitoring_event_executions',
                'employee_monitoring_event_notification_logs',

                // Blocking/Restrictions
                'employee_blockings',
                'employee_blocking_actions',

                // Driver Licenses & Certificates
                'driving_licenses',
                'driving_license_classes',
                'driving_license_restrictions',
                'additional_certificates',

                // Language Skills
                'language_skills',

                // Training (if implemented)
                'training_plans',
                'training_sessions',
                'training_completions',

                // Exams (if implemented)
                'exam_registrations',
                'exam_results',

                // Operational Divisions for this module
                'operational_divisions', // Will need tenant_id check
            ],

            'infrastructure_module' => [
                // RailML Infrastructure Tables
                'railml_infrastructure_networks',
                'railml_infrastructure_lines',
                'railml_infrastructure_tracks',
                'railml_infrastructure_track_elements',
                'railml_infrastructure_speed_sections',
                'railml_infrastructure_switches',
                'railml_infrastructure_crossings',
                'railml_infrastructure_signals',
                'railml_infrastructure_platforms',
                'railml_infrastructure_level_crossings',
                // Add more as needed...
            ],
        ];

        return $moduleTables[$moduleCode] ?? [];
    }

    /**
     * Delete records from a specific table for a tenant
     */
    private function deleteTableRecords(int $tenantId, string $tableName): int
    {
        try {
            // Check if table has tenant_id column
            $hasTenatId = DB::getSchemaBuilder()->hasColumn($tableName, 'tenant_id');

            if (!$hasTenatId) {
                Log::warning("Table {$tableName} does not have tenant_id column, skipping");
                return 0;
            }

            // Soft delete if possible, otherwise hard delete
            $hasSoftDeletes = DB::getSchemaBuilder()->hasColumn($tableName, 'deleted_at');

            if ($hasSoftDeletes) {
                // Soft delete first
                $count = DB::table($tableName)
                    ->where('tenant_id', $tenantId)
                    ->whereNull('deleted_at')
                    ->update(['deleted_at' => now()]);

                // Then force delete
                DB::table($tableName)
                    ->where('tenant_id', $tenantId)
                    ->delete();
            } else {
                $count = DB::table($tableName)
                    ->where('tenant_id', $tenantId)
                    ->delete();
            }

            return $count;

        } catch (\Exception $e) {
            Log::error("Failed to delete records from {$tableName}", [
                'tenant_id' => $tenantId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Send audit log email to tenant admin(s)
     */
    private function sendAuditLogEmail(Tenant $tenant, array $auditLog): void
    {
        try {
            // Get all tenant admins
            $adminEmails = $tenant->users()
                ->whereHas('roles', function ($query) {
                    $query->where('name', 'tenant_admin');
                })
                ->pluck('email')
                ->toArray();

            if (empty($adminEmails)) {
                Log::warning('No tenant admins found to send audit log email', [
                    'tenant_id' => $tenant->id,
                ]);
                return;
            }

            // Send email with audit log
            Mail::send('emails.module-deletion-audit', ['auditLog' => $auditLog], function ($message) use ($adminEmails, $tenant, $auditLog) {
                $message->to($adminEmails)
                    ->subject("Daten-Löschung abgeschlossen - {$tenant->name} - {$auditLog['module_code']}");
            });

            Log::info('Audit log email sent', [
                'tenant_id' => $tenant->id,
                'recipients' => $adminEmails,
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send audit log email', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);
            // Don't throw - email failure shouldn't stop the deletion process
        }
    }

    /**
     * Check if tenant admin can delete module data
     */
    public function canDeleteModuleData(Tenant $tenant, string $moduleCode): bool
    {
        $subscription = SubscriptionItem::where('tenant_id', $tenant->id)
            ->where('item_code', $moduleCode)
            ->first();

        if (!$subscription) {
            return false;
        }

        // Can only delete if cancelled or expired/deactivated
        return in_array($subscription->status, [
            SubscriptionItem::STATUS_CANCELLED,
            SubscriptionItem::STATUS_EXPIRED,
            SubscriptionItem::STATUS_READ_ONLY,
            SubscriptionItem::STATUS_DEACTIVATED,
        ]);
    }
}
