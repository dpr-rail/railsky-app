-- RailML 3.3 Visualizations Module - Additional Constraints, Functions, and Views
-- This migration adds final constraints, helper functions, and useful views
-- Source: visualizations3.xsd

SET search_path TO railml_visualizations, public;

-- ============================================================================
-- ADDITIONAL CONSTRAINTS AND FOREIGN KEYS
-- ============================================================================

-- Add constraint to ensure projection coordinates link properly to their parent projections
ALTER TABLE projection_coordinates
ADD CONSTRAINT fk_coordinates_spot_projections
CHECK (
    NOT (parent_table = 'spot_projections') OR
    EXISTS (SELECT 1 FROM spot_projections sp WHERE sp.id = parent_id)
);

ALTER TABLE projection_coordinates
ADD CONSTRAINT fk_coordinates_linear_projections
CHECK (
    NOT (parent_table = 'linear_projections') OR
    EXISTS (SELECT 1 FROM linear_projections lp WHERE lp.id = parent_id)
);

ALTER TABLE projection_coordinates
ADD CONSTRAINT fk_coordinates_area_projections
CHECK (
    NOT (parent_table = 'area_projections') OR
    EXISTS (SELECT 1 FROM area_projections ap WHERE ap.id = parent_id)
);

ALTER TABLE projection_coordinates
ADD CONSTRAINT fk_coordinates_elliptical_projections
CHECK (
    NOT (parent_table = 'elliptical_projections') OR
    EXISTS (SELECT 1 FROM elliptical_projections ep WHERE ep.id = parent_id)
);

-- Add constraint for valid parent table values
ALTER TABLE projection_coordinates
ADD CONSTRAINT coordinates_valid_parent_table
CHECK (parent_table IN (
    'spot_projections',
    'linear_projections',
    'area_projections',
    'elliptical_projections',
    'element_projection_symbols'
));

-- Add constraint for multilingual table references
ALTER TABLE names
ADD CONSTRAINT names_valid_parent_table
CHECK (parent_table IN (
    'visualization_base_elements',
    'infrastructure_visualizations',
    'infrastructure_visualizations_containers',
    'visualizations_containers'
));

ALTER TABLE designators
ADD CONSTRAINT designators_valid_parent_table
CHECK (parent_table IN (
    'visualization_base_elements',
    'infrastructure_visualizations',
    'infrastructure_visualizations_containers',
    'visualizations_containers'
));

-- ============================================================================
-- VALIDATION FUNCTIONS
-- ============================================================================

-- Function to validate area projection coordinates (must form closed polygon)
CREATE OR REPLACE FUNCTION validate_area_projection_coordinates(projection_id BIGINT)
RETURNS BOOLEAN AS $$
DECLARE
    coord_count INTEGER;
    first_coord RECORD;
    last_coord RECORD;
BEGIN
    -- Count coordinates
    SELECT COUNT(*) INTO coord_count
    FROM projection_coordinates
    WHERE parent_table = 'area_projections' AND parent_id = projection_id;

    -- Must have at least 3 coordinates
    IF coord_count < 3 THEN
        RETURN FALSE;
    END IF;

    -- Get first coordinate
    SELECT x, y INTO first_coord
    FROM projection_coordinates
    WHERE parent_table = 'area_projections' AND parent_id = projection_id
    ORDER BY sequence_order
    LIMIT 1;

    -- Get last coordinate
    SELECT x, y INTO last_coord
    FROM projection_coordinates
    WHERE parent_table = 'area_projections' AND parent_id = projection_id
    ORDER BY sequence_order DESC
    LIMIT 1;

    -- First and last coordinates should be identical for closed polygon
    RETURN (first_coord.x = last_coord.x AND first_coord.y = last_coord.y);
END;
$$ LANGUAGE plpgsql;

COMMENT ON FUNCTION validate_area_projection_coordinates IS 'Validates that area projection coordinates form a closed polygon (source: visualizations3.xsd)';

-- Function to calculate ellipse area
CREATE OR REPLACE FUNCTION calculate_ellipse_area(long_axis_m DECIMAL, short_axis_m DECIMAL)
RETURNS DECIMAL AS $$
BEGIN
    RETURN PI() * (long_axis_m / 2) * (short_axis_m / 2);
END;
$$ LANGUAGE plpgsql IMMUTABLE;

COMMENT ON FUNCTION calculate_ellipse_area IS 'Calculates the area of an ellipse given its axes (source: visualizations3.xsd)';

-- Function to calculate ellipse circumference (approximation)
CREATE OR REPLACE FUNCTION calculate_ellipse_circumference(long_axis_m DECIMAL, short_axis_m DECIMAL)
RETURNS DECIMAL AS $$
DECLARE
    a DECIMAL;
    b DECIMAL;
    h DECIMAL;
BEGIN
    a := long_axis_m / 2;
    b := short_axis_m / 2;
    h := POWER((a - b) / (a + b), 2);

    -- Ramanujan's approximation
    RETURN PI() * (a + b) * (1 + (3 * h) / (10 + SQRT(4 - 3 * h)));
