-- Train Detection and Equipment for RailML 3.3 Interlocking Module
-- This migration creates tables for signals, detectors, TVD sections, and related equipment
-- Source: interlocking3.xsd

SET search_path TO railml_interlocking, public;

-- ============================================================================
-- LOGICAL DEVICE BASE TABLE
-- ============================================================================

-- Logical devices base table (for detectors and other devices)
CREATE TABLE logical_devices (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Device identification
    device_name VARCHAR(255),
    device_type VARCHAR(100), -- detector, sensor, counter, etc.
    device_model VARCHAR(255),

    -- Physical installation
    installation_location VARCHAR(255),
    installation_date DATE,
    manufacturer VARCHAR(255),
    serial_number VARCHAR(255),

    -- Operational parameters
    is_operational BOOLEAN DEFAULT TRUE,
    is_safety_relevant BOOLEAN DEFAULT TRUE,
    fault_safe_behavior VARCHAR(100), -- fail_to_safe, fail_to_occupied, fail_to_clear

    -- Maintenance
    last_maintenance_date DATE,
    next_maintenance_date DATE,
    maintenance_interval_months INTEGER DEFAULT 6,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_logical_devices_name (device_name),
    INDEX idx_logical_devices_type (device_type),
    INDEX idx_logical_devices_operational (is_operational),
    INDEX idx_logical_devices_safety (is_safety_relevant)
);

COMMENT ON TABLE logical_devices IS 'Base table for logical devices in interlocking (source: interlocking3.xsd LogicalDevice)';

-- ============================================================================
-- TRAIN DETECTION SYSTEMS
-- ============================================================================

-- Generic detectors table
CREATE TABLE generic_detectors (
    id BIGSERIAL PRIMARY KEY,
    logical_device_id BIGINT NOT NULL REFERENCES logical_devices(id) ON DELETE CASCADE,

    -- Detector type reference
    detector_type_id INTEGER REFERENCES enum_detector_type(id),
    detector_subtype VARCHAR(100), -- wheel_sensor, rail_contact, magnetic, etc.

    -- Detection behavior
    affects_route_signalling BOOLEAN DEFAULT TRUE,
    detection_sensitivity VARCHAR(50), -- low, medium, high
    detection_range_meters NUMERIC(6,2),

    -- Override capabilities
    allows_permanent_override BOOLEAN DEFAULT FALSE,
    allows_single_override BOOLEAN DEFAULT FALSE,
    override_requires_key BOOLEAN DEFAULT TRUE,

    -- Self-testing
    has_triggered_self_test BOOLEAN DEFAULT FALSE,
    self_test_interval INTERVAL,
    self_test_tolerance_time INTERVAL,
    automatic_self_test BOOLEAN DEFAULT TRUE,

    -- Performance metrics
    false_positive_rate NUMERIC(5,4) DEFAULT 0.0001, -- as decimal
    false_negative_rate NUMERIC(5,4) DEFAULT 0.0000,
    mean_time_between_failures_hours INTEGER DEFAULT 8760, -- 1 year

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(logical_device_id),
    INDEX idx_generic_detectors_type (detector_type_id),
    INDEX idx_generic_detectors_subtype (detector_subtype),
    INDEX idx_generic_detectors_affects_signalling (affects_route_signalling),
    INDEX idx_generic_detectors_self_test (has_triggered_self_test)
);

COMMENT ON TABLE generic_detectors IS 'Generic detectors for train detection (source: interlocking3.xsd GenericDetector)';

