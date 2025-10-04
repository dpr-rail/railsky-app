-- Enumeration Lookup Tables for RailML 3.3 Rollingstock
-- This migration creates lookup tables for all enumeration types found in the rollingstock schema
-- Each table supports multilingual descriptions (English/German) and extensibility

SET search_path TO railml_rollingstock, railml_infrastructure, public;

-- ============================================================================
-- ROLLINGSTOCK SPECIFIC ENUMERATIONS
-- ============================================================================

-- Traction mode enumeration
CREATE TABLE enum_traction_mode (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100) NOT NULL,
    description_en TEXT,
    description_de TEXT,

    -- Extensibility
    is_extension BOOLEAN DEFAULT FALSE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_traction_mode IS 'Traction mode enumeration (source: rollingstock3.xsd tTractionModeList)';

INSERT INTO enum_traction_mode (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('battery', 'Battery', 'Batterie', 'uses energy exclusively from an on-board battery', 'nutzt Energie ausschließlich von einer bordeigenen Batterie', 1),
('diesel', 'Diesel', 'Diesel', 'internal combustion engine', 'Verbrennungsmotor', 2),
('electric', 'Electric', 'Elektrisch', 'electric traction system', 'elektrisches Antriebssystem', 3);

-- Vehicle orientation enumeration
CREATE TABLE enum_vehicle_orientation (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100) NOT NULL,
    description_en TEXT,
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_vehicle_orientation IS 'Vehicle orientation within formation (source: rollingstock3.xsd tVehicleOrientation)';

INSERT INTO enum_vehicle_orientation (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('normal', 'Normal', 'Normal', 'A-end of vehicle in front', 'A-Ende des Fahrzeugs vorne', 1),
('reverse', 'Reverse', 'Umgekehrt', 'B-end of vehicle is in the front', 'B-Ende des Fahrzeugs ist vorne', 2);

-- Vehicle category enumeration
CREATE TABLE enum_vehicle_category (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100) NOT NULL,
    description_en TEXT,
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_vehicle_category IS 'Vehicle category classification (source: rollingstock3.xsd VehicleCategory)';

INSERT INTO enum_vehicle_category (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('booster', 'Booster', 'Hilfslokomotive', 'locomotive without cab', 'Lokomotive ohne Führerstand', 1),
('cabCoach', 'Cab Coach', 'Steuerwagen', 'driving trailer', 'Steuerwagen', 2),
('freightWagon', 'Freight Wagon', 'Güterwagen', 'non-driven wagon used for transport of any goods', 'nicht angetriebener Wagen für den Transport von Gütern', 3),
('locomotive', 'Locomotive', 'Lokomotive', 'vehicle with traction engine, not for passenger use', 'Fahrzeug mit Antriebsmotor, nicht für Personenverkehr', 4),
('motorCoach', 'Motor Coach', 'Triebwagen', 'passenger coach with motors for traction', 'Personenwagen mit Antriebsmotoren', 5),
('passengerCoach', 'Passenger Coach', 'Personenwagen', 'non-driven coach for passenger use', 'nicht angetriebener Wagen für Personenverkehr', 6);

-- ============================================================================
-- BRAKE SYSTEM ENUMERATIONS
-- ============================================================================

-- Air brake application direction enumeration
CREATE TABLE enum_air_brake_application_direction (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100) NOT NULL,
    description_en TEXT,
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_air_brake_application_direction IS 'Air brake application directions (source: generic3.xsd tAirBrakeApplicationDirection)';

INSERT INTO enum_air_brake_application_direction (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('G', 'G - Freight', 'G - Güter', 'Freight brake position', 'Güterzug-Bremsstellung', 1),
('P', 'P - Passenger', 'P - Personen', 'Passenger brake position', 'Personenzug-Bremsstellung', 2),
('R', 'R - Rapid', 'R - Schnell', 'Rapid brake position', 'Schnellzug-Bremsstellung', 3);

-- Brake operation type enumeration
CREATE TABLE enum_brake_operation_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100) NOT NULL,
    description_en TEXT,
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_brake_operation_type IS 'Brake operation types (source: generic3.xsd tBrakeOperation)';

INSERT INTO enum_brake_operation_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('applied', 'Applied', 'Angelegt', 'Brake is applied/active', 'Bremse ist angelegt/aktiv', 1),
('emergency', 'Emergency', 'Notbremsung', 'Emergency brake application', 'Notbremsanwendung', 2),
('none', 'None', 'Keine', 'No brake application', 'Keine Bremsanwendung', 3),
('released', 'Released', 'Gelöst', 'Brake is released/inactive', 'Bremse ist gelöst/inaktiv', 4);

-- Brake type enumeration
CREATE TABLE enum_brake_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100) NOT NULL,
    description_en TEXT,
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_brake_type IS 'Brake system types (source: generic3.xsd tBrakeType)';

INSERT INTO enum_brake_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('airBrake', 'Air Brake', 'Druckluftbremse', 'Compressed air brake system', 'Druckluftbremssystem', 1),
('discBrake', 'Disc Brake', 'Scheibenbremse', 'Disc brake system', 'Scheibenbremssystem', 2),
('dynamicBrake', 'Dynamic Brake', 'Motorbremse', 'Dynamic/regenerative brake system', 'Dynamisches/rekuperatives Bremssystem', 3),
('eddyCurrentBrake', 'Eddy Current Brake', 'Wirbelstrombremse', 'Eddy current brake system', 'Wirbelstrombremssystem', 4),
('electromagneticBrake', 'Electromagnetic Brake', 'Elektromagnetische Bremse', 'Electromagnetic brake system', 'Elektromagnetisches Bremssystem', 5),
('handBrake', 'Hand Brake', 'Handbremse', 'Manual hand brake', 'Manuelle Handbremse', 6),
('magneticTrackBrake', 'Magnetic Track Brake', 'Magnetschienenbremse', 'Magnetic track brake system', 'Magnetschienenbremssystem', 7),
('parkingBrake', 'Parking Brake', 'Feststellbremse', 'Parking brake system', 'Feststellbremssystem', 8);

-- ============================================================================
-- AUXILIARY BRAKE ENUMERATIONS
-- ============================================================================

-- Auxiliary brake types enumeration
CREATE TABLE enum_auxiliary_brake_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100) NOT NULL,
    description_en TEXT,
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_auxiliary_brake_type IS 'Auxiliary brake types (source: generic3.xsd tAuxiliaryBrakesType)';

INSERT INTO enum_auxiliary_brake_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('additionalEddy', 'Additional Eddy Current', 'Zusätzliche Wirbelstrom', 'Additional eddy current brake', 'Zusätzliche Wirbelstrombremse', 1),
('additionalMagnetic', 'Additional Magnetic', 'Zusätzliche Magnetisch', 'Additional magnetic brake', 'Zusätzliche Magnetbremse', 2),
('dynamicBrake', 'Dynamic Brake', 'Motorbremse', 'Dynamic braking system', 'Motorbremssystem', 3),
('eddyCurrentBrake', 'Eddy Current Brake', 'Wirbelstrombremse', 'Eddy current auxiliary brake', 'Wirbelstrom-Hilfsbremse', 4),
('magneticTrackBrake', 'Magnetic Track Brake', 'Magnetschienenbremse', 'Magnetic track auxiliary brake', 'Magnetschienen-Hilfsbremse', 5),
('springBrake', 'Spring Brake', 'Federspeicherbremse', 'Spring-operated brake', 'Federbetätigte Bremse', 6);

-- ============================================================================
-- TILTING SYSTEM ENUMERATIONS
-- ============================================================================

-- Tilting actuation type enumeration
CREATE TABLE enum_tilting_actuation_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100) NOT NULL,
    description_en TEXT,
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_tilting_actuation_type IS 'Tilting actuation types (source: generic3.xsd tTiltingActuationType)';

