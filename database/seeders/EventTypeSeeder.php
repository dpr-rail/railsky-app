<?php

namespace Database\Seeders;

use App\Models\EventType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EventTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing data
        EventType::truncate();

        // Professional German translations for railway/safety terminology
        $translations = [
            // Direct professional translations without automatic conversion
        ];

        // Process each CSV file
        $csvFiles = [
            'A' => base_path('../CSMASLP/category-a-event-types-source.csv'),
            'B' => base_path('../CSMASLP/category-b-event-types-source.csv'),
            'C' => base_path('../CSMASLP/category-c-event-types-source.csv'),
        ];

        foreach ($csvFiles as $category => $filePath) {
            $this->processCSVFile($filePath, $category, $translations);
        }
    }

    private function processCSVFile($filePath, $category, $translations): void
    {
        if (!file_exists($filePath)) {
            $this->command->warn("CSV file not found: {$filePath}");
            return;
        }

        $handle = fopen($filePath, 'r');
        $header = fgetcsv($handle); // Skip header row

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 5) continue; // Skip incomplete rows

            $csvId = $row[0];
            $code = $row[1];
            $name = $row[2];
            $definition = $row[3];
            $broader = $row[4];

            // Clean text from invalid UTF-8 sequences and special characters
            $name = $this->cleanText($name);
            $definition = $this->cleanText($definition);

            // Translate name and definition
            $nameDE = $this->translateText($name, $translations);
            $definitionDE = $this->translateText($definition, $translations);

            // Create or update event type
            EventType::updateOrCreate(
                ['code' => trim($code)],
                [
                    'csv_id' => $csvId,
                    'name' => $name,
                    'name_de' => $nameDE,
                    'description' => $definition,
                    'description_de' => $definitionDE,
                    'category' => $category,
                    'broader' => $broader !== $category ? $broader : null,
                    'color' => $this->getCategoryColor($category),
                    'is_active' => true,
                    'sort_order' => 0,
                ]
            );

            $this->command->info("Imported: {$code} - {$name}");
        }

        fclose($handle);
    }

    private function cleanText($text): string
    {
        // Convert to UTF-8 and remove invalid sequences
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');

        // Replace common problematic characters
        $replacements = [
            "\xEF\xBF\xBD" => '"', // replacement character
            "\xE2\x80\x9C" => '"', // left double quote
            "\xE2\x80\x9D" => '"', // right double quote
            "\xE2\x80\x98" => "'", // left single quote
            "\xE2\x80\x99" => "'", // right single quote
            "\xE2\x80\x93" => '-', // en dash
            "\xE2\x80\x94" => '-', // em dash
            "\xE2\x80\xA2" => '•', // bullet
        ];

        foreach ($replacements as $search => $replace) {
            $text = str_replace($search, $replace, $text);
        }

        // Remove any remaining non-UTF-8 characters
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);

        return trim($text);
    }

    private function translateText($text, $translations): string
    {
        // Professional manual translations for specific terms
        $manualTranslations = [
            // Category A - Accidents
            'Collisions' => 'Kollisionen',
            'Collision of train with a train/rail vehicle' => 'Zugkollision mit Zug/Schienenfahrzeug',
            'Collision of train with obstacle within the clearance gauge' => 'Zugkollision mit Hindernis im Lichtraumprofil',
            'Collision of one or more rail vehicles with another rail vehicle' => 'Kollision von Schienenfahrzeugen untereinander',
            'Collision of one or more rail vehicles with obstacle within the clearance gauge' => 'Kollision von Schienenfahrzeugen mit Hindernis im Lichtraumprofil',
            'Other collision type' => 'Sonstige Kollisionsart',
            'Derailments' => 'Entgleisungen',
            'Derailment of train' => 'Zugentgleisung',
            'Derailment of one or more rail vehicles' => 'Entgleisung von Schienenfahrzeugen',
            'Other derailment type' => 'Sonstige Entgleisungsart',
            'Level Crossing Accident' => 'Bahnübergangsunfall',
            'Level Crossing Accident involving a train' => 'Bahnübergangsunfall mit Zug',
            'Level Crossing Accident involving a train and pedestrians' => 'Bahnübergangsunfall zwischen Zug und Fußgängern',
            'Level Crossing Accident involving a train and crossing vehicles' => 'Bahnübergangsunfall zwischen Zug und Straßenfahrzeug',
            'Level Crossing Accident involving one or more rail vehicles' => 'Bahnübergangsunfall mit Schienenfahrzeugen',
            'Other level crossing accident' => 'Sonstiger Bahnübergangsunfall',
            'Accidents to persons involving rolling stock in motion' => 'Personenschäden durch fahrendes Rollmaterial',
            'Accidents to persons involving a train in motion' => 'Personenschäden durch fahrenden Zug',
            'Accidents to persons involving rail vehicle in motion' => 'Personenschäden durch fahrende Schienenfahrzeuge',
            'Other accidents to persons involving rolling stock in motion' => 'Sonstige Personenschäden durch fahrendes Rollmaterial',
            'Fire (or explosion) in rolling stock' => 'Brand (oder Explosion) in Rollmaterial',
            'Fire (or explosion) in a train' => 'Brand (oder Explosion) in einem Zug',
            'Fire (or explosion) involving one or more rail vehicles' => 'Brand (oder Explosion) in Schienenfahrzeugen',
            'Others fire (or explosion) in rolling stock' => 'Sonstige Brände (oder Explosionen) in Rollmaterial',
            'Other accident' => 'Sonstiger Unfall',
            'Electric shock' => 'Elektrischer Schlag',
            'Cargo/freight falling from a height' => 'Herabfallende Ladung/Fracht',
            'Dangerous goods accident not related to another type A event' => 'Gefahrgutunfall ohne Bezug zu anderem A-Ereignis',
            'Other' => 'Sonstiges',
            'Suicides and attempted suicides (voluntary reporting)' => 'Suizide und Suizidversuche (freiwillige Meldung)',
            'Suicide (voluntary reporting)' => 'Suizid (freiwillige Meldung)',
            'Attempted suicide (voluntary reporting)' => 'Suizidversuch (freiwillige Meldung)',

            // Category B - Operational Failures
            'Operation failures' => 'Betriebsstörungen',
            'Failure to operate the infrastructure' => 'Infrastrukturbetriebsstörung',
            'Improper routing' => 'Falsche Fahrwegeinstellung',
            'On track plant incorrectly outside possession' => 'Gleisbaumaschine unerlaubt außerhalb Sperrung',
            'Pushed switch' => 'Aufgedrückte Weiche',
            'Long stop in tunnel' => 'Langer Halt im Tunnel',
            'Other failure to operate the infrastructure' => 'Sonstige Infrastrukturbetriebsstörung',
            'Failure to operate a train or rail vehicle' => 'Zug-/Fahrzeugbetriebsstörung',
            'Signal passed at danger with passing of a danger point' => 'Halt zeigendes Signal überfahren mit Gefahrenstelle',
            'Signal passed at danger without passing a danger point' => 'Halt zeigendes Signal überfahren ohne Gefahrenstelle',
            'Runaway' => 'Wegrollender Zug/Fahrzeug',
            'Over-speeding' => 'Geschwindigkeitsüberschreitung',
            'Loading irregularity' => 'Beladeunregelmäßigkeit',
            'Train composition Failure' => 'Zugbildungsfehler',
            'Train available for boarding or alignment outside platform' => 'Zug zum Ein-/Ausstieg außerhalb Bahnsteig',
            'Person entrapment in door' => 'Einklemmung von Personen in Türen',
            'Train running with open door' => 'Fahrt mit offenen Türen',
            'Severe brake' => 'Scharfe Bremsung',
            'Brake not correctly set for load' => 'Bremse nicht lastgerecht eingestellt',
            'Other failure to operate a train or rail vehicle' => 'Sonstige Zug-/Fahrzeugbetriebsstörung',
            'Other un-coded operation failure' => 'Sonstige nicht kodierte Betriebsstörung',
            'Technical Failure of the rolling stock' => 'Technische Störung des Rollmaterials',
            'Failure of the wheelset' => 'Radsatzstörung',
            'Broken wheel on rolling stock' => 'Radbruch an Rollmaterial',
            'Broken axle on rolling stock' => 'Achsbruch an Rollmaterial',
            'Hot axle box and/or hot wheel' => 'Heißläufer Achslager/Rad',
            'Failure of the bogie' => 'Drehgestellstörung',
            'Suspension system failure' => 'Federungsstörung',
            'Other failure of the wheelset' => 'Sonstige Radsatzstörung',
            'Failure of the braking system' => 'Bremsstörung',
            'Brake not operating with the planned performance' => 'Bremse mit unplanmäßiger Leistung',
            'Other failure of the braking system' => 'Sonstige Bremsstörung',
            'Other failures of the rolling stock' => 'Sonstige Rollmaterialstörungen',
            'Wrong side signalling (on-board) failure' => 'Fahrzeugführungsanlage-Störung',
            'Odometry error' => 'Wegmessfehler',
            'Train detection equipment failure (on-board)' => 'Zugdetektionsausrüstung-Störung (fahrzeugseitig)',
            'Losing of rolling stock parts' => 'Verlust von Rollmaterialteilen',
            'Traction motor failure (electrical)' => 'Fahrmotorstörung (elektrisch)',
            'Diesel engine failure' => 'Dieselmotorstörung',
            'Coupling failure' => 'Kupplungsstörung',
            'Doors failure' => 'Türstörung',
            'Loss of ventilation' => 'Lüftungsausfall',
            'Twisted underframe' => 'Verwundener Wagenkasten',
            'Other un-coded technical failure of the rolling stock' => 'Sonstige nicht kodierte technische Rollmaterialstörung',
            'Technical Failure of the infrastructure' => 'Technische Infrastrukturstörung',
            'Failure of the track' => 'Gleislagerstörung',
            'Broken rail' => 'Schienenbruch',
            'Track buckle and other track misalignment' => 'Gleislagefehler und sonstige Spurweitenfehler',
            'Gauge spread' => 'Spurerweiterung',
            'Track twist' => 'Gleisverwindung',
            'Improper rail fastening and joints' => 'Fehlerhafte Schienenbefestigung und -verbindung',
            'Other track buckle and track misalignment' => 'Sonstige Gleislagefehler',
            'Wrong side signalling (infrastructure) failure' => 'Signalanlage-Störung (infrastrukturseitig)',
            'Switch and crossing failure' => 'Weichen- und Kreuzungsstörung',
            'Failure of the level crossing equipment' => 'Bahnübergangsanlage-Störung',
            'Other failure of the track' => 'Sonstige Gleisanlagenstörung',
            'Structures failure' => 'Bauwerksschäden',
            'Tunnel failure' => 'Tunnelschaden',
            'Viaduct failure' => 'Viaduktschaden',
            'Culvert failures' => 'Durchlassschäden',
            'Rail bridge structural failure' => 'Eisenbahnbrückenschaden',
            'Over line bridge (e.g. pedestrian) failure' => 'Überführungsschaden (z.B. Fußgänger)',
            'Station (building) Structure failure' => 'Bahnhofsgebäudeschaden',
            'Platform failure' => 'Bahnsteigschaden',
            'Disorder of earthworks/embankment failure' => 'Erdbauwerks-/Dammbeschädigungen',
            'Other structures failure' => 'Sonstige Bauwerksschäden',
            'Other failures of the infrastructure' => 'Sonstige Infrastrukturstörungen',
            'Power supply equipment failure' => 'Energieversorgungsanlage-Störung',
            'Train detection equipment failure (trackside)' => 'Zugdetektionsausrüstung-Störung (streckenseitig)',
            'Overhead contact line failure' => 'Oberleitung-Störung',
            'Other un-coded technical failure of the infrastructure' => 'Sonstige nicht kodierte technische Infrastrukturstörung',
            'Other category B event types' => 'Sonstige B-Ereignistypen',
            'Fire in proximity of rail infrastructure' => 'Brand in der Nähe von Eisenbahninfrastruktur',
            'Unauthorised presence of staff/employees on railway system' => 'Unbefugtes Betreten durch Personal/Mitarbeiter',
            'Unauthorised presence of other third parties on the railway system' => 'Unbefugtes Betreten durch sonstige Dritte',
            'Improper or incautious use of authorised passages between platforms in the stations' => 'Unsachgemäße Nutzung von Bahnsteigverbindungen',
            'Dangerous goods incidents not related to another type B event' => 'Gefahrgut-Ereignisse ohne Bezug zu anderem B-Ereignis',
            'Other  un-coded category B event types' => 'Sonstige nicht kodierte B-Ereignistypen',

            // Category C - System Performance
            'Railway system performance' => 'Eisenbahnsystem-Leistung',
            'To provide power for train (or vehicle) operations in normal operations, or situations where there are disruptions or engineering work' => 'Energieversorgung für Zugbetrieb im Normal- oder Störfall bzw. bei Bauarbeiten',
            'Variation in function \'Take up power control duties\'' => 'Abweichung bei Funktion "Übernahme Energiedisposition"',
            'Variation in function \'Monitor power\'' => 'Abweichung bei Funktion "Energieüberwachung"',
            'Variation in function \'Provision of traction supply\'' => 'Abweichung bei Funktion "Bereitstellung Fahrstromversorgung"',
            'Variation in function \'Detect irregularity\'' => 'Abweichung bei Funktion "Störungserkennung"',
            'Variation in function \'Agreement of isolation\'' => 'Abweichung bei Funktion "Freischaltungsabsprache"',
            'Variation in function \'Formal agreement for control of the line\'' => 'Abweichung bei Funktion "Streckenerlaubnis"',
            'Variation in function \'Apply isolation\'' => 'Abweichung bei Funktion "Freischaltung durchführen"',
            'Variation in function \'Return of power / remove isolation\'' => 'Abweichung bei Funktion "Wiedereinschaltung/Freischaltung beenden"',
            'To respond to incidents and occurrences, including arrangements for safety and initiation of remedial actions' => 'Störfallmanagement inkl. Sicherheitsmaßnahmen und Abhilfemaßnahmen',
            'Variation in function \'Conduct immediate mitigation, containment\'' => 'Abweichung bei Funktion "Sofortmaßnahmen/Eindämmung"',
            'Variation in function \'Gather and communicate incident information\'' => 'Abweichung bei Funktion "Störungsinfo sammeln und kommunizieren"',
            'Variation in function \'Protect incident/event area\'' => 'Abweichung bei Funktion "Ereignisstellenschutz"',
            'Variation in function \'Verify work arrangements\'' => 'Abweichung bei Funktion "Arbeitsplatzabstimmung"',
            'Variation in function \'Ensure status of infrastructure\'' => 'Abweichung bei Funktion "Infrastrukturzustand sicherstellen"',
            'Variation in function \'Coordinating failure and incident response\'' => 'Abweichung bei Funktion "Störungskoordination"',
            'Variation in function \'Anticipate delay\'' => 'Abweichung bei Funktion "Verspätungsvorausschau"',
            'Variation in function \'Re-planning train service\'' => 'Abweichung bei Funktion "Verkehrsumplanung"',
            'Variation in function \'Ensure passenger and personnel safety\'' => 'Abweichung bei Funktion "Fahrgast-/Personalsicherheit"',
            'Variation in function \'Rectifying the incident\'' => 'Abweichung bei Funktion "Störungsbeseitigung"',
            'Variation in function \'Protect evidence\'' => 'Abweichung bei Funktion "Spurensicherung"',
            'To maintain, repair and extend the infrastructure' => 'Infrastruktur instandhalten, reparieren und ausbauen',
            'Variation in function \'Identify engineering work requirements\'' => 'Abweichung bei Funktion "Baubedarfsermittlung"',
            'Variation in function \'Establish network access\'' => 'Abweichung bei Funktion "Netzzugang schaffen"',
            'Variation in function \'Formulate work plans\'' => 'Abweichung bei Funktion "Arbeitsplanung"',
            'Variation in function \'Allocate resources\'' => 'Abweichung bei Funktion "Ressourcenzuteilung"',
            'Variation in function \'Verify work arrangements\'' => 'Abweichung bei Funktion "Arbeitsplatzabstimmung"',
            'Variation in function \'Protect work area\'' => 'Abweichung bei Funktion "Arbeitsstellenschutz"',
            'Variation in function \'Supply of resources to work site?\'' => 'Abweichung bei Funktion "Ressourcenbereitstellung Baustelle"',
            'Variation in function \'Establish safe working environment\'' => 'Abweichung bei Funktion "Sichere Arbeitsumgebung"',
            'Variation in function \'Using trains, plant and machinery for engineering work\'' => 'Abweichung bei Funktion "Baustellenfahrzeuge/Maschinen"',
            'Variation in function \'Close down site on completion of work\'' => 'Abweichung bei Funktion "Baustellenräumung"',
            'Variation in function \'Supervision of teams and individuals\'' => 'Abweichung bei Funktion "Team-/Personalführung"',
            'Variation in function \'Carrying out trackside work\'' => 'Abweichung bei Funktion "Gleisarbeiten durchführen"',
            'To operate a train in normal operational situations and situations where disruption or problems occur' => 'Zugbetrieb im Normal- und Störfall',
            'Variation in function \'Ensure authority\'' => 'Abweichung bei Funktion "Fahrerlaubnis sicherstellen"',
            'Variation in function \'Despatch train\'' => 'Abweichung bei Funktion "Zugabfertigung"',
            'Variation in function \'Maintain appropriate speed\'' => 'Abweichung bei Funktion "Angemessene Geschwindigkeit"',
            'Variation in function \'Ensure train integrity and load integrity on journey\'' => 'Abweichung bei Funktion "Zug-/Ladungsintegrität"',
            'Variation in function \'Stopping train\'' => 'Abweichung bei Funktion "Zug anhalten"',
            'Variation in function \'Management of train control systems\'' => 'Abweichung bei Funktion "Zugsteuerungssysteme"',
            'Variation in function \'Operate level crossing\'' => 'Abweichung bei Funktion "Bahnübergangsbedienung"',
            'Variation in function \'Warnings to other rail users\'' => 'Abweichung bei Funktion "Warnung anderer Eisenbahnnutzer"',
            'Variation in function \'Stabling of vehicles\'' => 'Abweichung bei Funktion "Fahrzeugabstellung"',
            'Variation in function \'Provide information and support to passengers\'' => 'Abweichung bei Funktion "Fahrgastinformation/-betreuung"',
            'To control train movements in all operational circumstances' => 'Zugverkehrssteuerung in allen Betriebslagen',
            'Variation in function \'Take up control of train movement duties\'' => 'Abweichung bei Funktion "Übernahme Zugverkehrssteuerung"',
            'Variation in function \'Handover of responsibility\'' => 'Abweichung bei Funktion "Verantwortungsübergabe"',
            'Variation in function \'Monitor rail network\'' => 'Abweichung bei Funktion "Netzüberwachung"',
            'Variation in function \'Authorise train movements\'' => 'Abweichung bei Funktion "Zugfahrterlaubnis"',
            'Variation in function \'Route / re-route passenger or freight service\'' => 'Abweichung bei Funktion "Zugverkehrsleitung/-umleitung"',
            'Variation in function \'Record train movements\'' => 'Abweichung bei Funktion "Zugverkehrsdokumentation"',
            'Variation in function \'Anticipate delays or poor traffic flow\'' => 'Abweichung bei Funktion "Verkehrsflussvorhersage"',
            'Variation in function \'Deal with irregular train movements\'' => 'Abweichung bei Funktion "Unregelmäßige Zugfahrten"',
            'Variation in function \'Provide train identification\'' => 'Abweichung bei Funktion "Zugidentifikation"',
            'Variation in function \'Manage implementation of emergency / temporary speed restrictions\'' => 'Abweichung bei Funktion "Notfall-/Temporäre Geschwindigkeitsbeschränkungen"',
            'Variation in function \'Gather and communicate information\'' => 'Abweichung bei Funktion "Informationssammlung/-kommunikation"',
            'Variation in function \'Control level crossing\'' => 'Abweichung bei Funktion "Bahnübergangssteuerung"',
            'To prepare trains for service' => 'Zugvorbereitung für den Betrieb',
            'Variation in function \'Assembling vehicle formation\'' => 'Abweichung bei Funktion "Zugzusammenstellung"',
            'Variation in function \'Preparation of vehicles\'' => 'Abweichung bei Funktion "Fahrzeugvorbereitung"',
            'Variation in function \'Take up driving duties\'' => 'Abweichung bei Funktion "Übernahme Fahrdienst"',
            'Variation in function \'Loading of freight\'' => 'Abweichung bei Funktion "Güterverladung"',
            'To support passenger movements and well-being at stations' => 'Fahrgastbetreuung und -sicherheit an Bahnhöfen',
            'Variation in function \'to support preparing stations for use by passengers\'' => 'Abweichung bei Funktion "Bahnhofsvorbereitung für Fahrgäste"',
            'Variation in function \'to support assisting passengers\'' => 'Abweichung bei Funktion "Fahrgastbetreuung"',
            'Variation in function \'to support control of crowds\'' => 'Abweichung bei Funktion "Personenstromkontrolle"',
            'To check, inspect, maintain and repair rolling stock for service' => 'Rollmaterial prüfen, instandhalten und reparieren',
            'Variation in function \'Identify rolling stock maintenance/repair requirements\'' => 'Abweichung bei Funktion "Instandhaltungsbedarfsermittlung Rollmaterial"',
            'Variation in function \'Prepare rolling stock for inspection/intervention and return rolling stock after inspections/intervention\'' => 'Abweichung bei Funktion "Rollmaterial-Bereitstellung für Prüfung/Instandsetzung"',
            'Variation in function \'Inspect rolling stock\'' => 'Abweichung bei Funktion "Rollmaterialprüfung"',
            'Variation in function \'Installation of components onto vehicles normally in service\'' => 'Abweichung bei Funktion "Bauteileinbau in betrieblichen Fahrzeugen"',
            'Variation in function \'Maintenance/repair of components on vehicles normally in service\'' => 'Abweichung bei Funktion "Bauteilinstandsetzung an betrieblichen Fahrzeugen"',
            'Variation in function \'Servicing of rolling stock\'' => 'Abweichung bei Funktion "Rollmaterial-Wartung"',
            'To design a structural subsystem' => 'Strukturelles Teilsystem entwickeln',
            'Variation in function \'Define scope and purpose\'' => 'Abweichung bei Funktion "Umfang und Zweck definieren"',
            'Variation in function \'Establish system definition and application conditions\'' => 'Abweichung bei Funktion "Systemdefinition und Anwendungsbedingungen"',
            'Variation in function \'Identify risks\'' => 'Abweichung bei Funktion "Risikoidentifikation"',
            'Variation in function \'Specify system requirements\'' => 'Abweichung bei Funktion "Systemanforderungsspezifikation"',
            'Variation in function \'Apportion system requirements (sub-system and component level)\'' => 'Abweichung bei Funktion "Systemanforderungsaufteilung"',
            'To Install a structural subsystem' => 'Strukturelles Teilsystem installieren',
            'Variation in function \'Manufacture\'' => 'Abweichung bei Funktion "Herstellung"',
            'Variation in function \'Integration\'' => 'Abweichung bei Funktion "Integration"',
            'Variation in function \'Validate (incl. safety acceptance and commissioning)\'' => 'Abweichung bei Funktion "Validierung (inkl. Sicherheitsabnahme und Inbetriebnahme)"',
            'Variation in function \'Accept system (incl. entry in service)\'' => 'Abweichung bei Funktion "Systemabnahme (inkl. Inbetriebnahme)"',
            'Variation in function ?Decommissioning?\'' => 'Abweichung bei Funktion "Außerbetriebnahme"',
            'External events - Environmental' => 'Externe Ereignisse - Umwelt',
            'Earthquake' => 'Erdbeben',
            'Flooding' => 'Überschwemmung',
            'Landslide' => 'Erdrutsch',
            'Vegetation' => 'Vegetation',
            'Other external events - Environmental' => 'Sonstige externe Umweltereignisse',
            'External events - Security' => 'Externe Ereignisse - Sicherheit',
            'Terrorism' => 'Terrorismus',
            'Assault' => 'Körperverletzung',
            'Theft' => 'Diebstahl',
            'Arson' => 'Brandstiftung',
            'Vandalism' => 'Vandalismus',
            'Cyber attack' => 'Cyberangriff',
            'Other external events - Security' => 'Sonstige externe Sicherheitsereignisse',
            'Other un-coded category C event types' => 'Sonstige nicht kodierte C-Ereignistypen',
        ];

        // Manual translations for descriptions
        $descriptionTranslations = [
            'A collision event falling within the A.1 sub-categories for which detailed information is not (yet) available.' => 'Kollisionsereignis der Unterkategorien A.1, für das detaillierte Informationen noch nicht verfügbar sind.',
            'A front to front; front to end or a side collision between a part of a train and a part of another train or rail vehicle; or with shunting rolling stock.' => 'Frontale, Auffahrunfall oder seitliche Kollision zwischen Zugteilen und anderen Zügen/Schienenfahrzeugen oder mit Rangiermaterial.',
            'A collision between a part of a train and objects fixed or temporarily present on or near the track (except at level crossings if lost by a crossing vehicle or user); including collision with overhead contact lines.' => 'Kollision zwischen Zugteil und festen oder temporär vorhandenen Objekten am oder nahe dem Gleis (außer Bahnübergängen); einschließlich Kollision mit Oberleitung.',
            'Same as A1.1 but concerning more rail vehicles not forming a train.' => 'Wie A1.1, aber betreffend Schienenfahrzeuge, die keinen Zug bilden.',
            'Same as A1.2 but concerning one or more rail vehicles not forming a train.' => 'Wie A1.2, aber betreffend Schienenfahrzeuge, die keinen Zug bilden.',
            'Any other accident falling within the category "collisions"; but not covered by the subcategories above. A reporting of information in accordance with section 3.3 of Appendix A - Part C shall apply.' => 'Jeder andere Unfall der Kategorie "Kollisionen", der nicht von obigen Unterkategorien abgedeckt wird. Berichterstattung nach Abschnitt 3.3 Anhang A Teil C erforderlich.',
            'A derailment event falling within the A.2 sub-categories for which detailed information is not (yet) available.' => 'Entgleisungsereignis der Unterkategorien A.2, für das detaillierte Informationen noch nicht verfügbar sind.',
            'Any case in which at least one wheel of a train leaves the rails.' => 'Jeder Fall, in dem mindestens ein Rad eines Zuges die Schienen verlässt.',
            'Same as A2.1 but concerning one or more rail vehicles not forming a train.' => 'Wie A2.1, aber betreffend Schienenfahrzeuge, die keinen Zug bilden.',
            'Any other accident falling within the category "derailments"; but not covered by the subcategories above. A reporting of information in accordance with section 3.3 of Appendix A - Part C shall apply.' => 'Jeder andere Unfall der Kategorie "Entgleisungen", der nicht von obigen Unterkategorien abgedeckt wird. Berichterstattung nach Abschnitt 3.3 Anhang A Teil C erforderlich.',
            'A level crossing accident event falling within the A.3 sub-categories for which detailed information is not (yet) available.' => 'Bahnübergangsunfall der Unterkategorien A.3, für den detaillierte Informationen noch nicht verfügbar sind.',
            'A level crossing accident involving a train and level crossing users falling within the A.3.1 sub-categories for which detailed information is not (yet) available.' => 'Bahnübergangsunfall mit Zug und Bahnübergangsnutzern der Unterkategorien A.3.1, für den detaillierte Informationen noch nicht verfügbar sind.',
            'A level crossing accident between a train and one or more pedestrians at a level crossing.' => 'Bahnübergangsunfall zwischen Zug und einem oder mehreren Fußgängern am Bahnübergang.',
            'A level crossing accident between a train and one or more crossing vehicles at a level crossing.' => 'Bahnübergangsunfall zwischen Zug und einem oder mehreren Straßenfahrzeugen am Bahnübergang.',
            'Same as A3.1 but concerning one or more rail vehicles not forming a train.' => 'Wie A3.1, aber betreffend Schienenfahrzeuge, die keinen Zug bilden.',
            'Any other level crossing accident falling within the category "level crossing accidents"; but not covered by the subcategories above. A reporting of information in accordance with section 3.3 of Appendix A - Part C shall apply.' => 'Jeder andere Bahnübergangsunfall der Kategorie "Bahnübergangsunfälle", der nicht von obigen Unterkategorien abgedeckt wird. Berichterstattung nach Abschnitt 3.3 Anhang A Teil C erforderlich.',
            'An accident to persons caused by rolling stock in motion event falling within the A.4 sub-categories for which detailed information is not (yet) available.' => 'Personenschaden durch fahrendes Rollmaterial der Unterkategorien A.4, für den detaillierte Informationen noch nicht verfügbar sind.',
            'An accident to a person caused by a train in motion (not at a level crossing); except suicides and attempted suicides.' => 'Personenschaden durch fahrenden Zug (nicht am Bahnübergang); ausgenommen Suizide und Suizidversuche.',
            'Same as A4.1 but concerning one or more rail vehicles not forming a train.' => 'Wie A4.1, aber betreffend Schienenfahrzeuge, die keinen Zug bilden.',
            'Any other accident to persons involving rolling stock in motion falling within the category "accidents to persons involving rolling stock in motion"; but not covered by the subcategories above. A reporting of information in accordance with section 3.3 of Appendix A - Part C shall apply.' => 'Jeder andere Personenschaden durch fahrendes Rollmaterial der entsprechenden Kategorie, der nicht von obigen Unterkategorien abgedeckt wird. Berichterstattung nach Abschnitt 3.3 Anhang A Teil C erforderlich.',
            'A fire (or explosion) in rolling stock event falling within the A.5 sub-categories for which detailed information is not (yet) available.' => 'Brand (oder Explosion) in Rollmaterial der Unterkategorien A.5, für den detaillierte Informationen noch nicht verfügbar sind.',
            'A fire (or explosion) on or in a train.' => 'Brand (oder Explosion) an oder in einem Zug.',
            'Same as A5.1 but concerning one or more rail vehicles not forming a train.' => 'Wie A5.1, aber betreffend Schienenfahrzeuge, die keinen Zug bilden.',
            'Any other fire (or explosion) in rolling stock falling within the category "fire (or explosion) in rolling stock"; but not covered by the subcategories above. A reporting of information in accordance with section 3.3 of Appendix A - Part C shall apply.' => 'Jeder andere Brand (oder Explosion) in Rollmaterial der entsprechenden Kategorie, der nicht von obigen Unterkategorien abgedeckt wird. Berichterstattung nach Abschnitt 3.3 Anhang A Teil C erforderlich.',
            'Any other accident not covered by the categories A1 to A5 and A6.' => 'Jeder andere Unfall, der nicht von den Kategorien A1 bis A5 und A6 abgedeckt wird.',
            'Death or injury caused by electric current from the infrastructure; equipment on rolling stock; portable equipment or by lightning.' => 'Tod oder Verletzung durch elektrischen Strom aus Infrastruktur, Rollmaterialausrüstung, tragbarer Ausrüstung oder durch Blitzschlag.',
            'Any person injured by cargo falling from a vehicle or from infrastructure in the vicinity of the railway.' => 'Jede Person, die durch herabfallende Ladung von Fahrzeugen oder Infrastruktur in Bahnhofsnähe verletzt wird.',
            'A dangerous goods accident not related to another type A event; related events A1 to A5 shall be classified primarily by the principal event according to the classification A1 to A5 and; as an additional classification; A0.3.' => 'Gefahrgutunfall ohne Bezug zu anderem A-Ereignis; verwandte Ereignisse A1-A5 sind primär nach Hauptereignis A1-A5 zu klassifizieren und zusätzlich als A0.3.',
            'Any other type A event falling within the category A; but not covered by the subcategories above. A reporting of information in accordance with section 3.3 of Appendix A - Part C shall apply.' => 'Jedes andere A-Ereignis der Kategorie A, das nicht von obigen Unterkategorien abgedeckt wird. Berichterstattung nach Abschnitt 3.3 Anhang A Teil C erforderlich.',
            'An accident where the evidence shows the person intended to commit suicide. Reporting suicides and attempted suicides is voluntary (on a national basis or company basis) except for the situation where the suicide or attempted suicide is contributory to an A1 to A5 accident.' => 'Unfall mit Nachweis der Suizidabsicht. Meldung von Suiziden und Suizidversuchen ist freiwillig (national oder unternehmensweise), außer wenn Suizid/Suizidversuch zu A1-A5-Unfall beiträgt.',
            'Same as A6.1 but the person survives.' => 'Wie A6.1, aber die Person überlebt.',
            'A suicide attempt where the evidence shows the person intended to commit suicide; but survived (either unharmed or injured). Reporting suicides and attempted suicides is voluntary (on a national basis or company basis) except for the situation where the suicide or attempted suicide is contributory to an A1 to A5 accident.' => 'Suizidversuch mit Nachweis der Suizidabsicht, bei dem die Person überlebt (unverletzt oder verletzt). Meldung ist freiwillig, außer wenn beitragend zu A1-A5-Unfall.',

            // Category B - Operational Failures (Fortsetzung)
            'An operation failure event falling within the B.1 sub-categories for which detailed information is not (yet) available.' => 'Betriebsstörungsereignis der Unterkategorien B.1, für das detaillierte Informationen noch nicht verfügbar sind.',
            'A failure to operate the infrastructure falling within the B.1.1 sub-categories for which detailed information is not (yet) available.' => 'Infrastrukturbetriebsstörung der Unterkategorien B.1.1, für die detaillierte Informationen noch nicht verfügbar sind.',
            'Any occasion when a train/vehicle is directed on a route that was not planned.' => 'Jeder Fall, in dem ein Zug/Fahrzeug auf eine nicht geplante Route geleitet wird.',
            'On track machine(s) or other object(s) used during infrastructure activities positioned outside the authorised area' => 'Gleisbaumaschine(n) oder andere Gegenstände für Infrastrukturarbeiten außerhalb des genehmigten Bereichs positioniert.',
            'Any occasion when a switch in a wrong position is run over in trailing direction (converging points) unintentionally.' => 'Jeder Fall, in dem eine falsch stehende Weiche unbeabsichtigt in Spitzenstellung (auflaufende Zungenspitzen) überfahren wird.',
            'Any occasion when a passenger train is stopped in a tunnel for more than 10 minutes. Stops in underground stations should be excluded.' => 'Jeder Fall, in dem ein Personenzug länger als 10 Minuten in einem Tunnel anhält. Halte in U-Bahn-Stationen sind ausgenommen.',
            'Any occasion falling within the category "failure to operate the infrastructure", but not covered by the subcategories above. A reporting of information in accordance with section 3.3 of Appendix A - Part C shall apply.' => 'Jeder Fall der Kategorie "Infrastrukturbetriebsstörung", der nicht von obigen Unterkategorien abgedeckt wird. Berichterstattung nach Abschnitt 3.3 Anhang A Teil C erforderlich.',
            'A failure to operate a train or rail vehicle falling within the B.1.2 sub-categories for which detailed information is not (yet) available.' => 'Zug-/Fahrzeugbetriebsstörung der Unterkategorien B.1.2, für die detaillierte Informationen noch nicht verfügbar sind.',
            'Any occasion when any part of a train or rail vehicle proceeds beyond its authorised movement and travels beyond the danger point.' => 'Jeder Fall, in dem ein Zugteil oder Schienenfahrzeug über die autorisierte Bewegung hinaus und über die Gefahrenstelle hinaus fährt.',
            'Any occasion when any part of a train or rail vehicle proceeds beyond its authorised movement but does not travel beyond the danger point' => 'Jeder Fall, in dem ein Zugteil oder Schienenfahrzeug über die autorisierte Bewegung hinaus, aber nicht über die Gefahrenstelle hinaus fährt.',
            'Any uncontrolled movement of a train or rail vehicle over a distance of at least one meter.' => 'Jede unkontrollierte Bewegung eines Zuges oder Schienenfahrzeugs über mindestens einen Meter Entfernung.',
            'Any occasion when a train runs with a speed higher than the maximum authorized speed or design speed.' => 'Jeder Fall, in dem ein Zug mit höherer Geschwindigkeit als der maximal zulässigen oder bauartbedingten Geschwindigkeit fährt.',
            'Any situation in which goods are improperly loaded (not in accordance with the applicable safety requirements)' => 'Jede Situation, in der Güter unsachgemäß verladen sind (nicht entsprechend den geltenden Sicherheitsanforderungen).',
            'Any situation in which a train composition does not respect the applicable safety requirements. It excludes all events already covered by other category B events (e.g. \'Brake not correctly set for load\' or \'Failure of the braking system\').' => 'Jede Situation, in der eine Zugzusammenstellung nicht den geltenden Sicherheitsanforderungen entspricht. Ausgenommen sind alle bereits von anderen B-Ereignissen abgedeckten Fälle (z.B. "Bremse nicht lastgerecht eingestellt" oder "Bremssystemstörung").',
            'When this situation is taking place unintentionally or without specific RU procedure to be followed' => 'Wenn diese Situation unbeabsichtigt oder ohne spezifische EVU-Verfahren auftritt.',
            'Any situation in which a train departs or runs with an unsupervised open door' => 'Jede Situation, in der ein Zug mit unbeaufsichtigter offener Tür abfährt oder fährt.',
            'Any situation in which a brake application by the driver is exceeding applicable limits' => 'Jede Situation, in der eine Bremsanwendung durch den Triebfahrzeugführer die geltenden Grenzwerte überschreitet.',
            'Any situation in which a brake is not correctly set for load on a train or rail vehicle' => 'Jede Situation, in der eine Bremse an einem Zug oder Schienenfahrzeug nicht lastgerecht eingestellt ist.',
            'Any occasion falling within the category "failure to operate a train or rail vehicle", but not covered by the subcategories above. A reporting of information in accordance with section 3.3 of Appendix A - Part C shall apply.' => 'Jeder Fall der Kategorie "Zug-/Fahrzeugbetriebsstörung", der nicht von obigen Unterkategorien abgedeckt wird. Berichterstattung nach Abschnitt 3.3 Anhang A Teil C erforderlich.',
            'Any other operation failure falling within the category "operation failures", but not covered by the subcategories above. A reporting of information in accordance with section 3.3 of Appendix A - Part C shall apply.' => 'Jede andere Betriebsstörung der Kategorie "Betriebsstörungen", die nicht von obigen Unterkategorien abgedeckt wird. Berichterstattung nach Abschnitt 3.3 Anhang A Teil C erforderlich.',

            // Technical Failures - Rolling Stock
            'A technical failure of rolling stock falling within the B.2 sub-categories for which detailed information is not (yet) available.' => 'Technische Rollmaterialstörung der Unterkategorien B.2, für die detaillierte Informationen noch nicht verfügbar sind.',
            'A failure of the wheelset falling within the B.2.1 sub-categories for which detailed information is not (yet) available.' => 'Radsatzstörung der Unterkategorien B.2.1, für die detaillierte Informationen noch nicht verfügbar sind.',
            'Any case in which a wheel is broken on rolling stock.' => 'Jeder Fall eines Radbruchs an Rollmaterial.',
            'Any case in which an axle is broken on rolling stock.' => 'Jeder Fall eines Achsbruchs an Rollmaterial.',
            'Any case of hot axle box and/or hot wheel on rolling stock.' => 'Jeder Fall eines heißlaufenden Achslagers und/oder Rades an Rollmaterial.',
            'Any case of failure of the bogie on rolling stock.' => 'Jeder Fall einer Drehgestellstörung an Rollmaterial.',
            'Any case of suspension system failure on rolling stock.' => 'Jeder Fall einer Federungsstörung an Rollmaterial.',
            'Any other failure of the wheelset falling within the category "failure of the wheelset", but not covered by the subcategories above. A reporting of information in accordance with section 3.3 of Appendix A - Part C shall apply.' => 'Jede andere Radsatzstörung der Kategorie "Radsatzstörung", die nicht von obigen Unterkategorien abgedeckt wird. Berichterstattung nach Abschnitt 3.3 Anhang A Teil C erforderlich.',
            'A failure of the braking system falling within the B.2.2 sub-categories for which detailed information is not (yet) available.' => 'Bremssystemstörung der Unterkategorien B.2.2, für die detaillierte Informationen noch nicht verfügbar sind.',
            'Any case in which a brake is not operating with the planned performance.' => 'Jeder Fall, in dem eine Bremse nicht mit der geplanten Leistung funktioniert.',
            'Any other failure of the braking system falling within the category "failure of the braking system", but not covered by the subcategories above. A reporting of information in accordance with section 3.3 of Appendix A - Part C shall apply.' => 'Jede andere Bremssystemstörung der Kategorie "Bremssystemstörung", die nicht von obigen Unterkategorien abgedeckt wird. Berichterstattung nach Abschnitt 3.3 Anhang A Teil C erforderlich.',

            // Continue with more technical failures
            'Any other failures of the rolling stock falling within the category "technical failure of the rolling stock", but not covered by the subcategories above. A reporting of information in accordance with section 3.3 of Appendix A - Part C shall apply.' => 'Jede andere Rollmaterialstörung der Kategorie "technische Rollmaterialstörung", die nicht von obigen Unterkategorien abgedeckt wird. Berichterstattung nach Abschnitt 3.3 Anhang A Teil C erforderlich.',
            'Any case of wrong side signalling (on-board) failure on rolling stock.' => 'Jeder Fall einer Störung der fahrzeugseitigen Signalisierung an Rollmaterial.',
            'Any case of odometry error on rolling stock.' => 'Jeder Fall eines Wegmessfehlers an Rollmaterial.',
            'Any case of train detection equipment failure (on-board) on rolling stock.' => 'Jeder Fall einer Störung der fahrzeugseitigen Zugerkennungsausrüstung an Rollmaterial.',
            'Any case of losing of rolling stock parts.' => 'Jeder Fall des Verlusts von Rollmaterialteilen.',
            'Any case of traction motor failure (electrical) on rolling stock.' => 'Jeder Fall einer elektrischen Fahrmotorstörung an Rollmaterial.',
            'Any case of diesel engine failure on rolling stock.' => 'Jeder Fall einer Dieselmotorstörung an Rollmaterial.',
            'Any case of coupling failure on rolling stock.' => 'Jeder Fall einer Kupplungsstörung an Rollmaterial.',
            'Any case of doors failure on rolling stock.' => 'Jeder Fall einer Türstörung an Rollmaterial.',
            'Any case of loss of ventilation on rolling stock.' => 'Jeder Fall eines Lüftungsausfalls an Rollmaterial.',
            'Any case of twisted underframe on rolling stock.' => 'Jeder Fall eines verwundenen Wagenkastens an Rollmaterial.',
        ];

        // Check for exact match in descriptions first
        if (isset($descriptionTranslations[$text])) {
            return $descriptionTranslations[$text];
        }

        // Check for exact match in names
        if (isset($manualTranslations[$text])) {
            return $manualTranslations[$text];
        }

        // If no exact match, return original text
        return $text;
    }

    private function getCategoryColor($category): string
    {
        return match($category) {
            'A' => '#EF4444', // Red for accidents
            'B' => '#F59E0B', // Amber for operational failures
            'C' => '#3B82F6', // Blue for system performance
            default => '#6B7280', // Gray default
        };
    }
}
