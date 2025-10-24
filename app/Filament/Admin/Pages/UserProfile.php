<?php

namespace App\Filament\Admin\Pages;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserProfile extends Page
{
    protected string $view = 'filament.admin.pages.user-profile';

    protected static ?int $navigationSort = 100;

    public function getTitle(): string
    {
        return 'Mein Profil';
    }

    public static function getNavigationIcon(): string
    {
        return 'heroicon-o-user-circle';
    }

    public static function getNavigationLabel(): string
    {
        return 'Mein Profil';
    }

    public static function shouldRegisterNavigation(): bool
    {
        return true;
    }

    public ?array $data = [];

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

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Persönliche Informationen')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('email')
                            ->label('E-Mail')
                            ->email()
                            ->required()
                            ->maxLength(255),

                        Forms\Components\Select::make('timezone')
                            ->label('Zeitzone')
                            ->options([
                                'Europe/Berlin' => 'Europe/Berlin (MEZ)',
                                'Europe/London' => 'Europe/London (GMT)',
                                'America/New_York' => 'America/New_York (EST)',
                            ])
                            ->default('Europe/Berlin'),

                        Forms\Components\Select::make('locale')
                            ->label('Sprache')
                            ->options([
                                'de' => 'Deutsch',
                                'en' => 'English',
                            ])
                            ->default('de'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Unterschrift')
                    ->description('Ihre Unterschrift wird für Behördenmeldungen verwendet')
                    ->schema([
                        Forms\Components\FileUpload::make('signature_path')
                            ->label('Unterschrift hochladen')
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
                            ->helperText('Bitte laden Sie ein Bild Ihrer Unterschrift hoch (PNG, JPG, max. 1 MB)')
                            ->imagePreviewHeight('100')
                            ->panelLayout('compact'),

                        Forms\Components\Placeholder::make('signature_info')
                            ->content(function () {
                                $user = Auth::user();
                                if ($user->hasSignature()) {
                                    return '✅ Unterschrift vorhanden';
                                }
                                return '⚠️ Keine Unterschrift hochgeladen';
                            })
                            ->extraAttributes(['class' => 'text-sm']),
                    ])
                    ->columns(1),

                Forms\Components\Section::make('Passwort ändern')
                    ->schema([
                        Forms\Components\TextInput::make('current_password')
                            ->label('Aktuelles Passwort')
                            ->password()
                            ->revealable()
                            ->dehydrated(false)
                            ->requiredWith('new_password'),

                        Forms\Components\TextInput::make('new_password')
                            ->label('Neues Passwort')
                            ->password()
                            ->revealable()
                            ->dehydrated(false)
                            ->confirmed()
                            ->minLength(8),

                        Forms\Components\TextInput::make('new_password_confirmation')
                            ->label('Neues Passwort bestätigen')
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
        if (!empty($data['current_password'])) {
            if (!Hash::check($data['current_password'], $user->password)) {
                Notification::make()
                    ->danger()
                    ->title('Fehler')
                    ->body('Das aktuelle Passwort ist falsch.')
                    ->send();
                return;
            }

            if (!empty($data['new_password'])) {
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
            ->title('Profil aktualisiert')
            ->body('Ihre Profilinformationen wurden erfolgreich gespeichert.')
            ->send();
    }

    protected function getFormActions(): array
    {
        return [
            Forms\Components\Actions\Action::make('save')
                ->label('Speichern')
                ->submit('save')
                ->color('primary'),
        ];
    }
}
