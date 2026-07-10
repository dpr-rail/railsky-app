<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class CheckTranslationDrift extends Command
{
    protected $signature = 'translations:check-drift';

    protected $description = 'Report keys that exist in lang/de/*.php but not lang/en/*.php, or vice versa';

    public function handle(): int
    {
        $deFiles = collect(File::files(lang_path('de')))
            ->filter(fn ($file) => $file->getExtension() === 'php')
            ->keyBy(fn ($file) => $file->getFilenameWithoutExtension());

        $enFiles = collect(File::files(lang_path('en')))
            ->filter(fn ($file) => $file->getExtension() === 'php')
            ->keyBy(fn ($file) => $file->getFilenameWithoutExtension());

        $allGroups = $deFiles->keys()->merge($enFiles->keys())->unique()->sort();
        $hasDrift = false;

        foreach ($allGroups as $group) {
            if (! $deFiles->has($group)) {
                $this->error("lang/de/{$group}.php is missing (exists only in en/)");
                $hasDrift = true;

                continue;
            }

            if (! $enFiles->has($group)) {
                $this->error("lang/en/{$group}.php is missing (exists only in de/)");
                $hasDrift = true;

                continue;
            }

            $de = $this->flatten(require $deFiles[$group]->getPathname());
            $en = $this->flatten(require $enFiles[$group]->getPathname());

            $deOnly = array_diff_key($de, $en);
            $enOnly = array_diff_key($en, $de);

            if (empty($deOnly) && empty($enOnly)) {
                continue;
            }

            $hasDrift = true;
            $this->warn("--- {$group} ---");

            foreach ($deOnly as $key => $value) {
                $this->line("  DE-only: {$key}");
            }

            foreach ($enOnly as $key => $value) {
                $this->line("  EN-only: {$key}");
            }
        }

        if (! $hasDrift) {
            $this->info('No translation key drift found between lang/de and lang/en.');

            return self::SUCCESS;
        }

        return self::FAILURE;
    }

    private function flatten(array $array, string $prefix = ''): array
    {
        $result = [];

        foreach ($array as $key => $value) {
            $fullKey = $prefix === '' ? $key : "{$prefix}.{$key}";

            if (is_array($value)) {
                $result += $this->flatten($value, $fullKey);
            } else {
                $result[$fullKey] = $value;
            }
        }

        return $result;
    }
}
