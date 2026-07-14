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
                    ->label(__('railsky.training.labels.specific_sequence'))
                    ->helperText(t('railsky.training.help.specific_sequence_help')),

                Forms\Components\Select::make('criterion_type')
                    ->required()
                    ->options([
                        'training_content' => __('railsky.training.options.criterion_type.training_content'),
                        'training_route' => __('railsky.training.options.criterion_type.training_route'),
                        'training_location' => __('railsky.training.options.criterion_type.training_location'),
                        'previous_exam' => __('railsky.training.options.criterion_type.previous_exam'),
                    ])
                    ->label(__('railsky.training.labels.criterion_type'))
                    ->live(),

                Forms\Components\Select::make('criterion_reference_id')
                    ->label(__('railsky.training.labels.select_item'))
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
                    ->label(__('railsky.training.labels.minimum_completions'))
                    ->helperText(function (Get $get) {
                        if ($get('criterion_type') === 'training_content' && $get('criterion_reference_id')) {
                            $contentType = TrainingContentType::find($get('criterion_reference_id'));
                            if ($contentType) {
                                $unit = __('railsky.training.options.measurement_unit.'.$contentType->measurement_unit) ?: $contentType->measurement_unit;

                                return __('railsky.training.help.unit_label', ['unit' => $unit]);
                            }
                        }

                        return null;
                    }),

                Forms\Components\Toggle::make('is_active')
                    ->default(true)
                    ->label(__('railsky.labels.active')),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('criterion_type')
            ->columns([
                Tables\Columns\TextColumn::make('examTypeSequence.name')
                    ->label(__('railsky.training.labels.sequence'))
                    ->default(__('railsky.training.labels.all_sequences')),

                Tables\Columns\TextColumn::make('criterion_type')
                    ->badge()
                    ->label(__('railsky.labels.type')),

                Tables\Columns\TextColumn::make('criterion_reference_id')
                    ->label(__('railsky.training.labels.required_item'))
                    ->formatStateUsing(function ($record) {
                        $reference = $record->getCriterionReference();

                        return $reference ? $reference->name : 'N/A';
                    }),

                Tables\Columns\TextColumn::make('minimum_completions')
                    ->label(__('railsky.training.labels.min_completions'))
                    ->sortable()
                    ->formatStateUsing(function ($state, $record) {
                        if ($record->criterion_type === 'training_content' && $record->criterion_reference_id) {
                            $contentType = TrainingContentType::find($record->criterion_reference_id);
                            if ($contentType) {
                                $unit = __('railsky.training.options.measurement_unit_short.'.$contentType->measurement_unit) ?: $contentType->measurement_unit;

                                return "{$state} {$unit}";
                            }
                        }

                        return $state;
                    }),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label(__('railsky.labels.active')),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('criterion_type')
                    ->options([
                        'training_content' => __('railsky.training.options.criterion_type.training_content'),
                        'training_route' => __('railsky.training.options.criterion_type.training_route'),
                        'training_location' => __('railsky.training.options.criterion_type.training_location'),
                        'previous_exam' => __('railsky.training.options.criterion_type.previous_exam'),
                    ]),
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
