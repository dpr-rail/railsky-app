<?php

namespace App\Filament\Admin\Resources\ZlbConfigurationResource\RelationManagers;

use App\Models\InfElement;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Manages Zuglaufstellen (station configs) for a Zugleitstrecke.
 */
class StationConfigsRelationManager extends RelationManager
{
    protected static string $relationship = 'stationConfigs';

    protected static ?string $recordTitleAttribute = 'station_name';

    protected static bool $isLazy = false;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('railsky.zlb.relations.station_configs');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('railsky.zlb.sections.station_config'))
                ->schema([
                    Forms\Components\Select::make('inf_element_id')
                        ->label(t('railsky.zlb.labels.betriebsstelle'))
                        ->options(fn () => InfElement::query()
                            ->where('line_id', $this->getOwnerRecord()->inf_line_id)
                            ->whereHas('elementType', fn ($query) => $query->where('code', 'operational_point'))
                            ->orderBy('km_from')
                            ->pluck('name', 'id'))
                        ->searchable()
                        ->nullable(),

                    Forms\Components\TextInput::make('sort_order')
                        ->label(t('railsky.zlb.labels.sort_order'))
                        ->numeric()
                        ->default(0)
                        ->required(),

                    Forms\Components\Toggle::make('is_staffed')
                        ->label(t('railsky.zlb.labels.is_staffed'))
                        ->helperText(t('railsky.zlb.hints.is_staffed'))
                        ->default(true),

                    Forms\Components\Select::make('section_operation_mode_to_next')
                        ->label(t('railsky.zlb.labels.section_operation_mode'))
                        ->options([
                            'zlb' => __('railsky.zlb.operation_modes.zlb'),
                            'zmb' => __('railsky.zlb.operation_modes.zmb'),
                        ])
                        ->default('zlb')
                        ->required(),

                    Forms\Components\Toggle::make('has_ril408_interface')
                        ->label(t('railsky.zlb.labels.has_ril408_interface'))
                        ->helperText(t('railsky.zlb.hints.has_ril408_interface')),

                    Forms\Components\Toggle::make('is_start_station')
                        ->label(t('railsky.zlb.labels.is_start_station')),

                    Forms\Components\Toggle::make('is_end_station')
                        ->label(t('railsky.zlb.labels.is_end_station')),
                ])->columns(2),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable(),

                Tables\Columns\TextColumn::make('infElement.name')
                    ->label(t('railsky.zlb.labels.betriebsstelle'))
                    ->placeholder('—'),

                Tables\Columns\IconColumn::make('is_staffed')
                    ->label(t('railsky.zlb.labels.is_staffed'))
                    ->boolean(),

                Tables\Columns\TextColumn::make('section_operation_mode_to_next')
                    ->label(t('railsky.zlb.labels.section_operation_mode'))
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'zlb' => 'success',
                        'zmb' => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\IconColumn::make('has_ril408_interface')
                    ->label(t('railsky.zlb.labels.has_ril408_interface'))
                    ->boolean(),

                Tables\Columns\IconColumn::make('is_start_station')
                    ->label(t('railsky.zlb.labels.is_start_station'))
                    ->boolean(),

                Tables\Columns\IconColumn::make('is_end_station')
                    ->label(t('railsky.zlb.labels.is_end_station'))
                    ->boolean(),
            ])
            ->headerActions([
                Actions\Action::make('import_from_line')
                    ->label(t('railsky.zlb.actions.import_from_line'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->disabled(fn () => blank($this->getOwnerRecord()->inf_line_id))
                    ->tooltip(fn () => blank($this->getOwnerRecord()->inf_line_id)
                        ? __('railsky.zlb.messages.import_from_line_no_line')
                        : null)
                    ->requiresConfirmation()
                    ->modalHeading(__('railsky.zlb.messages.import_from_line_heading'))
                    ->modalDescription(__('railsky.zlb.messages.import_from_line_description'))
                    ->action(function (): void {
                        $configuration = $this->getOwnerRecord();

                        $stations = InfElement::where('line_id', $configuration->inf_line_id)
                            ->whereNotNull('name')
                            ->whereHas('elementType', fn ($query) => $query->where('code', 'operational_point'))
                            ->orderBy('km_from')
                            ->get();

                        if ($stations->isEmpty()) {
                            Notification::make()
                                ->warning()
                                ->title(__('railsky.zlb.messages.import_from_line_no_stations'))
                                ->send();

                            return;
                        }

                        $configuration->stationConfigs()->delete();

                        $lastIndex = $stations->count() - 1;

                        foreach ($stations->values() as $index => $element) {
                            $configuration->stationConfigs()->create([
                                'inf_element_id' => $element->id,
                                'sort_order' => $index,
                                'is_staffed' => true,
                                'section_operation_mode_to_next' => 'zlb',
                                'is_start_station' => $index === 0,
                                'is_end_station' => $index === $lastIndex,
                            ]);
                        }

                        Notification::make()
                            ->success()
                            ->title(__('railsky.zlb.messages.import_from_line_success', ['count' => $stations->count()]))
                            ->send();
                    }),

                Actions\CreateAction::make(),
            ])
            ->recordActions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
