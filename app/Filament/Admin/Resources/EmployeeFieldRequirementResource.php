<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EmployeeFieldRequirementResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\EmployeeFieldRequirement;
use App\Models\EmployeeFunction;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class EmployeeFieldRequirementResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $model = EmployeeFieldRequirement::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static bool $shouldRegisterNavigation = false; // Core feature

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.employee_field_requirement.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('railsky.resources.employee_field_requirement.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('railsky.resources.employee_field_requirement.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.administration');
    }

    protected static ?int $navigationSort = 50;

    /**
     * Access control - only for tenant_admin users
     */
    public static function canViewAny(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        // Only tenant_admin can configure fields
        return $user->user_type === 'tenant_admin';
    }

    /**
     * Override to disable individual record authorization in tables
     * We check access at the resource level via canViewAny()
     */
    public static function canView($record): bool
    {
        return static::canViewAny();
    }

    public static function canEdit($record): bool
    {
        return static::canViewAny();
    }

    public static function canDelete($record): bool
    {
        return static::canViewAny();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.sections.scope'))
                    ->description(t('railsky.help.field_requirement_scope'))
                    ->schema([
                        Forms\Components\Select::make('employee_function_id')
                            ->label(__('railsky.labels.function'))
                            ->options(EmployeeFunction::pluck('name', 'id'))
                            ->searchable()
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                // Reset field_name when function changes
                                $set('field_name', null);
                            })
                            ->helperText(t('railsky.help.leave_blank_for_tenant_wide')),
                    ])
                    ->columns(1),

                Section::make(__('railsky.sections.field_details'))
                    ->schema([
                        Forms\Components\Select::make('field_name')
                            ->label(__('railsky.labels.field'))
                            ->options(function (callable $get, $record) {
                                // Get selected function
                                $employeeFunctionId = $get('employee_function_id');

                                // Get all available fields
                                $allFields = EmployeeFieldRequirement::getAvailableFields();

                                // Get already configured fields for this scope
                                $query = EmployeeFieldRequirement::query();

                                if ($employeeFunctionId) {
                                    $query->where('employee_function_id', $employeeFunctionId);
                                } else {
                                    $query->whereNull('employee_function_id');
                                }

                                if ($record) {
                                    // Exclude current record when editing
                                    $query->where('id', '!=', $record->id);
                                }

                                $existingFields = $query->pluck('field_name')->toArray();

                                // Filter out already configured fields
                                return collect($allFields)
                                    ->reject(fn ($label, $fieldName) => in_array($fieldName, $existingFields))
                                    ->toArray();
                            })
                            ->required()
                            ->searchable()
                            ->preload()
                            ->live(onBlur: true)
                            ->helperText(function (callable $get) {
                                $fieldName = $get('field_name');
                                $employeeFunctionId = $get('employee_function_id');

                                if (! $fieldName) {
                                    return __('railsky.help.select_employee_field');
                                }

                                // Check opposite context
                                $query = EmployeeFieldRequirement::where('field_name', $fieldName);

                                if ($employeeFunctionId) {
                                    // We're configuring for a function, check if it exists tenant-wide
                                    $conflict = $query->whereNull('employee_function_id')->first();
                                    if ($conflict) {
                                        return new \Illuminate\Support\HtmlString('<span class="text-danger-600 font-semibold">⚠️ '.__('railsky.messages.field_already_tenant_wide').'</span>');
                                    }
                                } else {
                                    // We're configuring tenant-wide, check if it exists for any function
                                    $conflict = $query->whereNotNull('employee_function_id')->with('employeeFunction')->first();
                                    if ($conflict) {
                                        $functionName = $conflict->employeeFunction?->name ?? __('railsky.labels.unknown_function');

                                        return new \Illuminate\Support\HtmlString('<span class="text-danger-600 font-semibold">⚠️ '.__('railsky.messages.field_already_function_specific', ['function' => $functionName]).'</span>');
                                    }
                                }

                                return __('railsky.help.select_employee_field');
                            }),

                        Forms\Components\Select::make('requirement_level')
                            ->label(__('railsky.labels.requirement_level'))
                            ->options([
                                EmployeeFieldRequirement::LEVEL_HIDDEN => __('railsky.options.requirement_level.hidden'),
                                EmployeeFieldRequirement::LEVEL_OPTIONAL => __('railsky.options.requirement_level.optional'),
                                EmployeeFieldRequirement::LEVEL_REQUIRED => __('railsky.options.requirement_level.required'),
                            ])
                            ->default(EmployeeFieldRequirement::LEVEL_OPTIONAL)
                            ->required()
                            ->live(),

                        Forms\Components\TextInput::make('display_order')
                            ->label(__('railsky.labels.display_order'))
                            ->numeric()
                            ->default(0)
                            ->helperText(t('railsky.help.smaller_numbers_shown_first')),

                        Forms\Components\Textarea::make('description')
                            ->label(__('railsky.fields.description'))
                            ->rows(2)
                            ->columnSpanFull()
                            ->helperText(t('railsky.help.optional_explanation_for_user')),
                    ])
                    ->columns(2),

                Section::make(__('railsky.sections.advanced_validation'))
                    ->description(t('railsky.help.additional_validation_rules_json'))
                    ->schema([
                        Forms\Components\KeyValue::make('validation_rules')
                            ->label(__('railsky.labels.validation_rules'))
                            ->keyLabel(__('railsky.labels.rule'))
                            ->valueLabel(__('railsky.labels.value'))
                            ->helperText(t('railsky.help.validation_rules_example')),
                    ])
                    ->collapsed()
                    ->columns(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('employeeFunction'))
            ->columns([
                Tables\Columns\TextColumn::make('field_label')
                    ->label(__('railsky.labels.field'))
                    ->searchable(query: function ($query, $search) {
                        return $query->where('field_name', 'like', "%{$search}%");
                    })
                    ->sortable(query: function ($query, $direction) {
                        return $query->orderBy('field_name', $direction);
                    }),

                Tables\Columns\TextColumn::make('scope_description')
                    ->label(__('railsky.sections.scope'))
                    ->badge()
                    ->color(fn ($record) => $record->isTenantWide() ? 'success' : 'info'),

                Tables\Columns\TextColumn::make('requirement_level')
                    ->label(__('railsky.labels.requirement_short'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        EmployeeFieldRequirement::LEVEL_HIDDEN => __('railsky.options.requirement_level.hidden_short'),
                        EmployeeFieldRequirement::LEVEL_OPTIONAL => __('railsky.options.requirement_level.optional_short'),
                        EmployeeFieldRequirement::LEVEL_REQUIRED => __('railsky.options.requirement_level.required_short'),
                        default => $state,
                    })
                    ->color(fn ($state) => match ($state) {
                        EmployeeFieldRequirement::LEVEL_HIDDEN => 'danger',
                        EmployeeFieldRequirement::LEVEL_OPTIONAL => 'warning',
                        EmployeeFieldRequirement::LEVEL_REQUIRED => 'success',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('display_order')
                    ->label(__('railsky.labels.order_short'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('railsky.fields.created_at'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('employee_function_id')
                    ->label(__('railsky.labels.function'))
                    ->options(fn () => [
                        'null' => __('railsky.labels.tenant_wide'),
                        ...EmployeeFunction::pluck('name', 'id')->toArray(),
                    ])
                    ->query(function ($query, $state) {
                        if ($state['value'] === 'null') {
                            return $query->whereNull('employee_function_id');
                        }

                        return $query->where('employee_function_id', $state['value']);
                    }),

                Tables\Filters\SelectFilter::make('requirement_level')
                    ->label(__('railsky.labels.requirement_level'))
                    ->options([
                        EmployeeFieldRequirement::LEVEL_HIDDEN => __('railsky.options.requirement_level.hidden_short'),
                        EmployeeFieldRequirement::LEVEL_OPTIONAL => __('railsky.options.requirement_level.optional_short'),
                        EmployeeFieldRequirement::LEVEL_REQUIRED => __('railsky.options.requirement_level.required_short'),
                    ]),
            ])
            ->recordActions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('display_order', 'asc')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmployeeFieldRequirements::route('/'),
            'create' => Pages\CreateEmployeeFieldRequirement::route('/create'),
            'edit' => Pages\EditEmployeeFieldRequirement::route('/{record}/edit'),
        ];
    }
}
