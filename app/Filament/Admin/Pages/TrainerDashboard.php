<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\Settings;
use App\Models\TrainingContentLearningRecord;
use App\Models\TrainingRouteLocationLearningRecord;
use App\Services\LearningRecordService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Exceptions\RoleDoesNotExist;

class TrainerDashboard extends Page implements HasTable
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'training_management';

    use InteractsWithTable;

    protected static ?string $navigationModule = 'personnel';

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-user-group';

    protected string $view = 'filament.admin.pages.trainer-dashboard';

    protected static ?int $navigationSort = 21;

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.training');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.pages.trainer_dashboard.navigation_label');
    }

    public function getTitle(): string
    {
        return __('railsky.pages.trainer_dashboard.title');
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

            // Allow if user has Trainer role
            if ($user->hasRole('Trainer')) {
                return true;
            }

            // Allow if user has Training Manager role
            if ($user->hasRole('TrainingManager')) {
                return true;
            }

            // Allow if user has confirm_learning_record permission
            if ($user->can('confirm_learning_record')) {
                return true;
            }

            // Allow if user has manage training assignments permission
            if ($user->can('manage_training_assignments')) {
                return true;
            }

            return false;
        } catch (PermissionDoesNotExist|RoleDoesNotExist $e) {
            return false;
        }
    }

    public function table(Table $table): Table
    {
        $employeeId = Auth::user()->employee_id ?? 0;

        // Query only content learning records for the trainer
        return $table
            ->query(
                TrainingContentLearningRecord::query()
                    ->where('trainer_employee_id', $employeeId)
                    ->where('status', 'pending_confirmation')
                    ->with(['assignmentContentItem.trainingAssignment.employee', 'assignmentContentItem.trainingContentType'])
            )
            ->columns([
                Tables\Columns\TextColumn::make('assignmentContentItem.trainingAssignment.employee.full_name')
                    ->label(t('railsky.labels.trainee'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('assignmentContentItem.trainingContentType.name')
                    ->label(t('railsky.labels.content_type'))
                    ->searchable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('learning_date')
                    ->label(t('railsky.labels.learning_date'))
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('duration')
                    ->label(t('railsky.labels.duration'))
                    ->formatStateUsing(fn ($state, $record) => $state ? $state.' '.($record->assignmentContentItem?->trainingContentType?->measurement_unit ?? '') : 'N/A'),

                Tables\Columns\TextColumn::make('status')
                    ->label(t('railsky.fields.status'))
                    ->badge()
                    ->color('warning'),
            ])
            ->recordActions([
                Actions\Action::make('confirm')
                    ->label(t('railsky.pages.trainer_dashboard.confirm'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (TrainingContentLearningRecord $record) {
                        $service = app(LearningRecordService::class);
                        $service->confirmLearningRecord($record, Auth::id());

                        Notification::make()
                            ->success()
                            ->title(__('railsky.pages.trainer_dashboard.record_confirmed'))
                            ->send();
                    }),

                Actions\Action::make('reject')
                    ->label(t('railsky.pages.trainer_dashboard.reject'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        Textarea::make('reason')
                            ->required()
                            ->label(t('railsky.pages.trainer_dashboard.rejection_reason'))
                            ->rows(3),
                    ])
                    ->action(function (array $data, TrainingContentLearningRecord $record) {
                        $service = app(LearningRecordService::class);
                        $service->rejectLearningRecord($record, Auth::id(), $data['reason']);

                        Notification::make()
                            ->success()
                            ->title(__('railsky.pages.trainer_dashboard.record_rejected'))
                            ->send();
                    }),
            ])
            ->bulkActions([
                Actions\BulkAction::make('confirm_all')
                    ->label(t('railsky.pages.trainer_dashboard.confirm_selected'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function ($records) {
                        $service = app(LearningRecordService::class);

                        foreach ($records as $record) {
                            $service->confirmLearningRecord($record, Auth::id());
                        }

                        Notification::make()
                            ->success()
                            ->title(__('railsky.pages.trainer_dashboard.record_confirmed'))
                            ->send();
                    }),
            ])
            ->defaultSort('learning_date', 'desc')
            ->emptyStateHeading(t('railsky.pages.trainer_dashboard.no_pending_records'))
            ->emptyStateDescription(t('railsky.pages.trainer_dashboard.no_pending_description'));
    }

    public function getViewData(): array
    {
        $employeeId = Auth::user()->employee_id ?? 0;

        $pendingContentCount = TrainingContentLearningRecord::where('trainer_employee_id', $employeeId)
            ->where('status', 'pending_confirmation')
            ->count();

        $pendingRouteCount = TrainingRouteLocationLearningRecord::where('trainer_employee_id', $employeeId)
            ->where('status', 'pending_confirmation')
            ->count();

        $confirmedTodayCount = TrainingContentLearningRecord::where('trainer_employee_id', $employeeId)
            ->where('status', 'confirmed')
            ->whereDate('confirmed_at', today())
            ->count()
            +
            TrainingRouteLocationLearningRecord::where('trainer_employee_id', $employeeId)
                ->where('status', 'confirmed')
                ->whereDate('confirmed_at', today())
                ->count();

        return [
            'pendingTotal' => $pendingContentCount + $pendingRouteCount,
            'pendingContent' => $pendingContentCount,
            'pendingRoute' => $pendingRouteCount,
            'confirmedToday' => $confirmedTodayCount,
        ];
    }
}
