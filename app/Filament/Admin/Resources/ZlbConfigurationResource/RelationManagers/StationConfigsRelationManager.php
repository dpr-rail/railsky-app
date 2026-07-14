<?php

namespace App\Filament\Admin\Resources\ZlbConfigurationResource\RelationManagers;

use App\Models\InfElement;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Manages Zuglaufstellen (station configs) for a Zugleitstrecke.
 */
class StationConfigsRelationManager extends RelationManager
{
    protected static string $relationship = 'stationConfigs';

    protected static ?string $recordTitleAttribute = 'station_name';

    protected static bool $isLazy = false;

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('railsky.zlb.relations.station_configs');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('railsky.zlb.sections.station_config'))
                ->schema([
                    Forms\Components\Select::make('inf_element_id')
                        ->label(__('railsky.zlb.labels.betriebsstelle'))
                        ->options(
                            InfElement::query()
                                ->whereNotNull('name')
                                ->where('name', '!=', '')
                                ->orderBy('name')
                                ->pluck('name', 'id')
                        )
                        ->searchable()
                        ->nullable(),

                    Forms\Components\TextInput::make('sort_order')
                        ->label(__('railsky.zlb.labels.sort_order'))
                        ->numeric()
                        ->default(0)
                        ->required(),

                    Forms\Components\Toggle::make('is_staffed')
                        ->label(__('railsky.zlb.labels.is_staffed'))
                        ->helperText(t('railsky.zlb.hints.is_staffed'))
                        ->default(true),

                    Forms\Components\Select::make('section_operation_mode_to_next')
                        ->label(__('railsky.zlb.labels.section_operation_mode'))
                        ->options([
                            'zlb' => __('railsky.zlb.operation_modes.zlb'),
                            'zmb' => __('railsky.zlb.operation_modes.zmb'),
                        ])
                        ->default('zlb')
                        ->required(),

                    Forms\Components\Toggle::make('has_ril408_interface')
                        ->label(__('railsky.zlb.labels.has_ril408_interface'))
                        ->helperText(t('railsky.zlb.hints.has_ril408_interface')),

                    Forms\Components\Toggle::make('is_start_station')
                        ->label(__('railsky.zlb.labels.is_start_station')),

                    Forms\Components\Toggle::make('is_end_station')
                        ->label(__('railsky.zlb.labels.is_end_station')),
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
                    ->label(__('railsky.zlb.labels.betriebsstelle'))
                    ->placeholder('—'),

                Tables\Columns\IconColumn::make('is_staffed')
                    ->label(__('railsky.zlb.labels.is_staffed'))
                    ->boolean(),

                Tables\Columns\TextColumn::make('section_operation_mode_to_next')
                    ->label(__('railsky.zlb.labels.section_operation_mode'))
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'zlb' => 'success',
                        'zmb' => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\IconColumn::make('has_ril408_interface')
                    ->label(__('railsky.zlb.labels.has_ril408_interface'))
                    ->boolean(),

                Tables\Columns\IconColumn::make('is_start_station')
                    ->label(__('railsky.zlb.labels.is_start_station'))
                    ->boolean(),

                Tables\Columns\IconColumn::make('is_end_station')
                    ->label(__('railsky.zlb.labels.is_end_station'))
                    ->boolean(),
            ])
            ->headerActions([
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
