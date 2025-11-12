<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Concerns\HasSubscriptionAccess;
use App\Filament\Admin\Resources\AuthorityReportResource\Pages;
use App\Models\AuthorityReport;
use App\Services\AuthorityReportService;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Actions;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Builder;
use BackedEnum;
use UnitEnum;

class AuthorityReportResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = AuthorityReport::class;
    protected static ?string $requiredModule = 'personal_management';
    protected static ?string $requiredFeature = 'personal_drivermanagement';

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-document-text';

    protected static UnitEnum|string|null $navigationGroup = 'Personalmanagement';

    protected static ?string $navigationLabel = 'Behördenmeldungen';

    protected static ?int $navigationSort = 98;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Meldungsdetails')
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->label('Mitarbeiter')
                            ->relationship('employee', 'first_name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->full_name)
                            ->searchable(['first_name', 'last_name'])
                            ->required()
                            ->disabled(fn (?AuthorityReport $record) => $record !== null),

                        Forms\Components\Select::make('report_type')
                            ->label('Meldungstyp')
                            ->options([
                                AuthorityReport::TYPE_EMPLOYMENT_START => 'Aufnahme einer Beschäftigung',
                                AuthorityReport::TYPE_EMPLOYMENT_END => 'Beendigung einer Beschäftigung',
                                AuthorityReport::TYPE_COMPETENCE_CHECK => 'Überprüfung der Fachkenntnisse',
                                AuthorityReport::TYPE_INFORMAL => 'Informelle Korrespondenz',
                            ])
                            ->required()
                            ->disabled(fn (?AuthorityReport $record) => $record !== null),

                        Forms\Components\TextInput::make('subject')
                            ->label('Betreff')
                            ->required()
                            ->maxLength(255)
                            ->disabled(fn (?AuthorityReport $record) => $record?->is_sent),

                        Forms\Components\Textarea::make('body')
                            ->label('Nachricht')
                            ->rows(5)
                            ->visible(fn ($get) => $get('report_type') === AuthorityReport::TYPE_INFORMAL)
                            ->disabled(fn (?AuthorityReport $record) => $record?->is_sent),

                        Forms\Components\Textarea::make('notes')
                            ->label('Anmerkungen')
                            ->rows(3)
                            ->helperText('Diese Anmerkungen erscheinen auf der PDF und in der Email')
                            ->disabled(fn (?AuthorityReport $record) => $record?->is_sent),
                    ])
                    ->columns(1),

                Section::make('Status')
                    ->schema([
                        Forms\Components\Placeholder::make('status_name')
                            ->label('Status')
                            ->content(fn (?AuthorityReport $record) => $record?->status_name ?? 'Entwurf'),

                        Forms\Components\Placeholder::make('sent_at')
                            ->label('Versendet am')
                            ->content(fn (?AuthorityReport $record) => $record?->sent_at?->format('d.m.Y H:i') ?? '-')
                            ->visible(fn (?AuthorityReport $record) => $record?->is_sent),

                        Forms\Components\Placeholder::make('thread_id')
                            ->label('Referenz-ID')
                            ->content(fn (?AuthorityReport $record) => $record?->thread_id ?? '-')
                            ->visible(fn (?AuthorityReport $record) => $record?->thread_id),

                        Forms\Components\Placeholder::make('error_message')
                            ->label('Fehlermeldung')
                            ->content(fn (?AuthorityReport $record) => $record?->error_message ?? '-')
                            ->visible(fn (?AuthorityReport $record) => $record?->status === AuthorityReport::STATUS_FAILED),
                    ])
                    ->columns(2)
                    ->visible(fn (?AuthorityReport $record) => $record !== null),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label('Mitarbeiter')
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('report_type_name')
                    ->label('Typ')
                    ->badge()
                    ->color(fn (string $state, AuthorityReport $record) => match ($record->report_type) {
                        AuthorityReport::TYPE_EMPLOYMENT_START => 'success',
                        AuthorityReport::TYPE_EMPLOYMENT_END => 'danger',
                        AuthorityReport::TYPE_COMPETENCE_CHECK => 'info',
                        AuthorityReport::TYPE_INFORMAL => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('status_name')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state, AuthorityReport $record) => match ($record->status) {
                        AuthorityReport::STATUS_DRAFT, AuthorityReport::STATUS_PENDING_REVIEW => 'gray',
                        AuthorityReport::STATUS_QUEUED => 'warning',
                        AuthorityReport::STATUS_SENT => 'success',
                        AuthorityReport::STATUS_FAILED => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Erstellt')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('sent_at')
                    ->label('Versendet')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('retry_count')
                    ->label('Versuche')
                    ->badge()
                    ->color('warning')
                    ->visible(fn (?AuthorityReport $record) => $record && $record->retry_count > 0)
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('report_type')
                    ->label('Meldungstyp')
                    ->options([
                        AuthorityReport::TYPE_EMPLOYMENT_START => 'Aufnahme',
                        AuthorityReport::TYPE_EMPLOYMENT_END => 'Beendigung',
                        AuthorityReport::TYPE_COMPETENCE_CHECK => 'Überprüfung',
                        AuthorityReport::TYPE_INFORMAL => 'Korrespondenz',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        AuthorityReport::STATUS_DRAFT => 'Entwurf',
                        AuthorityReport::STATUS_PENDING_REVIEW => 'In Bearbeitung',
                        AuthorityReport::STATUS_QUEUED => 'Wird versendet',
                        AuthorityReport::STATUS_SENT => 'Versendet',
                        AuthorityReport::STATUS_FAILED => 'Fehlgeschlagen',
                    ]),

                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('created_from')->label('Erstellt von'),
                        Forms\Components\DatePicker::make('created_until')->label('Erstellt bis'),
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
            ->actions([
                Actions\ViewAction::make(),

                Actions\Action::make('send')
                    ->label('Absenden')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Meldung absenden')
                    ->modalDescription(fn (AuthorityReport $record) =>
                        "Möchten Sie die Meldung für {$record->employee->full_name} wirklich an {$record->email_to} senden?"
                    )
                    ->action(function (AuthorityReport $record, AuthorityReportService $service) {
                        try {
                            $service->queueReport($record, Auth::user());

                            Notification::make()
                                ->success()
                                ->title('Meldung wird versendet')
                                ->body('Die Meldung wurde in die Warteschlange eingereiht.')
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->danger()
                                ->title('Fehler beim Versenden')
                                ->body($e->getMessage())
                                ->send();
                        }
                    })
                    ->visible(fn (AuthorityReport $record) => $record->canSend()),

                Actions\Action::make('preview_pdf')
                    ->label('PDF Vorschau')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->action(function (AuthorityReport $record) {
                        $pdfService = app(\App\Services\AuthorityReportPdfService::class);
                        $pdfPath = $pdfService->generatePdf($record, Auth::user());

                        // Store path for later download/send
                        $record->update(['pdf_path' => $pdfPath]);

                        // Redirect to PDF download
                        return redirect()->route('authority-report.download-pdf', $record);
                    })
                    ->visible(fn (AuthorityReport $record) => !$record->is_sent && $record->is_formal),

                Actions\Action::make('download_pdf')
                    ->label('PDF herunterladen')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->url(fn (AuthorityReport $record) => route('authority-report.download-pdf', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (AuthorityReport $record) => $record->pdf_path && file_exists(storage_path('app/' . $record->pdf_path))),

                Actions\EditAction::make()
                    ->visible(fn (AuthorityReport $record) => !$record->is_sent),

                Actions\DeleteAction::make()
                    ->visible(fn (AuthorityReport $record) => !$record->is_sent),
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
        // Multi-database tenancy - no tenant_id needed
        $draftCount = AuthorityReport::whereIn('status', [AuthorityReport::STATUS_DRAFT, AuthorityReport::STATUS_PENDING_REVIEW])
            ->count();

        return $draftCount > 0 ? (string) $draftCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
