-- Topology and Network Tables for RailML 3.3 Infrastructure
-- This migration creates the core topology and network structure tables
-- Based on RailTopoModel and infrastructure topology definitions

SET search_path TO railml_infrastructure, public;

-- ============================================================================
-- NETWORK STRUCTURE TABLES
-- ============================================================================

-- Networks (top-level network containers)
CREATE TABLE networks (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES base_elements(id) ON DELETE CASCADE,

    -- Network properties
    description_level VARCHAR(20) REFERENCES enum_description_level(code),

    UNIQUE(base_element_id)
);

COMMENT ON TABLE networks IS 'Railway networks (source: infrastructure3.xsd Network)';

-- Network hierarchy relationships
CREATE TABLE network_relationships (
    id BIGSERIAL PRIMARY KEY,
    parent_network_id BIGINT NOT NULL REFERENCES networks(id) ON DELETE CASCADE,
    child_network_id BIGINT NOT NULL REFERENCES networks(id) ON DELETE CASCADE,

    relationship_type_id BIGINT REFERENCES enum_relationship_type(id),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(parent_network_id, child_network_id)
);

COMMENT ON TABLE network_relationships IS 'Hierarchical relationships between networks';

-- ============================================================================
-- NET ELEMENTS (TOPOLOGY BACKBONE)
-- ============================================================================

-- Net elements (base topology elements)
CREATE TABLE net_elements (
    id BIGSERIAL PRIMARY KEY,
    rtm_entity_id BIGINT NOT NULL REFERENCES rtm_located_net_entities(id) ON DELETE CASCADE,

    -- Network reference
    network_id BIGINT NOT NULL REFERENCES networks(id) ON DELETE CASCADE,

    -- Element properties
    element_length DECIMAL(15, 3),
    length_units VARCHAR(20) DEFAULT 'metres' CHECK (length_units IN ('metres', 'miles')),

    -- Topology properties
    is_border BOOLEAN DEFAULT FALSE,

    UNIQUE(rtm_entity_id)
);

COMMENT ON TABLE net_elements IS 'Network elements - backbone of railway topology (source: infrastructure3.xsd NetElement)';
COMMENT ON COLUMN net_elements.element_length IS 'Length of the network element';

