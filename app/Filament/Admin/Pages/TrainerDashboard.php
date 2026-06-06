<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\TrainingContentLearningRecord;
use App\Models\TrainingRouteLocationLearningRecord;
use App\Services\LearningRecordService;
use BackedEnum;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class TrainerDashboard extends Page implements HasTable
{
    use HasSubscriptionAccess, InteractsWithTable;

    protected static ?string $navigationModule = 'personnel';

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-user-group';

    protected string $view = 'filament.admin.pages.trainer-dashboard';

    protected static ?int $navigationSort = 21;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'training_management';

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation_groups.training_management');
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
        } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist|\Spatie\Permission\Exceptions\RoleDoesNotExist $e) {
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
                    ->label(__('railsky.labels.trainee'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('assignmentContentItem.trainingContentType.name')
                    ->label(__('railsky.labels.content_type'))
                    ->searchable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('learning_date')
                    ->label(__('railsky.labels.learning_date'))
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('duration')
                    ->label(__('railsky.labels.duration'))
                    ->formatStateUsing(fn ($state, $record) => $state ? $state.' '.($record->assignmentContentItem?->trainingContentType?->measurement_unit ?? '') : 'N/A'),

                Tables\Columns\TextColumn::make('status')
                    ->label(__('railsky.fields.status'))
                    ->badge()
                    ->color('warning'),
            ])
            ->actions([
                Actions\Action::make('confirm')
                    ->label(__('railsky.pages.trainer_dashboard.confirm'))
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
                    ->label(__('railsky.pages.trainer_dashboard.reject'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        \Filament\Forms\Components\Textarea::make('reason')
                            ->required()
                            ->label(__('railsky.pages.trainer_dashboard.rejection_reason'))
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
                    ->label(__('railsky.pages.trainer_dashboard.confirm_selected'))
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
            ->emptyStateHeading(__('railsky.pages.trainer_dashboard.no_pending_records'))
            ->emptyStateDescription(__('railsky.pages.trainer_dashboard.no_pending_description'));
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
