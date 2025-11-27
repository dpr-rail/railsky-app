<?php

namespace App\Http\Middleware;

use App\Models\SubscriptionItem;
use Closure;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceReadOnlyAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip for super-admin panel
        if ($request->is('super-admin/*')) {
            return $next($request);
        }

        // Skip for guests
        if (! Auth::check()) {
            return $next($request);
        }

        // In multi-database tenancy, get tenant from tenancy context
        if (! tenancy()->initialized) {
            return $next($request);
        }

        $tenant = tenancy()->tenant;

        // Check if any of the tenant's subscriptions are in read-only status
        $readOnlySubscriptions = SubscriptionItem::where('tenant_id', $tenant->id)
            ->where('status', SubscriptionItem::STATUS_READ_ONLY)
            ->exists();

        // Check if all subscriptions are deactivated
        $allDeactivated = SubscriptionItem::where('tenant_id', $tenant->id)
            ->whereIn('status', [SubscriptionItem::STATUS_ACTIVE, SubscriptionItem::STATUS_READ_ONLY])
            ->count() === 0;

        // If all subscriptions are deactivated, deny all access
        if ($allDeactivated) {
            $hasAnyDeactivated = SubscriptionItem::where('tenant_id', $tenant->id)
                ->where('status', SubscriptionItem::STATUS_DEACTIVATED)
                ->exists();

            if ($hasAnyDeactivated) {
                // Properly handle logout with session management
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('filament.admin.auth.login')
                    ->with('danger', 'Ihr Zugang wurde deaktiviert. Bitte kontaktieren Sie den Support für eine Reaktivierung.');
            }
        }

        // If in read-only mode, block write operations
        if ($readOnlySubscriptions) {
            // Allow GET and HEAD requests (read operations)
            if ($request->isMethod('get') || $request->isMethod('head')) {
                // Show a warning notification
                Notification::make()
                    ->warning()
                    ->title('Nur-Lesezugriff')
                    ->body('Ihre Subscription ist abgelaufen. Sie haben noch Lesezugriff für begrenzte Zeit. Bitte reaktivieren Sie Ihre Subscription.')
                    ->persistent()
                    ->send();

                return $next($request);
            }

            // Block all write operations (POST, PUT, PATCH, DELETE)
            Notification::make()
                ->danger()
                ->title('Schreibzugriff gesperrt')
                ->body('Ihre Subscription ist abgelaufen. Schreibzugriffe sind nicht mehr möglich. Bitte reaktivieren Sie Ihre Subscription.')
                ->send();

            return back();
        }

        return $next($request);
    }
}
