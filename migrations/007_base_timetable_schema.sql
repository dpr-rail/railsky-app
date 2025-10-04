-- PostgreSQL Schema for RailML 3.3 Timetable Module
-- Generated from RailML XSD schema: timetable3.xsd
--
-- This migration creates the base timetable schema with:
-- - Base timetable element tables with inheritance patterns
-- - Translation table structure for timetable elements
-- - Core administrative and validity structures for timetable
-- - Common reusable tables for timetable operations

-- Create timetable schema
CREATE SCHEMA IF NOT EXISTS railml_timetable;
SET search_path TO railml_timetable, railml_infrastructure, public;

-- ============================================================================
-- BASE TIMETABLE ELEMENT TABLES WITH INHERITANCE
-- ============================================================================

-- Base table for all timetable RailML elements with ID
CREATE TABLE timetable_base_elements (
    id BIGSERIAL PRIMARY KEY,
    railml_id VARCHAR(255) NOT NULL UNIQUE,

    -- Administrative info
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    -- Common attributes
    additional_attributes JSONB,

    -- Discriminator for inheritance
    element_type VARCHAR(100) NOT NULL,

    CONSTRAINT chk_timetable_railml_id_format CHECK (railml_id ~ '^[a-zA-Z][a-zA-Z0-9_-]*$')
);

COMMENT ON TABLE timetable_base_elements IS 'Base table for all timetable RailML elements with ID (source: timetable3.xsd tElementWithID)';
COMMENT ON COLUMN timetable_base_elements.railml_id IS 'Original RailML ID from the XML document';
COMMENT ON COLUMN timetable_base_elements.element_type IS 'Discriminator column for inheritance hierarchy';
COMMENT ON COLUMN timetable_base_elements.additional_attributes IS 'JSONB storage for rare optional attributes';

-- Base table for timetable elements with name support
CREATE TABLE timetable_named_elements (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,

    UNIQUE(base_element_id)
);

COMMENT ON TABLE timetable_named_elements IS 'Base table for timetable elements with name support (source: timetable3.xsd tElementWithIDandName)';

-- ============================================================================
-- TRANSLATION TABLES FOR TIMETABLE ELEMENTS
-- ============================================================================

-- Translations for timetable named elements
CREATE TABLE timetable_element_translations (
    id BIGSERIAL PRIMARY KEY,
    element_id BIGINT NOT NULL REFERENCES timetable_named_elements(id) ON DELETE CASCADE,
    language_code VARCHAR(5) NOT NULL DEFAULT 'en',

    name VARCHAR(255),
    description TEXT,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(element_id, language_code)
);

COMMENT ON TABLE timetable_element_translations IS 'Multilingual translations for timetable named elements';

-- ============================================================================
-- VALIDITY AND TIME PERIOD STRUCTURES
-- ============================================================================

-- Validity periods for timetable elements
CREATE TABLE timetable_validities (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,

    -- Validity attributes
    from_date DATE,
    to_date DATE,

    -- Operating days pattern (ISO 8601 style)
    operating_days_pattern VARCHAR(1000),

    -- Bitfield for days of week (1=Monday, 2=Tuesday, ..., 127=all days)
    days_of_week SMALLINT,

    -- Additional validity specifications
    additional_validity_info JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    CONSTRAINT chk_validity_date_order CHECK (from_date IS NULL OR to_date IS NULL OR from_date <= to_date),
    CONSTRAINT chk_days_of_week_range CHECK (days_of_week IS NULL OR (days_of_week >= 0 AND days_of_week <= 127))
);

COMMENT ON TABLE timetable_validities IS 'Validity periods for timetable elements (source: timetable3.xsd Validity)';
COMMENT ON COLUMN timetable_validities.operating_days_pattern IS 'ISO 8601 style recurring pattern for operating days';
COMMENT ON COLUMN timetable_validities.days_of_week IS 'Bitfield: 1=Mon, 2=Tue, 4=Wed, 8=Thu, 16=Fri, 32=Sat, 64=Sun';

-- ============================================================================
-- TIME AND TIMING STRUCTURES
-- ============================================================================

