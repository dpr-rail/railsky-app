<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ExportTranslations extends Command
{
    protected $signature = 'translations:export';

    protected $description = 'Export translations from database to language files';

    public function handle()
    {
        $this->info('Exporting translations from database to language files...');

        $locales = ['en', 'de'];

        foreach ($locales as $locale) {
            $translations = Translation::where('locale', $locale)->get();

            // Group translations by file (everything before the second dot)
            $groupedTranslations = [];

            foreach ($translations as $translation) {
                // Split the key: railsky.resources.user.navigation_label -> railsky, resources, user, navigation_label
                $keyParts = explode('.', $translation->key);

                if (count($keyParts) >= 2) {
                    $file = $keyParts[0]; // 'railsky'
                    $path = implode('.', array_slice($keyParts, 1)); // 'resources.user.navigation_label'

                    if (! isset($groupedTranslations[$file])) {
                        $groupedTranslations[$file] = [];
                    }

                    // Set nested array value
                    $this->setNestedValue($groupedTranslations[$file], $path, $translation->value);
                }
            }

            // Write to files
            foreach ($groupedTranslations as $file => $data) {
                $filePath = lang_path("{$locale}/{$file}.php");

                // Ensure directory exists
                File::ensureDirectoryExists(dirname($filePath));

                $content = "<?php\n\nreturn ".var_export($data, true).";\n";
                File::put($filePath, $content);

                $this->line("Created: {$filePath}");
            }
        }

        $this->info('Translation export completed!');

        return 0;
    }

    private function setNestedValue(&$array, $key, $value)
    {
        $keys = explode('.', $key);
        $current = &$array;

        foreach ($keys as $k) {
            if (! isset($current[$k]) || ! is_array($current[$k])) {
                $current[$k] = [];
            }
            $current = &$current[$k];
        }

        $current = $value;
    }
}
