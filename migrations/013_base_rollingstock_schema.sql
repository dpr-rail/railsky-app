-- PostgreSQL Schema for RailML 3.3 Rollingstock
-- Generated from RailML XSD schema: rollingstock3.xsd
--
-- This migration creates the base rollingstock schema with:
-- - Base entity tables with inheritance patterns
-- - Translation table structure for rollingstock
-- - Core administrative and validity structures
-- - Common reusable tables for rollingstock

-- Enable required extensions
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";

-- Create schema
CREATE SCHEMA IF NOT EXISTS railml_rollingstock;
SET search_path TO railml_rollingstock, railml_infrastructure, public;

-- ============================================================================
-- BASE ENTITY TABLES WITH INHERITANCE FOR ROLLINGSTOCK
-- ============================================================================

-- Base table for all RailML rollingstock elements with ID
CREATE TABLE rs_base_elements (
    id BIGSERIAL PRIMARY KEY,
    railml_id VARCHAR(255) NOT NULL UNIQUE,

    -- Administrative info
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    -- Common attributes
    additional_attributes JSONB,

    -- Discriminator for inheritance
    element_type VARCHAR(100) NOT NULL,

    CONSTRAINT chk_rs_railml_id_format CHECK (railml_id ~ '^[a-zA-Z][a-zA-Z0-9_-]*$')
);

COMMENT ON TABLE rs_base_elements IS 'Base table for all RailML rollingstock elements with ID (source: rollingstock3.xsd BasicEntityRS)';
COMMENT ON COLUMN rs_base_elements.railml_id IS 'Original RailML ID from the XML document';
COMMENT ON COLUMN rs_base_elements.element_type IS 'Discriminator column for inheritance hierarchy';
COMMENT ON COLUMN rs_base_elements.additional_attributes IS 'JSONB storage for rare optional attributes';

-- Base table for rollingstock elements with name support
CREATE TABLE rs_named_elements (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES rs_base_elements(id) ON DELETE CASCADE,

    UNIQUE(base_element_id)
);

COMMENT ON TABLE rs_named_elements IS 'Extension for rollingstock elements that support names (source: rollingstock3.xsd EntityRSwithIDandDesignator)';

-- ============================================================================
-- TRANSLATION AND MULTILINGUAL SUPPORT FOR ROLLINGSTOCK
-- ============================================================================

-- Translation table for rollingstock names
CREATE TABLE rs_element_names (
    id BIGSERIAL PRIMARY KEY,
    element_id BIGINT NOT NULL REFERENCES rs_named_elements(id) ON DELETE CASCADE,

    language_code VARCHAR(10) NOT NULL,
    name_value TEXT NOT NULL,
    description TEXT,

    -- Metadata
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(element_id, language_code, name_value)
);

COMMENT ON TABLE rs_element_names IS 'Multilingual names for rollingstock elements (source: generic3.xsd Name)';
COMMENT ON COLUMN rs_element_names.language_code IS 'ISO language code (e.g., en, de, fr)';

-- Translation table for rollingstock designators (external identifiers)
CREATE TABLE rs_element_designators (
    id BIGSERIAL PRIMARY KEY,
    element_id BIGINT NOT NULL REFERENCES rs_base_elements(id) ON DELETE CASCADE,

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

COMMENT ON TABLE rs_element_designators IS 'External identifiers for rollingstock elements (source: generic3.xsd Designator)';
COMMENT ON COLUMN rs_element_designators.register IS 'Name of register where designator can be found';
COMMENT ON COLUMN rs_element_designators.entry IS 'The designator value in the specified register';

-- ============================================================================
-- ADMINISTRATIVE STRUCTURES FOR VEHICLES
-- ============================================================================

-- Administrative data for vehicles
CREATE TABLE vehicle_administrative_data (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES rs_base_elements(id) ON DELETE CASCADE,

    -- Manufacturer data
    manufacturer_org_unit_ref BIGINT REFERENCES railml_infrastructure.organizational_units(id),
    manufacturer_class VARCHAR(255),

    -- Owner data
    owner_org_unit_ref BIGINT REFERENCES railml_infrastructure.organizational_units(id),
    owner_class VARCHAR(255),

    -- Operator data
    operator_org_unit_ref BIGINT REFERENCES railml_infrastructure.organizational_units(id),
    operator_class VARCHAR(255),

    -- Keeper data
    keeper_org_unit_ref BIGINT REFERENCES railml_infrastructure.organizational_units(id),
    keeper_class VARCHAR(255),

    -- Additional info as JSONB
    additional_info JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id)
);

