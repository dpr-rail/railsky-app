-- Signal Dependencies and Logic Systems for RailML 3.3 Interlocking Module
-- This migration creates tables for signal dependencies, logic components, barriers, and advanced signal control
-- Source: interlocking3.xsd

SET search_path TO railml_interlocking, public;

-- ============================================================================
-- SIGNAL DEPENDENCIES AND RELATIONSHIPS
-- ============================================================================

-- Signal dependency types enumeration
CREATE TABLE enum_signal_dependency_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Dependency characteristics
    is_blocking BOOLEAN DEFAULT TRUE,
    priority_level INTEGER DEFAULT 5, -- 1=highest, 10=lowest

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_signal_dependency_type IS 'Signal dependency types (source: interlocking3.xsd)';

INSERT INTO enum_signal_dependency_type (code, name_en, name_de, description_en, description_de, is_blocking, priority_level, sort_order) VALUES
('approach', 'Approach Dependency', 'Annäherungsabhängigkeit', 'Signal depends on train approach detection.', 'Signal ist abhängig von der Zugannäherungserkennung.', TRUE, 2, 1),
('conditional', 'Conditional Dependency', 'Bedingte Abhängigkeit', 'Signal depends on specific conditions being met.', 'Signal ist abhängig von bestimmten erfüllten Bedingungen.', TRUE, 3, 2),
('time', 'Time Dependency', 'Zeitabhängigkeit', 'Signal depends on time-based conditions.', 'Signal ist abhängig von zeitbasierten Bedingungen.', FALSE, 4, 3),
('route', 'Route Dependency', 'Fahrstraßenabhängigkeit', 'Signal depends on route state and availability.', 'Signal ist abhängig vom Fahrstraßenzustand und der Verfügbarkeit.', TRUE, 1, 4),
('conflicting', 'Conflicting Signal', 'Konfliktsignal', 'Signal has conflicts with other signals.', 'Signal steht in Konflikt mit anderen Signalen.', TRUE, 1, 5),
('sequential', 'Sequential Dependency', 'Sequenzielle Abhängigkeit', 'Signal must follow a specific sequence with other signals.', 'Signal muss einer bestimmten Sequenz mit anderen Signalen folgen.', TRUE, 2, 6);

-- Signal dependencies table
CREATE TABLE signal_dependencies (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Source signal
    source_signal_id BIGINT NOT NULL REFERENCES signals_il(id),
    source_aspect VARCHAR(100), -- specific aspect that creates the dependency

    -- Target signal or condition
    depends_on_signal_id BIGINT REFERENCES signals_il(id),
    depends_on_aspect VARCHAR(100),
    depends_on_condition JSONB, -- complex condition if not just signal

    -- Dependency characteristics
    dependency_type_id INTEGER NOT NULL REFERENCES enum_signal_dependency_type(id),
    is_mandatory BOOLEAN DEFAULT TRUE,
    can_be_overridden BOOLEAN DEFAULT FALSE,
    override_requires_key BOOLEAN DEFAULT TRUE,

    -- Timing parameters
    minimum_delay INTERVAL,
    maximum_delay INTERVAL,
    timeout_period INTERVAL,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_signal_dependencies_source (source_signal_id),
    INDEX idx_signal_dependencies_target (depends_on_signal_id),
    INDEX idx_signal_dependencies_type (dependency_type_id),
    INDEX idx_signal_dependencies_mandatory (is_mandatory)
);

COMMENT ON TABLE signal_dependencies IS 'Signal dependencies and logical relationships (source: interlocking3.xsd SignalDependency)';

-- Aspect relations table
CREATE TABLE aspect_relations (
    id BIGSERIAL PRIMARY KEY,

    -- Related signals
    source_signal_id BIGINT NOT NULL REFERENCES signals_il(id),
    target_signal_id BIGINT NOT NULL REFERENCES signals_il(id),

    -- Aspect mapping
    source_aspect VARCHAR(100) NOT NULL,
    target_aspect VARCHAR(100) NOT NULL,

    -- Relation characteristics
    relation_type VARCHAR(100) NOT NULL, -- requires, excludes, enables, follows
    is_conditional BOOLEAN DEFAULT FALSE,
    conditions JSONB, -- additional conditions

    -- Timing
    activation_delay INTERVAL,
    deactivation_delay INTERVAL,

    -- Priority and enforcement
    priority_level INTEGER DEFAULT 5,
    can_be_bypassed BOOLEAN DEFAULT FALSE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(source_signal_id, target_signal_id, source_aspect, target_aspect),
    INDEX idx_aspect_relations_source (source_signal_id, source_aspect),
    INDEX idx_aspect_relations_target (target_signal_id, target_aspect),
    INDEX idx_aspect_relations_type (relation_type)
);

