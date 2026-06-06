<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\DeploymentLocationResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\DeploymentLocation;
use App\Models\Employee;
use App\Models\OperationalDivision;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DeploymentLocationResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = DeploymentLocation::class;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = false;

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return false;
    }

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';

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
            ->components([
                Section::make(__('railsky.sections.deployment_location_details'))
                    ->schema([
                        Forms\Components\Select::make('operational_division_id')
                            ->label(__('railsky.labels.operational_division'))
                            ->options(OperationalDivision::pluck('name', 'id'))
                            ->searchable()
                            ->required()
                            ->helperText(__('railsky.help.operational_division_assignment')),

                        Forms\Components\TextInput::make('name')
                            ->label(__('railsky.labels.name'))
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('code')
                            ->label(__('railsky.labels.code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),

                        Forms\Components\Textarea::make('description')
                            ->label(__('railsky.labels.description'))
                            ->rows(3),

                        Forms\Components\Select::make('supervisor_id')
                            ->label(__('railsky.labels.supervisor'))
                            ->options(Employee::get()
                                ->mapWithKeys(fn ($employee) => [$employee->id => $employee->employee_number.' - '.$employee->first_name.' '.$employee->last_name])
                                ->toArray())
                            ->searchable()
                            ->nullable()
                            ->helperText(__('railsky.help.supervisor_for_employees')),

                        Forms\Components\Toggle::make('is_active')
                            ->label(__('railsky.labels.is_active'))
                            ->default(true),

                        Forms\Components\TextInput::make('sort_order')
                            ->label(__('railsky.labels.sort_order'))
                            ->numeric()
                            ->default(0),
                    ])->columns(2),

                Section::make(__('railsky.sections.address'))
                    ->schema([
                        Forms\Components\TextInput::make('address')
                            ->label(__('railsky.labels.street_and_number'))
                            ->maxLength(255),

                        Forms\Components\TextInput::make('postal_code')
                            ->label(__('railsky.labels.postal_code'))
                            ->maxLength(10),

                        Forms\Components\TextInput::make('city')
                            ->label(__('railsky.labels.city'))
                            ->maxLength(255),

                        Forms\Components\Select::make('country')
                            ->label(__('railsky.labels.country'))
                            ->options([
                                'DE' => __('railsky.options.country.de'),
                                'AT' => __('railsky.options.country.at'),
                                'CH' => __('railsky.options.country.ch'),
                                'FR' => __('railsky.options.country.fr'),
                                'NL' => __('railsky.options.country.nl'),
                                'BE' => __('railsky.options.country.be'),
                                'PL' => __('railsky.options.country.pl'),
                                'CZ' => __('railsky.options.country.cz'),
                            ])
                            ->default('DE'),
                    ])->columns(2),

                Section::make(__('railsky.sections.coordinates'))
                    ->description(__('railsky.help.gps_coordinates_optional'))
                    ->schema([
                        Forms\Components\TextInput::make('latitude')
                            ->label(__('railsky.labels.latitude'))
                            ->numeric()
                            ->step(0.00000001),

                        Forms\Components\TextInput::make('longitude')
                            ->label(__('railsky.labels.longitude'))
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
                    ->label(__('railsky.labels.operational_division'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label(__('railsky.labels.name'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('code')
                    ->label(__('railsky.labels.code'))
                    ->searchable(),

                Tables\Columns\TextColumn::make('supervisor.first_name')
                    ->label(__('railsky.labels.supervisor'))
                    ->formatStateUsing(fn ($record) => $record->supervisor ?
                        $record->supervisor->employee_number.' - '.$record->supervisor->first_name.' '.$record->supervisor->last_name :
                        '-')
                    ->searchable(),

                Tables\Columns\TextColumn::make('employees_count')
                    ->label(__('railsky.labels.employees'))
                    ->counts('employees')
                    ->sortable(),

                Tables\Columns\TextColumn::make('city')
                    ->label(__('railsky.labels.city'))
                    ->searchable(),

                Tables\Columns\BooleanColumn::make('is_active')
                    ->label(__('railsky.labels.is_active')),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label(__('railsky.labels.order'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('railsky.labels.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),

                Tables\Filters\SelectFilter::make('operational_division_id')
                    ->label(__('railsky.labels.operational_division'))
                    ->options(OperationalDivision::pluck('name', 'id'))
                    ->searchable(),

                Tables\Filters\SelectFilter::make('is_active')
                    ->label(__('railsky.labels.status'))
                    ->options([
                        '1' => __('railsky.options.status.active'),
                        '0' => __('railsky.options.status.inactive'),
                    ]),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),

                Actions\Action::make('change_supervisor')
                    ->label(__('railsky.actions.change_supervisor'))
                    ->icon('heroicon-o-user-group')
                    ->color('warning')
                    ->form([
                        Forms\Components\Select::make('new_supervisor_id')
                            ->label(__('railsky.labels.new_supervisor'))
                            ->options(Employee::get()
                                ->mapWithKeys(fn ($employee) => [$employee->id => $employee->employee_number.' - '.$employee->first_name.' '.$employee->last_name])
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
                        ->label(__('railsky.actions.change_supervisor'))
                        ->icon('heroicon-o-user-group')
                        ->color('warning')
                        ->form([
                            Forms\Components\Select::make('new_supervisor_id')
                                ->label(__('railsky.labels.new_supervisor'))
                                ->options(Employee::get()
                                    ->mapWithKeys(fn ($employee) => [$employee->id => $employee->employee_number.' - '.$employee->first_name.' '.$employee->last_name])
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
            \App\Filament\Admin\Resources\DeploymentLocationResource\RelationManagers\RouteRequirementsRelationManager::class,
            \App\Filament\Admin\Resources\DeploymentLocationResource\RelationManagers\LearningRequirementsRelationManager::class,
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
