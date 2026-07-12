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
                    ->label('Sequence Name')
                    ->helperText('e.g., "Sim Prüfung", "Erstversuch", "1. Wiederholung"'),

                Forms\Components\TextInput::make('name_de')
                    ->maxLength(255)
                    ->label('Sequence Name (German)'),

                Forms\Components\TextInput::make('code')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->regex('/^[A-Z0-9_]+$/')
                    ->helperText('Use uppercase letters, numbers, and underscores only')
                    ->label('Sequence Code'),

                Forms\Components\TextInput::make('sequence_order')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->default(1)
                    ->label('Order'),

                Forms\Components\Select::make('prerequisite_sequence_id')
                    ->relationship('prerequisiteSequence', 'name')
                    ->label('Prerequisite Sequence')
                    ->helperText('Candidate must complete this sequence before this one'),

                Forms\Components\Select::make('prerequisite_result')
                    ->options([
                        'any' => 'Any Result',
                        'passed' => 'Must Pass',
                        'failed' => 'Must Fail',
                    ])
                    ->default('any')
                    ->label('Required Prerequisite Result')
                    ->visible(fn (Get $get) => $get('prerequisite_sequence_id')),

                Forms\Components\Toggle::make('is_active')
                    ->default(true)
                    ->label('Active'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('sequence_order')
                    ->label('Order')
                    ->sortable(),

                Tables\Columns\TextColumn::make('display_name')
                    ->label('Name')
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de'])
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('name', $direction)),

                Tables\Columns\TextColumn::make('code')
                    ->searchable()
                    ->badge(),

                Tables\Columns\TextColumn::make('prerequisiteSequence.name')
                    ->label('Prerequisite')
                    ->default('None'),

                Tables\Columns\TextColumn::make('prerequisite_result')
                    ->badge()
                    ->visible(fn ($record) => $record?->prerequisite_sequence_id !== null),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),
            ])
            ->defaultSort('sequence_order')
            ->filters([
                //
            ])
            ->headerActions([
                Actions\CreateAction::make(),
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
