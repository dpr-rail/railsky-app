<?php

namespace App\Filament\Admin\Resources\InfServiceOrderResource\Pages;

use App\Filament\Admin\Resources\InfServiceOrderResource;
use App\Models\Settings;
use App\Services\ReservailSyncService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListInfServiceOrders extends ListRecords
{
    protected static string $resource = InfServiceOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('pull')
                ->label(__('railsky.infrastructure.service_order.actions.pull'))
                ->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->action(function () {
                    $result = app(ReservailSyncService::class)->pullServiceOrdersForTenant(
                        $s = Settings::current(), $s->reservail_settings['last_service_pull_at'] ?? null
                    );
                    $note = Notification::make()->title($result['error']
                        ? $result['error']
                        : "New: {$result['imported']} | Updated: {$result['updated']} | Cancelled: {$result['cancelled']}");
                    ($result['error'] ? $note->danger() : $note->success())->send();
                }),
            Actions\CreateAction::make(),
        ];
    }
}
