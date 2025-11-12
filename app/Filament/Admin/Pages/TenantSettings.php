<?php

namespace App\Filament\Admin\Pages;

use App\Models\Tenant;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class TenantSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.pages.tenant-settings';

    protected static ?int $navigationSort = 100;

    public ?array $data = [];

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-cog-6-tooth';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Administration';
    }

    public static function getNavigationLabel(): string
    {
        return 'Einstellungen';
    }

    public function getTitle(): string
    {
        return 'Tenant-Einstellungen';
    }

    public function mount(): void
    {
        // In multi-database tenancy, get tenant from tenancy context
        $tenant = tenancy()->tenant;

        $this->form->fill([
            'name' => $tenant->name,
            'contact_name' => $tenant->contact_name,
            'contact_email' => $tenant->contact_email,
            'contact_phone' => $tenant->contact_phone,
            'address' => $tenant->address,
            'postal_code' => $tenant->postal_code,
            'city' => $tenant->city,
            'country' => $tenant->country,
            'default_nationality_code' => $tenant->default_nationality_code,
            'design_theme_id' => $tenant->design_theme_id,
            // Don't fill logo field to avoid loading issues
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Allgemeine Informationen')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Unternehmensname')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\Placeholder::make('current_logo')
                            ->label('Aktuelles Logo')
                            ->content(function () {
                                $tenant = tenancy()->tenant;
                                if ($tenant && $tenant->logo) {
                                    $logoUrl = asset('storage/' . $tenant->logo);
                                    return new \Illuminate\Support\HtmlString(
                                        '<img src="' . $logoUrl . '" style="max-height: 100px; max-width: 200px;" alt="Firmenlogo">'
                                    );
                                }
                                return 'Kein Logo hochgeladen';
                            })
                            ->visible(fn () => tenancy()->tenant && tenancy()->tenant->logo),

                        Forms\Components\FileUpload::make('logo')
                            ->label('Neues Logo hochladen')
                            ->image()
                            ->disk('public')
                            ->directory('tenant-logos')
                            ->visibility('public')
                            ->imagePreviewHeight('100')
                            ->maxSize(2048)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/jpg', 'image/svg+xml'])
                            ->helperText('Max. 2 MB. Lassen Sie das Feld leer, um das aktuelle Logo zu behalten.'),
                    ])->columns(2),

                Section::make('Kontaktinformationen')
                    ->schema([
                        Forms\Components\TextInput::make('contact_name')
                            ->label('Ansprechpartner')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('contact_email')
                            ->label('E-Mail')
                            ->email()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('contact_phone')
                            ->label('Telefon')
                            ->tel()
                            ->maxLength(255),
                    ])->columns(3),

                Section::make('Adresse')
                    ->schema([
                        Forms\Components\TextInput::make('address')
                            ->label('Straße und Hausnummer')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('postal_code')
                            ->label('Postleitzahl')
                            ->maxLength(20),

                        Forms\Components\TextInput::make('city')
                            ->label('Stadt')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('country')
                            ->label('Land')
                            ->default('Deutschland')
                            ->maxLength(255),
                    ])->columns(4),

                Section::make('Standard-Einstellungen für neue Mitarbeiter')
                    ->schema([
                        Forms\Components\Select::make('default_nationality_code')
                            ->label('Standard-Staatsangehörigkeit')
                            ->options(\App\Models\Nationality::getForSelect())
                            ->searchable()
                            ->default('DE')
                            ->helperText('Diese Staatsangehörigkeit wird automatisch beim Anlegen neuer Mitarbeiter vorausgewählt.'),
                    ])->columns(1),

                Section::make('Design-Einstellungen')
                    ->schema([
                        Forms\Components\Select::make('design_theme_id')
                            ->label('Design-Theme')
                            ->options(function () {
                                return \App\Models\DesignTheme::where('is_active', true)
                                    ->pluck('name', 'id')
                                    ->toArray();
                            })
                            ->searchable()
                            ->nullable()
                            ->helperText('Wählen Sie ein Design-Theme für Ihr Unternehmen. Wenn kein Theme ausgewählt ist, wird das Standard-Theme verwendet.')
                            ->reactive()
                            ->afterStateUpdated(function ($state) {
                                if ($state) {
                                    $theme = \App\Models\DesignTheme::find($state);
                                    if ($theme) {
                                        \Filament\Notifications\Notification::make()
                                            ->title('Theme-Vorschau')
                                            ->body("Theme '{$theme->name}' - {$theme->description}")
                                            ->info()
                                            ->send();
                                    }
                                }
                            }),
                    ])->columns(1),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        // In multi-database tenancy, get tenant from tenancy context
        $tenant = tenancy()->tenant;

        // Only update logo if a new one was uploaded
        if (empty($data['logo'])) {
            unset($data['logo']);
        }

        $tenant->update($data);

        Notification::make()
            ->title('Einstellungen gespeichert')
            ->success()
            ->send();
    }

    protected function getFormActions(): array
    {
        return [
            Forms\Components\Actions\Action::make('save')
                ->label('Speichern')
                ->submit('save'),
        ];
    }
}
