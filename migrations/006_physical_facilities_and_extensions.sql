-- Physical Facilities and Extension Tables for RailML 3.3
-- This migration creates tables for physical infrastructure facilities,
-- additional enumerations, and extension mechanisms

SET search_path TO railml_infrastructure, public;

-- ============================================================================
-- ADDITIONAL ENUMERATIONS FOR TECHNICAL SYSTEMS
-- ============================================================================

-- Extended enumeration tables for technical attributes
CREATE TABLE enum_contact_line_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_contact_line_type IS 'Contact line types (source: infrastructure3.xsd tContactLineType)';

INSERT INTO enum_contact_line_type (code, name_en, description_en, sort_order) VALUES
('catenary', 'Catenary', 'Catenary overhead line', 1),
('compound', 'Compound', 'Compound catenary system', 2),
('simple', 'Simple', 'Simple overhead line', 3),
('trolley', 'Trolley', 'Trolley wire system', 4);

CREATE TABLE enum_ballast_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_ballast_type IS 'Ballast types (source: infrastructure3.xsd tBallastType)';

INSERT INTO enum_ballast_type (code, name_en, description_en, sort_order) VALUES
('gravel', 'Gravel', 'Gravel ballast', 1),
('concrete', 'Concrete', 'Concrete slab track', 2),
('asphalt', 'Asphalt', 'Asphalt track', 3),
('stone', 'Stone', 'Stone ballast', 4);

CREATE TABLE enum_crossing_construction_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_crossing_construction_type IS 'Crossing construction types (source: infrastructure3.xsd tCrossingConstructionType)';

INSERT INTO enum_crossing_construction_type (code, name_en, description_en, sort_order) VALUES
('common', 'Common', 'Common crossing', 1),
('obtuse', 'Obtuse', 'Obtuse crossing', 2),
('swing', 'Swing', 'Swing nose crossing', 3);

