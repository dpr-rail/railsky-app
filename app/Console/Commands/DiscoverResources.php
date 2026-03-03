<?php

namespace App\Console\Commands;

use App\Models\ResourcePermission;
use Filament\Pages\Page;
use Filament\Resources\Resource;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class DiscoverResources extends Command
{
    protected $signature = 'resources:discover {--fresh : Delete existing resources and rediscover}';

    protected $description = 'Discover all Filament Resources and Pages and register them in the permission system';

    public function handle()
    {
        if ($this->option('fresh')) {
            $this->info('Deleting existing resource permissions...');
            ResourcePermission::truncate();
        }

        $this->info('Discovering Filament Resources and Pages...');

        $discovered = 0;
        $updated = 0;

        // Discover Filament Resources
        $resourcesPath = app_path('Filament/Admin/Resources');
        if (File::exists($resourcesPath)) {
            $resourceFiles = File::allFiles($resourcesPath);

            foreach ($resourceFiles as $file) {
                // Skip non-PHP files and subdirectories like Pages, RelationManagers
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $relativePath = str_replace(app_path(), '', $file->getPathname());
                $relativePath = str_replace(['/', '.php'], ['\\', ''], $relativePath);
                $className = 'App'.$relativePath;

                // Skip if it's in any subfolder of a Resource (Pages, RelationManagers, etc.)
                // Handles both flat Resources\Pages\ and nested Resources\SomeResource\Pages\
                if (str_contains($className, '\\Pages\\') ||
                    str_contains($className, '\\RelationManagers\\')) {
                    continue;
                }

                if (! class_exists($className)) {
                    continue;
                }

                try {
                    $reflection = new \ReflectionClass($className);

                    // Only process Resource classes
                    if (! $reflection->isSubclassOf(Resource::class) || $reflection->isAbstract()) {
                        continue;
                    }

                    $result = $this->registerResource($className, $reflection);
                    if ($result === 'created') {
                        $discovered++;
                    } elseif ($result === 'updated') {
                        $updated++;
                    }

                } catch (\Exception $e) {
                    $this->warn("Failed to process $className: ".$e->getMessage());
                }
            }
        }

        // Discover Filament Pages
        $pagesPath = app_path('Filament/Admin/Pages');
        if (File::exists($pagesPath)) {
            $pageFiles = File::allFiles($pagesPath);

            foreach ($pageFiles as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $relativePath = str_replace(app_path(), '', $file->getPathname());
                $relativePath = str_replace(['/', '.php'], ['\\', ''], $relativePath);
                $className = 'App'.$relativePath;

                if (! class_exists($className)) {
                    continue;
                }

                try {
                    $reflection = new \ReflectionClass($className);

                    // Only process Page classes
                    if (! $reflection->isSubclassOf(Page::class) || $reflection->isAbstract()) {
                        continue;
                    }

                    $result = $this->registerPage($className, $reflection);
                    if ($result === 'created') {
                        $discovered++;
                    } elseif ($result === 'updated') {
                        $updated++;
                    }

                } catch (\Exception $e) {
                    $this->warn("Failed to process $className: ".$e->getMessage());
                }
            }
        }

        $this->info('✅ Discovery complete!');
        $this->info("📊 New resources: $discovered");
        $this->info("🔄 Updated resources: $updated");
        $this->info('📝 Total in database: '.ResourcePermission::count());

        return Command::SUCCESS;
    }

    protected function registerResource(string $className, \ReflectionClass $reflection): string
    {
        $shortName = $reflection->getShortName();

        // Try to get the resource label
        $label = $shortName;
        try {
            if (method_exists($className, 'getLabel')) {
                $labelResult = $className::getLabel();
                if (! empty($labelResult)) {
                    $label = $labelResult;
                }
            } elseif (method_exists($className, 'getModelLabel')) {
                $labelResult = $className::getModelLabel();
                if (! empty($labelResult)) {
                    $label = $labelResult;
                }
            }
        } catch (\Exception $e) {
            // Fallback to class name
        }

        // Ensure label is never empty
        if (empty($label)) {
            $label = $shortName;
        }

        // Try to get navigation group
        $group = null;
        try {
            if (method_exists($className, 'getNavigationGroup')) {
                $group = $className::getNavigationGroup();
            }
        } catch (\Exception $e) {
            // No group
        }

        // Check if it's a system resource (no subscription required)
        $isSystemResource = $this->isSystemResource($className);

        $existing = ResourcePermission::where('resource_class', $className)->first();

        if ($existing) {
            $existing->update([
                'resource_name' => $label,
                'resource_group' => $group,
                'is_system_resource' => $isSystemResource,
            ]);
            $this->line("  🔄 Updated: $label ($shortName)");

            return 'updated';
        } else {
            ResourcePermission::create([
                'resource_type' => ResourcePermission::TYPE_RESOURCE,
                'resource_class' => $className,
                'resource_name' => $label,
                'resource_group' => $group,
                'is_system_resource' => $isSystemResource,
            ]);
            $this->line("  ✅ Discovered: $label ($shortName)");

            return 'created';
        }
    }

    protected function registerPage(string $className, \ReflectionClass $reflection): string
    {
        $shortName = $reflection->getShortName();

        // Use shortName as fallback, pages require instantiation for getTitle()
        $title = $shortName;

        // Try to instantiate page to get title (not static)
        try {
            $instance = new $className;
            if (method_exists($instance, 'getTitle')) {
                $titleResult = $instance->getTitle();
                if (! empty($titleResult)) {
                    $title = $titleResult;
                }
            }
        } catch (\Exception $e) {
            // Fallback to class name
        }

        // Ensure title is never empty
        if (empty($title)) {
            $title = $shortName;
        }

        // Try to get navigation group from instance
        $group = null;
        try {
            $instance = new $className;
            if (method_exists($instance, 'getNavigationGroup')) {
                $group = $instance->getNavigationGroup();
            }
        } catch (\Exception $e) {
            // No group
        }

        // Check if it's a system page
        $isSystemResource = $this->isSystemResource($className);

        $existing = ResourcePermission::where('resource_class', $className)->first();

        if ($existing) {
            $existing->update([
                'resource_name' => $title,
                'resource_group' => $group,
                'is_system_resource' => $isSystemResource,
            ]);
            $this->line("  🔄 Updated: $title (Page)");

            return 'updated';
        } else {
            ResourcePermission::create([
                'resource_type' => ResourcePermission::TYPE_PAGE,
                'resource_class' => $className,
                'resource_name' => $title,
                'resource_group' => $group,
                'is_system_resource' => $isSystemResource,
            ]);
            $this->line("  ✅ Discovered: $title (Page)");

            return 'created';
        }
    }

    protected function isSystemResource(string $className): bool
    {
        // System resources that don't require subscriptions (matched by exact short class name)
        $systemResources = [
            'TenantUserResource',
            'DesignThemeResource',
            'InvoiceResource',
            'OperationalDivisionResource',
            'DeploymentLocationResource',
            'OperatingUnitResource',
            'Marketplace',
            'Dashboard',
        ];

        // Use exact short name matching to avoid false positives (e.g. InfInspectionDashboard)
        try {
            $shortName = (new \ReflectionClass($className))->getShortName();
        } catch (\Exception $e) {
            $shortName = class_basename($className);
        }

        if (in_array($shortName, $systemResources)) {
            return true;
        }

        // Also skip system resource classification if class uses HasSubscriptionAccess
        // with a non-null required module (explicitly subscription-gated)
        if (class_exists($className)) {
            $uses = class_uses_recursive($className);
            if (isset($uses[\App\Filament\Concerns\HasSubscriptionAccess::class])) {
                try {
                    $requiredModule = (new \ReflectionClass($className))
                        ->getStaticPropertyValue('requiredModule', null);
                    if ($requiredModule !== null) {
                        return false;
                    }
                } catch (\Exception $e) {
                    // ignore
                }
            }
        }

        return false;
    }
}
