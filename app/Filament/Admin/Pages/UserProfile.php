<?php

namespace App\Filament\Admin\Pages;

use App\Helpers\QrEncryption;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserProfile extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.admin.pages.user-profile';

    protected static ?int $navigationSort = 100;

    public function getTitle(): string
    {
        return __('railsky.pages.user_profile.title');
    }

    public static function getNavigationIcon(): string
    {
        return 'heroicon-o-user-circle';
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.pages.user_profile.navigation_label');
    }

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return false;
    }

    public ?array $data = [];

    public ?string $qrCodeSvg = null;

    public ?string $expiresAt = null;

    public function mount(): void
    {
        $user = Auth::user();
        $this->form->fill([
            'name' => $user->name,
            'email' => $user->email,
            'signature_path' => $user->signature_path,
            'timezone' => $user->timezone,
            'locale' => $user->locale,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.pages.user_profile.personal_information'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('railsky.fields.name'))
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label(__('railsky.fields.email'))
                            ->email()
                            ->required()
                            ->maxLength(255),

                        Select::make('timezone')
                            ->label(__('railsky.labels.timezone'))
                            ->options([
                                'Europe/Berlin' => 'Europe/Berlin (MEZ)',
                                'Europe/London' => 'Europe/London (GMT)',
                                'America/New_York' => 'America/New_York (EST)',
                            ])
                            ->default('Europe/Berlin'),

                        Select::make('locale')
                            ->label(__('railsky.labels.language'))
                            ->options([
                                'de' => 'Deutsch',
                                'en' => 'English',
                            ])
                            ->default('de'),
                    ])
                    ->columns(2),

                Section::make(__('railsky.pages.user_profile.signature'))
                    ->description(__('railsky.pages.user_profile.signature_description'))
                    ->schema([
                        FileUpload::make('signature_path')
                            ->label(__('railsky.labels.upload_signature'))
                            ->image()
                            ->imageEditor()
                            ->imageEditorAspectRatios([
                                '16:9',
                                '4:3',
                                '1:1',
                            ])
                            ->maxSize(1024)
                            ->directory('signatures')
                            ->visibility('private')
                            ->helperText(__('railsky.help.signature_upload'))
                            ->imagePreviewHeight('100')
                            ->panelLayout('compact'),

                        Placeholder::make('signature_info')
                            ->content(function () {
                                $user = Auth::user();
                                if ($user->hasSignature()) {
                                    return '✅ '.__('railsky.pages.user_profile.signature_available');
                                }

                                return '⚠️ '.__('railsky.pages.user_profile.no_signature');
                            })
                            ->extraAttributes(['class' => 'text-sm']),
                    ])
                    ->columns(1),

                Section::make(__('railsky.pages.user_profile.change_password'))
                    ->schema([
                        TextInput::make('current_password')
                            ->label(__('railsky.pages.user_profile.current_password'))
                            ->password()
                            ->revealable()
                            ->dehydrated(false)
                            ->requiredWith('new_password'),

                        TextInput::make('new_password')
                            ->label(__('railsky.pages.user_profile.new_password'))
                            ->password()
                            ->revealable()
                            ->dehydrated(false)
                            ->confirmed()
                            ->minLength(8),

                        TextInput::make('new_password_confirmation')
                            ->label(__('railsky.pages.user_profile.confirm_new_password'))
                            ->password()
                            ->revealable()
                            ->dehydrated(false)
                            ->requiredWith('new_password'),
                    ])
                    ->columns(1),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $user = Auth::user();

        // Validate current password if changing password
        if (! empty($data['current_password'])) {
            if (! Hash::check($data['current_password'], $user->password)) {
                Notification::make()
                    ->danger()
                    ->title(__('railsky.messages.operation_failed'))
                    ->body(__('railsky.pages.user_profile.wrong_password'))
                    ->send();

                return;
            }

            if (! empty($data['new_password'])) {
                $user->password = Hash::make($data['new_password']);
            }
        }

        // Update profile data
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->timezone = $data['timezone'] ?? 'Europe/Berlin';
        $user->locale = $data['locale'] ?? 'de';

        // Update signature if changed
        if (isset($data['signature_path'])) {
            $user->signature_path = $data['signature_path'];
        }

        $user->save();

        Notification::make()
            ->success()
            ->title(__('railsky.pages.user_profile.profile_updated'))
            ->body(__('railsky.pages.user_profile.profile_saved'))
            ->send();
    }

    public function generateQrCode(): void
    {
        $user = Auth::user();
        $tenant = tenant();

        if (! $user || ! $tenant) {
            \Filament\Notifications\Notification::make()->danger()->title('User oder Tenant nicht gefunden')->send();

            return;
        }

        $oneTimeToken = Str::random(64);
        $expiresAt = now()->addMinutes(5);
        $this->expiresAt = $expiresAt->toIso8601String();

        try {
            DB::connection('central')->table('onboarding_tokens')->insert([
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'token' => hash('sha256', $oneTimeToken),
                'expires_at' => $expiresAt,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to create onboarding token', ['error' => $e->getMessage()]);
            \Filament\Notifications\Notification::make()->danger()->title('QR-Code-Generierung fehlgeschlagen. Prüfen Sie die Logs.')->send();

            return;
        }

        $payload = [
            'tenant_subdomain' => (string) $tenant->id,
            'one_time_token' => $oneTimeToken,
            'user_id' => $user->id,
            'expires_at' => $this->expiresAt,
            'api_version' => 'v1',
        ];

        try {
            $encryptedPayload = QrEncryption::encrypt($payload);
        } catch (\Exception $e) {
            \Filament\Notifications\Notification::make()->danger()->title('Verschlüsselung fehlgeschlagen: '.$e->getMessage())->send();

            return;
        }

        $this->qrCodeSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::size(300)->margin(2)->errorCorrection('M')->format('svg')->generate($encryptedPayload);

        \Filament\Notifications\Notification::make()->success()->title('QR-Code generiert! Innerhalb von 5 Minuten scannen.')->send();
    }

    public function clearQrCode(): void
    {
        $this->qrCodeSvg = null;
        $this->expiresAt = null;
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label(__('railsky.common.save'))
                ->action('save')
                ->color('primary'),
        ];
    }
}
