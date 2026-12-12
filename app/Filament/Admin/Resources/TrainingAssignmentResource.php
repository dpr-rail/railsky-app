<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TrainingAssignmentResource\Pages;
use App\Filament\Admin\Resources\TrainingAssignmentResource\RelationManagers;
use App\Filament\Concerns\HasActiveDivisionScope;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\DeploymentLocation;
use App\Models\TrainingAssignment;
use App\Services\TrainingAssignmentService;
use App\Services\TrainingProgressService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TrainingAssignmentResource extends Resource
{
    use HasActiveDivisionScope, HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'training_management';

    protected static ?string $navigationModule = 'personnel';

    protected static ?string $model = TrainingAssignment::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.training');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.training.resources.training_assignment.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.training.resources.training_assignment.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.training.resources.training_assignment.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('railsky.training.sections.trainee_function'))
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->relationship('employee', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->last_name}, {$record->first_name} ({$record->employee_number})")
                            ->required()
                            ->searchable(['first_name', 'last_name', 'employee_number'])
                            ->preload()
                            ->label(t('railsky.training.labels.trainee_employee'))
                            ->helperText(t('railsky.training.help.select_trainee')),

                        Forms\Components\Select::make('target_function_id')
                            ->relationship('targetFunction', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->label(t('railsky.training.labels.target_function'))
                            ->helperText(t('railsky.training.help.target_function')),

                        Forms\Components\Select::make('professional_experience_type_id')
                            ->relationship('professionalExperienceType', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->label(t('railsky.training.labels.professional_experience_type'))
                            ->helperText(t('railsky.training.help.professional_experience_type')),
                    ])->columns(3),

                Section::make(__('railsky.training.sections.training_manager_dates'))
                    ->schema([
                        Forms\Components\Select::make('training_manager_id')
                            ->relationship('trainingManager', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->last_name}, {$record->first_name}")
                            ->required()
                            ->searchable(['first_name', 'last_name'])
                            ->preload()
                            ->label(t('railsky.training.labels.training_manager'))
                            ->helperText(t('railsky.training.help.training_manager')),

                        Forms\Components\DatePicker::make('start_date')
                            ->required()
                            ->label(t('railsky.labels.start_date'))
                            ->default(now()),

                        Forms\Components\DatePicker::make('expected_completion_date')
                            ->label(t('railsky.training.labels.expected_completion_date'))
                            ->afterOrEqual('start_date'),

                        Forms\Components\DatePicker::make('actual_completion_date')
                            ->label(t('railsky.training.labels.actual_completion_date'))
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText(t('railsky.training.help.auto_completion_date')),
                    ])->columns(2),

                Section::make(__('railsky.training.sections.deployment_locations'))
                    ->description(t('railsky.training.help.deployment_locations_description'))
                    ->schema([
                        Forms\Components\Select::make('deployment_location_ids')
                            ->options(fn () => DeploymentLocation::active()->pluck('name', 'id'))
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->label(t('railsky.training.labels.deployment_locations'))
                            ->helperText(t('railsky.training.help.deployment_locations_autofill'))
                            ->afterStateHydrated(function (Forms\Components\Select $component, ?TrainingAssignment $record) {
                                if (! $record) {
                                    return;
                                }

                                $component->state(
                                    $record->routeLocationItems()
                                        ->whereNotNull('deployment_location_id')
                                        ->distinct()
                                        ->pluck('deployment_location_id')
                                        ->all()
                                );
                            }),
                    ]),

                Section::make(__('railsky.training.sections.status_notes'))
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->options([
                                'draft' => __('railsky.training.status.draft'),
                                'active' => __('railsky.training.status.active'),
                                'completed' => __('railsky.status.completed'),
                                'cancelled' => __('railsky.status.cancelled'),
                            ])
                            ->default('draft')
                            ->required()
                            ->label(t('railsky.labels.status')),

                        Forms\Components\Textarea::make('notes')
                            ->rows(3)
                            ->columnSpanFull()
                            ->label(t('railsky.labels.notes')),

                        Forms\Components\Textarea::make('justification_for_reduction')
                            ->rows(3)
                            ->columnSpanFull()
                            ->label(t('railsky.training.labels.justification_for_reduction'))
                            ->helperText(t('railsky.training.help.justification_for_reduction')),
                    ])->columns(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        $progressService = app(TrainingProgressService::class);

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => static::scopeToActiveDivision($query))
            ->columns([
                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label(t('railsky.training.labels.trainee'))
                    ->searchable(['employee.first_name', 'employee.last_name', 'employee.employee_number'])
                    ->sortable(['employee.last_name']),

                Tables\Columns\TextColumn::make('targetFunction.name')
                    ->label(t('railsky.training.labels.target_function'))
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'active' => 'warning',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->label(t('railsky.labels.status')),

                Tables\Columns\TextColumn::make('progress')
                    ->label(t('railsky.labels.progress'))
                    ->getStateUsing(function ($record) use ($progressService) {
                        $progress = $progressService->calculateAssignmentProgress($record);

                        return $progress['overall_percentage'].'%';
                    })
                    ->badge()
                    ->color(fn ($state): string => (int) str_replace('%', '', $state) === 100 ? 'success' : 'warning'),

                Tables\Columns\TextColumn::make('trainingManager.full_name')
                    ->label(t('railsky.training.labels.training_manager'))
                    ->searchable(['trainingManager.first_name', 'trainingManager.last_name'])
                    ->sortable(['trainingManager.last_name'])
                    ->toggleable(),

                Tables\Columns\TextColumn::make('start_date')
                    ->date()
                    ->sortable()
                    ->label(t('railsky.labels.start_date')),

                Tables\Columns\TextColumn::make('expected_completion_date')
                    ->date()
                    ->sortable()
                    ->label(t('railsky.training.labels.expected_completion'))
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('actual_completion_date')
                    ->date()
                    ->sortable()
                    ->label(t('railsky.status.completed'))
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label(t('railsky.labels.created_at')),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => __('railsky.training.status.draft'),
                        'active' => __('railsky.training.status.active'),
                        'completed' => __('railsky.status.completed'),
                        'cancelled' => __('railsky.status.cancelled'),
                    ])
                    ->label(t('railsky.labels.status')),

                Tables\Filters\SelectFilter::make('target_function_id')
                    ->relationship('targetFunction', 'name')
                    ->searchable()
                    ->preload()
                    ->label(t('railsky.training.labels.target_function')),

                Tables\Filters\SelectFilter::make('training_manager_id')
                    ->relationship('trainingManager', 'last_name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->last_name}, {$record->first_name}")
                    ->searchable()
                    ->preload()
                    ->label(t('railsky.training.labels.training_manager')),

                Tables\Filters\Filter::make('active_assignments')
                    ->label(t('railsky.training.filters.active_assignments'))
                    ->query(fn ($query) => $query->where('status', 'active')),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\Action::make('provision_user')
                    ->label(t('railsky.training.actions.provision_user_account'))
                    ->icon('heroicon-o-user-plus')
                    ->color('success')
                    ->visible(fn ($record) => ! $record->employee->user_id)
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        $service = app(TrainingAssignmentService::class);
                        $service->provisionTraineeUser($record->employee);
                    })
                    ->successNotificationTitle(__('railsky.training.messages.user_account_created')),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function infolist(Schema $schema): Schema
    {
        $progressService = app(TrainingProgressService::class);

        return $schema
            ->components([
                Section::make(__('railsky.training.sections.assignment_details'))
                    ->schema([
                        TextEntry::make('employee.full_name')
                            ->label(t('railsky.training.labels.trainee')),

                        TextEntry::make('targetFunction.name')
                            ->label(t('railsky.training.labels.target_function'))
                            ->badge()
                            ->color('info'),

                        TextEntry::make('professionalExperienceType.name')
                            ->label(t('railsky.training.labels.experience_type')),

                        TextEntry::make('trainingManager.full_name')
                            ->label(t('railsky.training.labels.training_manager')),

                        TextEntry::make('status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'draft' => 'gray',
                                'active' => 'warning',
                                'completed' => 'success',
                                'cancelled' => 'danger',
                                default => 'gray',
                            }),

                        TextEntry::make('start_date')
                            ->date(),

                        TextEntry::make('expected_completion_date')
                            ->date(),

                        TextEntry::make('actual_completion_date')
                            ->date(),
                    ])->columns(3),

                Section::make(__('railsky.training.sections.progress_overview'))
                    ->schema([
                        TextEntry::make('progress')
                            ->label(t('railsky.training.labels.overall_progress'))
                            ->getStateUsing(function ($record) use ($progressService) {
                                $progress = $progressService->calculateAssignmentProgress($record);

                                return $progress['overall_percentage'].'% ('.
                                       $progress['total_completed'].' / '.
                                       $progress['total_required'].' completed)';
                            })
                            ->badge()
                            ->color(fn ($state) => str_contains($state, '100%') ? 'success' : 'warning'),
                    ]),

                Section::make(__('railsky.training.sections.notes'))
                    ->schema([
                        TextEntry::make('notes')
                            ->label(t('railsky.labels.notes'))
                            ->markdown()
                            ->hidden(fn ($record) => ! $record->notes),

                        TextEntry::make('justification_for_reduction')
                            ->label(t('railsky.training.labels.justification_for_reduction'))
                            ->markdown()
                            ->hidden(fn ($record) => ! $record->justification_for_reduction),
                    ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ContentItemsRelationManager::class,
            RelationManagers\RouteLocationItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTrainingAssignments::route('/'),
            'create' => Pages\CreateTrainingAssignment::route('/create'),
            'edit' => Pages\EditTrainingAssignment::route('/{record}/edit'),
            'view' => Pages\ViewTrainingAssignment::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::scopeToActiveDivision(static::getEloquentQuery())
            ->where('status', 'active')
            ->count();
    }
}
