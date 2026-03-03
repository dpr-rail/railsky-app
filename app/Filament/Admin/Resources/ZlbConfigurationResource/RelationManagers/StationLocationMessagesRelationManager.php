<?php

namespace App\Filament\Admin\Resources\ZlbConfigurationResource\RelationManagers;

use App\Models\ZlbStationConfig;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Manages predefined free-text messages per Zuglaufstelle for section f) of ZLB-Befehl.
 * Tenant admin configures these; user selects one to pre-fill the Freitext field.
 */
class StationLocationMessagesRelationManager extends RelationManager
{
    protected static string $relationship = 'stationLocationMessages';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('railsky.zlb.relations.station_location_messages');
    }

    public function form(Schema $schema): Schema
    {
        /** @var \App\Models\ZlbConfiguration $configuration */
        $configuration = $this->ownerRecord;

        return $schema->components([
            Section::make(__('railsky.zlb.sections.station_location_message'))
                ->schema([
                    Forms\Components\Select::make('zlb_station_config_id')
                        ->label(__('railsky.zlb.labels.zuglaufstelle'))
                        ->options(
                            ZlbStationConfig::query()
                                ->where('zlb_configuration_id', $configuration->id)
                                ->with('infElement')
                                ->orderBy('sort_order')
                                ->get()
                                ->mapWithKeys(fn ($sc) => [$sc->id => $sc->stationName])
                        )
                        ->required()
                        ->searchable(),

                    Forms\Components\Textarea::make('message_text')
                        ->label(__('railsky.zlb.labels.message_text'))
                        ->required()
                        ->rows(3)
                        ->maxLength(500)
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('sort_order')
                        ->label(__('railsky.zlb.labels.sort_order'))
                        ->numeric()
                        ->default(0)
                        ->required(),

                    Forms\Components\Toggle::make('is_active')
                        ->label(__('railsky.zlb.labels.is_active'))
                        ->default(true),
                ])->columns(2),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('stationConfig.infElement.name')
                    ->label(__('railsky.zlb.labels.zuglaufstelle'))
                    ->placeholder('—')
                    ->sortable(),

                Tables\Columns\TextColumn::make('message_text')
                    ->label(__('railsky.zlb.labels.message_text'))
                    ->limit(80)
                    ->tooltip(fn ($record) => $record->message_text),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label(__('railsky.zlb.labels.sort_order'))
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('railsky.zlb.labels.is_active'))
                    ->boolean(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['tenant_id'] = tenancy()->tenant->id;

                        return $data;
                    }),
            ])
            ->actions([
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
