-- Routes and Dependencies for RailML 3.3 Interlocking Module
-- This migration creates tables for routes, route dependencies, conflicts, and related entities
-- Source: interlocking3.xsd

SET search_path TO railml_interlocking, public;

-- ============================================================================
-- ROUTE CONFLICT TYPES ENUMERATION
-- ============================================================================

CREATE TABLE enum_route_conflict_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Conflict severity
    severity_level INTEGER DEFAULT 5, -- 1=critical, 10=minor

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_route_conflict_type IS 'Route conflict types (source: interlocking3.xsd tRouteConflictTypes)';

INSERT INTO enum_route_conflict_type (code, name_en, name_de, description_en, description_de, severity_level, sort_order) VALUES
('overlap', 'Overlap', 'Überschneidung', 'Routes share common track sections or elements.', 'Fahrstraßen teilen gemeinsame Gleisabschnitte oder Elemente.', 1, 1),
('flankProtection', 'Flank Protection', 'Flankenschutz', 'Route conflicts due to flank protection requirements.', 'Fahrstraßenkonflikt aufgrund von Flankenschutzanforderungen.', 2, 2),
('oppositeDirection', 'Opposite Direction', 'Gegenrichtung', 'Routes running in opposite directions on same track.', 'Fahrstraßen in entgegengesetzten Richtungen auf demselben Gleis.', 1, 3),
('switchPosition', 'Switch Position', 'Weichenstellung', 'Routes require conflicting switch positions.', 'Fahrstraßen erfordern widersprüchliche Weichenstellungen.', 2, 4),
('signalDependency', 'Signal Dependency', 'Signalabhängigkeit', 'Routes have dependent signal conditions.', 'Fahrstraßen haben abhängige Signalbedingungen.', 3, 5),
('crossingConflict', 'Crossing Conflict', 'Kreuzungskonflikt', 'Routes conflict at level crossings or junctions.', 'Fahrstraßen stehen an Bahnübergängen oder Kreuzungen in Konflikt.', 2, 6);

-- ============================================================================
-- ROUTES AND ROUTE OBJECTS
-- ============================================================================

-- Base route object table
CREATE TABLE route_objects (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Route object type discrimination
    route_object_type VARCHAR(100) NOT NULL, -- route, route_entry, route_exit, combined_route, etc.

    -- Basic properties
    object_name VARCHAR(255),
    object_description TEXT,

    -- Classification and purpose
    functional_purpose VARCHAR(100), -- main_route, shunting, emergency, etc.
    operational_context VARCHAR(100),

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_route_objects_type (route_object_type),
    INDEX idx_route_objects_purpose (functional_purpose)
);

COMMENT ON TABLE route_objects IS 'Base table for all route-related objects (source: interlocking3.xsd RouteObject)';

-- Routes table (main route entities)
CREATE TABLE routes (
    id BIGSERIAL PRIMARY KEY,
    route_object_id BIGINT NOT NULL REFERENCES route_objects(id) ON DELETE CASCADE,

    -- Route identification
    route_name VARCHAR(255),
    route_code VARCHAR(100),
    route_number VARCHAR(50),

    -- Route classification
    route_type_id INTEGER REFERENCES enum_generic_route_type(id),
    route_category VARCHAR(100), -- entry, exit, through, shunting

    -- Operational parameters
    priority_rank INTEGER DEFAULT 5, -- 0=highest priority
    locks_automatically BOOLEAN DEFAULT FALSE,
    maximum_speed_kmh INTEGER,
    minimum_speed_kmh INTEGER DEFAULT 0,

    -- Timing parameters
    approach_release_delay INTERVAL,
    proceed_aspect_delay INTERVAL,
    route_locking_delay INTERVAL,
    route_release_delay INTERVAL,

    -- Safety and security
    requires_confirmation BOOLEAN DEFAULT FALSE,
    safety_margin_meters NUMERIC(6,2),
    block_overlap_meters NUMERIC(6,2),

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(route_object_id),
    INDEX idx_routes_name (route_name),
    INDEX idx_routes_code (route_code),
    INDEX idx_routes_type (route_type_id),
    INDEX idx_routes_category (route_category),
    INDEX idx_routes_priority (priority_rank)
);

COMMENT ON TABLE routes IS 'Route definitions with operational parameters (source: interlocking3.xsd Route)';

