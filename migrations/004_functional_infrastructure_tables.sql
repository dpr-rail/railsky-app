-- Functional Infrastructure Tables for RailML 3.3
-- This migration creates tables for all functional infrastructure elements
-- including tracks, switches, signals, platforms, and operational facilities

SET search_path TO railml_infrastructure, public;

-- ============================================================================
-- TRACK INFRASTRUCTURE
-- ============================================================================

-- Tracks (main railway tracks)
CREATE TABLE tracks (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Track properties
    track_type_id BIGINT REFERENCES enum_track_type(id),
    main_direction VARCHAR(20) REFERENCES enum_application_direction(code),

    -- Infrastructure context
    infrastructure_manager VARCHAR(255),
    railway_location VARCHAR(255),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE tracks IS 'Railway tracks (source: infrastructure3.xsd Track)';

-- Track nodes (connection points for tracks)
CREATE TABLE track_nodes (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Node properties
    node_type_id BIGINT REFERENCES enum_node_type(id),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE track_nodes IS 'Track connection nodes (source: infrastructure3.xsd TrackNode)';

-- Track gauge information
CREATE TABLE track_gauges (
    id BIGSERIAL PRIMARY KEY,
    track_id BIGINT NOT NULL REFERENCES tracks(id) ON DELETE CASCADE,

    -- Gauge measurements
    nominal_gauge DECIMAL(10, 3) NOT NULL,
    gauge_units VARCHAR(20) DEFAULT 'metres' CHECK (gauge_units IN ('metres', 'miles')),

    -- Position information
    application_direction VARCHAR(20) REFERENCES enum_application_direction(code),
    start_intrinsic_coord DECIMAL(10, 9) CHECK (start_intrinsic_coord >= 0 AND start_intrinsic_coord <= 1),
    end_intrinsic_coord DECIMAL(10, 9) CHECK (end_intrinsic_coord >= 0 AND end_intrinsic_coord <= 1),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE track_gauges IS 'Track gauge measurements (source: infrastructure3.xsd TrackGauge)';

-- Track bed information
CREATE TABLE track_beds (
    id BIGSERIAL PRIMARY KEY,
    track_id BIGINT NOT NULL REFERENCES tracks(id) ON DELETE CASCADE,

    -- Bed properties
    bed_type_id BIGINT REFERENCES enum_bed_type(id),
    ballast_type_id BIGINT REFERENCES enum_ballast_type(id),

    -- Position information
    start_intrinsic_coord DECIMAL(10, 9) CHECK (start_intrinsic_coord >= 0 AND start_intrinsic_coord <= 1),
    end_intrinsic_coord DECIMAL(10, 9) CHECK (end_intrinsic_coord >= 0 AND end_intrinsic_coord <= 1),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE track_beds IS 'Track bed and ballast information (source: infrastructure3.xsd TrackBed)';

-- ============================================================================
-- SWITCHES AND CROSSINGS
-- ============================================================================

-- Switches
CREATE TABLE switches (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Switch properties
    switch_type_id BIGINT REFERENCES enum_switch_type(id),
    hand_operated BOOLEAN DEFAULT FALSE,
    electric_operated BOOLEAN DEFAULT FALSE,
    lever_operated BOOLEAN DEFAULT FALSE,

    -- Technical properties
    max_speed_left DECIMAL(10, 3),
    max_speed_right DECIMAL(10, 3),
    max_speed_straight DECIMAL(10, 3),
    speed_units VARCHAR(20) DEFAULT 'km/h' CHECK (speed_units IN ('km/h', 'mph', 'm/s')),

    -- Geometric properties
    radius_left DECIMAL(15, 3),
    radius_right DECIMAL(15, 3),
    radius_straight DECIMAL(15, 3),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE switches IS 'Railway switches/turnouts (source: infrastructure3.xsd SwitchIS)';

-- Switch branches (connection branches for switches)
CREATE TABLE switch_branches (
    id BIGSERIAL PRIMARY KEY,
    switch_id BIGINT NOT NULL REFERENCES switches(id) ON DELETE CASCADE,

    -- Branch properties
    branch_type_id BIGINT REFERENCES enum_branch_type(id),
    course_id BIGINT REFERENCES enum_course_type(id),

    -- Connection reference
    net_element_ref VARCHAR(255),

    -- Course properties
    radius DECIMAL(15, 3),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE switch_branches IS 'Switch branches and connections (source: infrastructure3.xsd SwitchCrossingBranch)';

-- Crossings (level crossings between tracks)
CREATE TABLE crossings (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Crossing properties
    crossing_type_id BIGINT REFERENCES enum_crossing_type(id),
    construction_type_id BIGINT REFERENCES enum_construction_type(id),
    angle DECIMAL(6, 3), -- degrees

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE crossings IS 'Track crossings (source: infrastructure3.xsd Crossing)';

-- ============================================================================
-- SIGNALS AND SIGNALING
-- ============================================================================

-- Signals
CREATE TABLE signals (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Signal properties
    signal_function VARCHAR(100),
    signal_type_id BIGINT REFERENCES enum_signal_type(id),
    mount_type VARCHAR(50) REFERENCES enum_signal_mount_type(code),

    -- Position properties
    sight_distance DECIMAL(10, 3),
    is_virtual BOOLEAN DEFAULT FALSE,

    -- Direction and orientation
    direction VARCHAR(20) REFERENCES enum_application_direction(code),
    upward BOOLEAN DEFAULT TRUE,

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE signals IS 'Railway signals (source: infrastructure3.xsd SignalIS)';

-- Signal construction details
CREATE TABLE signal_constructions (
    id BIGSERIAL PRIMARY KEY,
    signal_id BIGINT NOT NULL REFERENCES signals(id) ON DELETE CASCADE,

    -- Construction properties
    construction_type VARCHAR(50),
    position_at_track VARCHAR(50),
    post_switch_applicable BOOLEAN DEFAULT FALSE,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE signal_constructions IS 'Signal construction details (source: infrastructure3.xsd SignalConstruction)';

-- Signal types and functions
CREATE TABLE signal_types (
    id BIGSERIAL PRIMARY KEY,
    signal_id BIGINT NOT NULL REFERENCES signals(id) ON DELETE CASCADE,

    -- Type classification
    type_category VARCHAR(50),
    function_type VARCHAR(100),

    -- Technical properties
    switching_applicable BOOLEAN DEFAULT FALSE,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE signal_types IS 'Signal type classifications and functions';

-- ============================================================================
-- LEVEL CROSSINGS
-- ============================================================================

-- Level crossings (road/rail intersections)
CREATE TABLE level_crossings (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Crossing properties
    crossing_type_id BIGINT REFERENCES enum_level_crossing_type(id),
    activation_type_id BIGINT REFERENCES enum_level_crossing_activation(id),
    auto_generated BOOLEAN DEFAULT FALSE,

    -- Protection properties
    protection_height DECIMAL(10, 3),
    road_type VARCHAR(50),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE level_crossings IS 'Road/railway level crossings (source: infrastructure3.xsd LevelCrossingIS)';

-- Level crossing protection systems
CREATE TABLE level_crossing_protection (
    id BIGSERIAL PRIMARY KEY,
    level_crossing_id BIGINT NOT NULL REFERENCES level_crossings(id) ON DELETE CASCADE,

    -- Protection type
    protection_type VARCHAR(50),

    -- Barrier properties
    barrier_type VARCHAR(50),
    half_barriers BOOLEAN DEFAULT FALSE,
    full_barriers BOOLEAN DEFAULT FALSE,

    -- Acoustic properties
    acoustic_warning BOOLEAN DEFAULT FALSE,
    acoustic_type VARCHAR(50),

    -- Visual properties
    lights BOOLEAN DEFAULT FALSE,
    light_type VARCHAR(50),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE level_crossing_protection IS 'Level crossing protection systems (source: infrastructure3.xsd LevelCrossingProtection)';

-- ============================================================================
-- PLATFORMS AND PASSENGER FACILITIES
-- ============================================================================

-- Operational points (stations, junctions, etc.)
CREATE TABLE operational_points (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Operational properties
    operation_type_id BIGINT REFERENCES enum_operation_type(id),
    infrastructure_manager VARCHAR(255),

    -- Traffic properties
    train_stopping BOOLEAN DEFAULT FALSE,
    passenger_traffic BOOLEAN DEFAULT FALSE,
    freight_traffic BOOLEAN DEFAULT FALSE,

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE operational_points IS 'Operational points like stations (source: infrastructure3.xsd OperationalPoint)';

-- Platforms
CREATE TABLE platforms (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Platform properties
    platform_type_id BIGINT REFERENCES enum_platform_type(id),

    -- Dimensions
    platform_length DECIMAL(10, 3),
    platform_height DECIMAL(6, 3),
    platform_width DECIMAL(6, 3),
    length_units VARCHAR(20) DEFAULT 'metres' CHECK (length_units IN ('metres', 'miles')),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE platforms IS 'Railway platforms (source: infrastructure3.xsd Platform)';

-- Platform edges
CREATE TABLE platform_edges (
    id BIGSERIAL PRIMARY KEY,
    platform_id BIGINT NOT NULL REFERENCES platforms(id) ON DELETE CASCADE,

    -- Edge properties
    edge_type VARCHAR(50),

    -- Dimensions
    edge_length DECIMAL(10, 3),
    edge_height DECIMAL(6, 3),
    length_units VARCHAR(20) DEFAULT 'metres' CHECK (length_units IN ('metres', 'miles')),

    -- Position
    start_intrinsic_coord DECIMAL(10, 9) CHECK (start_intrinsic_coord >= 0 AND start_intrinsic_coord <= 1),
    end_intrinsic_coord DECIMAL(10, 9) CHECK (end_intrinsic_coord >= 0 AND end_intrinsic_coord <= 1),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE platform_edges IS 'Platform edges and boundaries (source: infrastructure3.xsd PlatformEdge)';

-- ============================================================================
-- DETECTORS AND MONITORING EQUIPMENT
-- ============================================================================

-- Train detection elements
CREATE TABLE train_detection_elements (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Detection properties
    detection_medium VARCHAR(50) REFERENCES enum_detector_medium(code),
    detected_object VARCHAR(50),

    -- Technical properties
    detection_direction VARCHAR(20) REFERENCES enum_application_direction(code),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE train_detection_elements IS 'Train detection systems (source: infrastructure3.xsd TrainDetectionElement)';

-- Detectors (general detection equipment)
CREATE TABLE detectors (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Detector properties
    detector_type_id BIGINT REFERENCES enum_detector_type(id),
    medium VARCHAR(50) REFERENCES enum_detector_medium(code),
    layout VARCHAR(50),

    -- Technical properties
    detection_objects JSONB, -- Array of detected object types

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE detectors IS 'General detection equipment (source: infrastructure3.xsd Detector)';

-- ============================================================================
-- BUFFER STOPS AND BARRIERS
-- ============================================================================

-- Buffer stops
CREATE TABLE buffer_stops (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Buffer stop properties
    buffer_stop_type VARCHAR(50) REFERENCES enum_buffer_stop_type(code),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE buffer_stops IS 'Track buffer stops (source: infrastructure3.xsd BufferStop)';

-- Derailers
CREATE TABLE derailers (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Derailer properties
    derailer_type_id BIGINT REFERENCES enum_derailer_type(id),
    construction_type_id BIGINT REFERENCES enum_construction_type(id),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE derailers IS 'Track derailers (source: infrastructure3.xsd DerailerIS)';

-- ============================================================================
-- OPERATIONAL INFORMATION
-- ============================================================================

-- Lines (operational railway lines)
CREATE TABLE lines (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES base_elements(id) ON DELETE CASCADE,

    -- Line properties
    line_category_id BIGINT REFERENCES enum_line_category(id),
    line_type_id BIGINT REFERENCES enum_line_type(id),

    -- Administrative
    infrastructure_manager VARCHAR(255),

    -- Length
    line_length DECIMAL(15, 3),
    length_units VARCHAR(20) DEFAULT 'metres' CHECK (length_units IN ('metres', 'miles')),

    UNIQUE(base_element_id)
);

COMMENT ON TABLE lines IS 'Operational railway lines (source: infrastructure3.xsd Line)';

-- Line performance characteristics
CREATE TABLE line_performance (
    id BIGSERIAL PRIMARY KEY,
    line_id BIGINT NOT NULL REFERENCES lines(id) ON DELETE CASCADE,

    -- Performance properties
    max_speed DECIMAL(10, 3),
    speed_units VARCHAR(20) DEFAULT 'km/h' CHECK (speed_units IN ('km/h', 'mph', 'm/s')),

    -- Load characteristics
    max_axle_weight DECIMAL(10, 3),
    max_weight_per_meter DECIMAL(10, 3),
    weight_units VARCHAR(20) DEFAULT 'tonnes' CHECK (weight_units IN ('tonnes', 'kg')),

    -- Train types
    train_type VARCHAR(50) REFERENCES enum_train_type(code),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE line_performance IS 'Line performance characteristics (source: infrastructure3.xsd LinePerformance)';

-- Service sections (operational service areas)
CREATE TABLE service_sections (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Service properties
    service_type_id BIGINT REFERENCES enum_service_type(id),

    -- Operational properties
    commercial BOOLEAN DEFAULT FALSE,
    operational BOOLEAN DEFAULT TRUE,

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE service_sections IS 'Operational service sections (source: infrastructure3.xsd ServiceSection)';

-- ============================================================================
-- INDEXES FOR FUNCTIONAL INFRASTRUCTURE TABLES
-- ============================================================================

-- Track infrastructure indexes
CREATE INDEX idx_tracks_functional_entity ON tracks(functional_entity_id);
CREATE INDEX idx_track_nodes_functional_entity ON track_nodes(functional_entity_id);
CREATE INDEX idx_track_gauges_track ON track_gauges(track_id);
CREATE INDEX idx_track_beds_track ON track_beds(track_id);

-- Switch and crossing indexes
CREATE INDEX idx_switches_functional_entity ON switches(functional_entity_id);
CREATE INDEX idx_switch_branches_switch ON switch_branches(switch_id);
CREATE INDEX idx_crossings_functional_entity ON crossings(functional_entity_id);

-- Signal indexes
CREATE INDEX idx_signals_functional_entity ON signals(functional_entity_id);
CREATE INDEX idx_signal_constructions_signal ON signal_constructions(signal_id);
CREATE INDEX idx_signal_types_signal ON signal_types(signal_id);

-- Level crossing indexes
CREATE INDEX idx_level_crossings_functional_entity ON level_crossings(functional_entity_id);
CREATE INDEX idx_level_crossing_protection_crossing ON level_crossing_protection(level_crossing_id);

-- Platform indexes
CREATE INDEX idx_operational_points_functional_entity ON operational_points(functional_entity_id);
CREATE INDEX idx_platforms_functional_entity ON platforms(functional_entity_id);
CREATE INDEX idx_platform_edges_platform ON platform_edges(platform_id);

-- Detection equipment indexes
CREATE INDEX idx_train_detection_elements_functional_entity ON train_detection_elements(functional_entity_id);
CREATE INDEX idx_detectors_functional_entity ON detectors(functional_entity_id);

-- Buffer stop and barrier indexes
CREATE INDEX idx_buffer_stops_functional_entity ON buffer_stops(functional_entity_id);
CREATE INDEX idx_derailers_functional_entity ON derailers(functional_entity_id);

-- Operational indexes
CREATE INDEX idx_lines_base_element ON lines(base_element_id);
CREATE INDEX idx_line_performance_line ON line_performance(line_id);
CREATE INDEX idx_service_sections_functional_entity ON service_sections(functional_entity_id);

-- Performance indexes for common queries
CREATE INDEX idx_tracks_infrastructure_manager ON tracks(infrastructure_manager);
CREATE INDEX idx_signals_signal_function ON signals(signal_function);
CREATE INDEX idx_operational_points_operation_type ON operational_points(operation_type);
CREATE INDEX idx_platforms_platform_type ON platforms(platform_type);