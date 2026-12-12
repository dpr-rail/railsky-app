<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\AuthorityReport;
use App\Models\Employee;
use App\Models\Settings;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class InformalCorrespondence extends Page implements HasForms
{
    use HasModuleAccess, InteractsWithForms;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected string $view = 'filament.admin.pages.informal-correspondence';

    protected static ?int $navigationSort = 99;

    public static function getNavigationIcon(): string
    {
        return 'heroicon-o-chat-bubble-left-right';
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.pages.informal_correspondence.navigation_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return current_module_context() === 'personnel';
    }

    public function getTitle(): string
    {
        return __('railsky.pages.informal_correspondence.title');
    }

    public ?array $data = [];

    public ?int $selectedThreadId = null;

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('railsky.sections.new_message'))
                    ->schema([
                        Select::make('employee_id')
                            ->label(t('railsky.labels.employee'))
                            ->options(function () {
                                return Employee::query()
                                    ->get()
                                    ->mapWithKeys(fn ($employee) => [
                                        $employee->id => "{$employee->employee_number} - {$employee->full_name}",
                                    ]);
                            })
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state) {
                                if ($state) {
                                    $this->loadEmployeeThreads($state);
                                }
                            }),

                        Select::make('parent_id')
                            ->label(t('railsky.labels.reply_to'))
                            ->options(function (Get $get) {
                                $employeeId = $get('employee_id');
                                if (! $employeeId) {
                                    return [];
                                }

                                return AuthorityReport::where('employee_id', $employeeId)
                                    ->where('report_type', AuthorityReport::TYPE_INFORMAL)
                                    ->whereNotNull('thread_id')
                                    ->get()
                                    ->mapWithKeys(fn ($report) => [
                                        $report->id => "[{$report->thread_id}] {$report->subject} ({$report->created_at->format('d.m.Y')})",
                                    ]);
                            })
                            ->helperText(t('railsky.help.leave_empty_for_new_conversation')),

                        TextInput::make('subject')
                            ->label(t('railsky.labels.subject'))
                            ->required()
                            ->maxLength(255),

                        Textarea::make('body')
                            ->label(t('railsky.labels.message'))
                            ->required()
                            ->rows(8),

                        Textarea::make('notes')
                            ->label(t('railsky.labels.internal_notes'))
                            ->rows(3)
                            ->helperText(t('railsky.help.internal_notes_not_in_email')),
                    ])
                    ->columns(1),
            ])
            ->statePath('data');
    }

    public function create(): void
    {
        $data = $this->form->getState();

        try {
            // Generate thread_id if this is a new conversation
            $threadId = null;
            if ($data['parent_id']) {
                $parentReport = AuthorityReport::find($data['parent_id']);
                $threadId = $parentReport->thread_id;
            }

            $settings = Settings::current()->authorityReportSettings;

            $report = AuthorityReport::create([
                'employee_id' => $data['employee_id'],
                'report_type' => AuthorityReport::TYPE_INFORMAL,
                'status' => AuthorityReport::STATUS_DRAFT,
                'subject' => $data['subject'],
                'body' => $data['body'],
                'notes' => $data['notes'] ?? null,
                'parent_id' => $data['parent_id'] ?? null,
                'thread_id' => $threadId,
                'email_to' => $settings->authority_email ?? null,
                'email_from' => Auth::user()->email,
                'created_by_user_id' => Auth::id(),
            ]);

            // Generate thread_id if this is a new conversation
            if (! $threadId) {
                $report->thread_id = $report->generateThreadId();
                $report->save();
            }

            Notification::make()
                ->success()
                ->title(__('railsky.messages.message_created'))
                ->body(__('railsky.messages.informal_correspondence_saved_as_draft'))
                ->send();

            // Reset form
            $this->form->fill();

            // Redirect to view the report
            $this->redirect(route('filament.admin.resources.authority-reports.view', ['record' => $report->id]));

        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title(__('railsky.messages.error'))
                ->body($e->getMessage())
                ->send();
        }
    }

    protected function loadEmployeeThreads(int $employeeId): void
    {
        // This method can be extended to load and display existing threads
        $this->selectedThreadId = $employeeId;
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('create')
                ->label(t('railsky.actions.save_as_draft'))
                ->action('create')
                ->color('primary'),
        ];
    }

    public function getExistingThreads(): Collection
    {
        if (! $this->data['employee_id'] ?? null) {
            return new Collection;
        }

        return AuthorityReport::where('employee_id', $this->data['employee_id'])
            ->where('report_type', AuthorityReport::TYPE_INFORMAL)
            ->whereNull('parent_id') // Only show root messages
            ->with('employee')
            ->orderBy('created_at', 'desc')
            ->get();
    }
}
