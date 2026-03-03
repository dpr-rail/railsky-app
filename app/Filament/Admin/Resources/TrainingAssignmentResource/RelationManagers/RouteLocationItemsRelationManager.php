<?php

namespace App\Filament\Admin\Resources\TrainingAssignmentResource\RelationManagers;

use Filament\Actions;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class RouteLocationItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'routeLocationItems';

    protected static ?string $title = 'Route & Location Learning Items';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('deployment_location_id')
                    ->relationship('deploymentLocation', 'name')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->label('Deployment Location'),

                Forms\Components\Select::make('training_route_id')
                    ->relationship('trainingRoute', 'name')
                    ->searchable()
                    ->preload()
                    ->reactive()
                    ->label('Training Route')
                    ->helperText('Leave empty if this is for a location only'),

                Forms\Components\Select::make('training_route_section_id')
                    ->relationship('trainingRouteSection', 'name')
                    ->searchable()
                    ->preload()
                    ->visible(fn (Get $get) => filled($get('training_route_id')))
                    ->label('Route Section')
                    ->helperText('Optional - specify section if needed'),

                Forms\Components\Select::make('training_location_id')
                    ->relationship('trainingLocation', 'name')
                    ->searchable()
                    ->preload()
                    ->label('Training Location')
                    ->helperText('Leave empty if this is for a route only'),

                Forms\Components\Select::make('learning_unit_type_id')
                    ->relationship('learningUnitType', 'name')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->label('Learning Unit Type')
                    ->helperText('E.g., Self-driving, Video watching, Night driving'),

                Forms\Components\TextInput::make('required_repetitions')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->default(1)
                    ->label('Required Repetitions'),

                Forms\Components\TextInput::make('completed_repetitions')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->label('Completed Repetitions')
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Updated automatically when learning records are confirmed'),

                Forms\Components\Toggle::make('applies_to_return_trip')
                    ->label('Applies to Return Trip')
                    ->default(false)
                    ->helperText('For routes: does this requirement apply to the return direction?'),

                Forms\Components\Textarea::make('modification_reason')
                    ->rows(2)
                    ->columnSpanFull()
                    ->label('Modification Reason')
                    ->helperText('Required when reducing requirements'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('deploymentLocation.name')
                    ->label('Deployment Location')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('route_or_location')
                    ->label('Route/Location')
                    ->getStateUsing(function ($record) {
                        if ($record->trainingRoute) {
                            $name = $record->trainingRoute->name;
                            if ($record->trainingRouteSection) {
                                $name .= ' → '.$record->trainingRouteSection->name;
                            }

                            return $name;
                        }

                        return $record->trainingLocation?->name ?? '-';
                    })
                    ->searchable(['trainingRoute.name', 'trainingLocation.name'])
                    ->wrap(),

                Tables\Columns\TextColumn::make('learningUnitType.name')
                    ->label('Learning Unit')
                    ->badge()
                    ->searchable(),

                Tables\Columns\IconColumn::make('applies_to_return_trip')
                    ->label('Return')
                    ->boolean()
                    ->trueIcon('heroicon-o-arrow-uturn-left')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('info')
                    ->falseColor('gray')
                    ->tooltip(fn ($record) => $record->applies_to_return_trip ? 'Applies to return trip' : 'One direction only'),

                Tables\Columns\TextColumn::make('required_repetitions')
                    ->label('Required')
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('completed_repetitions')
                    ->label('Completed')
                    ->sortable()
                    ->alignCenter()
                    ->color(fn ($record) => $record->isCompleted() ? 'success' : 'warning'),

                Tables\Columns\TextColumn::make('progress')
                    ->label('Progress')
                    ->getStateUsing(fn ($record) => $record->completionPercentage().'%')
                    ->badge()
                    ->color(fn ($record) => $record->isCompleted() ? 'success' : 'warning'),

                Tables\Columns\IconColumn::make('is_completed')
                    ->label('Completed')
                    ->boolean()
                    ->getStateUsing(fn ($record) => $record->isCompleted())
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_completed')
                    ->label('Completed')
                    ->queries(
                        true: fn ($query) => $query->whereColumn('completed_repetitions', '>=', 'required_repetitions'),
                        false: fn ($query) => $query->whereColumn('completed_repetitions', '<', 'required_repetitions'),
                    ),

                Tables\Filters\SelectFilter::make('deployment_location_id')
                    ->relationship('deploymentLocation', 'name')
                    ->searchable()
                    ->label('Deployment Location'),

                Tables\Filters\SelectFilter::make('learning_unit_type_id')
                    ->relationship('learningUnitType', 'name')
                    ->searchable()
                    ->label('Learning Unit Type'),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->label('Add Route/Location Item')
                    ->modalHeading('Add Route/Location Learning Item'),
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
