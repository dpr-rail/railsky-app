-- Core Interlocking Entities for RailML 3.3 Interlocking Module
-- This migration creates tables for controllers, object controllers, and asset management
-- Source: interlocking3.xsd

SET search_path TO railml_interlocking, public;

-- ============================================================================
-- CONTROLLER ENTITIES
-- ============================================================================

-- Controllers table (workstations controlling interlockings)
CREATE TABLE controllers (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Controller identification
    controller_name VARCHAR(255),
    controller_code VARCHAR(100),

    -- Control center information
    control_center_name VARCHAR(255),
    control_center_location VARCHAR(255),

    -- Network and communication (inherits from ComputerNode)
    computer_node_id BIGINT REFERENCES computer_nodes(id),

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_controllers_name (controller_name),
    INDEX idx_controllers_computer_node (computer_node_id)
);

COMMENT ON TABLE controllers IS 'Controllers (workstations) controlling interlockings (source: interlocking3.xsd Controller)';

-- Object Controllers table (field computers controlling track assets)
CREATE TABLE object_controllers (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Object controller identification
    controller_name VARCHAR(255),
    controller_type VARCHAR(100),

    -- Technology details
    manufacturer VARCHAR(255),
    product_name VARCHAR(255),
    software_version VARCHAR(100),
    firmware_version VARCHAR(100),

    -- Network and communication (inherits from ComputerNode)
    computer_node_id BIGINT REFERENCES computer_nodes(id),

    -- Physical location
    installation_location VARCHAR(255),
    cabinet_number VARCHAR(100),

    -- Status and diagnostics
    operational_status VARCHAR(50) DEFAULT 'operational',
    last_maintenance_date DATE,
    next_maintenance_date DATE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_object_controllers_name (controller_name),
    INDEX idx_object_controllers_type (controller_type),
    INDEX idx_object_controllers_manufacturer (manufacturer),
    INDEX idx_object_controllers_computer_node (computer_node_id)
);

COMMENT ON TABLE object_controllers IS 'Object controllers (field computers) controlling track assets (source: interlocking3.xsd ObjectController)';

-- ============================================================================
-- ASSET CONTROL RELATIONSHIPS
-- ============================================================================

-- Track assets connected to interlocking
CREATE TABLE track_assets_connected_to_il (
    id BIGSERIAL PRIMARY KEY,

    -- Controller reference (signal box, object controller, etc.)
    controller_entity_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,
    controller_type VARCHAR(100) NOT NULL, -- signal_box, object_controller

    -- Track asset reference (from infrastructure schema)
    track_asset_railml_id VARCHAR(255) NOT NULL,
    track_asset_type VARCHAR(100), -- signal, switch, track_circuit, etc.

    -- Control level and capabilities
    level_of_control VARCHAR(50) DEFAULT 'full', -- full, partial, monitoring, none
    control_capabilities JSONB, -- detailed control capabilities

    -- Connection details
    connection_type VARCHAR(100), -- physical, data_network, mixed
    communication_protocol VARCHAR(100),
    data_point_reference VARCHAR(255),

    -- Status monitoring
    monitoring_enabled BOOLEAN DEFAULT TRUE,
    last_status_update TIMESTAMP WITH TIME ZONE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_track_assets_controller (controller_entity_id),
    INDEX idx_track_assets_asset (track_asset_railml_id),
    INDEX idx_track_assets_control_level (level_of_control)
);

COMMENT ON TABLE track_assets_connected_to_il IS 'Track assets controlled by interlocking entities (source: interlocking3.xsd TrackAssetConnectedToIL)';

-- System assets connected to interlocking
CREATE TABLE system_assets_connected_to_il (
    id BIGSERIAL PRIMARY KEY,

    -- Controller reference
    controller_entity_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,
    controller_type VARCHAR(100) NOT NULL,

    -- System asset reference
    system_asset_railml_id VARCHAR(255) NOT NULL,
    system_asset_type VARCHAR(100), -- power_supply, communication, heating, etc.

    -- Control level
    level_of_control VARCHAR(50) DEFAULT 'full',
    control_interface VARCHAR(100),

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_system_assets_controller (controller_entity_id),
    INDEX idx_system_assets_asset (system_asset_railml_id)
);

COMMENT ON TABLE system_assets_connected_to_il IS 'System assets controlled by interlocking entities (source: interlocking3.xsd SystemAssetConnectedToIL)';

-- ============================================================================
-- OPERATOR COMMANDS AND INDICATIONS
-- ============================================================================

-- Operator commands table
CREATE TABLE operator_commands (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Command identification
    command_code VARCHAR(100) NOT NULL,
    command_name VARCHAR(255),
    command_category VARCHAR(100), -- route, signal, switch, emergency, etc.

    -- Command attributes
    requires_confirmation BOOLEAN DEFAULT FALSE,
    requires_authentication BOOLEAN DEFAULT FALSE,
    safety_critical BOOLEAN DEFAULT FALSE,

    -- Execution parameters
    execution_timeout_seconds INTEGER,
    retry_attempts INTEGER DEFAULT 3,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id, command_code),
    INDEX idx_operator_commands_category (command_category),
    INDEX idx_operator_commands_safety (safety_critical)
);

