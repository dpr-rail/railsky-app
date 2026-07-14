<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\RoleResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\InstalledModule;
use BackedEnum;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected static ?string $model = Role::class;

    // System resource - always accessible

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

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
        $permissionSections = [];

        foreach (static::getPermissionGroups() as $groupKey => $group) {
            $permissionSections[] = Section::make($group['label'])
                ->collapsible()
                ->schema([
                    CheckboxList::make(static::permissionFieldName($groupKey))
                        ->hiddenLabel()
                        ->options($group['permissions'])
                        ->columns(2)
                        ->searchable()
                        ->bulkToggleable(),
                ]);
        }

        return $schema->components([
            Section::make(__('railsky.sections.role_information'))
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('name')
                                ->label(t('railsky.labels.name'))
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(255)
                                ->columnSpan(2)
                                ->helperText(t('railsky.help.role_name_hint')),
                        ]),
                ]),

            Section::make(__('railsky.labels.permissions'))
                ->description(t('railsky.help.select_permissions'))
                ->schema($permissionSections),
        ]);
    }

    /**
     * All Spatie permissions, grouped by the module/feature their owning
     * Resource/Page is gated by (see HasModuleAccess::getModuleGroupKey()),
     * with a fallback group for permissions that don't come from a
     * Resource/Page at all (e.g. impersonate_users, the free-form training
     * capability permissions from TrainingManagementRolesAndPermissionsSeeder).
     * Derived live from the panel registry — never drifts from
     * config/resource_modules.php, which stays purely documentary.
     *
     * @return array<string, array{label: string, permissions: array<string, string>}>
     */
    public static function getPermissionGroups(): array
    {
        $panel = Filament::getPanel('admin');
        $groups = [];
        $accounted = [];

        $groupLabel = function (?string $groupKey): string {
            if (! $groupKey) {
                return __('railsky.navigation.groups.administration');
            }

            return InstalledModule::where('code', $groupKey)->value('name') ?? Str::headline($groupKey);
        };

        $actionLabel = fn (string $action): string => $action === 'update'
            ? __('railsky.common.edit')
            : __("railsky.common.{$action}");

        $add = function (?string $groupKey, string $permissionLabel, string $permissionName) use (&$groups, &$accounted, $groupLabel) {
            $key = $groupKey ?? 'administration';
            $groups[$key]['label'] ??= $groupLabel($groupKey);
            $groups[$key]['permissions'][$permissionName] = $permissionLabel;
            $accounted[$permissionName] = true;
        };

        foreach ($panel->getResources() as $resourceClass) {
            $code = $resourceClass::getPermissionCode();
            $resourceLabel = $resourceClass::getLabel() ?: Str::headline($code);
            foreach (RolesAndPermissionsSeeder::CRUD_ACTIONS as $action) {
                $add(
                    $resourceClass::getModuleGroupKey(),
                    $actionLabel($action).' '.$resourceLabel,
                    "{$action}_{$code}"
                );
            }
        }

        foreach ($panel->getPages() as $pageClass) {
            if (in_array($pageClass, RolesAndPermissionsSeeder::EXEMPT_PAGE_CLASSES, true)) {
                continue;
            }
            $code = $pageClass::getPermissionCode();
            $add(
                $pageClass::getModuleGroupKey(),
                $pageClass::getNavigationLabel() ?: Str::headline($code),
                "view_{$code}"
            );
        }

        // Fallback group for permissions not tied to any registered Resource/Page
        // (impersonate_users, training-domain capability permissions, etc.)
        foreach (Permission::pluck('name') as $name) {
            if (! isset($accounted[$name])) {
                $groups['other']['label'] ??= __('railsky.labels.other_permissions_group');
                $translationKey = "railsky.permission_names.{$name}";
                $groups['other']['permissions'][$name] = Lang::has($translationKey) ? __($translationKey) : Str::headline($name);
            }
        }

        ksort($groups);

        foreach ($groups as &$group) {
            asort($group['permissions']);
        }

        return $groups;
    }

    public static function permissionFieldName(string $groupKey): string
    {
        return "permission_group_{$groupKey}";
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(t('railsky.labels.name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('permissions_count')
                    ->label(t('railsky.labels.permissions_count'))
                    ->counts('permissions')
                    ->sortable(),

                TextColumn::make('users_count')
                    ->label(t('railsky.labels.users_count'))
                    ->counts('users')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label(t('railsky.labels.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make()
                    ->before(function (Role $record) {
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
            ->where('guard_name', 'web');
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
