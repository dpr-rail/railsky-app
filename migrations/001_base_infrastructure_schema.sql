-- PostgreSQL Schema for RailML 3.3 Infrastructure
-- Generated from RailML XSD schemas: infrastructure3.xsd, common3.xsd, generic3.xsd, rtm4railml3.xsd
--
-- This migration creates the base infrastructure schema with:
-- - Base entity tables with inheritance patterns
-- - Translation table structure
-- - Core administrative and validity structures
-- - Common reusable tables

-- Enable required extensions
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";

-- Create schema
CREATE SCHEMA IF NOT EXISTS railml_infrastructure;
SET search_path TO railml_infrastructure, public;

-- ============================================================================
-- BASE ENTITY TABLES WITH INHERITANCE
-- ============================================================================

-- Base table for all RailML elements with ID
CREATE TABLE base_elements (
    id BIGSERIAL PRIMARY KEY,
    railml_id VARCHAR(255) NOT NULL UNIQUE,

    -- Administrative info
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    -- Common attributes
    additional_attributes JSONB,

    -- Discriminator for inheritance
    element_type VARCHAR(100) NOT NULL,

    CONSTRAINT chk_railml_id_format CHECK (railml_id ~ '^[a-zA-Z][a-zA-Z0-9_-]*$')
);

COMMENT ON TABLE base_elements IS 'Base table for all RailML elements with ID (source: generic3.xsd tElementWithID)';
COMMENT ON COLUMN base_elements.railml_id IS 'Original RailML ID from the XML document';
COMMENT ON COLUMN base_elements.element_type IS 'Discriminator column for inheritance hierarchy';
COMMENT ON COLUMN base_elements.additional_attributes IS 'JSONB storage for rare optional attributes';

-- Base table for elements with name support
CREATE TABLE named_elements (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES base_elements(id) ON DELETE CASCADE,

    UNIQUE(base_element_id)
);

COMMENT ON TABLE named_elements IS 'Extension for elements that support names (source: generic3.xsd tElementWithIDandName)';

-- ============================================================================
-- TRANSLATION AND MULTILINGUAL SUPPORT
-- ============================================================================

-- Translation table for names
CREATE TABLE element_names (
    id BIGSERIAL PRIMARY KEY,
    element_id BIGINT NOT NULL REFERENCES named_elements(id) ON DELETE CASCADE,

    language_code VARCHAR(10) NOT NULL,
    name_value TEXT NOT NULL,
    description TEXT,

    -- Metadata
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(element_id, language_code, name_value)
);

COMMENT ON TABLE element_names IS 'Multilingual names for elements (source: generic3.xsd Name)';
COMMENT ON COLUMN element_names.language_code IS 'ISO language code (e.g., en, de, fr)';

-- Translation table for designators (external identifiers)
CREATE TABLE element_designators (
    id BIGSERIAL PRIMARY KEY,
    element_id BIGINT NOT NULL REFERENCES base_elements(id) ON DELETE CASCADE,

    register VARCHAR(255) NOT NULL,
    entry VARCHAR(255) NOT NULL,
    description TEXT,
    start_date DATE,
    end_date DATE,

    -- Validity period
    valid_from DATE,
    valid_to DATE,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(element_id, register, entry)
);

COMMENT ON TABLE element_designators IS 'External identifiers for elements (source: generic3.xsd Designator)';
COMMENT ON COLUMN element_designators.register IS 'Name of register where designator can be found';
COMMENT ON COLUMN element_designators.entry IS 'The designator value in the specified register';

-- Translation table for type designators
CREATE TABLE element_type_designators (
    id BIGSERIAL PRIMARY KEY,
    element_id BIGINT NOT NULL REFERENCES base_elements(id) ON DELETE CASCADE,

    rulebook VARCHAR(255) NOT NULL,
    entry VARCHAR(255) NOT NULL,
    description TEXT,
    start_date DATE,
    end_date DATE,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(element_id, rulebook, entry)
);

COMMENT ON TABLE element_type_designators IS 'Type identifiers for elements (source: generic3.xsd TypeDesignator)';
COMMENT ON COLUMN element_type_designators.rulebook IS 'Name of rulebook where type designator can be found';

-- ============================================================================
-- VALIDITY AND STATE MANAGEMENT
-- ============================================================================