-- Detector states and conditions
CREATE TABLE detector_states (
    id BIGSERIAL PRIMARY KEY,

    -- Detector reference
    detector_id BIGINT NOT NULL REFERENCES generic_detectors(id) ON DELETE CASCADE,

    -- State definition
    state_name VARCHAR(100) NOT NULL, -- occupied, clear, failed, test_mode
    state_code VARCHAR(50),
    is_safe_state BOOLEAN DEFAULT TRUE,

    -- State parameters
    enforcement_level VARCHAR(50) DEFAULT 'full', -- full, partial, monitoring
    state_priority INTEGER DEFAULT 5,

    -- State behavior
    affects_interlocking BOOLEAN DEFAULT TRUE,
    requires_acknowledgment BOOLEAN DEFAULT FALSE,
    auto_reset_possible BOOLEAN DEFAULT TRUE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(detector_id, state_name),
    INDEX idx_detector_states_detector (detector_id),
    INDEX idx_detector_states_safe (is_safe_state),
    INDEX idx_detector_states_affects_il (affects_interlocking)
);

COMMENT ON TABLE detector_states IS 'States and conditions for detectors (source: interlocking3.xsd DetectorAndState)';

-- ============================================================================
-- TVD SECTIONS AND TRACK CIRCUITS
-- ============================================================================

-- TVD sections table
CREATE TABLE tvd_sections (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- TVD section identification
    section_name VARCHAR(255),
    section_code VARCHAR(100),
    section_number VARCHAR(50),

    -- Technology
    technology_type_id INTEGER REFERENCES enum_detector_type(id),
    technology_details JSONB, -- technology-specific parameters

    -- Geographic and physical properties
    section_length_meters NUMERIC(8,2),
    track_count INTEGER DEFAULT 1,
    is_electrified BOOLEAN DEFAULT FALSE,
    voltage_type VARCHAR(50), -- DC, AC, mixed

    -- Detection parameters
    detection_reliability NUMERIC(5,4) DEFAULT 0.9999,
    occupation_detection_time_ms INTEGER DEFAULT 100,
    clearing_detection_time_ms INTEGER DEFAULT 500,

    -- Safety and operational parameters
    is_vital BOOLEAN DEFAULT TRUE,
    fail_safe_mode VARCHAR(50) DEFAULT 'occupied', -- occupied, clear, alarm
    minimum_train_length_meters NUMERIC(6,2) DEFAULT 50,

    -- Boundaries and connections
    entry_detectors JSONB, -- array of detector references
    exit_detectors JSONB, -- array of detector references
    intermediate_detectors JSONB, -- array of intermediate detector references

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_tvd_sections_name (section_name),
    INDEX idx_tvd_sections_code (section_code),
    INDEX idx_tvd_sections_technology (technology_type_id),
    INDEX idx_tvd_sections_vital (is_vital),
    INDEX idx_tvd_sections_electrified (is_electrified)
);

COMMENT ON TABLE tvd_sections IS 'Track Vacancy Detection sections (source: interlocking3.xsd TvdSection)';

-- ============================================================================
-- SIGNAL EQUIPMENT
-- ============================================================================

-- Signals table (interlocking view)
CREATE TABLE signals_il (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Signal identification
    signal_name VARCHAR(255),
    signal_code VARCHAR(100),
    signal_number VARCHAR(50),

    -- Infrastructure reference
    refers_to_infrastructure_signal VARCHAR(255), -- reference to infrastructure schema signal

    -- Signal function and classification
    signal_function_id INTEGER REFERENCES enum_signal_function(id),
    signal_category VARCHAR(100), -- main, distant, shunting, combined
    signal_purpose VARCHAR(100), -- route_control, speed_control, stop_control

    -- Signal positioning and coverage
    milepost_km NUMERIC(8,3),
    track_side VARCHAR(20), -- left, right, center, overhead
    visibility_distance_meters NUMERIC(6,1),

    -- Operational parameters
    approach_speed_kmh INTEGER,
    passing_speed_kmh INTEGER,
    malfunction_speed_kmh INTEGER DEFAULT 40,
    release_speed_kmh INTEGER,

    -- Timing parameters
    call_on_aspect_time INTERVAL,
    release_delay INTERVAL,
    signal_change_delay INTERVAL,

    -- Technical characteristics
    is_wired BOOLEAN DEFAULT TRUE,
    is_virtual BOOLEAN DEFAULT FALSE,
    has_lamp_test BOOLEAN DEFAULT TRUE,
    lamp_test_interval INTERVAL DEFAULT '24 hours',

    -- Safety features
    dark_signal_detection BOOLEAN DEFAULT TRUE,
    conflicting_aspect_detection BOOLEAN DEFAULT TRUE,
    lamp_monitoring BOOLEAN DEFAULT TRUE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_signals_il_name (signal_name),
    INDEX idx_signals_il_code (signal_code),
    INDEX idx_signals_il_function (signal_function_id),
    INDEX idx_signals_il_category (signal_category),
    INDEX idx_signals_il_virtual (is_virtual),
    INDEX idx_signals_il_milepost (milepost_km)
);