-- Net element references (for relationships)
CREATE TABLE net_element_refs (
    id BIGSERIAL PRIMARY KEY,
    source_element_id BIGINT NOT NULL REFERENCES net_elements(id) ON DELETE CASCADE,
    target_element_ref VARCHAR(255) NOT NULL,

    -- Reference context
    reference_type_id BIGINT REFERENCES enum_reference_type(id),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE net_element_refs IS 'References between network elements';

-- ============================================================================
-- NET CONNECTORS (CONNECTION POINTS)
-- ============================================================================

-- Net connectors (connection points between elements)
CREATE TABLE net_connectors (
    id BIGSERIAL PRIMARY KEY,
    rtm_entity_id BIGINT NOT NULL REFERENCES rtm_located_net_entities(id) ON DELETE CASCADE,

    -- Network reference
    network_id BIGINT NOT NULL REFERENCES networks(id) ON DELETE CASCADE,

    -- Connector properties
    connector_type_id BIGINT REFERENCES enum_connector_type(id),

    UNIQUE(rtm_entity_id)
);

COMMENT ON TABLE net_connectors IS 'Network connectors - connection points between elements (source: infrastructure3.xsd NetConnector)';

-- Net connector relations (defines how connectors connect elements)
CREATE TABLE net_connector_relations (
    id BIGSERIAL PRIMARY KEY,
    connector_id BIGINT NOT NULL REFERENCES net_connectors(id) ON DELETE CASCADE,

    element_a_ref VARCHAR(255),
    element_b_ref VARCHAR(255),

    -- Navigation properties
    navigability VARCHAR(20) REFERENCES enum_navigability(code),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE net_connector_relations IS 'Relations between connectors and elements (source: infrastructure3.xsd NetConnectorRelation)';

-- ============================================================================
-- NET RELATIONS (LOGICAL RELATIONSHIPS)
-- ============================================================================

-- Net relations (logical relationships between elements)
CREATE TABLE net_relations (
    id BIGSERIAL PRIMARY KEY,
    rtm_entity_id BIGINT NOT NULL REFERENCES rtm_located_net_entities(id) ON DELETE CASCADE,

    -- Network reference
    network_id BIGINT NOT NULL REFERENCES networks(id) ON DELETE CASCADE,

    -- Relation properties
    relation_type_id BIGINT REFERENCES enum_relation_type(id),

    -- Referenced elements
    element_a_ref VARCHAR(255),
    element_b_ref VARCHAR(255),

    -- Navigation properties
    navigability VARCHAR(20) REFERENCES enum_navigability(code),

    UNIQUE(rtm_entity_id)
);

COMMENT ON TABLE net_relations IS 'Logical relations between network elements (source: infrastructure3.xsd NetRelation)';

-- ============================================================================
-- POSITIONING SYSTEMS
-- ============================================================================

-- Linear positioning systems
CREATE TABLE positioning_systems (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES base_elements(id) ON DELETE CASCADE,

    -- Network reference
    network_id BIGINT NOT NULL REFERENCES networks(id) ON DELETE CASCADE,

    -- System properties
    units VARCHAR(20) REFERENCES enum_lrs_method(code),
    start_measure DECIMAL(15, 3),
    end_measure DECIMAL(15, 3),

    -- Reference to base line
    base_net_element_ref VARCHAR(255),

    UNIQUE(base_element_id)
);

COMMENT ON TABLE positioning_systems IS 'Linear positioning systems for network elements';

-- Mileage changes (where positioning system values change)
CREATE TABLE mileage_changes (
    id BIGSERIAL PRIMARY KEY,
    infrastructure_entity_id BIGINT NOT NULL REFERENCES infrastructure_entities(id) ON DELETE CASCADE,

    -- Positioning system reference
    positioning_system_id BIGINT NOT NULL REFERENCES positioning_systems(id) ON DELETE CASCADE,

    -- Change properties
    change_type_id BIGINT REFERENCES enum_change_type(id),
    abs_pos DECIMAL(15, 3),
    old_pos DECIMAL(15, 3),
    new_pos DECIMAL(15, 3),

    -- Units
    units VARCHAR(20) DEFAULT 'metres' CHECK (units IN ('metres', 'miles')),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE mileage_changes IS 'Mileage changes in positioning systems (source: infrastructure3.xsd MileageChange)';

-- ============================================================================
-- TRAVEL PATHS
-- ============================================================================

-- Net travel paths (defined routes through the network)
CREATE TABLE net_travel_paths (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES base_elements(id) ON DELETE CASCADE,

    -- Network reference
    network_id BIGINT NOT NULL REFERENCES networks(id) ON DELETE CASCADE,

    -- Path properties
    path_length DECIMAL(15, 3),
    length_units VARCHAR(20) DEFAULT 'metres' CHECK (length_units IN ('metres', 'miles')),

    -- Usage information
    usage_type_id BIGINT REFERENCES enum_usage_type(id),

    UNIQUE(base_element_id)
);

COMMENT ON TABLE net_travel_paths IS 'Defined travel paths through the network (source: infrastructure3.xsd NetTravelPath)';

-- Travel path element sequence
CREATE TABLE travel_path_elements (
    id BIGSERIAL PRIMARY KEY,
    travel_path_id BIGINT NOT NULL REFERENCES net_travel_paths(id) ON DELETE CASCADE,

    -- Element reference
    net_element_ref VARCHAR(255) NOT NULL,

    -- Sequence information
    sequence_order INTEGER NOT NULL,

    -- Direction information
    application_direction VARCHAR(20) REFERENCES enum_application_direction(code),

    -- Position information
    start_intrinsic_coord DECIMAL(10, 9) CHECK (start_intrinsic_coord >= 0 AND start_intrinsic_coord <= 1),
    end_intrinsic_coord DECIMAL(10, 9) CHECK (end_intrinsic_coord >= 0 AND end_intrinsic_coord <= 1),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(travel_path_id, sequence_order)
);

COMMENT ON TABLE travel_path_elements IS 'Sequence of elements in a travel path';

-- ============================================================================
-- GEOMETRY SUPPORT TABLES
-- ============================================================================

-- Geometry points (specific coordinate points)
CREATE TABLE geometry_points (
    id BIGSERIAL PRIMARY KEY,
    infrastructure_entity_id BIGINT NOT NULL REFERENCES infrastructure_entities(id) ON DELETE CASCADE,

    -- Coordinates (not using PostGIS as per requirements)
    longitude DECIMAL(11, 8),
    latitude DECIMAL(11, 8),
    elevation DECIMAL(10, 3),

    -- Reference system
    coordinate_system VARCHAR(100),

    -- Position on element
    intrinsic_coord DECIMAL(10, 9) CHECK (intrinsic_coord >= 0 AND intrinsic_coord <= 1),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE geometry_points IS 'Geometry points for precise positioning (source: infrastructure3.xsd GeometryPoint)';

-- Horizontal curves (curvature information)
CREATE TABLE horizontal_curves (
    id BIGSERIAL PRIMARY KEY,
    infrastructure_entity_id BIGINT NOT NULL REFERENCES infrastructure_entities(id) ON DELETE CASCADE,

    -- Curve properties
    curve_type_id BIGINT REFERENCES enum_curve_type(id),
    radius DECIMAL(15, 3),

    -- Position information
    start_intrinsic_coord DECIMAL(10, 9) CHECK (start_intrinsic_coord >= 0 AND start_intrinsic_coord <= 1),
    end_intrinsic_coord DECIMAL(10, 9) CHECK (end_intrinsic_coord >= 0 AND end_intrinsic_coord <= 1),

    -- Transition properties
    transition_start DECIMAL(15, 3),
    transition_end DECIMAL(15, 3),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE horizontal_curves IS 'Horizontal curvature information (source: infrastructure3.xsd HorizontalCurve)';

-- Gradient curves (elevation changes)
CREATE TABLE gradient_curves (
    id BIGSERIAL PRIMARY KEY,
    infrastructure_entity_id BIGINT NOT NULL REFERENCES infrastructure_entities(id) ON DELETE CASCADE,

    -- Gradient properties
    curve_type_id BIGINT REFERENCES enum_curve_type(id),
    gradient_value DECIMAL(10, 6), -- Per mille

    -- Position information
    start_intrinsic_coord DECIMAL(10, 9) CHECK (start_intrinsic_coord >= 0 AND start_intrinsic_coord <= 1),
    end_intrinsic_coord DECIMAL(10, 9) CHECK (end_intrinsic_coord >= 0 AND end_intrinsic_coord <= 1),

    -- Length information
    curve_length DECIMAL(15, 3),
    length_units VARCHAR(20) DEFAULT 'metres' CHECK (length_units IN ('metres', 'miles')),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE gradient_curves IS 'Gradient/elevation curves (source: infrastructure3.xsd GradientCurve)';

-- ============================================================================
-- BORDERS AND BOUNDARIES
-- ============================================================================

-- Borders (boundaries between different areas/systems)
CREATE TABLE borders (
    id BIGSERIAL PRIMARY KEY,
    infrastructure_entity_id BIGINT NOT NULL REFERENCES infrastructure_entities(id) ON DELETE CASCADE,

    -- Border properties
    border_type VARCHAR(50) REFERENCES enum_border_type(code),

    -- Border identification
    border_designation VARCHAR(255),

    -- Related infrastructure elements
    marked_by_elements JSONB, -- Array of element references

    UNIQUE(infrastructure_entity_id)
);

COMMENT ON TABLE borders IS 'Borders and boundaries in the infrastructure (source: infrastructure3.xsd Border)';

-- ============================================================================
-- GENERIC AREAS
-- ============================================================================

-- Generic areas (areal locations within topology)
CREATE TABLE generic_areas (
    id BIGSERIAL PRIMARY KEY,
    infrastructure_entity_id BIGINT NOT NULL REFERENCES infrastructure_entities(id) ON DELETE CASCADE,

    -- Area properties
    area_type_id BIGINT REFERENCES enum_area_type(id),

    -- Geometry definition (as JSONB for flexibility)
    area_geometry JSONB,

    -- Limited by infrastructure elements
    limited_by_elements JSONB, -- Array of element references

    UNIQUE(infrastructure_entity_id)
);

COMMENT ON TABLE generic_areas IS 'Generic areal locations within topology (source: infrastructure3.xsd GenericArea)';

-- ============================================================================
-- INDEXES FOR TOPOLOGY AND NETWORK TABLES
-- ============================================================================

-- Network indexes
CREATE INDEX idx_networks_base_element ON networks(base_element_id);
CREATE INDEX idx_network_relationships_parent ON network_relationships(parent_network_id);
CREATE INDEX idx_network_relationships_child ON network_relationships(child_network_id);

-- Net element indexes
CREATE INDEX idx_net_elements_network ON net_elements(network_id);
CREATE INDEX idx_net_elements_rtm_entity ON net_elements(rtm_entity_id);
CREATE INDEX idx_net_element_refs_source ON net_element_refs(source_element_id);
CREATE INDEX idx_net_element_refs_target ON net_element_refs(target_element_ref);

-- Net connector indexes
CREATE INDEX idx_net_connectors_network ON net_connectors(network_id);
CREATE INDEX idx_net_connectors_rtm_entity ON net_connectors(rtm_entity_id);
CREATE INDEX idx_net_connector_relations_connector ON net_connector_relations(connector_id);

-- Net relation indexes
CREATE INDEX idx_net_relations_network ON net_relations(network_id);
CREATE INDEX idx_net_relations_rtm_entity ON net_relations(rtm_entity_id);
CREATE INDEX idx_net_relations_element_a ON net_relations(element_a_ref);
CREATE INDEX idx_net_relations_element_b ON net_relations(element_b_ref);

-- Positioning system indexes
CREATE INDEX idx_positioning_systems_network ON positioning_systems(network_id);
CREATE INDEX idx_positioning_systems_base_element ON positioning_systems(base_element_id);
CREATE INDEX idx_mileage_changes_positioning_system ON mileage_changes(positioning_system_id);
CREATE INDEX idx_mileage_changes_infrastructure_entity ON mileage_changes(infrastructure_entity_id);

-- Travel path indexes
CREATE INDEX idx_net_travel_paths_network ON net_travel_paths(network_id);
CREATE INDEX idx_net_travel_paths_base_element ON net_travel_paths(base_element_id);
CREATE INDEX idx_travel_path_elements_path ON travel_path_elements(travel_path_id);
CREATE INDEX idx_travel_path_elements_sequence ON travel_path_elements(travel_path_id, sequence_order);

-- Geometry indexes
CREATE INDEX idx_geometry_points_entity ON geometry_points(infrastructure_entity_id);
CREATE INDEX idx_geometry_points_coords ON geometry_points(longitude, latitude);
CREATE INDEX idx_horizontal_curves_entity ON horizontal_curves(infrastructure_entity_id);
CREATE INDEX idx_gradient_curves_entity ON gradient_curves(infrastructure_entity_id);

-- Border and area indexes
CREATE INDEX idx_borders_entity ON borders(infrastructure_entity_id);
CREATE INDEX idx_borders_type ON borders(border_type);
CREATE INDEX idx_generic_areas_entity ON generic_areas(infrastructure_entity_id);