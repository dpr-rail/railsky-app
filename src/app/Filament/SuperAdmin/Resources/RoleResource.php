<?php

namespace App\Filament\SuperAdmin\Resources;

use App\Filament\SuperAdmin\Resources\RoleResource\Pages;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\CheckboxList;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Actions;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.role.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.role.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.role.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make(__('railsky.sections.role_information'))
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('name')
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(255)
                                ->helperText(__('railsky.help.role_name_example')),

                            Select::make('guard_name')
                                ->required()
                                ->options([
                                    'web' => 'Web',
                                    'api' => 'API',
                                ])
                                ->default('web'),
                        ]),
                ]),

            Section::make(__('railsky.sections.permissions'))
                ->schema([
                    CheckboxList::make('permissions')
                        ->relationship('permissions', 'name')
                        ->searchable()
                        ->bulkToggleable()
                        ->columns(2)
                        ->options(function () {
                            return Permission::all()
                                ->groupBy(function ($permission) {
                                    $parts = explode('.', $permission->name);
                                    return count($parts) > 1 ? $parts[0] : 'general';
                                })
                                ->mapWithKeys(function ($permissions, $group) {
                                    $groupLabel = ucwords(str_replace('_', ' ', $group));
                                    return $permissions->mapWithKeys(function ($permission) use ($groupLabel) {
                                        return [$permission->name => $groupLabel . ': ' . $permission->name];
                                    })->toArray();
                                })
                                ->toArray();
                        })
                        ->descriptions(function () {
                            return Permission::all()->mapWithKeys(function ($permission) {
                                return [$permission->name => $permission->description ?? ''];
                            })->toArray();
                        }),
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
                    ->weight('medium')
                    ->formatStateUsing(fn (string $state): string => ucwords(str_replace('_', ' ', $state))),

                TextColumn::make('guard_name')
                    ->badge()
                    ->colors([
                        'primary' => 'web',
                        'success' => 'api',
                    ]),

                TextColumn::make('permissions_count')
                    ->label(__('railsky.labels.permissions'))
                    ->badge()
                    ->counts('permissions')
                    ->color('warning'),

                TextColumn::make('users_count')
                    ->label(__('railsky.labels.users'))
                    ->badge()
                    ->counts('users')
                    ->color('success'),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('guard_name')
                    ->options([
                        'web' => 'Web',
                        'api' => 'API',
                    ]),
            ])
            ->actions([
                Actions\EditAction::make(),

                Actions\Action::make('manage_permissions')
                    ->label(__('railsky.actions.manage_permissions'))
                    ->icon('heroicon-o-key')
                    ->color('primary')
                    ->schema([
                        CheckboxList::make('permissions')
                            ->label(__('railsky.labels.permissions'))
                            ->options(function () {
                                return Permission::all()
                                    ->groupBy(function ($permission) {
                                        $parts = explode('.', $permission->name);
                                        return count($parts) > 1 ? $parts[0] : 'general';
                                    })
                                    ->mapWithKeys(function ($permissions, $group) {
                                        $groupLabel = ucwords(str_replace('_', ' ', $group));
                                        return $permissions->mapWithKeys(function ($permission) use ($groupLabel) {
                                            return [$permission->name => $groupLabel . ': ' . $permission->name];
                                        })->toArray();
                                    })
                                    ->toArray();
                            })
                            ->bulkToggleable()
                            ->columns(2),
                    ])
                    ->fillForm(fn (Role $record): array => [
                        'permissions' => $record->permissions->pluck('name')->toArray(),
                    ])
                    ->action(function (Role $record, array $data): void {
                        $record->syncPermissions($data['permissions'] ?? []);

                        Notification::make()
                            ->title('Permissions updated successfully')
                            ->success()
                            ->send();
                    }),

                Actions\Action::make('duplicate')
                    ->label(__('railsky.actions.duplicate_role'))
                    ->icon('heroicon-o-document-duplicate')
                    ->color('secondary')
                    ->schema([
                        TextInput::make('name')
                            ->label(__('railsky.actions.new_role_name'))
                            ->required()
                            ->unique('roles', 'name')
                            ->maxLength(255),
                    ])
                    ->action(function (Role $record, array $data): void {
                        $newRole = Role::create([
                            'name' => $data['name'],
                            'guard_name' => $record->guard_name,
                        ]);

                        $newRole->syncPermissions($record->permissions);

                        Notification::make()
                            ->title('Role duplicated successfully')
                            ->success()
                            ->send();
                    }),

                Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->before(function (Role $record) {
                        if ($record->users()->count() > 0) {
                            Notification::make()
                                ->title('Cannot delete role')
                                ->body('This role is assigned to users and cannot be deleted.')
                                ->danger()
                                ->send();

                            return false;
                        }
                    }),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make()
                        ->before(function ($records) {
                            $rolesWithUsers = $records->filter(fn (Role $role) => $role->users()->count() > 0);

                            if ($rolesWithUsers->count() > 0) {
                                Notification::make()
                                    ->title('Cannot delete some roles')
                                    ->body('Some selected roles are assigned to users and cannot be deleted.')
                                    ->danger()
                                    ->send();

                                return false;
                            }
                        }),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount(['permissions', 'users']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRoles::route('/'),
            'create' => Pages\CreateRole::route('/create'),
            'edit' => Pages\EditRole::route('/{record}/edit'),
        ];
    }
}