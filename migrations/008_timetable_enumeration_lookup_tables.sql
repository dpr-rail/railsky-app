-- Enumeration Lookup Tables for RailML 3.3 Timetable Module
-- This migration creates lookup tables for all enumeration types found in the timetable3.xsd schema
-- Each table supports multilingual descriptions and extensibility

SET search_path TO railml_timetable, public;

-- ============================================================================
-- DIRECTION AND ORIENTATION ENUMERATIONS
-- ============================================================================

CREATE TABLE enum_affected_direction (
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

COMMENT ON TABLE enum_affected_direction IS 'Affected direction enumeration (source: timetable3.xsd AffectedDirection)';

INSERT INTO enum_affected_direction (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('both', 'Both', 'Beide', 'Both directions', 'Beide Richtungen', 1),
('mileageFalling', 'Mileage Falling', 'Kilometrierung fallend', 'Affected direction is with decreasing mileage', 'Betroffene Richtung mit fallender Kilometrierung', 2),
('mileageRising', 'Mileage Rising', 'Kilometrierung steigend', 'Affected direction is with increasing mileage', 'Betroffene Richtung mit steigender Kilometrierung', 3);

CREATE TABLE enum_direction (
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

COMMENT ON TABLE enum_direction IS 'Train direction enumeration (source: timetable3.xsd Direction)';

INSERT INTO enum_direction (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('forward', 'Forward', 'Vorwärts', 'The referencing train operates the sequence of stops defined for the transport service in normal order', 'Der referenzierte Zug bedient die für den Verkehrsdienst definierten Halte in normaler Reihenfolge', 1),
('backward', 'Backward', 'Rückwärts', 'The referencing train operates the sequence of stops defined for the transport service in reverse order', 'Der referenzierte Zug bedient die für den Verkehrsdienst definierten Halte in umgekehrter Reihenfolge', 2);

-- ============================================================================
-- CAPACITY AND RESTRICTION ENUMERATIONS
-- ============================================================================

CREATE TABLE enum_capacity_restriction_execution_state (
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

COMMENT ON TABLE enum_capacity_restriction_execution_state IS 'Capacity restriction execution state (source: timetable3.xsd CapacityRestrictionExecutionState)';

INSERT INTO enum_capacity_restriction_execution_state (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('notStarted', 'Not Started', 'Nicht begonnen', 'Planning for the temporary restriction has been completed, but all associated capacity reducing effects are in the future', 'Planung für die temporäre Beschränkung ist abgeschlossen, aber alle damit verbundenen kapazitätsreduzierenden Auswirkungen liegen in der Zukunft', 1),
('inProgress', 'In Progress', 'In Bearbeitung', 'The temporary restriction is in action', 'Die temporäre Beschränkung ist aktiv', 2),
('completed', 'Completed', 'Abgeschlossen', 'The temporary restriction has been completed, there are no more present or future capacity reductions due to this temporary restriction', 'Die temporäre Beschränkung wurde abgeschlossen, es gibt keine weiteren gegenwärtigen oder zukünftigen Kapazitätsreduzierungen aufgrund dieser temporären Beschränkung', 3);

CREATE TABLE enum_capacity_restriction_planning_state (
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

COMMENT ON TABLE enum_capacity_restriction_planning_state IS 'Capacity restriction planning state (source: timetable3.xsd CapacityRestrictionPlanningState)';

INSERT INTO enum_capacity_restriction_planning_state (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('draft', 'Draft', 'Entwurf', 'Early stage or disabled', 'Frühe Phase oder deaktiviert', 1),
('ready', 'Ready', 'Bereit', 'Planning complete, approval pending', 'Planung abgeschlossen, Genehmigung ausstehend', 2),
('published', 'Published', 'Veröffentlicht', 'Approved and published', 'Genehmigt und veröffentlicht', 3),
('cancelled', 'Cancelled', 'Storniert', 'The temporary restriction was cancelled. No works are conducted and it need not be considered in timetabling', 'Die temporäre Beschränkung wurde storniert. Es werden keine Arbeiten durchgeführt und sie muss bei der Fahrplangestaltung nicht berücksichtigt werden', 4);

CREATE TABLE enum_capacity_restriction_reason (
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

COMMENT ON TABLE enum_capacity_restriction_reason IS 'Capacity restriction reason (source: timetable3.xsd CapacityRestrictionReason)';

INSERT INTO enum_capacity_restriction_reason (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('electricityDisconnection', 'Electricity Disconnection', 'Stromunterbrechung', 'Indicates that the usual electric power supply has a reduced availability, or is completely unavailable', 'Zeigt an, dass die übliche Stromversorgung reduziert verfügbar oder vollständig nicht verfügbar ist', 1),
('infrastructureClosing', 'Infrastructure Closing', 'Infrastruktursperrung', 'Indicates a closing of infrastructure', 'Zeigt eine Sperrung der Infrastruktur an', 2),
('infrastructureLimitation', 'Infrastructure Limitation', 'Infrastrukturbeschränkung', 'Indicates a limitation of the infrastructure availability, such as a detected degradation of a track that leads to a speed restriction', 'Zeigt eine Beschränkung der Infrastrukturverfügbarkeit an, wie z.B. eine erkannte Verschlechterung eines Gleises, die zu einer Geschwindigkeitsbeschränkung führt', 3),
('reservation', 'Reservation', 'Reservierung', 'Infrastructure is reserved and thus is not available to its full capacity for other operation', 'Infrastruktur ist reserviert und daher nicht in vollem Umfang für andere Betriebe verfügbar', 4),
('servicing', 'Servicing', 'Wartung', 'Used to indicate works that are conducted at or near the track impacting the available capacity, e.g. pruning of trees. Actual track work is indicated by another value', 'Wird verwendet, um Arbeiten anzuzeigen, die am oder in der Nähe des Gleises durchgeführt werden und die verfügbare Kapazität beeinträchtigen, z.B. Baumschnitt. Tatsächliche Gleisarbeiten werden durch einen anderen Wert angezeigt', 5),
('trackWorks', 'Track Works', 'Gleisarbeiten', 'Indicated that track works are the cause for the capacity reduction', 'Zeigt an, dass Gleisarbeiten die Ursache für die Kapazitätsreduzierung sind', 6);

-- ============================================================================
-- CREW AND OPERATIONAL ENUMERATIONS
-- ============================================================================

CREATE TABLE enum_crew_type (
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

COMMENT ON TABLE enum_crew_type IS 'Crew type enumeration (source: timetable3.xsd CrewType)';

INSERT INTO enum_crew_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('engineer', 'Engineer', 'Triebfahrzeugführer', 'Driver of the train', 'Fahrer des Zuges', 1),
('conductor', 'Conductor', 'Zugbegleiter', 'Staff that is in contact with the passengers and for example sells and/or checks tickets', 'Personal, das mit den Fahrgästen in Kontakt steht und beispielsweise Fahrkarten verkauft und/oder kontrolliert', 2);

CREATE TABLE enum_cohesion_level (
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

COMMENT ON TABLE enum_cohesion_level IS 'Cohesion level enumeration (source: timetable3.xsd CohesionLevel)';

INSERT INTO enum_cohesion_level (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('fixed', 'Fixed', 'Fest', 'A fixed connection shall not be broken up in subsequent optimization runs', 'Eine feste Verbindung soll in nachfolgenden Optimierungsläufen nicht aufgebrochen werden', 1),
('preferred', 'Preferred', 'Bevorzugt', 'A preferred connection may be broken up by subsequent optimizations', 'Eine bevorzugte Verbindung kann durch nachfolgende Optimierungen aufgebrochen werden', 2);

-- ============================================================================
-- IDENTIFIER AND TRAIN ENUMERATIONS
-- ============================================================================

CREATE TABLE enum_identifier_type (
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

COMMENT ON TABLE enum_identifier_type IS 'Identifier type enumeration (source: timetable3.xsd IdentifierType)';

INSERT INTO enum_identifier_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('CommercialTrainNumber', 'Commercial Train Number', 'Kommerzielle Zugnummer', 'Used to identify a commercial train number. Often this number is communicated to the passengers or customers', 'Wird zur Identifikation einer kommerziellen Zugnummer verwendet. Oft wird diese Nummer den Fahrgästen oder Kunden mitgeteilt', 1),
('OperationalTrainNumber', 'Operational Train Number', 'Betriebliche Zugnummer', 'Operational Train Number. Usually the number used in the interlocking to track a train. This number is often not communicated to the passenger/customer but used internally', 'Betriebliche Zugnummer. Meist die Nummer, die im Stellwerk zur Verfolgung eines Zuges verwendet wird. Diese Nummer wird oft nicht dem Fahrgast/Kunden mitgeteilt, sondern intern verwendet', 2),
('TafTapTsiCaseReferenceId', 'TAF/TAP TSI Case Reference ID', 'TAF/TAP TSI Fallreferenz-ID', 'An identifier used in the context of the TAF/TAP TSI. The TSI refers to this as the CR Object Type', 'Ein Bezeichner, der im Kontext der TAF/TAP TSI verwendet wird. Die TSI bezeichnet dies als CR-Objekttyp', 3),
('TafTapTsiPathId', 'TAF/TAP TSI Path ID', 'TAF/TAP TSI Pfad-ID', 'An identifier used in the context of the TAF/TAP TSI. The TSI refers to this as the PA Object Type', 'Ein Bezeichner, der im Kontext der TAF/TAP TSI verwendet wird. Die TSI bezeichnet dies als PA-Objekttyp', 4);

CREATE TABLE enum_train_type (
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

COMMENT ON TABLE enum_train_type IS 'Train type enumeration (source: timetable3.xsd TrainType)';

INSERT INTO enum_train_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('freight', 'Freight', 'Güterverkehr', 'Freight train', 'Güterzug', 1),
('passenger', 'Passenger', 'Personenverkehr', 'Passenger train', 'Personenzug', 2),
('mixed', 'Mixed', 'Gemischt', 'Mixed train (passenger and freight)', 'Gemischter Zug (Personen- und Güterverkehr)', 3);

-- ============================================================================
-- ACTIVITY AND OPERATION ENUMERATIONS
-- ============================================================================

CREATE TABLE enum_train_activity_classification (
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

COMMENT ON TABLE enum_train_activity_classification IS 'Train activity classification (source: timetable3.xsd TrainActivityClassification)';

INSERT INTO enum_train_activity_classification (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('commercial', 'Commercial', 'Kommerziell', 'Commercial passenger activity', 'Kommerzielle Fahrgastaktivität', 1),
('operational', 'Operational', 'Betrieblich', 'Operational activity for train operation', 'Betriebliche Aktivität für Zugbetrieb', 2),
('stop', 'Stop', 'Halt', 'Train stops at this location', 'Zug hält an diesem Ort', 3),
('pass', 'Pass', 'Durchfahrt', 'Train passes this location without stopping', 'Zug fährt durch diesen Ort ohne zu halten', 4),
('reverse', 'Reverse', 'Wenden', 'Train reverses direction at this location', 'Zug wendet an diesem Ort', 5),
('load', 'Load', 'Beladen', 'Loading activity', 'Beladungsaktivität', 6),
('unload', 'Unload', 'Entladen', 'Unloading activity', 'Entladungsaktivität', 7),
('couple', 'Couple', 'Kuppeln', 'Coupling activity', 'Kupplungsaktivität', 8),
('uncouple', 'Uncouple', 'Entkuppeln', 'Uncoupling activity', 'Entkupplungsaktivität', 9),
('shunt', 'Shunt', 'Rangieren', 'Shunting activity', 'Rangieraktivität', 10);

-- ============================================================================
-- TIME AND SCHEDULE ENUMERATIONS
-- ============================================================================

CREATE TABLE enum_runtime_reserve_type (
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

COMMENT ON TABLE enum_runtime_reserve_type IS 'Runtime reserve type enumeration (source: timetable3.xsd RuntimeReserveType)';

INSERT INTO enum_runtime_reserve_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('additional', 'Additional', 'Zusätzlich', 'Additional time reserve', 'Zusätzliche Zeitreserve', 1),
('supplement', 'Supplement', 'Zuschlag', 'Supplement to runtime', 'Zuschlag zur Fahrzeit', 2),
('systemTime', 'System Time', 'Systemzeit', 'System-specific time reserve', 'Systemspezifische Zeitreserve', 3);

CREATE TABLE enum_times_scope (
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

COMMENT ON TABLE enum_times_scope IS 'Times scope enumeration (source: timetable3.xsd TimesScope)';

INSERT INTO enum_times_scope (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('public', 'Public', 'Öffentlich', 'Public timetable times', 'Öffentliche Fahrplanzeiten', 1),
('operational', 'Operational', 'Betrieblich', 'Operational timetable times', 'Betriebliche Fahrplanzeiten', 2),
('published', 'Published', 'Veröffentlicht', 'Published timetable times', 'Veröffentlichte Fahrplanzeiten', 3);

-- ============================================================================
-- PASSENGER AND COMMERCIAL ENUMERATIONS
-- ============================================================================

CREATE TABLE enum_passenger_text_info_type (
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

COMMENT ON TABLE enum_passenger_text_info_type IS 'Passenger text info type (source: timetable3.xsd PassengerTextInfoType)';

INSERT INTO enum_passenger_text_info_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('destination', 'Destination', 'Ziel', 'Destination information', 'Zielinformation', 1),
('via', 'Via', 'Über', 'Via information showing intermediate stops', 'Via-Information mit Zwischenstationen', 2),
('platform', 'Platform', 'Bahnsteig', 'Platform information', 'Bahnsteiginformation', 3),
('delay', 'Delay', 'Verspätung', 'Delay information', 'Verspätungsinformation', 4),
('cancellation', 'Cancellation', 'Ausfall', 'Cancellation information', 'Ausfallsinformation', 5);

-- ============================================================================
-- INTERRUPTION AND DEPENDENCY ENUMERATIONS
-- ============================================================================

CREATE TABLE enum_interruption_reason (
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

COMMENT ON TABLE enum_interruption_reason IS 'Interruption reason enumeration (source: timetable3.xsd InterruptionReason)';

INSERT INTO enum_interruption_reason (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('infrastructureFailure', 'Infrastructure Failure', 'Infrastrukturausfall', 'Infrastructure failure causing interruption', 'Infrastrukturausfall, der zu Unterbrechung führt', 1),
('vehicleFailure', 'Vehicle Failure', 'Fahrzeugausfall', 'Vehicle failure causing interruption', 'Fahrzeugausfall, der zu Unterbrechung führt', 2),
('weatherConditions', 'Weather Conditions', 'Wetterbedingungen', 'Weather conditions causing interruption', 'Wetterbedingungen, die zu Unterbrechung führen', 3),
('staffing', 'Staffing', 'Personal', 'Staff-related interruption', 'Personalbezogene Unterbrechung', 4),
('accident', 'Accident', 'Unfall', 'Accident causing interruption', 'Unfall, der zu Unterbrechung führt', 5),
('construction', 'Construction', 'Bauarbeiten', 'Construction work causing interruption', 'Bauarbeiten, die zu Unterbrechung führen', 6);

CREATE TABLE enum_trip_dependency_reason (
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

COMMENT ON TABLE enum_trip_dependency_reason IS 'Trip dependency reason (source: timetable3.xsd TripDependencyReason)';

INSERT INTO enum_trip_dependency_reason (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('connection', 'Connection', 'Anschluss', 'Connection dependency between trips', 'Anschlussabhängigkeit zwischen Fahrten', 1),
('crew', 'Crew', 'Personal', 'Crew dependency between trips', 'Personalabhängigkeit zwischen Fahrten', 2),
('vehicle', 'Vehicle', 'Fahrzeug', 'Vehicle dependency between trips', 'Fahrzeugabhängigkeit zwischen Fahrten', 3),
('infrastructure', 'Infrastructure', 'Infrastruktur', 'Infrastructure dependency between trips', 'Infrastrukturabhängigkeit zwischen Fahrten', 4);

-- ============================================================================
-- UTILITY ENUMERATIONS
-- ============================================================================

CREATE TABLE enum_on_off (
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

COMMENT ON TABLE enum_on_off IS 'On/Off enumeration (source: timetable3.xsd OnOff)';

INSERT INTO enum_on_off (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('on', 'On', 'Ein', 'On state', 'Ein-Zustand', 1),
('off', 'Off', 'Aus', 'Off state', 'Aus-Zustand', 2);

-- ============================================================================
-- TAF/TAP TSI ENUMERATIONS
-- ============================================================================

CREATE TABLE enum_taf_tap_tsi_object_type (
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

COMMENT ON TABLE enum_taf_tap_tsi_object_type IS 'TAF/TAP TSI object type (source: timetable3.xsd TafTapTsiObjectType)';

INSERT INTO enum_taf_tap_tsi_object_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('CR', 'Capacity Request', 'Kapazitätsanfrage', 'Capacity Request object type', 'Kapazitätsanfrage-Objekttyp', 1),
('PA', 'Path', 'Pfad', 'Path object type', 'Pfad-Objekttyp', 2),
('DR', 'Dossier Request', 'Dossier-Anfrage', 'Dossier Request object type', 'Dossier-Anfrage-Objekttyp', 3);

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Create indexes on all enum tables for performance
CREATE INDEX idx_enum_affected_direction_code ON enum_affected_direction(code);
CREATE INDEX idx_enum_direction_code ON enum_direction(code);
CREATE INDEX idx_enum_capacity_restriction_execution_state_code ON enum_capacity_restriction_execution_state(code);
CREATE INDEX idx_enum_capacity_restriction_planning_state_code ON enum_capacity_restriction_planning_state(code);
CREATE INDEX idx_enum_capacity_restriction_reason_code ON enum_capacity_restriction_reason(code);
CREATE INDEX idx_enum_crew_type_code ON enum_crew_type(code);
CREATE INDEX idx_enum_cohesion_level_code ON enum_cohesion_level(code);
CREATE INDEX idx_enum_identifier_type_code ON enum_identifier_type(code);
CREATE INDEX idx_enum_train_type_code ON enum_train_type(code);
CREATE INDEX idx_enum_train_activity_classification_code ON enum_train_activity_classification(code);
CREATE INDEX idx_enum_runtime_reserve_type_code ON enum_runtime_reserve_type(code);
CREATE INDEX idx_enum_times_scope_code ON enum_times_scope(code);
CREATE INDEX idx_enum_passenger_text_info_type_code ON enum_passenger_text_info_type(code);
CREATE INDEX idx_enum_interruption_reason_code ON enum_interruption_reason(code);
CREATE INDEX idx_enum_trip_dependency_reason_code ON enum_trip_dependency_reason(code);
CREATE INDEX idx_enum_on_off_code ON enum_on_off(code);
CREATE INDEX idx_enum_taf_tap_tsi_object_type_code ON enum_taf_tap_tsi_object_type(code);

-- Reset search path
SET search_path TO public;