<?php

namespace App\Filament\Admin\Resources\InfTrainPathOrderResource\Pages;

use App\Filament\Admin\Resources\InfTrainPathOrderResource;
use App\Filament\Concerns\InjectsActiveLine;
use App\Models\InfTrainPath;
use App\Models\InfTrainPathOrder;
use App\Services\TrassenFlixSyncService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditInfTrainPathOrder extends EditRecord
{
    use InjectsActiveLine;

    protected static string $resource = InfTrainPathOrderResource::class;

    protected string $view = 'filament.admin.resources.inf-train-path-order-resource.pages.edit-inf-train-path-order';

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('push_buchfahrplan')
                ->label(fn () => $this->getRecord()->trassenflix_no_offer
                    ? __('railsky.infrastructure.train_path_order.messages.action_label_delivery')
                    : __('railsky.infrastructure.train_path_order.messages.action_label_offer'))
                ->icon('heroicon-o-paper-airplane')
                ->color('info')
                ->modalHeading(__('railsky.infrastructure.train_path_order.modal.send_buchfahrplan_offer'))
                ->form([
                    Forms\Components\Textarea::make('comment')
                        ->label(__('railsky.infrastructure.train_path_order.labels.comment_for_customer'))
                        ->rows(3)
                        ->maxLength(500),
                ])
                ->visible(fn () => $this->getRecord()->trassenflix_source
                    && $this->getRecord()->trassenflix_order_id
                    && in_array($this->getRecord()->status, [
                        InfTrainPathOrder::STATUS_OPEN,
                        InfTrainPathOrder::STATUS_OFFERED,
                        InfTrainPathOrder::STATUS_PARTIALLY_CONFIRMED,
                    ])
                    && InfTrainPathOrderResource::allTrassenProcessed($this->getRecord()))
                ->action(function (array $data) {
                    $record = $this->getRecord();
                    if (! empty($data['comment'])) {
                        $record->update(['notes' => $data['comment']]);
                    }
                    $error = app(TrassenFlixSyncService::class)->pushBuchfahrplan($record);
                    if ($error) {
                        Notification::make()->danger()->title(__('railsky.infrastructure.train_path_order.messages.push_failed'))->body($error)->send();

                        return;
                    }
                    $service = app(TrassenFlixSyncService::class);
                    if ($record->trassenflix_no_offer) {
                        $record->update(['status' => InfTrainPathOrder::STATUS_CONFIRMED, 'confirmed_at' => now()]);
                        $service->pushOrderStatus($record->fresh());
                        Notification::make()->success()->title(__('railsky.infrastructure.train_path_order.messages.buchfahrplan_delivered'))->send();
                    } else {
                        $record->update(['status' => InfTrainPathOrder::STATUS_OFFERED]);
                        $service->pushOrderStatus($record->fresh());
                        Notification::make()->success()->title(__('railsky.infrastructure.train_path_order.messages.buchfahrplan_offered'))->send();
                    }
                    $this->redirect(static::getUrl(['record' => $record->id]));
                }),

            Actions\Action::make('confirm')
                ->label(__('railsky.infrastructure.train_path.labels.confirm'))
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn () => $this->getRecord()->status === InfTrainPathOrder::STATUS_OPEN
                    && ! $this->getRecord()->trassenflix_source)
                ->action(function () {
                    $this->getRecord()->update([
                        'status' => InfTrainPathOrder::STATUS_CONFIRMED,
                        'confirmed_at' => now(),
                    ]);
                    Notification::make()->success()->title(__('railsky.infrastructure.train_path_order.messages.order_confirmed'))->send();
                }),

            Actions\Action::make('reject_order')
                ->label(__('railsky.infrastructure.train_path.labels.reject'))
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->form([
                    Forms\Components\Textarea::make('comment')
                        ->label(__('railsky.infrastructure.train_path.labels.rejection_reason'))
                        ->required()
                        ->rows(3)
                        ->maxLength(500),
                ])
                ->visible(fn () => $this->getRecord()->status === InfTrainPathOrder::STATUS_OPEN)
                ->action(function (array $data) {
                    $record = $this->getRecord();
                    $record->update(['notes' => $data['comment']]);
                    $record->trainPaths()->update(['status' => InfTrainPath::STATUS_REJECTED]);
                    // Observer pusht 'abgelehnt' + notes zu TrassenFlix
                    $record->update(['status' => InfTrainPathOrder::STATUS_REJECTED]);
                    Notification::make()->success()->title(__('railsky.infrastructure.train_path_order.messages.order_rejected'))->send();
                }),

            Actions\Action::make('cancel_order')
                ->label(__('railsky.infrastructure.train_path_order.labels.cancel'))
                ->icon('heroicon-o-no-symbol')
                ->color('danger')
                ->modalHeading(__('railsky.infrastructure.train_path_order.modal.cancel_order'))
                ->form([
                    Forms\Components\Textarea::make('comment')
                        ->label(__('railsky.infrastructure.train_path_order.labels.cancellation_reason_optional'))
                        ->rows(3)
                        ->maxLength(500),
                ])
                ->visible(fn () => in_array($this->getRecord()->status, [
                    InfTrainPathOrder::STATUS_CONFIRMED,
                    InfTrainPathOrder::STATUS_OFFERED,
                    InfTrainPathOrder::STATUS_PARTIALLY_CONFIRMED,
                ]))
                ->action(function (array $data) {
                    $record = $this->getRecord();
                    if (! empty($data['comment'])) {
                        $record->update(['notes' => $data['comment']]);
                    }
                    // Observer cascades STATUS_CANCELLED to trainPaths and pushes 'storniert' to TrassenFlix
                    $record->update(['status' => InfTrainPathOrder::STATUS_CANCELLED]);
                    Notification::make()->success()->title(__('railsky.infrastructure.train_path_order.messages.order_cancelled'))->send();
                }),

            Actions\Action::make('reopen')
                ->label(__('railsky.infrastructure.train_path_order.labels.reopen'))
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading(__('railsky.infrastructure.train_path_order.modal.reopen_order'))
                ->modalDescription(__('railsky.infrastructure.train_path_order.help.reopen_confirm_description'))
                ->form([
                    Forms\Components\Textarea::make('comment')
                        ->label(__('railsky.infrastructure.train_path_order.labels.comment_optional'))
                        ->rows(2)
                        ->maxLength(500),
                ])
                ->visible(fn () => in_array($this->getRecord()->status, [
                    InfTrainPathOrder::STATUS_CANCELLED,
                    InfTrainPathOrder::STATUS_REJECTED,
                ]))
                ->action(function (array $data) {
                    $record = $this->getRecord();
                    if (! empty($data['comment'])) {
                        $record->update(['notes' => $data['comment']]);
                    }
                    // Abgelehnte Trassen ebenfalls zurücksetzen
                    $record->trainPaths()
                        ->where('status', InfTrainPath::STATUS_REJECTED)
                        ->update(['status' => InfTrainPath::STATUS_REQUESTED, 'is_processed' => false]);
                    $record->update(['status' => InfTrainPathOrder::STATUS_OPEN]);
                    if ($record->trassenflix_source && $record->trassenflix_order_id) {
                        app(TrassenFlixSyncService::class)->reopenInTrassenFlix($record);
                    }
                    Notification::make()->success()->title(__('railsky.infrastructure.train_path_order.messages.order_reopened'))->send();
                }),

            Actions\DeleteAction::make(),
        ];
    }
}
