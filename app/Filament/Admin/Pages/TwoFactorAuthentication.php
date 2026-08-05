<?php

namespace App\Filament\Admin\Pages;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class TwoFactorAuthentication extends Page implements HasForms
{
    use InteractsWithForms;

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

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** @var array<string, mixed> */
    public ?array $disableData = [];

    public bool $isEnabled = false;

    public ?string $qrCodeSvg = null;

    public ?string $secretKey = null;

    public function mount(): void
    {
        $user = Auth::user();
        $this->isEnabled = (bool) $user->google2fa_enabled;

        $this->form->fill();
        $this->disableForm->fill();

        if (! $this->isEnabled) {
            if ($user->google2fa_secret) {
                $this->secretKey = $user->google2fa_secret;
                $this->generateQrCode();
            } else {
                $this->generateNewSecret();
            }
        }
    }

    /**
     * @return array<int, string>
     */
    protected function getForms(): array
    {
        return [
            'form',
            'disableForm',
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('verification_code')
                    ->label(__('railsky.two_factor_setup.verification_code_label'))
                    ->placeholder(__('railsky.two_factor_setup.verification_code_placeholder'))
                    ->required()
                    ->numeric()
                    ->maxLength(6),
            ])
            ->statePath('data');
    }

    public function disableForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('password')
                    ->label(__('railsky.two_factor_setup.current_password_label'))
                    ->password()
                    ->revealable()
                    ->required(),
            ])
            ->statePath('disableData');
    }

    protected function generateNewSecret(): void
    {
        $google2fa = new Google2FA;
        $this->secretKey = $google2fa->generateSecretKey();

        $user = Auth::user();
        $user->google2fa_secret = $this->secretKey;
        $user->save();

        $this->generateQrCode();
    }

    protected function generateQrCode(): void
    {
        $user = Auth::user();
        $google2fa = new Google2FA;

        $qrCodeUrl = $google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $this->secretKey
        );

        $this->qrCodeSvg = QrCode::size(300)
            ->margin(1)
            ->errorCorrection('M')
            ->format('svg')
            ->generate($qrCodeUrl);
    }

    public function enable(): void
    {
        $data = $this->form->getState();

        $user = Auth::user();
        $google2fa = new Google2FA;

        if (! $google2fa->verifyKey($user->google2fa_secret, $data['verification_code'])) {
            Notification::make()
                ->title(__('railsky.two_factor_setup.invalid_code_title'))
                ->body(__('railsky.two_factor_setup.invalid_code_body'))
                ->danger()
                ->send();

            return;
        }

        $user->google2fa_enabled = true;
        $user->save();

        session()->put('2fa_verified', true);

        $this->isEnabled = true;
        $this->form->fill();

        Notification::make()
            ->title(__('railsky.two_factor_setup.enabled_title'))
            ->body(__('railsky.two_factor_setup.enabled_body'))
            ->success()
            ->send();
    }

    public function disable(): void
    {
        $data = $this->disableForm->getState();

        $user = Auth::user();

        if (! Hash::check($data['password'], $user->password)) {
            Notification::make()
                ->title(__('railsky.two_factor_setup.invalid_password_title'))
                ->body(__('railsky.two_factor_setup.invalid_password_body'))
                ->danger()
                ->send();

            return;
        }

        $user->google2fa_enabled = false;
        $user->google2fa_secret = null;
        $user->save();

        session()->forget('2fa_verified');

        $this->isEnabled = false;
        $this->disableForm->fill();
        $this->generateNewSecret();

        Notification::make()
            ->title(__('railsky.two_factor_setup.disabled_title'))
            ->body(__('railsky.two_factor_setup.disabled_body'))
            ->warning()
            ->send();
    }
}
