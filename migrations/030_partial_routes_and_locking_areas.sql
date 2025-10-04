-- Partial Routes and Locking Areas for RailML 3.3 Interlocking Module
-- This migration creates tables for partial routes, locking areas, route sections, and advanced route management
-- Source: interlocking3.xsd

SET search_path TO railml_interlocking, public;

-- ============================================================================
-- ENUMERATION TABLES FOR ROUTE SECTION TYPES
-- ============================================================================

-- Route section types enumeration
CREATE TABLE enum_route_section_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Section characteristics
    requires_locking BOOLEAN DEFAULT TRUE,
    allows_overlap BOOLEAN DEFAULT FALSE,
    is_safety_critical BOOLEAN DEFAULT TRUE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_route_section_type IS 'Route section types and classifications (source: interlocking3.xsd)';

INSERT INTO enum_route_section_type (code, name_en, name_de, description_en, description_de, requires_locking, allows_overlap, is_safety_critical, sort_order) VALUES
('main', 'Main Section', 'Hauptabschnitt', 'Main route section providing the primary path.', 'Hauptfahrstraßenabschnitt, der den primären Fahrweg bereitstellt.', TRUE, FALSE, TRUE, 1),
('overlap', 'Overlap Section', 'Überschneidungsabschnitt', 'Protective overlap section beyond the main route.', 'Schützender Überschneidungsabschnitt jenseits der Hauptfahrstraße.', TRUE, TRUE, TRUE, 2),
('approach', 'Approach Section', 'Annäherungsabschnitt', 'Section for approaching the main route.', 'Abschnitt zur Annäherung an die Hauptfahrstraße.', FALSE, TRUE, FALSE, 3),
('departure', 'Departure Section', 'Abfahrtsabschnitt', 'Section for departing from the main route.', 'Abschnitt zum Verlassen der Hauptfahrstraße.', FALSE, TRUE, FALSE, 4),
('protection', 'Protection Section', 'Schutzabschnitt', 'Section providing flank or rear protection.', 'Abschnitt, der Flanken- oder Rückenschutz bietet.', TRUE, FALSE, TRUE, 5),
('shunting', 'Shunting Section', 'Rangierabschnitt', 'Section designated for shunting movements.', 'Für Rangierbewegungen vorgesehener Abschnitt.', FALSE, TRUE, FALSE, 6);

-- Locking types enumeration
CREATE TABLE enum_locking_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Locking characteristics
    is_fail_safe BOOLEAN DEFAULT TRUE,
    can_be_overridden BOOLEAN DEFAULT FALSE,
    automatic_release BOOLEAN DEFAULT FALSE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_locking_type IS 'Locking types for routes and sections (source: interlocking3.xsd)';

INSERT INTO enum_locking_type (code, name_en, name_de, description_en, description_de, is_fail_safe, can_be_overridden, automatic_release, sort_order) VALUES
('route', 'Route Locking', 'Fahrstraßenverschluss', 'Standard route locking preventing conflicting operations.', 'Standard-Fahrstraßenverschluss verhindert widersprüchliche Operationen.', TRUE, FALSE, FALSE, 1),
('approach', 'Approach Locking', 'Annäherungsverschluss', 'Locking activated when train approaches the route.', 'Verschluss aktiviert, wenn sich Zug der Fahrstraße nähert.', TRUE, FALSE, TRUE, 2),
('section', 'Section Locking', 'Abschnittsverschluss', 'Locking of individual track sections.', 'Verschluss einzelner Gleisabschnitte.', TRUE, FALSE, TRUE, 3),
('flank', 'Flank Protection Locking', 'Flankenschutzverschluss', 'Locking providing flank protection for routes.', 'Verschluss bietet Flankenschutz für Fahrstraßen.', TRUE, FALSE, FALSE, 4),
('manual', 'Manual Locking', 'Manueller Verschluss', 'Manually operated locking system.', 'Manuell betriebenes Verschlusssystem.', FALSE, TRUE, FALSE, 5),
('time', 'Time Locking', 'Zeitverschluss', 'Time-based locking with automatic release.', 'Zeitbasierter Verschluss mit automatischer Freigabe.', FALSE, FALSE, TRUE, 6);

-- ============================================================================
-- PARTIAL ROUTES
-- ============================================================================

