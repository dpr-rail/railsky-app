<?php

namespace App\Filament\Admin\Resources\ExamTypeResource\RelationManagers;

use App\Models\TrainingContentType;
use App\Models\TrainingLocation;
use App\Models\TrainingRoute;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class EligibilityCriteriaRelationManager extends RelationManager
{
    protected static string $relationship = 'eligibilityCriteria';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('exam_type_sequence_id')
                    ->relationship('examTypeSequence', 'name')
                    ->label('Specific Sequence')
                    ->helperText('Leave empty to apply to all sequences of this exam type'),

                Forms\Components\Select::make('criterion_type')
                    ->required()
                    ->options([
                        'training_content' => 'Training Content',
                        'training_route' => 'Training Route',
                        'training_location' => 'Training Location',
                        'previous_exam' => 'Previous Exam',
                    ])
                    ->label('Criterion Type')
                    ->live(),

                Forms\Components\Select::make('criterion_reference_id')
                    ->label('Select Item')
                    ->required()
                    ->options(function (Get $get) {
                        return match ($get('criterion_type')) {
                            'training_content' => TrainingContentType::active()->pluck('name', 'id'),
                            'training_route' => TrainingRoute::active()->pluck('name', 'id'),
                            'training_location' => TrainingLocation::active()->pluck('name', 'id'),
                            default => [],
                        };
                    })
                    ->visible(fn (Get $get) => in_array($get('criterion_type'), ['training_content', 'training_route', 'training_location']))
                    ->live(),

                Forms\Components\TextInput::make('minimum_completions')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->default(1)
                    ->label('Minimum Completions Required')
                    ->helperText(function (Get $get) {
                        if ($get('criterion_type') === 'training_content' && $get('criterion_reference_id')) {
                            $contentType = TrainingContentType::find($get('criterion_reference_id'));
                            if ($contentType) {
                                $unitLabels = [
                                    'hours' => 'Stunden',
                                    'shifts' => 'Schichten',
                                    'days' => 'Tage',
                                    'count' => 'Anzahl',
                                    'sessions' => 'Sitzungen',
                                    'kilometers' => 'Kilometer',
                                ];
                                $unit = $unitLabels[$contentType->measurement_unit] ?? $contentType->measurement_unit;

                                return "Einheit: {$unit}";
                            }
                        }

                        return null;
                    }),

                Forms\Components\Toggle::make('is_active')
                    ->default(true)
                    ->label('Active'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('criterion_type')
            ->columns([
                Tables\Columns\TextColumn::make('examTypeSequence.name')
                    ->label('Sequence')
                    ->default('All Sequences'),

                Tables\Columns\TextColumn::make('criterion_type')
                    ->badge()
                    ->label('Type'),

                Tables\Columns\TextColumn::make('criterion_reference_id')
                    ->label('Required Item')
                    ->formatStateUsing(function ($record) {
                        $reference = $record->getCriterionReference();

                        return $reference ? $reference->name : 'N/A';
                    }),

                Tables\Columns\TextColumn::make('minimum_completions')
                    ->label('Min. Completions')
                    ->sortable()
                    ->formatStateUsing(function ($state, $record) {
                        if ($record->criterion_type === 'training_content' && $record->criterion_reference_id) {
                            $contentType = TrainingContentType::find($record->criterion_reference_id);
                            if ($contentType) {
                                $unitLabels = [
                                    'hours' => 'Std.',
                                    'shifts' => 'Schichten',
                                    'days' => 'Tage',
                                    'count' => '×',
                                    'sessions' => 'Sitzungen',
                                    'kilometers' => 'km',
                                ];
                                $unit = $unitLabels[$contentType->measurement_unit] ?? $contentType->measurement_unit;

                                return "{$state} {$unit}";
                            }
                        }

                        return $state;
                    }),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('criterion_type')
                    ->options([
                        'training_content' => 'Training Content',
                        'training_route' => 'Training Route',
                        'training_location' => 'Training Location',
                        'previous_exam' => 'Previous Exam',
                    ]),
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
