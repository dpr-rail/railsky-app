<?php

namespace App\Providers\Filament;

use App\Filament\SuperAdmin\Pages\BulkPriceChange;
use App\Filament\SuperAdmin\Pages\PermissionMatrix;
use App\Filament\SuperAdmin\Pages\SystemSettings;
use App\Filament\SuperAdmin\Resources\BillableItemResource;
use App\Filament\SuperAdmin\Resources\CombinationDiscountResource;
use App\Filament\SuperAdmin\Resources\InvoiceResource;
use App\Filament\SuperAdmin\Resources\PriceChangeResource;
use App\Filament\SuperAdmin\Resources\RoleResource;
use App\Filament\SuperAdmin\Resources\SubscriptionItemResource;
use App\Filament\SuperAdmin\Resources\TenantResource;
use App\Filament\SuperAdmin\Resources\TranslationResource;
use App\Filament\SuperAdmin\Resources\UserResource;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class SuperAdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('super-admin')
            ->path('super-admin')
            ->login()
            ->viteTheme('resources/css/filament/super-admin/theme.css')
            ->colors([
                'primary' => Color::Red,
            ])
            ->brandName('RailSky Super Admin')
            ->favicon(asset('favicon.ico'))
            ->resources([
                // Super Admin Management
                TenantResource::class,
                UserResource::class,
                RoleResource::class,
                TranslationResource::class,

                // Billing & Subscriptions
                BillableItemResource::class,
                CombinationDiscountResource::class,
                PriceChangeResource::class,
                SubscriptionItemResource::class,
                InvoiceResource::class,
            ])
            ->pages([
                Dashboard::class,
                SystemSettings::class,
                BulkPriceChange::class,
                PermissionMatrix::class,
            ])
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                // AuthenticateSession::class,  // DISABLED - causes session regeneration issues with Livewire
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->databaseNotifications()
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                __('railsky.navigation.groups.tenant_management'),
                __('railsky.navigation.groups.user_management'),
                __('railsky.navigation.groups.system_administration'),
                __('railsky.navigation.groups.billing_subscriptions'),
                __('railsky.navigation.groups.monitoring'),
            ]);
    }
}
