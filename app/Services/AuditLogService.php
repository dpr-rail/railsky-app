<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

class AuditLogService
{
    public function log(
        string $event,
        Model $model,
        array $oldValues = [],
        array $newValues = [],
        ?string $tags = null
    ): void {
        try {
            $user = Auth::user();
            $tenantId = $this->resolveTenantId($user);

            $changedFields = ! empty($oldValues) && ! empty($newValues)
                ? array_keys(array_diff_assoc($newValues, $oldValues))
                : null;

            AuditLog::create([
                'tenant_id' => $tenantId,
                'user_id' => $user?->id,
                'user_email' => $user?->email,
                'user_name' => $user?->name,
                'ip_address' => Request::ip(),
                'user_agent' => Request::userAgent(),
                'event' => $event,
                'auditable_type' => get_class($model),
                'auditable_id' => $model->getKey(),
                'auditable_label' => $this->resolveLabel($model),
                'old_values' => $this->sanitize($oldValues),
                'new_values' => $this->sanitize($newValues),
                'changed_fields' => $changedFields,
                'tags' => $tags,
                'url' => Request::fullUrl(),
                'http_method' => Request::method(),
            ]);
        } catch (\Throwable $e) {
            // Audit logging must never break the main request
            Log::error('AuditLogService: failed to write audit log', [
                'event' => $event,
                'model' => get_class($model),
                'model_id' => $model->getKey(),
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function logAuth(string $event, ?int $userId, ?string $email): void
    {
        try {
            AuditLog::create([
                'tenant_id' => null,
                'user_id' => $userId,
                'user_email' => $email,
                'user_name' => null,
                'ip_address' => Request::ip(),
                'user_agent' => Request::userAgent(),
                'event' => $event,
                'auditable_type' => 'User',
                'auditable_id' => $userId,
                'auditable_label' => $email,
                'tags' => 'auth',
                'url' => Request::fullUrl(),
                'http_method' => Request::method(),
            ]);
        } catch (\Throwable $e) {
            Log::error('AuditLogService: failed to write auth audit log', ['error' => $e->getMessage()]);
        }
    }

    public function logImpersonation(string $event, User $impersonator, User $impersonated): void
    {
        try {
            AuditLog::create([
                'tenant_id' => $this->resolveTenantId($impersonator),
                'user_id' => $impersonator->id,
                'user_email' => $impersonator->email,
                'user_name' => $impersonator->name,
                'ip_address' => Request::ip(),
                'user_agent' => Request::userAgent(),
                'event' => $event,
                'auditable_type' => User::class,
                'auditable_id' => $impersonated->id,
                'auditable_label' => $impersonated->email,
                'tags' => 'impersonation',
                'url' => Request::fullUrl(),
                'http_method' => Request::method(),
            ]);
        } catch (\Throwable $e) {
            Log::error('AuditLogService: failed to write impersonation audit log', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Record that report data left the system as a file (export or scheduled mail). Reports can contain
     * personal data, so who exported what — not the data itself — is kept in the immutable audit log.
     */
    public function logReportExport(string $format, string $dataset, string $name, int $rows, ?int $reportId = null, ?string $channel = 'download', ?\App\Models\User $user = null): void
    {
        try {
            $user ??= Auth::user();

            AuditLog::create([
                'tenant_id' => $this->resolveTenantId($user),
                'user_id' => $user?->id,
                'user_email' => $user?->email,
                'user_name' => $user?->name,
                'ip_address' => Request::ip(),
                'user_agent' => Request::userAgent(),
                'event' => 'report_export',
                'auditable_type' => 'Report',
                'auditable_id' => $reportId,
                'auditable_label' => $name,
                'new_values' => ['format' => $format, 'dataset' => $dataset, 'rows' => $rows, 'channel' => $channel],
                'tags' => 'export',
                'url' => Request::fullUrl(),
                'http_method' => Request::method(),
            ]);
        } catch (\Throwable $e) {
            Log::error('AuditLogService: failed to write report export audit log', ['error' => $e->getMessage()]);
        }
    }

    private function resolveTenantId($user): ?int
    {
        return current_tenant_id() ?? $user?->tenant_id ?? null;
    }

    private function resolveLabel(Model $model): ?string
    {
        foreach (['name', 'title', 'email', 'code', 'number'] as $field) {
            if (isset($model->{$field})) {
                return (string) $model->{$field};
            }
        }

        return null;
    }

    private function sanitize(array $values): array
    {
        $sensitive = ['password', 'password_confirmation', 'token', 'secret', 'api_key', 'pin', 'google2fa_secret'];

        foreach ($sensitive as $field) {
            if (array_key_exists($field, $values)) {
                $values[$field] = '[REDACTED]';
            }
        }

        return $values;
    }
}