CREATE TABLE enum_level_crossing_activation (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    description_en TEXT,
    is_extension BOOLEAN DEFAULT FALSE,
    sort_order INTEGER,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_level_crossing_activation IS 'Level crossing activation types (source: infrastructure3.xsd tLevelCrossingActivation)';

INSERT INTO enum_level_crossing_activation (code, name_en, description_en, sort_order) VALUES
('manual', 'Manual', 'Manual activation', 1),
('automatic', 'Automatic', 'Automatic activation', 2),
('remote', 'Remote', 'Remote activation', 3),
('timetable', 'Timetable', 'Timetable-based activation', 4);

-- ============================================================================
-- STOPPING PLACES AND PASSENGER FACILITIES
-- ============================================================================

-- Stopping places (passenger boarding points)
CREATE TABLE stopping_places (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES base_elements(id) ON DELETE CASCADE,

    -- Stopping place properties
    stopping_place_type VARCHAR(50),
    public_use BOOLEAN DEFAULT TRUE,

    -- Commercial properties
    commercial_traffic BOOLEAN DEFAULT FALSE,
    passenger_traffic BOOLEAN DEFAULT TRUE,

    UNIQUE(base_element_id)
);

COMMENT ON TABLE stopping_places IS 'Passenger stopping places (source: infrastructure3.xsd StoppingPlace)';

-- ============================================================================
-- OVERCROSSINGS AND UNDERCROSSINGS
-- ============================================================================

-- Over crossings (bridges over railway)
CREATE TABLE over_crossings (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Crossing properties
    crossing_type VARCHAR(50),
    clearance_height DECIMAL(6, 3), -- meters
    clearance_width DECIMAL(6, 3), -- meters

    -- Load capacity
    max_load DECIMAL(15, 3),
    load_units VARCHAR(20) DEFAULT 'tonnes' CHECK (load_units IN ('tonnes', 'kg')),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE over_crossings IS 'Bridges and overcrossings (source: infrastructure3.xsd OverCrossing)';

-- Under crossings (tunnels under railway)
CREATE TABLE under_crossings (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Crossing properties
    crossing_type VARCHAR(50),
    clearance_height DECIMAL(6, 3), -- meters
    clearance_width DECIMAL(6, 3), -- meters

    -- Tunnel properties
    tunnel_length DECIMAL(15, 3),
    length_units VARCHAR(20) DEFAULT 'metres' CHECK (length_units IN ('metres', 'miles')),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE under_crossings IS 'Tunnels and undercrossings (source: infrastructure3.xsd UnderCrossing)';

-- ============================================================================
-- TUNNEL INFRASTRUCTURE
-- ============================================================================

-- Tunnel gates
CREATE TABLE tunnel_gates (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Gate properties
    gate_type VARCHAR(50),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE tunnel_gates IS 'Tunnel gates (source: infrastructure3.xsd TunnelGateIS)';

-- Tunnel resistance factors
CREATE TABLE tunnel_resistances (
    id BIGSERIAL PRIMARY KEY,
    tunnel_crossing_id BIGINT NOT NULL REFERENCES under_crossings(id) ON DELETE CASCADE,

    -- Resistance properties
    resistance_factor DECIMAL(6, 4),
    reference_speed DECIMAL(10, 3),
    speed_units VARCHAR(20) DEFAULT 'km/h' CHECK (speed_units IN ('km/h', 'mph', 'm/s')),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE tunnel_resistances IS 'Tunnel aerodynamic resistance factors (source: infrastructure3.xsd TunnelResistance)';

-- ============================================================================
-- KEY LOCKS AND INTERLOCKING
-- ============================================================================

-- Key locks (mechanical interlocking)
CREATE TABLE key_locks (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Lock properties
    lock_type VARCHAR(50),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE key_locks IS 'Mechanical key locks (source: infrastructure3.xsd KeyLockIS)';

-- ============================================================================
-- RESTRICTION AREAS
-- ============================================================================

-- Restriction areas (operational or safety restrictions)
CREATE TABLE restriction_areas (
    id BIGSERIAL PRIMARY KEY,
    infrastructure_entity_id BIGINT NOT NULL REFERENCES infrastructure_entities(id) ON DELETE CASCADE,

    -- Restriction properties
    restriction_type VARCHAR(50),
    restriction_category VARCHAR(50),

    -- Safety properties
    hazard_types JSONB, -- Array of hazard types

    UNIQUE(infrastructure_entity_id)
);

COMMENT ON TABLE restriction_areas IS 'Areas with operational restrictions (source: infrastructure3.xsd RestrictionArea)';

-- ============================================================================
-- OPERATIONAL EQUIPMENT
-- ============================================================================

-- Operational equipment (general equipment)
CREATE TABLE operational_equipment (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Equipment properties
    equipment_type VARCHAR(50),
    equipment_category VARCHAR(50),

    -- Maintenance properties
    maintenance_interval INTEGER, -- days
    last_maintenance_date DATE,

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE operational_equipment IS 'General operational equipment (source: infrastructure3.xsd OpEquipment)';

-- Operational operations (equipment operations/procedures)
CREATE TABLE operational_operations (
    id BIGSERIAL PRIMARY KEY,
    equipment_id BIGINT NOT NULL REFERENCES operational_equipment(id) ON DELETE CASCADE,

    -- Operation properties
    operation_type VARCHAR(50),
    operation_category VARCHAR(50),

    -- Timing properties
    standard_duration INTEGER, -- minutes

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE operational_operations IS 'Equipment operations and procedures (source: infrastructure3.xsd OpOperation)';

-- ============================================================================
-- RESISTANCE AND PERFORMANCE FACTORS
-- ============================================================================

-- Resistance factors (track resistance characteristics)
CREATE TABLE resistance_factors (
    id BIGSERIAL PRIMARY KEY,
    track_id BIGINT NOT NULL REFERENCES tracks(id) ON DELETE CASCADE,

    -- Resistance properties
    rolling_resistance DECIMAL(10, 6),
    curve_resistance DECIMAL(10, 6),
    gradient_resistance DECIMAL(10, 6),

    -- Reference conditions
    reference_speed DECIMAL(10, 3),
    speed_units VARCHAR(20) DEFAULT 'km/h' CHECK (speed_units IN ('km/h', 'mph', 'm/s')),

    -- Applicability
    train_type VARCHAR(50) REFERENCES enum_train_type(code),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE resistance_factors IS 'Track resistance factors (source: infrastructure3.xsd ResistanceFactor)';

-- ============================================================================
-- EXTENSION MECHANISMS
-- ============================================================================

-- Extension tables for complex optional structures
CREATE TABLE element_extensions (
    id BIGSERIAL PRIMARY KEY,
    element_id BIGINT NOT NULL REFERENCES base_elements(id) ON DELETE CASCADE,

    -- Extension identification
    extension_type VARCHAR(100) NOT NULL,
    extension_schema VARCHAR(100),

    -- Extension data (flexible JSONB storage)
    extension_data JSONB NOT NULL,

    -- Metadata
    version VARCHAR(50),
    created_by VARCHAR(255),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    -- Allow multiple extensions per element of different types
    UNIQUE(element_id, extension_type)
);

COMMENT ON TABLE element_extensions IS 'Extension mechanism for complex optional structures';
COMMENT ON COLUMN element_extensions.extension_type IS 'Type of extension (e.g., BIM, CAD, custom)';
COMMENT ON COLUMN element_extensions.extension_data IS 'JSONB storage for extension-specific data';

-- Custom attributes for extensibility
CREATE TABLE custom_attributes (
    id BIGSERIAL PRIMARY KEY,
    element_id BIGINT NOT NULL REFERENCES base_elements(id) ON DELETE CASCADE,

    -- Attribute identification
    attribute_namespace VARCHAR(255),
    attribute_name VARCHAR(255) NOT NULL,

    -- Attribute value (supports various data types)
    string_value TEXT,
    numeric_value DECIMAL(20, 6),
    boolean_value BOOLEAN,
    date_value DATE,
    datetime_value TIMESTAMP WITH TIME ZONE,
    json_value JSONB,

    -- Data type indicator
    value_type VARCHAR(20) NOT NULL CHECK (value_type IN ('string', 'numeric', 'boolean', 'date', 'datetime', 'json')),

    -- Metadata
    description TEXT,
    units VARCHAR(50),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(element_id, attribute_namespace, attribute_name)
);

COMMENT ON TABLE custom_attributes IS 'Custom attributes for element extensibility';
COMMENT ON COLUMN custom_attributes.value_type IS 'Indicates which value column contains the actual data';

-- ============================================================================
-- VIEWS FOR CONVENIENT ACCESS
-- ============================================================================

-- View for complete element information with names
CREATE VIEW v_elements_with_names AS
SELECT
    be.id,
    be.railml_id,
    be.element_type,
    be.created_at,
    be.updated_at,
    COALESCE(
        json_agg(
            json_build_object(
                'language', en.language_code,
                'name', en.name_value,
                'description', en.description
            )
        ) FILTER (WHERE en.id IS NOT NULL),
        '[]'::json
    ) as names,
    be.additional_attributes
FROM base_elements be
LEFT JOIN named_elements ne ON be.id = ne.base_element_id
LEFT JOIN element_names en ON ne.id = en.element_id
GROUP BY be.id, be.railml_id, be.element_type, be.created_at, be.updated_at, be.additional_attributes;

COMMENT ON VIEW v_elements_with_names IS 'Complete element information with multilingual names';

-- View for element hierarchy and relationships
CREATE VIEW v_element_hierarchy AS
SELECT
    be.id as base_id,
    be.railml_id,
    be.element_type,
    rtm.id as rtm_id,
    ie.id as infrastructure_entity_id,
    fie.id as functional_entity_id
FROM base_elements be
LEFT JOIN rtm_located_net_entities rtm ON be.id = rtm.base_element_id
LEFT JOIN infrastructure_entities ie ON rtm.id = ie.rtm_entity_id
LEFT JOIN functional_infrastructure_entities fie ON ie.id = fie.infrastructure_entity_id;

COMMENT ON VIEW v_element_hierarchy IS 'Element inheritance hierarchy view';

-- ============================================================================
-- INDEXES FOR PHYSICAL FACILITIES AND EXTENSIONS
-- ============================================================================

-- Enumeration indexes
CREATE INDEX idx_enum_contact_line_type_code ON enum_contact_line_type(code);
CREATE INDEX idx_enum_ballast_type_code ON enum_ballast_type(code);
CREATE INDEX idx_enum_crossing_construction_type_code ON enum_crossing_construction_type(code);
CREATE INDEX idx_enum_level_crossing_activation_code ON enum_level_crossing_activation(code);

-- Physical facility indexes
CREATE INDEX idx_stopping_places_base_element ON stopping_places(base_element_id);
CREATE INDEX idx_over_crossings_functional_entity ON over_crossings(functional_entity_id);
CREATE INDEX idx_under_crossings_functional_entity ON under_crossings(functional_entity_id);
CREATE INDEX idx_tunnel_gates_functional_entity ON tunnel_gates(functional_entity_id);
CREATE INDEX idx_tunnel_resistances_tunnel_crossing ON tunnel_resistances(tunnel_crossing_id);

-- Interlocking and equipment indexes
CREATE INDEX idx_key_locks_functional_entity ON key_locks(functional_entity_id);
CREATE INDEX idx_restriction_areas_infrastructure_entity ON restriction_areas(infrastructure_entity_id);
CREATE INDEX idx_operational_equipment_functional_entity ON operational_equipment(functional_entity_id);
CREATE INDEX idx_operational_operations_equipment ON operational_operations(equipment_id);

-- Performance indexes
CREATE INDEX idx_resistance_factors_track ON resistance_factors(track_id);

-- Extension mechanism indexes
CREATE INDEX idx_element_extensions_element ON element_extensions(element_id);
CREATE INDEX idx_element_extensions_type ON element_extensions(extension_type);
CREATE INDEX idx_custom_attributes_element ON custom_attributes(element_id);
CREATE INDEX idx_custom_attributes_name ON custom_attributes(attribute_name);
CREATE INDEX idx_custom_attributes_namespace ON custom_attributes(attribute_namespace);

-- Performance indexes for common queries
CREATE INDEX idx_stopping_places_type ON stopping_places(stopping_place_type);
CREATE INDEX idx_over_crossings_type ON over_crossings(crossing_type);
CREATE INDEX idx_operational_equipment_type ON operational_equipment(equipment_type);

-- JSONB indexes for extension data
CREATE INDEX idx_element_extensions_data_gin ON element_extensions USING GIN (extension_data);
CREATE INDEX idx_custom_attributes_json_gin ON custom_attributes USING GIN (json_value);

-- ============================================================================
-- FINAL TRIGGERS AND CONSTRAINTS
-- ============================================================================

-- Trigger to ensure only one value column is populated in custom_attributes
CREATE OR REPLACE FUNCTION check_custom_attribute_value()
RETURNS TRIGGER AS $$
BEGIN
    -- Count non-null value columns
    IF (
        (CASE WHEN NEW.string_value IS NOT NULL THEN 1 ELSE 0 END) +
        (CASE WHEN NEW.numeric_value IS NOT NULL THEN 1 ELSE 0 END) +
        (CASE WHEN NEW.boolean_value IS NOT NULL THEN 1 ELSE 0 END) +
        (CASE WHEN NEW.date_value IS NOT NULL THEN 1 ELSE 0 END) +
        (CASE WHEN NEW.datetime_value IS NOT NULL THEN 1 ELSE 0 END) +
        (CASE WHEN NEW.json_value IS NOT NULL THEN 1 ELSE 0 END)
    ) != 1 THEN
        RAISE EXCEPTION 'Exactly one value column must be populated based on value_type';
    END IF;

    -- Verify correct value column is populated
    CASE NEW.value_type
        WHEN 'string' THEN
            IF NEW.string_value IS NULL THEN
                RAISE EXCEPTION 'string_value must be populated when value_type is string';
            END IF;
        WHEN 'numeric' THEN
            IF NEW.numeric_value IS NULL THEN
                RAISE EXCEPTION 'numeric_value must be populated when value_type is numeric';
            END IF;
        WHEN 'boolean' THEN
            IF NEW.boolean_value IS NULL THEN
                RAISE EXCEPTION 'boolean_value must be populated when value_type is boolean';
            END IF;
        WHEN 'date' THEN
            IF NEW.date_value IS NULL THEN
                RAISE EXCEPTION 'date_value must be populated when value_type is date';
            END IF;
        WHEN 'datetime' THEN
            IF NEW.datetime_value IS NULL THEN
                RAISE EXCEPTION 'datetime_value must be populated when value_type is datetime';
            END IF;
        WHEN 'json' THEN
            IF NEW.json_value IS NULL THEN
                RAISE EXCEPTION 'json_value must be populated when value_type is json';
            END IF;
    END CASE;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER check_custom_attribute_value_trigger
    BEFORE INSERT OR UPDATE ON custom_attributes
    FOR EACH ROW EXECUTE FUNCTION check_custom_attribute_value();