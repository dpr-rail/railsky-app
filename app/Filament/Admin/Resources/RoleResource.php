<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Concerns\HasSubscriptionAccess;
use App\Filament\Admin\Resources\RoleResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\CheckboxList;
use Filament\Tables;
use Filament\Actions;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use BackedEnum;

class RoleResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = Role::class;

    // System resource - always accessible
    protected static ?string $requiredModule = null;
    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-shield-check";

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.role.navigation_label') ?: 'Rollen';
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.role.label') ?: 'Rolle';
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.role.plural_label') ?: 'Rollen';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.administration');
    }

    public static function getNavigationSort(): ?int
    {
        return 2;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make(__('railsky.sections.role_information'))
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('name')
                                ->label(__('railsky.labels.name'))
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(255)
                                ->columnSpan(2)
                                ->helperText(__('railsky.help.role_name_hint')),

                            CheckboxList::make('permissions')
                                ->label(__('railsky.labels.permissions'))
                                ->relationship('permissions', 'name')
                                ->columns(2)
                                ->columnSpan(2)
                                ->searchable()
                                ->bulkToggleable()
                                ->helperText(__('railsky.help.select_permissions')),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('railsky.labels.name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('permissions_count')
                    ->label(__('railsky.labels.permissions_count'))
                    ->counts('permissions')
                    ->sortable(),

                TextColumn::make('users_count')
                    ->label(__('railsky.labels.users_count'))
                    ->counts('users')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label(__('railsky.labels.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make()
                    ->before(function (Role $record) {
                        // Prevent deletion of super_admin role
                        if ($record->name === 'super_admin') {
                            throw new \Exception('Cannot delete the super_admin role.');
                        }

                        // Prevent deletion if role has users assigned
                        if ($record->users()->count() > 0) {
                            throw new \Exception('Cannot delete a role that has users assigned to it.');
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
            ->where('guard_name', 'web')
            ->whereNotIn('name', ['super_admin']); // Hide super_admin role from tenants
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
