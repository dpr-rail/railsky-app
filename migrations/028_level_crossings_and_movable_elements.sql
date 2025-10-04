-- Level Crossings and Movable Elements for RailML 3.3 Interlocking Module
-- This migration creates tables for level crossings, derailers, movable bridges, and related equipment
-- Source: interlocking3.xsd

SET search_path TO railml_interlocking, public;

-- ============================================================================
-- ENUMERATION TABLES FOR MOVABLE ELEMENTS
-- ============================================================================

-- Level crossing types enumeration
CREATE TABLE enum_level_crossing_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Safety classification
    safety_level INTEGER DEFAULT 3, -- 1=highest, 5=lowest
    requires_supervision BOOLEAN DEFAULT TRUE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_level_crossing_type IS 'Level crossing types and classifications (source: interlocking3.xsd)';

INSERT INTO enum_level_crossing_type (code, name_en, name_de, description_en, description_de, safety_level, requires_supervision, sort_order) VALUES
('automatic', 'Automatic Crossing', 'Automatischer Bahnübergang', 'Level crossing with automatic barrier and signal control.', 'Bahnübergang mit automatischer Schranken- und Signalsteuerung.', 2, TRUE, 1),
('manual', 'Manual Crossing', 'Handbedienter Bahnübergang', 'Level crossing operated manually by staff.', 'Handbedienter Bahnübergang durch Personal.', 3, TRUE, 2),
('passive', 'Passive Crossing', 'Passiver Bahnübergang', 'Level crossing without active protection systems.', 'Bahnübergang ohne aktive Schutzsysteme.', 5, FALSE, 3),
('supervised', 'Supervised Crossing', 'Überwachter Bahnübergang', 'Level crossing with continuous supervision and control.', 'Bahnübergang mit kontinuierlicher Überwachung und Kontrolle.', 1, TRUE, 4),
('user_worked', 'User-Worked Crossing', 'Nutzergesteuerter Bahnübergang', 'Level crossing operated by road users (e.g., farm crossings).', 'Vom Straßennutzer bedienter Bahnübergang (z.B. Wirtschaftswege).', 4, FALSE, 5);

-- Derailer types enumeration
CREATE TABLE enum_derailer_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Operational characteristics
    is_portable BOOLEAN DEFAULT FALSE,
    requires_key BOOLEAN DEFAULT TRUE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_derailer_type IS 'Derailer types and classifications (source: interlocking3.xsd)';

INSERT INTO enum_derailer_type (code, name_en, name_de, description_en, description_de, is_portable, requires_key, sort_order) VALUES
('fixed', 'Fixed Derailer', 'Festeingebauter Entgleiser', 'Permanently installed derailer for track protection.', 'Fest eingebauter Entgleiser zum Gleisschutz.', FALSE, TRUE, 1),
('portable', 'Portable Derailer', 'Tragbarer Entgleiser', 'Portable derailer that can be moved and positioned as needed.', 'Tragbarer Entgleiser, der nach Bedarf bewegt und positioniert werden kann.', TRUE, TRUE, 2),
('spring', 'Spring Derailer', 'Federentgleiser', 'Spring-loaded derailer that automatically returns to position.', 'Federbelasteter Entgleiser, der automatisch in Position zurückkehrt.', FALSE, FALSE, 3),
('manual', 'Manual Derailer', 'Handbedienter Entgleiser', 'Manually operated derailer requiring staff intervention.', 'Handbedienter Entgleiser, der Personaleingriff erfordert.', FALSE, TRUE, 4);

-- ============================================================================
-- LEVEL CROSSINGS
-- ============================================================================