COMMENT ON TABLE aspect_relations IS 'Relations between signal aspects (source: interlocking3.xsd AspectRelation)';

-- ============================================================================
-- BARRIER AND TIMING SYSTEMS
-- ============================================================================

-- Barrier controllers table
CREATE TABLE barrier_controllers (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Controller identification
    controller_name VARCHAR(255),
    controller_type VARCHAR(100), -- automatic, manual, semi_automatic

    -- Related infrastructure
    controls_crossing_ref VARCHAR(255), -- reference to level crossing
    barrier_count INTEGER DEFAULT 2,

    -- Timing parameters
    closing_time_seconds INTEGER DEFAULT 30,
    opening_time_seconds INTEGER DEFAULT 15,
    safety_time_seconds INTEGER DEFAULT 5,

    -- Safety systems
    obstacle_detection BOOLEAN DEFAULT TRUE,
    emergency_override BOOLEAN DEFAULT TRUE,
    manual_operation_possible BOOLEAN DEFAULT TRUE,

    -- Status monitoring
    status_monitoring_enabled BOOLEAN DEFAULT TRUE,
    fault_reporting BOOLEAN DEFAULT TRUE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_barrier_controllers_name (controller_name),
    INDEX idx_barrier_controllers_type (controller_type)
);

COMMENT ON TABLE barrier_controllers IS 'Barrier controllers for level crossings (source: interlocking3.xsd BarrierController)';

-- Barrier deactivators table
CREATE TABLE barrier_deactivators (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Deactivator identification
    deactivator_name VARCHAR(255),
    deactivator_location VARCHAR(255),

    -- Related barrier controller
    barrier_controller_id BIGINT NOT NULL REFERENCES barrier_controllers(id),

    -- Deactivation parameters
    deactivation_distance_meters NUMERIC(6,1),
    deactivation_speed_threshold_kmh INTEGER DEFAULT 0,
    deactivation_delay INTERVAL,

    -- Safety conditions
    requires_train_complete_passage BOOLEAN DEFAULT TRUE,
    requires_crossing_clear BOOLEAN DEFAULT TRUE,
    emergency_deactivation_possible BOOLEAN DEFAULT TRUE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_barrier_deactivators_controller (barrier_controller_id),
    INDEX idx_barrier_deactivators_name (deactivator_name)
);

COMMENT ON TABLE barrier_deactivators IS 'Barrier deactivators for level crossing barriers (source: interlocking3.xsd BarrierDeactivator)';

-- Aspect related barrier delays table
CREATE TABLE aspect_related_barrier_delays (
    id BIGSERIAL PRIMARY KEY,

    -- Signal reference
    signal_il_id BIGINT NOT NULL REFERENCES signals_il(id),
    signal_aspect VARCHAR(100) NOT NULL,

    -- Barrier reference
    barrier_controller_id BIGINT NOT NULL REFERENCES barrier_controllers(id),

    -- Delay parameters
    activation_delay INTERVAL,
    deactivation_delay INTERVAL,
    safety_margin INTERVAL,

    -- Conditions
    weather_dependent BOOLEAN DEFAULT FALSE,
    speed_dependent BOOLEAN DEFAULT FALSE,
    conditions JSONB,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(signal_il_id, signal_aspect, barrier_controller_id),
    INDEX idx_aspect_barrier_delays_signal (signal_il_id),
    INDEX idx_aspect_barrier_delays_barrier (barrier_controller_id)
);

COMMENT ON TABLE aspect_related_barrier_delays IS 'Delays between signal aspects and barrier operations (source: interlocking3.xsd AspectRelatedBarrierDelay)';

-- ============================================================================
-- LOCKING AND TIMING SYSTEMS
-- ============================================================================

