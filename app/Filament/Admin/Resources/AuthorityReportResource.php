<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AuthorityReportResource\Pages;
use App\Filament\Concerns\HasActiveDivisionScope;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\AuthorityReport;
use App\Models\Employee;
use App\Models\EmployeeFunctionAssignment;
use App\Services\AuthorityReportPdfService;
use App\Services\AuthorityReportService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class AuthorityReportResource extends Resource
{
    use HasActiveDivisionScope, HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'personal_drivermanagement';

    protected static ?string $navigationModule = 'personnel';

    protected static ?string $model = AuthorityReport::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 11;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.authority_report.navigation_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function getModelLabel(): string
    {
        return __('railsky.resources.authority_report.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('railsky.resources.authority_report.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.sections.report_details'))
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->label(t('railsky.labels.employee'))
                            ->relationship('employee', 'first_name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->full_name)
                            ->searchable(['first_name', 'last_name'])
                            ->required()
                            ->live()
                            ->disabled(fn (?AuthorityReport $record) => $record !== null)
                            ->afterStateUpdated(function (callable $get, callable $set, ?AuthorityReport $record) {
                                if ($record !== null) {
                                    return; // employee/report_type are locked once a report exists, see disabled() above
                                }

                                static::updateComposedSubject($get, $set);
                            }),

                        Forms\Components\Select::make('employee_function_assignment_id')
                            ->label(t('railsky.labels.affected_function'))
                            ->helperText(t('railsky.help.affected_function'))
                            ->options(fn (callable $get) => $get('employee_id')
                                ? EmployeeFunctionAssignment::where('employee_id', $get('employee_id'))
                                    ->active()
                                    ->with('employeeFunction')
                                    ->get()
                                    ->pluck('employeeFunction.display_name', 'id')
                                    ->all()
                                : [])
                            ->nullable()
                            ->disabled(fn (?AuthorityReport $record) => $record !== null),

                        Forms\Components\Select::make('report_type')
                            ->label(t('railsky.labels.report_type'))
                            ->options([
                                AuthorityReport::TYPE_EMPLOYMENT_START => __('railsky.options.report_type.employment_start'),
                                AuthorityReport::TYPE_EMPLOYMENT_END => __('railsky.options.report_type.employment_end'),
                                AuthorityReport::TYPE_COMPETENCE_CHECK => __('railsky.options.report_type.competence_check'),
                                AuthorityReport::TYPE_INFORMAL => __('railsky.options.report_type.informal'),
                            ])
                            ->required()
                            ->live()
                            ->disabled(fn (?AuthorityReport $record) => $record !== null)
                            ->afterStateUpdated(function (callable $get, callable $set, ?AuthorityReport $record) {
                                if ($record !== null) {
                                    return;
                                }

                                static::updateComposedSubject($get, $set);
                            }),

                        Forms\Components\TextInput::make('subject')
                            ->label(t('railsky.labels.subject'))
                            ->required()
                            ->maxLength(255)
                            ->disabled(fn (?AuthorityReport $record) => $record?->is_sent),

                        Forms\Components\Textarea::make('body')
                            ->label(t('railsky.labels.message'))
                            ->rows(5)
                            ->visible(fn ($get) => $get('report_type') === AuthorityReport::TYPE_INFORMAL)
                            ->disabled(fn (?AuthorityReport $record) => $record?->is_sent),

                        Forms\Components\Textarea::make('notes')
                            ->label(t('railsky.labels.notes'))
                            ->rows(3)
                            ->helperText(t('railsky.help.notes_appear_on_pdf'))
                            ->disabled(fn (?AuthorityReport $record) => $record?->is_sent),
                    ])
                    ->columns(1),

                Section::make(__('railsky.fields.status'))
                    ->schema([
                        Forms\Components\Placeholder::make('status_name')
                            ->label(t('railsky.fields.status'))
                            ->content(fn (?AuthorityReport $record) => $record?->status_name ?? __('railsky.options.status.draft')),

                        Forms\Components\Placeholder::make('sent_at')
                            ->label(t('railsky.labels.sent_at'))
                            ->content(fn (?AuthorityReport $record) => $record?->sent_at?->format('d.m.Y H:i') ?? '-')
                            ->visible(fn (?AuthorityReport $record) => $record?->is_sent),

                        Forms\Components\Placeholder::make('thread_id')
                            ->label(t('railsky.labels.reference_id'))
                            ->content(fn (?AuthorityReport $record) => $record?->thread_id ?? '-')
                            ->visible(fn (?AuthorityReport $record) => $record?->thread_id),

                        Forms\Components\Placeholder::make('error_message')
                            ->label(t('railsky.labels.error_message'))
                            ->content(fn (?AuthorityReport $record) => $record?->error_message ?? '-')
                            ->visible(fn (?AuthorityReport $record) => $record?->status === AuthorityReport::STATUS_FAILED),
                    ])
                    ->columns(2)
                    ->visible(fn (?AuthorityReport $record) => $record !== null),
            ]);
    }

    /**
     * Recomposes the "subject" field from Meldungsart + Mitarbeitername + Führerscheinnummer
     * whenever employee_id or report_type changes while creating a new report — see
     * AuthorityReportService::generateSubject(). Only wired up for new reports: both fields are
     * disabled() once a record exists, so this never runs against an existing report.
     */
    private static function updateComposedSubject(callable $get, callable $set): void
    {
        $employeeId = $get('employee_id');
        $reportType = $get('report_type');

        if (! $employeeId || ! $reportType) {
            return;
        }

        $employee = Employee::find($employeeId);

        if (! $employee) {
            return;
        }

        $set('subject', app(AuthorityReportService::class)->generateSubject($reportType, $employee));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => static::scopeToActiveDivision($query))
            ->columns([
                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label(t('railsky.labels.employee'))
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('report_type_name')
                    ->label(t('railsky.labels.type'))
                    ->badge()
                    ->color(fn (string $state, AuthorityReport $record) => match ($record->report_type) {
                        AuthorityReport::TYPE_EMPLOYMENT_START => 'success',
                        AuthorityReport::TYPE_EMPLOYMENT_END => 'danger',
                        AuthorityReport::TYPE_COMPETENCE_CHECK => 'info',
                        AuthorityReport::TYPE_INFORMAL => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('status_name')
                    ->label(t('railsky.fields.status'))
                    ->badge()
                    ->color(fn (string $state, AuthorityReport $record) => match ($record->status) {
                        AuthorityReport::STATUS_DRAFT, AuthorityReport::STATUS_PENDING_REVIEW => 'gray',
                        AuthorityReport::STATUS_QUEUED => 'warning',
                        AuthorityReport::STATUS_SENT => 'success',
                        AuthorityReport::STATUS_FAILED => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(t('railsky.fields.created_at'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('sent_at')
                    ->label(t('railsky.labels.sent'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('retry_count')
                    ->label(t('railsky.labels.attempts'))
                    ->badge()
                    ->color('warning')
                    ->visible(fn (?AuthorityReport $record) => $record && $record->retry_count > 0)
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('report_type')
                    ->label(t('railsky.labels.report_type'))
                    ->options([
                        AuthorityReport::TYPE_EMPLOYMENT_START => __('railsky.options.report_type.start_short'),
                        AuthorityReport::TYPE_EMPLOYMENT_END => __('railsky.options.report_type.end_short'),
                        AuthorityReport::TYPE_COMPETENCE_CHECK => __('railsky.options.report_type.check_short'),
                        AuthorityReport::TYPE_INFORMAL => __('railsky.options.report_type.correspondence_short'),
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->label(t('railsky.fields.status'))
                    ->options([
                        AuthorityReport::STATUS_DRAFT => __('railsky.options.status.draft'),
                        AuthorityReport::STATUS_PENDING_REVIEW => __('railsky.options.status.pending_review'),
                        AuthorityReport::STATUS_QUEUED => __('railsky.options.status.queued'),
                        AuthorityReport::STATUS_SENT => __('railsky.options.status.sent'),
                        AuthorityReport::STATUS_FAILED => __('railsky.options.status.failed'),
                    ]),

                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('created_from')->label(t('railsky.labels.created_from')),
                        Forms\Components\DatePicker::make('created_until')->label(t('railsky.labels.created_until')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ])
            ->recordActions([
                Actions\ViewAction::make(),

                Actions\Action::make('send')
                    ->label(t('railsky.actions.send'))
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading(t('railsky.modals.send_report'))
                    ->modalDescription(fn (AuthorityReport $record) => __('railsky.modals.send_report_description', [
                        'employee' => $record->employee->full_name,
                        'email' => $record->email_to,
                    ]))
                    ->action(function (AuthorityReport $record, AuthorityReportService $service) {
                        try {
                            $service->queueReport($record, Auth::user());

                            Notification::make()
                                ->success()
                                ->title(__('railsky.messages.report_being_sent'))
                                ->body(__('railsky.messages.report_queued'))
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->danger()
                                ->title(__('railsky.messages.send_error'))
                                ->body($e->getMessage())
                                ->send();
                        }
                    })
                    ->visible(fn (AuthorityReport $record) => $record->canSend()),

                Actions\Action::make('preview_pdf')
                    ->label(t('railsky.actions.pdf_preview'))
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->action(function (AuthorityReport $record) {
                        $pdfService = app(AuthorityReportPdfService::class);
                        $pdfPath = $pdfService->generatePdf($record, Auth::user());

                        // Store path for later download/send
                        $record->update(['pdf_path' => $pdfPath]);

                        // Redirect to PDF download
                        return redirect()->route('authority-report.download-pdf', $record);
                    })
                    ->visible(fn (AuthorityReport $record) => ! $record->is_sent && $record->is_formal),

                Actions\Action::make('download_pdf')
                    ->label(t('railsky.actions.download_pdf'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->url(fn (AuthorityReport $record) => route('authority-report.download-pdf', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (AuthorityReport $record) => $record->pdf_path && file_exists(storage_path('app/'.$record->pdf_path))),

                Actions\EditAction::make()
                    ->visible(fn (AuthorityReport $record) => ! $record->is_sent),

                Actions\DeleteAction::make()
                    ->visible(fn (AuthorityReport $record) => ! $record->is_sent),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('30s'); // Auto-refresh every 30 seconds
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAuthorityReports::route('/'),
            'create' => Pages\CreateAuthorityReport::route('/create'),
            'view' => Pages\ViewAuthorityReport::route('/{record}'),
            'edit' => Pages\EditAuthorityReport::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['employee', 'additionalCertificate', 'sentByUser']);
    }

    public static function getNavigationBadge(): ?string
    {
        $draftCount = static::scopeToActiveDivision(static::getEloquentQuery())
            ->whereIn('status', [AuthorityReport::STATUS_DRAFT, AuthorityReport::STATUS_PENDING_REVIEW])
            ->count();

        return $draftCount > 0 ? (string) $draftCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