COMMENT ON TABLE vehicle_administrative_data IS 'Administrative data for vehicles (source: rollingstock3.xsd AdministrativeData)';
COMMENT ON COLUMN vehicle_administrative_data.manufacturer_org_unit_ref IS 'Reference to manufacturer organizational unit';
COMMENT ON COLUMN vehicle_administrative_data.owner_org_unit_ref IS 'Reference to owner organizational unit';
COMMENT ON COLUMN vehicle_administrative_data.operator_org_unit_ref IS 'Reference to operator organizational unit';
COMMENT ON COLUMN vehicle_administrative_data.keeper_org_unit_ref IS 'Reference to keeper organizational unit';

-- Administrative designators for manufacturer
CREATE TABLE vehicle_manufacturer_designators (
    id BIGSERIAL PRIMARY KEY,
    admin_data_id BIGINT NOT NULL REFERENCES vehicle_administrative_data(id) ON DELETE CASCADE,

    register VARCHAR(255) NOT NULL,
    entry VARCHAR(255) NOT NULL,
    description TEXT,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(admin_data_id, register, entry)
);

COMMENT ON TABLE vehicle_manufacturer_designators IS 'Manufacturer designators for vehicles (source: rollingstock3.xsd VehicleManufacturerRS)';

-- Administrative designators for owner
CREATE TABLE vehicle_owner_designators (
    id BIGSERIAL PRIMARY KEY,
    admin_data_id BIGINT NOT NULL REFERENCES vehicle_administrative_data(id) ON DELETE CASCADE,

    register VARCHAR(255) NOT NULL,
    entry VARCHAR(255) NOT NULL,
    description TEXT,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(admin_data_id, register, entry)
);

COMMENT ON TABLE vehicle_owner_designators IS 'Owner designators for vehicles (source: rollingstock3.xsd VehicleOwnerRS)';

-- Administrative designators for operator
CREATE TABLE vehicle_operator_designators (
    id BIGSERIAL PRIMARY KEY,
    admin_data_id BIGINT NOT NULL REFERENCES vehicle_administrative_data(id) ON DELETE CASCADE,

    register VARCHAR(255) NOT NULL,
    entry VARCHAR(255) NOT NULL,
    description TEXT,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(admin_data_id, register, entry)
);

COMMENT ON TABLE vehicle_operator_designators IS 'Operator designators for vehicles (source: rollingstock3.xsd VehicleOperatorRS)';

-- Administrative designators for keeper
CREATE TABLE vehicle_keeper_designators (
    id BIGSERIAL PRIMARY KEY,
    admin_data_id BIGINT NOT NULL REFERENCES vehicle_administrative_data(id) ON DELETE CASCADE,

    register VARCHAR(255) NOT NULL,
    entry VARCHAR(255) NOT NULL,
    description TEXT,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(admin_data_id, register, entry)
);

COMMENT ON TABLE vehicle_keeper_designators IS 'Keeper designators for vehicles (source: rollingstock3.xsd VehicleKeeperRS)';

-- ============================================================================
-- REUSABLE COMMON STRUCTURES FOR ROLLINGSTOCK
-- ============================================================================

-- Track gauge support for vehicles
CREATE TABLE vehicle_track_gauges (
    id BIGSERIAL PRIMARY KEY,
    vehicle_id BIGINT NOT NULL REFERENCES rs_base_elements(id) ON DELETE CASCADE,

    gauge_value DECIMAL(10,6), -- Length in meters
    gauge_unit VARCHAR(10) DEFAULT 'm',

    -- Additional gauge info as JSONB
    additional_info JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_vehicle_track_gauges_vehicle_id (vehicle_id)
);

COMMENT ON TABLE vehicle_track_gauges IS 'Supported track gauges for vehicles (source: rollingstock3.xsd TrackGaugeRS)';
COMMENT ON COLUMN vehicle_track_gauges.gauge_value IS 'Track gauge value in meters';

-- Speed profile references for vehicles
CREATE TABLE vehicle_speed_profile_refs (
    id BIGSERIAL PRIMARY KEY,
    vehicle_id BIGINT NOT NULL REFERENCES rs_base_elements(id) ON DELETE CASCADE,

    speed_profile_ref BIGINT NOT NULL REFERENCES railml_infrastructure.speed_profiles(id),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(vehicle_id, speed_profile_ref),
    INDEX idx_vehicle_speed_refs_vehicle_id (vehicle_id)
);