-- Common validity periods (reusable structure)
CREATE TABLE validity_periods (
    id BIGSERIAL PRIMARY KEY,
    element_id BIGINT NOT NULL REFERENCES base_elements(id) ON DELETE CASCADE,

    valid_from DATE,
    valid_to DATE,

    -- Time-based validity
    start_time TIME,
    end_time TIME,

    -- Day pattern validity (bitMask support)
    weekday_pattern BIT(7), -- Monday=1, Sunday=7
    holiday_mode VARCHAR(50),

    -- Additional period metadata
    description TEXT,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE validity_periods IS 'Reusable validity periods for various elements';
COMMENT ON COLUMN validity_periods.weekday_pattern IS 'Bit pattern for weekdays (1=Monday, 7=Sunday)';
COMMENT ON COLUMN validity_periods.holiday_mode IS 'Holiday handling mode (see HolidayMode enumeration)';

-- Element states (with temporal validity)
CREATE TABLE element_states (
    id BIGSERIAL PRIMARY KEY,
    element_id BIGINT NOT NULL REFERENCES base_elements(id) ON DELETE CASCADE,

    state_value VARCHAR(50) NOT NULL,

    -- Temporal validity
    valid_from TIMESTAMP WITH TIME ZONE,
    valid_to TIMESTAMP WITH TIME ZONE,

    -- State metadata
    description TEXT,
    reason TEXT,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE element_states IS 'Element states with temporal validity (source: common3.xsd CommonState)';
COMMENT ON COLUMN element_states.state_value IS 'State value (operational, closed, planned, etc.)';

-- ============================================================================
-- RAILWAY TOPOLOGY MODEL (RTM) BASE TABLES
-- ============================================================================

-- Located net entities (base for all topology elements)
CREATE TABLE rtm_located_net_entities (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES base_elements(id) ON DELETE CASCADE,

    -- Spatial reference
    spatial_context TEXT,

    UNIQUE(base_element_id)
);

COMMENT ON TABLE rtm_located_net_entities IS 'Base for RailTopoModel located network entities (source: rtm4railml3.xsd)';

-- Infrastructure entities (extends RTM located net entities)
CREATE TABLE infrastructure_entities (
    id BIGSERIAL PRIMARY KEY,
    rtm_entity_id BIGINT NOT NULL REFERENCES rtm_located_net_entities(id) ON DELETE CASCADE,

    -- Common infrastructure properties
    description_level VARCHAR(20) CHECK (description_level IN ('Macro', 'Meso', 'Micro')),

    UNIQUE(rtm_entity_id)
);

COMMENT ON TABLE infrastructure_entities IS 'Base for infrastructure entities (source: infrastructure3.xsd EntityIS)';

-- Functional infrastructure entities
CREATE TABLE functional_infrastructure_entities (
    id BIGSERIAL PRIMARY KEY,
    infrastructure_entity_id BIGINT NOT NULL REFERENCES infrastructure_entities(id) ON DELETE CASCADE,

    UNIQUE(infrastructure_entity_id)
);

COMMENT ON TABLE functional_infrastructure_entities IS 'Base for functional infrastructure elements (source: infrastructure3.xsd FunctionalInfrastructureEntity)';

-- ============================================================================
-- NETWORK LOCATION AND POSITIONING
-- ============================================================================

-- GML locations (geometry-based positioning)
CREATE TABLE gml_locations (
    id BIGSERIAL PRIMARY KEY,
    entity_id BIGINT NOT NULL REFERENCES infrastructure_entities(id) ON DELETE CASCADE,

    -- Coordinate storage (not using PostGIS as per requirements)
    longitude DECIMAL(11, 8),
    latitude DECIMAL(11, 8),
    elevation DECIMAL(10, 3),

    -- Reference system
    coordinate_system VARCHAR(100),

    -- Additional geometry data as JSONB
    geometry_data JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE gml_locations IS 'GML-based location information (source: infrastructure3.xsd GmlLocation)';
COMMENT ON COLUMN gml_locations.longitude IS 'Longitude in decimal degrees';
COMMENT ON COLUMN gml_locations.latitude IS 'Latitude in decimal degrees';
COMMENT ON COLUMN gml_locations.elevation IS 'Elevation in meters';

-- Network locations (topology-based positioning)
CREATE TABLE network_locations (
    id BIGSERIAL PRIMARY KEY,
    entity_id BIGINT NOT NULL REFERENCES infrastructure_entities(id) ON DELETE CASCADE,

    -- Network reference
    net_element_ref VARCHAR(255),
    application_direction VARCHAR(20) CHECK (application_direction IN ('normal', 'reverse', 'both')),

    -- Positioning
    intrinsic_coord DECIMAL(10, 9) CHECK (intrinsic_coord >= 0 AND intrinsic_coord <= 1),

    -- Linear positioning
    pos DECIMAL(15, 3),
    lateral_side VARCHAR(20) CHECK (lateral_side IN ('left', 'right', 'both')),
    lateral_distance DECIMAL(10, 3),

    -- Positioning metadata
    positioning_system_ref VARCHAR(255),
    measure_units VARCHAR(20) CHECK (measure_units IN ('metres', 'miles')),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE network_locations IS 'Network-based location information (source: infrastructure3.xsd LocationNetwork)';
COMMENT ON COLUMN network_locations.intrinsic_coord IS 'Intrinsic coordinate (0.0 to 1.0)';
COMMENT ON COLUMN network_locations.pos IS 'Linear position value';

-- ============================================================================
-- COMMON TECHNICAL ATTRIBUTES
-- ============================================================================

-- Length measurements (reusable)
CREATE TABLE length_measurements (
    id BIGSERIAL PRIMARY KEY,
    element_id BIGINT NOT NULL REFERENCES base_elements(id) ON DELETE CASCADE,

    length_type VARCHAR(50),
    length_value DECIMAL(15, 3) NOT NULL,
    units VARCHAR(20) DEFAULT 'metres' CHECK (units IN ('metres', 'miles')),

    -- Context
    measurement_context TEXT,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE length_measurements IS 'Reusable length measurements with units';
COMMENT ON COLUMN length_measurements.length_value IS 'Length value in specified units';

-- Speed measurements (reusable)
CREATE TABLE speed_measurements (
    id BIGSERIAL PRIMARY KEY,
    element_id BIGINT NOT NULL REFERENCES base_elements(id) ON DELETE CASCADE,

    speed_type VARCHAR(50),
    speed_value DECIMAL(10, 3) NOT NULL,
    units VARCHAR(20) DEFAULT 'km/h' CHECK (units IN ('km/h', 'mph', 'm/s')),

    -- Context
    train_type VARCHAR(50),
    direction VARCHAR(20) CHECK (direction IN ('normal', 'reverse', 'both')),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE speed_measurements IS 'Reusable speed measurements with units';

-- Weight measurements (reusable)
CREATE TABLE weight_measurements (
    id BIGSERIAL PRIMARY KEY,
    element_id BIGINT NOT NULL REFERENCES base_elements(id) ON DELETE CASCADE,

    weight_type VARCHAR(50),
    weight_value DECIMAL(15, 3) NOT NULL,
    units VARCHAR(20) DEFAULT 'tonnes' CHECK (units IN ('tonnes', 'kg')),

    -- Context
    measurement_context TEXT,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE weight_measurements IS 'Reusable weight measurements with units';

-- ============================================================================
-- ADMINISTRATIVE AND AUDIT
-- ============================================================================

-- Administrative information
CREATE TABLE administrative_info (
    id BIGSERIAL PRIMARY KEY,
    element_id BIGINT NOT NULL REFERENCES base_elements(id) ON DELETE CASCADE,

    -- Creation info
    creator VARCHAR(255),
    creation_date TIMESTAMP WITH TIME ZONE,

    -- Modification info
    last_modifier VARCHAR(255),
    last_modification_date TIMESTAMP WITH TIME ZONE,

    -- Source and version info
    data_source VARCHAR(255),
    version VARCHAR(50),

    -- Authority info
    authority VARCHAR(255),

    UNIQUE(element_id)
);

COMMENT ON TABLE administrative_info IS 'Administrative metadata for elements';

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Primary lookup indexes
CREATE INDEX idx_base_elements_railml_id ON base_elements(railml_id);
CREATE INDEX idx_base_elements_type ON base_elements(element_type);

-- Translation indexes
CREATE INDEX idx_element_names_element_language ON element_names(element_id, language_code);
CREATE INDEX idx_element_designators_register ON element_designators(register);
CREATE INDEX idx_element_designators_element ON element_designators(element_id);

-- Location indexes
CREATE INDEX idx_gml_locations_coords ON gml_locations(longitude, latitude);
CREATE INDEX idx_network_locations_element ON network_locations(entity_id);
CREATE INDEX idx_network_locations_net_element ON network_locations(net_element_ref);

-- Temporal indexes
CREATE INDEX idx_validity_periods_element ON validity_periods(element_id);
CREATE INDEX idx_validity_periods_dates ON validity_periods(valid_from, valid_to);
CREATE INDEX idx_element_states_element ON element_states(element_id);
CREATE INDEX idx_element_states_temporal ON element_states(valid_from, valid_to);

-- Administrative indexes
CREATE INDEX idx_administrative_info_element ON administrative_info(element_id);
CREATE INDEX idx_administrative_info_creator ON administrative_info(creator);

-- ============================================================================
-- TRIGGERS FOR AUTOMATIC TIMESTAMP UPDATES
-- ============================================================================

-- Function to update timestamps
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ language 'plpgsql';

-- Apply triggers to relevant tables
CREATE TRIGGER update_base_elements_updated_at
    BEFORE UPDATE ON base_elements
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();