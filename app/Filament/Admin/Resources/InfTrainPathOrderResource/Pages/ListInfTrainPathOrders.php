<?php

namespace App\Filament\Admin\Resources\InfTrainPathOrderResource\Pages;

use App\Filament\Admin\Resources\InfTrainPathOrderResource;
use App\Mail\BuchfahrplanCombinedMail;
use App\Models\EmailLog;
use App\Models\InfTrainPath;
use App\Models\InfTrainPathOperatingDay;
use App\Services\InfLineAccessService;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Mail;

class ListInfTrainPathOrders extends ListRecords
{
    protected static string $resource = InfTrainPathOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
            $this->buildDayExportAction(),
            $this->buildDayExportByOperatorAction(),
        ];
    }

    // -------------------------------------------------------------------------
    // Helper: determine available operating dates for the active line
    // -------------------------------------------------------------------------

    private function getDateOptions(): array
    {
        $lineId = app(InfLineAccessService::class)->getActiveLine()?->id;

        if (! $lineId) {
            return [];
        }

        return InfTrainPathOperatingDay::whereHas(
            'trainPath',
            fn ($q) => $q->where('line_id', $lineId)
                ->whereIn('status', [InfTrainPath::STATUS_DRAFT, InfTrainPath::STATUS_CONFIRMED])
        )
            ->pluck('operating_date')
            ->map(fn ($d) => is_string($d) ? $d : $d->format('Y-m-d'))
            ->unique()
            ->sort()
            ->mapWithKeys(fn ($d) => [$d => Carbon::parse($d)->translatedFormat('D, d.m.Y')])
            ->toArray();
    }

    /**
     * Load train path IDs for the active line on a given date.
     *
     * @return int[]
     */
    private function getTrainPathIds(string $date): array
    {
        $lineId = app(InfLineAccessService::class)->getActiveLine()?->id;

        if (! $lineId) {
            return [];
        }

        return InfTrainPath::where('line_id', $lineId)
            ->whereIn('status', [InfTrainPath::STATUS_DRAFT, InfTrainPath::STATUS_CONFIRMED])
            ->whereHas('operatingDays', fn ($q) => $q->where('operating_date', $date))
            ->pluck('id')
            ->toArray();
    }

    // -------------------------------------------------------------------------
    // Action 1: Tagesexport (Download or E-Mail, with optional Bildfahrplan)
    // -------------------------------------------------------------------------

    private function buildDayExportAction(): Actions\Action
    {
        return Actions\Action::make('day_export')
            ->label('Tagesexport')
            ->icon('heroicon-o-calendar-days')
            ->color('info')
            ->modalHeading('Tagesexport')
            ->modalSubmitActionLabel('Exportieren / Senden')
            ->form(function () {
                $dateOptions = $this->getDateOptions();

                return [
                    Forms\Components\Select::make('operating_date')
                        ->label('Verkehrstag')
                        ->options($dateOptions)
                        ->required()
                        ->searchable()
                        ->helperText(empty($dateOptions) ? '⚠ Keine aktive Linie oder keine Trassen gefunden.' : null),

                    Forms\Components\Toggle::make('include_overview')
                        ->label('Übersichtsseite voranstellen')
                        ->default(true),

                    Forms\Components\Radio::make('bildfahrplan_mode')
                        ->label('Bildfahrplan')
                        ->options([
                            'none' => 'Kein Bildfahrplan',
                            'combined' => 'Bildfahrplan als erste Seite einbetten',
                            'separate' => 'Bildfahrplan als separate PDF-Datei',
                        ])
                        ->default('none')
                        ->live(),

                    Forms\Components\Radio::make('action_type')
                        ->label('Aktion')
                        ->options([
                            'download' => 'Herunterladen',
                            'email' => 'Per E-Mail senden',
                        ])
                        ->default('download')
                        ->live(),

                    // ── E-Mail fields (visible only when action_type = email) ──
                    Forms\Components\CheckboxList::make('fixed_recipients')
                        ->label('Feste Empfänger')
                        ->options(function () {
                            $tenant = tenancy()->tenant;
                            $recipients = $tenant?->timetable_recipients ?? [];

                            return collect($recipients)
                                ->mapWithKeys(fn ($r) => [
                                    $r['email'] => "{$r['name']} <{$r['email']}>",
                                ])
                                ->toArray();
                        })
                        ->default(function () {
                            $tenant = tenancy()->tenant;
                            $recipients = $tenant?->timetable_recipients ?? [];

                            return collect($recipients)->pluck('email')->toArray();
                        })
                        ->visible(fn (Get $get) => $get('action_type') === 'email'),

                    Forms\Components\TextInput::make('extra_email')
                        ->label('Zusätzliche E-Mail-Adresse')
                        ->email()
                        ->placeholder('zusaetzlich@beispiel.de')
                        ->visible(fn (Get $get) => $get('action_type') === 'email'),

                    Forms\Components\Textarea::make('message')
                        ->label('Nachricht (optional)')
                        ->rows(3)
                        ->visible(fn (Get $get) => $get('action_type') === 'email'),
                ];
            })
            ->action(function (array $data, \Livewire\Component $livewire) {
                $line = app(InfLineAccessService::class)->getActiveLine();

                if (! $line) {
                    Notification::make()
                        ->danger()
                        ->title('Keine aktive Linie')
                        ->body('Bitte zuerst eine Linie auswählen.')
                        ->send();

                    return;
                }

                $date = $data['operating_date'];
                $includeOverview = (bool) ($data['include_overview'] ?? true);
                $bildMode = $data['bildfahrplan_mode'] ?? 'none';
                $actionType = $data['action_type'] ?? 'download';
                $ids = $this->getTrainPathIds($date);

                if (empty($ids)) {
                    Notification::make()
                        ->warning()
                        ->title('Keine Trassen')
                        ->body('Für den gewählten Verkehrstag wurden keine Trassen gefunden.')
                        ->send();

                    return;
                }

                if ($actionType === 'download') {
                    $urlParams = array_filter([
                        'trains' => implode(',', $ids),
                        'date' => $date,
                        'overview' => $includeOverview ? '1' : null,
                        // 'combined' embeds Bildfahrplan inline as first page
                        'bildfahrplan' => $bildMode === 'combined' ? '1' : null,
                        'line_id' => $bildMode === 'combined' ? $line->id : null,
                    ]);
                    $livewire->redirect(
                        route('timetable.buchfahrplan.trains.pdf', $urlParams),
                        navigate: false
                    );

                    // 'separate' → show notification with direct download link for Bildfahrplan
                    if ($bildMode === 'separate') {
                        $bfUrl = route('timetable.bildfahrplan.pdf', [
                            'lineId' => $line->id,
                            'date' => $date,
                        ]);
                        Notification::make()
                            ->info()
                            ->title('Bildfahrplan bereit')
                            ->body('Der Buchfahrplan-Download startet. Klicken Sie den Button für den Bildfahrplan.')
                            ->actions([
                                Actions\Action::make('download_bf')
                                    ->label('Bildfahrplan herunterladen')
                                    ->url($bfUrl)
                                    ->openUrlInNewTab(),
                            ])
                            ->persistent()
                            ->send();
                    }

                    return;
                }

                // ── E-Mail send ──────────────────────────────────────────────
                $fixedEmails = $data['fixed_recipients'] ?? [];
                $extraEmail = trim($data['extra_email'] ?? '');
                $message = $data['message'] ?? '';

                $recipients = collect($fixedEmails)
                    ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
                    ->toArray();

                if ($extraEmail && filter_var($extraEmail, FILTER_VALIDATE_EMAIL)) {
                    $recipients[] = $extraEmail;
                }

                if (empty($recipients)) {
                    Notification::make()
                        ->warning()
                        ->title('Keine Empfänger')
                        ->body('Bitte mindestens eine E-Mail-Adresse angeben.')
                        ->send();

                    return;
                }

                $sentCount = 0;
                $dateSlug = str_replace('-', '', $date);

                foreach ($recipients as $email) {
                    try {
                        Mail::to($email)->send(new BuchfahrplanCombinedMail(
                            trainPathIds: $ids,
                            dateFilter: $date,
                            customMessage: $message,
                            includeOverview: $includeOverview,
                            lineId: $line->id,
                            bildfahrplanMode: $bildMode,
                        ));

                        $attachmentNames = ["Buchfahrplan_{$dateSlug}.pdf"];
                        if ($bildMode === 'separate') {
                            $attachmentNames[] = "Bildfahrplan_{$dateSlug}.pdf";
                        }

                        EmailLog::record(
                            subject: 'Buchfahrplan Tagesexport '.Carbon::parse($date)->format('d.m.Y'),
                            recipientEmail: $email,
                            mailatableType: BuchfahrplanCombinedMail::class,
                            attachmentNames: $attachmentNames,
                        );

                        $sentCount++;
                    } catch (\Throwable $e) {
                        EmailLog::recordFailure(
                            subject: 'Buchfahrplan Tagesexport '.Carbon::parse($date)->format('d.m.Y'),
                            recipientEmail: $email,
                            errorMessage: $e->getMessage(),
                            mailatableType: BuchfahrplanCombinedMail::class,
                        );
                    }
                }

                Notification::make()
                    ->success()
                    ->title("{$sentCount} ".($sentCount === 1 ? 'Mail' : 'Mails').' versandt')
                    ->send();
            });
    }

    // -------------------------------------------------------------------------
    // Action 2: Tagesexport nach Kunden (grouped by EVU)
    // -------------------------------------------------------------------------

    private function buildDayExportByOperatorAction(): Actions\Action
    {
        return Actions\Action::make('day_export_by_operator')
            ->label('Tagesexport nach Kunden')
            ->icon('heroicon-o-building-office')
            ->color('warning')
            ->modalHeading('Tagesexport nach Kunden (EVU)')
            ->modalSubmitActionLabel('E-Mails senden')
            ->form(function () {
                $dateOptions = $this->getDateOptions();

                return [
                    Forms\Components\Select::make('operating_date')
                        ->label('Verkehrstag')
                        ->options($dateOptions)
                        ->required()
                        ->searchable()
                        ->helperText(empty($dateOptions) ? '⚠ Keine aktive Linie oder keine Trassen gefunden.' : null),

                    Forms\Components\Toggle::make('include_overview')
                        ->label('Übersichtsseite voranstellen')
                        ->default(true),

                    Forms\Components\Toggle::make('send_bildfahrplan')
                        ->label('Bildfahrplan als separaten Anhang mitsenden')
                        ->default(false),

                    Forms\Components\Textarea::make('message')
                        ->label('Nachricht an alle Kunden (optional)')
                        ->rows(3),
                ];
            })
            ->action(function (array $data) {
                $line = app(InfLineAccessService::class)->getActiveLine();

                if (! $line) {
                    Notification::make()
                        ->danger()
                        ->title('Keine aktive Linie')
                        ->body('Bitte zuerst eine Linie auswählen.')
                        ->send();

                    return;
                }

                $date = $data['operating_date'];
                $includeOverview = (bool) ($data['include_overview'] ?? true);
                $sendBildfahrplan = (bool) ($data['send_bildfahrplan'] ?? false);
                $message = $data['message'] ?? '';
                $bildMode = $sendBildfahrplan ? 'separate' : 'none';

                // Load all train paths for this date on the active line
                $paths = InfTrainPath::where('line_id', $line->id)
                    ->whereIn('status', [InfTrainPath::STATUS_DRAFT, InfTrainPath::STATUS_CONFIRMED])
                    ->whereHas('operatingDays', fn ($q) => $q->where('operating_date', $date))
                    ->with(['railwayOperator', 'order.railwayOperator'])
                    ->get();

                if ($paths->isEmpty()) {
                    Notification::make()
                        ->warning()
                        ->title('Keine Trassen')
                        ->body('Für den gewählten Verkehrstag wurden keine Trassen gefunden.')
                        ->send();

                    return;
                }

                // Group by effective operator
                $grouped = $paths->groupBy(function (InfTrainPath $path) {
                    return $path->railway_operator_id
                        ?? $path->order?->railway_operator_id
                        ?? 'unknown';
                });

                $sentCount = 0;
                $skippedOperators = [];
                $dateSlug = str_replace('-', '', $date);

                foreach ($grouped as $operatorKey => $groupedPaths) {
                    $operator = $groupedPaths->first()->railwayOperator
                        ?? $groupedPaths->first()->order?->railwayOperator;

                    $operatorName = $operator?->name ?? 'Unbekannt';
                    $operatorEmail = $operator?->contact_email ?? null;

                    if (! $operatorEmail || ! filter_var($operatorEmail, FILTER_VALIDATE_EMAIL)) {
                        $skippedOperators[] = $operatorName;

                        continue;
                    }

                    $groupIds = $groupedPaths->pluck('id')->toArray();

                    try {
                        Mail::to($operatorEmail)->send(new BuchfahrplanCombinedMail(
                            trainPathIds: $groupIds,
                            dateFilter: $date,
                            customMessage: $message,
                            operatorName: $operatorName,
                            includeOverview: $includeOverview,
                            lineId: $line->id,
                            bildfahrplanMode: $bildMode,
                        ));

                        $attachmentNames = ["Buchfahrplan_{$dateSlug}.pdf"];
                        if ($sendBildfahrplan) {
                            $attachmentNames[] = "Bildfahrplan_{$dateSlug}.pdf";
                        }

                        EmailLog::record(
                            subject: 'Buchfahrplan Tagesexport '.Carbon::parse($date)->format('d.m.Y')." – {$operatorName}",
                            recipientEmail: $operatorEmail,
                            recipientName: $operatorName,
                            mailatableType: BuchfahrplanCombinedMail::class,
                            attachmentNames: $attachmentNames,
                        );

                        $sentCount++;
                    } catch (\Throwable $e) {
                        EmailLog::recordFailure(
                            subject: 'Buchfahrplan Tagesexport '.Carbon::parse($date)->format('d.m.Y')." – {$operatorName}",
                            recipientEmail: $operatorEmail,
                            errorMessage: $e->getMessage(),
                            mailatableType: BuchfahrplanCombinedMail::class,
                        );
                        $skippedOperators[] = "{$operatorName} (Fehler)";
                    }
                }

                Notification::make()
                    ->success()
                    ->title("{$sentCount} ".($sentCount === 1 ? 'Mail' : 'Mails').' versandt')
                    ->send();

                if (! empty($skippedOperators)) {
                    Notification::make()
                        ->warning()
                        ->title('Übersprungen (keine E-Mail):')
                        ->body(implode(', ', $skippedOperators))
                        ->persistent()
                        ->send();
                }
            });
    }
}
