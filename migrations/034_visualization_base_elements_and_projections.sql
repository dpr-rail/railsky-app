-- RailML 3.3 Visualizations Module - Base Elements and Projections
-- This migration creates the base visualization elements and projection tables
-- Source: visualizations3.xsd

SET search_path TO railml_visualizations, public;

-- ============================================================================
-- BASE VISUALIZATION ELEMENT TABLE
-- ============================================================================

-- Base table for all visualization elements (abstract base type)
CREATE TABLE visualization_base_elements (
    id BIGSERIAL PRIMARY KEY,
    railml_id VARCHAR(255) NOT NULL UNIQUE,

    -- Element type discriminator
    element_type VARCHAR(50) NOT NULL,

    -- Base attributes
    name VARCHAR(255),
    description TEXT,

    -- References to other systems (nullable for cross-module references)
    positioning_system_ref VARCHAR(255),

    -- Administrative information
    administrative_info_id BIGINT REFERENCES administrative_info(id),
    validity_period_id BIGINT REFERENCES validity_period(id),

    -- Flexible attribute storage for varying properties
    additional_attributes JSONB,

    -- Audit trail
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    CONSTRAINT vbe_element_type_check CHECK (element_type IN (
        'infrastructure_visualization',
        'element_projection',
        'element_projection_symbol'
    ))
);

COMMENT ON TABLE visualization_base_elements IS 'Base table for all visualization elements using inheritance pattern (source: visualizations3.xsd)';

-- Indexes for base element table
CREATE INDEX idx_vbe_railml_id ON visualization_base_elements(railml_id);
CREATE INDEX idx_vbe_element_type ON visualization_base_elements(element_type);
CREATE INDEX idx_vbe_positioning_system ON visualization_base_elements(positioning_system_ref);
CREATE INDEX idx_vbe_additional_attributes ON visualization_base_elements USING GIN(additional_attributes);

-- ============================================================================
-- ELEMENT PROJECTION BASE TABLE
-- ============================================================================

-- Base table for all element projections
CREATE TABLE element_projections (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES visualization_base_elements(id) ON DELETE CASCADE,

    -- Projection type discriminator
    projection_type_id INTEGER NOT NULL REFERENCES enum_projection_type(id),

    -- Required reference to infrastructure element
    refers_to_element VARCHAR(255) NOT NULL,

    -- Projection-specific properties stored as JSONB for flexibility
    projection_properties JSONB,

    -- Administrative
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    CONSTRAINT ep_unique_base_element UNIQUE (base_element_id)
);

COMMENT ON TABLE element_projections IS 'Base table for all element projections with type discrimination (source: visualizations3.xsd)';

-- Indexes for element projections
CREATE INDEX idx_ep_base_element ON element_projections(base_element_id);
CREATE INDEX idx_ep_projection_type ON element_projections(projection_type_id);
CREATE INDEX idx_ep_refers_to_element ON element_projections(refers_to_element);
CREATE INDEX idx_ep_projection_properties ON element_projections USING GIN(projection_properties);

-- ============================================================================
-- SPOT PROJECTION EXTENSION TABLE
-- ============================================================================

-- Extension table for spot projections (1 coordinate)
CREATE TABLE spot_projections (
    id BIGSERIAL PRIMARY KEY,
    element_projection_id BIGINT NOT NULL REFERENCES element_projections(id) ON DELETE CASCADE,

    -- Single coordinate reference (will be linked via projection_coordinates table)
    coordinate_id BIGINT,

    -- Extension-specific attributes
    additional_attributes JSONB,

    CONSTRAINT sp_unique_element_projection UNIQUE (element_projection_id)
);

COMMENT ON TABLE spot_projections IS 'Extension table for spot projections (1 coordinate) (source: visualizations3.xsd)';

-- ============================================================================
-- LINEAR PROJECTION EXTENSION TABLE
-- ============================================================================

-- Extension table for linear projections (2+ coordinates)
CREATE TABLE linear_projections (
    id BIGSERIAL PRIMARY KEY,
    element_projection_id BIGINT NOT NULL REFERENCES element_projections(id) ON DELETE CASCADE,

    -- Linear-specific properties
    total_length_m DECIMAL(10,3),
    is_closed BOOLEAN DEFAULT FALSE,

    -- Extension-specific attributes
    additional_attributes JSONB,

    CONSTRAINT lp_unique_element_projection UNIQUE (element_projection_id)
);

COMMENT ON TABLE linear_projections IS 'Extension table for linear projections (2+ coordinates) (source: visualizations3.xsd)';

-- ============================================================================
-- AREA PROJECTION EXTENSION TABLE
-- ============================================================================

