<?php

namespace App\Filament\Admin\Resources\InfTrainPathOrderResource\Pages;

use App\Filament\Admin\Resources\InfTrainPathOrderResource;
use App\Mail\BuchfahrplanCombinedMail;
use App\Models\EmailLog;
use App\Models\InfLine;
use App\Models\InfTrainPath;
use App\Models\InfTrainPathOperatingDay;
use App\Models\InfTrainPathOrder;
use App\Models\Settings;
use App\Services\InfLineAccessService;
use App\Services\ReservailSyncService;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;

class ListInfTrainPathOrders extends ListRecords
{
    protected static string $resource = InfTrainPathOrderResource::class;

    protected string $view = 'filament.admin.resources.inf-train-path-order-resource.pages.list-inf-train-path-orders';

    public array $lineStats = [];

    public string $listViewMode = 'grouped';

    // Modal state for inline order actions
    public ?int $modalOrderId = null;

    public string $modalType = ''; // 'reject' | 'buchfahrplan'

    public string $modalComment = '';

    public function mount(): void
    {
        parent::mount();
        $this->loadLineStats();
    }

    public function setListViewMode(string $mode): void
    {
        $this->listViewMode = $mode;
    }

    public function getGroupedOrders(): array
    {
        $lineId = app(InfLineAccessService::class)->getActiveLine()?->id;
        if (! $lineId) {
            return [];
        }

        $orders = InfTrainPathOrder::where('line_id', $lineId)
            ->with([
                'railwayOperator',
                'trainPaths' => fn ($q) => $q->orderBy('train_number'),
                'trainPaths.stops' => fn ($q) => $q->orderBy('sort_order'),
                'trainPaths.stops.element',
                'trainPaths.operatingDays',
            ])
            ->orderByRaw("CASE status
                WHEN 'open' THEN 0
                WHEN 'offered' THEN 1
                WHEN 'partially_confirmed' THEN 2
                WHEN 'confirmed' THEN 3
                WHEN 'rejected' THEN 4
                WHEN 'cancelled' THEN 5
                ELSE 6 END")
            ->orderBy('created_at', 'desc')
            ->get();

        $statusOrder = [
            InfTrainPathOrder::STATUS_OPEN,
            InfTrainPathOrder::STATUS_OFFERED,
            InfTrainPathOrder::STATUS_PARTIALLY_CONFIRMED,
            InfTrainPathOrder::STATUS_CONFIRMED,
            InfTrainPathOrder::STATUS_REJECTED,
            InfTrainPathOrder::STATUS_CANCELLED,
        ];

        $grouped = [];
        foreach ($statusOrder as $status) {
            $statusOrders = $orders->where('status', $status);
            if ($statusOrders->isEmpty()) {
                continue;
            }
            $grouped[$status] = $statusOrders->values();
        }

        return $grouped;
    }

    public function openOrderModal(int $orderId, string $type): void
    {
        $this->modalOrderId = $orderId;
        $this->modalType = $type;
        $this->modalComment = '';
    }

    public function closeOrderModal(): void
    {
        $this->modalOrderId = null;
        $this->modalType = '';
        $this->modalComment = '';
    }

    public function executeOrderAction(): void
    {
        $order = InfTrainPathOrder::find($this->modalOrderId);
        if (! $order) {
            $this->closeOrderModal();

            return;
        }

        if ($this->modalType === 'reject') {
            if (empty(trim($this->modalComment))) {
                Notification::make()->danger()->title(__('railsky.infrastructure.train_path_order.messages.rejection_reason_required'))->send();

                return;
            }
            $order->update(['notes' => $this->modalComment]);
            $order->trainPaths()->update(['status' => InfTrainPath::STATUS_REJECTED]);
            $order->update(['status' => InfTrainPathOrder::STATUS_REJECTED]);
            Notification::make()->success()->title(__('railsky.infrastructure.train_path_order.messages.order_rejected'))->send();

        } elseif ($this->modalType === 'buchfahrplan') {
            if (! empty(trim($this->modalComment))) {
                $order->update(['notes' => $this->modalComment]);
            }
            $service = app(ReservailSyncService::class);
            $error = $service->pushBuchfahrplan($order);
            if ($error) {
                Notification::make()->danger()->title(__('railsky.infrastructure.train_path_order.messages.push_failed'))->body($error)->send();
                $this->closeOrderModal();

                return;
            }
            if ($order->reservail_no_offer) {
                $order->update(['status' => InfTrainPathOrder::STATUS_CONFIRMED, 'confirmed_at' => now()]);
                $service->pushOrderStatus($order->fresh());
                Notification::make()->success()->title(__('railsky.infrastructure.train_path_order.messages.buchfahrplan_delivered'))->send();
            } else {
                $order->update(['status' => InfTrainPathOrder::STATUS_OFFERED]);
                $service->pushOrderStatus($order->fresh());
                Notification::make()->success()->title(__('railsky.infrastructure.train_path_order.messages.buchfahrplan_offered'))->send();
            }
        }

        $this->closeOrderModal();
        $this->loadLineStats();
        $this->resetTable();
    }

    public function switchLine(int $lineId): void
    {
        $line = InfLine::find($lineId);
        if ($line) {
            app(InfLineAccessService::class)->setActiveLine($line);
        }
        $this->loadLineStats();
        $this->resetTable();
    }

    private function loadLineStats(): void
    {
        $activeLineId = app(InfLineAccessService::class)->getActiveLine()?->id;
        $lines = app(InfLineAccessService::class)->getAccessibleLines();

        $this->lineStats = $lines->map(function (InfLine $line) use ($activeLineId) {
            $pending = InfTrainPathOrder::where('line_id', $line->id)
                ->whereIn('status', [
                    InfTrainPathOrder::STATUS_OPEN,
                    InfTrainPathOrder::STATUS_OFFERED,
                    InfTrainPathOrder::STATUS_PARTIALLY_CONFIRMED,
                ])
                ->count();

            return [
                'id' => $line->id,
                'name' => $line->name,
                'pending' => $pending,
                'is_active' => $line->id === $activeLineId,
            ];
        })->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('pull_reservail')
                ->label(t('railsky.infrastructure.train_path_order.actions.pull_reservail'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('warning')
                ->action(function () {
                    $tenant = Settings::current();
                    if (! $tenant) {
                        Notification::make()->danger()->title(__('railsky.infrastructure.train_path_order.messages.no_tenant_context'))->send();

                        return;
                    }

                    $settings = $tenant->reservail_settings ?? [];
                    $since = $settings['last_pull_at'] ?? null;

                    $result = app(ReservailSyncService::class)->pullForTenant($tenant, $since);

                    if ($result['error']) {
                        Notification::make()
                            ->danger()
                            ->title(__('railsky.infrastructure.train_path_order.messages.reservail_error_title'))
                            ->body($result['error'])
                            ->send();

                        return;
                    }

                    $body = __('railsky.infrastructure.train_path_order.messages.reservail_imported', ['count' => $result['imported']]);
                    if ($result['cancelled'] > 0) {
                        $body .= ' | '.__('railsky.infrastructure.train_path_order.messages.reservail_cancelled_count', ['count' => $result['cancelled']]);
                    }
                    if ($result['imported'] === 0 && $result['cancelled'] === 0) {
                        $body = __('railsky.infrastructure.train_path_order.messages.no_new_orders');
                    }

                    Notification::make()
                        ->success()
                        ->title(__('railsky.infrastructure.train_path_order.messages.reservail_synced'))
                        ->body($body)
                        ->send();

                    $this->loadLineStats();
                    $this->redirect(request()->header('Referer'));
                }),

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
                ->whereIn('status', [InfTrainPath::STATUS_REQUESTED, InfTrainPath::STATUS_CONFIRMED])
        )
            ->where('operating_date', '>=', today())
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
            ->whereIn('status', [InfTrainPath::STATUS_REQUESTED, InfTrainPath::STATUS_CONFIRMED])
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
            ->label(t('railsky.infrastructure.train_path_order.actions.day_export'))
            ->icon('heroicon-o-calendar-days')
            ->color('info')
            ->modalHeading(t('railsky.infrastructure.train_path_order.actions.day_export'))
            ->modalSubmitActionLabel(__('railsky.infrastructure.train_path_order.actions.export_send'))
            ->form(function () {
                $dateOptions = $this->getDateOptions();

                return [
                    Forms\Components\Select::make('operating_date')
                        ->label(t('railsky.infrastructure.train_path_order.labels.operating_date'))
                        ->options($dateOptions)
                        ->required()
                        ->searchable()
                        ->helperText(empty($dateOptions) ? __('railsky.infrastructure.train_path_order.help.no_active_line_or_paths') : null),

                    Forms\Components\Toggle::make('include_overview')
                        ->label(t('railsky.infrastructure.train_path_order.labels.include_overview'))
                        ->default(true),

                    Forms\Components\Toggle::make('include_fdl_table')
                        ->label(t('railsky.infrastructure.train_path_order.labels.include_fdl_table'))
                        ->helperText(t('railsky.infrastructure.train_path_order.help.include_fdl_table'))
                        ->default(false),

                    Forms\Components\Radio::make('bildfahrplan_mode')
                        ->label(t('railsky.infrastructure.train_path_order.labels.bildfahrplan_mode'))
                        ->options([
                            'none' => __('railsky.infrastructure.train_path_order.options.bildfahrplan_mode.none'),
                            'combined' => __('railsky.infrastructure.train_path_order.options.bildfahrplan_mode.combined'),
                            'separate' => __('railsky.infrastructure.train_path_order.options.bildfahrplan_mode.separate'),
                        ])
                        ->default('none')
                        ->live(),

                    Forms\Components\Radio::make('action_type')
                        ->label(t('railsky.infrastructure.train_path_order.labels.action_type'))
                        ->options([
                            'download' => __('railsky.infrastructure.train_path_order.options.action_type.download'),
                            'email' => __('railsky.infrastructure.train_path_order.options.action_type.email'),
                        ])
                        ->default('download')
                        ->live(),

                    // ── E-Mail fields (visible only when action_type = email) ──
                    Forms\Components\CheckboxList::make('fixed_recipients')
                        ->label(t('railsky.infrastructure.train_path_order.labels.fixed_recipients'))
                        ->options(function () {
                            $tenant = Settings::current();
                            $recipients = $tenant?->timetable_recipients ?? [];

                            return collect($recipients)
                                ->mapWithKeys(fn ($r) => [
                                    $r['email'] => "{$r['name']} <{$r['email']}>",
                                ])
                                ->toArray();
                        })
                        ->default(function () {
                            $tenant = Settings::current();
                            $recipients = $tenant?->timetable_recipients ?? [];

                            return collect($recipients)->pluck('email')->toArray();
                        })
                        ->visible(fn (Get $get) => $get('action_type') === 'email'),

                    Forms\Components\TextInput::make('extra_email')
                        ->label(t('railsky.infrastructure.train_path_order.labels.extra_email'))
                        ->email()
                        ->placeholder(__('railsky.infrastructure.train_path_order.labels.extra_email_placeholder'))
                        ->visible(fn (Get $get) => $get('action_type') === 'email'),

                    Forms\Components\Textarea::make('message')
                        ->label(t('railsky.infrastructure.train_path.labels.message_optional'))
                        ->rows(3)
                        ->visible(fn (Get $get) => $get('action_type') === 'email'),
                ];
            })
            ->action(function (array $data, Component $livewire) {
                $line = app(InfLineAccessService::class)->getActiveLine();

                if (! $line) {
                    Notification::make()
                        ->danger()
                        ->title(__('railsky.infrastructure.train_path_order.messages.no_active_line'))
                        ->body(__('railsky.infrastructure.train_path_order.messages.select_line_first'))
                        ->send();

                    return;
                }

                $date = $data['operating_date'];
                $includeOverview = (bool) ($data['include_overview'] ?? true);
                $includeFdlTable = (bool) ($data['include_fdl_table'] ?? false);
                $bildMode = $data['bildfahrplan_mode'] ?? 'none';
                $actionType = $data['action_type'] ?? 'download';
                $ids = $this->getTrainPathIds($date);

                if (empty($ids)) {
                    Notification::make()
                        ->warning()
                        ->title(__('railsky.infrastructure.train_path_order.messages.no_train_paths'))
                        ->body(__('railsky.infrastructure.train_path_order.messages.no_train_paths_for_date'))
                        ->send();

                    return;
                }

                if ($actionType === 'download') {
                    $urlParams = array_filter([
                        'trains' => implode(',', $ids),
                        'date' => $date,
                        'overview' => $includeOverview ? '1' : null,
                        'fdl_table' => $includeFdlTable ? '1' : null,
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
                            ->title(__('railsky.infrastructure.train_path_order.messages.bildfahrplan_ready'))
                            ->body(__('railsky.infrastructure.train_path_order.messages.bildfahrplan_ready_body'))
                            ->actions([
                                Actions\Action::make('download_bf')
                                    ->label(t('railsky.infrastructure.train_path_order.actions.download_bildfahrplan'))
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
                        ->title(__('railsky.infrastructure.train_path_order.messages.no_recipients'))
                        ->body(__('railsky.infrastructure.train_path_order.messages.provide_email'))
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
                            includeFdlTable: $includeFdlTable,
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
                    ->title(__('railsky.infrastructure.train_path_order.messages.mails_sent', ['count' => $sentCount]))
                    ->send();
            });
    }

    // -------------------------------------------------------------------------
    // Action 2: Tagesexport nach Kunden (grouped by EVU)
    // -------------------------------------------------------------------------

    private function buildDayExportByOperatorAction(): Actions\Action
    {
        return Actions\Action::make('day_export_by_operator')
            ->label(t('railsky.infrastructure.train_path_order.actions.day_export_by_operator'))
            ->icon('heroicon-o-building-office')
            ->color('warning')
            ->modalHeading(t('railsky.infrastructure.train_path_order.modal.day_export_by_operator'))
            ->modalSubmitActionLabel(__('railsky.infrastructure.train_path_order.actions.send_emails'))
            ->form(function () {
                $dateOptions = $this->getDateOptions();

                return [
                    Forms\Components\Select::make('operating_date')
                        ->label(t('railsky.infrastructure.train_path_order.labels.operating_date'))
                        ->options($dateOptions)
                        ->required()
                        ->searchable()
                        ->helperText(empty($dateOptions) ? __('railsky.infrastructure.train_path_order.help.no_active_line_or_paths') : null),

                    Forms\Components\Toggle::make('include_overview')
                        ->label(t('railsky.infrastructure.train_path_order.labels.include_overview'))
                        ->default(true),

                    Forms\Components\Toggle::make('send_bildfahrplan')
                        ->label(t('railsky.infrastructure.train_path_order.labels.send_bildfahrplan_attachment'))
                        ->default(false),

                    Forms\Components\Textarea::make('message')
                        ->label(t('railsky.infrastructure.train_path_order.labels.message_all_customers'))
                        ->rows(3),
                ];
            })
            ->action(function (array $data) {
                $line = app(InfLineAccessService::class)->getActiveLine();

                if (! $line) {
                    Notification::make()
                        ->danger()
                        ->title(__('railsky.infrastructure.train_path_order.messages.no_active_line'))
                        ->body(__('railsky.infrastructure.train_path_order.messages.select_line_first'))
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
                    ->whereIn('status', [InfTrainPath::STATUS_REQUESTED, InfTrainPath::STATUS_CONFIRMED])
                    ->whereHas('operatingDays', fn ($q) => $q->where('operating_date', $date))
                    ->with(['railwayOperator', 'order.railwayOperator'])
                    ->get();

                if ($paths->isEmpty()) {
                    Notification::make()
                        ->warning()
                        ->title(__('railsky.infrastructure.train_path_order.messages.no_train_paths'))
                        ->body(__('railsky.infrastructure.train_path_order.messages.no_train_paths_for_date'))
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
                    ->title(__('railsky.infrastructure.train_path_order.messages.mails_sent', ['count' => $sentCount]))
                    ->send();

                if (! empty($skippedOperators)) {
                    Notification::make()
                        ->warning()
                        ->title(__('railsky.infrastructure.train_path_order.messages.skipped_no_email'))
                        ->body(implode(', ', $skippedOperators))
                        ->persistent()
                        ->send();
                }
            });
    }
}
