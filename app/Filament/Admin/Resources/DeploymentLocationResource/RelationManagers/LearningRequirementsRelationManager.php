<?php

namespace App\Filament\Admin\Resources\DeploymentLocationResource\RelationManagers;

use App\Models\LearningUnitType;
use App\Models\ProfessionalExperienceType;
use App\Models\TrainingLocation;
use App\Models\TrainingRoute;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class LearningRequirementsRelationManager extends RelationManager
{
    protected static string $relationship = 'learningRequirements';

    protected static ?string $title = 'Lerneinheiten-Anforderungen';

    protected static ?string $recordTitleAttribute = 'id';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Anforderung')
                    ->schema([
                        Forms\Components\Radio::make('requirement_type')
                            ->label('Art der Anforderung')
                            ->options([
                                'route' => 'Streckenkenntnis',
                                'location' => 'Ortskenntnis',
                            ])
                            ->default('route')
                            ->live()
                            ->required()
                            ->columnSpanFull(),

                        Forms\Components\Select::make('training_route_id')
                            ->label('Strecke')
                            ->options(TrainingRoute::where('is_active', true)->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required(fn (Get $get) => $get('requirement_type') === 'route')
                            ->visible(fn (Get $get) => $get('requirement_type') === 'route')
                            ->helperText('Wählen Sie die Strecke'),

                        Forms\Components\Select::make('training_location_id')
                            ->label('Ort')
                            ->options(TrainingLocation::where('is_active', true)->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required(fn (Get $get) => $get('requirement_type') === 'location')
                            ->visible(fn (Get $get) => $get('requirement_type') === 'location')
                            ->helperText('Wählen Sie den Ort'),

                        Forms\Components\Select::make('learning_unit_type_id')
                            ->label('Lerneinheitstyp')
                            ->options(LearningUnitType::where('is_active', true)->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->helperText('Art der Lerneinheit (z.B. Selbstfahren, Video, Bei Dunkelheit)'),

                        Forms\Components\Select::make('professional_experience_type_id')
                            ->label('Berufserfahrungstyp')
                            ->options(ProfessionalExperienceType::pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->helperText('Die Anforderungen gelten für Mitarbeiter mit diesem Berufserfahrungstyp'),

                        Forms\Components\TextInput::make('required_repetitions')
                            ->label('Erforderliche Wiederholungen')
                            ->numeric()
                            ->minValue(1)
                            ->default(1)
                            ->required()
                            ->helperText('Wie oft muss diese Lerneinheit absolviert werden?'),

                        Forms\Components\Toggle::make('applies_to_return_trip')
                            ->label('Gilt auch für Rückfahrt')
                            ->default(false)
                            ->visible(fn (Get $get) => $get('requirement_type') === 'route')
                            ->helperText('Aktivieren, wenn die Anforderung auch für die Rückfahrt gilt'),

                        Forms\Components\Textarea::make('notes')
                            ->label('Notizen')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('type')
                    ->label('Typ')
                    ->getStateUsing(fn ($record) => $record->training_route_id ? 'Strecke' : 'Ort')
                    ->badge()
                    ->color(fn ($state) => $state === 'Strecke' ? 'info' : 'success'),

                Tables\Columns\TextColumn::make('trainingRoute.name')
                    ->label('Strecke')
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('trainingLocation.name')
                    ->label('Ort')
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('learningUnitType.name')
                    ->label('Lerneinheitstyp')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('professionalExperienceType.name')
                    ->label('Berufserfahrung')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('required_repetitions')
                    ->label('Wiederholungen')
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),

                Tables\Columns\IconColumn::make('applies_to_return_trip')
                    ->label('Rückfahrt')
                    ->boolean()
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('notes')
                    ->label('Notizen')
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Erstellt')
                    ->dateTime('d.m.Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Typ')
                    ->options([
                        'route' => 'Streckenkenntnis',
                        'location' => 'Ortskenntnis',
                    ])
                    ->query(function ($query, array $data) {
                        if ($data['value'] === 'route') {
                            return $query->whereNotNull('training_route_id');
                        } elseif ($data['value'] === 'location') {
                            return $query->whereNotNull('training_location_id');
                        }
                    }),

                Tables\Filters\SelectFilter::make('learning_unit_type_id')
                    ->label('Lerneinheitstyp')
                    ->relationship('learningUnitType', 'name')
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('professional_experience_type_id')
                    ->label('Berufserfahrung')
                    ->relationship('professionalExperienceType', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->label('Lerneinheit hinzufügen')
                    ->mutateFormDataUsing(function (array $data): array {
                        if (($data['requirement_type'] ?? 'route') === 'route') {
                            $data['training_location_id'] = null;
                        } else {
                            $data['training_route_id'] = null;
                            $data['applies_to_return_trip'] = false;
                        }
                        unset($data['requirement_type']);

                        return $data;
                    }),
            ])
            ->actions([
                Actions\EditAction::make()
                    ->mutateRecordDataUsing(function (array $data): array {
                        $data['requirement_type'] = ! empty($data['training_route_id']) ? 'route' : 'location';

                        return $data;
                    })
                    ->mutateFormDataUsing(function (array $data): array {
                        if (($data['requirement_type'] ?? 'route') === 'route') {
                            $data['training_location_id'] = null;
                        } else {
                            $data['training_route_id'] = null;
                            $data['applies_to_return_trip'] = false;
                        }
                        unset($data['requirement_type']);

                        return $data;
                    }),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Keine Lerneinheiten-Anforderungen')
            ->emptyStateDescription('Fügen Sie Lerneinheitstypen mit Wiederholungsanforderungen für diese Einsatzstelle hinzu.')
            ->emptyStateActions([
                Actions\CreateAction::make()
                    ->label('Lerneinheit hinzufügen')
                    ->mutateFormDataUsing(function (array $data): array {
                        if (($data['requirement_type'] ?? 'route') === 'route') {
                            $data['training_location_id'] = null;
                        } else {
                            $data['training_route_id'] = null;
                            $data['applies_to_return_trip'] = false;
                        }
                        unset($data['requirement_type']);

                        return $data;
                    }),
            ])
            ->defaultSort('learningUnitType.name');
    }
}
