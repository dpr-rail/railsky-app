<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\ExamRegistration;
use App\Models\ExamType;
use App\Models\ExamTypeSequence;
use App\Models\Settings;
use App\Models\TrainingAssignment;
use App\Services\ExamRegistrationService;
use App\Services\TrainingProgressService;
use BackedEnum;
use Filament\Actions;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Exceptions\RoleDoesNotExist;

class TraineeDashboard extends Page implements HasTable
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'training_management';

    use InteractsWithTable;

    protected static ?string $navigationModule = 'personnel';

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-academic-cap';

    protected string $view = 'filament.admin.pages.trainee-dashboard';

    protected static ?int $navigationSort = 20;

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.training');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.pages.trainee_dashboard.navigation_label');
    }

    public function getTitle(): string
    {
        return __('railsky.pages.trainee_dashboard.title');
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
        $tenant = Settings::current();

        if (! $tenant) {
            return false;
        }

        // Check user roles/permissions
        try {
            $user = Auth::user();
            if (! $user) {
                return false;
            }

            // Allow if user is admin
            if ($user->hasRole('admin') || $user->user_type === 'admin') {
                return true;
            }

            // Allow if user has Trainee role
            if ($user->hasRole('Trainee')) {
                return true;
            }

            return false;
        } catch (PermissionDoesNotExist|RoleDoesNotExist $e) {
            return false;
        }
    }

    public function table(Table $table): Table
    {
        $progressService = app(TrainingProgressService::class);
        $employeeId = Auth::user()->employee_id;

        return $table
            ->query(TrainingAssignment::query()->where('employee_id', $employeeId))
            ->columns([
                Tables\Columns\TextColumn::make('targetFunction.name')
                    ->label(t('railsky.pages.training_manager_dashboard.filter_function'))
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('status')
                    ->label(t('railsky.fields.status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'active' => 'warning',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('progress')
                    ->label(t('railsky.pages.trainee_dashboard.overall_progress'))
                    ->getStateUsing(function ($record) use ($progressService) {
                        $progress = $progressService->calculateAssignmentProgress($record);

                        return $progress['overall_percentage'].'%';
                    })
                    ->badge()
                    ->color(fn ($state): string => (int) str_replace('%', '', $state) === 100 ? 'success' : 'warning'),

                Tables\Columns\TextColumn::make('content_progress')
                    ->label(t('railsky.labels.content_progress'))
                    ->getStateUsing(function ($record) use ($progressService) {
                        $progress = $progressService->calculateContentProgress($record);

                        return $progress['completed_items_count'].'/'.$progress['items_count'];
                    })
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('route_progress')
                    ->label(t('railsky.labels.route_location_progress'))
                    ->getStateUsing(function ($record) use ($progressService) {
                        $progress = $progressService->calculateRouteLocationProgress($record);

                        return $progress['completed_items_count'].'/'.$progress['items_count'];
                    })
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('trainingManager.full_name')
                    ->label(t('railsky.labels.training_manager')),

                Tables\Columns\TextColumn::make('start_date')
                    ->date()
                    ->label(t('railsky.fields.start_date')),

                Tables\Columns\TextColumn::make('expected_completion_date')
                    ->date()
                    ->label(t('railsky.labels.expected_completion')),
            ])
            ->recordActions([
                Actions\Action::make('view_details')
                    ->label(t('railsky.pages.training_manager_dashboard.view_details'))
                    ->icon('heroicon-o-eye')
                    ->url(fn ($record) => route('filament.admin.resources.training-assignments.view', $record)),

                Actions\Action::make('record_learning')
                    ->label(t('railsky.labels.record_learning'))
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->url(fn ($record) => route('filament.admin.resources.training-assignments.view', $record))
                    ->visible(fn ($record) => in_array($record->status, ['active'])),
            ])
            ->defaultSort('start_date', 'desc');
    }

    public function getViewData(): array
    {
        $progressService = app(TrainingProgressService::class);
        $examRegistrationService = app(ExamRegistrationService::class);
        $employee = Auth::user()->employee;

        if (! $employee) {
            return [
                'totalAssignments' => 0,
                'activeAssignments' => 0,
                'completedAssignments' => 0,
                'overallProgress' => 0,
                'examEligibility' => collect(),
            ];
        }

        $employeeId = $employee->id;
        $assignments = TrainingAssignment::where('employee_id', $employeeId)->get();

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

        // Get exam eligibility information
        $examEligibility = $this->getExamEligibilityData($employee, $examRegistrationService);

        return [
            'totalAssignments' => $totalAssignments,
            'activeAssignments' => $activeAssignments,
            'completedAssignments' => $completedAssignments,
            'overallProgress' => $overallProgress,
            'examEligibility' => $examEligibility,
        ];
    }

    /**
     * Get exam eligibility data for the trainee
     */
    protected function getExamEligibilityData($employee, ExamRegistrationService $examRegistrationService): Collection
    {
        $examTypes = ExamType::active()->with(['sequences' => function ($q) {
            $q->active()->ordered();
        }])->get();

        return $examTypes->map(function ($examType) use ($employee, $examRegistrationService) {
            $nextSequence = $this->getNextAvailableSequence($employee, $examType);
            $eligibility = null;

            if ($nextSequence) {
                $eligibility = $examRegistrationService->checkEligibility($employee, $nextSequence);
            }

            // Check for pending registration
            $pendingRegistration = ExamRegistration::where('employee_id', $employee->id)
                ->where('exam_type_id', $examType->id)
                ->whereIn('status', ['draft', 'submitted', 'approved', 'scheduled'])
                ->first();

            return [
                'examType' => $examType,
                'nextSequence' => $nextSequence,
                'eligibility' => $eligibility,
                'hasPendingRegistration' => $pendingRegistration !== null,
                'pendingRegistration' => $pendingRegistration,
            ];
        });
    }

    /**
     * Get the next available sequence for an employee based on their exam history
     */
    protected function getNextAvailableSequence($employee, $examType): ?ExamTypeSequence
    {
        $sequences = $examType->sequences()->active()->ordered()->get();

        if ($sequences->isEmpty()) {
            return null;
        }

        // Get employee's exam history for this type
        $examHistory = ExamRegistration::where('employee_id', $employee->id)
            ->where('exam_type_id', $examType->id)
            ->with(['examSession.assessment'])
            ->get();

        // Find the latest completed attempt with its result
        $latestCompletedSequence = null;
        $latestResult = null;

        foreach ($examHistory as $registration) {
            if ($registration->examSession && $registration->examSession->assessment) {
                $assessment = $registration->examSession->assessment;
                if ($assessment->status === 'approved') {
                    $latestCompletedSequence = $registration->examTypeSequence;
                    $latestResult = $assessment->result;
                }
            }
        }

        // Check for pending registrations (not yet completed)
        $pendingRegistration = $examHistory->whereIn('status', ['draft', 'submitted', 'approved', 'scheduled'])->first();
        if ($pendingRegistration) {
            // Already has a pending registration, can't register again
            return null;
        }

        // If no history, return first sequence (no prerequisite)
        if (! $latestCompletedSequence) {
            return $sequences->first(function ($seq) {
                return is_null($seq->prerequisite_sequence_id);
            });
        }

        // If passed the last attempt, check if there's a next sequence that requires passing
        if ($latestResult === 'passed') {
            // Look for a sequence that requires the passed one as prerequisite
            return $sequences->first(function ($seq) use ($latestCompletedSequence) {
                return $seq->prerequisite_sequence_id === $latestCompletedSequence->id
                    && $seq->prerequisite_result === 'passed';
            });
        }

        // If failed, look for a retry sequence
        if ($latestResult === 'failed') {
            return $sequences->first(function ($seq) use ($latestCompletedSequence) {
                return $seq->prerequisite_sequence_id === $latestCompletedSequence->id
                    && $seq->prerequisite_result === 'failed';
            });
        }

        return null;
    }
}