COMMENT ON TABLE signals_il IS 'Signals from interlocking perspective (source: interlocking3.xsd SignalIL)';

-- Signal lamps table
CREATE TABLE signal_lamps (
    id BIGSERIAL PRIMARY KEY,

    -- Signal reference
    signal_il_id BIGINT NOT NULL REFERENCES signals_il(id) ON DELETE CASCADE,

    -- Lamp identification
    lamp_name VARCHAR(255),
    lamp_position VARCHAR(100), -- top, middle, bottom, left, right
    lamp_number INTEGER,

    -- Lamp characteristics
    lamp_type_id INTEGER REFERENCES enum_lamp_type(id),
    lamp_colour_id INTEGER REFERENCES enum_lamp_colour(id),
    lamp_power_watts NUMERIC(5,1),

    -- Optical properties
    light_intensity_candela NUMERIC(8,1),
    beam_angle_degrees NUMERIC(5,1),
    has_lens BOOLEAN DEFAULT TRUE,
    lens_type VARCHAR(100),

    -- Control and monitoring
    is_dimmable BOOLEAN DEFAULT FALSE,
    has_failure_detection BOOLEAN DEFAULT TRUE,
    filament_monitoring BOOLEAN DEFAULT TRUE,

    -- Maintenance
    expected_lifetime_hours INTEGER DEFAULT 8760,
    last_replacement_date DATE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(signal_il_id, lamp_position, lamp_number),
    INDEX idx_signal_lamps_signal (signal_il_id),
    INDEX idx_signal_lamps_type (lamp_type_id),
    INDEX idx_signal_lamps_colour (lamp_colour_id),
    INDEX idx_signal_lamps_position (lamp_position)
);

COMMENT ON TABLE signal_lamps IS 'Individual lamps within signals (source: interlocking3.xsd LampRefSignal)';

-- Signal aspects and states
CREATE TABLE signal_aspects (
    id BIGSERIAL PRIMARY KEY,

    -- Signal reference
    signal_il_id BIGINT NOT NULL REFERENCES signals_il(id) ON DELETE CASCADE,

    -- Aspect identification
    aspect_name VARCHAR(255) NOT NULL,
    aspect_code VARCHAR(100),
    aspect_description TEXT,

    -- Aspect properties
    proceed_indication BOOLEAN DEFAULT FALSE,
    maximum_speed_kmh INTEGER,
    expect_stop BOOLEAN DEFAULT FALSE,
    call_on_aspect BOOLEAN DEFAULT FALSE,

    -- Lamp pattern (which lamps are lit)
    lamp_pattern JSONB NOT NULL, -- array of lamp states

    -- Safety and restrictions
    requires_acknowledgment BOOLEAN DEFAULT FALSE,
    restricted_operation BOOLEAN DEFAULT FALSE,
    temporary_aspect BOOLEAN DEFAULT FALSE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(signal_il_id, aspect_name),
    INDEX idx_signal_aspects_signal (signal_il_id),
    INDEX idx_signal_aspects_proceed (proceed_indication),
    INDEX idx_signal_aspects_speed (maximum_speed_kmh),
    INDEX idx_signal_aspects_call_on (call_on_aspect)
);

COMMENT ON TABLE signal_aspects IS 'Signal aspects and their characteristics (source: interlocking3.xsd allowsAspect)';

