<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Applies the HasModuleAccess trait + $requiredModule/$requiredFeature
 * properties to Filament Resources/Pages based on config/resource_modules.php.
 * Replaces the old subscription:assign-resources command (which only
 * handled Resources); this one also handles Pages.
 */
class AssignResourceModules extends Command
{
    protected $signature = 'modules:assign-resources
                            {--dry-run : Show what would be changed without making changes}
                            {--force : Overwrite existing assignments}';

    protected $description = 'Apply HasModuleAccess gating to Filament resources/pages based on config/resource_modules.php';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $force = $this->option('force');

        $resources = config('resource_modules.resources', []);
        $pages = config('resource_modules.pages', []);

        if (empty($resources) && empty($pages)) {
            $this->error('No mappings configured in config/resource_modules.php');

            return 1;
        }

        $updated = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($resources as $name => $requirements) {
            $result = $this->processClass($name, $requirements, 'Resources', $dryRun, $force);
            $result === 'updated' ? $updated++ : ($result === 'skipped' ? $skipped++ : $errors++);
        }

        foreach ($pages as $name => $requirements) {
            $result = $this->processClass($name, $requirements, 'Pages', $dryRun, $force);
            $result === 'updated' ? $updated++ : ($result === 'skipped' ? $skipped++ : $errors++);
        }

        $this->newLine();
        $this->info('Summary:');
        $this->line("  Updated: {$updated}");
        $this->line("  Skipped: {$skipped}");
        $this->line("  Errors: {$errors}");

        if ($dryRun) {
            $this->newLine();
            $this->warn('DRY RUN - no files were modified. Run without --dry-run to apply changes.');
        }

        return 0;
    }

    protected function processClass(string $name, array $requirements, string $subdir, bool $dryRun, bool $force): string
    {
        $path = $this->findClassFile($name, $subdir);

        if (! $path) {
            $this->error("Not found: {$name}");

            return 'error';
        }

        $content = File::get($path);

        if (! $force && str_contains($content, 'HasModuleAccess')) {
            $this->line("Already configured: {$name}");

            return 'skipped';
        }

        $content = $this->addTraitIfMissing($content);
        $content = $this->addOrUpdateProperties($content, $requirements);

        if ($dryRun) {
            $this->info("Would update: {$name} (module: ".($requirements['module'] ?? 'null').', feature: '.($requirements['feature'] ?? 'null').')');
        } else {
            File::put($path, $content);
            $this->info("Updated: {$name}");
        }

        return 'updated';
    }

    protected function findClassFile(string $name, string $subdir): ?string
    {
        $name = str_replace('\\', '/', $name);

        $candidates = [
            app_path("Filament/Admin/{$subdir}/{$name}.php"),
            app_path("Filament/Admin/{$subdir}/{$name}/{$name}.php"),
        ];

        foreach ($candidates as $path) {
            if (File::exists($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function addTraitIfMissing(string $content): string
    {
        if (! str_contains($content, 'use App\Filament\Concerns\HasModuleAccess;')) {
            $content = preg_replace(
                '/(namespace\s+[^;]+;\n\n)(use\s+)/',
                "$1use App\\Filament\\Concerns\\HasModuleAccess;\n$2",
                $content,
                1
            );
        }

        if (! preg_match('/use HasModuleAccess;/', $content)) {
            $content = preg_replace(
                '/(class\s+\w+\s+extends\s+\w+[^{]*\{)/',
                "$1\n    use HasModuleAccess;\n",
                $content,
                1
            );
        }

        return $content;
    }

    protected function addOrUpdateProperties(string $content, array $requirements): string
    {
        $moduleValue = $requirements['module'] ? "'{$requirements['module']}'" : 'null';
        $featureValue = $requirements['feature'] ? "'{$requirements['feature']}'" : 'null';

        if (preg_match('/protected\s+static\s+\?string\s+\$requiredModule\s*=\s*[^;]+;/', $content)) {
            $content = preg_replace(
                '/protected\s+static\s+\?string\s+\$requiredModule\s*=\s*[^;]+;/',
                "protected static ?string \$requiredModule = {$moduleValue};",
                $content
            );
        } else {
            $content = preg_replace(
                '/(use HasModuleAccess;\n)/',
                "$1\n    protected static ?string \$requiredModule = {$moduleValue};\n",
                $content,
                1
            );
        }

        if (preg_match('/protected\s+static\s+\?string\s+\$requiredFeature\s*=\s*[^;]+;/', $content)) {
            $content = preg_replace(
                '/protected\s+static\s+\?string\s+\$requiredFeature\s*=\s*[^;]+;/',
                "protected static ?string \$requiredFeature = {$featureValue};",
                $content
            );
        } else {
            $content = preg_replace(
                '/(protected\s+static\s+\?string\s+\$requiredModule\s*=\s*[^;]+;\n)/',
                "$1    protected static ?string \$requiredFeature = {$featureValue};\n",
                $content,
                1
            );
        }

        return $content;
    }
}