-- Partial routes table
CREATE TABLE partial_routes (
    id BIGSERIAL PRIMARY KEY,
    route_object_id BIGINT NOT NULL REFERENCES route_objects(id) ON DELETE CASCADE,

    -- Partial route identification
    partial_route_name VARCHAR(255),
    partial_route_code VARCHAR(100),
    sequence_number INTEGER,

    -- Parent route reference
    parent_route_ref VARCHAR(255), -- reference to complete route

    -- Geographic extent
    start_position_km NUMERIC(8,3),
    end_position_km NUMERIC(8,3),
    route_length_meters NUMERIC(8,2),

    -- Route section configuration
    route_section_type_id INTEGER REFERENCES enum_route_section_type(id),
    section_priority INTEGER DEFAULT 5,

    -- Operational parameters
    maximum_speed_kmh INTEGER,
    minimum_speed_kmh INTEGER DEFAULT 0,
    approach_control_distance_meters NUMERIC(6,1),

    -- Track elements in this partial route
    included_track_elements JSONB NOT NULL, -- array of track element references
    controlled_switches JSONB, -- array of switch references and positions
    supervised_signals JSONB, -- array of signal references

    -- Locking and protection
    locking_type_id INTEGER REFERENCES enum_locking_type(id),
    requires_flank_protection BOOLEAN DEFAULT FALSE,
    flank_protection_elements JSONB, -- array of flank protection references

    -- Timing parameters
    setup_time INTERVAL,
    clearing_time INTERVAL,
    locking_delay INTERVAL,
    release_delay INTERVAL,

    -- Dependencies
    depends_on_partial_routes JSONB, -- array of prerequisite partial routes
    conflicts_with_partial_routes JSONB, -- array of conflicting partial routes

    -- Status and control
    is_independently_controllable BOOLEAN DEFAULT FALSE,
    can_be_set_separately BOOLEAN DEFAULT FALSE,
    automatic_setup BOOLEAN DEFAULT TRUE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(route_object_id),
    INDEX idx_partial_routes_name (partial_route_name),
    INDEX idx_partial_routes_code (partial_route_code),
    INDEX idx_partial_routes_parent (parent_route_ref),
    INDEX idx_partial_routes_section_type (route_section_type_id),
    INDEX idx_partial_routes_sequence (sequence_number),
    INDEX idx_partial_routes_location (start_position_km, end_position_km),

    -- Ensure valid route section
    CHECK (end_position_km >= start_position_km)
);

COMMENT ON TABLE partial_routes IS 'Partial routes forming components of complete routes (source: interlocking3.xsd PartialRoute)';

-- ============================================================================
-- ROUTE LOCKING AREAS
-- ============================================================================

-- Route locking areas table
CREATE TABLE route_locking_areas (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Locking area identification
    locking_area_name VARCHAR(255),
    locking_area_code VARCHAR(100),
    area_description TEXT,

    -- Geographic definition
    area_start_km NUMERIC(8,3),
    area_end_km NUMERIC(8,3),
    covered_tracks JSONB, -- array of track references

    -- Locking characteristics
    locking_type_id INTEGER REFERENCES enum_locking_type(id),
    locking_granularity VARCHAR(100), -- section, element, area
    simultaneous_route_limit INTEGER DEFAULT 1,

    -- Track elements under locking control
    controlled_switches JSONB, -- array of switch references
    controlled_signals JSONB, -- array of signal references
    controlled_detectors JSONB, -- array of detector references
    controlled_crossings JSONB, -- array of level crossing references

    -- Locking logic
    locking_conditions JSONB, -- conditions required for locking
    release_conditions JSONB, -- conditions for automatic release
    override_conditions JSONB, -- conditions allowing override

    -- Timing parameters
    locking_establishment_time INTERVAL,
    maximum_locking_duration INTERVAL,
    automatic_release_timeout INTERVAL,

    -- Protection and safety
    provides_flank_protection BOOLEAN DEFAULT FALSE,
    provides_rear_protection BOOLEAN DEFAULT FALSE,
    safety_margin_meters NUMERIC(6,1),

    -- Operational restrictions
    restricts_shunting BOOLEAN DEFAULT TRUE,
    restricts_maintenance BOOLEAN DEFAULT TRUE,
    emergency_release_possible BOOLEAN DEFAULT TRUE,

    -- Status monitoring
    is_currently_locked BOOLEAN DEFAULT FALSE,
    locked_by_route_ref VARCHAR(255),
    locked_since TIMESTAMP WITH TIME ZONE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_route_locking_areas_name (locking_area_name),
    INDEX idx_route_locking_areas_code (locking_area_code),
    INDEX idx_route_locking_areas_type (locking_type_id),
    INDEX idx_route_locking_areas_locked (is_currently_locked),
    INDEX idx_route_locking_areas_location (area_start_km, area_end_km),

    -- Ensure valid area definition
    CHECK (area_end_km >= area_start_km)
);

