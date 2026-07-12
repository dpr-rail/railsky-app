<?php

namespace Database\Seeders;

use App\Models\EventFactor;
use App\Models\EventStatus;
use App\Models\SeverityLevel;
use Illuminate\Database\Seeder;

class EventManagementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Only seed if tables are empty

        // Event Factors
        $eventFactors = [
            ['name' => 'Menschliches Versagen'],
            ['name' => 'Technisches Versagen'],
            ['name' => 'Organisatorische Mängel'],
            ['name' => 'Externe Einflüsse'],
            ['name' => 'Kommunikationsfehler'],
            ['name' => 'Unzureichende Ausbildung'],
            ['name' => 'Wartungsmängel'],
        ];

        foreach ($eventFactors as $eventFactor) {
            EventFactor::create($eventFactor);
        }

        // Severity Levels
        $severityLevels = [
            ['name' => 'Niedrig', 'name_de' => 'Niedrig', 'description' => 'Geringe Auswirkungen', 'description_de' => 'Geringe Auswirkungen'],
            ['name' => 'Mittel', 'name_de' => 'Mittel', 'description' => 'Moderate Auswirkungen', 'description_de' => 'Moderate Auswirkungen'],
            ['name' => 'Hoch', 'name_de' => 'Hoch', 'description' => 'Erhebliche Auswirkungen', 'description_de' => 'Erhebliche Auswirkungen'],
            ['name' => 'Kritisch', 'name_de' => 'Kritisch', 'description' => 'Schwerwiegende Auswirkungen', 'description_de' => 'Schwerwiegende Auswirkungen'],
            ['name' => 'Katastrophal', 'name_de' => 'Katastrophal', 'description' => 'Katastrophale Auswirkungen', 'description_de' => 'Katastrophale Auswirkungen'],
        ];

        foreach ($severityLevels as $severityLevel) {
            SeverityLevel::create($severityLevel);
        }

        // Event Statuses
        $eventStatuses = [
            ['name' => 'Gemeldet', 'name_de' => 'Gemeldet'],
            ['name' => 'In Bearbeitung', 'name_de' => 'In Bearbeitung'],
            ['name' => 'Unter Untersuchung', 'name_de' => 'Unter Untersuchung'],
            ['name' => 'Warten auf Rückmeldung', 'name_de' => 'Warten auf Rückmeldung'],
            ['name' => 'Gelöst', 'name_de' => 'Gelöst'],
            ['name' => 'Geschlossen', 'name_de' => 'Geschlossen'],
            ['name' => 'Abgebrochen', 'name_de' => 'Abgebrochen'],
        ];

        foreach ($eventStatuses as $eventStatus) {
            EventStatus::create($eventStatus);
        }
    }
}
