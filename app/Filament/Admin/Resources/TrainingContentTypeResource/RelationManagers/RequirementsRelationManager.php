<?php

namespace App\Filament\Admin\Resources\TrainingContentTypeResource\RelationManagers;

use Filament\Actions;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class RequirementsRelationManager extends RelationManager
{
    protected static string $relationship = 'requirements';

    protected static ?string $title = 'Requirements by Experience Type';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('professional_experience_type_id')
                    ->relationship('professionalExperienceType', 'name')
                    ->required()
                    ->label('Professional Experience Type')
                    ->searchable()
                    ->preload(),

                Forms\Components\TextInput::make('required_repetitions')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->default(1)
                    ->label('Required Repetitions')
                    ->helperText('How many times must this content be completed for this experience type?'),

                Forms\Components\Textarea::make('notes')
                    ->rows(2)
                    ->columnSpanFull()
                    ->label('Notes'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('professionalExperienceType.name')
            ->columns([
                Tables\Columns\TextColumn::make('professionalExperienceType.name')
                    ->label('Experience Type')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('required_repetitions')
                    ->label('Required Repetitions')
                    ->sortable()
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('notes')
                    ->limit(50)
                    ->label('Notes'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Created At'),
            ])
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
