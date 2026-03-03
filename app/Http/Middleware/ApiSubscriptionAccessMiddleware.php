<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Models\ResourcePermission;
use App\Services\SubscriptionAccessService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class ApiSubscriptionAccessMiddleware
{
    /**
     * Handle an incoming API request with subscription and permission matrix checks
     *
     * This middleware validates:
     * 1. Tenant has active subscription for required module/feature (via Permission Matrix)
     * 2. API-Key (if used) has access to the module/feature
     * 3. Operating Unit quota is not exceeded (for create operations)
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string|null  $resourceType  'table' for DB table access (uses Permission Matrix)
     * @param  string|null  $resourceIdentifier  Table name or Resource class
     */
    public function handle(Request $request, Closure $next, ?string $resourceType = null, ?string $resourceIdentifier = null): Response
    {
        // Skip if no tenant context (public endpoints)
        if (! tenancy()->initialized) {
            return $next($request);
        }

        $tenant = tenancy()->tenant;
        $subscriptionService = app(SubscriptionAccessService::class);

        // Check if request is using API-Key authentication
        $apiKey = $request->attributes->get('api_key');

        // Determine resource access based on Permission Matrix
        if ($resourceType === 'table' && $resourceIdentifier) {
            // Database table access - check Permission Matrix
            $hasAccess = $this->checkTableAccess($tenant, $resourceIdentifier, $apiKey);

            if (! $hasAccess) {
                return $this->deniedResponse(
                    "Access denied: No active subscription or API key permission for table '{$resourceIdentifier}'.",
                    'SUBSCRIPTION_REQUIRED'
                );
            }
        } elseif ($resourceType === 'resource' && $resourceIdentifier) {
            // Filament Resource access - check via SubscriptionAccessService
            $hasAccess = $subscriptionService->canAccessResourceByClass($tenant, $resourceIdentifier);

            if (! $hasAccess) {
                return $this->deniedResponse(
                    "Access denied: No active subscription for resource '{$resourceIdentifier}'.",
                    'SUBSCRIPTION_REQUIRED'
                );
            }

            // If API-Key is used, also check API-Key's module access
            if ($apiKey && ! $this->apiKeyHasResourceAccess($apiKey, $resourceIdentifier)) {
                return $this->deniedResponse(
                    'Access denied: API key does not have permission for this resource.',
                    'API_KEY_FORBIDDEN'
                );
            }
        }

        // Check Operating Unit quota for create operations
        if ($request->isMethod('POST') && $this->isOperatingUnitEndpoint($request)) {
            $quotaCheck = $this->checkOperatingUnitQuota($tenant, $request);

            if (! $quotaCheck['allowed']) {
                return $this->deniedResponse(
                    $quotaCheck['message'],
                    'QUOTA_EXCEEDED'
                );
            }
        }

        return $next($request);
    }

    /**
     * Check if tenant has access to a specific database table via Permission Matrix
     */
    protected function checkTableAccess($tenant, string $tableName, ?ApiKey $apiKey): bool
    {
        // Get ResourcePermission for this table
        $resourcePermission = ResourcePermission::where('resource_type', ResourcePermission::TYPE_TABLE)
            ->where('resource_class', $tableName)
            ->first();

        if (! $resourcePermission) {
            // Table not registered in Permission Matrix - deny by default
            Log::warning('API access to unregistered table', [
                'tenant_id' => $tenant->id,
                'table' => $tableName,
            ]);

            return false;
        }

        // System tables are always accessible
        if ($resourcePermission->is_system_resource) {
            return true;
        }

        // Get tenant's active subscription items
        $activeItems = \App\Models\SubscriptionItem::where('tenant_id', $tenant->id)
            ->whereIn('item_type', [
                \App\Models\BillableItem::TYPE_MODULE,
                \App\Models\BillableItem::TYPE_FEATURE,
            ])
            ->where('status', \App\Models\SubscriptionItem::STATUS_ACTIVE)
            ->where('subscription_end', '>', now())
            ->pluck('item_code')
            ->toArray();

        if (empty($activeItems)) {
            return false;
        }

        // Check if any active item has access via Permission Matrix
        $hasAccess = \App\Models\ModuleFeatureResourceAccess::where('resource_permission_id', $resourcePermission->id)
            ->whereIn('billable_item_code', $activeItems)
            ->where('can_access', true)
            ->exists();

        if (! $hasAccess) {
            return false;
        }

        // If API-Key is used, also check API-Key's module access
        if ($apiKey) {
            // Get all modules/features that have access to this table
            $allowedItemCodes = \App\Models\ModuleFeatureResourceAccess::where('resource_permission_id', $resourcePermission->id)
                ->where('can_access', true)
                ->pluck('billable_item_code')
                ->toArray();

            // Check if API key has access to at least one of these modules
            foreach ($allowedItemCodes as $itemCode) {
                if ($apiKey->hasModuleAccess($itemCode)) {
                    return true;
                }
            }

            // API key doesn't have access to any required module
            return false;
        }

        return true;
    }

    /**
     * Check if API-Key has access to a Filament Resource
     */
    protected function apiKeyHasResourceAccess(ApiKey $apiKey, string $resourceClass): bool
    {
        // Get ResourcePermission for this resource
        $resourcePermission = ResourcePermission::where('resource_type', ResourcePermission::TYPE_RESOURCE)
            ->where('resource_class', $resourceClass)
            ->first();

        if (! $resourcePermission || $resourcePermission->is_system_resource) {
            return true;
        }

        // Get all modules/features that have access to this resource
        $allowedItemCodes = \App\Models\ModuleFeatureResourceAccess::where('resource_permission_id', $resourcePermission->id)
            ->where('can_access', true)
            ->pluck('billable_item_code')
            ->toArray();

        // Check if API key has access to at least one of these modules
        foreach ($allowedItemCodes as $itemCode) {
            if ($apiKey->hasModuleAccess($itemCode)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if endpoint is for creating Operating Units
     */
    protected function isOperatingUnitEndpoint(Request $request): bool
    {
        $path = $request->path();

        // Personnel Module Operating Units
        if (str_contains($path, 'operational-divisions') || str_contains($path, 'operating-units')) {
            return true;
        }

        // Infrastructure Module Operating Units (when implemented)
        if (str_contains($path, 'infrastructure/operating-units')) {
            return true;
        }

        return false;
    }

    /**
     * Check Operating Unit quota before creating new units
     */
    protected function checkOperatingUnitQuota($tenant, Request $request): array
    {
        $subscriptionService = app(SubscriptionAccessService::class);

        // Determine which operating unit type based on endpoint
        if (str_contains($request->path(), 'personnel')) {
            $unitCode = 'personnel_operating_unit';
        } elseif (str_contains($request->path(), 'infrastructure')) {
            $unitCode = 'infrastructure_operating_unit';
        } else {
            // Unknown endpoint - allow
            return ['allowed' => true];
        }

        // Get current quantity from subscription
        $allowedQuantity = $subscriptionService->getOperatingUnitQuantity($tenant, $unitCode);

        if ($allowedQuantity === 0) {
            return [
                'allowed' => false,
                'message' => 'No operating unit quota available. Please purchase additional operating units.',
            ];
        }

        // Get current usage count from database
        if ($unitCode === 'personnel_operating_unit') {
            $currentCount = \App\Models\OperationalDivision::count();
        } else {
            // Infrastructure operating units (when implemented)
            $currentCount = 0; // TODO: Implement when infrastructure module is ready
        }

        if ($currentCount >= $allowedQuantity) {
            $nextNumber = $currentCount + 1;

            return [
                'allowed' => false,
                'message' => "Operating unit quota exceeded. You have {$allowedQuantity} unit(s) but are trying to create number {$nextNumber}. Please upgrade your subscription.",
            ];
        }

        return [
            'allowed' => true,
            'remaining' => $allowedQuantity - $currentCount,
        ];
    }

    /**
     * Return denied response with standardized format
     */
    protected function deniedResponse(string $message, string $code): Response
    {
        return response()->json([
            'error' => $message,
            'code' => $code,
            'upgrade_url' => route('filament.admin.pages.marketplace'),
        ], 403);
    }
}
