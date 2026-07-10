<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TrainingAssignmentResource\Pages;
use App\Filament\Admin\Resources\TrainingAssignmentResource\RelationManagers;
use App\Filament\Concerns\HasModuleAccess;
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

class TrainingAssignmentResource extends Resource
{
    use HasModuleAccess;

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

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Trainee & Function')
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->relationship('employee', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->last_name}, {$record->first_name} ({$record->employee_number})")
                            ->required()
                            ->searchable(['first_name', 'last_name', 'employee_number'])
                            ->preload()
                            ->label('Trainee (Employee)')
                            ->helperText('Select the employee who will undergo training'),

                        Forms\Components\Select::make('target_function_id')
                            ->relationship('targetFunction', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->label('Target Function')
                            ->helperText('The function the trainee is being trained for'),

                        Forms\Components\Select::make('professional_experience_type_id')
                            ->relationship('professionalExperienceType', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->label('Professional Experience Type')
                            ->helperText('Training requirements are based on this experience type'),
                    ])->columns(3),

                Section::make('Training Manager & Dates')
                    ->schema([
                        Forms\Components\Select::make('training_manager_id')
                            ->relationship('trainingManager', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->last_name}, {$record->first_name}")
                            ->required()
                            ->searchable(['first_name', 'last_name'])
                            ->preload()
                            ->label('Training Manager')
                            ->helperText('The user responsible for managing this training assignment'),

                        Forms\Components\DatePicker::make('start_date')
                            ->required()
                            ->label('Start Date')
                            ->default(now()),

                        Forms\Components\DatePicker::make('expected_completion_date')
                            ->label('Expected Completion Date')
                            ->afterOrEqual('start_date'),

                        Forms\Components\DatePicker::make('actual_completion_date')
                            ->label('Actual Completion Date')
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Automatically set when all items are completed'),
                    ])->columns(2),

                Section::make('Deployment Locations')
                    ->description('Route/location learning requirements are auto-filled from the selected deployment locations. Adding a location later merges in its requirements without removing or duplicating existing items.')
                    ->schema([
                        Forms\Components\Select::make('deployment_location_ids')
                            ->options(fn () => \App\Models\DeploymentLocation::active()->pluck('name', 'id'))
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->label('Deployment Locations')
                            ->helperText('Route and location requirements will be auto-filled based on selected locations')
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

                Section::make('Status & Notes')
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->options([
                                'draft' => 'Draft',
                                'active' => 'Active',
                                'completed' => 'Completed',
                                'cancelled' => 'Cancelled',
                            ])
                            ->default('draft')
                            ->required()
                            ->label('Status'),

                        Forms\Components\Textarea::make('notes')
                            ->rows(3)
                            ->columnSpanFull()
                            ->label('Notes'),

                        Forms\Components\Textarea::make('justification_for_reduction')
                            ->rows(3)
                            ->columnSpanFull()
                            ->label('Justification for Reduced Requirements')
                            ->helperText('Required when reducing training requirements below standard'),
                    ])->columns(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        $progressService = app(TrainingProgressService::class);

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label('Trainee')
                    ->searchable(['employee.first_name', 'employee.last_name', 'employee.employee_number'])
                    ->sortable(['employee.last_name']),

                Tables\Columns\TextColumn::make('targetFunction.name')
                    ->label('Target Function')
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
                    ->label('Status'),

                Tables\Columns\TextColumn::make('progress')
                    ->label('Progress')
                    ->getStateUsing(function ($record) use ($progressService) {
                        $progress = $progressService->calculateAssignmentProgress($record);

                        return $progress['overall_percentage'].'%';
                    })
                    ->badge()
                    ->color(fn ($state): string => (int) str_replace('%', '', $state) === 100 ? 'success' : 'warning'),

                Tables\Columns\TextColumn::make('trainingManager.full_name')
                    ->label('Training Manager')
                    ->searchable(['trainingManager.first_name', 'trainingManager.last_name'])
                    ->sortable(['trainingManager.last_name'])
                    ->toggleable(),

                Tables\Columns\TextColumn::make('start_date')
                    ->date()
                    ->sortable()
                    ->label('Start Date'),

                Tables\Columns\TextColumn::make('expected_completion_date')
                    ->date()
                    ->sortable()
                    ->label('Expected Completion')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('actual_completion_date')
                    ->date()
                    ->sortable()
                    ->label('Completed')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Created At'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'active' => 'Active',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                    ])
                    ->label('Status'),

                Tables\Filters\SelectFilter::make('target_function_id')
                    ->relationship('targetFunction', 'name')
                    ->searchable()
                    ->preload()
                    ->label('Target Function'),

                Tables\Filters\SelectFilter::make('training_manager_id')
                    ->relationship('trainingManager', 'last_name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->last_name}, {$record->first_name}")
                    ->searchable()
                    ->preload()
                    ->label('Training Manager'),

                Tables\Filters\Filter::make('active_assignments')
                    ->label('Active Assignments')
                    ->query(fn ($query) => $query->where('status', 'active')),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\Action::make('provision_user')
                    ->label('Provision User Account')
                    ->icon('heroicon-o-user-plus')
                    ->color('success')
                    ->visible(fn ($record) => ! $record->employee->user_id)
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        $service = app(TrainingAssignmentService::class);
                        $service->provisionTraineeUser($record->employee);
                    })
                    ->successNotificationTitle('User account created successfully'),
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
                Section::make('Assignment Details')
                    ->schema([
                        TextEntry::make('employee.full_name')
                            ->label('Trainee'),

                        TextEntry::make('targetFunction.name')
                            ->label('Target Function')
                            ->badge()
                            ->color('info'),

                        TextEntry::make('professionalExperienceType.name')
                            ->label('Experience Type'),

                        TextEntry::make('trainingManager.full_name')
                            ->label('Training Manager'),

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

                Section::make('Progress Overview')
                    ->schema([
                        TextEntry::make('progress')
                            ->label('Overall Progress')
                            ->getStateUsing(function ($record) use ($progressService) {
                                $progress = $progressService->calculateAssignmentProgress($record);

                                return $progress['overall_percentage'].'% ('.
                                       $progress['total_completed'].' / '.
                                       $progress['total_required'].' completed)';
                            })
                            ->badge()
                            ->color(fn ($state) => str_contains($state, '100%') ? 'success' : 'warning'),
                    ]),

                Section::make('Notes')
                    ->schema([
                        TextEntry::make('notes')
                            ->label('Notes')
                            ->markdown()
                            ->hidden(fn ($record) => ! $record->notes),

                        TextEntry::make('justification_for_reduction')
                            ->label('Justification for Reduced Requirements')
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
        return static::getModel()::where('status', 'active')->count();
    }
}
