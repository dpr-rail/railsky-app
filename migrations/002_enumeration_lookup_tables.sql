-- Enumeration Lookup Tables for RailML 3.3 Infrastructure
-- This migration creates lookup tables for all enumeration types found in the RailML schemas
-- Each table supports multilingual descriptions and extensibility

SET search_path TO railml_infrastructure, public;

-- ============================================================================
-- COMMON STATE ENUMERATIONS (from common3.xsd)
-- ============================================================================

CREATE TABLE enum_common_state (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,

    -- Extensibility
    is_extension BOOLEAN DEFAULT FALSE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_common_state IS 'Common state enumeration (source: common3.xsd CommonState)';

INSERT INTO enum_common_state (code, name_en, description_en, sort_order) VALUES
('closed', 'Closed', 'The element is no longer available for operation. Usually a planning phase is needed before reopening.', 1),
('conceptual', 'Conceptual', 'The construction or commissioning of the element is planned for the medium or long term.', 2),
('disabled', 'Disabled', 'The element is currently not usable, switched off or deactivated and therefore cannot be used regularly.', 3),
('dismantled', 'Dismantled', 'The element has been dismantled and is no longer available for use.', 4),
('operational', 'Operational', 'The element is operational and can be used regularly.', 5),
('planned', 'Planned', 'The construction or commissioning of the element is planned concretely and at short notice.', 6),
('withdrawn', 'Withdrawn', 'Planning for the element was withdrawn without building it.', 7);

-- ============================================================================
-- ELECTRIFICATION ENUMERATIONS (from common3.xsd)
-- ============================================================================

CREATE TABLE enum_electrification_interface_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_electrification_interface_type IS 'Electrification interface types (source: common3.xsd ElectrificationInterfaceType)';

INSERT INTO enum_electrification_interface_type (code, name_en, description_en, sort_order) VALUES
('overhead', 'Overhead', 'Overhead catenary system', 1),
('thirdRailBottom', 'Third Rail Bottom', 'Third rail contact from below', 2),
('thirdRailSide', 'Third Rail Side', 'Third rail contact from side', 3),
('thirdRailTop', 'Third Rail Top', 'Third rail contact from above', 4);

-- ============================================================================
-- TRAIN AND TRAFFIC ENUMERATIONS (from common3.xsd)
-- ============================================================================

CREATE TABLE enum_train_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_train_type IS 'Train types (source: common3.xsd tTrainType)';

INSERT INTO enum_train_type (code, name_en, description_en, sort_order) VALUES
('all', 'All', 'Speed profile is valid for all types of train', 1),
('freight', 'Freight', 'Speed profile is valid for freight trains', 2),
('mixed', 'Mixed', 'A mixed train includes passenger and freight wagons', 3),
('passenger', 'Passenger', 'Speed profile is valid for passenger trains', 4);

CREATE TABLE enum_speed_profile_influence (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_speed_profile_influence IS 'Speed profile influence types (source: common3.xsd tSpeedProfileInfluence)';

INSERT INTO enum_speed_profile_influence (code, name_en, description_en, sort_order) VALUES
('decreasing', 'Decreasing', 'Speed profile has decreasing influence', 1),
('increasing', 'Increasing', 'Speed profile has increasing influence', 2);

-- ============================================================================
-- POSITIONING AND NAVIGATION ENUMERATIONS (from rtm4railml3.xsd)
-- ============================================================================

CREATE TABLE enum_application_direction (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_application_direction IS 'Application direction types (source: rtm4railml3.xsd tApplicationDirection)';

INSERT INTO enum_application_direction (code, name_en, description_en, sort_order) VALUES
('both', 'Both', 'From intrinsicCoordinate=0 to intrinsicCoordinate=1 AND from intrinsicCoordinate=1 to intrinsicCoordinate=0', 1),
('normal', 'Normal', 'From intrinsicCoordinate=0 to intrinsicCoordinate=1', 2),
('reverse', 'Reverse', 'From intrinsicCoordinate=1 to intrinsicCoordinate=0', 3);

CREATE TABLE enum_description_level (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_description_level IS 'Description level types (source: rtm4railml3.xsd tDescriptionLevel)';

INSERT INTO enum_description_level (code, name_en, description_en, sort_order) VALUES
('Macro', 'Macro', 'Macro-level description', 1),
('Meso', 'Meso', 'Meso-level description', 2),
('Micro', 'Micro', 'Micro-level description', 3);

CREATE TABLE enum_lateral_side (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_lateral_side IS 'Lateral side enumeration (source: rtm4railml3.xsd tLateralSide)';

INSERT INTO enum_lateral_side (code, name_en, description_en, sort_order) VALUES
('left', 'Left', 'Left side', 1),
('right', 'Right', 'Right side', 2),
('both', 'Both', 'Both sides', 3);

CREATE TABLE enum_navigability (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_navigability IS 'Navigability types (source: rtm4railml3.xsd tNavigability)';

INSERT INTO enum_navigability (code, name_en, description_en, sort_order) VALUES
('AB', 'A to B', 'Possible to go from elementA to elementB and not vice versa', 1),
('BA', 'B to A', 'Possible to go from elementB to elementA and not vice versa', 2),
('Both', 'Both', 'Possible to go from elementB to elementA and vice versa', 3),
('None', 'None', 'Not possible to go from elementB to elementA and vice versa', 4);

CREATE TABLE enum_lrs_method (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_lrs_method IS 'Linear referencing system methods (source: rtm4railml3.xsd tLrsMethod)';

INSERT INTO enum_lrs_method (code, name_en, description_en, sort_order) VALUES
('absolute', 'Absolute', 'Mileage i.e. distance from beginning of a line', 1),
('interpolation', 'Interpolation', 'Determine location by interpolating between two known locations along a route', 2),
('relative', 'Relative', 'Relative to some point on a line, not a beginning of a line', 3);

-- ============================================================================
-- INFRASTRUCTURE SPECIFIC ENUMERATIONS (from infrastructure3.xsd)
-- ============================================================================

CREATE TABLE enum_etcs_level_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_etcs_level_type IS 'ETCS level types (source: infrastructure3.xsd EtcsLevelType)';

INSERT INTO enum_etcs_level_type (code, name_en, description_en, sort_order) VALUES
('L0', 'Level 0', 'ETCS Level 0', 1),
('L1', 'Level 1', 'ETCS Level 1', 2),
('L2', 'Level 2', 'ETCS Level 2', 3),
('L3', 'Level 3', 'ETCS Level 3', 4),
('LNTC', 'Level NTC', 'ETCS Level NTC (National Train Control)', 5),
('LSTM', 'Level STM', 'ETCS Level STM (Specific Transmission Module)', 6);

CREATE TABLE enum_level_transition_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_level_transition_type IS 'Level transition types (source: infrastructure3.xsd LevelTransitionType)';

INSERT INTO enum_level_transition_type (code, name_en, description_en, sort_order) VALUES
('conditional', 'Conditional', 'Conditional level transition', 1),
('forced', 'Forced', 'Forced level transition', 2),
('immediate', 'Immediate', 'Immediate level transition', 3),
('onRequest', 'On Request', 'Level transition on request', 4);

CREATE TABLE enum_signal_mount_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_signal_mount_type IS 'Signal mount types (source: infrastructure3.xsd SignalMountType)';

INSERT INTO enum_signal_mount_type (code, name_en, description_en, sort_order) VALUES
('cantilever', 'Cantilever', 'Cantilever mounted signal', 1),
('dwarf', 'Dwarf', 'Dwarf signal', 2),
('gantry', 'Gantry', 'Gantry mounted signal', 3),
('mast', 'Mast', 'Mast mounted signal', 4),
('post', 'Post', 'Post mounted signal', 5),
('wall', 'Wall', 'Wall mounted signal', 6);

CREATE TABLE enum_border_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_border_type IS 'Border types (source: infrastructure3.xsd tBorderType)';

INSERT INTO enum_border_type (code, name_en, description_en, sort_order) VALUES
('area', 'Area', 'Area border', 1),
('control', 'Control', 'Control border', 2),
('country', 'Country', 'Country border', 3),
('informative', 'Informative', 'Informative border', 4),
('infrastructure', 'Infrastructure', 'Infrastructure border', 5),
('interlocking', 'Interlocking', 'Interlocking border', 6),
('operational', 'Operational', 'Operational border', 7),
('owner', 'Owner', 'Owner border', 8),
('region', 'Region', 'Region border', 9),
('tariff', 'Tariff', 'Tariff border', 10);

CREATE TABLE enum_buffer_stop_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_buffer_stop_type IS 'Buffer stop types (source: infrastructure3.xsd tBufferStopType)';

INSERT INTO enum_buffer_stop_type (code, name_en, description_en, sort_order) VALUES
('fixedBufferStop', 'Fixed Buffer Stop', 'Fixed buffer stop', 1),
('friction', 'Friction', 'Friction buffer stop', 2),
('hydraulic', 'Hydraulic', 'Hydraulic buffer stop', 3),
('sliding', 'Sliding', 'Sliding buffer stop', 4);

CREATE TABLE enum_detector_medium (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_detector_medium IS 'Detector medium types (source: infrastructure3.xsd tDetectorMedium)';

INSERT INTO enum_detector_medium (code, name_en, description_en, sort_order) VALUES
('acoustic', 'Acoustic', 'Acoustic detection', 1),
('infrared', 'Infrared', 'Infrared detection', 2),
('inductive', 'Inductive', 'Inductive detection', 3),
('magnetic', 'Magnetic', 'Magnetic detection', 4),
('mechanical', 'Mechanical', 'Mechanical detection', 5),
('optical', 'Optical', 'Optical detection', 6),
('pneumatic', 'Pneumatic', 'Pneumatic detection', 7),
('radar', 'Radar', 'Radar detection', 8),
('trackCircuit', 'Track Circuit', 'Track circuit detection', 9);

CREATE TABLE enum_rail_joining (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_rail_joining IS 'Rail joining types (source: infrastructure3.xsd RailJoining)';

INSERT INTO enum_rail_joining (code, name_en, description_en, sort_order) VALUES
('fishPlates', 'Fish Plates', 'Rail joined with fish plates', 1),
('weld', 'Weld', 'Rail joined by welding', 2);

-- ============================================================================
-- HOLIDAY MODE ENUMERATION (from generic3.xsd)
-- ============================================================================

CREATE TABLE enum_holiday_mode (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_holiday_mode IS 'Holiday mode types (source: generic3.xsd HolidayMode)';

INSERT INTO enum_holiday_mode (code, name_en, description_en, sort_order) VALUES
('neverRunsOnHolidays', 'Never Runs On Holidays', 'Validity does not apply on all public holidays', 1),
('runsOnAllHolidays', 'Runs On All Holidays', 'Validity applies on all public holidays', 2),
('runsOnIndicatedHolidays', 'Runs On Indicated Holidays', 'Validity applies even if a day is a public holiday', 3);

-- ============================================================================
-- ENDPOINT VALIDITY ENUMERATION (from generic3.xsd)
-- ============================================================================

CREATE TABLE enum_endpoint_validity (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_endpoint_validity IS 'Endpoint validity types (source: generic3.xsd EndPointValidity)';

INSERT INTO enum_endpoint_validity (code, name_en, description_en, sort_order) VALUES
('noTrainLengthDelay', 'No Train Length Delay', 'Speed limit applied until front of train has left the described section', 1),
('trainLengthDelay', 'Train Length Delay', 'Speed limit applied until full train has left the section', 2);

-- ============================================================================
-- MULTILINGUAL SUPPORT FOR ENUMERATIONS
-- ============================================================================

-- Generic table for enumeration translations
CREATE TABLE enum_translations (
    id BIGSERIAL PRIMARY KEY,
    table_name VARCHAR(100) NOT NULL,
    enum_id INTEGER NOT NULL,
    language_code VARCHAR(10) NOT NULL,

    name VARCHAR(255) NOT NULL,
    description TEXT,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(table_name, enum_id, language_code)
);

COMMENT ON TABLE enum_translations IS 'Multilingual translations for enumeration values';
COMMENT ON COLUMN enum_translations.table_name IS 'Name of the enumeration table';
COMMENT ON COLUMN enum_translations.enum_id IS 'ID of the enumeration value';

-- ============================================================================
-- INDEXES FOR ENUMERATION TABLES
-- ============================================================================

-- Create indexes for all enumeration tables
CREATE INDEX idx_enum_common_state_code ON enum_common_state(code);
CREATE INDEX idx_enum_electrification_interface_type_code ON enum_electrification_interface_type(code);
CREATE INDEX idx_enum_train_type_code ON enum_train_type(code);
CREATE INDEX idx_enum_speed_profile_influence_code ON enum_speed_profile_influence(code);
CREATE INDEX idx_enum_application_direction_code ON enum_application_direction(code);
CREATE INDEX idx_enum_description_level_code ON enum_description_level(code);
CREATE INDEX idx_enum_lateral_side_code ON enum_lateral_side(code);
CREATE INDEX idx_enum_navigability_code ON enum_navigability(code);
CREATE INDEX idx_enum_lrs_method_code ON enum_lrs_method(code);
CREATE INDEX idx_enum_etcs_level_type_code ON enum_etcs_level_type(code);
CREATE INDEX idx_enum_level_transition_type_code ON enum_level_transition_type(code);
CREATE INDEX idx_enum_signal_mount_type_code ON enum_signal_mount_type(code);
CREATE INDEX idx_enum_border_type_code ON enum_border_type(code);
CREATE INDEX idx_enum_buffer_stop_type_code ON enum_buffer_stop_type(code);
CREATE INDEX idx_enum_detector_medium_code ON enum_detector_medium(code);
CREATE INDEX idx_enum_rail_joining_code ON enum_rail_joining(code);
CREATE INDEX idx_enum_holiday_mode_code ON enum_holiday_mode(code);
CREATE INDEX idx_enum_endpoint_validity_code ON enum_endpoint_validity(code);

-- Translation indexes
CREATE INDEX idx_enum_translations_lookup ON enum_translations(table_name, enum_id);
CREATE INDEX idx_enum_translations_language ON enum_translations(language_code);

-- ============================================================================
-- MISSING ENUMERATION TABLES FOR INFRASTRUCTURE ELEMENTS
-- ============================================================================

-- Track types
CREATE TABLE enum_track_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_track_type IS 'Track types (source: infrastructure3.xsd tTrackType)';

INSERT INTO enum_track_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('mainTrack', 'Main Track', 'Hauptgleis', 'Main railway track for regular traffic', 'Hauptgleis für den regulären Verkehr', 1),
('sidingTrack', 'Siding Track', 'Nebengleis', 'Side track for train operations', 'Nebengleis für Zugbetrieb', 2),
('passingTrack', 'Passing Track', 'Überholgleis', 'Track for train passing operations', 'Gleis für Überholmanöver', 3),
('connectingTrack', 'Connecting Track', 'Verbindungsgleis', 'Track connecting different sections', 'Gleis zur Verbindung verschiedener Abschnitte', 4);

-- Node types
CREATE TABLE enum_node_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_node_type IS 'Track node types (source: infrastructure3.xsd tNodeType)';

INSERT INTO enum_node_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('macroNode', 'Macro Node', 'Makroknoten', 'Macro-level network node', 'Netzknoten auf Makroebene', 1),
('mesoNode', 'Meso Node', 'Mesoknoten', 'Meso-level network node', 'Netzknoten auf Mesoebene', 2),
('microNode', 'Micro Node', 'Mikroknoten', 'Micro-level network node', 'Netzknoten auf Mikroebene', 3);

-- Switch types
CREATE TABLE enum_switch_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_switch_type IS 'Switch types (source: infrastructure3.xsd tSwitchType)';

INSERT INTO enum_switch_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('ordinarySwitch', 'Ordinary Switch', 'Einfache Weiche', 'Standard railway switch', 'Standard-Eisenbahnweiche', 1),
('slipSwitch', 'Slip Switch', 'Kreuzungsweiche', 'Slip switch allowing multiple routes', 'Kreuzungsweiche für mehrere Fahrwege', 2),
('singleSlipSwitch', 'Single Slip Switch', 'Einfache Kreuzungsweiche', 'Single slip switch', 'Einfache Kreuzungsweiche', 3),
('doubleSlipSwitch', 'Double Slip Switch', 'Doppelte Kreuzungsweiche', 'Double slip switch', 'Doppelte Kreuzungsweiche', 4);

-- Signal types
CREATE TABLE enum_signal_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_signal_type IS 'Signal types (source: infrastructure3.xsd tSignalType)';

INSERT INTO enum_signal_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('main', 'Main Signal', 'Hauptsignal', 'Main signal controlling train movements', 'Hauptsignal zur Zugsteuerung', 1),
('distant', 'Distant Signal', 'Vorsignal', 'Distant signal providing advance information', 'Vorsignal mit Vorinformation', 2),
('combined', 'Combined Signal', 'Kombinationssignal', 'Combined main and distant signal', 'Kombiniertes Haupt- und Vorsignal', 3),
('shunting', 'Shunting Signal', 'Rangiersignal', 'Signal for shunting operations', 'Signal für Rangierfahrten', 4);

-- Platform types
CREATE TABLE enum_platform_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_platform_type IS 'Platform types (source: infrastructure3.xsd tPlatformType)';

INSERT INTO enum_platform_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('sidePlatform', 'Side Platform', 'Seitenbahnsteig', 'Platform alongside tracks', 'Bahnsteig seitlich der Gleise', 1),
('islandPlatform', 'Island Platform', 'Inselbahnsteig', 'Platform between tracks', 'Bahnsteig zwischen den Gleisen', 2),
('bayPlatform', 'Bay Platform', 'Kopfbahnsteig', 'Platform at end of tracks', 'Bahnsteig am Gleisende', 3);

-- Operation types
CREATE TABLE enum_operation_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_operation_type IS 'Operational point types (source: infrastructure3.xsd tOperationType)';

INSERT INTO enum_operation_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('station', 'Station', 'Bahnhof', 'Railway station', 'Bahnhof', 1),
('junction', 'Junction', 'Abzweigstelle', 'Railway junction', 'Bahnabzweigung', 2),
('stop', 'Stop', 'Haltepunkt', 'Simple stop without facilities', 'Einfacher Haltepunkt', 3),
('depot', 'Depot', 'Betriebswerk', 'Train depot or maintenance facility', 'Zugdepot oder Wartungsanlage', 4);

-- Level crossing types
CREATE TABLE enum_level_crossing_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_level_crossing_type IS 'Level crossing types (source: infrastructure3.xsd tLevelCrossingType)';

INSERT INTO enum_level_crossing_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('roadCrossing', 'Road Crossing', 'Straßenkreuzung', 'Road and railway level crossing', 'Straßen-Bahn-Kreuzung', 1),
('pedestrianCrossing', 'Pedestrian Crossing', 'Fußgängerübergang', 'Pedestrian level crossing', 'Fußgängerübergang', 2),
('farmCrossing', 'Farm Crossing', 'Wirtschaftsweg', 'Farm or private road crossing', 'Landwirtschaftlicher Übergang', 3);

-- Material types
CREATE TABLE enum_material_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_material_type IS 'Material types (source: infrastructure3.xsd tMaterialType)';

INSERT INTO enum_material_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('copper', 'Copper', 'Kupfer', 'Copper material', 'Kupfermaterial', 1),
('aluminum', 'Aluminum', 'Aluminium', 'Aluminum material', 'Aluminiummaterial', 2),
('steel', 'Steel', 'Stahl', 'Steel material', 'Stahlmaterial', 3),
('bronze', 'Bronze', 'Bronze', 'Bronze material', 'Bronzematerial', 4);

-- Energy supply systems
CREATE TABLE enum_energy_supply_system (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_energy_supply_system IS 'Energy supply systems (source: infrastructure3.xsd tEnergySupplySystem)';

INSERT INTO enum_energy_supply_system (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('dc1500V', 'DC 1500V', 'DC 1500V', '1500V DC power supply', '1500V Gleichstromversorgung', 1),
('dc3000V', 'DC 3000V', 'DC 3000V', '3000V DC power supply', '3000V Gleichstromversorgung', 2),
('ac15000V', 'AC 15000V 16.7Hz', 'AC 15000V 16,7Hz', '15000V AC 16.7Hz power supply', '15000V Wechselstrom 16,7Hz', 3),
('ac25000V', 'AC 25000V 50Hz', 'AC 25000V 50Hz', '25000V AC 50Hz power supply', '25000V Wechselstrom 50Hz', 4);

-- Protection systems
CREATE TABLE enum_protection_system (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_protection_system IS 'Protection systems (source: infrastructure3.xsd tProtectionSystem)';

INSERT INTO enum_protection_system (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('atz', 'ATZ', 'ATZ', 'Automatic train protection system', 'Automatisches Zugschutzsystem', 1),
('etcs', 'ETCS', 'ETCS', 'European Train Control System', 'Europäisches Zugsteuerungssystem', 2),
('pzb', 'PZB', 'PZB', 'Punktförmige Zugbeeinflussung', 'Punktförmige Zugbeeinflussung', 3),
('lzb', 'LZB', 'LZB', 'Linienzugbeeinflussung', 'Linienzugbeeinflussung', 4);

-- Additional enumeration tables for topology and network elements

-- Relationship types
CREATE TABLE enum_relationship_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_relationship_type IS 'Network relationship types (source: infrastructure3.xsd tRelationshipType)';

INSERT INTO enum_relationship_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('hierarchical', 'Hierarchical', 'Hierarchisch', 'Hierarchical relationship between networks', 'Hierarchische Beziehung zwischen Netzwerken', 1),
('connected', 'Connected', 'Verbunden', 'Connection relationship between networks', 'Verbindungsbeziehung zwischen Netzwerken', 2),
('adjacent', 'Adjacent', 'Angrenzend', 'Adjacent relationship between networks', 'Angrenzende Beziehung zwischen Netzwerken', 3);

-- Reference types
CREATE TABLE enum_reference_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_reference_type IS 'Element reference types (source: infrastructure3.xsd tReferenceType)';

INSERT INTO enum_reference_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('direct', 'Direct', 'Direkt', 'Direct reference to element', 'Direkter Verweis auf Element', 1),
('indirect', 'Indirect', 'Indirekt', 'Indirect reference to element', 'Indirekter Verweis auf Element', 2),
('logical', 'Logical', 'Logisch', 'Logical reference to element', 'Logischer Verweis auf Element', 3);

-- Connector types
CREATE TABLE enum_connector_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_connector_type IS 'Network connector types (source: infrastructure3.xsd tConnectorType)';

INSERT INTO enum_connector_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('physical', 'Physical', 'Physisch', 'Physical connection point', 'Physischer Verbindungspunkt', 1),
('logical', 'Logical', 'Logisch', 'Logical connection point', 'Logischer Verbindungspunkt', 2),
('virtual', 'Virtual', 'Virtuell', 'Virtual connection point', 'Virtueller Verbindungspunkt', 3);

-- Relation types
CREATE TABLE enum_relation_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_relation_type IS 'Network relation types (source: infrastructure3.xsd tRelationType)';

INSERT INTO enum_relation_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('succession', 'Succession', 'Nachfolge', 'Succession relation between elements', 'Nachfolgebeziehung zwischen Elementen', 1),
('aggregation', 'Aggregation', 'Aggregation', 'Aggregation relation between elements', 'Aggregationsbeziehung zwischen Elementen', 2),
('association', 'Association', 'Assoziation', 'Association relation between elements', 'Assoziationsbeziehung zwischen Elementen', 3);

-- Change types
CREATE TABLE enum_change_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_change_type IS 'Mileage change types (source: infrastructure3.xsd tChangeType)';

INSERT INTO enum_change_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('discontinuity', 'Discontinuity', 'Diskontinuität', 'Mileage discontinuity', 'Kilometrierungs-Diskontinuität', 1),
('jump', 'Jump', 'Sprung', 'Mileage jump', 'Kilometrierungssprung', 2),
('restart', 'Restart', 'Neustart', 'Mileage restart', 'Kilometrierungsneustart', 3);

-- Usage types
CREATE TABLE enum_usage_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_usage_type IS 'Travel path usage types (source: infrastructure3.xsd tUsageType)';

INSERT INTO enum_usage_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('mainline', 'Mainline', 'Hauptstrecke', 'Mainline railway usage', 'Hauptstrecken-Nutzung', 1),
('branchline', 'Branchline', 'Nebenstrecke', 'Branch line railway usage', 'Nebenstrecken-Nutzung', 2),
('industrial', 'Industrial', 'Industrie', 'Industrial railway usage', 'Industrielle Nutzung', 3),
('tourist', 'Tourist', 'Touristisch', 'Tourist railway usage', 'Touristische Nutzung', 4);

-- Curve types
CREATE TABLE enum_curve_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_curve_type IS 'Curve types (source: infrastructure3.xsd tCurveType)';

INSERT INTO enum_curve_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('straight', 'Straight', 'Gerade', 'Straight line', 'Gerade Strecke', 1),
('circular', 'Circular', 'Kreisbogen', 'Circular curve', 'Kreisbogen', 2),
('clothoid', 'Clothoid', 'Klothoide', 'Clothoid transition curve', 'Klothoidale Übergangskurve', 3),
('parabolic', 'Parabolic', 'Parabolisch', 'Parabolic curve', 'Parabolische Kurve', 4);

-- Area types
CREATE TABLE enum_area_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_area_type IS 'Generic area types (source: infrastructure3.xsd tAreaType)';

INSERT INTO enum_area_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('station', 'Station Area', 'Bahnhofsbereich', 'Railway station area', 'Bahnhofsbereich', 1),
('yard', 'Yard Area', 'Rangierbereich', 'Railway yard area', 'Rangierbereich', 2),
('depot', 'Depot Area', 'Depotbereich', 'Train depot area', 'Zugdepotbereich', 3),
('maintenance', 'Maintenance Area', 'Wartungsbereich', 'Maintenance facility area', 'Wartungsanlagenbereich', 4);

-- Additional enumeration tables for functional infrastructure

-- Bed types
CREATE TABLE enum_bed_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_bed_type IS 'Track bed types (source: infrastructure3.xsd tBedType)';

INSERT INTO enum_bed_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('ballasted', 'Ballasted', 'Geschottert', 'Ballasted track bed', 'Geschottertes Gleisbett', 1),
('slab', 'Slab', 'Feste Fahrbahn', 'Slab track bed', 'Feste Fahrbahn', 2),
('embedded', 'Embedded', 'Eingebettet', 'Embedded track bed', 'Eingebettetes Gleisbett', 3);

-- Branch types
CREATE TABLE enum_branch_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_branch_type IS 'Switch branch types (source: infrastructure3.xsd tBranchType)';

INSERT INTO enum_branch_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('main', 'Main Branch', 'Stammgleis', 'Main branch of switch', 'Stammgleis der Weiche', 1),
('side', 'Side Branch', 'Zweiggleis', 'Side branch of switch', 'Zweiggleis der Weiche', 2);

-- Course types
CREATE TABLE enum_course_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_course_type IS 'Switch course types (source: infrastructure3.xsd tCourseType)';

INSERT INTO enum_course_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('left', 'Left', 'Links', 'Left course', 'Linker Fahrweg', 1),
('right', 'Right', 'Rechts', 'Right course', 'Rechter Fahrweg', 2),
('straight', 'Straight', 'Geradeaus', 'Straight course', 'Gerader Fahrweg', 3);

-- Crossing types
CREATE TABLE enum_crossing_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_crossing_type IS 'Track crossing types (source: infrastructure3.xsd tCrossingType)';

INSERT INTO enum_crossing_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('simple', 'Simple Crossing', 'Einfache Kreuzung', 'Simple track crossing', 'Einfache Gleiskreuzung', 1),
('diamond', 'Diamond Crossing', 'Gleiskreuzung', 'Diamond track crossing', 'Gleiskreuzung in Rautenform', 2);

-- Construction types
CREATE TABLE enum_construction_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_construction_type IS 'Construction types (source: infrastructure3.xsd tConstructionType)';

INSERT INTO enum_construction_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('welded', 'Welded', 'Geschweißt', 'Welded construction', 'Geschweißte Konstruktion', 1),
('bolted', 'Bolted', 'Verschraubt', 'Bolted construction', 'Verschraubte Konstruktion', 2),
('cast', 'Cast', 'Gegossen', 'Cast construction', 'Gegossene Konstruktion', 3);

-- Detector types
CREATE TABLE enum_detector_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_detector_type IS 'Detector types (source: infrastructure3.xsd tDetectorType)';

INSERT INTO enum_detector_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('axleCounter', 'Axle Counter', 'Achszähler', 'Axle counting detector', 'Achszähler', 1),
('trackCircuit', 'Track Circuit', 'Gleisstromkreis', 'Track circuit detector', 'Gleisstromkreis', 2),
('hotBox', 'Hot Box Detector', 'Heißläuferdetektor', 'Hot box detector', 'Heißläufer-Detektor', 3);

-- Derailer types
CREATE TABLE enum_derailer_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_derailer_type IS 'Derailer types (source: infrastructure3.xsd tDerailerType)';

INSERT INTO enum_derailer_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('portable', 'Portable', 'Tragbar', 'Portable derailer', 'Tragbarer Entgleiser', 1),
('fixed', 'Fixed', 'Fest', 'Fixed derailer', 'Fester Entgleiser', 2),
('spring', 'Spring', 'Feder', 'Spring-loaded derailer', 'Federbelasteter Entgleiser', 3);

-- Line categories
CREATE TABLE enum_line_category (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_line_category IS 'Line categories (source: infrastructure3.xsd tLineCategory)';

INSERT INTO enum_line_category (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('mainLine', 'Main Line', 'Hauptstrecke', 'Main railway line', 'Hauptstrecke', 1),
('branchLine', 'Branch Line', 'Nebenstrecke', 'Branch railway line', 'Nebenstrecke', 2),
('industrial', 'Industrial', 'Anschlussbahn', 'Industrial siding', 'Anschlussbahn', 3);

-- Line types
CREATE TABLE enum_line_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_line_type IS 'Line types (source: infrastructure3.xsd tLineType)';

INSERT INTO enum_line_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('passenger', 'Passenger', 'Personenverkehr', 'Passenger line', 'Personenverkehrsstrecke', 1),
('freight', 'Freight', 'Güterverkehr', 'Freight line', 'Güterverkehrsstrecke', 2),
('mixed', 'Mixed', 'Gemischter Verkehr', 'Mixed traffic line', 'Gemischte Verkehrsstrecke', 3),
('highSpeed', 'High Speed', 'Hochgeschwindigkeit', 'High-speed line', 'Hochgeschwindigkeitsstrecke', 4);

-- Service types
CREATE TABLE enum_service_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    name_de VARCHAR(100),
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_service_type IS 'Service types (source: infrastructure3.xsd tServiceType)';

INSERT INTO enum_service_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('passenger', 'Passenger Service', 'Personenverkehr', 'Passenger service section', 'Personenverkehrsabschnitt', 1),
('freight', 'Freight Service', 'Güterverkehr', 'Freight service section', 'Güterverkehrsabschnitt', 2),
('maintenance', 'Maintenance', 'Wartung', 'Maintenance service section', 'Wartungsabschnitt', 3),
('emergency', 'Emergency', 'Notfall', 'Emergency service section', 'Notfallabschnitt', 4);

-- ============================================================================
-- INDEXES FOR NEW ENUMERATION TABLES
-- ============================================================================

CREATE INDEX idx_enum_track_type_code ON enum_track_type(code);
CREATE INDEX idx_enum_node_type_code ON enum_node_type(code);
CREATE INDEX idx_enum_switch_type_code ON enum_switch_type(code);
CREATE INDEX idx_enum_signal_type_code ON enum_signal_type(code);
CREATE INDEX idx_enum_platform_type_code ON enum_platform_type(code);
CREATE INDEX idx_enum_operation_type_code ON enum_operation_type(code);
CREATE INDEX idx_enum_level_crossing_type_code ON enum_level_crossing_type(code);
CREATE INDEX idx_enum_material_type_code ON enum_material_type(code);
CREATE INDEX idx_enum_energy_supply_system_code ON enum_energy_supply_system(code);
CREATE INDEX idx_enum_protection_system_code ON enum_protection_system(code);
CREATE INDEX idx_enum_relationship_type_code ON enum_relationship_type(code);
CREATE INDEX idx_enum_reference_type_code ON enum_reference_type(code);
CREATE INDEX idx_enum_connector_type_code ON enum_connector_type(code);
CREATE INDEX idx_enum_relation_type_code ON enum_relation_type(code);
CREATE INDEX idx_enum_change_type_code ON enum_change_type(code);
CREATE INDEX idx_enum_usage_type_code ON enum_usage_type(code);
CREATE INDEX idx_enum_curve_type_code ON enum_curve_type(code);
CREATE INDEX idx_enum_area_type_code ON enum_area_type(code);
CREATE INDEX idx_enum_bed_type_code ON enum_bed_type(code);
CREATE INDEX idx_enum_branch_type_code ON enum_branch_type(code);
CREATE INDEX idx_enum_course_type_code ON enum_course_type(code);
CREATE INDEX idx_enum_crossing_type_code ON enum_crossing_type(code);
CREATE INDEX idx_enum_construction_type_code ON enum_construction_type(code);
CREATE INDEX idx_enum_detector_type_code ON enum_detector_type(code);
CREATE INDEX idx_enum_derailer_type_code ON enum_derailer_type(code);
CREATE INDEX idx_enum_line_category_code ON enum_line_category(code);
CREATE INDEX idx_enum_line_type_code ON enum_line_type(code);
CREATE INDEX idx_enum_service_type_code ON enum_service_type(code);

-- ============================================================================
-- GERMAN TRANSLATIONS FOR EXISTING ENUMERATIONS
-- ============================================================================

-- Add German translations to existing enumeration tables
ALTER TABLE enum_common_state ADD COLUMN name_de VARCHAR(100);
ALTER TABLE enum_common_state ADD COLUMN description_de TEXT;

UPDATE enum_common_state SET
    name_de = CASE code
        WHEN 'closed' THEN 'Geschlossen'
        WHEN 'conceptual' THEN 'Konzeptionell'
        WHEN 'disabled' THEN 'Deaktiviert'
        WHEN 'dismantled' THEN 'Abgebaut'
        WHEN 'operational' THEN 'Betriebsbereit'
        WHEN 'planned' THEN 'Geplant'
        WHEN 'withdrawn' THEN 'Zurückgezogen'
    END,
    description_de = CASE code
        WHEN 'closed' THEN 'Das Element ist nicht mehr für den Betrieb verfügbar. Normalerweise ist eine Planungsphase vor der Wiedereröffnung erforderlich.'
        WHEN 'conceptual' THEN 'Der Bau oder die Inbetriebnahme des Elements ist mittel- oder langfristig geplant.'
        WHEN 'disabled' THEN 'Das Element ist derzeit nicht nutzbar, ausgeschaltet oder deaktiviert und kann daher nicht regelmäßig verwendet werden.'
        WHEN 'dismantled' THEN 'Das Element wurde abgebaut und steht nicht mehr zur Nutzung zur Verfügung.'
        WHEN 'operational' THEN 'Das Element ist betriebsbereit und kann regelmäßig verwendet werden.'
        WHEN 'planned' THEN 'Der Bau oder die Inbetriebnahme des Elements ist konkret und kurzfristig geplant.'
        WHEN 'withdrawn' THEN 'Die Planung für das Element wurde zurückgezogen, ohne es zu bauen.'
    END;

ALTER TABLE enum_electrification_interface_type ADD COLUMN name_de VARCHAR(100);
ALTER TABLE enum_electrification_interface_type ADD COLUMN description_de TEXT;

UPDATE enum_electrification_interface_type SET
    name_de = CASE code
        WHEN 'overhead' THEN 'Oberleitung'
        WHEN 'thirdRailBottom' THEN 'Stromschiene unten'
        WHEN 'thirdRailSide' THEN 'Stromschiene seitlich'
        WHEN 'thirdRailTop' THEN 'Stromschiene oben'
    END,
    description_de = CASE code
        WHEN 'overhead' THEN 'Oberleitungssystem'
        WHEN 'thirdRailBottom' THEN 'Stromschienenkontakt von unten'
        WHEN 'thirdRailSide' THEN 'Stromschienenkontakt von der Seite'
        WHEN 'thirdRailTop' THEN 'Stromschienenkontakt von oben'
    END;

ALTER TABLE enum_signal_mount_type ADD COLUMN name_de VARCHAR(100);
ALTER TABLE enum_signal_mount_type ADD COLUMN description_de TEXT;

UPDATE enum_signal_mount_type SET
    name_de = CASE code
        WHEN 'cantilever' THEN 'Ausleger'
        WHEN 'dwarf' THEN 'Zwergsignal'
        WHEN 'gantry' THEN 'Signalbrücke'
        WHEN 'mast' THEN 'Mast'
        WHEN 'post' THEN 'Pfosten'
        WHEN 'wall' THEN 'Wand'
    END,
    description_de = CASE code
        WHEN 'cantilever' THEN 'Signal am Ausleger montiert'
        WHEN 'dwarf' THEN 'Zwergsignal'
        WHEN 'gantry' THEN 'Signal an Signalbrücke montiert'
        WHEN 'mast' THEN 'Signal am Mast montiert'
        WHEN 'post' THEN 'Signal am Pfosten montiert'
        WHEN 'wall' THEN 'Signal an der Wand montiert'
    END;