COMMENT ON TABLE route_locking_areas IS 'Areas subject to route locking mechanisms (source: interlocking3.xsd RouteLockingArea)';

-- ============================================================================
-- ROUTE SECTIONS AND COMPONENTS
-- ============================================================================

-- Route sections table (detailed breakdown)
CREATE TABLE route_sections (
    id BIGSERIAL PRIMARY KEY,

    -- Parent route reference
    route_id BIGINT REFERENCES routes(id) ON DELETE CASCADE,
    partial_route_id BIGINT REFERENCES partial_routes(id) ON DELETE CASCADE,

    -- Section identification
    section_name VARCHAR(255),
    section_order INTEGER NOT NULL,
    section_type_id INTEGER REFERENCES enum_route_section_type(id),

    -- Geographic definition
    section_start_km NUMERIC(8,3),
    section_end_km NUMERIC(8,3),
    section_length_meters NUMERIC(7,2),

    -- Track elements in this section
    primary_track_ref VARCHAR(255), -- main track reference
    secondary_tracks JSONB, -- additional track references
    included_elements JSONB, -- all elements in this section

    -- Operational characteristics
    maximum_section_speed_kmh INTEGER,
    typical_transit_time INTERVAL,
    minimum_block_time INTERVAL,

    -- Safety and protection
    requires_occupation_check BOOLEAN DEFAULT TRUE,
    requires_clear_check BOOLEAN DEFAULT TRUE,
    protection_distance_meters NUMERIC(6,1),

    -- Locking behavior
    locks_with_route BOOLEAN DEFAULT TRUE,
    independent_locking BOOLEAN DEFAULT FALSE,
    locking_priority INTEGER DEFAULT 5,

    -- Release behavior
    releases_on_clear BOOLEAN DEFAULT TRUE,
    release_delay INTERVAL,
    requires_manual_release BOOLEAN DEFAULT FALSE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    -- At least one parent route reference must be provided
    CHECK ((route_id IS NOT NULL) OR (partial_route_id IS NOT NULL)),

    INDEX idx_route_sections_route (route_id),
    INDEX idx_route_sections_partial (partial_route_id),
    INDEX idx_route_sections_order (route_id, section_order),
    INDEX idx_route_sections_type (section_type_id),
    INDEX idx_route_sections_location (section_start_km, section_end_km),

    -- Ensure valid section definition
    CHECK (section_end_km >= section_start_km)
);

COMMENT ON TABLE route_sections IS 'Detailed sections within routes and partial routes (source: interlocking3.xsd RouteSection)';

-- ============================================================================
-- DESTINATION POINTS AND TARGETS
-- ============================================================================

-- Destination points table
CREATE TABLE destination_points (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Destination identification
    destination_name VARCHAR(255),
    destination_code VARCHAR(100),
    destination_type VARCHAR(100), -- station, siding, depot, maintenance

    -- Geographic location
    destination_km NUMERIC(8,3),
    platform_references JSONB, -- array of platform references
    track_references JSONB, -- array of destination track references

    -- Capacity and characteristics
    maximum_train_length_meters NUMERIC(7,1),
    maximum_train_count INTEGER DEFAULT 1,
    platform_count INTEGER DEFAULT 0,
    electrification_available BOOLEAN DEFAULT FALSE,

    -- Services and facilities
    passenger_service BOOLEAN DEFAULT FALSE,
    freight_service BOOLEAN DEFAULT TRUE,
    maintenance_service BOOLEAN DEFAULT FALSE,
    fueling_available BOOLEAN DEFAULT FALSE,
    water_available BOOLEAN DEFAULT FALSE,

    -- Access and routing
    accessible_routes JSONB, -- array of route references leading here
    departure_routes JSONB, -- array of route references from here
    requires_reservation BOOLEAN DEFAULT FALSE,

    -- Operational restrictions
    operating_hours JSONB, -- operating schedule
    seasonal_restrictions JSONB,
    weight_restrictions JSONB,
    length_restrictions JSONB,

    -- Status and availability
    is_operational BOOLEAN DEFAULT TRUE,
    current_occupancy INTEGER DEFAULT 0,
    reservation_status JSONB,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_destination_points_name (destination_name),
    INDEX idx_destination_points_code (destination_code),
    INDEX idx_destination_points_type (destination_type),
    INDEX idx_destination_points_operational (is_operational),
    INDEX idx_destination_points_location (destination_km)
);

