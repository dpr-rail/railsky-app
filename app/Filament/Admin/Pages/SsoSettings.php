<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\SystemSetting;
use App\Services\SsoService;
use App\Support\Restrictions;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * OIDC single sign-on configuration. Reached via a card on the Settings page.
 */
class SsoSettings extends Page implements HasForms
{
    use HasModuleAccess;
    use InteractsWithForms;

    public static function canAccess(): bool
    {
        return ! Restrictions::uiLocked() && static::hasRequiredModuleAccess() && parent::canAccess();
    }

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = 'sso';

    protected static ?string $slug = 'sso-settings';

    protected string $view = 'filament.admin.pages.sso-settings';

    protected static bool $shouldRegisterNavigation = false;

    public ?array $data = [];

    public function getTitle(): string
    {
        return __('railsky.admin.sso.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.admin.sso.title');
    }

    public function mount(): void
    {
        $sso = app(SsoService::class);

        $this->form->fill([
            'issuer' => $sso->get('issuer'),
            'client_id' => $sso->get('client_id'),
            'client_secret' => '',
            'scopes' => $sso->get('scopes', 'openid profile email'),
            'button_label' => $sso->get('button_label'),
            'allow_password_login' => filter_var($sso->get('allow_password_login', true), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('railsky.admin.sso.title'))->schema([
                Forms\Components\Placeholder::make('redirect')
                    ->label(__('railsky.admin.sso.redirect_uri'))
                    ->content(url('/auth/sso/callback')),
                Forms\Components\TextInput::make('issuer')->label(__('railsky.admin.sso.issuer'))->url()->required(),
                Forms\Components\TextInput::make('client_id')->label(__('railsky.admin.sso.client_id'))->required(),
                Forms\Components\TextInput::make('client_secret')->label(__('railsky.admin.sso.client_secret'))
                    ->password()->revealable()->helperText(__('railsky.admin.sso.secret_hint')),
                Forms\Components\TextInput::make('scopes')->label(__('railsky.admin.sso.scopes'))->required(),
                Forms\Components\TextInput::make('button_label')->label(__('railsky.admin.sso.button_label')),
                Forms\Components\Toggle::make('allow_password_login')->label(__('railsky.admin.sso.allow_password'))
                    ->helperText(__('railsky.admin.sso.allow_password_hint')),
            ])->columns(1),
        ])->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach (['issuer', 'client_id', 'scopes', 'button_label'] as $key) {
            SystemSetting::set('sso.'.$key, (string) ($data[$key] ?? ''), 'string', false, 'sso');
        }
        SystemSetting::set('sso.allow_password_login', ! empty($data['allow_password_login']) ? '1' : '0', 'boolean', false, 'sso');

        if (! empty($data['client_secret'])) {
            SystemSetting::set('sso.client_secret', $data['client_secret'], 'string', true, 'sso');
        }

        Cache::forget('oidc_discovery_'.md5(rtrim((string) $data['issuer'], '/')));

        Notification::make()->title(__('railsky.admin.sso.saved'))->success()->send();
    }

    public function testConnection(): void
    {
        $issuer = rtrim((string) app(SsoService::class)->get('issuer'), '/');

        try {
            $doc = Http::timeout(10)->throw()->get($issuer.'/.well-known/openid-configuration')->json();
            abort_unless(isset($doc['authorization_endpoint'], $doc['token_endpoint'], $doc['userinfo_endpoint']), 500);
            Notification::make()->title(__('railsky.admin.sso.test_ok'))->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title(__('railsky.admin.sso.test_failed'))->body($e->getMessage())->danger()->send();
        }
    }
}