COMMENT ON TABLE operator_commands IS 'Available operator commands for interlocking entities (source: interlocking3.xsd OperatorCommand)';

-- Command translations table
CREATE TABLE operator_command_translations (
    id BIGSERIAL PRIMARY KEY,
    operator_command_id BIGINT NOT NULL REFERENCES operator_commands(id) ON DELETE CASCADE,

    -- Language and translation
    language_code VARCHAR(10) NOT NULL, -- en, de, fr, etc.
    command_name VARCHAR(255),
    description TEXT,
    text_message TEXT,
    confirmation_prompt TEXT,

    -- Scope context
    scope_context VARCHAR(255),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(operator_command_id, language_code),
    INDEX idx_command_translations_language (language_code)
);

COMMENT ON TABLE operator_command_translations IS 'Multilingual translations for operator commands (source: interlocking3.xsd Name, textMessage)';

-- Operator indications table
CREATE TABLE operator_indications (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Indication identification
    indication_code VARCHAR(100) NOT NULL,
    indication_name VARCHAR(255),
    indication_type VARCHAR(100), -- status, alarm, warning, information

    -- Display attributes
    priority_level INTEGER DEFAULT 5, -- 1=highest, 10=lowest
    visual_indicator VARCHAR(100), -- color, blinking, etc.
    audio_signal BOOLEAN DEFAULT FALSE,

    -- Persistence
    acknowledgment_required BOOLEAN DEFAULT FALSE,
    auto_clear BOOLEAN DEFAULT TRUE,
    retention_time_minutes INTEGER,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id, indication_code),
    INDEX idx_operator_indications_type (indication_type),
    INDEX idx_operator_indications_priority (priority_level)
);

COMMENT ON TABLE operator_indications IS 'Available operator indications for interlocking entities (source: interlocking3.xsd OperatorIndication)';

-- Indication translations table
CREATE TABLE operator_indication_translations (
    id BIGSERIAL PRIMARY KEY,
    operator_indication_id BIGINT NOT NULL REFERENCES operator_indications(id) ON DELETE CASCADE,

    -- Language and translation
    language_code VARCHAR(10) NOT NULL,
    indication_name VARCHAR(255),
    description TEXT,
    message_text TEXT,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(operator_indication_id, language_code),
    INDEX idx_indication_translations_language (language_code)
);

COMMENT ON TABLE operator_indication_translations IS 'Multilingual translations for operator indications';

-- ============================================================================
-- CONFIGURATIONS AND KEYS
-- ============================================================================

-- Configuration table for interlocking settings
CREATE TABLE configurations (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Configuration identification
    config_name VARCHAR(255) NOT NULL,
    config_version VARCHAR(100),
    config_type VARCHAR(100), -- safety, operational, diagnostic, etc.

    -- Configuration data (stored as JSONB for flexibility)
    configuration_data JSONB NOT NULL,

    -- Validation and approval
    is_validated BOOLEAN DEFAULT FALSE,
    validated_by VARCHAR(255),
    validated_at TIMESTAMP WITH TIME ZONE,
    is_active BOOLEAN DEFAULT FALSE,

    -- Validity
    effective_from TIMESTAMP WITH TIME ZONE,
    effective_until TIMESTAMP WITH TIME ZONE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_configurations_entity (entity_il_id),
    INDEX idx_configurations_type (config_type),
    INDEX idx_configurations_active (is_active)
);

COMMENT ON TABLE configurations IS 'Configuration settings for interlocking entities (source: interlocking3.xsd Configuration)';

-- Keys table for physical and logical keys
CREATE TABLE keys (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Key identification
    key_code VARCHAR(100) NOT NULL,
    key_name VARCHAR(255),
    key_type VARCHAR(100), -- physical, logical, electronic

    -- Key attributes
    is_physical BOOLEAN DEFAULT TRUE,
    key_function VARCHAR(100), -- handThrownSwitch, emergencyRelease, etc.
    security_level_id INTEGER REFERENCES enum_security_level(id),

    -- Access control
    authorized_personnel TEXT[], -- array of authorized user IDs/roles
    requires_dual_authorization BOOLEAN DEFAULT FALSE,

    -- Physical attributes (for physical keys)
    lock_type VARCHAR(100),
    key_shape VARCHAR(100),
    mechanical_code VARCHAR(255),

    -- Electronic attributes (for electronic keys)
    encryption_method VARCHAR(100),
    digital_signature VARCHAR(500),
    expiry_date DATE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id, key_code),
    INDEX idx_keys_type (key_type),
    INDEX idx_keys_function (key_function),
    INDEX idx_keys_security_level (security_level_id)
);

COMMENT ON TABLE keys IS 'Physical and logical keys for interlocking systems (source: interlocking3.xsd Key)';

-- Grant appropriate permissions
GRANT SELECT ON ALL TABLES IN SCHEMA railml_interlocking TO PUBLIC;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA railml_interlocking TO PUBLIC;

-- ============================================================================
-- COMPLETION
-- ============================================================================

-- Migration completion log
INSERT INTO migration_log (migration_name, executed_at, description)
VALUES ('023_core_interlocking_entities.sql', NOW(), 'Created core interlocking entities: controllers, object controllers, asset connections, commands and configurations');