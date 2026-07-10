<?php

namespace App\Providers\Filament;

use App\Filament\Infrastructure\Resources\AxleCounterResource;
use App\Filament\Infrastructure\Resources\BaliseResource;
use App\Filament\Infrastructure\Resources\BridgeResource;
use App\Filament\Infrastructure\Resources\CrossoverResource;
use App\Filament\Infrastructure\Resources\ElectronicInterlockingResource;
use App\Filament\Infrastructure\Resources\GradientProfileResource;
use App\Filament\Infrastructure\Resources\LevelCrossingResource;
use App\Filament\Infrastructure\Resources\NetElementResource;
use App\Filament\Infrastructure\Resources\NetRelationResource;
use App\Filament\Infrastructure\Resources\OcsResource;
use App\Filament\Infrastructure\Resources\OperationalPointResource;
use App\Filament\Infrastructure\Resources\PlatformResource;
use App\Filament\Infrastructure\Resources\PositioningSystemResource;
use App\Filament\Infrastructure\Resources\RadioBlockCenterResource;
use App\Filament\Infrastructure\Resources\RouteResource;
use App\Filament\Infrastructure\Resources\SignalResource;
use App\Filament\Infrastructure\Resources\SpeedProfileResource;
use App\Filament\Infrastructure\Resources\SwitchResource;
use App\Filament\Infrastructure\Resources\TrackResource;
use App\Filament\Infrastructure\Resources\TunnelResource;
use App\Filament\Infrastructure\Widgets\InfrastructureStatsWidget;
use App\Filament\Infrastructure\Widgets\MaintenanceAlertsWidget;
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
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class InfrastructurePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('infrastructure')
            ->path('infrastructure')
            ->login()
            ->colors([
                'primary' => Color::Green,
            ])
            ->brandName('RailSky Infrastructure')
            ->brandLogo(new HtmlString(
                '<img src="'.e(asset('images/railsky-icon-192.png')).'" alt="RailSky Infrastructure" class="h-full w-auto shrink-0 mr-2" />'
                .'<span>RailSky Infrastructure</span>'
            ))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('favicon.ico').'?v='.filemtime(public_path('favicon.ico')))
            ->resources([
                // Core Infrastructure
                TrackResource::class,
                OperationalPointResource::class,
                NetElementResource::class,
                NetRelationResource::class,

                // Positioning & Navigation
                PositioningSystemResource::class,
                SignalResource::class,
                BaliseResource::class,

                // Infrastructure Elements
                LevelCrossingResource::class,
                TunnelResource::class,
                BridgeResource::class,
                PlatformResource::class,

                // Track Characteristics
                SpeedProfileResource::class,
                GradientProfileResource::class,

                // Signaling & Control
                RadioBlockCenterResource::class,
                AxleCounterResource::class,
                SwitchResource::class,
                CrossoverResource::class,
                ElectronicInterlockingResource::class,
                RouteResource::class,

                // Power Supply
                OcsResource::class,
            ])
            ->discoverPages(in: app_path('Filament/Infrastructure/Pages'), for: 'App\\Filament\\Infrastructure\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
                InfrastructureStatsWidget::class,
                MaintenanceAlertsWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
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
                __('railsky.navigation.groups.infrastructure_core'),
                __('railsky.navigation.groups.signaling_control'),
                __('railsky.navigation.groups.track_elements'),
                __('railsky.navigation.groups.power_supply'),
                __('railsky.navigation.groups.administration'),
                __('railsky.navigation.groups.reports'),
            ]);
    }
}
