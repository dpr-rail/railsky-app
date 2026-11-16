<?php

namespace App\Filament\Admin\Resources\InfServiceOrderResource\Pages;

use App\Filament\Admin\Resources\InfServiceOrderResource;
use App\Models\InfServiceOrder;
use App\Services\Pricing\TariffService;
use App\Services\ServiceOrderService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditInfServiceOrder extends EditRecord
{
    protected static string $resource = InfServiceOrderResource::class;

    protected function afterSave(): void
    {
        // Changed times, amounts or facility: re-check capacity and (while unconfirmed) re-price.
        $service = app(ServiceOrderService::class);
        $service->checkConflicts($this->getRecord());
        if ($this->getRecord()->wasChanged(['element_id', 'from_dt', 'to_dt', 'quantity', 'axles', 'wagons', 'vehicles', 'length_m', 'voucher_code', 'railway_operator_id'])) {
            $service->recalculate($this->getRecord(), auth()->id());
        }
    }

    protected function getHeaderActions(): array
    {
        $l = fn (string $k) => __('railsky.infrastructure.service_order.actions.'.$k);

        return [
            Actions\Action::make('offer')->label($l('offer'))->icon('heroicon-o-paper-airplane')->color('info')
                ->visible(fn (InfServiceOrder $record) => $record->status === InfServiceOrder::STATUS_OPEN)
                ->action(fn (InfServiceOrder $record) => $this->transition($record, InfServiceOrder::STATUS_OFFERED)),

            Actions\Action::make('confirm')->label($l('confirm'))->icon('heroicon-o-check-circle')->color('success')
                ->visible(fn (InfServiceOrder $record) => in_array($record->status, [InfServiceOrder::STATUS_OPEN, InfServiceOrder::STATUS_OFFERED], true))
                ->action(function (InfServiceOrder $record) {
                    if (app(ServiceOrderService::class)->checkConflicts($record)) {
                        Notification::make()->danger()->persistent()->title($record->fresh()->conflict_note)->send();

                        return;
                    }
                    app(ServiceOrderService::class)->recalculate($record, auth()->id());
                    $this->transition($record, InfServiceOrder::STATUS_CONFIRMED);
                }),

            Actions\Action::make('reject')->label($l('reject'))->icon('heroicon-o-x-circle')->color('danger')
                ->visible(fn (InfServiceOrder $record) => in_array($record->status, [InfServiceOrder::STATUS_OPEN, InfServiceOrder::STATUS_OFFERED], true))
                ->requiresConfirmation()
                ->action(fn (InfServiceOrder $record) => $this->transition($record, InfServiceOrder::STATUS_REJECTED)),

            Actions\ActionGroup::make([
                Actions\Action::make('recalculate')->label($l('recalculate'))->icon('heroicon-o-calculator')
                    ->visible(fn (InfServiceOrder $record) => $record->status !== InfServiceOrder::STATUS_CONFIRMED)
                    ->action(function (InfServiceOrder $record) {
                        app(ServiceOrderService::class)->recalculate($record, auth()->id());
                        Notification::make()->success()->title(__('railsky.infrastructure.service_order.messages.recalculated'))->send();
                        $this->fillForm();
                    }),

                Actions\Action::make('manual')->label($l('add_manual'))->icon('heroicon-o-plus-circle')
                    ->form([
                        Forms\Components\TextInput::make('description')->label($l('description'))->required()->maxLength(500),
                        Forms\Components\TextInput::make('amount')->label($l('amount'))->numeric()->required()->prefix('€'),
                        Forms\Components\Textarea::make('reason')->label($l('reason'))->required(),
                    ])
                    ->action(function (InfServiceOrder $record, array $data) {
                        $rate = $record->currentCharges()->whereNotNull('tax_rate')->value('tax_rate');
                        app(TariffService::class)->addManualCharge($record, $data['description'], (float) $data['amount'], $data['reason'], $rate !== null ? (float) $rate : null, auth()->id());
                        Notification::make()->success()->title(__('railsky.infrastructure.service_order.messages.manual_added'))->send();
                        $this->fillForm();
                    }),

                Actions\Action::make('cancel')->label($l('cancel'))->icon('heroicon-o-trash')->color('danger')
                    ->visible(fn (InfServiceOrder $record) => $record->isActive())
                    ->form([
                        Forms\Components\Select::make('cause')->label($l('cause'))->required()->default('customer')->live()
                            ->options([
                                'customer' => $l('cause_customer'),
                                'infrastructure_manager' => $l('cause_infrastructure_manager'),
                                'force_majeure' => $l('cause_force_majeure'),
                            ]),
                        Forms\Components\Placeholder::make('fee')->hiddenLabel()->content(function ($get, InfServiceOrder $record) use ($l) {
                            $fee = app(TariffService::class)->changeFee($record, 'cancel', $get('cause') ?: 'customer');

                            return $l('cancel_fee') === '' ? '' : __('railsky.infrastructure.service_order.actions.cancel_fee', ['fee' => number_format($fee['fee'], 2, ',', '.').' €']);
                        }),
                    ])
                    ->action(function (InfServiceOrder $record, array $data) {
                        app(ServiceOrderService::class)->cancel($record, $data['cause'], auth()->id());
                        Notification::make()->success()->title(__('railsky.infrastructure.service_order.messages.cancelled'))->send();
                        $this->fillForm();
                    }),
            ]),

            Actions\DeleteAction::make(),
        ];
    }

    private function transition(InfServiceOrder $record, string $status): void
    {
        $record->update(['status' => $status]);
        $this->fillForm();
    }
}
