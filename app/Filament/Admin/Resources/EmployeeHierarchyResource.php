<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Concerns\HasSubscriptionAccess;

use App\Filament\Admin\Resources\EmployeeHierarchyResource\Pages;
use App\Models\Employee;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Tables;
use Filament\Actions;
use Filament\Tables\Table;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;

class EmployeeHierarchyResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = Employee::class;
    protected static ?string $requiredModule = 'personnel_module';
    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-user-group";

    protected static ?string $navigationLabel = null;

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
                Section::make('Mitarbeiter Hierarchie')
                    ->schema([
                        Forms\Components\Select::make('id')
                            ->label('Mitarbeiter')
                            ->options(function () {
                                return Employee::where('tenant_id', auth()->user()->tenant_id)
                                    ->get()
                                    ->mapWithKeys(fn ($employee) => [
                                        $employee->id => "{$employee->employee_number} - {$employee->first_name} {$employee->last_name}"
                                    ]);
                            })
                            ->required()
                            ->searchable(),
                        Forms\Components\Select::make('supervisor_id')
                            ->label('Vorgesetzter')
                            ->options(function () {
                                return Employee::where('tenant_id', auth()->user()->tenant_id)
                                    ->get()
                                    ->mapWithKeys(fn ($employee) => [
                                        $employee->id => "{$employee->employee_number} - {$employee->first_name} {$employee->last_name}"
                                    ]);
                            })
                            ->searchable(),
                        Forms\Components\TextInput::make('position')
                            ->label('Position')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('department')
                            ->label('Abteilung')
                            ->maxLength(255),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee_number')
                    ->label('Mitarbeiter Nr.')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('full_name')
                    ->label('Name')
                    ->getStateUsing(fn ($record) => $record->first_name . ' ' . $record->last_name)
                    ->searchable(['first_name', 'last_name']),
                Tables\Columns\TextColumn::make('position')
                    ->label('Position')
                    ->searchable(),
                Tables\Columns\TextColumn::make('department')
                    ->label('Abteilung')
                    ->searchable(),
                Tables\Columns\TextColumn::make('supervisor.full_name')
                    ->label('Vorgesetzter')
                    ->getStateUsing(fn ($record) => $record->supervisor ? $record->supervisor->first_name . ' ' . $record->supervisor->last_name : 'Kein Vorgesetzter')
                    ->searchable(['supervisor.first_name', 'supervisor.last_name']),
                Tables\Columns\TextColumn::make('subordinates_count')
                    ->label('Untergebene')
                    ->counts('subordinates'),
                Tables\Columns\TextColumn::make('operatingUnit.name')
                    ->label('Betriebsstelle')
                    ->searchable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('department')
                    ->label('Abteilung')
                    ->options(function () {
                        return Employee::where('tenant_id', auth()->user()->tenant_id)
                            ->whereNotNull('department')
                            ->distinct()
                            ->pluck('department', 'department');
                    }),
                Tables\Filters\SelectFilter::make('supervisor_id')
                    ->label('Vorgesetzter')
                    ->relationship('supervisor', 'last_name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->first_name} {$record->last_name}"),
                Tables\Filters\Filter::make('no_supervisor')
                    ->label('Ohne Vorgesetzter')
                    ->query(fn (Builder $query): Builder => $query->whereNull('supervisor_id')),
            ])
            ->actions([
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
                    ->label('Abteilung')
                    ->collapsible(),
                Tables\Grouping\Group::make('supervisor.full_name')
                    ->label('Vorgesetzter')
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
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->with(['supervisor', 'subordinates', 'operatingUnit']);
    }
}