<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\LockedWhenRestricted;
use BackedEnum;
use Filament\Auth\MultiFactor\Contracts\MultiFactorAuthenticationProvider;
use Filament\Facades\Filament;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Personal security settings: manage the second factor (authenticator app with
 * recovery codes, e-mail code) using Filament's built-in multi-factor providers.
 */
class TwoFactorAuthentication extends Page implements HasForms
{
    use InteractsWithForms;
    use LockedWhenRestricted;

    protected string $view = 'filament.admin.pages.two-factor-authentication';

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-shield-check';

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        // Linked from the user menu (see AdminPanelProvider::userMenuItems), not the sidebar —
        // this is a personal security setting, not a module feature.
        return false;
    }

    public function getTitle(): string
    {
        return __('railsky.two_factor_setup.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.two_factor_setup.navigation_label');
    }

    public function content(Schema $schema): Schema
    {
        $user = Filament::auth()->user();

        return $schema->components([
            Section::make(__('railsky.two_factor_setup.title'))
                ->compact()
                ->divided()
                ->schema(collect(Filament::getMultiFactorAuthenticationProviders())
                    ->sort(fn (MultiFactorAuthenticationProvider $provider): int => $provider->isEnabled($user) ? 0 : 1)
                    ->map(fn (MultiFactorAuthenticationProvider $provider) => Group::make($provider->getManagementSchemaComponents())
                        ->statePath($provider->getId()))
                    ->all()),
        ]);
    }
}
