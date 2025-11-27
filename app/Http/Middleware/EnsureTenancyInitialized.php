<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Database\Models\Domain;

class EnsureTenancyInitialized
{
    public function handle(Request $request, Closure $next)
    {
        // Log the request at the very beginning of the middleware
        \Log::info('EnsureTenancyInitialized middleware hit', [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'host' => $request->getHost(),
            'tenancy_initialized_before_check' => tenancy()->initialized,
            'x_tenant_header' => $request->header('X-Tenant'),
        ]);

        // If tenancy is already initialized, continue
        if (tenancy()->initialized) {
            \Log::info('Tenancy already initialized, skipping further initialization attempts.');

            return $next($request);
        }

        // Try to initialize tenancy by domain
        $domain = $request->getHost();
        $domainModel = Domain::where('domain', $domain)->first();

        if ($domainModel) {
            \Log::info('Found domain, initializing tenancy', [
                'domain' => $domain,
                'tenant_id' => $domainModel->tenant_id,
            ]);

            tenancy()->initialize($domainModel->tenant);

            \Log::info('Tenancy initialized by domain', [
                'tenant_id' => tenancy()->tenant->id,
                'db_connection' => config('database.default'),
            ]);
        } else {
            // If domain not found, try to initialize tenancy by X-Tenant header (for mobile API)
            $tenantId = $request->header('X-Tenant');
            if ($tenantId) {
                \Log::info('X-Tenant header present', [
                    'x_tenant_value' => $tenantId,
                ]);

                $tenant = \App\Models\Tenant::find($tenantId);
                if ($tenant) {
                    \Log::info('Tenant found for X-Tenant header, initializing tenancy', [
                        'tenant_id' => $tenantId,
                    ]);
                    tenancy()->initialize($tenant);
                    \Log::info('Tenancy initialized by X-Tenant header', [
                        'tenant_id' => tenancy()->tenant->id,
                        'db_connection' => config('database.default'),
                    ]);
                } else {
                    \Log::warning('Tenant NOT found for X-Tenant header', [
                        'tenant_id' => $tenantId,
                    ]);
                }
            } else {
                \Log::warning('Domain not found and X-Tenant header missing for tenancy initialization', [
                    'domain' => $domain,
                ]);
            }
        }

        return $next($request);
    }
}
