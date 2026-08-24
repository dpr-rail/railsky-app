<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EmployeeHierarchyResource\Pages;
use App\Filament\Concerns\HasActiveDivisionScope;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\Employee;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EmployeeHierarchyResource extends Resource
{
    use HasActiveDivisionScope, HasModuleAccess;

    // Employee itself holds the column directly (not via an 'employee' relation).
    protected static function getActiveDivisionScopeColumn(): string
    {
        return 'operational_division_id';
    }

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $navigationModule = 'personnel';

    protected static ?string $model = Employee::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.employee_hierarchy.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.employee_hierarchy.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.employee_hierarchy.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.sections.employee_hierarchy_details'))
                    ->schema([
                        Forms\Components\Select::make('id')
                            ->label(t('railsky.labels.employee'))
                            ->options(function () {
                                return Employee::query()
                                    ->get()
                                    ->mapWithKeys(fn ($employee) => [
                                        $employee->id => "{$employee->employee_number} - {$employee->first_name} {$employee->last_name}",
                                    ]);
                            })
                            ->required()
                            ->searchable(),
                        Forms\Components\Select::make('supervisor_id')
                            ->label(t('railsky.labels.supervisor'))
                            ->options(function () {
                                return Employee::query()
                                    ->get()
                                    ->mapWithKeys(fn ($employee) => [
                                        $employee->id => "{$employee->employee_number} - {$employee->first_name} {$employee->last_name}",
                                    ]);
                            })
                            ->searchable(),
                        Forms\Components\TextInput::make('position')
                            ->label(t('railsky.labels.position'))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('department')
                            ->label(t('railsky.labels.department'))
                            ->maxLength(255),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => static::scopeToActiveDivision($query))
            ->columns([
                Tables\Columns\TextColumn::make('employee_number')
                    ->label(t('railsky.labels.employee_number_short'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('full_name')
                    ->label(t('railsky.fields.name'))
                    ->getStateUsing(fn ($record) => $record->first_name.' '.$record->last_name)
                    ->searchable(['first_name', 'last_name']),
                Tables\Columns\TextColumn::make('position')
                    ->label(t('railsky.labels.position'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('department')
                    ->label(t('railsky.labels.department'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('supervisor.full_name')
                    ->label(t('railsky.labels.supervisor'))
                    ->getStateUsing(fn ($record) => $record->supervisor ? $record->supervisor->first_name.' '.$record->supervisor->last_name : __('railsky.labels.no_supervisor'))
                    ->searchable(['supervisor.first_name', 'supervisor.last_name']),
                Tables\Columns\TextColumn::make('subordinates_count')
                    ->label(t('railsky.labels.subordinates'))
                    ->counts('subordinates'),
                Tables\Columns\TextColumn::make('operatingUnit.name')
                    ->label(t('railsky.labels.operating_unit_short'))
                    ->searchable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('department')
                    ->label(t('railsky.labels.department'))
                    ->options(function () {
                        return Employee::query()
                            ->whereNotNull('department')
                            ->distinct()
                            ->pluck('department', 'department');
                    }),
                Tables\Filters\SelectFilter::make('supervisor_id')
                    ->label(t('railsky.labels.supervisor'))
                    ->relationship('supervisor', 'last_name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->first_name} {$record->last_name}"),
                Tables\Filters\Filter::make('no_supervisor')
                    ->label(t('railsky.labels.no_supervisor'))
                    ->query(fn (Builder $query): Builder => $query->whereNull('supervisor_id')),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    // Bulk actions for hierarchy management
                ]),
            ])
            ->defaultSort('department')
            ->groups([
                Tables\Grouping\Group::make('department')
                    ->label(t('railsky.labels.department'))
                    ->collapsible(),
                Tables\Grouping\Group::make('supervisor.full_name')
                    ->label(t('railsky.labels.supervisor'))
                    ->collapsible(),
            ]);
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
            'index' => Pages\ListEmployeeHierarchies::route('/'),
            'view' => Pages\ViewEmployeeHierarchy::route('/{record}'),
            'edit' => Pages\EditEmployeeHierarchy::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['supervisor', 'subordinates', 'operatingUnit']);
    }
}
