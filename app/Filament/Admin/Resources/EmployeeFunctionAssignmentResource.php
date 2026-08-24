<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EmployeeFunctionAssignmentResource\Pages;
use App\Filament\Concerns\HasActiveDivisionScope;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\EmployeeFunctionAssignment;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class EmployeeFunctionAssignmentResource extends Resource
{
    use HasActiveDivisionScope, HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $navigationModule = 'personnel';

    protected static ?string $model = EmployeeFunctionAssignment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.employee_function_assignment.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.employee_function_assignment.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.employee_function_assignment.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.sections.function_assignment'))
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->label(t('railsky.labels.employee'))
                            ->relationship('employee', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                            ->searchable(['first_name', 'last_name', 'employee_number'])
                            ->required(),

                        Forms\Components\Select::make('employee_function_id')
                            ->label(t('railsky.labels.function'))
                            ->relationship('employeeFunction', 'name')
                            ->searchable()
                            ->required(),

                        Forms\Components\DatePicker::make('assigned_at')
                            ->label(t('railsky.labels.assigned_at_date'))
                            ->default(now())
                            ->required(),

                        Forms\Components\DatePicker::make('valid_until')
                            ->label(t('railsky.labels.valid_until')),

                        Forms\Components\Toggle::make('is_primary')
                            ->label(t('railsky.labels.primary_function'))
                            ->default(false),

                        Forms\Components\Toggle::make('is_active')
                            ->label(t('railsky.fields.active'))
                            ->default(true),

                        Forms\Components\Textarea::make('notes')
                            ->label(t('railsky.labels.remarks'))
                            ->rows(3),
                    ])->columns(2),

                Section::make(__('railsky.sections.division_visibility'))
                    ->description(t('railsky.help.division_visibility_description'))
                    ->schema([
                        Forms\Components\Repeater::make('divisionVisibilities')
                            ->hiddenLabel()
                            ->relationship('divisionVisibilities')
                            ->schema([
                                Forms\Components\Select::make('operational_division_id')
                                    ->label(t('railsky.labels.operational_division'))
                                    ->relationship('operationalDivision', 'name')
                                    ->required()
                                    ->searchable(),

                                Forms\Components\Toggle::make('is_active')
                                    ->label(t('railsky.fields.active'))
                                    ->default(true),

                                Forms\Components\Textarea::make('notes')
                                    ->label(t('railsky.labels.notes'))
                                    ->maxLength(500)
                                    ->rows(2),
                            ])
                            ->columns(3)
                            ->defaultItems(0)
                            ->addActionLabel(__('railsky.actions.add_visibility'))
                            ->collapsible(),
                    ])
                    ->collapsible()
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => static::scopeToActiveDivision($query))
            ->columns([
                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label(t('railsky.labels.employee'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('employeeFunction.name')
                    ->label(t('railsky.labels.function'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('assigned_at')
                    ->label(t('railsky.labels.assigned_at_date'))
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('valid_until')
                    ->label(t('railsky.labels.valid_until'))
                    ->date()
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_primary')
                    ->label(t('railsky.labels.primary_short'))
                    ->boolean(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label(t('railsky.fields.active'))
                    ->boolean(),

                Tables\Columns\TextColumn::make('visibleInDivisions.name')
                    ->label(t('railsky.labels.visible_in_divisions'))
                    ->badge()
                    ->separator(',')
                    ->limit(3)
                    ->tooltip(function ($record) {
                        $divisions = $record->visibleInDivisions->pluck('name')->toArray();

                        return count($divisions) > 3 ? implode(', ', $divisions) : null;
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(t('railsky.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label(t('railsky.fields.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),

                Tables\Filters\SelectFilter::make('employee_function_id')
                    ->label(t('railsky.labels.function'))
                    ->relationship('employeeFunction', 'name')
                    ->searchable()
                    ->preload(),

                Tables\Filters\Filter::make('is_primary')
                    ->label(t('railsky.labels.only_primary_functions'))
                    ->query(fn (Builder $query): Builder => $query->where('is_primary', true)),

                Tables\Filters\Filter::make('is_active')
                    ->label(t('railsky.labels.only_active'))
                    ->query(fn (Builder $query): Builder => $query->where('is_active', true))
                    ->default(),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                    Actions\ForceDeleteBulkAction::make(),
                    Actions\RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('assigned_at', 'desc');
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
            'index' => Pages\ListEmployeeFunctionAssignments::route('/'),
            'create' => Pages\CreateEmployeeFunctionAssignment::route('/create'),
            'view' => Pages\ViewEmployeeFunctionAssignment::route('/{record}'),
            'edit' => Pages\EditEmployeeFunctionAssignment::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
