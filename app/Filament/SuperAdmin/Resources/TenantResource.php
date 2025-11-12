<?php

namespace App\Filament\SuperAdmin\Resources;

use App\Filament\SuperAdmin\Resources\TenantResource\Pages;
use App\Models\Tenant;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Tables;
use Filament\Actions;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\BooleanColumn;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\Action;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use BackedEnum;
use UnitEnum;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.tenant.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.tenant.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.tenant.plural_label');
    }

    protected static UnitEnum|string|null $navigationGroup = null;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make(__('railsky.sections.basic_information'))
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('name')
                                ->required()
                                ->maxLength(255)
                                ->unique(ignoreRecord: true)
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (string $operation, $state, callable $set) {
                                    if ($operation === 'create') {
                                        $slug = \Illuminate\Support\Str::slug($state);
                                        $set('slug', $slug);
                                        // Automatically generate database name from slug
                                        $set('database_name', 'railsky_' . str_replace('-', '', $slug));
                                    }
                                })
                                ->columnSpanFull()
                                ->helperText(__('railsky.help.tenant_name_auto_slug')),

                            TextInput::make('slug')
                                ->maxLength(255)
                                ->unique(ignoreRecord: true)
                                ->rules(['regex:/^[a-z0-9-]+$/'])
                                ->helperText(__('railsky.help.subdomain_auto_generated'))
                                ->readOnly()
                                ->placeholder('Wird automatisch generiert...'),

                            TextInput::make('database_name')
                                ->maxLength(255)
                                ->unique(ignoreRecord: true)
                                ->rules(['regex:/^[a-z0-9_]+$/'])
                                ->helperText(__('railsky.help.database_auto_generated'))
                                ->readOnly()
                                ->placeholder('Wird automatisch generiert...'),

                            TextInput::make('domain')
                                ->maxLength(255)
                                ->unique(ignoreRecord: true)
                                ->helperText(__('railsky.help.custom_domain_optional'))
                                ->columnSpanFull(),
                        ]),
                ]),

            Section::make(__('railsky.sections.status_plan'))
                ->schema([
                    Grid::make(3)
                        ->schema([
                            Select::make('status')
                                ->required()
                                ->options([
                                    'active' => 'Active',
                                    'trial' => 'Trial',
                                    'suspended' => 'Suspended',
                                    'cancelled' => 'Cancelled',
                                    'grace_period' => 'Grace Period',
                                    'read_only' => 'Read Only',
                                ])
                                ->default('trial'),

                            Select::make('plan')
                                ->required()
                                ->options([
                                    'infrastructure_only' => 'Infrastructure Only',
                                    'personnel_only' => 'Personnel Only',
                                    'infrastructure_personnel' => 'Infrastructure + Personnel',
                                    'infrastructure_api' => 'Infrastructure + API',
                                    'personnel_api' => 'Personnel + API',
                                    'full_suite' => 'Full Suite (All Modules)',
                                ])
                                ->default('infrastructure_only')
                                ->reactive()
                                ->afterStateUpdated(function (callable $set, $state) {
                                    // Automatically set modules based on plan
                                    switch ($state) {
                                        case 'infrastructure_only':
                                            $set('has_infrastructure_module', true);
                                            $set('has_personnel_module', false);
                                            $set('has_api_access', false);
                                            break;
                                        case 'personnel_only':
                                            $set('has_infrastructure_module', false);
                                            $set('has_personnel_module', true);
                                            $set('has_api_access', false);
                                            break;
                                        case 'infrastructure_personnel':
                                            $set('has_infrastructure_module', true);
                                            $set('has_personnel_module', true);
                                            $set('has_api_access', false);
                                            break;
                                        case 'infrastructure_api':
                                            $set('has_infrastructure_module', true);
                                            $set('has_personnel_module', false);
                                            $set('has_api_access', true);
                                            break;
                                        case 'personnel_api':
                                            $set('has_infrastructure_module', false);
                                            $set('has_personnel_module', true);
                                            $set('has_api_access', true);
                                            break;
                                        case 'full_suite':
                                            $set('has_infrastructure_module', true);
                                            $set('has_personnel_module', true);
                                            $set('has_api_access', true);
                                            break;
                                    }
                                }),

                            DateTimePicker::make('trial_ends_at')
                                ->helperText(__('railsky.help.trial_expiration_date')),
                        ]),
                ]),

            Section::make(__('railsky.sections.module_access'))
                ->description('Modules are automatically set based on the selected plan')
                ->schema([
                    Grid::make(3)
                        ->schema([
                            Toggle::make('has_infrastructure_module')
                                ->label(__('railsky.labels.infrastructure_module'))
                                ->disabled()
                                ->dehydrated()
                                ->default(false),

                            Toggle::make('has_personnel_module')
                                ->label(__('railsky.labels.personnel_module'))
                                ->disabled()
                                ->dehydrated()
                                ->default(false),

                            Toggle::make('has_api_access')
                                ->label(__('railsky.labels.api_access'))
                                ->disabled()
                                ->dehydrated()
                                ->default(false),
                        ]),
                ]),

            Section::make(__('railsky.sections.contact_information'))
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('contact_name')
                                ->required()
                                ->maxLength(255)
                                ->label(__('railsky.labels.contact_person'))
                                ->helperText(__('railsky.help.primary_contact_person')),

                            TextInput::make('contact_email')
                                ->required()
                                ->email()
                                ->maxLength(255)
                                ->label(__('railsky.labels.contact_email'))
                                ->helperText(__('railsky.help.primary_contact_email')),
                        ]),
                ]),

            Section::make('Tenant Administrator')
                ->description('Create the initial admin user for this tenant. A random password will be generated and sent via email.')
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('admin_first_name')
                                ->required()
                                ->maxLength(255)
                                ->label('First Name')
                                ->helperText('First name of the tenant administrator'),

                            TextInput::make('admin_last_name')
                                ->required()
                                ->maxLength(255)
                                ->label('Last Name')
                                ->helperText('Last name of the tenant administrator'),

                            TextInput::make('admin_email')
                                ->required()
                                ->email()
                                ->maxLength(255)
                                ->label('Email Address')
                                ->helperText('Login email for the tenant administrator')
                                ->columnSpanFull(),
                        ]),
                ]),

            Section::make(__('railsky.sections.subscription_details'))
                ->schema([
                    Grid::make(2)
                        ->schema([
                            DateTimePicker::make('subscription_ends_at')
                                ->helperText(__('railsky.help.subscription_expiration')),

                            Textarea::make('notes')
                                ->rows(3)
                                ->placeholder('Internal notes about this tenant'),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),

                TextColumn::make('slug')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Slug copied to clipboard'),

                BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'warning' => 'trial',
                        'danger' => ['suspended', 'cancelled'],
                        'secondary' => ['grace_period', 'read_only'],
                    ]),

                TextColumn::make('plan')
                    ->badge()
                    ->colors([
                        'primary' => 'infrastructure_only',
                        'success' => 'personnel_only',
                        'info' => ['infrastructure_personnel', 'infrastructure_api', 'personnel_api'],
                        'warning' => 'full_suite',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'infrastructure_only' => 'Infrastructure Only',
                        'personnel_only' => 'Personnel Only',
                        'infrastructure_personnel' => 'Infra + Personnel',
                        'infrastructure_api' => 'Infra + API',
                        'personnel_api' => 'Personnel + API',
                        'full_suite' => 'Full Suite',
                        default => $state,
                    }),

                BooleanColumn::make('has_infrastructure_module')
                    ->label('Infrastructure'),

                BooleanColumn::make('has_personnel_module')
                    ->label('Personnel'),

                BooleanColumn::make('has_api_access')
                    ->label('API'),

                TextColumn::make('contact_email')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('trial_ends_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('subscription_ends_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'trial' => 'Trial',
                        'suspended' => 'Suspended',
                        'cancelled' => 'Cancelled',
                        'grace_period' => 'Grace Period',
                        'read_only' => 'Read Only',
                    ]),

                Tables\Filters\SelectFilter::make('plan')
                    ->options([
                        'infrastructure_only' => 'Infrastructure Only',
                        'personnel_only' => 'Personnel Only',
                        'infrastructure_personnel' => 'Infrastructure + Personnel',
                        'infrastructure_api' => 'Infrastructure + API',
                        'personnel_api' => 'Personnel + API',
                        'full_suite' => 'Full Suite (All Modules)',
                    ]),

                Tables\Filters\TernaryFilter::make('has_infrastructure_module')
                    ->label('Infrastructure Module'),

                Tables\Filters\TernaryFilter::make('has_personnel_module')
                    ->label('Personnel Module'),
            ])
            ->actions([
                Actions\EditAction::make(),

                Actions\Action::make('create_database')
                    ->label(__('railsky.actions.create_database'))
                    ->icon('heroicon-o-circle-stack')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Create Tenant Database')
                    ->modalDescription('This will create a new database for this tenant with initial schema.')
                    ->action(function (Tenant $record) {
                        try {
                            self::createTenantDatabase($record);

                            Notification::make()
                                ->title('Database created successfully')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Database creation failed')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    })
                    ->visible(fn (Tenant $record) => !self::databaseExists($record)),

                Actions\Action::make('reset_database')
                    ->label(__('railsky.actions.reset_database'))
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Reset Tenant Database')
                    ->modalDescription('This will drop and recreate the database. All data will be lost!')
                    ->action(function (Tenant $record) {
                        try {
                            self::resetTenantDatabase($record);

                            Notification::make()
                                ->title('Database reset successfully')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Database reset failed')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Actions\Action::make('manage_billing')
                    ->label(__('railsky.actions.manage_billing'))
                    ->icon('heroicon-o-credit-card')
                    ->color('primary')
                    ->url(fn (Tenant $record): string => route('filament.super-admin.resources.tenants.billing', $record)),

                Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalHeading('Delete Tenant')
                    ->modalDescription('Are you sure you want to delete this tenant? This action cannot be undone and will also delete the tenant database.')
                    ->action(function (Tenant $record) {
                        try {
                            self::deleteTenantDatabase($record);
                            $record->delete();

                            Notification::make()
                                ->title('Tenant deleted successfully')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Tenant deletion failed')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTenants::route('/'),
            'create' => Pages\CreateTenant::route('/create'),
            'edit' => Pages\EditTenant::route('/{record}/edit'),
            'billing' => Pages\ManageTenantBilling::route('/{record}/billing'),
        ];
    }

    protected static function databaseExists(Tenant $tenant): bool
    {
        try {
            $databases = DB::select("SELECT datname FROM pg_catalog.pg_database WHERE datname = ?", [$tenant->database_name]);
            return count($databases) > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    protected static function createTenantDatabase(Tenant $tenant): void
    {
        // Use the LandlordPostgreSQLDatabaseManager to create with proper permissions
        $manager = app(\Stancl\Tenancy\Contracts\TenantDatabaseManager::class);
        $manager->createDatabase($tenant);

        config(['database.connections.tenant' => [
            'driver' => 'pgsql',
            'host' => config('database.connections.pgsql.host'),
            'port' => config('database.connections.pgsql.port'),
            'database' => $tenant->database_name,
            'username' => config('database.connections.pgsql.username'),
            'password' => config('database.connections.pgsql.password'),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'schema' => 'public',
            'sslmode' => 'prefer',
        ]]);

        // Run all migrations on the tenant database
        Artisan::call('migrate', [
            '--database' => 'tenant',
            '--force' => true,
        ]);

        // Optionally seed the tenant database (if TenantSeeder exists)
        // Artisan::call('db:seed', [
        //     '--database' => 'tenant',
        //     '--class' => 'TenantSeeder',
        //     '--force' => true,
        // ]);
    }

    protected static function resetTenantDatabase(Tenant $tenant): void
    {
        self::deleteTenantDatabase($tenant);
        self::createTenantDatabase($tenant);
    }

    protected static function deleteTenantDatabase(Tenant $tenant): void
    {
        if (self::databaseExists($tenant)) {
            // Use the LandlordPostgreSQLDatabaseManager to delete with proper permissions
            $manager = app(\Stancl\Tenancy\Contracts\TenantDatabaseManager::class);
            $manager->deleteDatabase($tenant);
        }
    }
}