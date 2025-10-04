<?php

namespace Database\Seeders;

use App\Models\EventFactor;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EventFactorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing data
        EventFactor::truncate();

        // Extended translation mappings for factors
        $translations = [
            // Basic terms
            'factor' => 'Faktor',
            'factors' => 'Faktoren',
            'performance' => 'Leistung',
            'relevant' => 'relevant',
            'dynamic' => 'dynamisch',
            'situational' => 'situationsbezogen',
            'staff' => 'Personal',
            'leadership' => 'Führung',
            'planning' => 'Planung',
            'systemic' => 'systemisch',
            'contributing' => 'beitragend',

            // Situational factors
            'temporary' => 'temporär',
            'short-term' => 'kurzfristig',
            'characteristics' => 'Eigenschaften',
            'situation' => 'Situation',
            'influence' => 'beeinflussen',
            'individuals' => 'Individuen',
            'teams' => 'Teams',
            'course' => 'Verlauf',

            // Pressure
            'Pressure' => 'Druck',
            'pressure' => 'Druck',
            'aspects' => 'Aspekte',
            'time available' => 'verfügbare Zeit',
            'perceived' => 'wahrgenommen',
            'generated' => 'erzeugt',
            'uncertainties' => 'Unsicherheiten',
            'changes' => 'Veränderungen',
            'results' => 'Ergebnisse',
            'achieved' => 'erreicht',
            'competing' => 'konkurrierende',
            'objectives' => 'Ziele',
            'analyse' => 'analysieren',
            'anticipate' => 'antizipieren',
            'coordinate' => 'koordinieren',
            'communicate' => 'kommunizieren',
            'decide' => 'entscheiden',
            'react' => 'reagieren',
            'check' => 'überprüfen',
            'report' => 'berichten',

            // Complexity
            'Complexity' => 'Komplexität',
            'complexity' => 'Komplexität',
            'amount' => 'Menge',
            'ambiguity' => 'Mehrdeutigkeit',
            'information' => 'Information',
            'timing' => 'Zeitpunkt',
            'interacting' => 'interagierende',
            'activities' => 'Aktivitäten',
            'actors' => 'Akteure',
            'evolution' => 'Entwicklung',
            'moment' => 'Moment',
            'forcing' => 'zwingend',
            'update' => 'Aktualisierung',
            'refresh' => 'Auffrischung',
            'memory' => 'Gedächtnis',
            'autonomy' => 'Autonomie',
            'controlling' => 'Kontrolle',
            'decisions' => 'Entscheidungen',
            'carrying out' => 'Durchführung',
            'actions' => 'Handlungen',
            'recovering' => 'Wiederherstellung',
            'delays' => 'Verzögerungen',
            'consequences' => 'Konsequenzen',
            'visibility' => 'Sichtbarkeit',

            // Monotony
            'Monotony' => 'Monotonie',
            'monotony' => 'Monotonie',
            'repetition' => 'Wiederholung',
            'habit' => 'Gewohnheit',
            'acting' => 'Handeln',
            'thinking' => 'Denken',
            'particular way' => 'bestimmte Weise',
            'mechanical' => 'mechanisch',
            'automatic' => 'automatisch',
            'boredom' => 'Langeweile',
            'lack of change' => 'Mangel an Veränderung',
            'environment' => 'Umgebung',
            'induce' => 'verursachen',
            'challenge' => 'Herausforderung',
            'dominant' => 'dominierend',
            'logic' => 'Logik',
            'right time' => 'richtiger Zeitpunkt',
            'differently' => 'anders',
            'considering' => 'berücksichtigend',
            'elements' => 'Elemente',
            'rarer' => 'seltener',
            'surprising' => 'überraschend',
            'undetected' => 'unentdeckt',
            'thoughts' => 'Gedanken',
            'deviate' => 'abweichen',
            'treated' => 'behandelt',
            'automatically' => 'automatisch',
            'adapt' => 'anpassen',

            // Work rhythms
            'Work-rhythms' => 'Arbeitsrhythmen',
            'rhythms' => 'Rhythmen',
            'hours' => 'Stunden',
            'periods' => 'Zeiten',
            'actually worked' => 'tatsächlich gearbeitet',
            'distribution' => 'Verteilung',
            'physical' => 'körperlich',
            'mental' => 'geistig',
            'workloads' => 'Arbeitsbelastungen',
            'quality' => 'Qualität',
            'quantity' => 'Quantität',
            'repartition' => 'Aufteilung',
            'sequence' => 'Reihenfolge',
            'beginning' => 'Beginn',
            'end time' => 'Endzeit',
            'effective' => 'effektiv',
            'breaks' => 'Pausen',
            'organised' => 'organisiert',
            'shifts' => 'Schichten',
            'patterns' => 'Muster',
            'experienced' => 'erfahren',
            'weeks' => 'Wochen',
            'months' => 'Monate',

            // Environment
            'Environment' => 'Umgebung',
            'environment' => 'Umgebung',
            'characteristics' => 'Eigenschaften',
            'workplace' => 'Arbeitsplatz',
            'emotional' => 'emotional',
            'state' => 'Zustand',
            'worker' => 'Arbeiter',
            'cognitive' => 'kognitiv',
            'social' => 'sozial',
            'general' => 'allgemein',
            'relates' => 'bezieht sich',
            'light' => 'Licht',
            'noise' => 'Lärm',
            'vibrations' => 'Vibrationen',
            'accessibility' => 'Zugänglichkeit',
            'working positions' => 'Arbeitspositionen',
            'static' => 'statisch',
            'loads' => 'Lasten',
            'distances' => 'Entfernungen',
            'covered' => 'zurückgelegt',
            'variable' => 'variable',
            'weather conditions' => 'Wetterbedingungen',
            'interact' => 'interagieren',
            'railways' => 'Eisenbahn',
            'decision-making' => 'Entscheidungsfindung',
            'processes' => 'Prozesse',

            // Leadership terms
            'Leadership' => 'Führung',
            'leadership' => 'Führung',
            'commitment' => 'Verpflichtung',
            'leaders' => 'Führungskräfte',
            'levels' => 'Ebenen',
            'establish' => 'etablieren',
            'unity' => 'Einheit',
            'purpose' => 'Zweck',
            'create' => 'schaffen',
            'conditions' => 'Bedingungen',
            'engagement' => 'Engagement',
            'enabling' => 'ermöglichend',
            'organisation' => 'Organisation',
            'align' => 'ausrichten',
            'strategies' => 'Strategien',
            'policies' => 'Richtlinien',
            'resources' => 'Ressourcen',
            'achieve' => 'erreichen',
            'relationship' => 'Beziehung',
            'through which' => 'durch die',
            'person' => 'Person',
            'influences' => 'beeinflusst',
            'behaviour' => 'Verhalten',
            'people' => 'Menschen',
            'taken' => 'genommen',
            'level' => 'Ebene',
            'influencing' => 'beeinflussend',
            'evolves' => 'entwickelt',
            'develops' => 'entwickelt',
            'manage' => 'verwalten',
            'effectively' => 'effektiv',
            'efficiently' => 'effizient',
            'important' => 'wichtig',
            'respect' => 'respektieren',
            'involve' => 'einbeziehen',
            'facilitate' => 'erleichtern',
            'achieving' => 'Erreichen',
            'organisations' => 'Organisationen',
            'context' => 'Kontext',
            'safety management system' => 'Sicherheitsmanagementsystem',
            'demonstrate' => 'demonstrieren',
            'promoting' => 'fördernd',
            'positive' => 'positiv',
            'safety culture' => 'Sicherheitskultur',
            'ensuring' => 'Gewährleistung',
            'safety risks' => 'Sicherheitsrisiken',
            'under control' => 'unter Kontrolle',
            'needed' => 'benötigt',
            'made available' => 'verfügbar gemacht',

            // Policy terms
            'Safety Policy' => 'Sicherheitspolitik',
            'policy' => 'Politik',
            'official' => 'offiziell',
            'single document' => 'einheitliches Dokument',
            'describing' => 'beschreibend',
            'communicating' => 'kommunizierend',
            'commitments' => 'Verpflichtungen',
            'principles' => 'Prinzipien',
            'legal requirements' => 'gesetzliche Anforderungen',
            'continual improvement' => 'kontinuierliche Verbesserung',
            'together with' => 'zusammen mit',
            'series' => 'Reihe',
            'described' => 'beschrieben',
            'practices' => 'Praktiken',
            'actively' => 'aktiv',
            'implement' => 'umsetzen',
            'daily operations' => 'täglicher Betrieb',
            'established' => 'etabliert',
            'Top management' => 'Geschäftsleitung',
            'appropriate' => 'angemessen',
            'type' => 'Art',
            'extent' => 'Umfang',
            'railway operations' => 'Eisenbahnbetrieb',
            'approved' => 'genehmigt',
            'chief executive' => 'Geschäftsführer',
            'representative' => 'Vertreter',
            'communicated' => 'kommuniziert',
            'available' => 'verfügbar',
            'provides' => 'bietet',
            'framework' => 'Rahmen',
            'setting' => 'Festlegung',
            'evaluating' => 'Bewertung',
            'performance' => 'Leistung',
            'against' => 'gegen',
            'maintained' => 'aufrechterhalten',
            'accordance' => 'Übereinstimmung',
            'business strategy' => 'Geschäftsstrategie',
            'evaluation' => 'Bewertung',

            // Organizational terms
            'Organizational' => 'Organisatorisch',
            'organizational' => 'organisatorisch',
            'roles' => 'Rollen',
            'responsibilities' => 'Verantwortlichkeiten',
            'accountabilities' => 'Rechenschaftspflichten',
            'authorities' => 'Befugnisse',
            'safety-related' => 'sicherheitsbezogen',
            'tasks' => 'Aufgaben',
            'decision-making powers' => 'Entscheidungsbefugnisse',
            'assigned' => 'zugewiesen',
            'different' => 'verschiedene',
            'groups' => 'Gruppen',
            'within' => 'innerhalb',
            'defined' => 'definiert',
            'documented' => 'dokumentiert',
            'shall ensure' => 'soll sicherstellen',
            'delegated' => 'delegierte',
            'authority' => 'Befugnis',
            'competence' => 'Kompetenz',
            'perform' => 'ausführen',
            'covers' => 'umfasst',
            'allocation' => 'Zuteilung',
            'business functions' => 'Geschäftsfunktionen',
            'outside' => 'außerhalb',
            'where appropriate' => 'wo angemessen',

            // Consultation terms
            'Consultation' => 'Beratung',
            'consultation' => 'Beratung',
            'parties' => 'Parteien',
            'facilitation' => 'Erleichterung',
            'providing' => 'Bereitstellung',
            'methods' => 'Methoden',
            'means' => 'Mittel',
            'involving' => 'Einbeziehung',
            'recording' => 'Aufzeichnung',
            'opinion' => 'Meinung',
            'feedback' => 'Rückmeldung',
            'representatives' => 'Vertreter',
            'external' => 'extern',
            'interested parties' => 'interessierte Parteien',
            'relevant' => 'relevant',
            'consulted' => 'konsultiert',
            'developing' => 'Entwicklung',
            'maintaining' => 'Aufrechterhaltung',
            'improving' => 'Verbesserung',
            'parts' => 'Teile',
            'responsible' => 'verantwortlich',
            'including' => 'einschließlich',
            'operational procedures' => 'operative Verfahren',

            // General terms
            'Category with' => 'Kategorie mit',
            'category' => 'Kategorie',
            'falling within' => 'fallend unter',
            'but not covered' => 'aber nicht abgedeckt',
            'sub-categories' => 'Unterkategorien',
            'coded above' => 'oben kodiert',
            'reporting' => 'Berichterstattung',
            'accordance' => 'Übereinstimmung',
            'section' => 'Abschnitt',
            'Appendix' => 'Anhang',
            'shall apply' => 'ist anzuwenden',
            'Any' => 'Jede',
            'Other' => 'Andere',
            'set' => 'setzen',
            'maintain' => 'aufrechterhalten',
            'direction' => 'Richtung',
            'engaged' => 'engagiert',
            'identify' => 'identifizieren',
            'risks' => 'Risiken',
            'opportunities' => 'Möglichkeiten',
            'measures' => 'Maßnahmen',
            'necessary' => 'notwendig',
            'deliver' => 'liefern',
            'results' => 'Ergebnisse',
        ];

        // Process each CSV file
        $csvFiles = [
            'contributing' => base_path('../CSMASLP/contributing-factors-source.csv'),
            'systemic' => base_path('../CSMASLP/systemic-factors-source.csv'),
        ];

        foreach ($csvFiles as $type => $filePath) {
            $this->processCSVFile($filePath, $type, $translations);
        }
    }

    private function processCSVFile($filePath, $type, $translations): void
    {
        if (!file_exists($filePath)) {
            $this->command->warn("CSV file not found: {$filePath}");
            return;
        }

        $handle = fopen($filePath, 'r');
        $header = fgetcsv($handle); // Skip header row

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 6) continue; // Skip incomplete rows

            $csvId = $row[0];
            $code = $row[1];
            $name = $row[2];
            $definition = $row[3];
            $broader = $row[4];
            $topConceptOf = $row[5];

            // Clean text from invalid UTF-8 sequences and special characters
            $name = $this->cleanText($name);
            $definition = $this->cleanText($definition);

            // Translate name and definition
            $nameDE = $this->translateText($name, $translations);
            $definitionDE = $this->translateText($definition, $translations);

            // Create event factor
            EventFactor::create([
                'csv_id' => $csvId,
                'code' => trim($code),
                'name' => $name,
                'name_de' => $nameDE,
                'definition' => $definition,
                'definition_de' => $definitionDE,
                'type' => $type,
                'broader' => !empty($broader) ? $broader : null,
                'top_concept_of' => !empty($topConceptOf) ? $topConceptOf : null,
                'color' => $this->getTypeColor($type),
                'is_active' => true,
                'sort_order' => 0,
            ]);

            $this->command->info("Imported {$type}: {$code} - {$name}");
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
        // Professional manual translations for Contributing Factors
        $contributingFactorTranslations = [
            // Main categories
            'Performance relevant factor' => 'Leistungsrelevanter Faktor',
            'Dynamic situational factors' => 'Dynamische Situationsfaktoren',
            'Dynamic staff factors' => 'Dynamische Personalfaktoren',
            'Static situational factors' => 'Statische Situationsfaktoren',
            'Static staff factors' => 'Statische Personalfaktoren',
            'Relational factors' => 'Beziehungsfaktoren',

            // Dynamic situational factors
            'Pressure' => 'Belastung/Zeitdruck',
            'Complexity' => 'Komplexität',
            'Monotony' => 'Monotonie',
            'Work-rhythms' => 'Arbeitsrhythmen',
            'Environment' => 'Arbeitsumgebung',
            'Other dynamic situational factors' => 'Sonstige dynamische Situationsfaktoren',

            // Dynamic staff factors
            'Intentions' => 'Absichten',
            'Attention' => 'Aufmerksamkeit',
            'Fatigue' => 'Ermüdung',
            'Stress' => 'Stress',
            'Awareness' => 'Bewusstsein/Aufmerksamkeit',
            'Other dynamic staff factors' => 'Sonstige dynamische Personalfaktoren',

            // Static situational factors
            'Design' => 'Konstruktion/Design',
            'Instructions' => 'Anweisungen/Vorschriften',
            'Communication Means' => 'Kommunikationsmittel',
            'Tools' => 'Werkzeuge/Hilfsmittel',
            'Context' => 'Kontext/Umfeld',
            'Other static situational factors' => 'Sonstige statische Situationsfaktoren',

            // Static staff factors
            'Experience' => 'Erfahrung',
            'Personal' => 'Persönliche Faktoren',
            'Motivation' => 'Motivation',
            'Competencies' => 'Kompetenzen',
            'Decision-making' => 'Entscheidungsfindung',
            'Other static staff factors' => 'Sonstige statische Personalfaktoren',

            // Relational factors
            'Communication' => 'Kommunikation',
            'Relationships' => 'Beziehungen',
            'Trust' => 'Vertrauen',
            'Reinforcement' => 'Verstärkung',
            'Involvement' => 'Beteiligung',
            'Other relational factors' => 'Sonstige Beziehungsfaktoren',

            'Other contributing factors' => 'Sonstige beitragende Faktoren',
        ];

        // Professional manual translations for Systemic Factors
        $systemicFactorTranslations = [
            // Main categories
            'Leadership' => 'Führung',
            'Planning' => 'Planung',
            'Support' => 'Unterstützung',
            'Operation' => 'Betrieb',
            'Performance evaluation' => 'Leistungsbewertung',
            'Improvement' => 'Verbesserung',

            // Leadership
            'Leadership and commitment' => 'Führung und Verpflichtung',
            'Safety Policy' => 'Sicherheitspolitik',
            'Organizational roles, responsibilities, accountabilities and authorities' => 'Organisatorische Rollen, Verantwortlichkeiten und Befugnisse',
            'Consultation of staff and other parties' => 'Mitarbeiter- und Stakeholder-Beratung',
            'Other leadership' => 'Sonstige Führungsaspekte',

            // Planning
            'Actions to address risks' => 'Maßnahmen zur Risikobewältigung',
            'Safety objectives and planning' => 'Sicherheitsziele und -planung',
            'Other planning' => 'Sonstige Planungsaspekte',

            // Support
            'Resources' => 'Ressourcen',
            'Competence' => 'Kompetenz',
            'Awareness' => 'Bewusstsein',
            'Information and communication' => 'Information und Kommunikation',
            'Documented information' => 'Dokumentierte Information',
            'Integration of human and organizational factors' => 'Integration von menschlichen und organisatorischen Faktoren',
            'Other support' => 'Sonstige Unterstützungsaspekte',

            // Operation
            'Operational planning and control' => 'Betriebsplanung und -steuerung',
            'Asset Management' => 'Anlagenmanagement',
            'Contractors, partners and suppliers' => 'Auftragnehmer, Partner und Lieferanten',
            'Management of change' => 'Änderungsmanagement',
            'Emergency management' => 'Notfallmanagement',
            'Other operation' => 'Sonstige Betriebsaspekte',

            // Performance evaluation
            'Monitoring' => 'Überwachung',
            'Internal auditing' => 'Interne Auditierung',
            'Management review' => 'Managementbewertung',
            'Other performance evaluation' => 'Sonstige Leistungsbewertungsaspekte',

            // Improvement
            'Learning from accidents and incidents' => 'Lernen aus Unfällen und Störungen',
            'Continual improvement' => 'Kontinuierliche Verbesserung',
            'Other improvement' => 'Sonstige Verbesserungsaspekte',
        ];

        // Detailed description translations
        $descriptionTranslations = [
            'Temporary or very short-term characteristics of the situation that can influence individuals and the teams or the course of the situation.' => 'Temporäre oder sehr kurzfristige Eigenschaften der Situation, die Einzelpersonen und Teams oder den Situationsverlauf beeinflussen können.',

            'Refers to two different aspects of the time available (both real or perceived): the pressure generated by uncertainties; changes and the results to be achieved sometimes on competing objectives; and the pressure generated by the time available to analyse; anticipate; coordinate; communicate decide;  act or react; check;  report;  etc.' => 'Bezieht sich auf zwei verschiedene Aspekte der verfügbaren Zeit (real oder wahrgenommen): den Druck durch Unsicherheiten, Veränderungen und zu erreichende Ergebnisse bei konkurrierenden Zielen; sowie den Druck durch die verfügbare Zeit für Analyse, Vorausschau, Koordination, Kommunikation, Entscheidung, Handlung/Reaktion, Kontrolle, Berichterstattung usw.',

            'Refers to two different aspects of the complexity of the situation. First; it refers to the amount and ambiguity of information and its timing; the interacting activities and actors; and their dynamic evolution from one moment to another; forcing the update or refresh of the memory. Second; it refers to the autonomy left in controlling the situation; in making decisions; in carrying out actions and recovering them; with the eventual delays; before their consequences and their visibility.' => 'Bezieht sich auf zwei Aspekte der Situationskomplexität. Erstens: Menge und Mehrdeutigkeit von Informationen und deren Zeitpunkt, interagierende Aktivitäten und Akteure sowie deren dynamische Entwicklung, die eine Aktualisierung des Gedächtnisses erfordert. Zweitens: verbleibende Autonomie bei Situationskontrolle, Entscheidungsfindung, Handlungsausführung und -korrektur mit eventuellen Verzögerungen vor deren Konsequenzen und Sichtbarkeit.',

            'Refers to the need for leaders at all levels to establish unity of purpose and create the conditions of people\'s engagement; enabling an organisation to align its strategies; policies; processes and resources to achieve its objectives. You can think of leadership as a relationship through which one person influences the behaviour or actions of other people. And the same when taken at the level of an organisation: influencing how it evolves; develops; etc. In order to manage an organisation effectively and efficiently; it is important to respect and involve all people at all levels: it will facilitate the commitment of people in achieving the organisations\' objectives. In the context of a safety management system; leaders shall also demonstrate their own commitment to safety; promoting a positive safety culture; ensuring that the safety risks are under control and the resources needed are made available.' => 'Bezieht sich auf die Notwendigkeit für Führungskräfte aller Ebenen, Einheitlichkeit der Ziele zu schaffen und Bedingungen für Mitarbeiterengagement zu schaffen; ermöglicht einer Organisation, ihre Strategien, Richtlinien, Prozesse und Ressourcen zur Zielerreichung auszurichten. Führung ist eine Beziehung, durch die eine Person das Verhalten anderer beeinflusst. Auf Organisationsebene: Beeinflussung von Entwicklung und Evolution. Für effektive und effiziente Organisationsführung ist es wichtig, alle Menschen aller Ebenen zu respektieren und einzubeziehen: dies erleichtert das Engagement zur Zielerreichung. Im Kontext eines Sicherheitsmanagementsystems sollen Führungskräfte auch ihr eigenes Sicherheitsengagement demonstrieren, eine positive Sicherheitskultur fördern, sicherstellen, dass Sicherheitsrisiken kontrolliert sind und benötigte Ressourcen verfügbar gemacht werden.',

            'Refers to an official single document describing and communicating the organisation\'s safety commitments and principles (ex. legal requirements; continual improvement); together with a series of described practices to actively implement them in the daily operations. This document is established by Top management; appropriate to the organisation\'s type and extent of railway operations; approved by the organisation\'s chief executive (or a representative(s) of the Top-management); communicated and made available to all staff. It provides a framework for setting safety objectives and evaluating the organisation\'s safety performance against these objectives. It has to be maintained in accordance with the business strategy and the evaluation of the safety performance of the organisation.' => 'Bezieht sich auf ein offizielles Einzeldokument, das die Sicherheitsverpflichtungen und -prinzipien der Organisation beschreibt und kommuniziert (z.B. gesetzliche Anforderungen, kontinuierliche Verbesserung), zusammen mit beschriebenen Praktiken zur aktiven Umsetzung im täglichen Betrieb. Dieses Dokument wird von der Geschäftsleitung erstellt, ist angemessen für Art und Umfang der Eisenbahnaktivitäten, vom Geschäftsführer (oder Vertretern der Geschäftsleitung) genehmigt, kommuniziert und allen Mitarbeitern verfügbar gemacht. Es bietet einen Rahmen für Sicherheitsziele und Bewertung der Sicherheitsleistung. Es muss entsprechend der Geschäftsstrategie und Sicherheitsleistungsbewertung gepflegt werden.',
        ];

        // Check for exact match in descriptions first
        if (isset($descriptionTranslations[$text])) {
            return $descriptionTranslations[$text];
        }

        // Check for exact match in contributing factors
        if (isset($contributingFactorTranslations[$text])) {
            return $contributingFactorTranslations[$text];
        }

        // Check for exact match in systemic factors
        if (isset($systemicFactorTranslations[$text])) {
            return $systemicFactorTranslations[$text];
        }

        // If no exact match, return original text
        return $text;
    }

    private function getTypeColor($type): string
    {
        return match($type) {
            'contributing' => '#10B981', // Green for contributing factors
            'systemic' => '#8B5CF6',     // Purple for systemic factors
            default => '#6B7280',       // Gray default
        };
    }
}
