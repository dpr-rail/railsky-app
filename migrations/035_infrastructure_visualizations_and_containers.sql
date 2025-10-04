-- RailML 3.3 Visualizations Module - Infrastructure Visualizations and Containers
-- This migration creates the infrastructure visualization tables and container structures
-- Source: visualizations3.xsd

SET search_path TO railml_visualizations, public;

-- ============================================================================
-- INFRASTRUCTURE VISUALIZATION TABLE
-- ============================================================================

-- Main table for infrastructure visualizations
CREATE TABLE infrastructure_visualizations (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES visualization_base_elements(id) ON DELETE CASCADE,

    -- Visualization properties
    title VARCHAR(255),
    description TEXT,
    scale_ratio VARCHAR(50),

    -- Positioning system reference (optional)
    positioning_system_ref VARCHAR(255),

    -- Display properties
    default_zoom_level INTEGER,
    min_zoom_level INTEGER DEFAULT 1,
    max_zoom_level INTEGER DEFAULT 20,

    -- Viewport/bounds (using simple coordinates)
    viewport_min_x DECIMAL(15,6),
    viewport_min_y DECIMAL(15,6),
    viewport_max_x DECIMAL(15,6),
    viewport_max_y DECIMAL(15,6),

    -- Visualization metadata
    creation_date DATE,
    last_modified_date DATE,
    version VARCHAR(50),
    author VARCHAR(100),

    -- Status and visibility
    is_active BOOLEAN DEFAULT TRUE,
    is_public BOOLEAN DEFAULT FALSE,
    publication_status VARCHAR(50) DEFAULT 'draft',

    -- Extension attributes
    additional_attributes JSONB,

    -- Administrative
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    CONSTRAINT iv_unique_base_element UNIQUE (base_element_id),
    CONSTRAINT iv_zoom_levels_check CHECK (
        min_zoom_level >= 1 AND
        max_zoom_level <= 50 AND
        (default_zoom_level IS NULL OR (default_zoom_level >= min_zoom_level AND default_zoom_level <= max_zoom_level))
    ),
    CONSTRAINT iv_viewport_check CHECK (
        (viewport_min_x IS NULL AND viewport_min_y IS NULL AND viewport_max_x IS NULL AND viewport_max_y IS NULL) OR
        (viewport_min_x IS NOT NULL AND viewport_min_y IS NOT NULL AND viewport_max_x IS NOT NULL AND viewport_max_y IS NOT NULL AND
         viewport_min_x < viewport_max_x AND viewport_min_y < viewport_max_y)
    ),
    CONSTRAINT iv_publication_status_check CHECK (publication_status IN ('draft', 'review', 'published', 'archived'))
);

COMMENT ON TABLE infrastructure_visualizations IS 'Main infrastructure visualization definitions (source: visualizations3.xsd)';

-- ============================================================================
-- INFRASTRUCTURE VISUALIZATION PROJECTION ASSOCIATIONS
-- ============================================================================

