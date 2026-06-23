<?php

namespace App\Services;

use App\Models\SubscriptionItem;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class OperatingUnitQuotaService
{
    /**
     * Check if tenant can create additional operating unit for a module
     *
     * @param  string  $moduleCode  Module code (e.g., 'personnel_module', 'infrastructure_module')
     * @return array ['allowed' => bool, 'current' => int, 'max' => int, 'message' => string]
     */
    public function canCreateOperatingUnit(Tenant $tenant, string $moduleCode): array
    {
        // Get the operating unit billable item code for this module
        $operatingUnitCode = $this->getOperatingUnitCodeForModule($moduleCode);

        if (! $operatingUnitCode) {
            return [
                'allowed' => false,
                'current' => 0,
                'max' => 0,
                'message' => 'Unbekanntes Modul.',
            ];
        }

        // Get subscription for operating units
        $subscription = SubscriptionItem::where('tenant_id', $tenant->id)
            ->where('item_code', $operatingUnitCode)
            ->where('status', SubscriptionItem::STATUS_ACTIVE)
            ->first();

        // If no subscription, only the first (included) operating unit is allowed
        if (! $subscription) {
            $currentCount = $this->getCurrentOperatingUnitCount($tenant, $moduleCode);

            return [
                'allowed' => $currentCount < 1,
                'current' => $currentCount,
                'max' => 1,
                'message' => $currentCount >= 1
                    ? 'Sie haben bereits den im Modulpreis enthaltenen Betriebsteil angelegt. Weitere Betriebsteile müssen separat gebucht werden.'
                    : 'Erster Betriebsteil ist im Modulpreis enthalten.',
            ];
        }

        // Check if subscription allows more units
        $currentCount = $this->getCurrentOperatingUnitCount($tenant, $moduleCode);
        $maxAllowed = 1 + ($subscription->quantity ?? 0); // 1 included + purchased quantity

        return [
            'allowed' => $currentCount < $maxAllowed,
            'current' => $currentCount,
            'max' => $maxAllowed,
            'message' => $currentCount >= $maxAllowed
                ? "Sie haben das Limit von {$maxAllowed} Betriebsteilen erreicht. Bitte buchen Sie weitere Betriebsteile im Marketplace."
                : 'Sie können noch '.($maxAllowed - $currentCount).' weitere Betriebsteile anlegen.',
        ];
    }

    /**
     * Get current count of operating units for a module.
     * Personnel: counts operational_divisions (type=evu)
     * Infrastructure: counts inf_lines (the actual railway lines)
     * Relies on tenancy already having switched the DB connection.
     */
    private function getCurrentOperatingUnitCount(Tenant $tenant, string $moduleCode): int
    {
        try {
            if ($moduleCode === 'personnel_module') {
                return DB::table('operational_divisions')
                    ->where('type', 'evu')
                    ->whereNull('deleted_at')
                    ->count();
            }

            // Infrastructure: each InfLine counts as one operating unit (Strecke)
            return DB::table('inf_lines')
                ->whereNull('deleted_at')
                ->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Get the operating unit billable item code for a module
     */
    private function getOperatingUnitCodeForModule(string $moduleCode): ?string
    {
        $mapping = [
            'personnel_module' => 'per_operating_unit',
            'infrastructure_module' => 'inf_operating_unit',
        ];

        return $mapping[$moduleCode] ?? null;
    }

    /**
     * Get operating unit type (evu/eiu) for a module code
     */
    public function getOperatingUnitTypeForModule(string $moduleCode): ?string
    {
        $mapping = [
            'personnel_module' => 'evu',
            'infrastructure_module' => 'eiu',
        ];

        return $mapping[$moduleCode] ?? null;
    }
}