INSERT INTO enum_tilting_actuation_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('active', 'Active', 'Aktiv', 'Active tilting system with sensors and actuators', 'Aktives Neigesystem mit Sensoren und Stellgliedern', 1),
('natural', 'Natural', 'Natürlich', 'Natural tilting based on physical forces', 'Natürliche Neigung basierend auf physischen Kräften', 2),
('passive', 'Passive', 'Passiv', 'Passive tilting system', 'Passives Neigesystem', 3);

-- ============================================================================
-- FACILITIES ENUMERATIONS
-- ============================================================================

-- Place category enumeration for passenger facilities
CREATE TABLE enum_place_category (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100) NOT NULL,
    description_en TEXT,
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_place_category IS 'Place categories for passenger facilities (source: generic3.xsd tPlaceCategory)';

INSERT INTO enum_place_category (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('bed', 'Bed', 'Bett', 'Sleeping berth or bed', 'Schlafplatz oder Bett', 1),
('couchette', 'Couchette', 'Liegewagen', 'Couchette sleeping place', 'Liegewagen-Schlafplatz', 2),
('seat', 'Seat', 'Sitzplatz', 'Regular passenger seat', 'Regulärer Sitzplatz', 3),
('standing', 'Standing', 'Stehplatz', 'Standing place', 'Stehplatz', 4),
('wheelchair', 'Wheelchair', 'Rollstuhl', 'Wheelchair accessible place', 'Rollstuhlgerechter Platz', 5);

-- Service type enumeration for passenger facilities
CREATE TABLE enum_service_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100) NOT NULL,
    description_en TEXT,
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_service_type IS 'Service types for passenger facilities (source: generic3.xsd tServiceType)';

