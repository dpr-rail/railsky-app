<?php

namespace App\Filament\Admin\Resources\TrainingContentTypeResource\RelationManagers;

use App\Models\TrainingFeedbackForm;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class FeedbackFormsRelationManager extends RelationManager
{
    protected static string $relationship = 'feedbackForms';

    protected static ?string $title = 'Feedback Forms';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('training_feedback_form_id')
                    ->relationship('trainingFeedbackForm', 'name')
                    ->required()
                    ->label('Feedback Form')
                    ->searchable()
                    ->preload(),

                Section::make('Completion Requirements')
                    ->schema([
                        Forms\Components\Toggle::make('trainee_must_complete')
                            ->label('Trainee Must Complete')
                            ->default(false)
                            ->helperText('Must the trainee provide feedback?'),

                        Forms\Components\Toggle::make('trainer_must_complete')
                            ->label('Trainer Must Complete')
                            ->default(false)
                            ->helperText('Must the trainer provide feedback?'),
                    ])->columns(2),

                Section::make('Visibility Settings')
                    ->schema([
                        Forms\Components\Toggle::make('trainee_can_see_trainer_feedback')
                            ->label('Trainee Can See Trainer Feedback')
                            ->default(false),

                        Forms\Components\Toggle::make('trainer_can_see_trainee_feedback')
                            ->label('Trainer Can See Trainee Feedback')
                            ->default(true),

                        Forms\Components\Toggle::make('trainer_must_confirm_trainee_feedback')
                            ->label('Trainer Must Confirm Trainee Feedback')
                            ->default(false)
                            ->helperText('Does the trainer need to confirm/approve trainee feedback?'),
                    ])->columns(2),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modifyQueryUsing(fn ($query) => $query->select([
                'training_feedback_forms.id',
                'training_feedback_forms.name',
                'training_feedback_forms.form_type',
                'training_feedback_forms.description',
                'training_feedback_forms.is_active',
                'training_feedback_forms.created_at',
                'training_feedback_forms.updated_at',
                'training_feedback_forms.deleted_at',
            ]))
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Form Name')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('form_type')
                    ->badge()
                    ->label('Type'),

                Tables\Columns\IconColumn::make('pivot.trainee_must_complete')
                    ->label('Trainee')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->tooltip(fn ($record) => $record->pivot->trainee_must_complete ? 'Trainee must complete' : 'Optional for trainee'),

                Tables\Columns\IconColumn::make('pivot.trainer_must_complete')
                    ->label('Trainer')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->tooltip(fn ($record) => $record->pivot->trainer_must_complete ? 'Trainer must complete' : 'Optional for trainer'),

                Tables\Columns\IconColumn::make('pivot.trainee_can_see_trainer_feedback')
                    ->label('Trainee Sees Trainer')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\IconColumn::make('pivot.trainer_must_confirm_trainee_feedback')
                    ->label('Trainer Confirms')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Attached At'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Actions\AttachAction::make()
                    ->recordSelectOptionsQuery(fn ($query) => $query->select(['id', 'name', 'form_type', 'is_active']))
                    ->form(fn (Actions\AttachAction $action): array => [
                        $action->getRecordSelect()
                            ->options(fn () => TrainingFeedbackForm::query()
                                ->whereNull('deleted_at')
                                ->pluck('name', 'id')
                            )
                            ->searchable(),

                        Section::make('Completion Requirements')
                            ->schema([
                                Forms\Components\Toggle::make('trainee_must_complete')
                                    ->label('Trainee Must Complete')
                                    ->default(false),

                                Forms\Components\Toggle::make('trainer_must_complete')
                                    ->label('Trainer Must Complete')
                                    ->default(false),
                            ])->columns(2),

                        Section::make('Visibility Settings')
                            ->schema([
                                Forms\Components\Toggle::make('trainee_can_see_trainer_feedback')
                                    ->label('Trainee Can See Trainer Feedback')
                                    ->default(false),

                                Forms\Components\Toggle::make('trainer_can_see_trainee_feedback')
                                    ->label('Trainer Can See Trainee Feedback')
                                    ->default(true),

                                Forms\Components\Toggle::make('trainer_must_confirm_trainee_feedback')
                                    ->label('Trainer Must Confirm Trainee Feedback')
                                    ->default(false),
                            ])->columns(2),
                    ]),
            ])
            ->recordActions([
                Actions\EditAction::make()
                    ->form(fn (Actions\EditAction $action): array => [
                        Section::make('Completion Requirements')
                            ->schema([
                                Forms\Components\Toggle::make('trainee_must_complete')
                                    ->label('Trainee Must Complete')
                                    ->default(false),

                                Forms\Components\Toggle::make('trainer_must_complete')
                                    ->label('Trainer Must Complete')
                                    ->default(false),
                            ])->columns(2),

                        Section::make('Visibility Settings')
                            ->schema([
                                Forms\Components\Toggle::make('trainee_can_see_trainer_feedback')
                                    ->label('Trainee Can See Trainer Feedback')
                                    ->default(false),

                                Forms\Components\Toggle::make('trainer_can_see_trainee_feedback')
                                    ->label('Trainer Can See Trainee Feedback')
                                    ->default(true),

                                Forms\Components\Toggle::make('trainer_must_confirm_trainee_feedback')
                                    ->label('Trainer Must Confirm Trainee Feedback')
                                    ->default(false),
                            ])->columns(2),
                    ]),
                Actions\DetachAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DetachBulkAction::make(),
                ]),
            ]);
    }
}
