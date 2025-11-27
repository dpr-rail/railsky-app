-- Signal Boxes and Control Systems for RailML 3.3 Interlocking Module
-- This migration creates tables for signal boxes, radio block centers, and control systems
-- Source: interlocking3.xsd

SET search_path TO railml_interlocking, public;

-- ============================================================================
-- SIGNAL BOX ENTITIES
-- ============================================================================

-- Signal boxes table (main interlocking systems)
CREATE TABLE signal_boxes (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Signal box identification
    signal_box_name VARCHAR(255),
    signal_box_code VARCHAR(100),
    signal_box_type VARCHAR(100), -- mechanical, relay, electronic, digital

    -- Technology and classification
    technology_type_id INTEGER REFERENCES enum_ixl_technology_type(id),
    safety_level_id INTEGER REFERENCES enum_security_level(id),

    -- Geographic and operational area
    service_area_description TEXT,
    geographic_location VARCHAR(255),
    operational_zone VARCHAR(255),

    -- Network and communication (inherits from ComputerNode)
    computer_node_id BIGINT REFERENCES computer_nodes(id),

    -- Operational parameters
    is_operational BOOLEAN DEFAULT TRUE,
    commissioning_date DATE,
    planned_decommissioning_date DATE,

    -- Maintenance information
    last_safety_inspection DATE,
    next_safety_inspection DATE,
    inspection_interval_months INTEGER DEFAULT 12,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_signal_boxes_name (signal_box_name),
    INDEX idx_signal_boxes_code (signal_box_code),
    INDEX idx_signal_boxes_type (signal_box_type),
    INDEX idx_signal_boxes_technology (technology_type_id),
    INDEX idx_signal_boxes_operational (is_operational),
    INDEX idx_signal_boxes_computer_node (computer_node_id)
);

COMMENT ON TABLE signal_boxes IS 'Signal boxes (interlocking systems) controlling track assets (source: interlocking3.xsd SignalBox)';

-- Signal box interfaces table (connections between signal boxes)
CREATE TABLE signal_box_interfaces (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Connected signal boxes
    signal_box_a_id BIGINT NOT NULL REFERENCES signal_boxes(id),
    signal_box_b_id BIGINT NOT NULL REFERENCES signal_boxes(id),

    -- Interface characteristics
    interface_location_type_id INTEGER REFERENCES enum_ixl_interface_location_type(id),
    is_on_command_side BOOLEAN,

    -- TVD section references
    last_own_tvd_section_ref VARCHAR(255),
    first_remote_tvd_section_ref VARCHAR(255),

    -- Communication interface
    has_interface_ref VARCHAR(255), -- reference to physical interface description
    communication_protocol VARCHAR(100),
    data_exchange_method VARCHAR(100), -- parallel, serial, network

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_signal_box_interfaces_box_a (signal_box_a_id),
    INDEX idx_signal_box_interfaces_box_b (signal_box_b_id),
    INDEX idx_signal_box_interfaces_location_type (interface_location_type_id),

    -- Ensure no self-referencing interfaces
    CHECK (signal_box_a_id != signal_box_b_id)
);

COMMENT ON TABLE signal_box_interfaces IS 'Interfaces between signal boxes (source: interlocking3.xsd InterlockingInterface)';

-- ============================================================================
-- RADIO BLOCK CENTERS (RBC)
-- ============================================================================

-- Radio block centers table
CREATE TABLE radio_block_centers (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- RBC identification
    rbc_name VARCHAR(255),
    rbc_id_number INTEGER, -- ETCS RBC ID
    rbc_version VARCHAR(100),

    -- ETCS compliance and functionality
    etcs_application_level VARCHAR(50), -- L1, L2, L3
    etcs_baseline_version VARCHAR(50), -- 2.3.0d, 3.6.0, etc.
    supports_radio_infill BOOLEAN DEFAULT FALSE,
    supports_linking BOOLEAN DEFAULT TRUE,

    -- Geographic coverage
    coverage_area_description TEXT,
    max_supervision_distance_km NUMERIC(8,3),

    -- Network and communication (inherits from ComputerNode)
    computer_node_id BIGINT REFERENCES computer_nodes(id),

    -- RBC borders and boundaries
    rbc_border_references JSONB, -- array of RBC border element references

    -- Operational parameters
    is_operational BOOLEAN DEFAULT TRUE,
    max_simultaneous_trains INTEGER DEFAULT 50,
    handover_timeout_seconds INTEGER DEFAULT 300,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    UNIQUE(rbc_id_number), -- ETCS RBC ID must be unique
    INDEX idx_rbc_name (rbc_name),
    INDEX idx_rbc_id_number (rbc_id_number),
    INDEX idx_rbc_etcs_level (etcs_application_level),
    INDEX idx_rbc_operational (is_operational),
    INDEX idx_rbc_computer_node (computer_node_id)
);

COMMENT ON TABLE radio_block_centers IS 'Radio Block Centers (RBC) for ETCS systems (source: interlocking3.xsd RadioBlockCentre)';