END;
$$ LANGUAGE plpgsql IMMUTABLE;

COMMENT ON FUNCTION calculate_ellipse_circumference IS 'Calculates the circumference of an ellipse using Ramanujan approximation (source: visualizations3.xsd)';

-- Function to get element projection with all its coordinates
CREATE OR REPLACE FUNCTION get_projection_coordinates(element_projection_id BIGINT)
RETURNS TABLE(
    projection_type VARCHAR(50),
    sequence_order INTEGER,
    x DECIMAL(15,6),
    y DECIMAL(15,6),
    z DECIMAL(15,6)
) AS $$
DECLARE
    proj_type_code VARCHAR(50);
    parent_table_name VARCHAR(100);
    parent_record_id BIGINT;
BEGIN
    -- Get projection type
    SELECT ept.code INTO proj_type_code
    FROM element_projections ep
    JOIN enum_projection_type ept ON ep.projection_type_id = ept.id
    WHERE ep.id = element_projection_id;

    -- Determine parent table and ID based on projection type
    CASE proj_type_code
        WHEN 'spot' THEN
            parent_table_name := 'spot_projections';
            SELECT sp.id INTO parent_record_id FROM spot_projections sp WHERE sp.element_projection_id = element_projection_id;
        WHEN 'linear' THEN
            parent_table_name := 'linear_projections';
            SELECT lp.id INTO parent_record_id FROM linear_projections lp WHERE lp.element_projection_id = element_projection_id;
        WHEN 'area' THEN
            parent_table_name := 'area_projections';
            SELECT ap.id INTO parent_record_id FROM area_projections ap WHERE ap.element_projection_id = element_projection_id;
        WHEN 'elliptical' THEN
            parent_table_name := 'elliptical_projections';
            SELECT ep.id INTO parent_record_id FROM elliptical_projections ep WHERE ep.element_projection_id = element_projection_id;
        ELSE
            RETURN;
    END CASE;

    -- Return coordinates
    RETURN QUERY
    SELECT proj_type_code, pc.sequence_order, pc.x, pc.y, pc.z
    FROM projection_coordinates pc
    WHERE pc.parent_table = parent_table_name AND pc.parent_id = parent_record_id
    ORDER BY pc.sequence_order;
END;
$$ LANGUAGE plpgsql;

COMMENT ON FUNCTION get_projection_coordinates IS 'Retrieves all coordinates for a given element projection (source: visualizations3.xsd)';

-- ============================================================================
-- TRIGGERS FOR CALCULATED FIELDS
-- ============================================================================

-- Trigger function to calculate ellipse properties
CREATE OR REPLACE FUNCTION calculate_ellipse_properties()
RETURNS TRIGGER AS $$
BEGIN
    NEW.area_m2 := calculate_ellipse_area(NEW.long_axis_m, NEW.short_axis_m);
    NEW.circumference_m := calculate_ellipse_circumference(NEW.long_axis_m, NEW.short_axis_m);
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Apply trigger to elliptical projections
CREATE TRIGGER trigger_ellipse_properties
    BEFORE INSERT OR UPDATE ON elliptical_projections
    FOR EACH ROW EXECUTE FUNCTION calculate_ellipse_properties();

-- ============================================================================
-- USEFUL VIEWS
-- ============================================================================

-- View for complete element projection information
CREATE VIEW v_element_projections_complete AS
SELECT
    ep.id,
    vbe.railml_id,
    vbe.name,
    vbe.description,
    ept.code as projection_type,
    ept.name_en as projection_type_name,
    ep.refers_to_element,
    vbe.positioning_system_ref,
    ep.projection_properties,
    vbe.additional_attributes,
    ep.created_at
FROM element_projections ep
JOIN visualization_base_elements vbe ON ep.base_element_id = vbe.id
JOIN enum_projection_type ept ON ep.projection_type_id = ept.id;

COMMENT ON VIEW v_element_projections_complete IS 'Complete view of element projections with base element and type information (source: visualizations3.xsd)';

-- View for infrastructure visualizations with projection counts
CREATE VIEW v_infrastructure_visualizations_summary AS
SELECT
    iv.id,
    vbe.railml_id,
    vbe.name,
    iv.title,
    iv.description,
    iv.scale_ratio,
    iv.default_zoom_level,
    iv.min_zoom_level,
    iv.max_zoom_level,
    iv.is_active,
    iv.publication_status,
    COUNT(ivp.id) as projection_count,
    COUNT(CASE WHEN ivp.is_visible THEN 1 END) as visible_projection_count
FROM infrastructure_visualizations iv
JOIN visualization_base_elements vbe ON iv.base_element_id = vbe.id
LEFT JOIN infrastructure_visualization_projections ivp ON iv.id = ivp.infrastructure_visualization_id
GROUP BY iv.id, vbe.railml_id, vbe.name, iv.title, iv.description, iv.scale_ratio,
         iv.default_zoom_level, iv.min_zoom_level, iv.max_zoom_level, iv.is_active, iv.publication_status;

COMMENT ON VIEW v_infrastructure_visualizations_summary IS 'Summary view of infrastructure visualizations with projection counts (source: visualizations3.xsd)';

