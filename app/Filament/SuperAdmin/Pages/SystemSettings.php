<?php

namespace App\Filament\SuperAdmin\Pages;

use App\Models\SystemSetting;
use BackedEnum;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;

class SystemSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected string $view = 'filament.pages.system-settings';

    protected static ?int $navigationSort = 100;

    public static function getNavigationLabel(): string
    {
        return __('railsky.pages.system_settings.navigation_label');
    }

    public function getTitle(): string
    {
        return __('railsky.pages.system_settings.title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation_groups.system_settings');
    }

    public ?array $data = [];

    public function mount(): void
    {
        $data = [
            // Stripe Settings
            'stripe_publishable_key' => SystemSetting::get('stripe_publishable_key', ''),
            'stripe_secret_key' => SystemSetting::get('stripe_secret_key', ''),
            'stripe_webhook_secret' => SystemSetting::get('stripe_webhook_secret', ''),
            'stripe_mode' => SystemSetting::get('stripe_mode', 'test'),

            // Payment Settings
            'payment_methods' => SystemSetting::get('payment_methods', ['card', 'sepa_debit']),
            'allow_invoice_payment' => SystemSetting::get('allow_invoice_payment', true),

            // Invoice Settings
            'invoice_prefix' => SystemSetting::get('invoice_prefix', 'INV'),
            'invoice_starting_number' => SystemSetting::get('invoice_starting_number', 1),
            'invoice_due_days' => SystemSetting::get('invoice_due_days', 14),

            // Tax Settings
            'tax_rate' => SystemSetting::get('tax_rate', 0),
            'tax_name' => SystemSetting::get('tax_name', 'MwSt.'),
            'is_small_business' => SystemSetting::get('is_small_business', true),

            // Email Settings
            'billing_email_from' => SystemSetting::get('billing_email_from', config('mail.from.address', '')),
            'billing_email_from_name' => SystemSetting::get('billing_email_from_name', config('mail.from.name', '')),

            // Grace Period Settings
            'grace_period_days' => SystemSetting::get('grace_period_days', 30),
            'readonly_period_days' => SystemSetting::get('readonly_period_days', 30),
            'reminder_days_before_expiry' => SystemSetting::get('reminder_days_before_expiry', 60),
        ];

        $this->form->fill($data);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make('Settings')
                    ->tabs([
                        Tabs\Tab::make(__('railsky.system_settings.stripe'))
                            ->icon('heroicon-o-credit-card')
                            ->schema([
                                Section::make(__('railsky.sections.stripe_api_credentials'))
                                    ->description(__('railsky.help.stripe_api_credentials'))
                                    ->schema([
                                        Forms\Components\Select::make('stripe_mode')
                                            ->label(__('railsky.labels.mode'))
                                            ->options([
                                                'test' => __('railsky.options.stripe_mode.test'),
                                                'live' => __('railsky.options.stripe_mode.live'),
                                            ])
                                            ->required()
                                            ->default('test')
                                            ->live()
                                            ->helperText(__('railsky.help.stripe_mode')),

                                        Forms\Components\TextInput::make('stripe_publishable_key')
                                            ->label(__('railsky.labels.publishable_key'))
                                            ->placeholder(fn ($get) => $get('stripe_mode') === 'test' ? 'pk_test_...' : 'pk_live_...')
                                            ->helperText(__('railsky.help.stripe_publishable_key'))
                                            ->maxLength(255),

                                        Forms\Components\TextInput::make('stripe_secret_key')
                                            ->label(__('railsky.labels.secret_key'))
                                            ->placeholder(fn ($get) => $get('stripe_mode') === 'test' ? 'sk_test_...' : 'sk_live_...')
                                            ->password()
                                            ->revealable()
                                            ->helperText(__('railsky.help.stripe_secret_key'))
                                            ->maxLength(255),

                                        Forms\Components\TextInput::make('stripe_webhook_secret')
                                            ->label(__('railsky.labels.webhook_secret'))
                                            ->placeholder('whsec_...')
                                            ->password()
                                            ->revealable()
                                            ->helperText(__('railsky.help.stripe_webhook_secret'))
                                            ->maxLength(255),
                                    ])->columns(2),

                                Section::make(__('railsky.sections.webhook_url'))
                                    ->description(__('railsky.help.webhook_url'))
                                    ->schema([
                                        Forms\Components\Placeholder::make('webhook_url')
                                            ->label(__('railsky.labels.webhook_endpoint'))
                                            ->content(route('cashier.webhook')),
                                    ]),

                                Section::make(__('railsky.sections.test_connection'))
                                    ->description(__('railsky.help.test_stripe_credentials'))
                                    ->schema([
                                        Forms\Components\Placeholder::make('test_stripe_button')
                                            ->label('')
                                            ->content(new \Illuminate\Support\HtmlString('
                                                <button
                                                    type="button"
                                                    wire:click="testStripeConnection"
                                                    class="inline-flex items-center px-4 py-2 bg-yellow-600 hover:bg-yellow-700 text-white text-sm font-medium rounded-lg shadow-sm hover:shadow-md transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500"
                                                >
                                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                                    </svg>
                                                    '.__('railsky.actions.test_stripe_connection').'
                                                </button>
                                            ')),
                                    ]),
                            ]),

                        Tabs\Tab::make(__('railsky.system_settings.payment'))
                            ->icon('heroicon-o-banknotes')
                            ->schema([
                                Section::make(__('railsky.sections.payment_methods'))
                                    ->schema([
                                        Forms\Components\CheckboxList::make('payment_methods')
                                            ->label(__('railsky.labels.accepted_payment_methods'))
                                            ->options([
                                                'card' => __('railsky.options.payment_method.card'),
                                                'sepa_debit' => __('railsky.options.payment_method.sepa_debit'),
                                            ])
                                            ->default(['card', 'sepa_debit'])
                                            ->required()
                                            ->helperText(__('railsky.help.select_payment_methods')),

                                        Forms\Components\Toggle::make('allow_invoice_payment')
                                            ->label(__('railsky.labels.allow_invoice_payment'))
                                            ->helperText(__('railsky.help.allow_invoice_payment'))
                                            ->default(true),
                                    ]),
                            ]),

                        Tabs\Tab::make(__('railsky.system_settings.invoices'))
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Section::make(__('railsky.sections.invoice_configuration'))
                                    ->schema([
                                        Forms\Components\TextInput::make('invoice_prefix')
                                            ->label(__('railsky.labels.invoice_prefix'))
                                            ->default('INV')
                                            ->required()
                                            ->maxLength(10)
                                            ->helperText(__('railsky.help.invoice_prefix')),

                                        Forms\Components\TextInput::make('invoice_starting_number')
                                            ->label(__('railsky.labels.starting_number'))
                                            ->numeric()
                                            ->default(1)
                                            ->required()
                                            ->helperText(__('railsky.help.invoice_starting_number')),

                                        Forms\Components\TextInput::make('invoice_due_days')
                                            ->label(__('railsky.labels.payment_due_days'))
                                            ->numeric()
                                            ->default(14)
                                            ->required()
                                            ->helperText(__('railsky.help.invoice_due_days')),
                                    ])->columns(3),
                            ]),

                        Tabs\Tab::make(__('railsky.system_settings.tax'))
                            ->icon('heroicon-o-calculator')
                            ->schema([
                                Section::make(__('railsky.sections.tax_configuration'))
                                    ->schema([
                                        Forms\Components\Toggle::make('is_small_business')
                                            ->label(__('railsky.labels.small_business'))
                                            ->helperText(__('railsky.help.small_business'))
                                            ->default(true)
                                            ->live(),

                                        Forms\Components\TextInput::make('tax_rate')
                                            ->label(__('railsky.labels.tax_rate'))
                                            ->numeric()
                                            ->default(0)
                                            ->step(0.01)
                                            ->disabled(fn ($get) => $get('is_small_business'))
                                            ->helperText(__('railsky.help.tax_rate')),

                                        Forms\Components\TextInput::make('tax_name')
                                            ->label(__('railsky.labels.tax_name'))
                                            ->default('MwSt.')
                                            ->disabled(fn ($get) => $get('is_small_business'))
                                            ->helperText(__('railsky.help.tax_name')),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make(__('railsky.system_settings.email'))
                            ->icon('heroicon-o-envelope')
                            ->schema([
                                Section::make(__('railsky.sections.billing_email_settings'))
                                    ->schema([
                                        Forms\Components\TextInput::make('billing_email_from')
                                            ->label(__('railsky.labels.from_email'))
                                            ->email()
                                            ->required()
                                            ->default(config('mail.from.address'))
                                            ->helperText(__('railsky.help.billing_email_from')),

                                        Forms\Components\TextInput::make('billing_email_from_name')
                                            ->label(__('railsky.labels.from_name'))
                                            ->required()
                                            ->default(config('mail.from.name'))
                                            ->helperText(__('railsky.help.billing_email_from_name')),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make(__('railsky.system_settings.grace_period'))
                            ->icon('heroicon-o-clock')
                            ->schema([
                                Section::make(__('railsky.sections.payment_failure_handling'))
                                    ->description(__('railsky.help.payment_failure_handling'))
                                    ->schema([
                                        Forms\Components\TextInput::make('grace_period_days')
                                            ->label(__('railsky.labels.grace_period_days'))
                                            ->numeric()
                                            ->default(30)
                                            ->required()
                                            ->helperText(__('railsky.help.grace_period_days')),

                                        Forms\Components\TextInput::make('readonly_period_days')
                                            ->label(__('railsky.labels.read_only_period_days'))
                                            ->numeric()
                                            ->default(30)
                                            ->required()
                                            ->helperText(__('railsky.help.readonly_period_days')),

                                        Forms\Components\TextInput::make('reminder_days_before_expiry')
                                            ->label(__('railsky.labels.reminder_days_before_expiry'))
                                            ->numeric()
                                            ->default(60)
                                            ->required()
                                            ->helperText(__('railsky.help.reminder_days_before_expiry')),
                                    ])->columns(3),
                            ]),
                    ])
                    ->columnSpanFull(),
            ])
            ->statePath('data');
    }

    protected function getFormActions(): array
    {
        return [
            Forms\Components\Actions\Action::make('save')
                ->label(__('railsky.pages.system_settings.save_settings'))
                ->submit('save'),
        ];
    }

    public function testStripeConnection(): void
    {
        try {
            $data = $this->form->getState();

            // Check if secret key is provided
            if (empty($data['stripe_secret_key'])) {
                Notification::make()
                    ->warning()
                    ->title(__('railsky.messages.stripe_secret_key_required'))
                    ->body(__('railsky.messages.enter_stripe_secret_key'))
                    ->send();

                return;
            }

            // Set the API key temporarily for testing
            \Stripe\Stripe::setApiKey($data['stripe_secret_key']);

            // Try to retrieve account information to test the connection
            $account = \Stripe\Account::retrieve();

            // Success notification with account details
            Notification::make()
                ->success()
                ->title(__('railsky.messages.stripe_connection_successful'))
                ->body(__('railsky.messages.connected_to_stripe_account', ['name' => $account->business_profile->name, 'email' => $account->email]))
                ->duration(10000)
                ->send();

        } catch (\Stripe\Exception\AuthenticationException $e) {
            Notification::make()
                ->danger()
                ->title(__('railsky.messages.authentication_failed'))
                ->body(__('railsky.messages.invalid_stripe_api_key'))
                ->duration(10000)
                ->send();
        } catch (\Stripe\Exception\ApiConnectionException $e) {
            Notification::make()
                ->danger()
                ->title(__('railsky.messages.connection_failed'))
                ->body(__('railsky.messages.could_not_connect_to_stripe'))
                ->duration(10000)
                ->send();
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title(__('railsky.messages.test_failed'))
                ->body(__('railsky.messages.error').': '.$e->getMessage())
                ->duration(10000)
                ->send();
        }
    }

    public function save(): void
    {
        $data = $this->form->getState();

        // Stripe Settings (encrypted)
        SystemSetting::set('stripe_publishable_key', $data['stripe_publishable_key'] ?? '', 'string', false, 'stripe', 'Stripe Publishable Key');
        SystemSetting::set('stripe_secret_key', $data['stripe_secret_key'] ?? '', 'encrypted', true, 'stripe', 'Stripe Secret Key');
        SystemSetting::set('stripe_webhook_secret', $data['stripe_webhook_secret'] ?? '', 'encrypted', true, 'stripe', 'Stripe Webhook Secret');
        SystemSetting::set('stripe_mode', $data['stripe_mode'] ?? 'test', 'string', false, 'stripe', 'Stripe Mode (test/live)');

        // Payment Settings
        SystemSetting::set('payment_methods', json_encode($data['payment_methods'] ?? ['card', 'sepa_debit']), 'json', false, 'payment', 'Accepted Payment Methods');
        SystemSetting::set('allow_invoice_payment', $data['allow_invoice_payment'] ?? true, 'boolean', false, 'payment', 'Allow Invoice Payment');

        // Invoice Settings
        SystemSetting::set('invoice_prefix', $data['invoice_prefix'] ?? 'INV', 'string', false, 'invoice', 'Invoice Number Prefix');
        SystemSetting::set('invoice_starting_number', $data['invoice_starting_number'] ?? 1, 'integer', false, 'invoice', 'Invoice Starting Number');
        SystemSetting::set('invoice_due_days', $data['invoice_due_days'] ?? 14, 'integer', false, 'invoice', 'Invoice Payment Due Days');

        // Tax Settings
        SystemSetting::set('tax_rate', $data['tax_rate'] ?? 0, 'integer', false, 'tax', 'Tax Rate Percentage');
        SystemSetting::set('tax_name', $data['tax_name'] ?? 'MwSt.', 'string', false, 'tax', 'Tax Display Name');
        SystemSetting::set('is_small_business', $data['is_small_business'] ?? true, 'boolean', false, 'tax', 'Is Small Business');

        // Email Settings
        SystemSetting::set('billing_email_from', $data['billing_email_from'] ?? '', 'string', false, 'email', 'Billing Email From Address');
        SystemSetting::set('billing_email_from_name', $data['billing_email_from_name'] ?? '', 'string', false, 'email', 'Billing Email From Name');

        // Grace Period Settings
        SystemSetting::set('grace_period_days', $data['grace_period_days'] ?? 30, 'integer', false, 'grace_period', 'Grace Period Days');
        SystemSetting::set('readonly_period_days', $data['readonly_period_days'] ?? 30, 'integer', false, 'grace_period', 'Read-Only Period Days');
        SystemSetting::set('reminder_days_before_expiry', $data['reminder_days_before_expiry'] ?? 60, 'integer', false, 'grace_period', 'Reminder Days Before Expiry');

        Notification::make()
            ->success()
            ->title(__('railsky.messages.settings_saved'))
            ->body(__('railsky.messages.all_system_settings_saved'))
            ->send();
    }
}