COMMENT ON TABLE vehicle_speed_profile_refs IS 'Speed profile references for vehicles (source: rollingstock3.xsd SpeedProfileRef)';

-- ============================================================================
-- CURVE DATA STRUCTURES FOR PERFORMANCE CHARACTERISTICS
-- ============================================================================

-- Curves for various performance characteristics (brake effort, traction, etc.)
CREATE TABLE rs_curves (
    id BIGSERIAL PRIMARY KEY,
    railml_id VARCHAR(255) NOT NULL UNIQUE,

    -- Curve type (brakeEffort, decelerationTable, tractiveEffort, etc.)
    curve_type VARCHAR(100) NOT NULL,

    -- Curve parameters
    interpolation_method VARCHAR(50), -- linear, polynomial, etc.
    x_unit VARCHAR(20), -- speed unit (km/h, m/s)
    y_unit VARCHAR(20), -- force/deceleration unit (N, m/s², etc.)
    z_unit VARCHAR(20), -- optional third dimension unit

    -- Data can be stored as valueTable or segmentTable
    curve_data_type VARCHAR(20) NOT NULL, -- 'valueTable' or 'segmentTable'

    -- Curve data as JSONB for flexibility
    curve_data JSONB NOT NULL,

    -- Metadata
    description TEXT,
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    CONSTRAINT chk_rs_curve_data_type CHECK (curve_data_type IN ('valueTable', 'segmentTable'))
);

COMMENT ON TABLE rs_curves IS 'Performance curves for vehicles and formations (source: common3.xsd Curve)';
COMMENT ON COLUMN rs_curves.curve_type IS 'Type of curve (brakeEffort, tractiveEffort, decelerationTable, etc.)';
COMMENT ON COLUMN rs_curves.curve_data IS 'JSONB storage for curve data points or polynomial coefficients';

-- Index for curve lookups
CREATE INDEX idx_rs_curves_type ON rs_curves(curve_type);
CREATE INDEX idx_rs_curves_railml_id ON rs_curves(railml_id);

-- ============================================================================
-- INDEXES AND CONSTRAINTS
-- ============================================================================

-- Indexes for base elements
CREATE INDEX idx_rs_base_elements_railml_id ON rs_base_elements(railml_id);
CREATE INDEX idx_rs_base_elements_type ON rs_base_elements(element_type);
CREATE INDEX idx_rs_base_elements_created ON rs_base_elements(created_at);

-- Indexes for names and designators
CREATE INDEX idx_rs_element_names_element_id ON rs_element_names(element_id);
CREATE INDEX idx_rs_element_names_language ON rs_element_names(language_code);
CREATE INDEX idx_rs_element_designators_element_id ON rs_element_designators(element_id);
CREATE INDEX idx_rs_element_designators_register ON rs_element_designators(register);

-- Indexes for administrative data
CREATE INDEX idx_vehicle_admin_manufacturer ON vehicle_administrative_data(manufacturer_org_unit_ref);
CREATE INDEX idx_vehicle_admin_owner ON vehicle_administrative_data(owner_org_unit_ref);
CREATE INDEX idx_vehicle_admin_operator ON vehicle_administrative_data(operator_org_unit_ref);
CREATE INDEX idx_vehicle_admin_keeper ON vehicle_administrative_data(keeper_org_unit_ref);

-- ============================================================================
-- TRIGGER FUNCTIONS FOR AUTOMATIC TIMESTAMPS
-- ============================================================================

-- Trigger function to update timestamps
CREATE OR REPLACE FUNCTION update_rs_timestamp()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Apply triggers to main tables
CREATE TRIGGER trigger_rs_base_elements_updated_at
    BEFORE UPDATE ON rs_base_elements
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_vehicle_admin_data_updated_at
    BEFORE UPDATE ON vehicle_administrative_data
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_rs_curves_updated_at
    BEFORE UPDATE ON rs_curves
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

-- ============================================================================
-- GRANTS AND SECURITY
-- ============================================================================

-- Grant appropriate permissions (adjust as needed for your application)
GRANT USAGE ON SCHEMA railml_rollingstock TO railml_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA railml_rollingstock TO railml_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA railml_rollingstock TO railml_app;

-- Set default privileges for future tables
ALTER DEFAULT PRIVILEGES IN SCHEMA railml_rollingstock
    GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO railml_app;
ALTER DEFAULT PRIVILEGES IN SCHEMA railml_rollingstock
    GRANT USAGE, SELECT ON SEQUENCES TO railml_app;