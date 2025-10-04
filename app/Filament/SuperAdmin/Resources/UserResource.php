<?php

namespace App\Filament\SuperAdmin\Resources;

use App\Filament\SuperAdmin\Resources\UserResource\Pages;
use App\Models\User;
use App\Models\Tenant;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\BooleanColumn;
use Filament\Actions;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.user.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.user.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.user.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make(__('railsky.sections.basic_information'))
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('name')
                                ->required()
                                ->maxLength(255),

                            TextInput::make('email')
                                ->email()
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(255),

                            TextInput::make('password')
                                ->password()
                                ->required(fn (string $operation): bool => $operation === 'create')
                                ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                                ->dehydrated(fn ($state) => filled($state))
                                ->revealable()
                                ->helperText(__('railsky.help.keep_current_password')),

                            TextInput::make('phone')
                                ->tel()
                                ->maxLength(255),
                        ]),
                ]),

            Section::make(__('railsky.sections.user_type_access'))
                ->schema([
                    Grid::make(3)
                        ->schema([
                            Select::make('user_type')
                                ->required()
                                ->options([
                                    'super_admin' => 'Super Admin',
                                    'tenant_admin' => 'Tenant Admin',
                                    'tenant_user' => 'Tenant User',
                                ])
                                ->default('tenant_user')
                                ->live()
                                ->afterStateUpdated(function ($state, callable $set) {
                                    if ($state === 'super_admin') {
                                        $set('tenant_id', null);
                                    }
                                }),

                            Select::make('tenant_id')
                                ->label(__('railsky.labels.tenant'))
                                ->relationship('tenant', 'name')
                                ->searchable()
                                ->preload()
                                ->visible(fn (callable $get) => in_array($get('user_type'), ['tenant_admin', 'tenant_user']))
                                ->required(fn (callable $get) => in_array($get('user_type'), ['tenant_admin', 'tenant_user'])),

                            Select::make('status')
                                ->required()
                                ->options([
                                    'active' => 'Active',
                                    'inactive' => 'Inactive',
                                    'suspended' => 'Suspended',
                                ])
                                ->default('active'),
                        ]),
                ]),

            Section::make(__('railsky.sections.security_settings'))
                ->schema([
                    Grid::make(3)
                        ->schema([
                            Toggle::make('email_verified_at')
                                ->label(__('railsky.labels.email_verified'))
                                ->helperText(__('railsky.help.mark_email_verified'))
                                ->dehydrateStateUsing(fn ($state) => $state ? now() : null)
                                ->afterStateHydrated(fn ($component, $state) => $component->state(filled($state))),

                            Toggle::make('two_factor_confirmed_at')
                                ->label(__('railsky.labels.two_fa_enabled'))
                                ->helperText(__('railsky.help.two_factor_status'))
                                ->dehydrateStateUsing(fn ($state) => $state ? now() : null)
                                ->afterStateHydrated(fn ($component, $state) => $component->state(filled($state))),

                            Toggle::make('is_active')
                                ->label(__('railsky.labels.account_active'))
                                ->default(true),
                        ]),
                ]),

            Section::make(__('railsky.sections.additional_information'))
                ->schema([
                    Grid::make(2)
                        ->schema([
                            DateTimePicker::make('last_login_at')
                                ->label(__('railsky.labels.last_login'))
                                ->disabled(),

                            TextInput::make('last_login_ip')
                                ->label(__('railsky.labels.last_login_ip'))
                                ->disabled(),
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

                TextColumn::make('email')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                BadgeColumn::make('user_type')
                    ->colors([
                        'danger' => 'super_admin',
                        'warning' => 'tenant_admin',
                        'success' => 'tenant_user',
                    ])
                    ->formatStateUsing(fn (string $state): string => ucwords(str_replace('_', ' ', $state))),

                TextColumn::make('tenant.name')
                    ->label(__('railsky.labels.tenant'))
                    ->searchable()
                    ->sortable()
                    ->placeholder('Super Admin'),

                BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'warning' => 'inactive',
                        'danger' => 'suspended',
                    ]),

                BooleanColumn::make('email_verified_at')
                    ->label(__('railsky.labels.email_verified'))
                    ->getStateUsing(fn (User $record): bool => filled($record->email_verified_at)),

                BooleanColumn::make('two_factor_confirmed_at')
                    ->label(__('railsky.labels.two_fa_enabled'))
                    ->getStateUsing(fn (User $record): bool => filled($record->two_factor_confirmed_at)),

                TextColumn::make('last_login_at')
                    ->label(__('railsky.labels.last_login'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('user_type')
                    ->options([
                        'super_admin' => 'Super Admin',
                        'tenant_admin' => 'Tenant Admin',
                        'tenant_user' => 'Tenant User',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                        'suspended' => 'Suspended',
                    ]),

                Tables\Filters\SelectFilter::make('tenant_id')
                    ->label(__('railsky.labels.tenant'))
                    ->relationship('tenant', 'name')
                    ->searchable()
                    ->preload(),

                Tables\Filters\TernaryFilter::make('email_verified_at')
                    ->label(__('railsky.labels.email_verified'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('email_verified_at'),
                        false: fn (Builder $query) => $query->whereNull('email_verified_at'),
                    ),

                Tables\Filters\TernaryFilter::make('two_factor_confirmed_at')
                    ->label(__('railsky.labels.two_fa_enabled'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('two_factor_confirmed_at'),
                        false: fn (Builder $query) => $query->whereNull('two_factor_confirmed_at'),
                    ),
            ])
            ->actions([
                Actions\EditAction::make(),

                Actions\Action::make('impersonate')
                    ->label(__('railsky.actions.impersonate'))
                    ->icon('heroicon-o-user-circle')
                    ->color('warning')
                    ->visible(fn (User $record) => $record->user_type !== 'super_admin')
                    ->requiresConfirmation()
                    ->modalHeading('Impersonate User')
                    ->modalDescription('You will be logged in as this user. Use with caution.')
                    ->action(function (User $record) {
                        session(['impersonate_user_id' => $record->id]);

                        Notification::make()
                            ->title('Now impersonating ' . $record->name)
                            ->warning()
                            ->send();
                    }),

                Actions\Action::make('reset_password')
                    ->label(__('railsky.actions.reset_password'))
                    ->icon('heroicon-o-key')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Reset User Password')
                    ->modalDescription('This will generate a new temporary password for the user.')
                    ->action(function (User $record) {
                        $newPassword = \Illuminate\Support\Str::random(12);
                        $record->update(['password' => Hash::make($newPassword)]);

                        Notification::make()
                            ->title('Password reset successfully')
                            ->body('New password: ' . $newPassword)
                            ->success()
                            ->persistent()
                            ->send();
                    }),

                Actions\Action::make('disable_2fa')
                    ->label(__('railsky.actions.disable_2fa'))
                    ->icon('heroicon-o-shield-exclamation')
                    ->color('danger')
                    ->visible(fn (User $record) => filled($record->two_factor_confirmed_at))
                    ->requiresConfirmation()
                    ->action(function (User $record) {
                        $record->update([
                            'two_factor_confirmed_at' => null,
                            'two_factor_secret' => null,
                            'two_factor_recovery_codes' => null,
                        ]);

                        Notification::make()
                            ->title('2FA disabled successfully')
                            ->success()
                            ->send();
                    }),

                Actions\DeleteAction::make()
                    ->requiresConfirmation(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\BulkAction::make('activate')
                        ->label(__('railsky.actions.activate_users'))
                        ->icon('heroicon-o-check')
                        ->color('success')
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'active']))
                        ->deselectRecordsAfterCompletion(),

                    Actions\BulkAction::make('suspend')
                        ->label(__('railsky.actions.suspend_users'))
                        ->icon('heroicon-o-x-mark')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'suspended']))
                        ->deselectRecordsAfterCompletion(),

                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['tenant']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}