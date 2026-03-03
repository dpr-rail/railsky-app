<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class MigrateFileTranslationsToDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'translations:migrate-files';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrate file-based translations to the database.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting file-based translation migration...');

        $locales = config('app.supported_locales', ['en', 'de']);

        foreach ($locales as $locale) {
            $this->info("Processing locale: {$locale}");
            $path = lang_path($locale);

            if (! File::isDirectory($path)) {
                $this->warn("Directory not found for locale: {$locale}. Skipping.");

                continue;
            }

            $files = File::allFiles($path);

            foreach ($files as $file) {
                $group = $file->getFilenameWithoutExtension();
                $translations = include $file->getRealPath();

                if (! is_array($translations)) {
                    $this->warn("File {$file->getRealPath()} does not return an array. Skipping.");

                    continue;
                }

                $this->processTranslations($translations, $group, $locale);
            }
        }

        $this->info('Translation migration completed successfully.');
    }

    /**
     * Recursively process and store translations.
     */
    protected function processTranslations(array $translations, string $group, string $locale, string $parentKey = '')
    {
        foreach ($translations as $key => $value) {
            $fullKey = $parentKey ? "{$parentKey}.{$key}" : $key;

            if (is_array($value)) {
                $this->processTranslations($value, $group, $locale, $fullKey);
            } else {
                Translation::updateOrCreate(
                    [
                        'group' => $group,
                        'key' => $fullKey,
                        'locale' => $locale,
                    ],
                    [
                        'value' => $value,
                    ]
                );
                $this->line("  Migrated: [{$locale}] {$group}.{$fullKey}");
            }
        }
    }
}
