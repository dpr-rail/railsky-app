<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\EventType;
use App\Models\EventFactor;
use App\Models\SeverityLevel;
use App\Models\EventStatus;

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
            ['name' => 'Niedrig', 'description' => 'Geringe Auswirkungen'],
            ['name' => 'Mittel', 'description' => 'Moderate Auswirkungen'],
            ['name' => 'Hoch', 'description' => 'Erhebliche Auswirkungen'],
            ['name' => 'Kritisch', 'description' => 'Schwerwiegende Auswirkungen'],
            ['name' => 'Katastrophal', 'description' => 'Katastrophale Auswirkungen'],
        ];

        foreach ($severityLevels as $severityLevel) {
            SeverityLevel::create($severityLevel);
        }

        // Event Statuses
        $eventStatuses = [
            ['name' => 'Gemeldet'],
            ['name' => 'In Bearbeitung'],
            ['name' => 'Unter Untersuchung'],
            ['name' => 'Warten auf Rückmeldung'],
            ['name' => 'Gelöst'],
            ['name' => 'Geschlossen'],
            ['name' => 'Abgebrochen'],
        ];

        foreach ($eventStatuses as $eventStatus) {
            EventStatus::create($eventStatus);
        }
    }
}
