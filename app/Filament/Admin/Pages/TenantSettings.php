<?php

namespace App\Filament\Admin\Pages;

use App\Models\Tenant;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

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
        return __('railsky.navigation_groups.administration');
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
        // In multi-database tenancy, get tenant from tenancy context
        $tenant = tenancy()->tenant;

        $zlbSms = $tenant->zlb_sms_settings ?? [];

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
            'timetable_recipients' => $tenant->timetable_recipients ?? [],
            // ZLB SMS settings
            'zlb_sms_provider' => $zlbSms['provider'] ?? 'twilio',
            'zlb_sms_api_key' => $zlbSms['api_key'] ?? null,
            'zlb_sms_api_secret' => $zlbSms['api_secret'] ?? null,
            'zlb_sms_sender_number' => $zlbSms['sender_number'] ?? null,
            'zlb_sms_pin_length' => $zlbSms['pin_length'] ?? 6,
            'zlb_sms_pin_validity' => $zlbSms['pin_validity_minutes'] ?? 15,
            'zlb_sms_custom_endpoint' => $zlbSms['custom_endpoint'] ?? null,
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
                            ->label(__('railsky.pages.tenant_settings.company_name'))
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\Placeholder::make('current_logo')
                            ->label(__('railsky.pages.tenant_settings.current_logo'))
                            ->content(function () {
                                $tenant = tenancy()->tenant;
                                if ($tenant && $tenant->logo) {
                                    $logoUrl = asset('storage/'.$tenant->logo);

                                    return new \Illuminate\Support\HtmlString(
                                        '<img src="'.$logoUrl.'" style="max-height: 100px; max-width: 200px;" alt="Logo">'
                                    );
                                }

                                return __('railsky.pages.tenant_settings.no_logo');
                            })
                            ->visible(fn () => tenancy()->tenant && tenancy()->tenant->logo),

                        Forms\Components\FileUpload::make('logo')
                            ->label(__('railsky.pages.tenant_settings.upload_new_logo'))
                            ->image()
                            ->disk('public')
                            ->directory('tenant-logos')
                            ->visibility('public')
                            ->imagePreviewHeight('100')
                            ->maxSize(2048)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/jpg', 'image/svg+xml'])
                            ->helperText(__('railsky.help.logo_upload')),
                    ])->columns(2),

                Section::make(__('railsky.pages.tenant_settings.contact_information'))
                    ->schema([
                        Forms\Components\TextInput::make('contact_name')
                            ->label(__('railsky.pages.tenant_settings.contact_person'))
                            ->maxLength(255),

                        Forms\Components\TextInput::make('contact_email')
                            ->label(__('railsky.fields.email'))
                            ->email()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('contact_phone')
                            ->label(__('railsky.labels.phone'))
                            ->tel()
                            ->maxLength(255),
                    ])->columns(3),

                Section::make(__('railsky.pages.tenant_settings.address'))
                    ->schema([
                        Forms\Components\TextInput::make('address')
                            ->label(__('railsky.pages.tenant_settings.street'))
                            ->maxLength(255),

                        Forms\Components\TextInput::make('postal_code')
                            ->label(__('railsky.pages.tenant_settings.postal_code'))
                            ->maxLength(20),

                        Forms\Components\TextInput::make('city')
                            ->label(__('railsky.pages.tenant_settings.city'))
                            ->maxLength(255),

                        Forms\Components\TextInput::make('country')
                            ->label(__('railsky.pages.tenant_settings.country'))
                            ->default('Deutschland')
                            ->maxLength(255),
                    ])->columns(4),

                Section::make(__('railsky.pages.tenant_settings.default_settings'))
                    ->schema([
                        Forms\Components\Select::make('default_nationality_code')
                            ->label(__('railsky.pages.tenant_settings.default_nationality'))
                            ->options(\App\Models\Nationality::getForSelect())
                            ->searchable()
                            ->default('DE')
                            ->helperText(__('railsky.pages.tenant_settings.default_nationality_help')),
                    ])->columns(1),

                Section::make(__('railsky.pages.tenant_settings.design_settings'))
                    ->schema([
                        Forms\Components\Select::make('design_theme_id')
                            ->label(__('railsky.pages.tenant_settings.design_theme'))
                            ->options(function () {
                                return \App\Models\DesignTheme::where('is_active', true)
                                    ->pluck('name', 'id')
                                    ->toArray();
                            })
                            ->searchable()
                            ->nullable()
                            ->helperText(__('railsky.pages.tenant_settings.design_theme_help'))
                            ->reactive()
                            ->afterStateUpdated(function ($state) {
                                if ($state) {
                                    $theme = \App\Models\DesignTheme::find($state);
                                    if ($theme) {
                                        \Filament\Notifications\Notification::make()
                                            ->title(__('railsky.labels.theme_preview'))
                                            ->body("Theme '{$theme->name}' - {$theme->description}")
                                            ->info()
                                            ->send();
                                    }
                                }
                            }),
                    ])->columns(1),

                Section::make('Fahrplan-Versand / Feste Empfänger')
                    ->description('Diese Empfänger werden beim Tagesexport (Button "Tagesexport per E-Mail") standardmäßig vorausgewählt.')
                    ->schema([
                        Forms\Components\Repeater::make('timetable_recipients')
                            ->label('Feste Empfänger für Tagesexport')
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
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->addActionLabel('Empfänger hinzufügen')
                            ->columnSpanFull()
                            ->collapsible(),
                    ])->columns(1),

                Section::make(__('railsky.zlb.settings.sms_section_title'))
                    ->description(__('railsky.zlb.settings.sms_section_description'))
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->schema([
                        Forms\Components\Select::make('zlb_sms_provider')
                            ->label(__('railsky.zlb.settings.sms_provider'))
                            ->options([
                                'twilio' => 'Twilio',
                                'vonage' => 'Vonage (Nexmo)',
                                'sipgate' => 'sipgate',
                                'seven' => 'seven.io',
                                'custom' => __('railsky.zlb.settings.sms_provider_custom'),
                            ])
                            ->default('twilio')
                            ->required()
                            ->reactive()
                            ->helperText(__('railsky.zlb.settings.sms_provider_help')),

                        Forms\Components\TextInput::make('zlb_sms_api_key')
                            ->label(__('railsky.zlb.settings.sms_api_key'))
                            ->password()
                            ->revealable()
                            ->maxLength(255)
                            ->helperText(__('railsky.zlb.settings.sms_api_key_help')),

                        Forms\Components\TextInput::make('zlb_sms_api_secret')
                            ->label(__('railsky.zlb.settings.sms_api_secret'))
                            ->password()
                            ->revealable()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('zlb_sms_sender_number')
                            ->label(__('railsky.zlb.settings.sms_sender_number'))
                            ->tel()
                            ->maxLength(30)
                            ->placeholder('+49...')
                            ->helperText(__('railsky.zlb.settings.sms_sender_number_help')),

                        Forms\Components\TextInput::make('zlb_sms_custom_endpoint')
                            ->label(__('railsky.zlb.settings.sms_custom_endpoint'))
                            ->url()
                            ->maxLength(500)
                            ->placeholder('https://...')
                            ->visible(fn ($get) => $get('zlb_sms_provider') === 'custom')
                            ->helperText(__('railsky.zlb.settings.sms_custom_endpoint_help')),

                        Forms\Components\TextInput::make('zlb_sms_pin_length')
                            ->label(__('railsky.zlb.settings.sms_pin_length'))
                            ->numeric()
                            ->minValue(4)
                            ->maxValue(8)
                            ->default(6)
                            ->required()
                            ->helperText(__('railsky.zlb.settings.sms_pin_length_help')),

                        Forms\Components\TextInput::make('zlb_sms_pin_validity')
                            ->label(__('railsky.zlb.settings.sms_pin_validity'))
                            ->numeric()
                            ->minValue(5)
                            ->maxValue(60)
                            ->default(15)
                            ->required()
                            ->suffix(__('railsky.zlb.settings.minutes'))
                            ->helperText(__('railsky.zlb.settings.sms_pin_validity_help')),
                    ])
                    ->columns(2)
                    ->visible(fn () => tenancy()->tenant?->hasFeature('inf_train_control')),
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

        // Extract and repack ZLB SMS settings into their JSON field
        $zlbSmsSettings = [
            'provider' => $data['zlb_sms_provider'] ?? null,
            'api_key' => $data['zlb_sms_api_key'] ?? null,
            'api_secret' => $data['zlb_sms_api_secret'] ?? null,
            'sender_number' => $data['zlb_sms_sender_number'] ?? null,
            'pin_length' => (int) ($data['zlb_sms_pin_length'] ?? 6),
            'pin_validity_minutes' => (int) ($data['zlb_sms_pin_validity'] ?? 15),
            'custom_endpoint' => $data['zlb_sms_custom_endpoint'] ?? null,
        ];

        // Remove individual ZLB keys from main data array
        foreach (['zlb_sms_provider', 'zlb_sms_api_key', 'zlb_sms_api_secret', 'zlb_sms_sender_number', 'zlb_sms_pin_length', 'zlb_sms_pin_validity', 'zlb_sms_custom_endpoint'] as $key) {
            unset($data[$key]);
        }

        $data['zlb_sms_settings'] = $zlbSmsSettings;

        $tenant->update($data);

        Notification::make()
            ->title(__('railsky.pages.tenant_settings.settings_saved'))
            ->success()
            ->send();
    }

    protected function getFormActions(): array
    {
        return [
            Forms\Components\Actions\Action::make('save')
                ->label(__('railsky.common.save'))
                ->submit('save'),
        ];
    }
}