-- Route entries table
CREATE TABLE route_entries (
    id BIGSERIAL PRIMARY KEY,
    route_object_id BIGINT NOT NULL REFERENCES route_objects(id) ON DELETE CASCADE,

    -- Entry point reference
    refers_to_railml_id VARCHAR(255) NOT NULL, -- signal, virtual point, etc.
    refers_to_type VARCHAR(100), -- signal, buffer_stop, track_end

    -- Indicators and displays
    has_indicator_ref VARCHAR(255), -- HMI route status indicator
    has_signal_indicator_ref VARCHAR(255), -- additional signal indicator

    -- Non-replacement sections (TVD sections that don't cause signal closure)
    non_replacement_tvd_sections JSONB, -- array of TVD section references

    -- Entry timing
    entry_detection_delay INTERVAL,
    approach_locking_distance_meters NUMERIC(6,2),

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(route_object_id),
    INDEX idx_route_entries_refers_to (refers_to_railml_id),
    INDEX idx_route_entries_type (refers_to_type)
);

COMMENT ON TABLE route_entries IS 'Route entry points (source: interlocking3.xsd RouteEntry)';

-- Route exits table
CREATE TABLE route_exits (
    id BIGSERIAL PRIMARY KEY,
    route_object_id BIGINT NOT NULL REFERENCES route_objects(id) ON DELETE CASCADE,

    -- Exit point reference
    refers_to_railml_id VARCHAR(255) NOT NULL, -- signal, buffer_stop, track_end
    refers_to_type VARCHAR(100),

    -- End of track handling
    end_of_track_type_id INTEGER REFERENCES enum_end_of_track_type(id),

    -- Indicators
    has_indicator_ref VARCHAR(255), -- HMI route status indicator

    -- Danger points (references to dangerous locations)
    danger_points JSONB, -- array of danger point references

    -- Exit timing and release
    exit_detection_delay INTERVAL,
    automatic_release_enabled BOOLEAN DEFAULT TRUE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(route_object_id),
    INDEX idx_route_exits_refers_to (refers_to_railml_id),
    INDEX idx_route_exits_type (refers_to_type),
    INDEX idx_route_exits_track_type (end_of_track_type_id)
);

COMMENT ON TABLE route_exits IS 'Route exit points (source: interlocking3.xsd RouteExit)';

-- ============================================================================
-- ROUTE RELATIONSHIPS AND DEPENDENCIES
-- ============================================================================

-- Route to route relationships
CREATE TABLE route_relations (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Related routes
    source_route_ref VARCHAR(255) NOT NULL,
    target_route_ref VARCHAR(255) NOT NULL,

    -- Relationship type
    relation_type VARCHAR(100) NOT NULL, -- follows, excludes, requires, enables

    -- Relationship parameters
    minimum_time_gap INTERVAL,
    maximum_time_gap INTERVAL,
    condition_requirements JSONB, -- conditions that must be met

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_route_relations_source (source_route_ref),
    INDEX idx_route_relations_target (target_route_ref),
    INDEX idx_route_relations_type (relation_type)
);

COMMENT ON TABLE route_relations IS 'Relationships between routes (source: interlocking3.xsd RouteRelation)';

-- Conflicting routes table
CREATE TABLE conflicting_routes (
    id BIGSERIAL PRIMARY KEY,
    route_object_id BIGINT NOT NULL REFERENCES route_objects(id) ON DELETE CASCADE,

    -- Route that is affected by conflicts
    refers_to_route_ref VARCHAR(255) NOT NULL,

    -- Routes that cause conflicts
    conflicting_route_refs JSONB NOT NULL, -- array of conflicting route references

    -- Conflict analysis
    conflict_analysis_date DATE,
    conflict_resolution_method VARCHAR(100),

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(route_object_id),
    INDEX idx_conflicting_routes_refers_to (refers_to_route_ref)
);

COMMENT ON TABLE conflicting_routes IS 'Route conflict definitions (source: interlocking3.xsd ConflictingRoute)';

-- Conflict reasons table (detailed reasons for each conflict)
CREATE TABLE conflict_reasons (
    id BIGSERIAL PRIMARY KEY,
    conflicting_route_id BIGINT NOT NULL REFERENCES conflicting_routes(id) ON DELETE CASCADE,

    -- Conflict details
    conflicting_route_ref VARCHAR(255) NOT NULL, -- specific route causing this conflict
    conflict_type_id INTEGER NOT NULL REFERENCES enum_route_conflict_type(id),

    -- Conflict location and details
    conflict_location_description TEXT,
    conflicting_elements JSONB, -- array of track elements in conflict

    -- Resolution options
    resolution_possible BOOLEAN DEFAULT TRUE,
    resolution_method VARCHAR(255),
    resolution_cost_estimate NUMERIC(10,2),

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_conflict_reasons_route (conflicting_route_id),
    INDEX idx_conflict_reasons_type (conflict_type_id),
    INDEX idx_conflict_reasons_resolvable (resolution_possible)
);

COMMENT ON TABLE conflict_reasons IS 'Detailed reasons for route conflicts (source: interlocking3.xsd ConflictReason)';

-- ============================================================================
-- ROUTE SEQUENCES AND COMBINED ROUTES
-- ============================================================================

-- Route sequences table
CREATE TABLE route_sequences (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Sequence identification
    sequence_name VARCHAR(255),
    sequence_purpose TEXT,

    -- Sequence composition (ordered list of routes)
    route_sequence JSONB NOT NULL, -- ordered array of route references

    -- Sequence execution
    automatic_progression BOOLEAN DEFAULT FALSE,
    progression_conditions JSONB, -- conditions for automatic progression
    total_sequence_time INTERVAL,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_route_sequences_name (sequence_name),
    INDEX idx_route_sequences_automatic (automatic_progression)
);

COMMENT ON TABLE route_sequences IS 'Sequences of routes defining paths between distant points (source: interlocking3.xsd RouteSequences)';

-- Combined routes table
CREATE TABLE combined_routes (
    id BIGSERIAL PRIMARY KEY,
    route_object_id BIGINT NOT NULL REFERENCES route_objects(id) ON DELETE CASCADE,

    -- Combined route identification
    combined_route_name VARCHAR(255),
    combination_purpose TEXT,

    -- Component routes
    component_routes JSONB NOT NULL, -- array of route references that form this combined route

    -- Combined route properties
    total_length_meters NUMERIC(8,2),
    combined_execution_time INTERVAL,
    requires_coordination BOOLEAN DEFAULT TRUE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(route_object_id),
    INDEX idx_combined_routes_name (combined_route_name),
    INDEX idx_combined_routes_coordination (requires_coordination)
);

COMMENT ON TABLE combined_routes IS 'Combined routes spanning multiple individual routes (source: interlocking3.xsd CombinedRoute)';

-- ============================================================================
-- ROUTE ACTIVATION AND RELEASE
-- ============================================================================

-- Route activation sections
CREATE TABLE route_activation_sections (
    id BIGSERIAL PRIMARY KEY,

    -- Route reference
    route_id BIGINT NOT NULL REFERENCES routes(id) ON DELETE CASCADE,

    -- Activation section details
    section_name VARCHAR(255),
    activation_point_ref VARCHAR(255) NOT NULL, -- track circuit, axle counter, etc.
    activation_distance_meters NUMERIC(6,2),

    -- Activation behavior
    automatic_activation BOOLEAN DEFAULT FALSE,
    activation_conditions JSONB, -- conditions for activation
    activation_delay INTERVAL,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_route_activation_route (route_id),
    INDEX idx_route_activation_point (activation_point_ref),
    INDEX idx_route_activation_automatic (automatic_activation)
);

COMMENT ON TABLE route_activation_sections IS 'Route activation sections and conditions (source: interlocking3.xsd RouteActivationSection)';

-- Route release groups
CREATE TABLE route_release_groups (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Release group identification
    group_name VARCHAR(255),
    release_direction VARCHAR(50), -- ahead, rear, both

    -- Group members (partial routes)
    member_partial_routes JSONB NOT NULL, -- array of partial route references

    -- Release conditions
    release_trigger_type VARCHAR(100), -- time_based, train_passage, manual
    release_conditions JSONB,
    release_delay INTERVAL,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_route_release_groups_name (group_name),
    INDEX idx_route_release_groups_direction (release_direction),
    INDEX idx_route_release_groups_trigger (release_trigger_type)
);

COMMENT ON TABLE route_release_groups IS 'Route release groups for coordinated releasing (source: interlocking3.xsd RouteReleaseGroup)';

-- Grant appropriate permissions
GRANT SELECT ON ALL TABLES IN SCHEMA railml_interlocking TO PUBLIC;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA railml_interlocking TO PUBLIC;

-- ============================================================================
-- COMPLETION
-- ============================================================================

-- Migration completion log
INSERT INTO migration_log (migration_name, executed_at, description)
VALUES ('025_routes_and_dependencies.sql', NOW(), 'Created routes, route dependencies, conflicts, sequences, and activation/release mechanisms');