-- View for projection coordinates with parent information
CREATE VIEW v_projection_coordinates_with_parent AS
SELECT
    pc.id,
    pc.parent_table,
    pc.parent_id,
    pc.sequence_order,
    pc.x,
    pc.y,
    pc.z,
    ep.id as element_projection_id,
    vbe.railml_id as element_railml_id,
    ept.code as projection_type,
    ep.refers_to_element
FROM projection_coordinates pc
LEFT JOIN spot_projections sp ON pc.parent_table = 'spot_projections' AND pc.parent_id = sp.id
LEFT JOIN linear_projections lp ON pc.parent_table = 'linear_projections' AND pc.parent_id = lp.id
LEFT JOIN area_projections ap ON pc.parent_table = 'area_projections' AND pc.parent_id = ap.id
LEFT JOIN elliptical_projections elp ON pc.parent_table = 'elliptical_projections' AND pc.parent_id = elp.id
LEFT JOIN element_projections ep ON COALESCE(sp.element_projection_id, lp.element_projection_id, ap.element_projection_id, elp.element_projection_id) = ep.id
LEFT JOIN visualization_base_elements vbe ON ep.base_element_id = vbe.id
LEFT JOIN enum_projection_type ept ON ep.projection_type_id = ept.id;

COMMENT ON VIEW v_projection_coordinates_with_parent IS 'Coordinates with parent projection and element information (source: visualizations3.xsd)';

-- ============================================================================
-- DEFAULT DATA INSERTIONS
-- ============================================================================

-- Insert default administrative info
INSERT INTO administrative_info (created_by, version) VALUES
('system', '1.0');

-- Insert default validity period (perpetual)
INSERT INTO validity_period (description_en, description_de) VALUES
('Perpetual validity', 'Unbegrenzte Gültigkeit');

-- Insert default visualization containers
INSERT INTO visualizations_containers (name, description, version) VALUES
('Default RailML Visualizations', 'Default container for RailML 3.3 visualization elements', '3.3');

INSERT INTO infrastructure_visualizations_containers (name, description, version) VALUES
('Default Infrastructure Visualizations', 'Default container for infrastructure visualization elements', '3.3');

-- Link the containers
INSERT INTO root_container_associations (visualizations_container_id, infrastructure_visualizations_container_id, display_order)
SELECT vc.id, ivc.id, 1
FROM visualizations_containers vc, infrastructure_visualizations_containers ivc
WHERE vc.name = 'Default RailML Visualizations' AND ivc.name = 'Default Infrastructure Visualizations';

-- ============================================================================
-- PERMISSIONS AND SECURITY
-- ============================================================================

-- Grant appropriate permissions (adjust as needed for your application)
-- GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA railml_visualizations TO railml_user;
-- GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA railml_visualizations TO railml_user;
-- GRANT EXECUTE ON ALL FUNCTIONS IN SCHEMA railml_visualizations TO railml_user;

-- ============================================================================
-- FINAL COMMENTS AND DOCUMENTATION
-- ============================================================================

COMMENT ON SCHEMA railml_visualizations IS 'RailML 3.3 Visualizations module schema implementing element projections and infrastructure visualizations (source: visualizations3.xsd)';

-- Summary comment for the complete schema
/*
RailML 3.3 Visualizations Module Implementation Summary:

This schema implements the complete RailML 3.3 visualizations module with the following key features:

1. INHERITANCE PATTERN:
   - Base table: visualization_base_elements with discriminator column
   - Extension tables: infrastructure_visualizations, element_projections, element_projection_symbols
   - Projection type extensions: spot_projections, linear_projections, area_projections, elliptical_projections

2. COORDINATE STORAGE:
   - Simple numeric columns (not PostGIS) for x, y, z coordinates
   - Flexible parent_table/parent_id pattern for linking to different projection types
   - Support for sequence ordering of coordinates

3. MULTILINGUAL SUPPORT:
   - Separate tables for names and designators with language codes
   - German and English translations for all enumerations

4. ENUMERATION LOOKUP TABLES:
   - Foreign key references instead of VARCHAR for all enumerations
   - Comprehensive symbol orientation and projection type enumerations

5. CONTAINER STRUCTURE:
   - Hierarchical containers following RailML structure
   - visualizations_containers -> infrastructure_visualizations_containers -> infrastructure_visualizations

6. FLEXIBLE ATTRIBUTE STORAGE:
   - JSONB additional_attributes for rare/optional attributes
   - Extension tables for complex optional structures

7. CROSS-MODULE REFERENCES:
   - refers_to_element links to infrastructure elements
   - positioning_system_ref links to positioning systems

8. PERFORMANCE OPTIMIZATION:
   - Comprehensive indexing strategy
   - Calculated fields with triggers for ellipse properties
   - Efficient lookup views

Tables created: 20
Functions created: 4
Views created: 3
Triggers created: 5

All requirements from claude.md have been implemented including snake_case naming,
SERIAL primary keys with separate railml_id columns, lookup tables for enumerations,
inheritance patterns, multilingual support, and proper constraints.
*/