-- Level crossings table (interlocking view)
CREATE TABLE level_crossings_il (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Level crossing identification
    crossing_name VARCHAR(255),
    crossing_code VARCHAR(100),
    crossing_number VARCHAR(50),

    -- Infrastructure reference
    refers_to_infrastructure_crossing VARCHAR(255), -- reference to infrastructure schema

    -- Classification and type
    crossing_type_id INTEGER REFERENCES enum_level_crossing_type(id),
    protection_level VARCHAR(100), -- none, lights, barriers, supervised
    warning_system VARCHAR(100), -- none, acoustic, visual, combined

    -- Geographic information
    road_name VARCHAR(255),
    road_type VARCHAR(100), -- public_road, private_road, footpath, cycleway
    milepost_km NUMERIC(8,3),
    elevation_difference_cm INTEGER, -- height difference between road and rail

    -- Operational parameters
    approach_distance_meters NUMERIC(6,1) DEFAULT 150,
    clearing_time_seconds INTEGER DEFAULT 30,
    warning_time_seconds INTEGER DEFAULT 25,
    minimum_closure_time_seconds INTEGER DEFAULT 45,

    -- Traffic and safety data
    average_daily_road_traffic INTEGER,
    average_daily_rail_traffic INTEGER,
    maximum_road_speed_kmh INTEGER DEFAULT 50,
    maximum_rail_speed_kmh INTEGER,

    -- Technical systems
    has_obstacle_detection BOOLEAN DEFAULT FALSE,
    has_cctv_surveillance BOOLEAN DEFAULT FALSE,
    has_emergency_communication BOOLEAN DEFAULT FALSE,
    has_train_detection BOOLEAN DEFAULT TRUE,

    -- Status and control
    is_operational BOOLEAN DEFAULT TRUE,
    can_be_remotely_controlled BOOLEAN DEFAULT FALSE,
    requires_manual_confirmation BOOLEAN DEFAULT FALSE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_level_crossings_il_name (crossing_name),
    INDEX idx_level_crossings_il_code (crossing_code),
    INDEX idx_level_crossings_il_type (crossing_type_id),
    INDEX idx_level_crossings_il_operational (is_operational),
    INDEX idx_level_crossings_il_milepost (milepost_km)
);

COMMENT ON TABLE level_crossings_il IS 'Level crossings from interlocking perspective (source: interlocking3.xsd LevelCrossingIL)';

-- Level crossing protection systems
CREATE TABLE level_crossing_protection_systems (
    id BIGSERIAL PRIMARY KEY,

    -- Level crossing reference
    level_crossing_il_id BIGINT NOT NULL REFERENCES level_crossings_il(id) ON DELETE CASCADE,

    -- Protection system details
    system_name VARCHAR(255),
    system_type VARCHAR(100), -- barriers, lights, bells, announcement
    manufacturer VARCHAR(255),
    model VARCHAR(255),

    -- System positioning
    position_description VARCHAR(255),
    covers_direction VARCHAR(50), -- both, approaching, departing
    number_of_units INTEGER DEFAULT 1,

    -- Control and monitoring
    controlled_by_signalbox BOOLEAN DEFAULT TRUE,
    has_local_control BOOLEAN DEFAULT FALSE,
    has_manual_override BOOLEAN DEFAULT TRUE,
    fault_monitoring BOOLEAN DEFAULT TRUE,

    -- Operational parameters
    activation_distance_meters NUMERIC(6,1),
    deactivation_distance_meters NUMERIC(6,1),
    operation_time_seconds INTEGER,

    -- Safety features
    fail_safe_behavior VARCHAR(100) DEFAULT 'closed', -- closed, open, alarm
    backup_power_available BOOLEAN DEFAULT TRUE,
    emergency_stop_capability BOOLEAN DEFAULT TRUE,

    -- Maintenance
    last_inspection_date DATE,
    next_inspection_date DATE,
    inspection_interval_months INTEGER DEFAULT 3,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_lc_protection_systems_crossing (level_crossing_il_id),
    INDEX idx_lc_protection_systems_type (system_type),
    INDEX idx_lc_protection_systems_manufacturer (manufacturer)
);

COMMENT ON TABLE level_crossing_protection_systems IS 'Protection systems for level crossings (source: interlocking3.xsd LevelCrossingProtection)';

-- ============================================================================
-- DERAILERS
-- ============================================================================

