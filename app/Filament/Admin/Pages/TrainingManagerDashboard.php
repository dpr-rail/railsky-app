<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\TrainingAssignment;
use App\Services\LearningRecordService;
use App\Services\TrainingProgressService;
use BackedEnum;
use Filament\Actions;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class TrainingManagerDashboard extends Page implements HasTable
{
    use HasSubscriptionAccess, InteractsWithTable;

    protected static ?string $navigationModule = 'personnel';

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-chart-bar';

    protected string $view = 'filament.admin.pages.training-manager-dashboard';

    protected static ?int $navigationSort = 22;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'training_management';

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation_groups.training_management');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.pages.training_manager_dashboard.navigation_label');
    }

    public function getTitle(): string
    {
        return __('railsky.pages.training_manager_dashboard.title');
    }

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        if (current_module_context() !== 'personnel') {
            return false;
        }

        return static::canAccess();
    }

    public static function canAccess(array $parameters = []): bool
    {
        // First check subscription access via the trait
        $subscriptionService = app(\App\Services\SubscriptionAccessService::class);
        $tenant = current_tenant();

        if (! $tenant) {
            return false;
        }

        // Check if tenant can access this resource (subscription check)
        if (! $subscriptionService->canAccessResourceByClass($tenant, static::class)) {
            return false;
        }

        // Then check user roles/permissions
        try {
            $user = Auth::user();
            if (! $user) {
                return false;
            }

            // Allow if user is tenant admin
            if ($user->hasRole('tenant_admin') || $user->user_type === 'tenant_admin') {
                return true;
            }

            // Allow if user has TrainingManager role
            if ($user->hasRole('TrainingManager')) {
                return true;
            }

            // Allow if user has manage_training_assignments permission
            if ($user->can('manage_training_assignments')) {
                return true;
            }

            return false;
        } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist|\Spatie\Permission\Exceptions\RoleDoesNotExist $e) {
            return false;
        }
    }

    public function table(Table $table): Table
    {
        $progressService = app(TrainingProgressService::class);
        $assignments = $progressService->getAssignmentsByTrainingManagerFunctions(Auth::id());

        return $table
            ->query(TrainingAssignment::query()->whereIn('id', $assignments->pluck('id')))
            ->columns([
                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label('Trainee')
                    ->searchable(['employee.first_name', 'employee.last_name', 'employee.employee_number'])
                    ->sortable(),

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
                    ->label('Overall Progress')
                    ->getStateUsing(function ($record) use ($progressService) {
                        $progress = $progressService->calculateAssignmentProgress($record);

                        return $progress['overall_percentage'].'%';
                    })
                    ->badge()
                    ->color(fn ($state): string => (int) str_replace('%', '', $state) === 100 ? 'success' : 'warning')
                    ->sortable(),

                Tables\Columns\TextColumn::make('content_items_count')
                    ->counts('contentItems')
                    ->label('Content Items')
                    ->sortable(),

                Tables\Columns\TextColumn::make('route_location_items_count')
                    ->counts('routeLocationItems')
                    ->label('Route/Location Items')
                    ->sortable(),

                Tables\Columns\TextColumn::make('start_date')
                    ->date()
                    ->sortable()
                    ->label('Start Date'),

                Tables\Columns\TextColumn::make('expected_completion_date')
                    ->date()
                    ->sortable()
                    ->label('Expected Completion'),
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

                Tables\Filters\Filter::make('behind_schedule')
                    ->label('Behind Schedule')
                    ->query(fn ($query) => $query
                        ->where('expected_completion_date', '<', now())
                        ->whereNotIn('status', ['completed', 'cancelled'])
                    ),

                Tables\Filters\Filter::make('has_bad_results')
                    ->label('Has Bad Results')
                    ->query(function ($query) {
                        return $query->whereHas('contentItems.learningRecords.feedbackResponses', function ($q) {
                            $q->where('has_bad_results', true);
                        })->orWhereHas('routeLocationItems.learningRecords.feedbackResponses', function ($q) {
                            $q->where('has_bad_results', true);
                        });
                    }),
            ])
            ->actions([
                Actions\Action::make('view_details')
                    ->label('View Details')
                    ->icon('heroicon-o-eye')
                    ->url(fn ($record) => route('filament.admin.resources.training-assignments.view', $record)),

                Actions\Action::make('edit')
                    ->label('Edit')
                    ->icon('heroicon-o-pencil')
                    ->url(fn ($record) => route('filament.admin.resources.training-assignments.edit', $record)),
            ])
            ->defaultSort('start_date', 'desc');
    }

    public function getViewData(): array
    {
        $progressService = app(TrainingProgressService::class);
        $learningRecordService = app(LearningRecordService::class);

        $assignments = $progressService->getAssignmentsByTrainingManagerFunctions(Auth::id());

        $totalAssignments = $assignments->count();
        $activeAssignments = $assignments->where('status', 'active')->count();
        $completedAssignments = $assignments->where('status', 'completed')->count();

        $overallProgress = 0;
        if ($totalAssignments > 0) {
            $totalPercentage = 0;
            foreach ($assignments as $assignment) {
                $progress = $progressService->calculateAssignmentProgress($assignment);
                $totalPercentage += $progress['overall_percentage'];
            }
            $overallProgress = round($totalPercentage / $totalAssignments);
        }

        $badResultsRecords = $learningRecordService->getRecordsWithBadResultsForManager(Auth::id());
        $badResultsCount = count($badResultsRecords['content_records']) + count($badResultsRecords['route_location_records']);

        $behindScheduleCount = $assignments->filter(function ($assignment) {
            return $assignment->expected_completion_date < now()
                && ! in_array($assignment->status, ['completed', 'cancelled']);
        })->count();

        return [
            'totalAssignments' => $totalAssignments,
            'activeAssignments' => $activeAssignments,
            'completedAssignments' => $completedAssignments,
            'overallProgress' => $overallProgress,
            'badResultsCount' => $badResultsCount,
            'behindScheduleCount' => $behindScheduleCount,
        ];
    }
}
