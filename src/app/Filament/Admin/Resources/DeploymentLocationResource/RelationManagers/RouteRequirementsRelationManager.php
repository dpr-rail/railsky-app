<?php

namespace App\Filament\Admin\Resources\DeploymentLocationResource\RelationManagers;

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

class RouteRequirementsRelationManager extends RelationManager
{
    protected static string $relationship = 'routeRequirements';

    protected static ?string $title = 'Strecken- und Ortskenntnis';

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
                            ->helperText('Wählen Sie die Strecke, die für diese Einsatzstelle erforderlich ist'),

                        Forms\Components\Select::make('training_location_id')
                            ->label('Ort')
                            ->options(TrainingLocation::where('is_active', true)->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required(fn (Get $get) => $get('requirement_type') === 'location')
                            ->visible(fn (Get $get) => $get('requirement_type') === 'location')
                            ->helperText('Wählen Sie den Ort, der für diese Einsatzstelle erforderlich ist'),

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
                            ->helperText('Wie oft muss die Strecke/der Ort gelernt werden?'),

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

                Tables\Filters\SelectFilter::make('professional_experience_type_id')
                    ->label('Berufserfahrung')
                    ->relationship('professionalExperienceType', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->label('Anforderung hinzufügen')
                    ->mutateFormDataUsing(function (array $data): array {
                        // Clear the non-selected field based on requirement_type
                        if (($data['requirement_type'] ?? 'route') === 'route') {
                            $data['training_location_id'] = null;
                        } else {
                            $data['training_route_id'] = null;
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
            ->emptyStateHeading('Keine Anforderungen')
            ->emptyStateDescription('Fügen Sie Strecken- und Ortskenntnis-Anforderungen für diese Einsatzstelle hinzu.')
            ->emptyStateActions([
                Actions\CreateAction::make()
                    ->label('Anforderung hinzufügen')
                    ->mutateFormDataUsing(function (array $data): array {
                        if (($data['requirement_type'] ?? 'route') === 'route') {
                            $data['training_location_id'] = null;
                        } else {
                            $data['training_route_id'] = null;
                        }
                        unset($data['requirement_type']);

                        return $data;
                    }),
            ]);
    }
}