-- Derailers table (interlocking view)
CREATE TABLE derailers_il (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Derailer identification
    derailer_name VARCHAR(255),
    derailer_code VARCHAR(100),
    derailer_number VARCHAR(50),

    -- Infrastructure reference
    refers_to_infrastructure_derailer VARCHAR(255), -- reference to infrastructure schema

    -- Classification and type
    derailer_type_id INTEGER REFERENCES enum_derailer_type(id),
    installation_type VARCHAR(100), -- permanent, temporary, seasonal

    -- Position and orientation
    milepost_km NUMERIC(8,3),
    track_side VARCHAR(20), -- left, right, center
    protects_direction VARCHAR(50), -- both, specific_direction

    -- Physical characteristics
    maximum_protection_speed_kmh INTEGER DEFAULT 20,
    maximum_vehicle_weight_tons NUMERIC(6,1),
    rail_height_mm INTEGER DEFAULT 60, -- for correct rail interface

    -- Control and operation
    is_key_locked BOOLEAN DEFAULT TRUE,
    key_type VARCHAR(100),
    can_be_remotely_operated BOOLEAN DEFAULT FALSE,
    requires_manual_positioning BOOLEAN DEFAULT TRUE,

    -- Position states
    current_position VARCHAR(50) DEFAULT 'protecting', -- protecting, withdrawn, intermediate
    normal_position VARCHAR(50) DEFAULT 'protecting',
    reverse_position VARCHAR(50) DEFAULT 'withdrawn',

    -- Monitoring and indication
    has_position_indication BOOLEAN DEFAULT TRUE,
    has_lock_indication BOOLEAN DEFAULT TRUE,
    position_detection_method VARCHAR(100), -- mechanical, electrical, optical

    -- Safety and operational rules
    protection_purpose TEXT,
    operational_restrictions TEXT,
    safety_instructions TEXT,

    -- Status
    is_operational BOOLEAN DEFAULT TRUE,
    is_locked BOOLEAN DEFAULT TRUE,
    last_operation_timestamp TIMESTAMP WITH TIME ZONE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_derailers_il_name (derailer_name),
    INDEX idx_derailers_il_code (derailer_code),
    INDEX idx_derailers_il_type (derailer_type_id),
    INDEX idx_derailers_il_position (current_position),
    INDEX idx_derailers_il_operational (is_operational),
    INDEX idx_derailers_il_milepost (milepost_km)
);

COMMENT ON TABLE derailers_il IS 'Derailers from interlocking perspective (source: interlocking3.xsd DerailerIL)';

-- Derailer positions table
CREATE TABLE derailer_positions (
    id BIGSERIAL PRIMARY KEY,

    -- Route or entity reference
    entity_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,
    entity_type VARCHAR(100) NOT NULL, -- route, procedure, etc.

    -- Derailer reference
    derailer_il_id BIGINT NOT NULL REFERENCES derailers_il(id),

    -- Required position
    required_position VARCHAR(50) NOT NULL, -- protecting, withdrawn, specific
    position_priority INTEGER DEFAULT 5,

    -- Timing requirements
    position_set_before_route BOOLEAN DEFAULT TRUE,
    position_check_during_route BOOLEAN DEFAULT TRUE,
    automatic_position_change BOOLEAN DEFAULT FALSE,

    -- Conditions
    weather_dependent BOOLEAN DEFAULT FALSE,
    time_dependent BOOLEAN DEFAULT FALSE,
    traffic_dependent BOOLEAN DEFAULT FALSE,
    conditions JSONB,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_derailer_positions_entity (entity_id, entity_type),
    INDEX idx_derailer_positions_derailer (derailer_il_id),
    INDEX idx_derailer_positions_required (required_position)
);

COMMENT ON TABLE derailer_positions IS 'Required derailer positions for routes and procedures (source: interlocking3.xsd DerailerAndPosition)';

-- ============================================================================
-- MOVABLE BRIDGES AND STRUCTURES
-- ============================================================================

