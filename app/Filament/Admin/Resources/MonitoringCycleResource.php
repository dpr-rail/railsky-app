<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\MonitoringCycleResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\EmployeeFunction;
use App\Models\MonitoringCycle;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use Filament\Tables;
use Filament\Tables\Table;

class MonitoringCycleResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $model = MonitoringCycle::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 6;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.monitoring_cycle.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.monitoring_cycle.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.monitoring_cycle.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.sections.monitoring_cycle_details'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(t('railsky.fields.name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('name_de')
                            ->label('Name (Deutsch)')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('code')
                            ->label(t('railsky.labels.code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->alphaDash(),
                        Forms\Components\Textarea::make('description')
                            ->label(t('railsky.fields.description'))
                            ->rows(3),
                        Forms\Components\Textarea::make('description_de')
                            ->label('Beschreibung (Deutsch)')
                            ->rows(3),
                        Forms\Components\TextInput::make('frequency_months')
                            ->label(t('railsky.labels.frequency_months'))
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->maxValue(60)
                            ->default(12),
                    ])->columns(2),

                Section::make(__('railsky.sections.configuration'))
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->label(t('railsky.fields.active'))
                            ->default(true),
                        Forms\Components\Toggle::make('requires_external_assessor')
                            ->label(t('railsky.labels.requires_external_assessor')),
                        Forms\Components\TextInput::make('notification_days_before')
                            ->label(t('railsky.labels.notification_days_before'))
                            ->numeric()
                            ->default(30),
                        Forms\Components\TextInput::make('min_score_threshold')
                            ->label(t('railsky.labels.min_score_threshold'))
                            ->numeric()
                            ->step(0.1)
                            ->default(0),
                        Forms\Components\TextInput::make('max_score_threshold')
                            ->label(t('railsky.labels.max_score_threshold'))
                            ->numeric()
                            ->step(0.1)
                            ->default(100),
                        Forms\Components\FileUpload::make('template_file')
                            ->label(t('railsky.labels.template_file'))
                            ->acceptedFileTypes(['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']),
                    ])->columns(2),

                Section::make(__('railsky.sections.function_assignment'))
                    ->description(t('railsky.help.functions_requiring_monitoring'))
                    ->schema([
                        Forms\Components\Select::make('required_for_functions')
                            ->label(t('railsky.labels.required_for_functions'))
                            ->multiple()
                            ->options(EmployeeFunction::pluck('name', 'id'))
                            ->searchable()
                            ->helperText(t('railsky.help.select_required_functions_monitoring')),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('display_name')
                    ->label(t('railsky.fields.name'))
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de'])
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('name', $direction)),
                Tables\Columns\TextColumn::make('code')
                    ->label(t('railsky.labels.code'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('frequency_months')
                    ->label(t('railsky.labels.frequency'))
                    ->suffix(' '.__('railsky.labels.months'))
                    ->sortable(),
                Tables\Columns\IconColumn::make('requires_external_assessor')
                    ->label(t('railsky.labels.external_assessor'))
                    ->boolean(),
                Tables\Columns\BooleanColumn::make('is_active')
                    ->label(t('railsky.fields.active')),
                Tables\Columns\TextColumn::make('employee_monitorings_count')
                    ->label(t('railsky.labels.monitorings'))
                    ->counts('employeeMonitorings'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(t('railsky.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('is_active')
                    ->label(t('railsky.fields.status'))
                    ->options([
                        '1' => __('railsky.options.status.active'),
                        '0' => __('railsky.options.status.inactive'),
                    ]),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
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
            'index' => Pages\ListMonitoringCycles::route('/'),
            'create' => Pages\CreateMonitoringCycle::route('/create'),
            'view' => Pages\ViewMonitoringCycle::route('/{record}'),
            'edit' => Pages\EditMonitoringCycle::route('/{record}/edit'),
            'events' => Pages\ManageMonitoringCycleEvents::route('/{record}/events'),
        ];
    }
}
