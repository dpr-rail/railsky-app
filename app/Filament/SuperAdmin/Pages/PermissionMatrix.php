<?php

namespace App\Filament\SuperAdmin\Pages;

use Filament\Pages\Page;
use App\Models\ResourcePermission;
use App\Models\BillableItem;
use App\Models\ModuleFeatureResourceAccess;
use Filament\Notifications\Notification;
use UnitEnum;
use BackedEnum;

class PermissionMatrix extends Page
{
    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-table-cells';

    protected static ?string $navigationLabel = 'Permission Matrix';

    protected static UnitEnum|string|null $navigationGroup = 'System Settings';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.super-admin.pages.permission-matrix';

    public array $permissions = [];
    public array $resources = [];
    public array $billableItems = [];

    public function mount(): void
    {
        $this->loadData();
    }

    protected function loadData(): void
    {
        // Load all resources grouped by type and group
        $this->resources = ResourcePermission::orderBy('resource_group')
            ->orderBy('resource_name')
            ->get()
            ->groupBy('resource_group')
            ->toArray();

        // Load all modules and features, grouped by module with their features
        $allItems = BillableItem::whereIn('item_type', [
                BillableItem::TYPE_MODULE,
                BillableItem::TYPE_FEATURE
            ])
            ->where('is_active', true)
            ->orderBy('item_type') // modules first
            ->orderBy('name')
            ->get();

        // Group modules with their features
        $grouped = [];
        foreach ($allItems as $item) {
            if ($item->item_type === BillableItem::TYPE_MODULE) {
                $grouped[$item->code] = [
                    'module' => $item->toArray(),
                    'features' => []
                ];
            }
        }

        // Add features to their respective modules
        foreach ($allItems as $item) {
            if ($item->item_type === BillableItem::TYPE_FEATURE) {
                // Determine which module this feature belongs to based on naming convention
                // e.g., "api_access" belongs to first module, "training_management" to "personnel_module"
                $moduleCode = $this->determineModuleForFeature($item->code);

                if ($moduleCode && isset($grouped[$moduleCode])) {
                    $grouped[$moduleCode]['features'][] = $item->toArray();
                } else {
                    // If no module match, add as standalone
                    $grouped[$item->code] = [
                        'module' => $item->toArray(),
                        'features' => []
                    ];
                }
            }
        }

        $this->billableItems = $grouped;

        // Load existing permissions into array for easy access
        $existingPermissions = ModuleFeatureResourceAccess::with('billableItem')
            ->granted()
            ->get();

        $this->permissions = [];
        foreach ($existingPermissions as $permission) {
            $key = $permission->billable_item_code . '_' . $permission->resource_permission_id;
            $this->permissions[$key] = true;
        }
    }

    protected function determineModuleForFeature(string $featureCode): ?string
    {
        // Map features to their modules
        $featureToModule = [
            'api_access' => 'personnel_module',
            'training_management' => 'personnel_module',
            'exam_organization' => 'personnel_module',
        ];

        return $featureToModule[$featureCode] ?? null;
    }

    public function togglePermission(string $itemCode, int $resourceId): void
    {
        $key = $itemCode . '_' . $resourceId;

        if (isset($this->permissions[$key]) && $this->permissions[$key]) {
            // Revoke permission
            ModuleFeatureResourceAccess::revoke($itemCode, $resourceId);
            unset($this->permissions[$key]);

            Notification::make()
                ->warning()
                ->title('Permission revoked')
                ->body("Access revoked for this resource.")
                ->send();
        } else {
            // Grant permission
            ModuleFeatureResourceAccess::grant($itemCode, $resourceId);
            $this->permissions[$key] = true;

            Notification::make()
                ->success()
                ->title('Permission granted')
                ->body("Access granted for this resource.")
                ->send();
        }

        $this->loadData();
    }

    public function bulkGrantModule(string $moduleCode): void
    {
        $module = BillableItem::where('code', $moduleCode)->first();

        if (!$module) {
            return;
        }

        $resources = ResourcePermission::subscriptionBased()->get();
        $count = 0;

        foreach ($resources as $resource) {
            ModuleFeatureResourceAccess::grant($moduleCode, $resource->id);
            $count++;
        }

        Notification::make()
            ->success()
            ->title('Bulk grant completed')
            ->body("Granted access to {$count} resources for {$module->name}.")
            ->send();

        $this->loadData();
    }

    public function bulkRevokeModule(string $moduleCode): void
    {
        $module = BillableItem::where('code', $moduleCode)->first();

        if (!$module) {
            return;
        }

        $count = ModuleFeatureResourceAccess::forItem($moduleCode)->delete();

        Notification::make()
            ->warning()
            ->title('Bulk revoke completed')
            ->body("Revoked access to {$count} resources for {$module->name}.")
            ->send();

        $this->loadData();
    }

    public function refreshResources(): void
    {
        // Run the discovery command
        \Artisan::call('resources:discover');

        Notification::make()
            ->success()
            ->title('Resources refreshed')
            ->body('All Filament Resources and Pages have been rediscovered.')
            ->send();

        $this->loadData();
    }
}
