<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class CheckMissingTranslations extends Command
{
    protected $signature = 'translations:check-missing';

    protected $description = 'Report __()/trans()/@lang() keys referenced in app/ and resources/views/ that exist in neither lang/de nor lang/en';

    public function handle(): int
    {
        $usedKeys = $this->collectUsedKeys();
        $definedKeys = $this->collectDefinedKeys();

        $missingCount = 0;

        foreach ($usedKeys as $group => $keys) {
            foreach ($keys as $dotKey => $locations) {
                $inDe = isset($definedKeys[$group]['de'][$dotKey]);
                $inEn = isset($definedKeys[$group]['en'][$dotKey]);

                if ($inDe && $inEn) {
                    continue;
                }

                $missingCount++;

                if (! $inDe && ! $inEn) {
                    $this->error("MISSING (both locales): {$group}.{$dotKey}");
                } elseif (! $inDe) {
                    $this->warn("MISSING (de only): {$group}.{$dotKey}");
                } else {
                    $this->warn("MISSING (en only): {$group}.{$dotKey}");
                }

                $this->line('    used at: '.$locations[0]);
            }
        }

        if ($missingCount === 0) {
            $this->info('No missing translation keys found.');

            return self::SUCCESS;
        }

        $this->error("Total missing keys: {$missingCount}");

        return self::FAILURE;
    }

    /**
     * @return array<string, array<string, array<int, string>>>
     */
    private function collectUsedKeys(): array
    {
        $usedKeys = [];
        $pattern = '/(?:__|trans|@lang)\(\s*[\'"]([a-zA-Z0-9_]+\.[a-zA-Z0-9_.]+)[\'"]/';

        foreach ($this->collectSourceFiles() as $file) {
            $lines = file($file);

            foreach ($lines as $index => $line) {
                if (! preg_match_all($pattern, $line, $matches)) {
                    continue;
                }

                foreach ($matches[1] as $key) {
                    // Skip dynamic key concatenation, e.g. __('railsky.status.'.$state) —
                    // the regex only captures the static prefix, which always ends in a dot.
                    if (str_ends_with($key, '.')) {
                        continue;
                    }

                    $parts = explode('.', $key, 2);

                    if (count($parts) < 2) {
                        continue;
                    }

                    [$group, $rest] = $parts;
                    $relativePath = str_replace(base_path().'/', '', $file);
                    $usedKeys[$group][$rest][] = $relativePath.':'.($index + 1);
                }
            }
        }

        return $usedKeys;
    }

    /**
     * @return array<int, string>
     */
    private function collectSourceFiles(): array
    {
        $files = [];

        foreach (['app', 'resources/views'] as $dir) {
            $path = base_path($dir);

            if (! is_dir($path)) {
                continue;
            }

            $rii = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($rii as $file) {
                if ($file->isFile() && preg_match('/\.(php|blade\.php)$/', $file->getFilename())) {
                    $files[] = $file->getPathname();
                }
            }
        }

        return $files;
    }

    /**
     * @return array<string, array<string, array<string, bool>>>
     */
    private function collectDefinedKeys(): array
    {
        $definedKeys = [];

        foreach (['de', 'en'] as $locale) {
            $dir = lang_path($locale);

            if (! is_dir($dir)) {
                continue;
            }

            foreach (File::files($dir) as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $group = $file->getFilenameWithoutExtension();
                $definedKeys[$group][$locale] = $this->flatten(require $file->getPathname());
            }
        }

        return $definedKeys;
    }

    /**
     * @return array<string, bool>
     */
    private function flatten(array $array, string $prefix = ''): array
    {
        $result = [];

        foreach ($array as $key => $value) {
            $fullKey = $prefix === '' ? $key : "{$prefix}.{$key}";

            if (is_array($value)) {
                // Register the branch itself too: a translation helper call can legally
                // return a whole sub-array (e.g. for select options), not just leaves.
                $result[$fullKey] = true;
                $result += $this->flatten($value, $fullKey);
            } else {
                $result[$fullKey] = true;
            }
        }

        return $result;
    }
}