-- Generic time structure for timetable use
CREATE TABLE timetable_times (
    id BIGSERIAL PRIMARY KEY,
    parent_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    parent_element_type VARCHAR(100) NOT NULL,

    -- Time information
    time_value TIME,
    day_offset SMALLINT DEFAULT 0,
    time_scope VARCHAR(50), -- public, operational, etc.

    -- Timing attributes
    is_scheduled BOOLEAN DEFAULT TRUE,
    is_actual BOOLEAN DEFAULT FALSE,
    is_estimated BOOLEAN DEFAULT FALSE,

    -- Additional timing info
    additional_timing_info JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    CONSTRAINT chk_day_offset_range CHECK (day_offset >= -7 AND day_offset <= 7)
);

COMMENT ON TABLE timetable_times IS 'Generic time structure for timetable timing points (source: timetable3.xsd Time)';
COMMENT ON COLUMN timetable_times.parent_element_type IS 'Type of element this time belongs to (arrival, departure, etc.)';
COMMENT ON COLUMN timetable_times.day_offset IS 'Day offset from base operating day (-7 to +7)';
COMMENT ON COLUMN timetable_times.time_scope IS 'Scope of time information (public, operational, etc.)';

-- ============================================================================
-- RUNTIME AND PERFORMANCE STRUCTURES
-- ============================================================================

