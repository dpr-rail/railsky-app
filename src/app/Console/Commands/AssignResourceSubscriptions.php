<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class AssignResourceSubscriptions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscription:assign-resources
                            {--dry-run : Show what would be changed without making changes}
                            {--force : Overwrite existing assignments}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically assign subscription requirements to Filament resources based on config';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $config = config('resource_subscriptions.resources', []);
        $dryRun = $this->option('dry-run');
        $force = $this->option('force');

        if (empty($config)) {
            $this->error('No resource subscriptions configured in config/resource_subscriptions.php');
            return 1;
        }

        $this->info('Processing ' . count($config) . ' resources...');
        $this->newLine();

        $updated = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($config as $resourceName => $requirements) {
            $result = $this->processResource($resourceName, $requirements, $dryRun, $force);

            if ($result === 'updated') {
                $updated++;
            } elseif ($result === 'skipped') {
                $skipped++;
            } elseif ($result === 'error') {
                $errors++;
            }
        }

        $this->newLine();
        $this->info('Summary:');
        $this->line("  Updated: {$updated}");
        $this->line("  Skipped: {$skipped}");
        $this->line("  Errors: {$errors}");

        if ($dryRun) {
            $this->newLine();
            $this->warn('DRY RUN - No files were actually modified. Run without --dry-run to apply changes.');
        }

        return 0;
    }

    protected function processResource(string $resourceName, array $requirements, bool $dryRun, bool $force): string
    {
        // Find the resource file
        $resourcePath = $this->findResourceFile($resourceName);

        if (!$resourcePath) {
            $this->error("❌ Resource not found: {$resourceName}");
            return 'error';
        }

        $content = File::get($resourcePath);

        // Check if already has subscription requirements
        if (!$force && $this->hasSubscriptionRequirements($content)) {
            $this->line("⏭️  Already configured: {$resourceName}");
            return 'skipped';
        }

        // Add trait if not present
        $updatedContent = $this->addTraitIfMissing($content);

        // Add or update properties
        $updatedContent = $this->addOrUpdateProperties($updatedContent, $requirements);

        if ($dryRun) {
            $this->info("✓ Would update: {$resourceName}");
            $this->line("  Module: " . ($requirements['module'] ?? 'null'));
            $this->line("  Feature: " . ($requirements['feature'] ?? 'null'));
        } else {
            File::put($resourcePath, $updatedContent);
            $this->info("✓ Updated: {$resourceName}");
        }

        return 'updated';
    }

    protected function findResourceFile(string $resourceName): ?string
    {
        $possiblePaths = [
            app_path("Filament/Admin/Resources/{$resourceName}.php"),
            app_path("Filament/Admin/Resources/{$resourceName}/{$resourceName}.php"),
        ];

        // Search in subdirectories
        $files = File::glob(app_path('Filament/Admin/Resources/**/' . $resourceName . '.php'));
        $possiblePaths = array_merge($possiblePaths, $files);

        foreach ($possiblePaths as $path) {
            if (File::exists($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function hasSubscriptionRequirements(string $content): bool
    {
        return preg_match('/protected\s+static\s+\?\s*string\s+\$requiredModule\s*=/', $content) ||
               preg_match('/protected\s+static\s+\?\s*string\s+\$requiredFeature\s*=/', $content);
    }

    protected function addTraitIfMissing(string $content): string
    {
        // Check if trait is already used
        if (strpos($content, 'use HasSubscriptionAccess;') !== false) {
            // But make sure the import exists
            if (strpos($content, 'use App\Filament\Concerns\HasSubscriptionAccess;') === false) {
                // Add import statement after the first use statement
                $content = preg_replace(
                    '/(namespace\s+[^;]+;\n\n)(use\s+)/',
                    "$1use App\\Filament\\Concerns\\HasSubscriptionAccess;\n$2",
                    $content,
                    1
                );
            }
            return $content;
        }

        // Check if use statement exists, if not add it
        if (strpos($content, 'use App\Filament\Concerns\HasSubscriptionAccess;') === false) {
            // Add use statement right after namespace declaration
            $content = preg_replace(
                '/(namespace\s+[^;]+;\n\n)(use\s+)/',
                "$1use App\\Filament\\Concerns\\HasSubscriptionAccess;\n$2",
                $content,
                1
            );
        }

        // Add trait usage in class
        $content = preg_replace(
            '/(class\s+\w+\s+extends\s+\w+\s*\{)/',
            "$1\n    use HasSubscriptionAccess;\n",
            $content,
            1
        );

        return $content;
    }

    protected function addOrUpdateProperties(string $content, array $requirements): string
    {
        $module = $requirements['module'] ?? null;
        $feature = $requirements['feature'] ?? null;

        $moduleValue = $module ? "'{$module}'" : 'null';
        $featureValue = $feature ? "'{$feature}'" : 'null';

        // Try to find and update existing properties
        if (preg_match('/protected\s+static\s+\?\s*string\s+\$requiredModule\s*=\s*[^;]+;/', $content)) {
            $content = preg_replace(
                '/protected\s+static\s+\?\s*string\s+\$requiredModule\s*=\s*[^;]+;/',
                "protected static ?string \$requiredModule = {$moduleValue};",
                $content
            );
        } else {
            // Add after model property
            $content = preg_replace(
                '/(protected\s+static\s+\?\s*string\s+\$model\s*=\s*[^;]+;)/',
                "$1\n    protected static ?string \$requiredModule = {$moduleValue};",
                $content
            );
        }

        if (preg_match('/protected\s+static\s+\?\s*string\s+\$requiredFeature\s*=\s*[^;]+;/', $content)) {
            $content = preg_replace(
                '/protected\s+static\s+\?\s*string\s+\$requiredFeature\s*=\s*[^;]+;/',
                "protected static ?string \$requiredFeature = {$featureValue};",
                $content
            );
        } else {
            // Add after requiredModule property
            $content = preg_replace(
                '/(protected\s+static\s+\?\s*string\s+\$requiredModule\s*=\s*[^;]+;)/',
                "$1\n    protected static ?string \$requiredFeature = {$featureValue};",
                $content
            );
        }

        return $content;
    }
}
