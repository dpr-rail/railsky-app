<?php

namespace App\Filament\Admin\Pages;

use App\Models\AuthorityReport;
use App\Models\Employee;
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
use Illuminate\Support\Facades\Auth;

class InformalCorrespondence extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.admin.pages.informal-correspondence';

    protected static ?int $navigationSort = 99;

    public static function getNavigationIcon(): string
    {
        return 'heroicon-o-chat-bubble-left-right';
    }

    public static function getNavigationLabel(): string
    {
        return 'Informelle Korrespondenz';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Personalmanagement';
    }

    public function getTitle(): string
    {
        return 'Informelle Korrespondenz mit Behörden';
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
            ->schema([
                Section::make('Neue Nachricht')
                    ->schema([
                        Select::make('employee_id')
                            ->label('Mitarbeiter')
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
                            ->label('Antwort auf')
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
                            ->helperText('Lassen Sie dieses Feld leer, um eine neue Konversation zu starten.'),

                        TextInput::make('subject')
                            ->label('Betreff')
                            ->required()
                            ->maxLength(255),

                        Textarea::make('body')
                            ->label('Nachricht')
                            ->required()
                            ->rows(8),

                        Textarea::make('notes')
                            ->label('Interne Notizen')
                            ->rows(3)
                            ->helperText('Diese Notizen sind nur intern sichtbar und werden nicht in der E-Mail mitgesendet.'),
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

            $settings = current_tenant()->authorityReportSettings;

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
                ->title('Nachricht erstellt')
                ->body('Die informelle Korrespondenz wurde als Entwurf gespeichert.')
                ->send();

            // Reset form
            $this->form->fill();

            // Redirect to view the report
            $this->redirect(route('filament.admin.resources.authority-reports.view', ['record' => $report->id]));

        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Fehler')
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
            \Filament\Actions\Action::make('create')
                ->label('Als Entwurf speichern')
                ->action('create')
                ->color('primary'),
        ];
    }

    public function getExistingThreads(): \Illuminate\Database\Eloquent\Collection
    {
        if (! $this->data['employee_id'] ?? null) {
            return new \Illuminate\Database\Eloquent\Collection;
        }

        return AuthorityReport::where('employee_id', $this->data['employee_id'])
            ->where('report_type', AuthorityReport::TYPE_INFORMAL)
            ->whereNull('parent_id') // Only show root messages
            ->with('employee')
            ->orderBy('created_at', 'desc')
            ->get();
    }
}