-- Movable bridges table
CREATE TABLE movable_bridges_il (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Bridge identification
    bridge_name VARCHAR(255),
    bridge_code VARCHAR(100),
    bridge_number VARCHAR(50),

    -- Infrastructure reference
    refers_to_infrastructure_bridge VARCHAR(255), -- reference to infrastructure schema

    -- Bridge type and characteristics
    bridge_type VARCHAR(100), -- swing, lift, bascule, retractable
    movement_mechanism VARCHAR(100), -- hydraulic, electric, manual
    span_length_meters NUMERIC(8,2),

    -- Position and control
    current_position VARCHAR(50) DEFAULT 'closed', -- closed, open, intermediate
    normal_position VARCHAR(50) DEFAULT 'closed',
    can_be_remotely_operated BOOLEAN DEFAULT TRUE,
    requires_manual_confirmation BOOLEAN DEFAULT TRUE,

    -- Timing parameters
    opening_time_seconds INTEGER,
    closing_time_seconds INTEGER,
    locking_time_seconds INTEGER DEFAULT 30,

    -- Safety systems
    has_traffic_barriers BOOLEAN DEFAULT TRUE,
    has_warning_lights BOOLEAN DEFAULT TRUE,
    has_position_monitoring BOOLEAN DEFAULT TRUE,
    has_obstacle_detection BOOLEAN DEFAULT TRUE,

    -- Marine traffic coordination
    marine_traffic_priority BOOLEAN DEFAULT FALSE,
    scheduled_openings JSONB, -- array of scheduled opening times
    emergency_opening_possible BOOLEAN DEFAULT TRUE,

    -- Operational restrictions
    maximum_train_speed_kmh INTEGER DEFAULT 30,
    maximum_wind_speed_for_operation_kmh INTEGER DEFAULT 60,
    operational_during_storms BOOLEAN DEFAULT FALSE,

    -- Status and monitoring
    is_operational BOOLEAN DEFAULT TRUE,
    is_locked BOOLEAN DEFAULT TRUE,
    last_operation_timestamp TIMESTAMP WITH TIME ZONE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_movable_bridges_il_name (bridge_name),
    INDEX idx_movable_bridges_il_type (bridge_type),
    INDEX idx_movable_bridges_il_position (current_position),
    INDEX idx_movable_bridges_il_operational (is_operational)
);

COMMENT ON TABLE movable_bridges_il IS 'Movable bridges from interlocking perspective (source: interlocking3.xsd MovableBridgeIL)';

-- ============================================================================
-- POSITION STATES AND MONITORING
-- ============================================================================

-- Asset position states table (for all movable elements)
CREATE TABLE asset_position_states (
    id BIGSERIAL PRIMARY KEY,

    -- Asset reference (polymorphic)
    asset_entity_id BIGINT NOT NULL REFERENCES entity_il_base(id),
    asset_type VARCHAR(100) NOT NULL, -- derailer_il, level_crossing_il, movable_bridge_il

    -- Position definition
    position_name VARCHAR(100) NOT NULL,
    position_description TEXT,
    is_normal_position BOOLEAN DEFAULT FALSE,
    is_reverse_position BOOLEAN DEFAULT FALSE,

    -- Position characteristics
    requires_key BOOLEAN DEFAULT FALSE,
    requires_confirmation BOOLEAN DEFAULT FALSE,
    allows_train_passage BOOLEAN DEFAULT TRUE,
    safety_level INTEGER DEFAULT 3,

    -- Timing
    time_to_reach_position INTERVAL,
    position_hold_time INTERVAL,

    -- Monitoring
    position_detection_method VARCHAR(100), -- mechanical, electrical, optical, magnetic
    has_indication BOOLEAN DEFAULT TRUE,
    indication_type VARCHAR(100), -- visual, audible, tactile

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(asset_entity_id, position_name),
    INDEX idx_asset_position_states_asset (asset_entity_id, asset_type),
    INDEX idx_asset_position_states_normal (is_normal_position),
    INDEX idx_asset_position_states_safety (safety_level)
);

COMMENT ON TABLE asset_position_states IS 'Position states for movable interlocking assets (source: interlocking3.xsd AssetAndState)';

-- Grant appropriate permissions
GRANT SELECT ON ALL TABLES IN SCHEMA railml_interlocking TO PUBLIC;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA railml_interlocking TO PUBLIC;

-- ============================================================================
-- COMPLETION
-- ============================================================================

-- Migration completion log
INSERT INTO migration_log (migration_name, executed_at, description)
VALUES ('028_level_crossings_and_movable_elements.sql', NOW(), 'Created level crossings, derailers, movable bridges and position monitoring systems');