-- ============================================================================
-- SIGNAL INDICATORS AND REPEATERS
-- ============================================================================

-- Signal indicators table
CREATE TABLE signal_indicators (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Indicator identification
    indicator_name VARCHAR(255),
    indicator_type VARCHAR(100), -- route_indicator, speed_indicator, direction_indicator

    -- Related signal
    related_signal_id BIGINT REFERENCES signals_il(id),

    -- Indicator characteristics
    display_type VARCHAR(100), -- alphanumeric, symbolic, light_pattern
    max_display_characters INTEGER,
    has_backlight BOOLEAN DEFAULT TRUE,

    -- Position and visibility
    position_relative_to_signal VARCHAR(100), -- above, below, left, right, integrated
    visibility_conditions VARCHAR(255),

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_signal_indicators_name (indicator_name),
    INDEX idx_signal_indicators_type (indicator_type),
    INDEX idx_signal_indicators_signal (related_signal_id)
);

COMMENT ON TABLE signal_indicators IS 'Signal indicators and displays (source: interlocking3.xsd SignalIndicator)';

-- Repeater signals table
CREATE TABLE repeater_signals (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Main signal reference
    main_signal_id BIGINT NOT NULL REFERENCES signals_il(id),

    -- Repeater identification
    repeater_name VARCHAR(255),
    repeater_location VARCHAR(255),

    -- Repeater characteristics
    repeater_distance_meters NUMERIC(7,1),
    repeats_all_aspects BOOLEAN DEFAULT TRUE,
    aspect_mapping JSONB, -- mapping between main and repeater aspects

    -- Visibility and positioning
    installation_height_meters NUMERIC(4,1),
    viewing_angle_degrees NUMERIC(5,1),

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_repeater_signals_main (main_signal_id),
    INDEX idx_repeater_signals_name (repeater_name),
    INDEX idx_repeater_signals_distance (repeater_distance_meters)
);

COMMENT ON TABLE repeater_signals IS 'Repeater signals associated with main signals (source: interlocking3.xsd RepeaterSignal)';

-- ============================================================================
-- PROTECTION AND SAFETY SYSTEMS
-- ============================================================================

-- Approach starting detectors
CREATE TABLE approach_starting_detectors (
    id BIGSERIAL PRIMARY KEY,
    logical_device_id BIGINT NOT NULL REFERENCES logical_devices(id) ON DELETE CASCADE,

    -- Related signal
    signal_il_id BIGINT NOT NULL REFERENCES signals_il(id),

    -- Detection parameters
    approach_distance_meters NUMERIC(6,1) NOT NULL,
    detection_speed_threshold_kmh INTEGER DEFAULT 5,
    minimum_detection_time_ms INTEGER DEFAULT 2000,

    -- Actions on detection
    triggers_signal_change BOOLEAN DEFAULT TRUE,
    activates_route_locking BOOLEAN DEFAULT TRUE,
    starts_time_countdown BOOLEAN DEFAULT FALSE,

    -- Configuration
    is_bidirectional BOOLEAN DEFAULT FALSE,
    detection_sensitivity VARCHAR(50) DEFAULT 'medium',

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(logical_device_id),
    INDEX idx_approach_detectors_signal (signal_il_id),
    INDEX idx_approach_detectors_distance (approach_distance_meters),
    INDEX idx_approach_detectors_bidirectional (is_bidirectional)
);

COMMENT ON TABLE approach_starting_detectors IS 'Approach starting detectors for signals (source: interlocking3.xsd ApproachStartingDetector)';

-- Grant appropriate permissions
GRANT SELECT ON ALL TABLES IN SCHEMA railml_interlocking TO PUBLIC;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA railml_interlocking TO PUBLIC;

-- ============================================================================
-- COMPLETION
-- ============================================================================

-- Migration completion log
INSERT INTO migration_log (migration_name, executed_at, description)
VALUES ('026_train_detection_and_equipment.sql', NOW(), 'Created train detection systems, signals, TVD sections, lamps, indicators and protection systems');