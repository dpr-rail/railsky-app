<?php

namespace App\Filament\Admin\Pages;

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
    use InteractsWithForms;

    protected string $view = 'filament.admin.pages.bulk-permission-management';

    protected static ?int $navigationSort = 101;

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
        return __('railsky.navigation.administration');
    }

    public static function getNavigationLabel(): string
    {
        return 'Bulk Permissions';
    }

    public function form(\Filament\Schemas\Schema $schema): \Filament\Schemas\Schema
    {
        return $schema
            ->components($this->getFormSchema());
    }

    protected function getFormSchema(): array
    {
        return [
            Section::make('Function Selection')
                ->description('Select the employee function to assign permissions to')
                ->schema([
                    Select::make('employee_function_id')
                        ->label('Employee Function')
                        ->options(EmployeeFunction::all()->pluck('name', 'id'))
                        ->searchable()
                        ->required()
                        ->live(),
                ]),

            Section::make('Event Types')
                ->description('Select all event types to apply permissions to')
                ->schema([
                    CheckboxList::make('event_type_ids')
                        ->label('Monitoring Event Types')
                        ->options(MonitoringEventType::all()->pluck('name', 'id'))
                        ->columns(2)
                        ->searchable()
                        ->required(),
                ]),

            Section::make('Permissions')
                ->description('Configure the permissions to apply')
                ->schema([
                    Toggle::make('can_view')
                        ->label('Can View Events')
                        ->default(true)
                        ->inline(false),
                    Toggle::make('can_execute')
                        ->label('Can Execute Events')
                        ->default(true)
                        ->inline(false),
                    Toggle::make('can_plan')
                        ->label('Can Plan Events')
                        ->default(false)
                        ->inline(false),
                    Toggle::make('can_plan_for_others')
                        ->label('Can Plan for Others')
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
                ->label('Apply Permissions')
                ->action('applyPermissions')
                ->requiresConfirmation()
                ->modalHeading('Apply Bulk Permissions')
                ->modalDescription('This will create or update permissions for the selected function and event types. Existing permissions will be updated.')
                ->modalSubmitActionLabel('Apply'),

            Action::make('preview')
                ->label('Preview Changes')
                ->action('previewChanges')
                ->color('gray'),
        ];
    }

    public function applyPermissions(): void
    {
        $data = $this->form->getState();

        if (empty($data['event_type_ids'])) {
            Notification::make()
                ->title('No event types selected')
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
                ->title('Permissions Applied Successfully')
                ->body("Created: {$created}, Updated: {$updated}")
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
                ->title('Error Applying Permissions')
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
                ->title('No event types selected')
                ->warning()
                ->send();

            return;
        }

        $function = EmployeeFunction::find($data['employee_function_id']);
        $eventTypes = MonitoringEventType::whereIn('id', $data['event_type_ids'])->get();

        $existing = FunctionMonitoringEventTypePermission::where('employee_function_id', $data['employee_function_id'])
            ->whereIn('monitoring_event_type_id', $data['event_type_ids'])
            ->count();

        $message = "Function: {$function->name}\n";
        $message .= "Event Types: ".count($eventTypes)."\n";
        $message .= "Existing Permissions: {$existing}\n";
        $message .= "New Permissions: ".(count($eventTypes) - $existing)."\n\n";
        $message .= "Permissions:\n";
        $message .= "- View: ".(($data['can_view'] ?? true) ? 'Yes' : 'No')."\n";
        $message .= "- Execute: ".(($data['can_execute'] ?? true) ? 'Yes' : 'No')."\n";
        $message .= "- Plan: ".(($data['can_plan'] ?? false) ? 'Yes' : 'No')."\n";
        $message .= "- Plan for Others: ".(($data['can_plan_for_others'] ?? false) ? 'Yes' : 'No');

        Notification::make()
            ->title('Preview: '.count($eventTypes).' Event Types')
            ->body($message)
            ->info()
            ->duration(10000)
            ->send();
    }
}