-- Extension table for area projections (3+ coordinates, closed polygon)
CREATE TABLE area_projections (
    id BIGSERIAL PRIMARY KEY,
    element_projection_id BIGINT NOT NULL REFERENCES element_projections(id) ON DELETE CASCADE,

    -- Area-specific properties
    area_m2 DECIMAL(12,3),
    perimeter_m DECIMAL(10,3),
    is_polygon_valid BOOLEAN DEFAULT TRUE,

    -- Extension-specific attributes
    additional_attributes JSONB,

    CONSTRAINT ap_unique_element_projection UNIQUE (element_projection_id)
);

COMMENT ON TABLE area_projections IS 'Extension table for area projections (3+ coordinates, closed polygon) (source: visualizations3.xsd)';

-- ============================================================================
-- ELLIPTICAL PROJECTION EXTENSION TABLE
-- ============================================================================

-- Extension table for elliptical projections (ellipse/circle)
CREATE TABLE elliptical_projections (
    id BIGSERIAL PRIMARY KEY,
    element_projection_id BIGINT NOT NULL REFERENCES element_projections(id) ON DELETE CASCADE,

    -- Center coordinate reference
    center_coordinate_id BIGINT,

    -- Ellipse dimensions (required attributes)
    long_axis_m DECIMAL(10,3) NOT NULL,
    short_axis_m DECIMAL(10,3) NOT NULL,

    -- Optional rotation
    turn_angle_deg DECIMAL(7,3) DEFAULT 0,

    -- Calculated properties
    area_m2 DECIMAL(12,3),
    circumference_m DECIMAL(10,3),

    -- Extension-specific attributes
    additional_attributes JSONB,

    CONSTRAINT ep_unique_element_projection UNIQUE (element_projection_id),
    CONSTRAINT ep_axes_positive CHECK (long_axis_m > 0 AND short_axis_m > 0),
    CONSTRAINT ep_long_axis_check CHECK (long_axis_m >= short_axis_m),
    CONSTRAINT ep_turn_angle_range CHECK (turn_angle_deg >= 0 AND turn_angle_deg < 360)
);

COMMENT ON TABLE elliptical_projections IS 'Extension table for elliptical projections (ellipse/circle) (source: visualizations3.xsd)';

-- ============================================================================
-- ELEMENT PROJECTION SYMBOL TABLE
-- ============================================================================

-- Table for element projection symbols
CREATE TABLE element_projection_symbols (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES visualization_base_elements(id) ON DELETE CASCADE,

    -- Parent element projection
    element_projection_id BIGINT REFERENCES element_projections(id) ON DELETE CASCADE,

    -- Symbol location coordinate
    location_coordinate_id BIGINT,

    -- Symbol properties
    external_icon_ref VARCHAR(500),
    orientation_id INTEGER REFERENCES enum_element_projection_symbol_orientation(id),

    -- Symbol display properties
    scale_factor DECIMAL(5,3) DEFAULT 1.0,
    rotation_override_deg DECIMAL(7,3),
    is_visible BOOLEAN DEFAULT TRUE,

    -- Extension-specific attributes
    additional_attributes JSONB,

    -- Administrative
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    CONSTRAINT eps_unique_base_element UNIQUE (base_element_id),
    CONSTRAINT eps_scale_factor_positive CHECK (scale_factor > 0),
    CONSTRAINT eps_rotation_range CHECK (rotation_override_deg IS NULL OR (rotation_override_deg >= 0 AND rotation_override_deg < 360))
);

COMMENT ON TABLE element_projection_symbols IS 'Symbols used for element projections with positioning and orientation (source: visualizations3.xsd)';

-- Indexes for element projection symbols
CREATE INDEX idx_eps_base_element ON element_projection_symbols(base_element_id);
CREATE INDEX idx_eps_element_projection ON element_projection_symbols(element_projection_id);
CREATE INDEX idx_eps_location_coordinate ON element_projection_symbols(location_coordinate_id);
CREATE INDEX idx_eps_orientation ON element_projection_symbols(orientation_id);
CREATE INDEX idx_eps_external_icon ON element_projection_symbols(external_icon_ref);

-- ============================================================================
-- UPDATE TRIGGERS
-- ============================================================================

-- Function to update the updated_at timestamp
CREATE OR REPLACE FUNCTION update_visualization_timestamp()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Trigger for visualization base elements
CREATE TRIGGER trigger_vbe_updated_at
    BEFORE UPDATE ON visualization_base_elements
    FOR EACH ROW EXECUTE FUNCTION update_visualization_timestamp();