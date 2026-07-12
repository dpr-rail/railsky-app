<?php

namespace Database\Seeders;

use App\Models\EventFactor;
use App\Models\EventStatus;
use App\Models\EventType;
use App\Models\SeverityLevel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class CSMASLPSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedEventTypes();
        $this->seedEventFactors();
        $this->seedSeverityLevels();
        $this->seedEventStatuses();
    }

    private function seedEventTypes(): void
    {
        // Only seed if table is empty
        if (EventType::count() > 0) {
            return;
        }

        $csvFiles = [
            'category-a-event-types-source.csv',
            'category-b-event-types-source.csv',
            'category-c-event-types-source.csv',
        ];

        foreach ($csvFiles as $file) {
            $path = base_path("../CSMASLP/{$file}");
            if (File::exists($path)) {
                echo "Processing {$file}".PHP_EOL;

                // Read file with proper encoding
                $content = file_get_contents($path);
                $content = mb_convert_encoding($content, 'UTF-8', 'UTF-8');

                // Split into lines and parse CSV
                $lines = str_getcsv($content, "\n");
                $header = array_shift($lines); // Remove header

                $count = 0;
                foreach ($lines as $line) {
                    if (empty(trim($line))) {
                        continue;
                    } // Skip empty lines

                    $row = str_getcsv($line);
                    if (count($row) >= 4 && ! empty(trim($row[0]))) {
                        // Clean description field
                        $description = $row[3] ?? null;
                        if ($description) {
                            $description = preg_replace('/[^\x20-\x7E\x0A\x0D\s]/', ' ', $description);
                            $description = preg_replace('/\s+/', ' ', $description);
                            $description = trim($description);
                        }

                        try {
                            EventType::create([
                                'csv_id' => trim($row[0]),
                                'code' => trim($row[1]),
                                'name' => trim($row[2]),
                                'description' => $description ?: null,
                                'broader' => ! empty(trim($row[4] ?? '')) ? trim($row[4]) : null,
                                'is_active' => true,
                            ]);
                            $count++;
                        } catch (\Exception $e) {
                            echo 'Error with row: '.$line.' - '.$e->getMessage().PHP_EOL;
                        }
                    }
                }
                echo "Created {$count} event types from {$file}".PHP_EOL;
            }
        }
    }

    private function seedEventFactors(): void
    {
        // Only seed if table is empty
        if (EventFactor::count() > 0) {
            return;
        }

        $csvFiles = [
            ['file' => 'contributing-factors-source.csv', 'type' => 'contributing'],
            ['file' => 'systemic-factors-source.csv', 'type' => 'systemic'],
        ];

        foreach ($csvFiles as $fileInfo) {
            $path = base_path("../CSMASLP/{$fileInfo['file']}");
            if (File::exists($path)) {
                echo "Processing {$fileInfo['file']} as {$fileInfo['type']}".PHP_EOL;

                // Read file with proper encoding
                $content = file_get_contents($path);
                $content = mb_convert_encoding($content, 'UTF-8', 'UTF-8');

                // Split into lines and parse CSV
                $lines = str_getcsv($content, "\n");
                $header = array_shift($lines); // Remove header

                $count = 0;
                foreach ($lines as $line) {
                    if (empty(trim($line))) {
                        continue;
                    } // Skip empty lines

                    $row = str_getcsv($line);
                    if (count($row) >= 3 && ! empty(trim($row[0]))) {
                        // Clean definition field
                        $definition = $row[3] ?? null;
                        if ($definition) {
                            $definition = preg_replace('/[^\x20-\x7E\x0A\x0D\s]/', ' ', $definition);
                            $definition = preg_replace('/\s+/', ' ', $definition);
                            $definition = trim($definition);
                        }

                        try {
                            EventFactor::create([
                                'csv_id' => trim($row[0]),
                                'code' => trim($row[1]),
                                'name' => trim($row[2]),
                                'definition' => $definition ?: null,
                                'broader' => ! empty(trim($row[4] ?? '')) ? trim($row[4]) : null,
                                'top_concept_of' => ! empty(trim($row[5] ?? '')) ? trim($row[5]) : null,
                                'type' => $fileInfo['type'],
                                'is_active' => true,
                            ]);
                            $count++;
                        } catch (\Exception $e) {
                            echo 'Error with row: '.$line.' - '.$e->getMessage().PHP_EOL;
                        }
                    }
                }
                echo "Created {$count} factors from {$fileInfo['file']}".PHP_EOL;
            }
        }
    }

    private function seedSeverityLevels(): void
    {
        // Only seed if table is empty
        if (SeverityLevel::count() > 0) {
            return;
        }

        $severityLevels = [
            ['code' => 'LOW', 'name' => 'Niedrig', 'name_de' => 'Niedrig', 'description' => 'Geringe Auswirkungen', 'description_de' => 'Geringe Auswirkungen'],
            ['code' => 'MED', 'name' => 'Mittel', 'name_de' => 'Mittel', 'description' => 'Moderate Auswirkungen', 'description_de' => 'Moderate Auswirkungen'],
            ['code' => 'HIGH', 'name' => 'Hoch', 'name_de' => 'Hoch', 'description' => 'Erhebliche Auswirkungen', 'description_de' => 'Erhebliche Auswirkungen'],
            ['code' => 'CRIT', 'name' => 'Kritisch', 'name_de' => 'Kritisch', 'description' => 'Schwerwiegende Auswirkungen', 'description_de' => 'Schwerwiegende Auswirkungen'],
            ['code' => 'CAT', 'name' => 'Katastrophal', 'name_de' => 'Katastrophal', 'description' => 'Katastrophale Auswirkungen', 'description_de' => 'Katastrophale Auswirkungen'],
        ];

        foreach ($severityLevels as $level) {
            SeverityLevel::create($level);
        }
    }

    private function seedEventStatuses(): void
    {
        // Only seed if table is empty
        if (EventStatus::count() > 0) {
            return;
        }

        $eventStatuses = [
            ['code' => 'REP', 'name' => 'Gemeldet', 'name_de' => 'Gemeldet'],
            ['code' => 'PROG', 'name' => 'In Bearbeitung', 'name_de' => 'In Bearbeitung'],
            ['code' => 'INV', 'name' => 'Unter Untersuchung', 'name_de' => 'Unter Untersuchung'],
            ['code' => 'PEND', 'name' => 'Warten auf Rückmeldung', 'name_de' => 'Warten auf Rückmeldung'],
            ['code' => 'RES', 'name' => 'Gelöst', 'name_de' => 'Gelöst'],
            ['code' => 'CLOSED', 'name' => 'Geschlossen', 'name_de' => 'Geschlossen'],
            ['code' => 'CANC', 'name' => 'Abgebrochen', 'name_de' => 'Abgebrochen'],
        ];

        foreach ($eventStatuses as $status) {
            EventStatus::create($status);
        }
    }
}
