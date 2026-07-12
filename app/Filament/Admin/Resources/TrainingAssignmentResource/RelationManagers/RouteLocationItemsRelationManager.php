<?php

namespace App\Filament\Admin\Resources\TrainingAssignmentResource\RelationManagers;

use App\Models\DeploymentLocationRouteRequirement;
use App\Models\LearningUnitType;
use App\Models\TrainingAssignmentRouteLocationItem;
use App\Models\TrainingLocation;
use App\Models\TrainingRoute;
use App\Models\TrainingRouteSection;
use App\Services\TrainingAssignmentService;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class RouteLocationItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'routeLocationItems';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('railsky.training.labels.route_location_items_title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('requirement_key')
                    ->label(__('railsky.training.labels.requirement_from_deployment_spec'))
                    ->options(fn () => $this->getRequirementSelectOptions())
                    ->required()
                    ->live()
                    ->helperText(fn () => empty($this->getMergedRequirements())
                        ? __('railsky.training.help.requirement_no_deployment_location')
                        : __('railsky.training.help.requirement_select_hint'))
                    ->afterStateUpdated(function (?string $state, Set $set) {
                        $req = $state && $state !== 'custom' ? ($this->getMergedRequirements()[$state] ?? null) : null;

                        $set('deployment_location_id', $req['deployment_location_id'] ?? null);
                        $set('training_route_id', $req['training_route_id'] ?? null);
                        $set('training_route_section_id', $req['training_route_section_id'] ?? null);
                        $set('training_location_id', $req['training_location_id'] ?? null);
                        $set('learning_unit_type_id', $req['learning_unit_type_id'] ?? null);
                        $set('required_repetitions', $req['required_repetitions'] ?? 1);
                        $set('applies_to_return_trip', $req['applies_to_return_trip'] ?? false);
                        $set('__baseline_repetitions', $req['required_repetitions'] ?? null);
                        $set('__baseline_return_trip', $req['applies_to_return_trip'] ?? null);
                    })
                    ->columnSpanFull(),

                Forms\Components\Placeholder::make('requirement_summary')
                    ->label(__('railsky.training.labels.selected'))
                    ->content(function (Get $get) {
                        if (blank($get('requirement_key')) || $get('requirement_key') === 'custom') {
                            return '–';
                        }

                        $routeName = $get('training_route_id') ? TrainingRoute::find($get('training_route_id'))?->name : null;
                        $sectionName = $get('training_route_section_id') ? TrainingRouteSection::find($get('training_route_section_id'))?->name : null;
                        $locationName = $get('training_location_id') ? TrainingLocation::find($get('training_location_id'))?->name : null;
                        $lutName = LearningUnitType::find($get('learning_unit_type_id'))?->name;

                        $label = $routeName
                            ? __('railsky.training.labels.route_prefix', ['name' => $routeName])
                            : __('railsky.training.labels.location_prefix', ['name' => $locationName]);

                        if ($sectionName) {
                            $label .= " ({$sectionName})";
                        }

                        return "{$label} — {$lutName}";
                    })
                    ->visible(fn (Get $get) => filled($get('requirement_key')) && $get('requirement_key') !== 'custom'),

                Forms\Components\Select::make('deployment_location_id')
                    ->relationship('deploymentLocation', 'name')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->label(__('railsky.labels.deployment_location'))
                    ->visible(fn (Get $get) => $get('requirement_key') === 'custom'),

                Forms\Components\Select::make('training_route_id')
                    ->relationship('trainingRoute', 'name')
                    ->searchable()
                    ->preload()
                    ->live()
                    ->label(__('railsky.training.labels.route'))
                    ->helperText(__('railsky.training.help.route_optional_if_location'))
                    ->visible(fn (Get $get) => $get('requirement_key') === 'custom'),

                Forms\Components\Select::make('training_route_section_id')
                    ->relationship('trainingRouteSection', 'name')
                    ->searchable()
                    ->preload()
                    ->visible(fn (Get $get) => $get('requirement_key') === 'custom' && filled($get('training_route_id')))
                    ->label(__('railsky.training.labels.route_section'))
                    ->helperText(__('railsky.training.help.optional')),

                Forms\Components\Select::make('training_location_id')
                    ->relationship('trainingLocation', 'name')
                    ->searchable()
                    ->preload()
                    ->label(__('railsky.labels.location'))
                    ->helperText(__('railsky.training.help.route_optional_if_location'))
                    ->visible(fn (Get $get) => $get('requirement_key') === 'custom'),

                Forms\Components\Select::make('learning_unit_type_id')
                    ->relationship('learningUnitType', 'name')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->label(__('railsky.training.labels.learning_unit_type'))
                    ->visible(fn (Get $get) => $get('requirement_key') === 'custom'),

                Forms\Components\TextInput::make('required_repetitions')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->default(1)
                    ->live()
                    ->label(__('railsky.training.labels.required_repetitions')),

                Forms\Components\TextInput::make('completed_repetitions_outbound')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->label(__('railsky.training.labels.completed_outbound'))
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText(__('railsky.training.help.completed_repetitions_auto')),

                Forms\Components\TextInput::make('completed_repetitions_return')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->label(__('railsky.training.labels.completed_return'))
                    ->disabled()
                    ->dehydrated(false)
                    ->visible(fn (Get $get) => (bool) $get('applies_to_return_trip'))
                    ->helperText(__('railsky.training.help.completed_repetitions_auto')),

                Forms\Components\Toggle::make('applies_to_return_trip')
                    ->label(__('railsky.training.labels.track_outbound_return_separately'))
                    ->default(false)
                    ->live()
                    ->visible(fn (Get $get) => filled($get('training_route_id')))
                    ->helperText(__('railsky.training.help.return_trip_toggle_long')),

                Forms\Components\Hidden::make('__baseline_repetitions'),
                Forms\Components\Hidden::make('__baseline_return_trip'),

                Forms\Components\Textarea::make('modification_reason')
                    ->label(__('railsky.training.labels.modification_reason'))
                    ->rows(2)
                    ->columnSpanFull()
                    ->required(fn (Get $get) => $this->deviatesFromBaseline($get))
                    ->helperText(__('railsky.training.help.modification_reason_deviation')),
            ]);
    }

    protected function deviatesFromBaseline(Get $get): bool
    {
        if (blank($get('requirement_key'))) {
            return false;
        }

        if ($get('requirement_key') === 'custom') {
            return true;
        }

        $baselineReps = $get('__baseline_repetitions');

        if (blank($baselineReps)) {
            return true;
        }

        return (int) ($get('required_repetitions') ?? 0) !== (int) $baselineReps
            || (bool) ($get('applies_to_return_trip') ?? false) !== (bool) $get('__baseline_return_trip');
    }

    /**
     * Merged deployment-location requirements for this assignment's employee, keyed the same way
     * as TrainingAssignmentService::getMergedRouteLocationRequirements(), based on the deployment
     * locations already represented among this assignment's items.
     */
    protected function getMergedRequirements(): array
    {
        $assignment = $this->getOwnerRecord();

        $deploymentLocationIds = $assignment->routeLocationItems()
            ->whereNotNull('deployment_location_id')
            ->distinct()
            ->pluck('deployment_location_id')
            ->all();

        if (empty($deploymentLocationIds)) {
            return [];
        }

        return app(TrainingAssignmentService::class)->getMergedRouteLocationRequirements(
            $assignment->professional_experience_type_id,
            $deploymentLocationIds
        );
    }

    protected function getRequirementSelectOptions(): array
    {
        $merged = $this->getMergedRequirements();

        $existingKeys = $this->getOwnerRecord()->routeLocationItems->map(
            fn ($item) => ($item->training_route_id ? 'route_'.$item->training_route_id : 'location_'.$item->training_location_id)
                .'_sec_'.($item->training_route_section_id ?? 'none')
                .'_'.$item->learning_unit_type_id
        )->all();

        $routeNames = TrainingRoute::whereIn('id', collect($merged)->pluck('training_route_id')->filter())->pluck('name', 'id');
        $locationNames = TrainingLocation::whereIn('id', collect($merged)->pluck('training_location_id')->filter())->pluck('name', 'id');
        $sectionNames = TrainingRouteSection::whereIn('id', collect($merged)->pluck('training_route_section_id')->filter())->pluck('name', 'id');
        $lutNames = LearningUnitType::whereIn('id', collect($merged)->pluck('learning_unit_type_id')->unique())->pluck('name', 'id');

        $options = ['custom' => __('railsky.training.labels.custom_free_entry')];

        foreach ($merged as $key => $req) {
            if (in_array($key, $existingKeys)) {
                continue;
            }

            $name = $req['training_route_id']
                ? __('railsky.training.labels.route_prefix', ['name' => $routeNames[$req['training_route_id']] ?? '?'])
                : __('railsky.training.labels.location_prefix', ['name' => $locationNames[$req['training_location_id']] ?? '?']);

            if ($req['training_route_section_id'] ?? null) {
                $name .= ' ('.($sectionNames[$req['training_route_section_id']] ?? '?').')';
            }

            $lutName = $lutNames[$req['learning_unit_type_id']] ?? '?';

            $options[$key] = "{$name} — {$lutName} ".__('railsky.training.labels.spec_repetitions', ['count' => $req['required_repetitions']]);
        }

        return $options;
    }

    protected function getBaselineForItem(TrainingAssignmentRouteLocationItem $item): ?array
    {
        if (! $item->deployment_location_id) {
            return null;
        }

        $routeReq = DeploymentLocationRouteRequirement::where('deployment_location_id', $item->deployment_location_id)
            ->where('professional_experience_type_id', $this->getOwnerRecord()->professional_experience_type_id)
            ->where($item->training_route_id ? 'training_route_id' : 'training_location_id', $item->training_route_id ?: $item->training_location_id)
            ->first();

        $learningReq = $routeReq?->learningRequirements()->where('learning_unit_type_id', $item->learning_unit_type_id)->first();

        if (! $learningReq) {
            return null;
        }

        return [
            'required_repetitions' => $learningReq->required_repetitions,
            'applies_to_return_trip' => $learningReq->applies_to_return_trip,
        ];
    }

    protected function buildItemPayload(array $data): array
    {
        return [
            'deployment_location_id' => $data['deployment_location_id'],
            'training_route_id' => $data['training_route_id'] ?? null,
            'training_route_section_id' => $data['training_route_section_id'] ?? null,
            'training_location_id' => $data['training_location_id'] ?? null,
            'learning_unit_type_id' => $data['learning_unit_type_id'],
            'required_repetitions' => $data['required_repetitions'],
            'applies_to_return_trip' => $data['applies_to_return_trip'] ?? false,
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('deploymentLocation.name')
                    ->label(__('railsky.labels.deployment_location'))
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('route_or_location')
                    ->label(__('railsky.training.labels.route_location'))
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
                    ->label(__('railsky.training.labels.learning_unit'))
                    ->badge()
                    ->searchable(),

                Tables\Columns\IconColumn::make('applies_to_return_trip')
                    ->label(__('railsky.training.labels.return'))
                    ->boolean()
                    ->trueIcon('heroicon-o-arrow-uturn-left')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('info')
                    ->falseColor('gray')
                    ->tooltip(fn ($record) => $record->applies_to_return_trip ? __('railsky.training.help.applies_to_return_trip') : __('railsky.training.help.one_direction_only')),

                Tables\Columns\TextColumn::make('required_repetitions')
                    ->label(__('railsky.training.labels.required'))
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('completed_repetitions_outbound')
                    ->label(__('railsky.training.labels.completed_outbound'))
                    ->sortable()
                    ->alignCenter()
                    ->color(fn ($record) => $record->completed_repetitions_outbound >= $record->required_repetitions ? 'success' : 'warning'),

                Tables\Columns\TextColumn::make('completed_repetitions_return')
                    ->label(__('railsky.training.labels.completed_return'))
                    ->sortable()
                    ->alignCenter()
                    ->formatStateUsing(fn ($record, $state) => $record->applies_to_return_trip ? $state : '–')
                    ->color(fn ($record) => ! $record->applies_to_return_trip
                        ? 'gray'
                        : ($record->completed_repetitions_return >= $record->required_repetitions ? 'success' : 'warning')),

                Tables\Columns\TextColumn::make('progress')
                    ->label(__('railsky.labels.progress'))
                    ->getStateUsing(fn ($record) => $record->completionPercentage().'%')
                    ->badge()
                    ->color(fn ($record) => $record->isCompleted() ? 'success' : 'warning'),

                Tables\Columns\IconColumn::make('is_completed')
                    ->label(__('railsky.status.completed'))
                    ->boolean()
                    ->getStateUsing(fn ($record) => $record->isCompleted())
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray'),

                Tables\Columns\TextColumn::make('modification_reason')
                    ->label(__('railsky.training.labels.modification_reason'))
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_completed')
                    ->label(__('railsky.status.completed'))
                    ->queries(
                        true: fn ($query) => $query->whereColumn('completed_repetitions_outbound', '>=', 'required_repetitions')
                            ->where(fn ($q) => $q->where('applies_to_return_trip', false)
                                ->orWhereColumn('completed_repetitions_return', '>=', 'required_repetitions')),
                        false: fn ($query) => $query->where(fn ($q) => $q->whereColumn('completed_repetitions_outbound', '<', 'required_repetitions')
                            ->orWhere(fn ($q2) => $q2->where('applies_to_return_trip', true)
                                ->whereColumn('completed_repetitions_return', '<', 'required_repetitions'))),
                    ),

                Tables\Filters\SelectFilter::make('deployment_location_id')
                    ->relationship('deploymentLocation', 'name')
                    ->searchable()
                    ->label(__('railsky.labels.deployment_location')),

                Tables\Filters\SelectFilter::make('learning_unit_type_id')
                    ->relationship('learningUnitType', 'name')
                    ->searchable()
                    ->label(__('railsky.training.labels.learning_unit_type')),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->label(__('railsky.training.actions.add_route_location_item'))
                    ->modalHeading(__('railsky.training.labels.add_route_location_item_heading'))
                    ->using(function (array $data) {
                        app(TrainingAssignmentService::class)->modifyAssignmentItems(
                            $this->getOwnerRecord(),
                            ['route_location_items' => [$this->buildItemPayload($data)]],
                            $data['modification_reason'] ?? null
                        );

                        return $this->getOwnerRecord()->routeLocationItems()->latest('id')->first();
                    }),
            ])
            ->actions([
                // Recording learning sessions now happens via the assignment-wide
                // TrainingAssignmentRouteLocationMatrix (tree + slot matrix on the View page),
                // which supersedes this row-scoped action: it lets you select slots across
                // multiple routes/locations, learning-unit-types, and directions in one go,
                // instead of being limited to sections within a single row here.
                Actions\Action::make('view_records')
                    ->label(__('railsky.training.actions.view_records'))
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->modalHeading(__('railsky.training.labels.learning_records_heading'))
                    ->modalContent(fn (TrainingAssignmentRouteLocationItem $record) => view('filament.admin.components.route-location-learning-records-list', [
                        'records' => $record->learningRecords()->with(['trainer', 'trainee', 'trainingRouteSection'])->latest('completed_date')->get(),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('railsky.actions.close'))
                    ->visible(fn (TrainingAssignmentRouteLocationItem $record) => $record->learningRecords()->exists()),

                Actions\EditAction::make()
                    ->mutateRecordDataUsing(function (array $data, TrainingAssignmentRouteLocationItem $record): array {
                        $baseline = $this->getBaselineForItem($record);
                        $data['requirement_key'] = 'existing';
                        $data['__baseline_repetitions'] = $baseline['required_repetitions'] ?? null;
                        $data['__baseline_return_trip'] = $baseline['applies_to_return_trip'] ?? null;

                        return $data;
                    })
                    ->form(fn (Schema $schema) => $schema->components([
                        Forms\Components\Hidden::make('requirement_key')->default('existing'),

                        Forms\Components\Placeholder::make('requirement_summary')
                            ->label(__('railsky.training.labels.route_location_learning_unit_type'))
                            ->content(function (TrainingAssignmentRouteLocationItem $record) {
                                $name = $record->trainingRoute
                                    ? __('railsky.training.labels.route_prefix', ['name' => $record->trainingRoute->name])
                                    : __('railsky.training.labels.location_prefix', ['name' => $record->trainingLocation?->name ?? '?']);

                                return $name.' — '.$record->learningUnitType?->name;
                            }),

                        Forms\Components\TextInput::make('required_repetitions')
                            ->required()
                            ->numeric()
                            ->minValue(1)
                            ->live()
                            ->label(__('railsky.training.labels.required_repetitions')),

                        Forms\Components\Toggle::make('applies_to_return_trip')
                            ->label(__('railsky.training.labels.track_outbound_return_separately'))
                            ->live()
                            ->helperText(__('railsky.training.help.return_trip_toggle_short'))
                            ->visible(fn (TrainingAssignmentRouteLocationItem $record) => filled($record->training_route_id)),

                        Forms\Components\Hidden::make('__baseline_repetitions'),
                        Forms\Components\Hidden::make('__baseline_return_trip'),

                        Forms\Components\Textarea::make('modification_reason')
                            ->label(__('railsky.training.labels.modification_reason'))
                            ->rows(2)
                            ->columnSpanFull()
                            ->required(fn (Get $get) => $this->deviatesFromBaseline($get))
                            ->helperText(__('railsky.training.help.modification_reason_deviation_short')),
                    ]))
                    ->using(function (TrainingAssignmentRouteLocationItem $record, array $data) {
                        app(TrainingAssignmentService::class)->modifyAssignmentItems(
                            $this->getOwnerRecord(),
                            ['route_location_items' => [[
                                'id' => $record->id,
                                'required_repetitions' => $data['required_repetitions'],
                                'applies_to_return_trip' => $data['applies_to_return_trip'] ?? false,
                            ]]],
                            $data['modification_reason'] ?? null
                        );

                        return $record->fresh();
                    }),

                Actions\Action::make('remove')
                    ->label(__('railsky.training.actions.remove'))
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('railsky.training.labels.remove_entry_heading'))
                    ->modalDescription(__('railsky.training.help.remove_entry_description'))
                    ->schema([
                        Forms\Components\Textarea::make('reason')
                            ->label(__('railsky.training.labels.modification_reason'))
                            ->required()
                            ->rows(2),
                    ])
                    ->action(function (TrainingAssignmentRouteLocationItem $record, array $data) {
                        app(TrainingAssignmentService::class)->modifyAssignmentItems(
                            $this->getOwnerRecord(),
                            ['remove_route_location_item_ids' => [$record->id]],
                            $data['reason']
                        );
                    }),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\BulkAction::make('remove_bulk')
                        ->label(__('railsky.training.actions.remove'))
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalDescription(__('railsky.training.help.remove_entries_description'))
                        ->schema([
                            Forms\Components\Textarea::make('reason')
                                ->label(__('railsky.training.labels.modification_reason'))
                                ->required()
                                ->rows(2),
                        ])
                        ->action(function ($records, array $data) {
                            app(TrainingAssignmentService::class)->modifyAssignmentItems(
                                $this->getOwnerRecord(),
                                ['remove_route_location_item_ids' => $records->pluck('id')->all()],
                                $data['reason']
                            );
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }
}
