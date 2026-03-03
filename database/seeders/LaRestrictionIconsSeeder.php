<?php

namespace Database\Seeders;

use App\Models\InfRestrictionIcon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;

class LaRestrictionIconsSeeder extends Seeder
{
    /**
     * Seed La restriction icons from the DB Netz Tages-La XML file.
     *
     * Usage:
     * - Central DB: php artisan db:seed --class=LaRestrictionIconsSeeder
     * - Tenant DB:  php artisan tenants:run db:seed --option="class=LaRestrictionIconsSeeder"
     * - Specific Tenant: php artisan tenants:run db:seed --option="class=LaRestrictionIconsSeeder" --tenants=evu-zehnhausen
     */
    public function run(): void
    {
        // Try multiple possible paths for the XML file
        $possiblePaths = [
            base_path('../additional requirements/2026-02-08_Tages-La_Mitte.xml'),
            base_path('additional requirements/2026-02-08_Tages-La_Mitte.xml'),
            storage_path('app/la-icons/2026-02-08_Tages-La_Mitte.xml'),
        ];

        $xmlPath = null;
        foreach ($possiblePaths as $path) {
            if (file_exists($path)) {
                $xmlPath = $path;
                break;
            }
        }

        if (! $xmlPath) {
            $this->command?->warn('XML file not found in any of the expected locations');
            $this->command?->info('Seeding default icons instead...');
            $this->seedDefaultIcons();

            return;
        }

        $this->command?->info('Loading La icons from XML file: '.$xmlPath);

        try {
            $xml = simplexml_load_file($xmlPath);

            if (! $xml || ! isset($xml->symboleUndAbkuerzungen)) {
                $this->command?->error('Could not parse XML or find symboleUndAbkuerzungen section');
                $this->seedDefaultIcons();

                return;
            }

            $count = 0;
            foreach ($xml->symboleUndAbkuerzungen->symbolOderAbkuerzung as $entry) {
                // Skip entries that are only abbreviations (no symbol)
                if (! isset($entry->symbol)) {
                    // Handle abbreviations
                    if (isset($entry->abkuerzung) && isset($entry->bedeutung)) {
                        // We could store abbreviations in a separate table if needed
                        continue;
                    }

                    continue;
                }

                $symbol = $entry->symbol;
                $nummer = (string) $symbol->nummer;
                $title = (string) $symbol->title;
                $data = (string) $symbol->data;
                $bedeutung = isset($entry->bedeutung) ? (string) $entry->bedeutung : '';

                // Clean up the bedeutung (remove line breaks and extra whitespace)
                $bedeutung = preg_replace('/\s+/', ' ', trim($bedeutung));

                // Generate a code from the nummer
                $code = 'la_'.str_pad($nummer, 3, '0', STR_PAD_LEFT);

                // Determine category based on nummer or content
                $category = $this->determineCategory($nummer, $bedeutung);

                InfRestrictionIcon::updateOrCreate(
                    ['code' => $code],
                    [
                        'name_de' => $bedeutung ?: "La-Symbol $nummer",
                        'name_en' => $bedeutung ?: "La Symbol $nummer",
                        'base64_image' => $data,
                        'svg_content' => null,
                        'category' => $category,
                        'is_system_icon' => true,
                        'sort_order' => (int) $nummer,
                    ]
                );

                $count++;
            }

            $this->command?->info("Successfully imported $count La icons from XML.");
        } catch (\Exception $e) {
            $this->command?->error('Error parsing XML: '.$e->getMessage());
            Log::error('LaRestrictionIconsSeeder error: '.$e->getMessage());
            $this->seedDefaultIcons();
        }
    }

    /**
     * Determine the category based on the icon number or description.
     */
    protected function determineCategory(string $nummer, string $bedeutung): string
    {
        $bedeutungLower = strtolower($bedeutung);

        // Speed-related icons
        if (
            str_contains($bedeutungLower, 'geschwindigkeit') ||
            str_contains($bedeutungLower, 'langsamfahrstelle') ||
            str_contains($bedeutungLower, 'lf ') ||
            str_contains($bedeutungLower, 'km/h')
        ) {
            return InfRestrictionIcon::CATEGORY_SPEED;
        }

        // Warning icons
        if (
            str_contains($bedeutungLower, 'warnung') ||
            str_contains($bedeutungLower, 'achtung') ||
            str_contains($bedeutungLower, 'vorsicht') ||
            str_contains($bedeutungLower, 'gefahr')
        ) {
            return InfRestrictionIcon::CATEGORY_WARNING;
        }

        // Default to information
        return InfRestrictionIcon::CATEGORY_INFORMATION;
    }

    /**
     * Seed default icons if XML is not available.
     */
    protected function seedDefaultIcons(): void
    {
        $defaultIcons = [
            [
                'code' => 'la_speed_reduced',
                'name_de' => 'Langsamfahrstelle',
                'name_en' => 'Speed Restriction',
                'category' => InfRestrictionIcon::CATEGORY_SPEED,
                'sort_order' => 1,
            ],
            [
                'code' => 'la_speed_end',
                'name_de' => 'Ende Langsamfahrstelle',
                'name_en' => 'End of Speed Restriction',
                'category' => InfRestrictionIcon::CATEGORY_SPEED,
                'sort_order' => 2,
            ],
            [
                'code' => 'la_warning',
                'name_de' => 'Warnhinweis',
                'name_en' => 'Warning',
                'category' => InfRestrictionIcon::CATEGORY_WARNING,
                'sort_order' => 10,
            ],
            [
                'code' => 'la_info',
                'name_de' => 'Information',
                'name_en' => 'Information',
                'category' => InfRestrictionIcon::CATEGORY_INFORMATION,
                'sort_order' => 20,
            ],
            [
                'code' => 'la_new',
                'name_de' => 'Neu hinzugekommen oder geändert',
                'name_en' => 'New or Changed',
                'category' => InfRestrictionIcon::CATEGORY_INFORMATION,
                'sort_order' => 30,
            ],
        ];

        foreach ($defaultIcons as $icon) {
            InfRestrictionIcon::updateOrCreate(
                ['code' => $icon['code']],
                array_merge($icon, [
                    'is_system_icon' => true,
                    'svg_content' => null,
                    'base64_image' => null,
                ])
            );
        }

        $this->command?->info('Seeded '.count($defaultIcons).' default icons.');
    }
}