-- RBC to signal box connections
CREATE TABLE rbc_signal_box_connections (
    id BIGSERIAL PRIMARY KEY,

    -- Connected entities
    rbc_id BIGINT NOT NULL REFERENCES radio_block_centers(id) ON DELETE CASCADE,
    signal_box_id BIGINT NOT NULL REFERENCES signal_boxes(id) ON DELETE CASCADE,

    -- Connection characteristics
    connection_type VARCHAR(100), -- direct, via_interface, network
    communication_protocol VARCHAR(100),
    is_primary_connection BOOLEAN DEFAULT TRUE,

    -- Data exchange
    exchanges_route_data BOOLEAN DEFAULT TRUE,
    exchanges_track_status BOOLEAN DEFAULT TRUE,
    exchanges_train_positions BOOLEAN DEFAULT TRUE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(rbc_id, signal_box_id),
    INDEX idx_rbc_sb_connections_rbc (rbc_id),
    INDEX idx_rbc_sb_connections_sb (signal_box_id),
    INDEX idx_rbc_sb_connections_primary (is_primary_connection)
);

COMMENT ON TABLE rbc_signal_box_connections IS 'Connections between RBCs and signal boxes (source: interlocking3.xsd connectedSignalBox)';

-- ============================================================================
-- CONTROLLED ASSETS AND SUPERVISION
-- ============================================================================

-- Controlled assets (combination of track and system assets per signal box)
CREATE TABLE controlled_assets (
    id BIGSERIAL PRIMARY KEY,
    controller_entity_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Asset collections
    track_assets JSONB, -- array of controlled track asset references
    system_assets JSONB, -- array of controlled system asset references

    -- Control characteristics
    control_scope VARCHAR(100), -- full_area, partial_area, monitoring_only
    control_priority INTEGER DEFAULT 5, -- 1=highest, 10=lowest

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(controller_entity_id),
    INDEX idx_controlled_assets_controller (controller_entity_id),
    INDEX idx_controlled_assets_scope (control_scope)
);

COMMENT ON TABLE controlled_assets IS 'Assets controlled by signal boxes and controllers (source: interlocking3.xsd ControlledAssets)';

-- ============================================================================
-- SIGNAL PLANS AND ELEMENT GROUPS
-- ============================================================================

-- Signal plans table
CREATE TABLE signal_plans (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Signal plan identification
    plan_name VARCHAR(255),
    plan_version VARCHAR(100),
    plan_type VARCHAR(100), -- standard, emergency, maintenance, special

    -- Validity and application
    valid_from DATE,
    valid_until DATE,
    is_active BOOLEAN DEFAULT FALSE,

    -- Plan content (stored as JSONB for flexibility)
    signal_plan_data JSONB NOT NULL,

    -- Approval workflow
    is_approved BOOLEAN DEFAULT FALSE,
    approved_by VARCHAR(255),
    approved_at TIMESTAMP WITH TIME ZONE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_signal_plans_name (plan_name),
    INDEX idx_signal_plans_type (plan_type),
    INDEX idx_signal_plans_active (is_active),
    INDEX idx_signal_plans_validity (valid_from, valid_until)
);

COMMENT ON TABLE signal_plans IS 'Signal plans implemented by signal boxes (source: interlocking3.xsd SignalPlan)';

-- Element groups table
CREATE TABLE element_groups (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Group identification
    group_name VARCHAR(255),
    group_type VARCHAR(100), -- operational, maintenance, safety, emergency
    group_purpose TEXT,

    -- Group membership (stored as JSONB array)
    member_elements JSONB NOT NULL, -- array of element references

    -- Group behavior
    collective_operation BOOLEAN DEFAULT FALSE,
    operation_sequence INTEGER[], -- order of operations if sequential

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_element_groups_name (group_name),
    INDEX idx_element_groups_type (group_type),
    INDEX idx_element_groups_collective (collective_operation)
);

COMMENT ON TABLE element_groups IS 'Element groups configured for signal boxes (source: interlocking3.xsd ElementGroup)';

-- ============================================================================
-- INFRASTRUCTURE MANAGERS
-- ============================================================================

-- Infrastructure managers table (specific to interlocking)
CREATE TABLE infrastructure_managers (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Manager identification
    manager_name VARCHAR(255),
    manager_code VARCHAR(100),
    manager_type VARCHAR(100), -- national, regional, private, etc.

    -- Contact information
    contact_person VARCHAR(255),
    contact_email VARCHAR(255),
    contact_phone VARCHAR(100),
    office_address TEXT,

    -- Operational details
    responsible_area_description TEXT,
    operational_rules_reference VARCHAR(255),
    safety_management_system VARCHAR(255),

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_infrastructure_managers_name (manager_name),
    INDEX idx_infrastructure_managers_code (manager_code),
    INDEX idx_infrastructure_managers_type (manager_type)
);

COMMENT ON TABLE infrastructure_managers IS 'Infrastructure managers specific to interlocking (source: interlocking3.xsd SpecificInfrastructureManager)';

-- Grant appropriate permissions
GRANT SELECT ON ALL TABLES IN SCHEMA railml_interlocking TO PUBLIC;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA railml_interlocking TO PUBLIC;

-- ============================================================================
-- COMPLETION
-- ============================================================================

-- Migration completion log
INSERT INTO migration_log (migration_name, executed_at, description)
VALUES ('024_signal_boxes_and_control_systems.sql', NOW(), 'Created signal boxes, radio block centers, controlled assets, signal plans and infrastructure managers');