<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\EmployeeFunction;
use App\Models\FunctionMonitoringEventTypePermission;
use App\Models\MonitoringEventType;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class BulkPermissionManagement extends Page implements HasForms
{
    use HasModuleAccess, InteractsWithForms;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected string $view = 'filament.admin.pages.bulk-permission-management';

    protected static ?int $navigationSort = 101;

    protected static bool $shouldRegisterNavigation = false;

    public ?array $data = [];

    public ?int $employee_function_id = null;

    public array $event_type_ids = [];

    public bool $can_view = true;

    public bool $can_execute = true;

    public bool $can_plan = false;

    public bool $can_plan_for_others = false;

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return Heroicon::OutlinedShieldCheck;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.pages.bulk_permission_management.title');
    }

    public function getTitle(): string
    {
        return __('railsky.pages.bulk_permission_management.title');
    }

    public function form(\Filament\Schemas\Schema $schema): \Filament\Schemas\Schema
    {
        return $schema
            ->components($this->getFormSchema());
    }

    protected function getFormSchema(): array
    {
        return [
            Section::make(__('railsky.sections.function_selection'))
                ->description(t('railsky.help.select_employee_function'))
                ->schema([
                    Select::make('employee_function_id')
                        ->label(t('railsky.labels.employee_function'))
                        ->options(EmployeeFunction::all()->pluck('name', 'id'))
                        ->searchable()
                        ->required()
                        ->live(),
                ]),

            Section::make(__('railsky.sections.event_types'))
                ->description(t('railsky.help.select_event_types'))
                ->schema([
                    CheckboxList::make('event_type_ids')
                        ->label(t('railsky.labels.monitoring_event_types'))
                        ->options(MonitoringEventType::all()->pluck('name', 'id'))
                        ->columns(2)
                        ->searchable()
                        ->required(),
                ]),

            Section::make(__('railsky.sections.permissions'))
                ->description(t('railsky.help.configure_permissions'))
                ->schema([
                    Toggle::make('can_view')
                        ->label(t('railsky.labels.can_view_events'))
                        ->default(true)
                        ->inline(false),
                    Toggle::make('can_execute')
                        ->label(t('railsky.labels.can_execute_events'))
                        ->default(true)
                        ->inline(false),
                    Toggle::make('can_plan')
                        ->label(t('railsky.labels.can_plan_events'))
                        ->default(false)
                        ->inline(false),
                    Toggle::make('can_plan_for_others')
                        ->label(t('railsky.labels.can_plan_for_others'))
                        ->default(false)
                        ->inline(false),
                ])
                ->columns(2),
        ];
    }

    public function mount(): void
    {
        $this->form->fill([
            'can_view' => true,
            'can_execute' => true,
            'can_plan' => false,
            'can_plan_for_others' => false,
        ]);
    }

    public function getFormActions(): array
    {
        return [
            Action::make('apply')
                ->label(t('railsky.actions.apply_permissions'))
                ->action('applyPermissions')
                ->requiresConfirmation()
                ->modalHeading(t('railsky.modals.apply_bulk_permissions'))
                ->modalDescription(t('railsky.modals.apply_bulk_permissions_description'))
                ->modalSubmitActionLabel(__('railsky.actions.apply')),

            Action::make('preview')
                ->label(t('railsky.actions.preview_changes'))
                ->action('previewChanges')
                ->color('gray'),
        ];
    }

    public function applyPermissions(): void
    {
        $data = $this->form->getState();

        if (empty($data['event_type_ids'])) {
            Notification::make()
                ->title(__('railsky.messages.no_event_types_selected'))
                ->danger()
                ->send();

            return;
        }

        DB::beginTransaction();
        try {
            $created = 0;
            $updated = 0;

            foreach ($data['event_type_ids'] as $eventTypeId) {
                $permission = FunctionMonitoringEventTypePermission::updateOrCreate(
                    [
                        'employee_function_id' => $data['employee_function_id'],
                        'monitoring_event_type_id' => $eventTypeId,
                    ],
                    [
                        'can_view' => $data['can_view'] ?? true,
                        'can_execute' => $data['can_execute'] ?? true,
                        'can_plan' => $data['can_plan'] ?? false,
                        'can_plan_for_others' => $data['can_plan_for_others'] ?? false,
                    ]
                );

                if ($permission->wasRecentlyCreated) {
                    $created++;
                } else {
                    $updated++;
                }
            }

            DB::commit();

            Notification::make()
                ->title(__('railsky.messages.permissions_applied_successfully'))
                ->body(__('railsky.messages.created_updated', ['created' => $created, 'updated' => $updated]))
                ->success()
                ->send();

            // Reset form
            $this->form->fill([
                'employee_function_id' => null,
                'event_type_ids' => [],
                'can_view' => true,
                'can_execute' => true,
                'can_plan' => false,
                'can_plan_for_others' => false,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            Notification::make()
                ->title(__('railsky.messages.error_applying_permissions'))
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function previewChanges(): void
    {
        $data = $this->form->getState();

        if (empty($data['event_type_ids'])) {
            Notification::make()
                ->title(__('railsky.messages.no_event_types_selected'))
                ->warning()
                ->send();

            return;
        }

        $function = EmployeeFunction::find($data['employee_function_id']);
        $eventTypes = MonitoringEventType::whereIn('id', $data['event_type_ids'])->get();

        $existing = FunctionMonitoringEventTypePermission::where('employee_function_id', $data['employee_function_id'])
            ->whereIn('monitoring_event_type_id', $data['event_type_ids'])
            ->count();

        $yes = __('railsky.common.yes');
        $no = __('railsky.common.no');

        $message = __('railsky.labels.function').": {$function->name}\n";
        $message .= __('railsky.labels.event_types').': '.count($eventTypes)."\n";
        $message .= __('railsky.labels.existing_permissions').": {$existing}\n";
        $message .= __('railsky.labels.new_permissions').': '.(count($eventTypes) - $existing)."\n\n";
        $message .= __('railsky.labels.permissions').":\n";
        $message .= '- '.__('railsky.labels.view').': '.(($data['can_view'] ?? true) ? $yes : $no)."\n";
        $message .= '- '.__('railsky.labels.execute').': '.(($data['can_execute'] ?? true) ? $yes : $no)."\n";
        $message .= '- '.__('railsky.labels.plan').': '.(($data['can_plan'] ?? false) ? $yes : $no)."\n";
        $message .= '- '.__('railsky.labels.plan_for_others').': '.(($data['can_plan_for_others'] ?? false) ? $yes : $no);

        Notification::make()
            ->title(__('railsky.messages.preview_event_types', ['count' => count($eventTypes)]))
            ->body($message)
            ->info()
            ->duration(10000)
            ->send();
    }
}
