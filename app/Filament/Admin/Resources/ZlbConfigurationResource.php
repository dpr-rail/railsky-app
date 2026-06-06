<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ZlbConfigurationResource\Pages;
use App\Filament\Admin\Resources\ZlbConfigurationResource\RelationManagers;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfLine;
use App\Models\ZlbConfiguration;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Zugleitbetrieb Configuration Resource.
 * Admin setup for Zugleitstrecken (train control sections).
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbConfigurationResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = ZlbConfiguration::class;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_train_control';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 50;

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return 'heroicon-o-map';
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.zlb.resources.configuration.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.zlb.resources.configuration.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.zlb.resources.configuration.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.zlb');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('railsky.zlb.sections.configuration'))
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label(__('railsky.labels.name'))
                        ->required()
                        ->maxLength(255),

                    Forms\Components\Select::make('inf_line_id')
                        ->label(__('railsky.zlb.labels.line'))
                        ->options(InfLine::active()->pluck('name', 'id'))
                        ->searchable()
                        ->nullable(),

                    Forms\Components\TextInput::make('zugleiter_standort')
                        ->label(__('railsky.zlb.labels.zugleiter_standort'))
                        ->maxLength(255)
                        ->nullable(),

                    Forms\Components\Toggle::make('is_active')
                        ->label(__('railsky.labels.active'))
                        ->default(true),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('railsky.labels.name'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('infLine.name')
                    ->label(__('railsky.zlb.labels.line'))
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('zugleiter_standort')
                    ->label(__('railsky.zlb.labels.zugleiter_standort'))
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('stationConfigs_count')
                    ->label(__('railsky.zlb.labels.stations_count'))
                    ->counts('stationConfigs')
                    ->badge(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('railsky.labels.active'))
                    ->boolean(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label(__('railsky.labels.updated_at'))
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('railsky.labels.active')),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\StationConfigsRelationManager::class,
            RelationManagers\StationLocationMessagesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListZlbConfigurations::route('/'),
            'create' => Pages\CreateZlbConfiguration::route('/create'),
            'view' => Pages\ViewZlbConfiguration::route('/{record}'),
            'edit' => Pages\EditZlbConfiguration::route('/{record}/edit'),
        ];
    }
}
