<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PermissionResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Permission;

class PermissionResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = Permission::class;

    // System resource - always accessible
    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.permission.navigation_label') ?: 'Berechtigungen';
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.permission.label') ?: 'Berechtigung';
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.permission.plural_label') ?: 'Berechtigungen';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.administration');
    }

    public static function getNavigationSort(): ?int
    {
        return 3;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('railsky.sections.permission_information'))
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('name')
                                ->label(__('railsky.labels.name'))
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(255)
                                ->columnSpan(2)
                                ->helperText(__('railsky.help.permission_name_hint')),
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

                TextColumn::make('roles_count')
                    ->label(__('railsky.labels.roles_count'))
                    ->counts('roles')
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
                    ->before(function (Permission $record) {
                        // Prevent deletion if permission has roles assigned
                        if ($record->roles()->count() > 0) {
                            throw new \Exception('Cannot delete a permission that has roles assigned to it.');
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
            ->where('guard_name', 'web');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPermissions::route('/'),
            'create' => Pages\CreatePermission::route('/create'),
            'edit' => Pages\EditPermission::route('/{record}/edit'),
        ];
    }
}
