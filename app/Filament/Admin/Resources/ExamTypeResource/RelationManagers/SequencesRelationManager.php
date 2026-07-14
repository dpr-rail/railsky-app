<?php

namespace App\Filament\Admin\Resources\ExamTypeResource\RelationManagers;

use Filament\Actions;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class SequencesRelationManager extends RelationManager
{
    protected static string $relationship = 'sequences';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->label(__('railsky.training.labels.sequence_name'))
                    ->helperText(t('railsky.training.help.sequence_name_examples')),

                Forms\Components\TextInput::make('name_de')
                    ->maxLength(255)
                    ->label(__('railsky.training.labels.sequence_name_german')),

                Forms\Components\TextInput::make('code')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->regex('/^[A-Z0-9_]+$/')
                    ->helperText(t('railsky.training.help.uppercase_code_hint'))
                    ->label(__('railsky.training.labels.sequence_code')),

                Forms\Components\TextInput::make('sequence_order')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->default(1)
                    ->label(__('railsky.training.labels.order')),

                Forms\Components\Select::make('prerequisite_sequence_id')
                    ->relationship('prerequisiteSequence', 'name')
                    ->label(__('railsky.training.labels.prerequisite_sequence'))
                    ->helperText(t('railsky.training.help.prerequisite_sequence_help')),

                Forms\Components\Select::make('prerequisite_result')
                    ->options([
                        'any' => __('railsky.training.options.prerequisite_result.any'),
                        'passed' => __('railsky.training.options.prerequisite_result.passed'),
                        'failed' => __('railsky.training.options.prerequisite_result.failed'),
                    ])
                    ->default('any')
                    ->label(__('railsky.training.labels.required_prerequisite_result'))
                    ->visible(fn (Get $get) => $get('prerequisite_sequence_id')),

                Forms\Components\Toggle::make('is_active')
                    ->default(true)
                    ->label(__('railsky.labels.active')),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('sequence_order')
                    ->label(__('railsky.training.labels.order'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('display_name')
                    ->label(__('railsky.labels.name'))
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de'])
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('name', $direction)),

                Tables\Columns\TextColumn::make('code')
                    ->searchable()
                    ->badge(),

                Tables\Columns\TextColumn::make('prerequisiteSequence.name')
                    ->label(__('railsky.training.labels.prerequisite'))
                    ->default('None'),

                Tables\Columns\TextColumn::make('prerequisite_result')
                    ->badge()
                    ->visible(fn ($record) => $record?->prerequisite_sequence_id !== null),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label(__('railsky.labels.active')),
            ])
            ->defaultSort('sequence_order')
            ->filters([
                //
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
