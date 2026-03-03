<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adds ALL missing RailML-based attributes for complete infrastructure element types coverage.
     */
    public function up(): void
    {
        $now = now();

        // ============================================================================
        // TRACK (Gleis) - element_type_id = 11 - RailML: Track
        // ============================================================================
        $trackAttributes = [
            ['code' => 'track_type', 'label_de' => 'Gleistyp', 'label_en' => 'Track Type', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'Track.type', 'enum_options' => json_encode([
                ['value' => 'mainTrack', 'label_de' => 'Hauptgleis', 'label_en' => 'Main Track'],
                ['value' => 'sidingTrack', 'label_de' => 'Nebengleis', 'label_en' => 'Siding Track'],
                ['value' => 'connectingTrack', 'label_de' => 'Verbindungsgleis', 'label_en' => 'Connecting Track'],
                ['value' => 'stationTrack', 'label_de' => 'Bahnhofsgleis', 'label_en' => 'Station Track'],
                ['value' => 'runAroundTrack', 'label_de' => 'Umfahrgleis', 'label_en' => 'Run-Around Track'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'gauge_mm', 'label_de' => 'Spurweite (mm)', 'label_en' => 'Gauge (mm)', 'data_type' => 'decimal', 'decimal_places' => 1, 'default_value' => '1435', 'railml_source' => 'Gauge.value', 'display_order' => 2, 'show_in_list' => true],
            ['code' => 'rail_type', 'label_de' => 'Schienentyp', 'label_en' => 'Rail Type', 'data_type' => 'enum', 'railml_source' => 'RailSection.type', 'enum_options' => json_encode([
                ['value' => 'S49', 'label_de' => 'S49', 'label_en' => 'S49'],
                ['value' => 'S54', 'label_de' => 'S54', 'label_en' => 'S54'],
                ['value' => 'UIC54', 'label_de' => 'UIC54', 'label_en' => 'UIC54'],
                ['value' => 'UIC60', 'label_de' => 'UIC60', 'label_en' => 'UIC60'],
                ['value' => 'R65', 'label_de' => 'R65', 'label_en' => 'R65'],
                ['value' => 'other', 'label_de' => 'Sonstiger', 'label_en' => 'Other'],
            ]), 'display_order' => 3],
            ['code' => 'rail_weight_kg_m', 'label_de' => 'Schienengewicht (kg/m)', 'label_en' => 'Rail Weight (kg/m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'RailSection.weight', 'display_order' => 4],
            ['code' => 'ballast_type', 'label_de' => 'Oberbauart (Bettung)', 'label_en' => 'Ballast Type', 'data_type' => 'enum', 'railml_source' => 'TrackBed.type', 'enum_options' => json_encode([
                ['value' => 'ballast', 'label_de' => 'Schotterbett', 'label_en' => 'Ballast'],
                ['value' => 'slab', 'label_de' => 'Feste Fahrbahn', 'label_en' => 'Slab Track'],
                ['value' => 'asphalt', 'label_de' => 'Asphalt', 'label_en' => 'Asphalt'],
                ['value' => 'embedded', 'label_de' => 'Eingedeckt', 'label_en' => 'Embedded'],
            ]), 'display_order' => 5],
            ['code' => 'sleeper_type', 'label_de' => 'Schwellenart', 'label_en' => 'Sleeper Type', 'data_type' => 'enum', 'railml_source' => 'SleeperSection.type', 'enum_options' => json_encode([
                ['value' => 'concrete', 'label_de' => 'Betonschwelle', 'label_en' => 'Concrete Sleeper'],
                ['value' => 'wood', 'label_de' => 'Holzschwelle', 'label_en' => 'Wood Sleeper'],
                ['value' => 'steel', 'label_de' => 'Stahlschwelle', 'label_en' => 'Steel Sleeper'],
                ['value' => 'composite', 'label_de' => 'Verbundschwelle', 'label_en' => 'Composite Sleeper'],
            ]), 'display_order' => 6],
            ['code' => 'rail_joining', 'label_de' => 'Schienenverbindung', 'label_en' => 'Rail Joining', 'data_type' => 'enum', 'railml_source' => 'RailSection.joining', 'enum_options' => json_encode([
                ['value' => 'welded', 'label_de' => 'Verschweißt', 'label_en' => 'Welded'],
                ['value' => 'jointed', 'label_de' => 'Gestoßen', 'label_en' => 'Jointed'],
                ['value' => 'mixed', 'label_de' => 'Gemischt', 'label_en' => 'Mixed'],
            ]), 'display_order' => 7],
            ['code' => 'max_speed_kmh', 'label_de' => 'Max. Geschwindigkeit (km/h)', 'label_en' => 'Max Speed (km/h)', 'data_type' => 'integer', 'railml_source' => 'SpeedSection.maxSpeed', 'display_order' => 8, 'show_in_list' => true, 'show_in_vzg' => true],
            ['code' => 'axle_load_t', 'label_de' => 'Achslast (t)', 'label_en' => 'Axle Load (t)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'LoadCapacity.axleLoad', 'display_order' => 9],
            ['code' => 'length_m', 'label_de' => 'Länge (m)', 'label_en' => 'Length (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'Track.length', 'display_order' => 10, 'show_in_list' => true],
            ['code' => 'traffic_direction', 'label_de' => 'Verkehrsrichtung', 'label_en' => 'Traffic Direction', 'data_type' => 'enum', 'railml_source' => 'TrackCondition.trafficDirection', 'enum_options' => json_encode([
                ['value' => 'both', 'label_de' => 'Beide Richtungen', 'label_en' => 'Both Directions'],
                ['value' => 'normal', 'label_de' => 'Normal (aufsteigend)', 'label_en' => 'Normal (ascending)'],
                ['value' => 'reverse', 'label_de' => 'Gegen (absteigend)', 'label_en' => 'Reverse (descending)'],
            ]), 'display_order' => 11],
            ['code' => 'is_electrified', 'label_de' => 'Elektrifiziert', 'label_en' => 'Is Electrified', 'data_type' => 'boolean', 'default_value' => 'false', 'railml_source' => 'ElectrificationSection', 'display_order' => 12],
            ['code' => 'construction_year', 'label_de' => 'Baujahr', 'label_en' => 'Construction Year', 'data_type' => 'integer', 'display_order' => 13],
            ['code' => 'last_renewal_year', 'label_de' => 'Letzte Erneuerung', 'label_en' => 'Last Renewal Year', 'data_type' => 'integer', 'display_order' => 14],
        ];

        // ============================================================================
        // SWITCH (Weiche) - element_type_id = 12 - Additional attributes
        // ============================================================================
        $switchAdditionalAttributes = [
            ['code' => 'joining_speed_kmh', 'label_de' => 'Zusammenlaufgeschwindigkeit (km/h)', 'label_en' => 'Joining Speed (km/h)', 'data_type' => 'integer', 'railml_source' => 'SwitchCrossingBranch.joiningSpeed', 'display_order' => 6],
            ['code' => 'branch_length_m', 'label_de' => 'Abzweiglänge (m)', 'label_en' => 'Branch Length (m)', 'data_type' => 'decimal', 'decimal_places' => 2, 'railml_source' => 'SwitchCrossingBranch.branchLength', 'display_order' => 7],
            ['code' => 'main_continue_course', 'label_de' => 'Hauptgleisverlauf', 'label_en' => 'Main Continue Course', 'data_type' => 'enum', 'railml_source' => 'SwitchCrossingBranch.continueCourse', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Links', 'label_en' => 'Left'],
                ['value' => 'right', 'label_de' => 'Rechts', 'label_en' => 'Right'],
                ['value' => 'straight', 'label_de' => 'Geradeaus', 'label_en' => 'Straight'],
            ]), 'display_order' => 8],
            ['code' => 'switch_template', 'label_de' => 'Weichengrundform', 'label_en' => 'Switch Template', 'data_type' => 'string', 'railml_source' => 'SwitchIS.basedOnTemplate', 'display_order' => 9],
            ['code' => 'reference_point', 'label_de' => 'Referenzpunkt', 'label_en' => 'Reference Point', 'data_type' => 'enum', 'railml_source' => 'SwitchIS.referencePoint', 'enum_options' => json_encode([
                ['value' => 'start', 'label_de' => 'Weichenspitze', 'label_en' => 'Switch Start'],
                ['value' => 'center', 'label_de' => 'Mittelpunkt', 'label_en' => 'Center'],
                ['value' => 'end', 'label_de' => 'Weichenende', 'label_en' => 'Switch End'],
            ]), 'display_order' => 10],
            ['code' => 'position_at_track', 'label_de' => 'Position zum Gleis', 'label_en' => 'Position at Track', 'data_type' => 'enum', 'railml_source' => 'SwitchIS.positionAtTrack', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Links der Bahn', 'label_en' => 'Left of Track'],
                ['value' => 'right', 'label_de' => 'Rechts der Bahn', 'label_en' => 'Right of Track'],
                ['value' => 'center', 'label_de' => 'Mittig', 'label_en' => 'Center'],
            ]), 'display_order' => 11],
            ['code' => 'normal_position', 'label_de' => 'Grundstellung', 'label_en' => 'Normal Position', 'data_type' => 'enum', 'railml_source' => 'SwitchIS.normalPosition', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Linksstellung', 'label_en' => 'Left'],
                ['value' => 'right', 'label_de' => 'Rechtsstellung', 'label_en' => 'Right'],
                ['value' => 'noNormalPosition', 'label_de' => 'Keine Grundstellung', 'label_en' => 'No Normal Position'],
            ]), 'display_order' => 12],
            ['code' => 'actuation_type', 'label_de' => 'Antriebsart', 'label_en' => 'Actuation Type', 'data_type' => 'enum', 'railml_source' => 'SwitchIS.actuationType', 'enum_options' => json_encode([
                ['value' => 'electric', 'label_de' => 'Elektrisch', 'label_en' => 'Electric'],
                ['value' => 'mechanical', 'label_de' => 'Mechanisch', 'label_en' => 'Mechanical'],
                ['value' => 'hydraulic', 'label_de' => 'Hydraulisch', 'label_en' => 'Hydraulic'],
                ['value' => 'manual', 'label_de' => 'Handweiche', 'label_en' => 'Manual'],
            ]), 'display_order' => 13],
            ['code' => 'heating_type', 'label_de' => 'Weichenheizung', 'label_en' => 'Heating Type', 'data_type' => 'enum', 'railml_source' => 'SwitchIS.heatingType', 'enum_options' => json_encode([
                ['value' => 'none', 'label_de' => 'Keine', 'label_en' => 'None'],
                ['value' => 'electric', 'label_de' => 'Elektrisch', 'label_en' => 'Electric'],
                ['value' => 'gas', 'label_de' => 'Gas', 'label_en' => 'Gas'],
                ['value' => 'geothermal', 'label_de' => 'Geothermisch', 'label_en' => 'Geothermal'],
            ]), 'display_order' => 14],
        ];

        // ============================================================================
        // CROSSING (Kreuzung) - element_type_id = 13 - RailML: Crossing
        // ============================================================================
        $crossingAttributes = [
            ['code' => 'crossing_type', 'label_de' => 'Kreuzungstyp', 'label_en' => 'Crossing Type', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'Crossing.type', 'enum_options' => json_encode([
                ['value' => 'simpleCrossing', 'label_de' => 'Einfache Kreuzung', 'label_en' => 'Simple Crossing'],
                ['value' => 'diamondCrossing', 'label_de' => 'Diamantkreuzung', 'label_en' => 'Diamond Crossing'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'crossing_angle_deg', 'label_de' => 'Kreuzungswinkel (°)', 'label_en' => 'Crossing Angle (°)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'Crossing.angle', 'display_order' => 2],
            ['code' => 'max_speed_kmh', 'label_de' => 'Max. Geschwindigkeit (km/h)', 'label_en' => 'Max Speed (km/h)', 'data_type' => 'integer', 'railml_source' => 'Crossing.maxSpeed', 'display_order' => 3, 'show_in_vzg' => true],
            ['code' => 'position_at_track', 'label_de' => 'Position zum Gleis', 'label_en' => 'Position at Track', 'data_type' => 'enum', 'railml_source' => 'Crossing.positionAtTrack', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Links der Bahn', 'label_en' => 'Left of Track'],
                ['value' => 'right', 'label_de' => 'Rechts der Bahn', 'label_en' => 'Right of Track'],
                ['value' => 'center', 'label_de' => 'Mittig', 'label_en' => 'Center'],
            ]), 'display_order' => 4],
        ];

        // ============================================================================
        // BUFFER STOP (Prellbock) - element_type_id = 14 - RailML: BufferStop
        // ============================================================================
        $bufferStopAttributes = [
            ['code' => 'buffer_type', 'label_de' => 'Prellbocktyp', 'label_en' => 'Buffer Type', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'BufferStop.type', 'enum_options' => json_encode([
                ['value' => 'fixed', 'label_de' => 'Fest', 'label_en' => 'Fixed'],
                ['value' => 'friction', 'label_de' => 'Reibungspuffer', 'label_en' => 'Friction Buffer'],
                ['value' => 'hydraulic', 'label_de' => 'Hydraulisch', 'label_en' => 'Hydraulic'],
                ['value' => 'sandDrag', 'label_de' => 'Sandgleisbremse', 'label_en' => 'Sand Drag'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'max_impact_speed_kmh', 'label_de' => 'Max. Aufprallgeschwindigkeit (km/h)', 'label_en' => 'Max Impact Speed (km/h)', 'data_type' => 'integer', 'railml_source' => 'BufferStop.maxImpactSpeed', 'display_order' => 2],
            ['code' => 'energy_absorption_kj', 'label_de' => 'Energieaufnahme (kJ)', 'label_en' => 'Energy Absorption (kJ)', 'data_type' => 'decimal', 'decimal_places' => 0, 'railml_source' => 'BufferStop.energyAbsorption', 'display_order' => 3],
            ['code' => 'is_visible', 'label_de' => 'Sichtbar', 'label_en' => 'Is Visible', 'data_type' => 'boolean', 'default_value' => 'true', 'display_order' => 4],
            ['code' => 'position_at_track', 'label_de' => 'Position zum Gleis', 'label_en' => 'Position at Track', 'data_type' => 'enum', 'railml_source' => 'BufferStop.positionAtTrack', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Links der Bahn', 'label_en' => 'Left of Track'],
                ['value' => 'right', 'label_de' => 'Rechts der Bahn', 'label_en' => 'Right of Track'],
                ['value' => 'center', 'label_de' => 'Mittig', 'label_en' => 'Center'],
            ]), 'display_order' => 5],
        ];

        // ============================================================================
        // PLATFORM (Bahnsteig) - element_type_id = 15 - RailML: Platform
        // ============================================================================
        $platformAttributes = [
            ['code' => 'platform_type', 'label_de' => 'Bahnsteigtyp', 'label_en' => 'Platform Type', 'data_type' => 'enum', 'railml_source' => 'Platform.type', 'enum_options' => json_encode([
                ['value' => 'sidePlatform', 'label_de' => 'Seitenbahnsteig', 'label_en' => 'Side Platform'],
                ['value' => 'islandPlatform', 'label_de' => 'Mittelbahnsteig', 'label_en' => 'Island Platform'],
                ['value' => 'terminalPlatform', 'label_de' => 'Kopfbahnsteig', 'label_en' => 'Terminal Platform'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'platform_side', 'label_de' => 'Bahnsteigseite', 'label_en' => 'Platform Side', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'Platform.side', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Links der Bahn', 'label_en' => 'Left of Track'],
                ['value' => 'right', 'label_de' => 'Rechts der Bahn', 'label_en' => 'Right of Track'],
                ['value' => 'both', 'label_de' => 'Beidseitig', 'label_en' => 'Both Sides'],
            ]), 'display_order' => 2, 'show_in_list' => true],
            ['code' => 'height_mm', 'label_de' => 'Bahnsteighöhe (mm)', 'label_en' => 'Platform Height (mm)', 'data_type' => 'integer', 'railml_source' => 'Platform.height', 'display_order' => 3, 'show_in_list' => true],
            ['code' => 'length_m', 'label_de' => 'Bahnsteiglänge (m)', 'label_en' => 'Platform Length (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'is_required' => true, 'railml_source' => 'Platform.length', 'display_order' => 4, 'show_in_list' => true],
            ['code' => 'width_m', 'label_de' => 'Bahnsteigbreite (m)', 'label_en' => 'Platform Width (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'Platform.width', 'display_order' => 5],
            ['code' => 'edge_distance_mm', 'label_de' => 'Abstand zur Bahnsteigkante (mm)', 'label_en' => 'Edge Distance (mm)', 'data_type' => 'integer', 'railml_source' => 'Platform.edgeDistance', 'display_order' => 6],
            ['code' => 'is_covered', 'label_de' => 'Überdacht', 'label_en' => 'Is Covered', 'data_type' => 'boolean', 'default_value' => 'false', 'display_order' => 7],
            ['code' => 'is_accessible', 'label_de' => 'Barrierefrei', 'label_en' => 'Is Accessible', 'data_type' => 'boolean', 'default_value' => 'false', 'railml_source' => 'Platform.accessibility', 'display_order' => 8],
            ['code' => 'has_tactile_guidance', 'label_de' => 'Taktiles Leitsystem', 'label_en' => 'Has Tactile Guidance', 'data_type' => 'boolean', 'default_value' => 'false', 'display_order' => 9],
            ['code' => 'platform_number', 'label_de' => 'Bahnsteignummer', 'label_en' => 'Platform Number', 'data_type' => 'string', 'display_order' => 10, 'show_in_list' => true, 'show_in_map_popup' => true],
        ];

        // ============================================================================
        // LEVEL CROSSING (Bahnübergang) - element_type_id = 16 - Additional attributes
        // ============================================================================
        $levelCrossingAdditionalAttributes = [
            ['code' => 'obstacle_detection', 'label_de' => 'Hinderniserkennung', 'label_en' => 'Obstacle Detection', 'data_type' => 'boolean', 'default_value' => 'false', 'railml_source' => 'LevelCrossingIS.obstacleDetection', 'display_order' => 12],
            ['code' => 'supervision', 'label_de' => 'Überwachung', 'label_en' => 'Supervision', 'data_type' => 'enum', 'railml_source' => 'LevelCrossingIS.supervision', 'enum_options' => json_encode([
                ['value' => 'none', 'label_de' => 'Keine', 'label_en' => 'None'],
                ['value' => 'local', 'label_de' => 'Örtlich', 'label_en' => 'Local'],
                ['value' => 'remote', 'label_de' => 'Fernüberwachung', 'label_en' => 'Remote'],
            ]), 'display_order' => 13],
            ['code' => 'protection_acoustic', 'label_de' => 'Akustische Sicherung', 'label_en' => 'Acoustic Protection', 'data_type' => 'boolean', 'default_value' => 'false', 'railml_source' => 'protection.acoustic', 'display_order' => 14],
            ['code' => 'length_of_stopping_area_m', 'label_de' => 'Länge Aufstellbereich (m)', 'label_en' => 'Length of Stopping Area (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'LevelCrossingIS.lengthOfStoppingArea', 'display_order' => 15],
            ['code' => 'opens_on_demand', 'label_de' => 'Öffnung auf Anforderung', 'label_en' => 'Opens On Demand', 'data_type' => 'boolean', 'default_value' => 'false', 'railml_source' => 'LevelCrossingIS.opensOnDemand', 'display_order' => 16],
            ['code' => 'width_m', 'label_de' => 'Übergangsbreite (m)', 'label_en' => 'Width (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'LevelCrossingIS.width', 'display_order' => 17],
            ['code' => 'position_at_track', 'label_de' => 'Position zum Gleis', 'label_en' => 'Position at Track', 'data_type' => 'enum', 'railml_source' => 'LevelCrossingIS.positionAtTrack', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Links der Bahn', 'label_en' => 'Left of Track'],
                ['value' => 'right', 'label_de' => 'Rechts der Bahn', 'label_en' => 'Right of Track'],
                ['value' => 'crossing', 'label_de' => 'Querend', 'label_en' => 'Crossing'],
            ]), 'display_order' => 18],
            ['code' => 'min_closing_time_s', 'label_de' => 'Min. Schließzeit (s)', 'label_en' => 'Min Closing Time (s)', 'data_type' => 'integer', 'railml_source' => 'LevelCrossingIS.minClosingTime', 'display_order' => 19, 'group_name' => 'timing'],
            ['code' => 'max_closing_time_s', 'label_de' => 'Max. Schließzeit (s)', 'label_en' => 'Max Closing Time (s)', 'data_type' => 'integer', 'railml_source' => 'LevelCrossingIS.maxClosingTime', 'display_order' => 20, 'group_name' => 'timing'],
        ];

        // ============================================================================
        // MAIN SIGNAL (Hauptsignal) - element_type_id = 20 - RailML: SignalIS
        // ============================================================================
        $mainSignalAttributes = [
            ['code' => 'signal_function', 'label_de' => 'Signalfunktion', 'label_en' => 'Signal Function', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SignalIS.signalFunction', 'enum_options' => json_encode([
                ['value' => 'home', 'label_de' => 'Einfahrsignal', 'label_en' => 'Home Signal'],
                ['value' => 'starting', 'label_de' => 'Ausfahrsignal', 'label_en' => 'Starting Signal'],
                ['value' => 'block', 'label_de' => 'Blocksignal', 'label_en' => 'Block Signal'],
                ['value' => 'intermediate', 'label_de' => 'Zwischensignal', 'label_en' => 'Intermediate Signal'],
                ['value' => 'protection', 'label_de' => 'Schutzsignal', 'label_en' => 'Protection Signal'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'position_at_track', 'label_de' => 'Position zum Gleis', 'label_en' => 'Position at Track', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SignalIS.positionAtTrack', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Links der Bahn', 'label_en' => 'Left of Track'],
                ['value' => 'right', 'label_de' => 'Rechts der Bahn', 'label_en' => 'Right of Track'],
                ['value' => 'above', 'label_de' => 'Über dem Gleis', 'label_en' => 'Above Track'],
            ]), 'display_order' => 2, 'show_in_list' => true],
            ['code' => 'direction_validity', 'label_de' => 'Wirkrichtung', 'label_en' => 'Direction Validity', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SignalIS.direction', 'enum_options' => json_encode([
                ['value' => 'normal', 'label_de' => 'Normal (aufsteigend)', 'label_en' => 'Normal (ascending)'],
                ['value' => 'reverse', 'label_de' => 'Gegen (absteigend)', 'label_en' => 'Reverse (descending)'],
                ['value' => 'both', 'label_de' => 'Beide Richtungen', 'label_en' => 'Both Directions'],
            ]), 'display_order' => 3],
            ['code' => 'mounted_on', 'label_de' => 'Montage', 'label_en' => 'Mounted On', 'data_type' => 'enum', 'railml_source' => 'SignalIS.mountedOn', 'enum_options' => json_encode([
                ['value' => 'pole', 'label_de' => 'Mast', 'label_en' => 'Pole'],
                ['value' => 'gantry', 'label_de' => 'Signalbrücke', 'label_en' => 'Gantry'],
                ['value' => 'wall', 'label_de' => 'Wand', 'label_en' => 'Wall'],
                ['value' => 'catenary', 'label_de' => 'Oberleitung', 'label_en' => 'Catenary Mast'],
                ['value' => 'dwarf', 'label_de' => 'Zwergsignal', 'label_en' => 'Dwarf'],
            ]), 'display_order' => 4],
            ['code' => 'is_virtual', 'label_de' => 'Virtuelles Signal', 'label_en' => 'Is Virtual', 'data_type' => 'boolean', 'default_value' => 'false', 'railml_source' => 'SignalIS.isVirtual', 'display_order' => 5],
            ['code' => 'is_switchable', 'label_de' => 'Schaltbar', 'label_en' => 'Is Switchable', 'data_type' => 'boolean', 'default_value' => 'true', 'railml_source' => 'SignalIS.isSwitchable', 'display_order' => 6],
            ['code' => 'has_distant_signal', 'label_de' => 'Mit Vorsignal', 'label_en' => 'Has Distant Signal', 'data_type' => 'boolean', 'default_value' => 'false', 'display_order' => 7],
            ['code' => 'signaling_system', 'label_de' => 'Signalsystem', 'label_en' => 'Signaling System', 'data_type' => 'enum', 'railml_source' => 'SignalIS.signalingSystem', 'enum_options' => json_encode([
                ['value' => 'hl', 'label_de' => 'Hl-System', 'label_en' => 'Hl System'],
                ['value' => 'ks', 'label_de' => 'Ks-System', 'label_en' => 'Ks System'],
                ['value' => 'hp', 'label_de' => 'H/V-System', 'label_en' => 'H/V System'],
                ['value' => 'sk', 'label_de' => 'SK-System (Sachsen)', 'label_en' => 'SK System'],
            ]), 'display_order' => 8],
            ['code' => 'height_above_rail_m', 'label_de' => 'Höhe über Schienenoberkante (m)', 'label_en' => 'Height Above Rail (m)', 'data_type' => 'decimal', 'decimal_places' => 2, 'railml_source' => 'SignalIS.heightAboveRail', 'display_order' => 9],
        ];

        // ============================================================================
        // DISTANT SIGNAL (Vorsignal) - element_type_id = 21 - RailML: SignalIS
        // ============================================================================
        $distantSignalAttributes = [
            ['code' => 'position_at_track', 'label_de' => 'Position zum Gleis', 'label_en' => 'Position at Track', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SignalIS.positionAtTrack', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Links der Bahn', 'label_en' => 'Left of Track'],
                ['value' => 'right', 'label_de' => 'Rechts der Bahn', 'label_en' => 'Right of Track'],
                ['value' => 'above', 'label_de' => 'Über dem Gleis', 'label_en' => 'Above Track'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'direction_validity', 'label_de' => 'Wirkrichtung', 'label_en' => 'Direction Validity', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SignalIS.direction', 'enum_options' => json_encode([
                ['value' => 'normal', 'label_de' => 'Normal (aufsteigend)', 'label_en' => 'Normal (ascending)'],
                ['value' => 'reverse', 'label_de' => 'Gegen (absteigend)', 'label_en' => 'Reverse (descending)'],
                ['value' => 'both', 'label_de' => 'Beide Richtungen', 'label_en' => 'Both Directions'],
            ]), 'display_order' => 2],
            ['code' => 'mounted_on', 'label_de' => 'Montage', 'label_en' => 'Mounted On', 'data_type' => 'enum', 'railml_source' => 'SignalIS.mountedOn', 'enum_options' => json_encode([
                ['value' => 'pole', 'label_de' => 'Mast', 'label_en' => 'Pole'],
                ['value' => 'gantry', 'label_de' => 'Signalbrücke', 'label_en' => 'Gantry'],
                ['value' => 'wall', 'label_de' => 'Wand', 'label_en' => 'Wall'],
                ['value' => 'catenary', 'label_de' => 'Oberleitung', 'label_en' => 'Catenary Mast'],
            ]), 'display_order' => 3],
            ['code' => 'is_repeater', 'label_de' => 'Vorsignalwiederholer', 'label_en' => 'Is Repeater', 'data_type' => 'boolean', 'default_value' => 'false', 'railml_source' => 'SignalDistant.isRepeater', 'display_order' => 4],
            ['code' => 'is_combined', 'label_de' => 'Kombiniertes Signal', 'label_en' => 'Is Combined', 'data_type' => 'boolean', 'default_value' => 'false', 'display_order' => 5],
            ['code' => 'sighting_distance_m', 'label_de' => 'Sichtabstand (m)', 'label_en' => 'Sighting Distance (m)', 'data_type' => 'integer', 'railml_source' => 'SignalDistant.sightingDistance', 'display_order' => 6],
            ['code' => 'braking_distance_m', 'label_de' => 'Bremsweg (m)', 'label_en' => 'Braking Distance (m)', 'data_type' => 'integer', 'railml_source' => 'SignalDistant.brakingDistance', 'display_order' => 7],
            ['code' => 'signaling_system', 'label_de' => 'Signalsystem', 'label_en' => 'Signaling System', 'data_type' => 'enum', 'railml_source' => 'SignalIS.signalingSystem', 'enum_options' => json_encode([
                ['value' => 'hl', 'label_de' => 'Hl-System', 'label_en' => 'Hl System'],
                ['value' => 'ks', 'label_de' => 'Ks-System', 'label_en' => 'Ks System'],
                ['value' => 'hp', 'label_de' => 'H/V-System', 'label_en' => 'H/V System'],
            ]), 'display_order' => 8],
        ];

        // ============================================================================
        // SHUNTING SIGNAL (Rangiersignal) - element_type_id = 22 - RailML: SignalIS
        // ============================================================================
        $shuntingSignalAttributes = [
            ['code' => 'shunting_signal_type', 'label_de' => 'Rangiersignaltyp', 'label_en' => 'Shunting Signal Type', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SignalShunting.type', 'enum_options' => json_encode([
                ['value' => 'dwarf', 'label_de' => 'Zwergsignal', 'label_en' => 'Dwarf Signal'],
                ['value' => 'shuntingHalt', 'label_de' => 'Rangierhalttafel', 'label_en' => 'Shunting Halt Sign'],
                ['value' => 'shuntingLimit', 'label_de' => 'Rangiergrenze', 'label_en' => 'Shunting Limit'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'position_at_track', 'label_de' => 'Position zum Gleis', 'label_en' => 'Position at Track', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SignalIS.positionAtTrack', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Links der Bahn', 'label_en' => 'Left of Track'],
                ['value' => 'right', 'label_de' => 'Rechts der Bahn', 'label_en' => 'Right of Track'],
            ]), 'display_order' => 2, 'show_in_list' => true],
            ['code' => 'direction_validity', 'label_de' => 'Wirkrichtung', 'label_en' => 'Direction Validity', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SignalIS.direction', 'enum_options' => json_encode([
                ['value' => 'normal', 'label_de' => 'Normal (aufsteigend)', 'label_en' => 'Normal (ascending)'],
                ['value' => 'reverse', 'label_de' => 'Gegen (absteigend)', 'label_en' => 'Reverse (descending)'],
                ['value' => 'both', 'label_de' => 'Beide Richtungen', 'label_en' => 'Both Directions'],
            ]), 'display_order' => 3],
            ['code' => 'is_switchable', 'label_de' => 'Schaltbar', 'label_en' => 'Is Switchable', 'data_type' => 'boolean', 'default_value' => 'true', 'railml_source' => 'SignalIS.isSwitchable', 'display_order' => 4],
            ['code' => 'mounted_on', 'label_de' => 'Montage', 'label_en' => 'Mounted On', 'data_type' => 'enum', 'railml_source' => 'SignalIS.mountedOn', 'enum_options' => json_encode([
                ['value' => 'ground', 'label_de' => 'Boden', 'label_en' => 'Ground'],
                ['value' => 'pole', 'label_de' => 'Mast', 'label_en' => 'Pole'],
                ['value' => 'wall', 'label_de' => 'Wand', 'label_en' => 'Wall'],
            ]), 'display_order' => 5],
        ];

        // ============================================================================
        // SPEED SIGN (Geschwindigkeitstafel) - element_type_id = 23 - Additional attributes
        // ============================================================================
        $speedSignAdditionalAttributes = [
            ['code' => 'position_at_track', 'label_de' => 'Position zum Gleis', 'label_en' => 'Position at Track', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SignalSpeed.positionAtTrack', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Links der Bahn', 'label_en' => 'Left of Track'],
                ['value' => 'right', 'label_de' => 'Rechts der Bahn', 'label_en' => 'Right of Track'],
            ]), 'display_order' => 5, 'show_in_list' => true],
            ['code' => 'direction_validity', 'label_de' => 'Wirkrichtung', 'label_en' => 'Direction Validity', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SignalSpeed.direction', 'enum_options' => json_encode([
                ['value' => 'normal', 'label_de' => 'Normal (aufsteigend)', 'label_en' => 'Normal (ascending)'],
                ['value' => 'reverse', 'label_de' => 'Gegen (absteigend)', 'label_en' => 'Reverse (descending)'],
                ['value' => 'both', 'label_de' => 'Beide Richtungen', 'label_en' => 'Both Directions'],
            ]), 'display_order' => 6, 'show_in_vzg' => true],
            ['code' => 'signal_type', 'label_de' => 'Signaltyp', 'label_en' => 'Signal Type', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SignalSpeed.type', 'enum_options' => json_encode([
                ['value' => 'announcement', 'label_de' => 'Ankündigung (Lf6)', 'label_en' => 'Announcement'],
                ['value' => 'execution', 'label_de' => 'Ausführung (Lf7)', 'label_en' => 'Execution'],
                ['value' => 'end', 'label_de' => 'Ende (E)', 'label_en' => 'End'],
            ]), 'display_order' => 7, 'show_in_list' => true, 'show_in_vzg' => true],
            ['code' => 'end_point_validity', 'label_de' => 'Endpunkt Gültigkeit', 'label_en' => 'End Point Validity', 'data_type' => 'enum', 'railml_source' => 'SpeedSection.endPointValidity', 'enum_options' => json_encode([
                ['value' => 'immediate', 'label_de' => 'Sofort', 'label_en' => 'Immediate'],
                ['value' => 'afterPassing', 'label_de' => 'Nach Passieren', 'label_en' => 'After Passing'],
            ]), 'display_order' => 8],
            ['code' => 'applicable_direction', 'label_de' => 'Gültig für Richtung', 'label_en' => 'Applicable Direction', 'data_type' => 'enum', 'railml_source' => 'SpeedSection.applicableDirection', 'enum_options' => json_encode([
                ['value' => 'ascending', 'label_de' => 'Aufsteigend (Regelrichtung)', 'label_en' => 'Ascending (Normal)'],
                ['value' => 'descending', 'label_de' => 'Absteigend (Gegenrichtung)', 'label_en' => 'Descending (Reverse)'],
                ['value' => 'both', 'label_de' => 'Beide Richtungen', 'label_en' => 'Both Directions'],
            ]), 'display_order' => 9],
        ];

        // ============================================================================
        // WHISTLE BOARD (Pfeiftafel) - element_type_id = 24 - RailML: SignalLevelCrossing
        // ============================================================================
        $whistleBoardAttributes = [
            ['code' => 'whistle_type', 'label_de' => 'Tafeltyp', 'label_en' => 'Whistle Type', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SignalLevelCrossing.type', 'enum_options' => json_encode([
                ['value' => 'bue4', 'label_de' => 'Bü 4 (Pfeiftafel)', 'label_en' => 'Bü 4 (Whistle Board)'],
                ['value' => 'bue5', 'label_de' => 'Bü 5 (Läutetafel)', 'label_en' => 'Bü 5 (Ring Board)'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'position_at_track', 'label_de' => 'Position zum Gleis', 'label_en' => 'Position at Track', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SignalIS.positionAtTrack', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Links der Bahn', 'label_en' => 'Left of Track'],
                ['value' => 'right', 'label_de' => 'Rechts der Bahn', 'label_en' => 'Right of Track'],
            ]), 'display_order' => 2],
            ['code' => 'direction_validity', 'label_de' => 'Wirkrichtung', 'label_en' => 'Direction Validity', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SignalIS.direction', 'enum_options' => json_encode([
                ['value' => 'normal', 'label_de' => 'Normal (aufsteigend)', 'label_en' => 'Normal (ascending)'],
                ['value' => 'reverse', 'label_de' => 'Gegen (absteigend)', 'label_en' => 'Reverse (descending)'],
            ]), 'display_order' => 3],
            ['code' => 'distance_to_crossing_m', 'label_de' => 'Abstand zum BÜ (m)', 'label_en' => 'Distance to Crossing (m)', 'data_type' => 'integer', 'railml_source' => 'SignalLevelCrossing.distanceToCrossing', 'display_order' => 4, 'show_in_list' => true],
            ['code' => 'related_level_crossing_id', 'label_de' => 'Zugehöriger Bahnübergang', 'label_en' => 'Related Level Crossing', 'data_type' => 'reference', 'reference_element_type_id' => 16, 'display_order' => 5],
        ];

        // ============================================================================
        // MILEPOST (Kilometertafel) - element_type_id = 25 - RailML: SignalMilepost
        // ============================================================================
        $milepostAttributes = [
            ['code' => 'kilometer_value', 'label_de' => 'Kilometerwert', 'label_en' => 'Kilometer Value', 'data_type' => 'decimal', 'decimal_places' => 3, 'is_required' => true, 'railml_source' => 'SignalMilepost.value', 'display_order' => 1, 'show_in_list' => true, 'show_in_map_popup' => true],
            ['code' => 'position_at_track', 'label_de' => 'Position zum Gleis', 'label_en' => 'Position at Track', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SignalIS.positionAtTrack', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Links der Bahn', 'label_en' => 'Left of Track'],
                ['value' => 'right', 'label_de' => 'Rechts der Bahn', 'label_en' => 'Right of Track'],
            ]), 'display_order' => 2],
            ['code' => 'direction_validity', 'label_de' => 'Wirkrichtung', 'label_en' => 'Direction Validity', 'data_type' => 'enum', 'railml_source' => 'SignalIS.direction', 'enum_options' => json_encode([
                ['value' => 'normal', 'label_de' => 'Normal (aufsteigend)', 'label_en' => 'Normal (ascending)'],
                ['value' => 'reverse', 'label_de' => 'Gegen (absteigend)', 'label_en' => 'Reverse (descending)'],
                ['value' => 'both', 'label_de' => 'Beide Richtungen', 'label_en' => 'Both Directions'],
            ]), 'display_order' => 3],
            ['code' => 'milepost_type', 'label_de' => 'Kilometertyp', 'label_en' => 'Milepost Type', 'data_type' => 'enum', 'railml_source' => 'SignalMilepost.type', 'enum_options' => json_encode([
                ['value' => 'full', 'label_de' => 'Ganzkilometer', 'label_en' => 'Full Kilometer'],
                ['value' => 'half', 'label_de' => 'Halbkilometer', 'label_en' => 'Half Kilometer'],
                ['value' => 'hectometer', 'label_de' => 'Hektometer', 'label_en' => 'Hectometer'],
            ]), 'display_order' => 4],
            ['code' => 'is_break_point', 'label_de' => 'Streckentrennpunkt', 'label_en' => 'Is Break Point', 'data_type' => 'boolean', 'default_value' => 'false', 'display_order' => 5],
        ];

        // ============================================================================
        // OTHER SIGNAL (Sonstiges Signal) - element_type_id = 26 - RailML: SignalIS
        // ============================================================================
        $otherSignalAttributes = [
            ['code' => 'signal_category', 'label_de' => 'Signalkategorie', 'label_en' => 'Signal Category', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SignalIS.category', 'enum_options' => json_encode([
                ['value' => 'trainProtection', 'label_de' => 'Zugsicherung', 'label_en' => 'Train Protection'],
                ['value' => 'catenary', 'label_de' => 'Fahrleitung', 'label_en' => 'Catenary'],
                ['value' => 'trainRadio', 'label_de' => 'Zugfunk', 'label_en' => 'Train Radio'],
                ['value' => 'info', 'label_de' => 'Information', 'label_en' => 'Information'],
                ['value' => 'derailer', 'label_de' => 'Entgleiser', 'label_en' => 'Derailer'],
                ['value' => 'stopSign', 'label_de' => 'Haltetafel', 'label_en' => 'Stop Sign'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'position_at_track', 'label_de' => 'Position zum Gleis', 'label_en' => 'Position at Track', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SignalIS.positionAtTrack', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Links der Bahn', 'label_en' => 'Left of Track'],
                ['value' => 'right', 'label_de' => 'Rechts der Bahn', 'label_en' => 'Right of Track'],
                ['value' => 'above', 'label_de' => 'Über dem Gleis', 'label_en' => 'Above Track'],
            ]), 'display_order' => 2],
            ['code' => 'direction_validity', 'label_de' => 'Wirkrichtung', 'label_en' => 'Direction Validity', 'data_type' => 'enum', 'railml_source' => 'SignalIS.direction', 'enum_options' => json_encode([
                ['value' => 'normal', 'label_de' => 'Normal (aufsteigend)', 'label_en' => 'Normal (ascending)'],
                ['value' => 'reverse', 'label_de' => 'Gegen (absteigend)', 'label_en' => 'Reverse (descending)'],
                ['value' => 'both', 'label_de' => 'Beide Richtungen', 'label_en' => 'Both Directions'],
            ]), 'display_order' => 3],
            ['code' => 'signal_code', 'label_de' => 'Signalkennzeichen', 'label_en' => 'Signal Code', 'data_type' => 'string', 'display_order' => 4, 'show_in_list' => true],
        ];

        // ============================================================================
        // BRIDGE (Brücke) - element_type_id = 30 - Additional attributes
        // ============================================================================
        $bridgeAdditionalAttributes = [
            ['code' => 'height_above_crossed_m', 'label_de' => 'Höhe über Querung (m)', 'label_en' => 'Height Above Crossed (m)', 'data_type' => 'decimal', 'decimal_places' => 2, 'railml_source' => 'OverCrossing.heightAboveCrossedElement', 'display_order' => 9],
            ['code' => 'width_m', 'label_de' => 'Breite (m)', 'label_en' => 'Width (m)', 'data_type' => 'decimal', 'decimal_places' => 2, 'railml_source' => 'OverCrossing.width', 'display_order' => 10],
            ['code' => 'span_count', 'label_de' => 'Anzahl Felder', 'label_en' => 'Span Count', 'data_type' => 'integer', 'railml_source' => 'OverCrossing.spanCount', 'display_order' => 11],
            ['code' => 'construction_type', 'label_de' => 'Bauart', 'label_en' => 'Construction Type', 'data_type' => 'enum', 'railml_source' => 'OverCrossing.constructionType', 'enum_options' => json_encode([
                ['value' => 'steel', 'label_de' => 'Stahlbrücke', 'label_en' => 'Steel Bridge'],
                ['value' => 'concrete', 'label_de' => 'Betonbrücke', 'label_en' => 'Concrete Bridge'],
                ['value' => 'masonry', 'label_de' => 'Mauerwerk', 'label_en' => 'Masonry'],
                ['value' => 'composite', 'label_de' => 'Verbund', 'label_en' => 'Composite'],
                ['value' => 'timber', 'label_de' => 'Holz', 'label_en' => 'Timber'],
            ]), 'display_order' => 12],
            ['code' => 'deck_type', 'label_de' => 'Fahrbahn', 'label_en' => 'Deck Type', 'data_type' => 'enum', 'railml_source' => 'OverCrossing.deckType', 'enum_options' => json_encode([
                ['value' => 'open', 'label_de' => 'Offene Fahrbahn', 'label_en' => 'Open Deck'],
                ['value' => 'ballasted', 'label_de' => 'Schotterfahrbahn', 'label_en' => 'Ballasted Deck'],
                ['value' => 'directFastening', 'label_de' => 'Direkte Befestigung', 'label_en' => 'Direct Fastening'],
            ]), 'display_order' => 13],
            ['code' => 'load_class', 'label_de' => 'Lastklasse', 'label_en' => 'Load Class', 'data_type' => 'enum', 'enum_options' => json_encode([
                ['value' => 'D4', 'label_de' => 'D4', 'label_en' => 'D4'],
                ['value' => 'E5', 'label_de' => 'E5', 'label_en' => 'E5'],
                ['value' => 'F5', 'label_de' => 'F5', 'label_en' => 'F5'],
                ['value' => 'UIC71', 'label_de' => 'UIC 71', 'label_en' => 'UIC 71'],
            ]), 'display_order' => 14],
            ['code' => 'next_inspection_date', 'label_de' => 'Nächste Hauptprüfung', 'label_en' => 'Next Inspection Date', 'data_type' => 'date', 'display_order' => 15],
        ];

        // ============================================================================
        // TUNNEL - element_type_id = 31 - Additional attributes
        // ============================================================================
        $tunnelAdditionalAttributes = [
            ['code' => 'tunnel_type', 'label_de' => 'Tunneltyp', 'label_en' => 'Tunnel Type', 'data_type' => 'enum', 'railml_source' => 'UnderCrossing.type', 'enum_options' => json_encode([
                ['value' => 'bored', 'label_de' => 'Bergmännisch', 'label_en' => 'Bored'],
                ['value' => 'cutAndCover', 'label_de' => 'Offene Bauweise', 'label_en' => 'Cut and Cover'],
                ['value' => 'immersedTube', 'label_de' => 'Senktunnel', 'label_en' => 'Immersed Tube'],
            ]), 'display_order' => 8],
            ['code' => 'cross_section_type', 'label_de' => 'Querschnittsform', 'label_en' => 'Cross Section Type', 'data_type' => 'enum', 'railml_source' => 'UnderCrossing.crossSectionType', 'enum_options' => json_encode([
                ['value' => 'circular', 'label_de' => 'Kreisförmig', 'label_en' => 'Circular'],
                ['value' => 'horseshoe', 'label_de' => 'Hufeisen', 'label_en' => 'Horseshoe'],
                ['value' => 'rectangular', 'label_de' => 'Rechteckig', 'label_en' => 'Rectangular'],
            ]), 'display_order' => 9],
            ['code' => 'ventilation_type', 'label_de' => 'Belüftung', 'label_en' => 'Ventilation Type', 'data_type' => 'enum', 'enum_options' => json_encode([
                ['value' => 'natural', 'label_de' => 'Natürlich', 'label_en' => 'Natural'],
                ['value' => 'mechanical', 'label_de' => 'Mechanisch', 'label_en' => 'Mechanical'],
                ['value' => 'none', 'label_de' => 'Keine', 'label_en' => 'None'],
            ]), 'display_order' => 10],
            ['code' => 'drainage_system', 'label_de' => 'Entwässerung', 'label_en' => 'Drainage System', 'data_type' => 'boolean', 'default_value' => 'true', 'display_order' => 11],
            ['code' => 'fire_protection_class', 'label_de' => 'Brandschutzklasse', 'label_en' => 'Fire Protection Class', 'data_type' => 'string', 'display_order' => 12],
            ['code' => 'walkway_side', 'label_de' => 'Flucht-/Rettungsweg', 'label_en' => 'Walkway Side', 'data_type' => 'enum', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Links', 'label_en' => 'Left'],
                ['value' => 'right', 'label_de' => 'Rechts', 'label_en' => 'Right'],
                ['value' => 'both', 'label_de' => 'Beidseitig', 'label_en' => 'Both Sides'],
                ['value' => 'none', 'label_de' => 'Keiner', 'label_en' => 'None'],
            ]), 'display_order' => 13],
            ['code' => 'next_inspection_date', 'label_de' => 'Nächste Hauptprüfung', 'label_en' => 'Next Inspection Date', 'data_type' => 'date', 'display_order' => 14],
        ];

        // ============================================================================
        // CULVERT (Durchlass) - element_type_id = 32 - RailML: UnderCrossing
        // ============================================================================
        $culvertAttributes = [
            ['code' => 'culvert_type', 'label_de' => 'Durchlasstyp', 'label_en' => 'Culvert Type', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'UnderCrossing.type', 'enum_options' => json_encode([
                ['value' => 'pipe', 'label_de' => 'Rohr', 'label_en' => 'Pipe'],
                ['value' => 'box', 'label_de' => 'Rahmen', 'label_en' => 'Box'],
                ['value' => 'arch', 'label_de' => 'Bogen', 'label_en' => 'Arch'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'crossed_element_name', 'label_de' => 'Name überquertes Element', 'label_en' => 'Crossed Element Name', 'data_type' => 'string', 'railml_source' => 'crossedElement.name', 'display_order' => 2],
            ['code' => 'diameter_mm', 'label_de' => 'Durchmesser (mm)', 'label_en' => 'Diameter (mm)', 'data_type' => 'integer', 'railml_source' => 'UnderCrossing.diameter', 'display_order' => 3, 'show_in_list' => true],
            ['code' => 'width_mm', 'label_de' => 'Breite (mm)', 'label_en' => 'Width (mm)', 'data_type' => 'integer', 'railml_source' => 'UnderCrossing.width', 'display_order' => 4],
            ['code' => 'height_mm', 'label_de' => 'Höhe (mm)', 'label_en' => 'Height (mm)', 'data_type' => 'integer', 'railml_source' => 'UnderCrossing.height', 'display_order' => 5],
            ['code' => 'length_m', 'label_de' => 'Länge (m)', 'label_en' => 'Length (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'UnderCrossing.length', 'display_order' => 6, 'show_in_list' => true],
            ['code' => 'material', 'label_de' => 'Material', 'label_en' => 'Material', 'data_type' => 'enum', 'enum_options' => json_encode([
                ['value' => 'concrete', 'label_de' => 'Beton', 'label_en' => 'Concrete'],
                ['value' => 'steel', 'label_de' => 'Stahl', 'label_en' => 'Steel'],
                ['value' => 'plastic', 'label_de' => 'Kunststoff', 'label_en' => 'Plastic'],
                ['value' => 'masonry', 'label_de' => 'Mauerwerk', 'label_en' => 'Masonry'],
            ]), 'display_order' => 7],
            ['code' => 'construction_year', 'label_de' => 'Baujahr', 'label_en' => 'Construction Year', 'data_type' => 'integer', 'display_order' => 8],
            ['code' => 'last_inspection_date', 'label_de' => 'Letzte Prüfung', 'label_en' => 'Last Inspection Date', 'data_type' => 'date', 'display_order' => 9],
        ];

        // ============================================================================
        // RETAINING WALL (Stützbauwerk) - element_type_id = 33
        // ============================================================================
        $retainingWallAttributes = [
            ['code' => 'wall_type', 'label_de' => 'Bauwerkstyp', 'label_en' => 'Wall Type', 'data_type' => 'enum', 'is_required' => true, 'enum_options' => json_encode([
                ['value' => 'gravity', 'label_de' => 'Schwergewichtsmauer', 'label_en' => 'Gravity Wall'],
                ['value' => 'cantilever', 'label_de' => 'Winkelstützmauer', 'label_en' => 'Cantilever Wall'],
                ['value' => 'anchored', 'label_de' => 'Verankerte Wand', 'label_en' => 'Anchored Wall'],
                ['value' => 'gabion', 'label_de' => 'Gabionenwand', 'label_en' => 'Gabion Wall'],
                ['value' => 'sheetPile', 'label_de' => 'Spundwand', 'label_en' => 'Sheet Pile Wall'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'position_at_track', 'label_de' => 'Position zum Gleis', 'label_en' => 'Position at Track', 'data_type' => 'enum', 'is_required' => true, 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Links der Bahn', 'label_en' => 'Left of Track'],
                ['value' => 'right', 'label_de' => 'Rechts der Bahn', 'label_en' => 'Right of Track'],
            ]), 'display_order' => 2, 'show_in_list' => true],
            ['code' => 'length_m', 'label_de' => 'Länge (m)', 'label_en' => 'Length (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'is_required' => true, 'display_order' => 3, 'show_in_list' => true],
            ['code' => 'height_m', 'label_de' => 'Höhe (m)', 'label_en' => 'Height (m)', 'data_type' => 'decimal', 'decimal_places' => 2, 'display_order' => 4],
            ['code' => 'material', 'label_de' => 'Material', 'label_en' => 'Material', 'data_type' => 'enum', 'enum_options' => json_encode([
                ['value' => 'concrete', 'label_de' => 'Beton', 'label_en' => 'Concrete'],
                ['value' => 'masonry', 'label_de' => 'Mauerwerk', 'label_en' => 'Masonry'],
                ['value' => 'steel', 'label_de' => 'Stahl', 'label_en' => 'Steel'],
                ['value' => 'stone', 'label_de' => 'Naturstein', 'label_en' => 'Natural Stone'],
            ]), 'display_order' => 5],
            ['code' => 'construction_year', 'label_de' => 'Baujahr', 'label_en' => 'Construction Year', 'data_type' => 'integer', 'display_order' => 6],
            ['code' => 'last_inspection_date', 'label_de' => 'Letzte Prüfung', 'label_en' => 'Last Inspection Date', 'data_type' => 'date', 'display_order' => 7],
        ];

        // ============================================================================
        // EMBANKMENT (Damm/Einschnitt) - element_type_id = 34
        // ============================================================================
        $embankmentAttributes = [
            ['code' => 'embankment_type', 'label_de' => 'Typ', 'label_en' => 'Embankment Type', 'data_type' => 'enum', 'is_required' => true, 'enum_options' => json_encode([
                ['value' => 'embankment', 'label_de' => 'Damm', 'label_en' => 'Embankment'],
                ['value' => 'cutting', 'label_de' => 'Einschnitt', 'label_en' => 'Cutting'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'length_m', 'label_de' => 'Länge (m)', 'label_en' => 'Length (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'is_required' => true, 'display_order' => 2, 'show_in_list' => true],
            ['code' => 'max_height_m', 'label_de' => 'Max. Höhe (m)', 'label_en' => 'Max Height (m)', 'data_type' => 'decimal', 'decimal_places' => 2, 'display_order' => 3],
            ['code' => 'slope_left_ratio', 'label_de' => 'Böschungsneigung links', 'label_en' => 'Slope Left Ratio', 'data_type' => 'string', 'display_order' => 4],
            ['code' => 'slope_right_ratio', 'label_de' => 'Böschungsneigung rechts', 'label_en' => 'Slope Right Ratio', 'data_type' => 'string', 'display_order' => 5],
            ['code' => 'slope_protection_left', 'label_de' => 'Böschungssicherung links', 'label_en' => 'Slope Protection Left', 'data_type' => 'enum', 'enum_options' => json_encode([
                ['value' => 'none', 'label_de' => 'Keine', 'label_en' => 'None'],
                ['value' => 'vegetation', 'label_de' => 'Bewuchs', 'label_en' => 'Vegetation'],
                ['value' => 'geotextile', 'label_de' => 'Geotextil', 'label_en' => 'Geotextile'],
                ['value' => 'gabion', 'label_de' => 'Gabionen', 'label_en' => 'Gabion'],
                ['value' => 'stone', 'label_de' => 'Steinschüttung', 'label_en' => 'Stone'],
            ]), 'display_order' => 6],
            ['code' => 'slope_protection_right', 'label_de' => 'Böschungssicherung rechts', 'label_en' => 'Slope Protection Right', 'data_type' => 'enum', 'enum_options' => json_encode([
                ['value' => 'none', 'label_de' => 'Keine', 'label_en' => 'None'],
                ['value' => 'vegetation', 'label_de' => 'Bewuchs', 'label_en' => 'Vegetation'],
                ['value' => 'geotextile', 'label_de' => 'Geotextil', 'label_en' => 'Geotextile'],
                ['value' => 'gabion', 'label_de' => 'Gabionen', 'label_en' => 'Gabion'],
                ['value' => 'stone', 'label_de' => 'Steinschüttung', 'label_en' => 'Stone'],
            ]), 'display_order' => 7],
        ];

        // ============================================================================
        // GRADIENT CHANGE (Neigungsänderung) - element_type_id = 40 - Additional attributes
        // ============================================================================
        $gradientAdditionalAttributes = [
            ['code' => 'direction_validity', 'label_de' => 'Wirkrichtung', 'label_en' => 'Direction Validity', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'GradientCurve.direction', 'enum_options' => json_encode([
                ['value' => 'normal', 'label_de' => 'Normal (aufsteigend)', 'label_en' => 'Normal (ascending)'],
                ['value' => 'reverse', 'label_de' => 'Gegen (absteigend)', 'label_en' => 'Reverse (descending)'],
            ]), 'display_order' => 5, 'show_in_vzg' => true],
            ['code' => 'length_m', 'label_de' => 'Länge (m)', 'label_en' => 'Length (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'GradientCurve.length', 'display_order' => 6],
            ['code' => 'azimuth_deg', 'label_de' => 'Richtungswinkel (°)', 'label_en' => 'Azimuth (°)', 'data_type' => 'decimal', 'decimal_places' => 2, 'railml_source' => 'GradientCurve.azimuth', 'display_order' => 7],
        ];

        // ============================================================================
        // CURVE START (Bogenanfang) - element_type_id = 41 - RailML: HorizontalCurve
        // ============================================================================
        $curveStartAttributes = [
            ['code' => 'curve_type', 'label_de' => 'Bogentyp', 'label_en' => 'Curve Type', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'HorizontalCurve.curveType', 'enum_options' => json_encode([
                ['value' => 'arc', 'label_de' => 'Kreisbogen', 'label_en' => 'Arc'],
                ['value' => 'clothoid', 'label_de' => 'Klothoide', 'label_en' => 'Clothoid'],
                ['value' => 'cubicParabola', 'label_de' => 'Kubische Parabel', 'label_en' => 'Cubic Parabola'],
                ['value' => 'blossCurve', 'label_de' => 'Bloss-Kurve', 'label_en' => 'Bloss Curve'],
                ['value' => 'straight', 'label_de' => 'Gerade', 'label_en' => 'Straight'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'radius_m', 'label_de' => 'Radius (m)', 'label_en' => 'Radius (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'is_required' => true, 'railml_source' => 'HorizontalCurve.radius', 'display_order' => 2, 'show_in_list' => true, 'show_in_vzg' => true],
            ['code' => 'direction', 'label_de' => 'Bogenrichtung', 'label_en' => 'Curve Direction', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'HorizontalCurve.curveDirection', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Linksbogen', 'label_en' => 'Left Curve'],
                ['value' => 'right', 'label_de' => 'Rechtsbogen', 'label_en' => 'Right Curve'],
            ]), 'display_order' => 3, 'show_in_list' => true],
            ['code' => 'cant_mm', 'label_de' => 'Überhöhung (mm)', 'label_en' => 'Cant (mm)', 'data_type' => 'integer', 'railml_source' => 'HorizontalCurve.cant', 'display_order' => 4, 'show_in_vzg' => true],
            ['code' => 'transition_length_m', 'label_de' => 'Übergangslänge (m)', 'label_en' => 'Transition Length (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'HorizontalCurve.transitionLength', 'display_order' => 5],
            ['code' => 'azimuth_deg', 'label_de' => 'Azimut (°)', 'label_en' => 'Azimuth (°)', 'data_type' => 'decimal', 'decimal_places' => 2, 'railml_source' => 'HorizontalCurve.azimuth', 'display_order' => 6],
            ['code' => 'length_m', 'label_de' => 'Bogenlänge (m)', 'label_en' => 'Curve Length (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'HorizontalCurve.length', 'display_order' => 7],
            ['code' => 'delta_cant_mm', 'label_de' => 'Überhöhungsänderung (mm)', 'label_en' => 'Delta Cant (mm)', 'data_type' => 'integer', 'railml_source' => 'HorizontalCurve.deltaCant', 'display_order' => 8],
            ['code' => 'applied_cant_mm', 'label_de' => 'Angewendete Überhöhung (mm)', 'label_en' => 'Applied Cant (mm)', 'data_type' => 'integer', 'railml_source' => 'HorizontalCurve.appliedCant', 'display_order' => 9],
            ['code' => 'max_speed_kmh', 'label_de' => 'Max. Geschwindigkeit (km/h)', 'label_en' => 'Max Speed (km/h)', 'data_type' => 'integer', 'display_order' => 10, 'show_in_vzg' => true],
        ];

        // ============================================================================
        // CURVE END (Bogenende) - element_type_id = 42 - RailML: HorizontalCurve
        // ============================================================================
        $curveEndAttributes = [
            ['code' => 'radius_m', 'label_de' => 'Radius (m)', 'label_en' => 'Radius (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'HorizontalCurve.radius', 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'direction', 'label_de' => 'Bogenrichtung', 'label_en' => 'Curve Direction', 'data_type' => 'enum', 'railml_source' => 'HorizontalCurve.curveDirection', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Linksbogen', 'label_en' => 'Left Curve'],
                ['value' => 'right', 'label_de' => 'Rechtsbogen', 'label_en' => 'Right Curve'],
            ]), 'display_order' => 2, 'show_in_list' => true],
            ['code' => 'end_cant_mm', 'label_de' => 'End-Überhöhung (mm)', 'label_en' => 'End Cant (mm)', 'data_type' => 'integer', 'railml_source' => 'HorizontalCurve.endCant', 'display_order' => 3],
            ['code' => 'transition_length_m', 'label_de' => 'Übergangslänge (m)', 'label_en' => 'Transition Length (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'HorizontalCurve.transitionLength', 'display_order' => 4],
            ['code' => 'azimuth_deg', 'label_de' => 'Azimut (°)', 'label_en' => 'Azimuth (°)', 'data_type' => 'decimal', 'decimal_places' => 2, 'railml_source' => 'HorizontalCurve.azimuth', 'display_order' => 5],
        ];

        // ============================================================================
        // CATENARY SECTION (Fahrleitungsabschnitt) - element_type_id = 50 - RailML: ElectrificationSection
        // ============================================================================
        $catenaryAttributes = [
            ['code' => 'electrification_type', 'label_de' => 'Elektrifizierungsart', 'label_en' => 'Electrification Type', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'ElectrificationSection.type', 'enum_options' => json_encode([
                ['value' => 'AC25kV50Hz', 'label_de' => 'AC 25 kV 50 Hz', 'label_en' => 'AC 25 kV 50 Hz'],
                ['value' => 'AC15kV16_7Hz', 'label_de' => 'AC 15 kV 16,7 Hz', 'label_en' => 'AC 15 kV 16.7 Hz'],
                ['value' => 'DC3kV', 'label_de' => 'DC 3 kV', 'label_en' => 'DC 3 kV'],
                ['value' => 'DC1_5kV', 'label_de' => 'DC 1,5 kV', 'label_en' => 'DC 1.5 kV'],
                ['value' => 'DC750V', 'label_de' => 'DC 750 V', 'label_en' => 'DC 750 V'],
                ['value' => 'none', 'label_de' => 'Nicht elektrifiziert', 'label_en' => 'Not Electrified'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'contact_wire_height_mm', 'label_de' => 'Fahrdrahthöhe (mm)', 'label_en' => 'Contact Wire Height (mm)', 'data_type' => 'integer', 'railml_source' => 'ElectrificationSection.contactWireHeight', 'display_order' => 2],
            ['code' => 'contact_wire_height_min_mm', 'label_de' => 'Min. Fahrdrahthöhe (mm)', 'label_en' => 'Min Contact Wire Height (mm)', 'data_type' => 'integer', 'railml_source' => 'ElectrificationSection.contactWireHeightMin', 'display_order' => 3],
            ['code' => 'contact_wire_height_max_mm', 'label_de' => 'Max. Fahrdrahthöhe (mm)', 'label_en' => 'Max Contact Wire Height (mm)', 'data_type' => 'integer', 'railml_source' => 'ElectrificationSection.contactWireHeightMax', 'display_order' => 4],
            ['code' => 'length_m', 'label_de' => 'Abschnittslänge (m)', 'label_en' => 'Section Length (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'ElectrificationSection.length', 'display_order' => 5, 'show_in_list' => true],
            ['code' => 'max_speed_kmh', 'label_de' => 'Max. Geschwindigkeit (km/h)', 'label_en' => 'Max Speed (km/h)', 'data_type' => 'integer', 'railml_source' => 'ElectrificationSection.maxSpeed', 'display_order' => 6, 'show_in_vzg' => true],
            ['code' => 'max_current_a', 'label_de' => 'Max. Strom (A)', 'label_en' => 'Max Current (A)', 'data_type' => 'integer', 'railml_source' => 'ElectrificationSection.maxCurrent', 'display_order' => 7],
            ['code' => 'is_sectionable', 'label_de' => 'Trennbar', 'label_en' => 'Is Sectionable', 'data_type' => 'boolean', 'default_value' => 'true', 'railml_source' => 'ElectrificationSection.isSectionable', 'display_order' => 8],
        ];

        // ============================================================================
        // NEUTRAL SECTION (Schutzstrecke) - element_type_id = 51 - RailML: PhaseSeparationSection
        // ============================================================================
        $neutralSectionAttributes = [
            ['code' => 'neutral_type', 'label_de' => 'Schutzstreckentyp', 'label_en' => 'Neutral Section Type', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'PhaseSeparationSection.type', 'enum_options' => json_encode([
                ['value' => 'shortNeutral', 'label_de' => 'Kurze Schutzstrecke', 'label_en' => 'Short Neutral Section'],
                ['value' => 'longNeutral', 'label_de' => 'Lange Schutzstrecke', 'label_en' => 'Long Neutral Section'],
                ['value' => 'phaseSeparation', 'label_de' => 'Phasentrennung', 'label_en' => 'Phase Separation'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'length_m', 'label_de' => 'Länge (m)', 'label_en' => 'Length (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'is_required' => true, 'railml_source' => 'PhaseSeparationSection.length', 'display_order' => 2, 'show_in_list' => true],
            ['code' => 'approach_distance_m', 'label_de' => 'Vorlaufstrecke (m)', 'label_en' => 'Approach Distance (m)', 'data_type' => 'integer', 'railml_source' => 'PhaseSeparationSection.approachDistance', 'display_order' => 3],
            ['code' => 'max_speed_kmh', 'label_de' => 'Max. Geschwindigkeit (km/h)', 'label_en' => 'Max Speed (km/h)', 'data_type' => 'integer', 'railml_source' => 'PhaseSeparationSection.maxSpeed', 'display_order' => 4, 'show_in_vzg' => true],
            ['code' => 'is_pantograph_lower_required', 'label_de' => 'Stromabnehmer senken', 'label_en' => 'Pantograph Lower Required', 'data_type' => 'boolean', 'default_value' => 'true', 'railml_source' => 'PhaseSeparationSection.pantographLowerRequired', 'display_order' => 5],
            ['code' => 'is_power_off_required', 'label_de' => 'Hauptschalter aus', 'label_en' => 'Power Off Required', 'data_type' => 'boolean', 'default_value' => 'true', 'railml_source' => 'PhaseSeparationSection.powerOffRequired', 'display_order' => 6],
        ];

        // ============================================================================
        // SYSTEM SEPARATION (Systemtrennstelle) - element_type_id = 52 - RailML: SystemSeparationSection
        // ============================================================================
        $systemSeparationAttributes = [
            ['code' => 'from_system', 'label_de' => 'Von System', 'label_en' => 'From System', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SystemSeparationSection.fromSystem', 'enum_options' => json_encode([
                ['value' => 'AC25kV50Hz', 'label_de' => 'AC 25 kV 50 Hz', 'label_en' => 'AC 25 kV 50 Hz'],
                ['value' => 'AC15kV16_7Hz', 'label_de' => 'AC 15 kV 16,7 Hz', 'label_en' => 'AC 15 kV 16.7 Hz'],
                ['value' => 'DC3kV', 'label_de' => 'DC 3 kV', 'label_en' => 'DC 3 kV'],
                ['value' => 'DC1_5kV', 'label_de' => 'DC 1,5 kV', 'label_en' => 'DC 1.5 kV'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'to_system', 'label_de' => 'Zu System', 'label_en' => 'To System', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SystemSeparationSection.toSystem', 'enum_options' => json_encode([
                ['value' => 'AC25kV50Hz', 'label_de' => 'AC 25 kV 50 Hz', 'label_en' => 'AC 25 kV 50 Hz'],
                ['value' => 'AC15kV16_7Hz', 'label_de' => 'AC 15 kV 16,7 Hz', 'label_en' => 'AC 15 kV 16.7 Hz'],
                ['value' => 'DC3kV', 'label_de' => 'DC 3 kV', 'label_en' => 'DC 3 kV'],
                ['value' => 'DC1_5kV', 'label_de' => 'DC 1,5 kV', 'label_en' => 'DC 1.5 kV'],
            ]), 'display_order' => 2, 'show_in_list' => true],
            ['code' => 'length_m', 'label_de' => 'Länge (m)', 'label_en' => 'Length (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'SystemSeparationSection.length', 'display_order' => 3, 'show_in_list' => true],
            ['code' => 'switching_type', 'label_de' => 'Umschaltart', 'label_en' => 'Switching Type', 'data_type' => 'enum', 'railml_source' => 'SystemSeparationSection.switchingType', 'enum_options' => json_encode([
                ['value' => 'automatic', 'label_de' => 'Automatisch', 'label_en' => 'Automatic'],
                ['value' => 'manual', 'label_de' => 'Manuell', 'label_en' => 'Manual'],
                ['value' => 'onboard', 'label_de' => 'Fahrzeugseitig', 'label_en' => 'On-board'],
            ]), 'display_order' => 4],
            ['code' => 'max_speed_kmh', 'label_de' => 'Max. Geschwindigkeit (km/h)', 'label_en' => 'Max Speed (km/h)', 'data_type' => 'integer', 'railml_source' => 'SystemSeparationSection.maxSpeed', 'display_order' => 5, 'show_in_vzg' => true],
            ['code' => 'is_pantograph_change_required', 'label_de' => 'Stromabnehmerwechsel erforderlich', 'label_en' => 'Pantograph Change Required', 'data_type' => 'boolean', 'default_value' => 'false', 'display_order' => 6],
        ];

        // ============================================================================
        // OPERATIONAL POINT - element_type_id = 10 - Additional attributes
        // ============================================================================
        $opAdditionalAttributes = [
            ['code' => 'platform_count', 'label_de' => 'Anzahl Bahnsteige', 'label_en' => 'Platform Count', 'data_type' => 'integer', 'display_order' => 4],
            ['code' => 'track_count', 'label_de' => 'Anzahl Gleise', 'label_en' => 'Track Count', 'data_type' => 'integer', 'display_order' => 5],
            ['code' => 'has_freight_handling', 'label_de' => 'Güterverkehrsabwicklung', 'label_en' => 'Has Freight Handling', 'data_type' => 'boolean', 'default_value' => 'false', 'railml_source' => 'opOperation.hasFreightHandling', 'display_order' => 6],
            ['code' => 'has_passenger_service', 'label_de' => 'Personenverkehr', 'label_en' => 'Has Passenger Service', 'data_type' => 'boolean', 'default_value' => 'true', 'railml_source' => 'opOperation.hasPassengerService', 'display_order' => 7],
            ['code' => 'is_border_point', 'label_de' => 'Grenzbahnhof', 'label_en' => 'Is Border Point', 'data_type' => 'boolean', 'default_value' => 'false', 'railml_source' => 'opOperation.isBorderPoint', 'display_order' => 8],
            ['code' => 'control_center', 'label_de' => 'Stellwerk/Steuerung', 'label_en' => 'Control Center', 'data_type' => 'string', 'display_order' => 9],
            ['code' => 'service_hours', 'label_de' => 'Betriebszeiten', 'label_en' => 'Service Hours', 'data_type' => 'text', 'display_order' => 10],
        ];

        // ============================================================================
        // INSERT ALL ATTRIBUTES
        // ============================================================================
        $attributeSets = [
            // NEW - types without any attributes yet
            11 => $trackAttributes,                    // Track
            13 => $crossingAttributes,                 // Crossing
            14 => $bufferStopAttributes,               // Buffer Stop
            15 => $platformAttributes,                 // Platform
            20 => $mainSignalAttributes,               // Main Signal
            21 => $distantSignalAttributes,            // Distant Signal
            22 => $shuntingSignalAttributes,           // Shunting Signal
            24 => $whistleBoardAttributes,             // Whistle Board
            25 => $milepostAttributes,                 // Milepost
            26 => $otherSignalAttributes,              // Other Signal
            32 => $culvertAttributes,                  // Culvert
            33 => $retainingWallAttributes,            // Retaining Wall
            34 => $embankmentAttributes,               // Embankment
            41 => $curveStartAttributes,               // Curve Start
            42 => $curveEndAttributes,                 // Curve End
            50 => $catenaryAttributes,                 // Catenary Section
            51 => $neutralSectionAttributes,           // Neutral Section
            52 => $systemSeparationAttributes,         // System Separation

            // ADDITIONAL - types that already have some attributes
            10 => $opAdditionalAttributes,             // Operational Point (additional)
            12 => $switchAdditionalAttributes,         // Switch (additional)
            16 => $levelCrossingAdditionalAttributes,  // Level Crossing (additional)
            23 => $speedSignAdditionalAttributes,      // Speed Sign (additional)
            30 => $bridgeAdditionalAttributes,         // Bridge (additional)
            31 => $tunnelAdditionalAttributes,         // Tunnel (additional)
            40 => $gradientAdditionalAttributes,       // Gradient Change (additional)
        ];

        foreach ($attributeSets as $elementTypeId => $attributes) {
            foreach ($attributes as $attr) {
                // Check if attribute already exists to avoid duplicates
                $exists = DB::table('inf_element_type_attributes')
                    ->where('element_type_id', $elementTypeId)
                    ->where('attribute_code', $attr['code'])
                    ->exists();

                if (! $exists) {
                    DB::table('inf_element_type_attributes')->insert([
                        'element_type_id' => $elementTypeId,
                        'attribute_code' => $attr['code'],
                        'label_de' => $attr['label_de'],
                        'label_en' => $attr['label_en'] ?? null,
                        'data_type' => $attr['data_type'],
                        'is_required' => $attr['is_required'] ?? false,
                        'is_system_attribute' => true,
                        'is_railml_attribute' => isset($attr['railml_source']),
                        'railml_source' => $attr['railml_source'] ?? null,
                        'default_value' => $attr['default_value'] ?? null,
                        'validation_rules' => null,
                        'enum_options' => $attr['enum_options'] ?? null,
                        'reference_element_type_id' => $attr['reference_element_type_id'] ?? null,
                        'decimal_places' => $attr['decimal_places'] ?? null,
                        'display_order' => $attr['display_order'] ?? 0,
                        'show_in_list' => $attr['show_in_list'] ?? false,
                        'show_in_map_popup' => $attr['show_in_map_popup'] ?? false,
                        'show_in_vzg' => $attr['show_in_vzg'] ?? false,
                        'group_name' => $attr['group_name'] ?? null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Only delete attributes that were added by THIS migration
        // We use a list of codes that were not in the original seed

        $newAttributeCodes = [
            // Track (11)
            'track_type', 'gauge_mm', 'rail_type', 'rail_weight_kg_m', 'ballast_type',
            'sleeper_type', 'rail_joining', 'max_speed_kmh', 'axle_load_t', 'length_m',
            'traffic_direction', 'is_electrified', 'construction_year', 'last_renewal_year',
            // Switch additional (12)
            'joining_speed_kmh', 'branch_length_m', 'main_continue_course', 'switch_template',
            'reference_point', 'position_at_track', 'normal_position', 'actuation_type', 'heating_type',
            // Crossing (13)
            'crossing_type', 'crossing_angle_deg', 'max_speed_kmh',
            // Buffer Stop (14)
            'buffer_type', 'max_impact_speed_kmh', 'energy_absorption_kj', 'is_visible',
            // Platform (15)
            'platform_type', 'platform_side', 'height_mm', 'width_m', 'edge_distance_mm',
            'is_covered', 'is_accessible', 'has_tactile_guidance', 'platform_number',
            // Level Crossing additional (16)
            'obstacle_detection', 'supervision', 'protection_acoustic', 'length_of_stopping_area_m',
            'opens_on_demand', 'width_m', 'min_closing_time_s', 'max_closing_time_s',
            // Main Signal (20)
            'signal_function', 'direction_validity', 'mounted_on', 'is_virtual', 'is_switchable',
            'has_distant_signal', 'signaling_system', 'height_above_rail_m',
            // Distant Signal (21)
            'is_repeater', 'is_combined', 'sighting_distance_m', 'braking_distance_m',
            // Shunting Signal (22)
            'shunting_signal_type',
            // Speed Sign additional (23)
            'signal_type', 'end_point_validity', 'applicable_direction',
            // Whistle Board (24)
            'whistle_type', 'distance_to_crossing_m', 'related_level_crossing_id',
            // Milepost (25)
            'kilometer_value', 'milepost_type', 'is_break_point',
            // Other Signal (26)
            'signal_category', 'signal_code',
            // Bridge additional (30)
            'height_above_crossed_m', 'span_count', 'construction_type', 'deck_type', 'load_class', 'next_inspection_date',
            // Tunnel additional (31)
            'tunnel_type', 'cross_section_type', 'ventilation_type', 'drainage_system',
            'fire_protection_class', 'walkway_side',
            // Culvert (32)
            'culvert_type', 'diameter_mm', 'width_mm', 'height_mm', 'material', 'last_inspection_date',
            // Retaining Wall (33)
            'wall_type', 'height_m',
            // Embankment (34)
            'embankment_type', 'max_height_m', 'slope_left_ratio', 'slope_right_ratio',
            'slope_protection_left', 'slope_protection_right',
            // Gradient additional (40)
            'azimuth_deg',
            // Curve Start (41)
            'curve_type', 'radius_m', 'direction', 'cant_mm', 'transition_length_m',
            'delta_cant_mm', 'applied_cant_mm',
            // Curve End (42)
            'end_cant_mm',
            // Catenary Section (50)
            'electrification_type', 'contact_wire_height_mm', 'contact_wire_height_min_mm',
            'contact_wire_height_max_mm', 'max_current_a', 'is_sectionable',
            // Neutral Section (51)
            'neutral_type', 'approach_distance_m', 'is_pantograph_lower_required', 'is_power_off_required',
            // System Separation (52)
            'from_system', 'to_system', 'switching_type', 'is_pantograph_change_required',
            // Operational Point additional (10)
            'platform_count', 'track_count', 'has_freight_handling', 'has_passenger_service',
            'is_border_point', 'control_center', 'service_hours',
        ];

        DB::table('inf_element_type_attributes')
            ->whereIn('attribute_code', $newAttributeCodes)
            ->where('is_system_attribute', true)
            ->delete();
    }
};
