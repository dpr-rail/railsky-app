-- Base Interlocking Schema for RailML 3.3 Interlocking Module
-- This migration creates the base schema structure for the interlocking module
-- Source: interlocking3.xsd

-- Create the interlocking schema
CREATE SCHEMA IF NOT EXISTS railml_interlocking;

-- Set search path for this migration
SET search_path TO railml_interlocking, railml_infrastructure, public;

-- ============================================================================
-- SHARED BASE TABLES AND COMMON STRUCTURES
-- ============================================================================

-- Base administrative info table (shared with other modules)
CREATE TABLE administrative_info (
    id BIGSERIAL PRIMARY KEY,
    railml_id VARCHAR(255) NOT NULL,

    -- Administrative details
    created_by_organization VARCHAR(255),
    created_by_contact VARCHAR(255),
    created_timestamp TIMESTAMP WITH TIME ZONE,
    last_modified_by_organization VARCHAR(255),
    last_modified_by_contact VARCHAR(255),
    last_modified_timestamp TIMESTAMP WITH TIME ZONE,

    -- Version and state
    version VARCHAR(100),
    common_state_id INTEGER REFERENCES railml_infrastructure.enum_common_state(id),

    -- Additional attributes for rare/optional data
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(railml_id)
);

COMMENT ON TABLE administrative_info IS 'Administrative information shared across interlocking entities (source: interlocking3.xsd AdministrativeInfo)';

-- Base validity period table (shared with other modules)
CREATE TABLE validity_periods (
    id BIGSERIAL PRIMARY KEY,
    railml_id VARCHAR(255) NOT NULL,

    -- Temporal validity
    valid_from DATE,
    valid_until DATE,
    valid_from_time TIME,
    valid_until_time TIME,

    -- Operational calendar references
    operational_calendar_ref VARCHAR(255),

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(railml_id)
);

COMMENT ON TABLE validity_periods IS 'Validity periods for interlocking entities (source: interlocking3.xsd ValidityPeriod)';

-- Base entity table for interlocking entities (EntityIL)
CREATE TABLE entity_il_base (
    id BIGSERIAL PRIMARY KEY,
    railml_id VARCHAR(255) NOT NULL,

    -- Entity type for inheritance/polymorphism
    entity_type VARCHAR(100) NOT NULL, -- signal_box, route, controller, etc.

    -- Basic identification
    name VARCHAR(255),
    code VARCHAR(100),
    description TEXT,

    -- Administrative info reference
    administrative_info_id BIGINT REFERENCES administrative_info(id),

    -- References to infrastructure entities
    infrastructure_manager_ref VARCHAR(255),
    refers_to_place_ref VARCHAR(255),

    -- Additional attributes for varying entity-specific data
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(railml_id),

    -- Index for entity type queries
    INDEX idx_entity_il_base_type (entity_type),
    INDEX idx_entity_il_base_railml_id (railml_id)
);

COMMENT ON TABLE entity_il_base IS 'Base table for all interlocking entities (source: interlocking3.xsd EntityIL)';

-- Entity references table (for EntityILref relationships)
CREATE TABLE entity_il_references (
    id BIGSERIAL PRIMARY KEY,

    -- Source entity
    source_entity_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,
    source_entity_type VARCHAR(100) NOT NULL,

    -- Target entity
    target_railml_id VARCHAR(255) NOT NULL,
    target_entity_type VARCHAR(100),

    -- Relationship type/purpose
    relationship_type VARCHAR(100) NOT NULL, -- controls_route, has_interface, etc.

    -- Optional coded reference attributes
    code VARCHAR(100),
    entry_signal_ref VARCHAR(255),

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_entity_il_ref_source (source_entity_id),
    INDEX idx_entity_il_ref_target (target_railml_id),
    INDEX idx_entity_il_ref_type (relationship_type)
);

COMMENT ON TABLE entity_il_references IS 'Entity references and relationships (source: interlocking3.xsd EntityILref)';

-- Computer node base table (for systems with network capabilities)
CREATE TABLE computer_nodes (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Network configuration
    ipv4_address VARCHAR(15), -- IPv4 format validation in application
    ipv6_address VARCHAR(45), -- IPv6 format validation in application
    host_name VARCHAR(255),
    network_port INTEGER,

    -- System identification
    manufacturer VARCHAR(255),
    product_name VARCHAR(255),
    product_version VARCHAR(100),
    serial_number VARCHAR(255),

    -- Additional network attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id)
);

COMMENT ON TABLE computer_nodes IS 'Computer nodes with network capabilities (source: interlocking3.xsd ComputerNode)';

-- Position coordinates table (simple numeric coordinates)
CREATE TABLE position_coordinates (
    id BIGSERIAL PRIMARY KEY,

    -- Entity reference
    entity_id BIGINT NOT NULL,
    entity_type VARCHAR(100) NOT NULL, -- for polymorphic reference

    -- Coordinate system and position
    coordinate_system VARCHAR(100),
    x_coordinate NUMERIC(15,6),
    y_coordinate NUMERIC(15,6),
    z_coordinate NUMERIC(15,6),

    -- Geographic coordinates
    latitude NUMERIC(10,7),
    longitude NUMERIC(10,7),
    altitude NUMERIC(8,3),

    -- Additional position attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_position_entity (entity_id, entity_type),
    INDEX idx_position_coordinates (x_coordinate, y_coordinate)
);

COMMENT ON TABLE position_coordinates IS 'Position coordinates for interlocking entities (source: interlocking3.xsd PositionCoordinate)';

-- Switch and position references
CREATE TABLE switch_positions (
    id BIGSERIAL PRIMARY KEY,

    -- Entity reference (route, etc.)
    entity_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Switch reference
    switch_railml_id VARCHAR(255) NOT NULL,
    switch_type VARCHAR(50), -- facing, trailing, departure_track

    -- Position details
    position_value VARCHAR(100),
    position_code VARCHAR(50),

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_switch_pos_entity (entity_id),
    INDEX idx_switch_pos_switch (switch_railml_id)
);

COMMENT ON TABLE switch_positions IS 'Switch position references for routes (source: interlocking3.xsd SwitchAndPosition)';

-- ============================================================================
-- MAIN INTERLOCKING CONTAINER
-- ============================================================================

-- Main interlocking container table
CREATE TABLE interlockings (
    id BIGSERIAL PRIMARY KEY,
    railml_id VARCHAR(255) NOT NULL,

    -- Basic identification
    name VARCHAR(255),
    description TEXT,

    -- Administrative info
    administrative_info_id BIGINT REFERENCES administrative_info(id),

    -- Metadata
    schema_version VARCHAR(50) DEFAULT '3.3',
    created_by VARCHAR(255),
    created_timestamp TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(railml_id)
);

COMMENT ON TABLE interlockings IS 'Main interlocking container (source: interlocking3.xsd Interlocking)';

-- Grant appropriate permissions
GRANT USAGE ON SCHEMA railml_interlocking TO PUBLIC;
GRANT SELECT ON ALL TABLES IN SCHEMA railml_interlocking TO PUBLIC;

-- Grant sequence usage for applications
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA railml_interlocking TO PUBLIC;

-- ============================================================================
-- COMPLETION
-- ============================================================================

-- Migration completion log
INSERT INTO migration_log (migration_name, executed_at, description)
VALUES ('021_base_interlocking_schema.sql', NOW(), 'Created base interlocking schema structure with shared tables and entity base');