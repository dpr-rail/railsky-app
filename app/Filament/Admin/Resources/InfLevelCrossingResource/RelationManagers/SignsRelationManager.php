<?php

namespace App\Filament\Admin\Resources\InfLevelCrossingResource\RelationManagers;

use App\Models\InfLevelCrossingSign;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SignsRelationManager extends RelationManager
{
    protected static string $relationship = 'signs';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('railsky.infrastructure.level_crossing.tabs.signs');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('sign_type')
                ->label(__('railsky.infrastructure.level_crossing.fields.sign_type'))
                ->options(InfLevelCrossingSign::typeOptions())
                ->required()
                ->live(),

            TextInput::make('count_rdb')
                ->label(__('railsky.infrastructure.level_crossing.fields.count_rdb'))
                ->numeric()
                ->default(0)
                ->suffix(__('railsky.infrastructure.level_crossing.labels.pieces')),

            TextInput::make('count_ldb')
                ->label(__('railsky.infrastructure.level_crossing.fields.count_ldb'))
                ->numeric()
                ->default(0)
                ->suffix(__('railsky.infrastructure.level_crossing.labels.pieces')),

            TextInput::make('speed_kmh')
                ->label(__('railsky.infrastructure.level_crossing.fields.speed_kmh'))
                ->numeric()
                ->suffix('km/h')
                ->visible(fn ($get) => $get('sign_type') === 'bild_274')
                ->helperText(t('railsky.infrastructure.level_crossing.help.speed_kmh_bild274')),

            TextInput::make('description')
                ->label(__('railsky.infrastructure.level_crossing.fields.description'))
                ->maxLength(255),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sign_type')
                    ->label(__('railsky.infrastructure.level_crossing.fields.sign_type'))
                    ->formatStateUsing(fn ($state) => InfLevelCrossingSign::typeOptions()[$state] ?? $state),

                TextColumn::make('count_rdb')
                    ->label(__('railsky.infrastructure.level_crossing.labels.rdb_abbr'))
                    ->alignCenter(),

                TextColumn::make('count_ldb')
                    ->label(__('railsky.infrastructure.level_crossing.labels.ldb_abbr'))
                    ->alignCenter(),

                TextColumn::make('speed_kmh')
                    ->label(__('railsky.infrastructure.level_crossing.labels.speed_abbr'))
                    ->suffix(' km/h')
                    ->placeholder('–'),

                TextColumn::make('description')
                    ->label(__('railsky.infrastructure.level_crossing.fields.description'))
                    ->toggleable(),
            ])
            ->recordActions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->headerActions([
                Actions\CreateAction::make(),
            ]);
    }
}