COMMENT ON TABLE destination_points IS 'Destination points for routes and train movements (source: interlocking3.xsd DestinationPoint)';

-- ============================================================================
-- FLANK PROTECTION AND SECURITY
-- ============================================================================

-- Flank protection table
CREATE TABLE flank_protection (
    id BIGSERIAL PRIMARY KEY,

    -- Protected route reference
    protected_route_id BIGINT REFERENCES routes(id) ON DELETE CASCADE,
    protected_section_id BIGINT REFERENCES route_sections(id),

    -- Protection point details
    protection_point_km NUMERIC(8,3),
    protection_side VARCHAR(20), -- left, right, both
    protection_distance_meters NUMERIC(6,1),

    -- Protection elements
    protecting_switch_ref VARCHAR(255),
    protecting_signal_ref VARCHAR(255),
    protecting_detector_ref VARCHAR(255),
    required_switch_position VARCHAR(100),

    -- Protection logic
    protection_type VARCHAR(100), -- switch_lock, signal_block, detector_supervision
    activation_condition JSONB,
    deactivation_condition JSONB,

    -- Timing
    protection_setup_time INTERVAL,
    protection_hold_time INTERVAL,
    protection_release_time INTERVAL,

    -- Effectiveness
    protection_level INTEGER DEFAULT 3, -- 1=highest, 5=basic
    covers_all_speeds BOOLEAN DEFAULT TRUE,
    maximum_protected_speed_kmh INTEGER,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_flank_protection_route (protected_route_id),
    INDEX idx_flank_protection_section (protected_section_id),
    INDEX idx_flank_protection_point (protection_point_km),
    INDEX idx_flank_protection_type (protection_type)
);

COMMENT ON TABLE flank_protection IS 'Flank protection arrangements for routes (source: interlocking3.xsd FlankProtection)';

-- Route element states table (for managing complex route element conditions)
CREATE TABLE route_element_states (
    id BIGSERIAL PRIMARY KEY,

    -- Route reference
    route_id BIGINT REFERENCES routes(id) ON DELETE CASCADE,
    partial_route_id BIGINT REFERENCES partial_routes(id),

    -- Element reference
    element_ref VARCHAR(255) NOT NULL,
    element_type VARCHAR(100) NOT NULL, -- switch, signal, detector, crossing

    -- Required state
    required_state VARCHAR(100) NOT NULL,
    required_position VARCHAR(100), -- for switches, derailers
    state_priority INTEGER DEFAULT 5,

    -- State validation
    state_check_required BOOLEAN DEFAULT TRUE,
    state_check_timeout INTERVAL DEFAULT '30 seconds',
    allows_state_override BOOLEAN DEFAULT FALSE,

    -- Timing requirements
    state_set_before_route BOOLEAN DEFAULT TRUE,
    state_maintain_during_route BOOLEAN DEFAULT TRUE,
    state_restore_after_route BOOLEAN DEFAULT FALSE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    -- At least one route reference must be provided
    CHECK ((route_id IS NOT NULL) OR (partial_route_id IS NOT NULL)),

    INDEX idx_route_element_states_route (route_id),
    INDEX idx_route_element_states_partial (partial_route_id),
    INDEX idx_route_element_states_element (element_ref, element_type),
    INDEX idx_route_element_states_state (required_state)
);

COMMENT ON TABLE route_element_states IS 'Required states for route elements (source: interlocking3.xsd ElementState)';

-- Grant appropriate permissions
GRANT SELECT ON ALL TABLES IN SCHEMA railml_interlocking TO PUBLIC;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA railml_interlocking TO PUBLIC;

-- ============================================================================
-- COMPLETION
-- ============================================================================

-- Migration completion log
INSERT INTO migration_log (migration_name, executed_at, description)
VALUES ('030_partial_routes_and_locking_areas.sql', NOW(), 'Created partial routes, locking areas, route sections, destination points and flank protection systems');