-- Association table for infrastructure visualizations and their element projections
CREATE TABLE infrastructure_visualization_projections (
    id BIGSERIAL PRIMARY KEY,
    infrastructure_visualization_id BIGINT NOT NULL REFERENCES infrastructure_visualizations(id) ON DELETE CASCADE,
    element_projection_id BIGINT NOT NULL REFERENCES element_projections(id) ON DELETE CASCADE,

    -- Display properties for this projection in this visualization
    is_visible BOOLEAN DEFAULT TRUE,
    display_order INTEGER,
    layer_name VARCHAR(100),

    -- Visual styling (basic properties, more complex styling could be in separate tables)
    stroke_color VARCHAR(7), -- Hex color
    stroke_width DECIMAL(5,2),
    fill_color VARCHAR(7), -- Hex color
    fill_opacity DECIMAL(3,2),

    -- Zoom level visibility
    min_visible_zoom INTEGER,
    max_visible_zoom INTEGER,

    -- Label settings
    show_label BOOLEAN DEFAULT FALSE,
    label_text VARCHAR(255),
    label_position VARCHAR(20), -- e.g., 'center', 'top', 'bottom', 'left', 'right'

    -- Additional styling attributes
    additional_attributes JSONB,

    -- Administrative
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    CONSTRAINT ivp_unique_visualization_projection UNIQUE (infrastructure_visualization_id, element_projection_id),
    CONSTRAINT ivp_display_order_positive CHECK (display_order IS NULL OR display_order > 0),
    CONSTRAINT ivp_fill_opacity_range CHECK (fill_opacity IS NULL OR (fill_opacity >= 0 AND fill_opacity <= 1)),
    CONSTRAINT ivp_stroke_width_positive CHECK (stroke_width IS NULL OR stroke_width > 0),
    CONSTRAINT ivp_zoom_range_check CHECK (
        (min_visible_zoom IS NULL OR min_visible_zoom >= 1) AND
        (max_visible_zoom IS NULL OR max_visible_zoom <= 50) AND
        (min_visible_zoom IS NULL OR max_visible_zoom IS NULL OR min_visible_zoom <= max_visible_zoom)
    ),
    CONSTRAINT ivp_label_position_check CHECK (
        label_position IS NULL OR
        label_position IN ('center', 'top', 'bottom', 'left', 'right', 'top-left', 'top-right', 'bottom-left', 'bottom-right')
    )
);

COMMENT ON TABLE infrastructure_visualization_projections IS 'Association between infrastructure visualizations and element projections with display properties (source: visualizations3.xsd)';

-- ============================================================================
-- INFRASTRUCTURE VISUALIZATIONS CONTAINER
-- ============================================================================

