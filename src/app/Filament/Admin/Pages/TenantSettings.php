<?php

namespace App\Filament\Admin\Pages;

use App\Models\Tenant;
use App\Services\TrassenFlixSyncService;
use App\Services\ZlbSmsService;
use Filament\Actions;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions as SchemaActions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TenantSettings extends Page implements HasForms
{
    use InteractsWithForms;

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
        $tfSettings = $tenant->trassenflix_settings ?? [];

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
            'zlb_sms_yeastar_host' => $zlbSms['yeastar_host'] ?? null,
            'zlb_sms_yeastar_http_port' => $zlbSms['yeastar_http_port'] ?? 88,
            'zlb_sms_yeastar_gsm_port' => $zlbSms['yeastar_gsm_port'] ?? 1,
            // TrassenFlix settings
            'trassenflix_url' => $tfSettings['url'] ?? null,
            'trassenflix_api_token' => $tfSettings['api_token'] ?? null,
            'trassenflix_admin_token' => $tfSettings['admin_token'] ?? null,
            'trassenflix_webhook_secret' => $tfSettings['webhook_secret'] ?? null,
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
                                'yeastar_tg100' => 'Yeastar TG 100 (HTTP CGI, Port 80/88)',
                                'yeastar_tg100_ami' => 'Yeastar TG 100 (AMI, Port 5038)',
                                'custom' => __('railsky.zlb.settings.sms_provider_custom'),
                            ])
                            ->default('twilio')
                            ->required()
                            ->reactive()
                            ->helperText(__('railsky.zlb.settings.sms_provider_help')),

                        Forms\Components\TextInput::make('zlb_sms_api_key')
                            ->label(fn ($get) => $get('zlb_sms_provider') === 'yeastar_tg100'
                                ? __('railsky.zlb.settings.sms_yeastar_login')
                                : __('railsky.zlb.settings.sms_api_key'))
                            ->password()
                            ->revealable()
                            ->maxLength(255)
                            ->helperText(fn ($get) => $get('zlb_sms_provider') === 'yeastar_tg100'
                                ? __('railsky.zlb.settings.sms_yeastar_login_help')
                                : __('railsky.zlb.settings.sms_api_key_help')),

                        Forms\Components\TextInput::make('zlb_sms_api_secret')
                            ->label(fn ($get) => $get('zlb_sms_provider') === 'yeastar_tg100'
                                ? __('railsky.zlb.settings.sms_yeastar_password')
                                : __('railsky.zlb.settings.sms_api_secret'))
                            ->password()
                            ->revealable()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('zlb_sms_sender_number')
                            ->label(__('railsky.zlb.settings.sms_sender_number'))
                            ->tel()
                            ->maxLength(30)
                            ->placeholder('+49...')
                            ->visible(fn ($get) => $get('zlb_sms_provider') !== 'yeastar_tg100')
                            ->helperText(__('railsky.zlb.settings.sms_sender_number_help')),

                        Forms\Components\TextInput::make('zlb_sms_yeastar_host')
                            ->label(__('railsky.zlb.settings.sms_yeastar_host'))
                            ->maxLength(255)
                            ->placeholder('192.168.1.100')
                            ->visible(fn ($get) => $get('zlb_sms_provider') === 'yeastar_tg100')
                            ->helperText(__('railsky.zlb.settings.sms_yeastar_host_help')),

                        Forms\Components\TextInput::make('zlb_sms_yeastar_http_port')
                            ->label(__('railsky.zlb.settings.sms_yeastar_http_port'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(65535)
                            ->default(88)
                            ->visible(fn ($get) => $get('zlb_sms_provider') === 'yeastar_tg100')
                            ->helperText(__('railsky.zlb.settings.sms_yeastar_http_port_help')),

                        Forms\Components\TextInput::make('zlb_sms_yeastar_gsm_port')
                            ->label(__('railsky.zlb.settings.sms_yeastar_gsm_port'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(8)
                            ->default(1)
                            ->visible(fn ($get) => $get('zlb_sms_provider') === 'yeastar_tg100')
                            ->helperText(__('railsky.zlb.settings.sms_yeastar_gsm_port_help')),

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

                        SchemaActions::make([
                            Actions\Action::make('test_sms')
                                ->label('Test-SMS senden')
                                ->icon('heroicon-o-paper-airplane')
                                ->color('info')
                                ->form([
                                    Forms\Components\TextInput::make('test_phone')
                                        ->label('Testempfänger (Telefonnummer)')
                                        ->tel()
                                        ->required()
                                        ->placeholder('+49...')
                                        ->helperText('An diese Nummer wird eine Test-SMS mit einem Beispiel-PIN gesendet.'),
                                ])
                                ->modalHeading('Test-SMS senden')
                                ->modalDescription('Die aktuellen (auch noch nicht gespeicherten) Einstellungen werden für den Test verwendet.')
                                ->modalSubmitActionLabel('SMS senden')
                                ->action(fn (array $data) => $this->sendTestSms($data['test_phone'])),
                        ])->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->visible(fn () => tenancy()->tenant?->hasFeature('inf_train_control')),

                Section::make('TrassenFlix-Integration')
                    ->description('Verbindung zum TrassenFlix Trassenbuchungs-Webshop. Railsky ist die führende Quelle für Stammdaten (Strecken, Betriebsstellen, EVU-Kunden).')
                    ->icon('heroicon-o-arrows-right-left')
                    ->schema([
                        Forms\Components\TextInput::make('trassenflix_url')
                            ->label('TrassenFlix URL')
                            ->url()
                            ->maxLength(500)
                            ->placeholder('https://trassen.example.com')
                            ->helperText('Basis-URL des TrassenFlix-Systems ohne abschließenden Schrägstrich.'),

                        Forms\Components\TextInput::make('trassenflix_api_token')
                            ->label('Planner-API-Token')
                            ->password()
                            ->revealable()
                            ->maxLength(255)
                            ->helperText('Token eines TrassenFlix-Planers – wird für Status-Updates und Datei-Sync verwendet.'),

                        Forms\Components\TextInput::make('trassenflix_admin_token')
                            ->label('Admin-Token (Stammdaten-Sync)')
                            ->password()
                            ->revealable()
                            ->maxLength(255)
                            ->helperText('Muss mit RAILSKY_ADMIN_TOKEN in TrassenFlix/includes/config.php übereinstimmen.'),

                        Forms\Components\TextInput::make('trassenflix_webhook_secret')
                            ->label('Webhook-Secret')
                            ->password()
                            ->revealable()
                            ->maxLength(255)
                            ->helperText('Bearer-Token den TrassenFlix bei Webhook-Aufrufen senden muss. In TrassenFlix unter Admin → Webhooks konfigurieren.'),

                        Forms\Components\Placeholder::make('trassenflix_webhook_url')
                            ->label('Railsky Webhook-URL für TrassenFlix')
                            ->content(fn () => url('/api/v1/trassenflix/webhook/'.tenancy()->tenant?->id))
                            ->helperText('Diese URL in TrassenFlix Admin → Webhooks eintragen (Methode: POST, alle Events aktivieren).'),

                        SchemaActions::make([
                            Actions\Action::make('sync_master_data')
                                ->label('Stammdaten nach TrassenFlix synchronisieren')
                                ->icon('heroicon-o-arrow-up-tray')
                                ->color('warning')
                                ->requiresConfirmation()
                                ->modalHeading('Stammdaten synchronisieren?')
                                ->modalDescription('Alle InfLines (Strecken), InfElements (Betriebsstellen) und InfRailwayOperators (EVU-Kunden) werden nach TrassenFlix übertragen. Bereits vorhandene Einträge werden aktualisiert.')
                                ->action(fn () => $this->syncMasterDataToTrassenFlix()),
                        ])->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->visible(fn () => tenancy()->tenant?->hasModule('infrastructure_module')),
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
            'yeastar_host' => $data['zlb_sms_yeastar_host'] ?? null,
            'yeastar_http_port' => (int) ($data['zlb_sms_yeastar_http_port'] ?? 88),
            'yeastar_gsm_port' => (int) ($data['zlb_sms_yeastar_gsm_port'] ?? 1),
        ];

        // Remove individual ZLB keys from main data array
        foreach (['zlb_sms_provider', 'zlb_sms_api_key', 'zlb_sms_api_secret', 'zlb_sms_sender_number', 'zlb_sms_pin_length', 'zlb_sms_pin_validity', 'zlb_sms_custom_endpoint', 'zlb_sms_yeastar_host', 'zlb_sms_yeastar_http_port', 'zlb_sms_yeastar_gsm_port'] as $key) {
            unset($data[$key]);
        }

        $data['zlb_sms_settings'] = $zlbSmsSettings;

        // Extract and repack TrassenFlix settings
        $trassenflixSettings = [
            'url' => $data['trassenflix_url'] ?? null,
            'api_token' => $data['trassenflix_api_token'] ?? null,
            'admin_token' => $data['trassenflix_admin_token'] ?? null,
            'webhook_secret' => $data['trassenflix_webhook_secret'] ?? null,
        ];
        foreach (['trassenflix_url', 'trassenflix_api_token', 'trassenflix_admin_token', 'trassenflix_webhook_secret'] as $key) {
            unset($data[$key]);
        }
        $data['trassenflix_settings'] = $trassenflixSettings;

        $tenant->update($data);

        Notification::make()
            ->title(__('railsky.pages.tenant_settings.settings_saved'))
            ->success()
            ->send();
    }

    public function syncMasterDataToTrassenFlix(): void
    {
        $tenant = tenancy()->tenant;
        $settings = $tenant->trassenflix_settings ?? [];

        if (empty($settings['url']) || empty($settings['admin_token'])) {
            Notification::make()
                ->danger()
                ->title('TrassenFlix nicht konfiguriert')
                ->body('Bitte TrassenFlix-URL und Admin-Token speichern.')
                ->send();

            return;
        }

        try {
            $result = app(TrassenFlixSyncService::class)->syncAllMasterData($tenant);

            Notification::make()
                ->success()
                ->title('Stammdaten synchronisiert')
                ->body(sprintf(
                    '%d EVU-Kunden, %d Strecken, %d Betriebsstellen übertragen.',
                    $result['companies'],
                    $result['routes'],
                    $result['locations']
                ))
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->danger()
                ->title('Synchronisation fehlgeschlagen')
                ->body($e->getMessage())
                ->persistent()
                ->send();
        }
    }

    public function sendTestSms(string $testPhone): void
    {
        $formData = $this->data;

        $config = [
            'provider' => $formData['zlb_sms_provider'] ?? null,
            'api_key' => $formData['zlb_sms_api_key'] ?? null,
            'api_secret' => $formData['zlb_sms_api_secret'] ?? null,
            'sender_number' => $formData['zlb_sms_sender_number'] ?? null,
            'pin_length' => (int) ($formData['zlb_sms_pin_length'] ?? 6),
            'pin_validity_minutes' => (int) ($formData['zlb_sms_pin_validity'] ?? 15),
            'custom_endpoint' => $formData['zlb_sms_custom_endpoint'] ?? null,
            'yeastar_host' => $formData['zlb_sms_yeastar_host'] ?? null,
            'yeastar_http_port' => (int) ($formData['zlb_sms_yeastar_http_port'] ?? 88),
            'yeastar_gsm_port' => (int) ($formData['zlb_sms_yeastar_gsm_port'] ?? 1),
        ];

        $smsService = ZlbSmsService::fromRawConfig(tenancy()->tenant, $config);

        if (! $smsService->isConfigured()) {
            Notification::make()
                ->danger()
                ->title('SMS nicht konfiguriert')
                ->body('Bitte Provider, API-Key und alle erforderlichen Felder ausfüllen.')
                ->send();

            return;
        }

        $pinLength = $smsService->getPinLength();
        $testPin = str_pad((string) random_int(0, (int) str_repeat('9', $pinLength)), $pinLength, '0', STR_PAD_LEFT);

        $sent = $smsService->sendPin($testPhone, $testPin, 'TEST');

        if ($sent) {
            Notification::make()
                ->success()
                ->title('Test-SMS erfolgreich gesendet')
                ->body("PIN {$testPin} wurde an {$testPhone} gesendet.")
                ->send();
        } else {
            Notification::make()
                ->danger()
                ->title('Test-SMS fehlgeschlagen')
                ->body($smsService->getLastError() ?? 'Unbekannter Fehler.')
                ->persistent()
                ->send();
        }
    }

    protected function getFormActions(): array
    {
        return [
            Actions\Action::make('save')
                ->label(__('railsky.common.save'))
                ->submit('save'),
        ];
    }
}
