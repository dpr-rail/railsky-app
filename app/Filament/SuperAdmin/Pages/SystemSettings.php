<?php

namespace App\Filament\SuperAdmin\Pages;

use App\Models\SystemSetting;
use BackedEnum;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class SystemSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected string $view = 'filament.pages.system-settings';

    protected static ?string $navigationLabel = 'System-Einstellungen';

    protected static ?string $title = 'System-Einstellungen';

    protected static ?int $navigationSort = 100;

    public static function getNavigationLabel(): string
    {
        return __('System-Einstellungen');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.system_administration');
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
                        Tabs\Tab::make('Stripe')
                            ->icon('heroicon-o-credit-card')
                            ->schema([
                                Section::make('Stripe API Credentials')
                                    ->description('Configure your Stripe API keys. These will be encrypted in the database.')
                                    ->schema([
                                        Forms\Components\Select::make('stripe_mode')
                                            ->label('Mode')
                                            ->options([
                                                'test' => 'Test Mode',
                                                'live' => 'Live Mode',
                                            ])
                                            ->required()
                                            ->default('test')
                                            ->live()
                                            ->helperText('Switch between test and live mode'),

                                        Forms\Components\TextInput::make('stripe_publishable_key')
                                            ->label('Publishable Key')
                                            ->placeholder(fn ($get) => $get('stripe_mode') === 'test' ? 'pk_test_...' : 'pk_live_...')
                                            ->helperText('Your Stripe publishable key (starts with pk_)')
                                            ->maxLength(255),

                                        Forms\Components\TextInput::make('stripe_secret_key')
                                            ->label('Secret Key')
                                            ->placeholder(fn ($get) => $get('stripe_mode') === 'test' ? 'sk_test_...' : 'sk_live_...')
                                            ->password()
                                            ->revealable()
                                            ->helperText('Your Stripe secret key (starts with sk_) - will be encrypted')
                                            ->maxLength(255),

                                        Forms\Components\TextInput::make('stripe_webhook_secret')
                                            ->label('Webhook Secret')
                                            ->placeholder('whsec_...')
                                            ->password()
                                            ->revealable()
                                            ->helperText('Webhook signing secret for verifying Stripe events')
                                            ->maxLength(255),
                                    ])->columns(2),

                                Section::make('Webhook URL')
                                    ->description('Configure this URL in your Stripe Dashboard')
                                    ->schema([
                                        Forms\Components\Placeholder::make('webhook_url')
                                            ->label('Webhook Endpoint')
                                            ->content(route('cashier.webhook')),
                                    ]),

                                Section::make('Test Connection')
                                    ->description('Test your Stripe API credentials before saving')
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
                                                    Test Stripe Connection
                                                </button>
                                            ')),
                                    ]),
                            ]),

                        Tabs\Tab::make('Payment')
                            ->icon('heroicon-o-banknotes')
                            ->schema([
                                Section::make('Payment Methods')
                                    ->schema([
                                        Forms\Components\CheckboxList::make('payment_methods')
                                            ->label('Accepted Payment Methods')
                                            ->options([
                                                'card' => 'Credit Card',
                                                'sepa_debit' => 'SEPA Direct Debit',
                                            ])
                                            ->default(['card', 'sepa_debit'])
                                            ->required()
                                            ->helperText('Select which payment methods tenants can use'),

                                        Forms\Components\Toggle::make('allow_invoice_payment')
                                            ->label('Allow Invoice Payment')
                                            ->helperText('Allow tenants to pay via bank transfer (Rechnung)')
                                            ->default(true),
                                    ]),
                            ]),

                        Tabs\Tab::make('Invoices')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Section::make('Invoice Configuration')
                                    ->schema([
                                        Forms\Components\TextInput::make('invoice_prefix')
                                            ->label('Invoice Prefix')
                                            ->default('INV')
                                            ->required()
                                            ->maxLength(10)
                                            ->helperText('Prefix for invoice numbers (e.g., INV-2025-0001)'),

                                        Forms\Components\TextInput::make('invoice_starting_number')
                                            ->label('Starting Number')
                                            ->numeric()
                                            ->default(1)
                                            ->required()
                                            ->helperText('First invoice number (will be incremented)'),

                                        Forms\Components\TextInput::make('invoice_due_days')
                                            ->label('Payment Due (Days)')
                                            ->numeric()
                                            ->default(14)
                                            ->required()
                                            ->helperText('Number of days until invoice payment is due'),
                                    ])->columns(3),
                            ]),

                        Tabs\Tab::make('Tax')
                            ->icon('heroicon-o-calculator')
                            ->schema([
                                Section::make('Tax Configuration')
                                    ->schema([
                                        Forms\Components\Toggle::make('is_small_business')
                                            ->label('Small Business (Kleinunternehmer)')
                                            ->helperText('No VAT charged according to §19 UStG')
                                            ->default(true)
                                            ->live(),

                                        Forms\Components\TextInput::make('tax_rate')
                                            ->label('Tax Rate (%)')
                                            ->numeric()
                                            ->default(0)
                                            ->step(0.01)
                                            ->disabled(fn ($get) => $get('is_small_business'))
                                            ->helperText('VAT percentage (e.g., 19 for 19%)'),

                                        Forms\Components\TextInput::make('tax_name')
                                            ->label('Tax Name')
                                            ->default('MwSt.')
                                            ->disabled(fn ($get) => $get('is_small_business'))
                                            ->helperText('Display name for tax (e.g., MwSt., VAT)'),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make('Email')
                            ->icon('heroicon-o-envelope')
                            ->schema([
                                Section::make('Billing Email Settings')
                                    ->schema([
                                        Forms\Components\TextInput::make('billing_email_from')
                                            ->label('From Email')
                                            ->email()
                                            ->required()
                                            ->default(config('mail.from.address'))
                                            ->helperText('Email address for billing emails'),

                                        Forms\Components\TextInput::make('billing_email_from_name')
                                            ->label('From Name')
                                            ->required()
                                            ->default(config('mail.from.name'))
                                            ->helperText('Sender name for billing emails'),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make('Grace Period')
                            ->icon('heroicon-o-clock')
                            ->schema([
                                Section::make('Payment Failure Handling')
                                    ->description('Configure how the system handles payment failures')
                                    ->schema([
                                        Forms\Components\TextInput::make('grace_period_days')
                                            ->label('Grace Period (Days)')
                                            ->numeric()
                                            ->default(30)
                                            ->required()
                                            ->helperText('Days before restricting access after payment failure'),

                                        Forms\Components\TextInput::make('readonly_period_days')
                                            ->label('Read-Only Period (Days)')
                                            ->numeric()
                                            ->default(30)
                                            ->required()
                                            ->helperText('Days of read-only access before complete deactivation'),

                                        Forms\Components\TextInput::make('reminder_days_before_expiry')
                                            ->label('Reminder Before Expiry (Days)')
                                            ->numeric()
                                            ->default(60)
                                            ->required()
                                            ->helperText('Send renewal reminder X days before subscription expires'),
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
                ->label('Einstellungen speichern')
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
                    ->title('Stripe Secret Key Required')
                    ->body('Please enter a Stripe Secret Key before testing the connection.')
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
                ->title('Stripe Connection Successful!')
                ->body("Connected to Stripe account: {$account->business_profile->name} ({$account->email})")
                ->duration(10000)
                ->send();

        } catch (\Stripe\Exception\AuthenticationException $e) {
            Notification::make()
                ->danger()
                ->title('Authentication Failed')
                ->body('Invalid Stripe API key. Please check your credentials.')
                ->duration(10000)
                ->send();
        } catch (\Stripe\Exception\ApiConnectionException $e) {
            Notification::make()
                ->danger()
                ->title('Connection Failed')
                ->body('Could not connect to Stripe. Please check your internet connection.')
                ->duration(10000)
                ->send();
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Test Failed')
                ->body('Error: ' . $e->getMessage())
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
            ->title('Einstellungen gespeichert')
            ->body('Alle System-Einstellungen wurden erfolgreich gespeichert.')
            ->send();
    }
}
