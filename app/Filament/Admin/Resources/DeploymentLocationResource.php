<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Concerns\HasSubscriptionAccess;

use App\Filament\Admin\Resources\DeploymentLocationResource\Pages;
use App\Models\DeploymentLocation;
use App\Models\OperationalDivision;
use App\Models\Employee;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Tables;
use Filament\Actions;
use Filament\Tables\Table;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DeploymentLocationResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = DeploymentLocation::class;
    protected static ?string $requiredModule = null;
    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-map-pin";

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.deployment_location.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.deployment_location.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.deployment_location.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Einsatzstelle Details')
                    ->schema([
                        Forms\Components\Select::make('operational_division_id')
                            ->label('Betriebsteil')
                            ->options(OperationalDivision::pluck('name', 'id'))
                            ->searchable()
                            ->required()
                            ->helperText(__('railsky.help.operational_division_assignment')),

                        Forms\Components\TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('code')
                            ->label('Code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),

                        Forms\Components\Textarea::make('description')
                            ->label('Beschreibung')
                            ->rows(3),

                        Forms\Components\Select::make('supervisor_id')
                            ->label('Vorgesetzter')
                            ->options(Employee::get()
                                ->mapWithKeys(fn($employee) => [$employee->id => $employee->employee_number . ' - ' . $employee->first_name . ' ' . $employee->last_name])
                                ->toArray())
                            ->searchable()
                            ->nullable()
                            ->helperText(__('railsky.help.supervisor_for_employees')),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktiv')
                            ->default(true),

                        Forms\Components\TextInput::make('sort_order')
                            ->label('Sortierreihenfolge')
                            ->numeric()
                            ->default(0),
                    ])->columns(2),

                Section::make('Adresse')
                    ->schema([
                        Forms\Components\TextInput::make('address')
                            ->label('Straße und Hausnummer')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('postal_code')
                            ->label('Postleitzahl')
                            ->maxLength(10),

                        Forms\Components\TextInput::make('city')
                            ->label('Stadt')
                            ->maxLength(255),

                        Forms\Components\Select::make('country')
                            ->label('Land')
                            ->options([
                                'DE' => 'Deutschland',
                                'AT' => 'Österreich',
                                'CH' => 'Schweiz',
                                'FR' => 'Frankreich',
                                'NL' => 'Niederlande',
                                'BE' => 'Belgien',
                                'PL' => 'Polen',
                                'CZ' => 'Tschechien',
                            ])
                            ->default('DE'),
                    ])->columns(2),

                Section::make('Koordinaten')
                    ->description('Optional: GPS-Koordinaten für die genaue Positionsbestimmung')
                    ->schema([
                        Forms\Components\TextInput::make('latitude')
                            ->label('Breitengrad')
                            ->numeric()
                            ->step(0.00000001),

                        Forms\Components\TextInput::make('longitude')
                            ->label('Längengrad')
                            ->numeric()
                            ->step(0.00000001),
                    ])->columns(2)
                    ->collapsible()
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('operationalDivision.name')
                    ->label('Betriebsteil')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('code')
                    ->label('Code')
                    ->searchable(),

                Tables\Columns\TextColumn::make('supervisor.first_name')
                    ->label('Vorgesetzter')
                    ->formatStateUsing(fn ($record) => $record->supervisor ?
                        $record->supervisor->employee_number . ' - ' . $record->supervisor->first_name . ' ' . $record->supervisor->last_name :
                        '-')
                    ->searchable(),

                Tables\Columns\TextColumn::make('employees_count')
                    ->label('Mitarbeiter')
                    ->counts('employees')
                    ->sortable(),

                Tables\Columns\TextColumn::make('city')
                    ->label('Stadt')
                    ->searchable(),

                Tables\Columns\BooleanColumn::make('is_active')
                    ->label('Aktiv'),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Reihenfolge')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Erstellt am')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),

                Tables\Filters\SelectFilter::make('operational_division_id')
                    ->label('Betriebsteil')
                    ->options(OperationalDivision::pluck('name', 'id'))
                    ->searchable(),

                Tables\Filters\SelectFilter::make('is_active')
                    ->label('Status')
                    ->options([
                        '1' => 'Aktiv',
                        '0' => 'Inaktiv',
                    ])
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),

                Actions\Action::make('change_supervisor')
                    ->label('Vorgesetzten ändern')
                    ->icon('heroicon-o-user-group')
                    ->color('warning')
                    ->form([
                        Forms\Components\Select::make('new_supervisor_id')
                            ->label('Neuer Vorgesetzter')
                            ->options(Employee::get()
                                ->mapWithKeys(fn($employee) => [$employee->id => $employee->employee_number . ' - ' . $employee->first_name . ' ' . $employee->last_name])
                                ->toArray())
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        $record->update(['supervisor_id' => $data['new_supervisor_id']]);
                        $record->assignSupervisorToEmployees();
                    }),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                    Actions\RestoreBulkAction::make(),
                    Actions\ForceDeleteBulkAction::make(),

                    Actions\BulkAction::make('bulk_change_supervisor')
                        ->label('Vorgesetzten ändern')
                        ->icon('heroicon-o-user-group')
                        ->color('warning')
                        ->form([
                            Forms\Components\Select::make('new_supervisor_id')
                                ->label('Neuer Vorgesetzter')
                                ->options(Employee::get()
                                    ->mapWithKeys(fn($employee) => [$employee->id => $employee->employee_number . ' - ' . $employee->first_name . ' ' . $employee->last_name])
                                    ->toArray())
                                ->searchable()
                                ->required(),
                        ])
                        ->action(function ($records, array $data) {
                            foreach ($records as $record) {
                                $record->update(['supervisor_id' => $data['new_supervisor_id']]);
                                $record->assignSupervisorToEmployees();
                            }
                        }),
                ]),
            ])
            ->defaultSort('sort_order');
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
            'index' => Pages\ListDeploymentLocations::route('/'),
            'create' => Pages\CreateDeploymentLocation::route('/create'),
            'view' => Pages\ViewDeploymentLocation::route('/{record}'),
            'edit' => Pages\EditDeploymentLocation::route('/{record}/edit'),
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