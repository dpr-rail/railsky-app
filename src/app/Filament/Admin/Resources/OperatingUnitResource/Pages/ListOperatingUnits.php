<?php

namespace App\Filament\Admin\Resources\OperatingUnitResource\Pages;

use App\Filament\Admin\Resources\OperatingUnitResource;
use App\Services\OperatingUnitQuotaService;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListOperatingUnits extends ListRecords
{
    protected static string $resource = OperatingUnitResource::class;

    protected function getHeaderActions(): array
    {
        $tenant = tenancy()->tenant;
        $quotaService = app(OperatingUnitQuotaService::class);

        // Check if tenant has any active module subscriptions
        $hasPersonnelModule = \App\Models\SubscriptionItem::where('tenant_id', $tenant->id)
            ->where('item_code', 'personal_management')
            ->where('status', \App\Models\SubscriptionItem::STATUS_ACTIVE)
            ->exists();

        $hasInfrastructureModule = \App\Models\SubscriptionItem::where('tenant_id', $tenant->id)
            ->where('item_code', 'infrastructure_management')
            ->where('status', \App\Models\SubscriptionItem::STATUS_ACTIVE)
            ->exists();

        // Check quota for subscribed modules only
        $evuQuota = $hasPersonnelModule
            ? $quotaService->canCreateOperatingUnit($tenant, 'personal_management')
            : ['allowed' => false, 'message' => 'Personalmanagement Modul nicht gebucht', 'current' => 0, 'max' => 0];

        $eiuQuota = $hasInfrastructureModule
            ? $quotaService->canCreateOperatingUnit($tenant, 'infrastructure_management')
            : ['allowed' => false, 'message' => 'Infrastrukturmanagement Modul nicht gebucht', 'current' => 0, 'max' => 0];

        // Allow creation if either module has capacity
        $canCreate = $evuQuota['allowed'] || $eiuQuota['allowed'];

        // Build comprehensive tooltip message
        $tooltipLines = [];

        if ($hasPersonnelModule) {
            $status = $evuQuota['allowed'] ? '✓' : '✗';
            $tooltipLines[] = "{$status} EVU Betriebsteil: {$evuQuota['current']}/{$evuQuota['max']} genutzt";
            if (! $evuQuota['allowed']) {
                $tooltipLines[] = "   → {$evuQuota['message']}";
            }
        }

        if ($hasInfrastructureModule) {
            $status = $eiuQuota['allowed'] ? '✓' : '✗';
            $tooltipLines[] = "{$status} EIU Strecke: {$eiuQuota['current']}/{$eiuQuota['max']} genutzt";
            if (! $eiuQuota['allowed']) {
                $tooltipLines[] = "   → {$eiuQuota['message']}";
            }
        }

        if (! $hasPersonnelModule && ! $hasInfrastructureModule) {
            $tooltipLines[] = 'Kein Modul gebucht. Bitte buchen Sie ein Modul im Marketplace.';
        }

        $tooltip = ! empty($tooltipLines) ? implode("\n", $tooltipLines) : null;

        return [
            Actions\CreateAction::make()
                ->label('Betriebsteil/Strecke erstellen')
                ->disabled(! $canCreate)
                ->tooltip($tooltip),
        ];
    }
}