-- Activation conditions table
CREATE TABLE activation_conditions (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Condition identification
    condition_name VARCHAR(255),
    condition_type VARCHAR(100), -- route_set, signal_clear, train_present, etc.

    -- Logical expression
    condition_expression JSONB NOT NULL, -- complex logical condition

    -- Timing
    evaluation_interval INTERVAL DEFAULT '1 second',
    condition_timeout INTERVAL,

    -- Dependencies
    depends_on_entities JSONB, -- array of entity references
    required_states JSONB, -- required states for entities

    -- Actions
    actions_on_true JSONB, -- actions when condition becomes true
    actions_on_false JSONB, -- actions when condition becomes false

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_activation_conditions_name (condition_name),
    INDEX idx_activation_conditions_type (condition_type)
);

COMMENT ON TABLE activation_conditions IS 'Complex activation conditions for interlocking logic (source: interlocking3.xsd ActivationCondition)';

-- ============================================================================
-- GENERIC LOGIC COMPONENTS
-- ============================================================================

-- Generic aspects table (for flexible signal configurations)
CREATE TABLE generic_aspects (
    id BIGSERIAL PRIMARY KEY,

    -- Signal reference
    signal_il_id BIGINT NOT NULL REFERENCES signals_il(id),

    -- Aspect definition
    aspect_name VARCHAR(255) NOT NULL,
    aspect_category VARCHAR(100), -- proceed, caution, stop, special

    -- Speed and movement permissions
    permitted_speed_kmh INTEGER,
    movement_authority VARCHAR(100), -- proceed, stop, restricted_proceed
    expect_speed_kmh INTEGER, -- expected speed at next signal

    -- Visual representation
    lamp_configuration JSONB NOT NULL, -- complex lamp state configuration
    text_display VARCHAR(100), -- additional text display if applicable

    -- Operational characteristics
    clearing_distance_meters NUMERIC(6,1),
    brake_application_required BOOLEAN DEFAULT FALSE,
    acknowledgment_required BOOLEAN DEFAULT FALSE,

    -- Validity conditions
    valid_routes JSONB, -- routes where this aspect is valid
    weather_restrictions JSONB, -- weather-dependent restrictions
    time_restrictions JSONB, -- time-dependent restrictions

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(signal_il_id, aspect_name),
    INDEX idx_generic_aspects_signal (signal_il_id),
    INDEX idx_generic_aspects_category (aspect_category),
    INDEX idx_generic_aspects_speed (permitted_speed_kmh)
);

COMMENT ON TABLE generic_aspects IS 'Generic signal aspects with flexible configuration (source: interlocking3.xsd GenericAspect)';

-- ============================================================================
-- COMMUNICATION AND INTERFACE LOGIC
-- ============================================================================

-- Communication settings table
CREATE TABLE communication_settings (
    id BIGSERIAL PRIMARY KEY,

    -- Entity reference (signal box, controller, etc.)
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id),

    -- Communication protocol details
    protocol_name VARCHAR(100) NOT NULL,
    protocol_version VARCHAR(50),

    -- Connection parameters
    connection_type VARCHAR(100), -- ethernet, serial, wireless, fiber
    baud_rate INTEGER,
    data_bits INTEGER DEFAULT 8,
    stop_bits INTEGER DEFAULT 1,
    parity VARCHAR(10) DEFAULT 'none',

    -- Network settings
    ip_address VARCHAR(45), -- IPv4 or IPv6
    port_number INTEGER,
    subnet_mask VARCHAR(45),
    gateway_address VARCHAR(45),

    -- Security settings
    encryption_enabled BOOLEAN DEFAULT FALSE,
    encryption_method VARCHAR(100),
    authentication_required BOOLEAN DEFAULT FALSE,
    certificate_path VARCHAR(500),

    -- Reliability settings
    timeout_ms INTEGER DEFAULT 5000,
    retry_attempts INTEGER DEFAULT 3,
    heartbeat_interval_ms INTEGER DEFAULT 30000,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_communication_settings_entity (entity_il_id),
    INDEX idx_communication_settings_protocol (protocol_name),
    INDEX idx_communication_settings_type (connection_type)
);

COMMENT ON TABLE communication_settings IS 'Communication settings for interlocking entities (source: interlocking3.xsd CommunicationSettings)';

-- Grant appropriate permissions
GRANT SELECT ON ALL TABLES IN SCHEMA railml_interlocking TO PUBLIC;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA railml_interlocking TO PUBLIC;

-- ============================================================================
-- COMPLETION
-- ============================================================================

-- Migration completion log
INSERT INTO migration_log (migration_name, executed_at, description)
VALUES ('027_signal_dependencies_and_logic.sql', NOW(), 'Created signal dependencies, logic systems, barriers, activation conditions and communication settings');