INSERT INTO enum_service_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('airConditioning', 'Air Conditioning', 'Klimaanlage', 'Air conditioning system', 'Klimaanlage', 1),
('audioVisual', 'Audio-Visual', 'Audio-Visuell', 'Audio-visual entertainment system', 'Audio-visuelles Unterhaltungssystem', 2),
('baggageStorage', 'Baggage Storage', 'Gepäckaufbewahrung', 'Baggage storage facilities', 'Gepäckaufbewahrung', 3),
('businessClass', 'Business Class', 'Business-Klasse', 'Business class service', 'Business-Klasse-Service', 4),
('catering', 'Catering', 'Verpflegung', 'Food and beverage service', 'Verpflegungsservice', 5),
('disabledAccess', 'Disabled Access', 'Behindertengerecht', 'Facilities for disabled passengers', 'Einrichtungen für behinderte Passagiere', 6),
('firstClass', 'First Class', 'Erste Klasse', 'First class service', 'Erste-Klasse-Service', 7),
('internet', 'Internet', 'Internet', 'Internet connectivity', 'Internetverbindung', 8),
('powerOutlet', 'Power Outlet', 'Steckdose', 'Electrical power outlet', 'Elektrische Steckdose', 9),
('toilet', 'Toilet', 'Toilette', 'Toilet facilities', 'Toiletteneinrichtungen', 10);

-- ============================================================================
-- FREIGHT FACILITIES ENUMERATIONS
-- ============================================================================

-- Freight facility type enumeration
CREATE TABLE enum_freight_facility_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100) NOT NULL,
    description_en TEXT,
    description_de TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_freight_facility_type IS 'Freight facility types (source: generic3.xsd FreightFacilities)';

INSERT INTO enum_freight_facility_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('containerTransport', 'Container Transport', 'Containertransport', 'Container transport facility', 'Containertransporteinrichtung', 1),
('liquidTransport', 'Liquid Transport', 'Flüssigkeitstransport', 'Liquid transport facility', 'Flüssigkeitstransporteinrichtung', 2),
('refrigerated', 'Refrigerated', 'Gekühlt', 'Refrigerated transport facility', 'Gekühlte Transporteinrichtung', 3),
('tankTransport', 'Tank Transport', 'Tanktransport', 'Tank transport facility', 'Tanktransporteinrichtung', 4),
('vehicleTransport', 'Vehicle Transport', 'Fahrzeugtransport', 'Vehicle transport facility (car carrier)', 'Fahrzeugtransporteinrichtung (Autotransporter)', 5);

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Create indexes for all enumeration tables
CREATE INDEX idx_enum_traction_mode_code ON enum_traction_mode(code);
CREATE INDEX idx_enum_vehicle_orientation_code ON enum_vehicle_orientation(code);
CREATE INDEX idx_enum_vehicle_category_code ON enum_vehicle_category(code);
CREATE INDEX idx_enum_air_brake_application_direction_code ON enum_air_brake_application_direction(code);
CREATE INDEX idx_enum_brake_operation_type_code ON enum_brake_operation_type(code);
CREATE INDEX idx_enum_brake_type_code ON enum_brake_type(code);
CREATE INDEX idx_enum_auxiliary_brake_type_code ON enum_auxiliary_brake_type(code);
CREATE INDEX idx_enum_tilting_actuation_type_code ON enum_tilting_actuation_type(code);
CREATE INDEX idx_enum_place_category_code ON enum_place_category(code);
CREATE INDEX idx_enum_service_type_code ON enum_service_type(code);
CREATE INDEX idx_enum_freight_facility_type_code ON enum_freight_facility_type(code);

-- ============================================================================
-- TRANSLATION TABLE FOR ENUMERATION VALUES
-- ============================================================================

-- Translation table for enum values (for extensibility)
CREATE TABLE enum_translations (
    id BIGSERIAL PRIMARY KEY,

    -- Reference to enum table and value
    enum_table_name VARCHAR(100) NOT NULL,
    enum_id INTEGER NOT NULL,

    -- Language and translation
    language_code VARCHAR(10) NOT NULL,
    name_value VARCHAR(255) NOT NULL,
    description_value TEXT,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(enum_table_name, enum_id, language_code)
);

COMMENT ON TABLE enum_translations IS 'Additional translations for enumeration values';
COMMENT ON COLUMN enum_translations.enum_table_name IS 'Name of the enumeration table';
COMMENT ON COLUMN enum_translations.enum_id IS 'ID of the enumeration value';

CREATE INDEX idx_enum_translations_table_id ON enum_translations(enum_table_name, enum_id);
CREATE INDEX idx_enum_translations_language ON enum_translations(language_code);