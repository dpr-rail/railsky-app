<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\MonitoringCycleResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\MonitoringCycle;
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

class MonitoringCycleResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $model = MonitoringCycle::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationLabel = null;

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
                            ->label(__('railsky.fields.name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('name_de')
                            ->label('Name (Deutsch)')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('code')
                            ->label(__('railsky.labels.code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->alphaDash(),
                        Forms\Components\Textarea::make('description')
                            ->label(__('railsky.fields.description'))
                            ->rows(3),
                        Forms\Components\Textarea::make('description_de')
                            ->label('Beschreibung (Deutsch)')
                            ->rows(3),
                        Forms\Components\TextInput::make('frequency_months')
                            ->label(__('railsky.labels.frequency_months'))
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->maxValue(60)
                            ->default(12),
                    ])->columns(2),

                Section::make(__('railsky.sections.configuration'))
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->label(__('railsky.fields.active'))
                            ->default(true),
                        Forms\Components\Toggle::make('requires_external_assessor')
                            ->label(__('railsky.labels.requires_external_assessor')),
                        Forms\Components\TextInput::make('notification_days_before')
                            ->label(__('railsky.labels.notification_days_before'))
                            ->numeric()
                            ->default(30),
                        Forms\Components\TextInput::make('min_score_threshold')
                            ->label(__('railsky.labels.min_score_threshold'))
                            ->numeric()
                            ->step(0.1)
                            ->default(0),
                        Forms\Components\TextInput::make('max_score_threshold')
                            ->label(__('railsky.labels.max_score_threshold'))
                            ->numeric()
                            ->step(0.1)
                            ->default(100),
                        Forms\Components\FileUpload::make('template_file')
                            ->label(__('railsky.labels.template_file'))
                            ->acceptedFileTypes(['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('display_name')
                    ->label(__('railsky.fields.name'))
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de'])
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('name', $direction)),
                Tables\Columns\TextColumn::make('code')
                    ->label(__('railsky.labels.code'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('frequency_months')
                    ->label(__('railsky.labels.frequency'))
                    ->suffix(' '.__('railsky.labels.months'))
                    ->sortable(),
                Tables\Columns\IconColumn::make('requires_external_assessor')
                    ->label(__('railsky.labels.external_assessor'))
                    ->boolean(),
                Tables\Columns\BooleanColumn::make('is_active')
                    ->label(__('railsky.fields.active')),
                Tables\Columns\TextColumn::make('employeeMonitorings_count')
                    ->label(__('railsky.labels.monitorings'))
                    ->counts('employeeMonitorings'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('railsky.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('is_active')
                    ->label(__('railsky.fields.status'))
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
