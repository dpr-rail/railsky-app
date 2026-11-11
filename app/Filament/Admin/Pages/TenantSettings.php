<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use Filament\Actions;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TenantSettings extends Page implements HasForms
{
    use HasModuleAccess, InteractsWithForms;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected string $view = 'filament.pages.tenant-settings';

    protected static ?int $navigationSort = 100;

    protected static bool $shouldRegisterNavigation = false;

    public ?array $data = [];

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-cog-6-tooth';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.pages.tenant_settings.navigation_label');
    }

    public function getTitle(): string
    {
        return __('railsky.pages.tenant_settings.title');
    }

    public function mount(): void
    {
        // The single installation-settings row
        $tenant = \App\Models\Settings::current();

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
            'imprint_text' => $tenant->imprint_text,
            // Don't fill logo field to avoid loading issues
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('railsky.pages.tenant_settings.general_information'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(t('railsky.pages.tenant_settings.company_name'))
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\Placeholder::make('current_logo')
                            ->label(t('railsky.pages.tenant_settings.current_logo'))
                            ->content(function () {
                                $tenant = \App\Models\Settings::current();
                                if ($tenant && $tenant->logo) {
                                    $logoUrl = asset('storage/'.$tenant->logo);

                                    return new \Illuminate\Support\HtmlString(
                                        '<img src="'.$logoUrl.'" style="max-height: 100px; max-width: 200px;" alt="Logo">'
                                    );
                                }

                                return __('railsky.pages.tenant_settings.no_logo');
                            })
                            ->visible(fn () => \App\Models\Settings::current()->logo),

                        Forms\Components\FileUpload::make('logo')
                            ->label(t('railsky.pages.tenant_settings.upload_new_logo'))
                            ->image()
                            ->disk('public')
                            ->directory('tenant-logos')
                            ->visibility('public')
                            ->imagePreviewHeight('100')
                            ->maxSize(2048)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/jpg', 'image/svg+xml'])
                            ->helperText(t('railsky.help.logo_upload')),
                    ])->columns(2),

                Section::make(__('railsky.pages.tenant_settings.contact_information'))
                    ->schema([
                        Forms\Components\TextInput::make('contact_name')
                            ->label(t('railsky.pages.tenant_settings.contact_person'))
                            ->maxLength(255),

                        Forms\Components\TextInput::make('contact_email')
                            ->label(t('railsky.fields.email'))
                            ->email()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('contact_phone')
                            ->label(t('railsky.labels.phone'))
                            ->tel()
                            ->maxLength(255),
                    ])->columns(3),

                Section::make(__('railsky.pages.tenant_settings.address'))
                    ->schema([
                        Forms\Components\TextInput::make('address')
                            ->label(t('railsky.pages.tenant_settings.street'))
                            ->maxLength(255),

                        Forms\Components\TextInput::make('postal_code')
                            ->label(t('railsky.pages.tenant_settings.postal_code'))
                            ->maxLength(20),

                        Forms\Components\TextInput::make('city')
                            ->label(t('railsky.pages.tenant_settings.city'))
                            ->maxLength(255),

                        Forms\Components\TextInput::make('country')
                            ->label(t('railsky.pages.tenant_settings.country'))
                            ->default('Deutschland')
                            ->maxLength(255),
                    ])->columns(4),

                Section::make(__('railsky.pages.tenant_settings.default_settings'))
                    ->schema([
                        Forms\Components\Select::make('default_nationality_code')
                            ->label(t('railsky.pages.tenant_settings.default_nationality'))
                            ->options(\App\Models\Nationality::getForSelect())
                            ->searchable()
                            ->default('DE')
                            ->helperText(t('railsky.pages.tenant_settings.default_nationality_help')),
                    ])->columns(1),

                Section::make(__('railsky.pages.tenant_settings.design_settings'))
                    ->schema([
                        Forms\Components\Select::make('design_theme_id')
                            ->label(t('railsky.pages.tenant_settings.design_theme'))
                            ->options(function () {
                                return \App\Models\DesignTheme::where('is_active', true)
                                    ->pluck('name', 'id')
                                    ->toArray();
                            })
                            ->searchable()
                            ->nullable()
                            ->helperText(t('railsky.pages.tenant_settings.design_theme_help'))
                            ->reactive()
                            ->afterStateUpdated(function ($state) {
                                if ($state) {
                                    $theme = \App\Models\DesignTheme::find($state);
                                    if ($theme) {
                                        \Filament\Notifications\Notification::make()
                                            ->title(__('railsky.labels.theme_preview'))
                                            ->body(__('railsky.labels.theme_preview_body', ['name' => $theme->name, 'description' => $theme->description]))
                                            ->info()
                                            ->send();
                                    }
                                }
                            }),
                    ])->columns(1),

                Section::make(__('railsky.pages.tenant_settings.imprint_section'))
                    ->schema([
                        Forms\Components\Textarea::make('imprint_text')
                            ->label(t('railsky.pages.tenant_settings.imprint_text'))
                            ->helperText(t('railsky.pages.tenant_settings.imprint_text_help'))
                            ->rows(6)
                            ->columnSpanFull(),
                    ])->columns(1),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        // The single installation-settings row
        $tenant = \App\Models\Settings::current();

        // Only update logo if a new one was uploaded
        if (empty($data['logo'])) {
            unset($data['logo']);
        }

        $tenant->update($data);

        Notification::make()
            ->title(__('railsky.pages.tenant_settings.settings_saved'))
            ->success()
            ->send();
    }

    protected function getFormActions(): array
    {
        return [
            Actions\Action::make('save')
                ->label(t('railsky.common.save'))
                ->submit('save'),
        ];
    }
}
