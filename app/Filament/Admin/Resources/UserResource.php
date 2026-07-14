<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\UserResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\User;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected static ?string $model = User::class;

    protected static bool $shouldRegisterNavigation = false;

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return false;
    }

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.tenant_user.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.tenant_user.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.tenant_user.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.administration');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('railsky.sections.user_information'))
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
                                ->confirmed(),

                            TextInput::make('password_confirmation')
                                ->password()
                                ->required(fn (string $operation): bool => $operation === 'create'),

                            Select::make('user_type')
                                ->required()
                                ->options([
                                    'tenant_admin' => __('railsky.options.user_type.tenant_admin'),
                                    'user' => __('railsky.options.user_type.user'),
                                ])
                                ->default('user'),

                            Select::make('employee_id')
                                ->label(__('railsky.labels.linked_employee'))
                                ->relationship('employee', 'first_name')
                                ->getOptionLabelFromRecordUsing(fn ($record) => $record?->full_name)
                                ->searchable(['first_name', 'last_name'])
                                ->preload()
                                ->nullable()
                                ->helperText(t('railsky.help.link_user_to_employee')),

                            Select::make('roles')
                                ->relationship('roles', 'name')
                                ->multiple()
                                ->preload()
                                ->searchable()
                                ->options(function () {
                                    return Role::where('guard_name', 'web')
                                        ->pluck('name', 'id');
                                }),

                            Select::make('operational_divisions')
                                ->label(__('railsky.labels.operational_divisions'))
                                ->relationship(
                                    name: 'operationalDivisions',
                                    titleAttribute: 'name',
                                    modifyQueryUsing: fn ($query) => $query->select([
                                        'operational_divisions.id',
                                        'operational_divisions.name',
                                        'operational_divisions.code',
                                        'operational_divisions.type',
                                        'operational_divisions.description',
                                        'operational_divisions.is_primary',
                                        'operational_divisions.status',
                                        // Exclude 'settings' JSON column to prevent DISTINCT error in PostgreSQL
                                    ])
                                )
                                ->multiple()
                                ->searchable()
                                ->preload()
                                ->helperText(t('railsky.help.select_operational_divisions')),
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
                    ->sortable(),

                TextColumn::make('email')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('employee.full_name')
                    ->label(__('railsky.labels.linked_employee'))
                    ->searchable(['first_name', 'last_name'])
                    ->sortable()
                    ->placeholder('—'),

                BadgeColumn::make('user_type')
                    ->colors([
                        'warning' => 'tenant_admin',
                        'success' => 'tenant_user',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'tenant_admin' => __('railsky.options.user_type.tenant_admin'),
                        'tenant_user' => __('railsky.options.user_type.user'),
                        default => $state,
                    }),

                TextColumn::make('roles.name')
                    ->badge()
                    ->separator(','),

                TextColumn::make('operationalDivisions.name')
                    ->label(__('railsky.labels.operational_divisions'))
                    ->badge()
                    ->separator(','),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('user_type')
                    ->options([
                        'tenant_admin' => __('railsky.options.user_type.tenant_admin'),
                        'user' => __('railsky.options.user_type.user'),
                    ]),
            ])
            ->recordActions([
                Actions\Action::make('impersonate')
                    ->label(__('railsky.actions.impersonate'))
                    ->icon('heroicon-o-user-circle')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (User $record) => auth()->user()->can('impersonate_users')
                        && $record->id !== auth()->id()
                        && $record->canBeImpersonated()
                    )
                    ->url(fn (User $record) => route('impersonate', $record->id)),
                Actions\EditAction::make(),
                Actions\DeleteAction::make()
                    ->before(function (User $record) {
                        // Prevent deletion of the last admin
                        if ($record->user_type === 'tenant_admin') {
                            $adminCount = User::where('user_type', 'tenant_admin')->count();

                            if ($adminCount <= 1) {
                                throw new \Exception('Cannot delete the last admin.');
                            }
                        }
                    }),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereIn('user_type', ['tenant_admin', 'user']);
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