-- Runtime reserves and buffer times
CREATE TABLE timetable_runtime_reserves (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,

    -- Reserve type and value
    reserve_type VARCHAR(50) NOT NULL, -- time_based, distance_based, percentage
    reserve_value NUMERIC(10,2),
    reserve_unit VARCHAR(20), -- minutes, seconds, km, percentage

    -- Calculation rules
    calculation_rule_type VARCHAR(50), -- fixed, proportional, minimum
    calculation_parameters JSONB,

    -- Additional attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE timetable_runtime_reserves IS 'Runtime reserves and buffer times (source: timetable3.xsd RuntimeReserve)';
COMMENT ON COLUMN timetable_runtime_reserves.reserve_type IS 'Type of runtime reserve calculation';
COMMENT ON COLUMN timetable_runtime_reserves.calculation_parameters IS 'JSONB storage for complex calculation parameters';

-- ============================================================================
-- IDENTIFIER AND REFERENCE STRUCTURES
-- ============================================================================

-- Identifiers for timetable elements (train numbers, etc.)
CREATE TABLE timetable_identifiers (
    id BIGSERIAL PRIMARY KEY,
    parent_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,

    -- Identifier information
    identifier_type VARCHAR(100) NOT NULL, -- CommercialTrainNumber, OperationalTrainNumber, etc.
    identifier_value VARCHAR(255) NOT NULL,

    -- TAF/TAP TSI specific attributes
    taf_tap_company_code VARCHAR(10),
    taf_tap_object_type VARCHAR(50),

    -- Validity range for identifier
    valid_from DATE,
    valid_to DATE,

    -- Additional identifier attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    CONSTRAINT chk_identifier_validity CHECK (valid_from IS NULL OR valid_to IS NULL OR valid_from <= valid_to)
);

COMMENT ON TABLE timetable_identifiers IS 'Identifiers for timetable elements (source: timetable3.xsd Identifier)';
COMMENT ON COLUMN timetable_identifiers.identifier_type IS 'Type of identifier (Commercial, Operational, TAF/TAP, etc.)';
COMMENT ON COLUMN timetable_identifiers.taf_tap_company_code IS 'TAF/TAP TSI company code';

-- ============================================================================
-- LOCATION AND INFRASTRUCTURE REFERENCES
-- ============================================================================

-- Location references for timetable elements
CREATE TABLE timetable_location_references (
    id BIGSERIAL PRIMARY KEY,
    parent_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,

    -- Reference to infrastructure schema
    infrastructure_element_id BIGINT, -- References railml_infrastructure elements
    infrastructure_element_type VARCHAR(100), -- operational_point, track, platform_edge, etc.

    -- External reference information
    external_reference_id VARCHAR(255),
    external_reference_system VARCHAR(100),

    -- Position information
    mileage NUMERIC(12,3),
    coordinate_x NUMERIC(12,3),
    coordinate_y NUMERIC(12,3),
    coordinate_z NUMERIC(12,3),

    -- Additional location attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE timetable_location_references IS 'Location references for timetable elements (source: timetable3.xsd LocationRef)';
COMMENT ON COLUMN timetable_location_references.infrastructure_element_type IS 'Type of infrastructure element being referenced';
COMMENT ON COLUMN timetable_location_references.mileage IS 'Mileage position on track (if applicable)';

-- ============================================================================
-- ACTIVITY AND OPERATION STRUCTURES
-- ============================================================================

-- Base activities table for train operations
CREATE TABLE timetable_activities (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,

    -- Activity classification
    activity_type VARCHAR(100) NOT NULL, -- commercial, operational, technical
    activity_classification VARCHAR(100), -- stop, pass, reverse, load, etc.

    -- Activity specifics
    is_commercial BOOLEAN DEFAULT FALSE,
    is_operational BOOLEAN DEFAULT TRUE,
    is_technical BOOLEAN DEFAULT FALSE,

    -- Duration and timing
    minimum_stop_time INTERVAL,
    scheduled_duration INTERVAL,

    -- Activity details stored as JSONB for flexibility
    activity_details JSONB,

    -- Additional attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE timetable_activities IS 'Base activities for train operations (source: timetable3.xsd BaseActivity)';
COMMENT ON COLUMN timetable_activities.activity_classification IS 'Specific classification of the activity';
COMMENT ON COLUMN timetable_activities.activity_details IS 'JSONB storage for specific activity parameters';

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Base elements indexes
CREATE INDEX idx_timetable_base_elements_railml_id ON timetable_base_elements(railml_id);
CREATE INDEX idx_timetable_base_elements_type ON timetable_base_elements(element_type);
CREATE INDEX idx_timetable_base_elements_created ON timetable_base_elements(created_at);

-- Translation indexes
CREATE INDEX idx_timetable_translations_element ON timetable_element_translations(element_id);
CREATE INDEX idx_timetable_translations_language ON timetable_element_translations(language_code);

-- Validity indexes
CREATE INDEX idx_timetable_validities_element ON timetable_validities(base_element_id);
CREATE INDEX idx_timetable_validities_dates ON timetable_validities(from_date, to_date);

-- Time indexes
CREATE INDEX idx_timetable_times_parent ON timetable_times(parent_element_id, parent_element_type);
CREATE INDEX idx_timetable_times_value ON timetable_times(time_value, day_offset);

-- Location reference indexes
CREATE INDEX idx_timetable_locations_parent ON timetable_location_references(parent_element_id);
CREATE INDEX idx_timetable_locations_infra ON timetable_location_references(infrastructure_element_id, infrastructure_element_type);

-- Activity indexes
CREATE INDEX idx_timetable_activities_element ON timetable_activities(base_element_id);
CREATE INDEX idx_timetable_activities_type ON timetable_activities(activity_type, activity_classification);

-- ============================================================================
-- FUNCTIONS AND TRIGGERS
-- ============================================================================

-- Function to update timestamps
CREATE OR REPLACE FUNCTION update_timetable_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Triggers for automatic timestamp updates
CREATE TRIGGER tr_timetable_base_elements_updated
    BEFORE UPDATE ON timetable_base_elements
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_timetable_element_translations_updated
    BEFORE UPDATE ON timetable_element_translations
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_timetable_validities_updated
    BEFORE UPDATE ON timetable_validities
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_timetable_times_updated
    BEFORE UPDATE ON timetable_times
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_timetable_runtime_reserves_updated
    BEFORE UPDATE ON timetable_runtime_reserves
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_timetable_identifiers_updated
    BEFORE UPDATE ON timetable_identifiers
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_timetable_location_references_updated
    BEFORE UPDATE ON timetable_location_references
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_timetable_activities_updated
    BEFORE UPDATE ON timetable_activities
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

-- ============================================================================
-- DEFAULT TRANSLATIONS
-- ============================================================================

-- Initialize German translations for schema elements (to be extended by specific implementations)
INSERT INTO timetable_element_translations (element_id, language_code, name, description) VALUES
-- These will be populated by the specific timetable element creation scripts
(0, 'de', 'Timetable Base', 'Basis-Fahrplan-Schema'); -- Placeholder, will be replaced

-- Reset search path
SET search_path TO public;