-- Container table for grouping infrastructure visualizations
CREATE TABLE infrastructure_visualizations_containers (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,

    -- Container metadata
    version VARCHAR(50),
    created_by VARCHAR(100),
    creation_date DATE DEFAULT CURRENT_DATE,

    -- Container properties
    default_visualization_id BIGINT REFERENCES infrastructure_visualizations(id),
    is_active BOOLEAN DEFAULT TRUE,

    -- Extension attributes
    additional_attributes JSONB,

    -- Administrative
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE infrastructure_visualizations_containers IS 'Container for grouping infrastructure visualizations (source: visualizations3.xsd)';

-- ============================================================================
-- VISUALIZATIONS ROOT CONTAINER
-- ============================================================================

-- Root container table for the visualizations module
CREATE TABLE visualizations_containers (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL DEFAULT 'RailML Visualizations',
    description TEXT,

    -- Container metadata
    version VARCHAR(50) DEFAULT '3.3',
    schema_version VARCHAR(50) DEFAULT '3.3',

    -- Container properties
    default_infrastructure_visualizations_container_id BIGINT REFERENCES infrastructure_visualizations_containers(id),
    is_active BOOLEAN DEFAULT TRUE,

    -- Extension attributes
    additional_attributes JSONB,

    -- Administrative
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE visualizations_containers IS 'Root container for all visualization elements (source: visualizations3.xsd)';

-- ============================================================================
-- ASSOCIATION TABLES
-- ============================================================================

-- Association between containers and infrastructure visualizations
CREATE TABLE container_infrastructure_visualizations (
    id BIGSERIAL PRIMARY KEY,
    container_id BIGINT NOT NULL REFERENCES infrastructure_visualizations_containers(id) ON DELETE CASCADE,
    infrastructure_visualization_id BIGINT NOT NULL REFERENCES infrastructure_visualizations(id) ON DELETE CASCADE,

    -- Association properties
    display_order INTEGER,
    is_active BOOLEAN DEFAULT TRUE,

    -- Administrative
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    CONSTRAINT civ_unique_container_visualization UNIQUE (container_id, infrastructure_visualization_id),
    CONSTRAINT civ_display_order_positive CHECK (display_order IS NULL OR display_order > 0)
);

COMMENT ON TABLE container_infrastructure_visualizations IS 'Association between containers and infrastructure visualizations (source: visualizations3.xsd)';

-- Association between root containers and infrastructure visualization containers
CREATE TABLE root_container_associations (
    id BIGSERIAL PRIMARY KEY,
    visualizations_container_id BIGINT NOT NULL REFERENCES visualizations_containers(id) ON DELETE CASCADE,
    infrastructure_visualizations_container_id BIGINT NOT NULL REFERENCES infrastructure_visualizations_containers(id) ON DELETE CASCADE,

    -- Association properties
    display_order INTEGER,
    is_active BOOLEAN DEFAULT TRUE,

    -- Administrative
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    CONSTRAINT rca_unique_association UNIQUE (visualizations_container_id, infrastructure_visualizations_container_id),
    CONSTRAINT rca_display_order_positive CHECK (display_order IS NULL OR display_order > 0)
);

COMMENT ON TABLE root_container_associations IS 'Association between root containers and infrastructure visualization containers (source: visualizations3.xsd)';

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Infrastructure visualizations indexes
CREATE INDEX idx_iv_base_element ON infrastructure_visualizations(base_element_id);
CREATE INDEX idx_iv_positioning_system ON infrastructure_visualizations(positioning_system_ref);
CREATE INDEX idx_iv_zoom_levels ON infrastructure_visualizations(default_zoom_level, min_zoom_level, max_zoom_level);
CREATE INDEX idx_iv_viewport ON infrastructure_visualizations(viewport_min_x, viewport_min_y, viewport_max_x, viewport_max_y);
CREATE INDEX idx_iv_status ON infrastructure_visualizations(is_active, publication_status);
CREATE INDEX idx_iv_additional_attributes ON infrastructure_visualizations USING GIN(additional_attributes);

-- Infrastructure visualization projections indexes
CREATE INDEX idx_ivp_infrastructure_visualization ON infrastructure_visualization_projections(infrastructure_visualization_id);
CREATE INDEX idx_ivp_element_projection ON infrastructure_visualization_projections(element_projection_id);
CREATE INDEX idx_ivp_display_order ON infrastructure_visualization_projections(infrastructure_visualization_id, display_order);
CREATE INDEX idx_ivp_visibility ON infrastructure_visualization_projections(is_visible, min_visible_zoom, max_visible_zoom);
CREATE INDEX idx_ivp_layer ON infrastructure_visualization_projections(layer_name);

-- Container indexes
CREATE INDEX idx_ivc_default_visualization ON infrastructure_visualizations_containers(default_visualization_id);
CREATE INDEX idx_ivc_status ON infrastructure_visualizations_containers(is_active);
CREATE INDEX idx_vc_default_container ON visualizations_containers(default_infrastructure_visualizations_container_id);

-- Association indexes
CREATE INDEX idx_civ_container ON container_infrastructure_visualizations(container_id);
CREATE INDEX idx_civ_visualization ON container_infrastructure_visualizations(infrastructure_visualization_id);
CREATE INDEX idx_civ_display_order ON container_infrastructure_visualizations(container_id, display_order);
CREATE INDEX idx_rca_visualizations_container ON root_container_associations(visualizations_container_id);
CREATE INDEX idx_rca_infrastructure_container ON root_container_associations(infrastructure_visualizations_container_id);

-- ============================================================================
-- UPDATE TRIGGERS
-- ============================================================================

-- Trigger for infrastructure visualizations
CREATE TRIGGER trigger_iv_updated_at
    BEFORE UPDATE ON infrastructure_visualizations
    FOR EACH ROW EXECUTE FUNCTION update_visualization_timestamp();

-- Trigger for containers
CREATE TRIGGER trigger_ivc_updated_at
    BEFORE UPDATE ON infrastructure_visualizations_containers
    FOR EACH ROW EXECUTE FUNCTION update_visualization_timestamp();

CREATE TRIGGER trigger_vc_updated_at
    BEFORE UPDATE ON visualizations_containers
    FOR EACH ROW EXECUTE FUNCTION update_visualization_timestamp();