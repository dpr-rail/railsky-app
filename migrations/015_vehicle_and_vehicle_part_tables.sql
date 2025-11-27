-- Vehicle and Vehicle Part Tables for RailML 3.3 Rollingstock
-- This migration creates tables for vehicles and their parts with inheritance patterns
-- Includes all technical specifications, dimensions, weights, and performance data

SET search_path TO railml_rollingstock, railml_infrastructure, public;

-- ============================================================================
-- MAIN VEHICLE TABLE
-- ============================================================================

-- Core vehicle table with all technical specifications
CREATE TABLE vehicles (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES rs_base_elements(id) ON DELETE CASCADE,

    -- Template reference for individual vehicles
    based_on_template_id BIGINT REFERENCES vehicles(id),

    -- Physical characteristics
    length DECIMAL(10,3), -- Overall length in meters
    adhesion_weight DECIMAL(10,3), -- Weight usable for traction in tonnes
    brutto_weight DECIMAL(10,3), -- Maximum overall weight in tonnes
    maximum_weight DECIMAL(10,3), -- Maximum permitted mass for braking in tonnes
    netto_weight DECIMAL(10,3), -- Maximum payload in tonnes
    tare_weight DECIMAL(10,3), -- Empty weight in tonnes
    timetable_weight DECIMAL(10,3), -- Weight for timetable calculations in tonnes

    -- Axle information
    number_of_driven_axles INTEGER,
    number_of_non_driven_axles INTEGER,
    maximum_axle_load DECIMAL(8,3), -- Maximum axle load in tonnes

    -- Speed characteristics
    speed DECIMAL(8,2), -- Maximum permissible speed in km/h
    towing_speed DECIMAL(8,2), -- Maximum speed when towed in km/h

    -- Technical parameters
    effective_axle_distance DECIMAL(10,3), -- For curve resistance calculation in meters
    rotating_mass_factor DECIMAL(6,4), -- Factor for rotating masses (typically 1.05-1.25)

    -- Units for measurements
    length_unit VARCHAR(10) DEFAULT 'm',
    weight_unit VARCHAR(10) DEFAULT 't',
    speed_unit VARCHAR(10) DEFAULT 'km/h',

    -- Additional attributes as JSONB
    additional_attributes JSONB,

    -- Metadata
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),

    -- Constraints for weight relationships
    CONSTRAINT chk_vehicle_weight_relationships
        CHECK (tare_weight <= brutto_weight AND brutto_weight <= maximum_weight),
    CONSTRAINT chk_vehicle_positive_values
        CHECK (length >= 0 AND adhesion_weight >= 0 AND speed >= 0)
);

COMMENT ON TABLE vehicles IS 'Main vehicle table with technical specifications (source: rollingstock3.xsd Vehicle)';
COMMENT ON COLUMN vehicles.based_on_template_id IS 'Reference to vehicle class template for individual vehicles';
COMMENT ON COLUMN vehicles.length IS 'Overall length over buffers or couplings in meters';
COMMENT ON COLUMN vehicles.adhesion_weight IS 'Weight usable for traction (tare adhesion weight) in tonnes';
COMMENT ON COLUMN vehicles.brutto_weight IS 'Maximum overall weight including payload in tonnes';
COMMENT ON COLUMN vehicles.effective_axle_distance IS 'Rigid wheelbase for curve resistance calculation in meters';
COMMENT ON COLUMN vehicles.rotating_mass_factor IS 'Factor for rotating masses in longitudinal calculations';

-- ============================================================================
-- VEHICLE PARTS TABLE
-- ============================================================================

-- Vehicle parts (segments, cars of multiple units, etc.)
CREATE TABLE vehicle_parts (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES rs_base_elements(id) ON DELETE CASCADE,

    -- Parent vehicle reference
    vehicle_id BIGINT NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,

    -- Part ordering within vehicle
    part_order INTEGER NOT NULL,

    -- Vehicle category for this part
    category_id INTEGER REFERENCES enum_vehicle_category(id),

    -- Technical characteristics
    air_tightness BOOLEAN,
    emergency_brake_override BOOLEAN,
    maximum_cant_deficiency DECIMAL(8,2), -- Maximum cant deficiency in millimeters

    -- Additional attributes as JSONB
    additional_attributes JSONB,

    -- Metadata
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(vehicle_id, part_order),

    CONSTRAINT chk_vehicle_part_order_positive CHECK (part_order > 0)
);

COMMENT ON TABLE vehicle_parts IS 'Physical parts of vehicles with own bodies (source: rollingstock3.xsd VehiclePart)';
COMMENT ON COLUMN vehicle_parts.vehicle_id IS 'Reference to parent vehicle';
COMMENT ON COLUMN vehicle_parts.part_order IS 'Order number within vehicle starting from A-end (front)';
COMMENT ON COLUMN vehicle_parts.air_tightness IS 'Whether this part provides air tightness for passengers';
COMMENT ON COLUMN vehicle_parts.emergency_brake_override IS 'Whether this part can override emergency brake trigger';
COMMENT ON COLUMN vehicle_parts.maximum_cant_deficiency IS 'Maximum permissible cant deficiency in millimeters';

-- ============================================================================
-- DRIVING RESISTANCE TABLES
-- ============================================================================

-- Driving resistance information for vehicles
CREATE TABLE vehicle_driving_resistance (
    id BIGSERIAL PRIMARY KEY,
    vehicle_id BIGINT NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,

    -- Basic resistance parameters
    tunnel_factor DECIMAL(6,4), -- Factor for tunnel resistance

    -- Air drag parameters
    air_drag_coefficient DECIMAL(8,6),
    cross_section_area DECIMAL(8,4), -- in square meters
    rolling_resistance DECIMAL(8,6), -- Force per weight unit (N/kN)

    -- Units
    area_unit VARCHAR(10) DEFAULT 'm²',
    force_unit VARCHAR(10) DEFAULT 'N/kN',

    -- Reference to detailed curve data
    resistance_curve_id BIGINT REFERENCES rs_curves(id),

    -- Mass dependency flag
    mass_dependent BOOLEAN DEFAULT FALSE,

    -- Additional attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(vehicle_id)
);

COMMENT ON TABLE vehicle_driving_resistance IS 'Driving resistance characteristics for vehicles (source: rollingstock3.xsd DrivingResistance)';
COMMENT ON COLUMN vehicle_driving_resistance.tunnel_factor IS 'Factor for additional resistance in tunnels';
COMMENT ON COLUMN vehicle_driving_resistance.air_drag_coefficient IS 'Air drag coefficient for resistance calculation';
COMMENT ON COLUMN vehicle_driving_resistance.cross_section_area IS 'Cross-sectional area in square meters';
COMMENT ON COLUMN vehicle_driving_resistance.rolling_resistance IS 'Rolling resistance coefficient in N/kN';

-- ============================================================================
-- PASSENGER FACILITIES TABLES
-- ============================================================================

-- Passenger facilities container for vehicle parts
CREATE TABLE passenger_facilities (
    id BIGSERIAL PRIMARY KEY,
    vehicle_part_id BIGINT NOT NULL REFERENCES vehicle_parts(id) ON DELETE CASCADE,

    -- Facility identification
    facility_name VARCHAR(255),
    facility_type VARCHAR(100),

    -- Additional facility data as JSONB
    facility_data JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_passenger_facilities_vehicle_part (vehicle_part_id)
);

COMMENT ON TABLE passenger_facilities IS 'Container for passenger facilities (source: generic3.xsd PassengerFacilities)';

-- Places/seats within passenger facilities
CREATE TABLE passenger_places (
    id BIGSERIAL PRIMARY KEY,
    facilities_id BIGINT NOT NULL REFERENCES passenger_facilities(id) ON DELETE CASCADE,

    -- Place category
    category_id INTEGER REFERENCES enum_place_category(id),

    -- Place count and classification
    place_count INTEGER NOT NULL DEFAULT 0,
    class_code VARCHAR(10), -- First class, second class, etc.

    -- Accessibility and comfort
    accessible_places INTEGER DEFAULT 0,
    reservation_required BOOLEAN DEFAULT FALSE,

    -- Additional place attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    CONSTRAINT chk_passenger_places_positive CHECK (place_count >= 0 AND accessible_places >= 0)
);

COMMENT ON TABLE passenger_places IS 'Places/seats for passengers (source: generic3.xsd Places)';
COMMENT ON COLUMN passenger_places.place_count IS 'Total number of places of this category';
COMMENT ON COLUMN passenger_places.accessible_places IS 'Number of wheelchair accessible places';

-- Services within passenger facilities
CREATE TABLE passenger_services (
    id BIGSERIAL PRIMARY KEY,
    facilities_id BIGINT NOT NULL REFERENCES passenger_facilities(id) ON DELETE CASCADE,

    -- Service type
    service_type_id INTEGER REFERENCES enum_service_type(id),

    -- Service availability and details
    is_available BOOLEAN DEFAULT TRUE,
    service_description TEXT,

    -- Additional service attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE passenger_services IS 'Services available for passengers (source: generic3.xsd Service)';

-- ============================================================================
-- FREIGHT FACILITIES TABLES
-- ============================================================================

-- Freight facilities for vehicle parts
CREATE TABLE freight_facilities (
    id BIGSERIAL PRIMARY KEY,
    vehicle_part_id BIGINT NOT NULL REFERENCES vehicle_parts(id) ON DELETE CASCADE,

    -- Facility type
    facility_type_id INTEGER REFERENCES enum_freight_facility_type(id),

    -- Capacity and specifications
    loading_capacity DECIMAL(12,3), -- Maximum loading capacity
    capacity_unit VARCHAR(10) DEFAULT 't',

    -- Loading characteristics
    loading_length DECIMAL(8,3), -- Available loading length in meters
    loading_width DECIMAL(6,3), -- Available loading width in meters
    loading_height DECIMAL(6,3), -- Available loading height in meters

    -- Dimensional units
    dimension_unit VARCHAR(10) DEFAULT 'm',

    -- Additional facility data
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_freight_facilities_vehicle_part (vehicle_part_id),

    CONSTRAINT chk_freight_positive_values
        CHECK (loading_capacity >= 0 AND loading_length >= 0 AND loading_width >= 0 AND loading_height >= 0)
);

COMMENT ON TABLE freight_facilities IS 'Freight transport facilities (source: generic3.xsd FreightFacilities)';
COMMENT ON COLUMN freight_facilities.loading_capacity IS 'Maximum freight loading capacity';
COMMENT ON COLUMN freight_facilities.loading_length IS 'Available loading length in meters';

-- ============================================================================
-- TILTING SYSTEM SUPPORT
-- ============================================================================

-- Tilting support for vehicle parts and formations
CREATE TABLE tilting_specifications (
    id BIGSERIAL PRIMARY KEY,

    -- Can be associated with vehicle part or formation
    vehicle_part_id BIGINT REFERENCES vehicle_parts(id) ON DELETE CASCADE,
    formation_id BIGINT, -- Will be defined in formation tables

    -- Tilting characteristics
    actuation_type_id INTEGER REFERENCES enum_tilting_actuation_type(id),
    max_tilting_angle DECIMAL(6,3), -- Maximum tilting angle in degrees

    -- Technical specifications
    angle_unit VARCHAR(10) DEFAULT 'deg',

    -- Additional tilting data
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    CONSTRAINT chk_tilting_single_reference
        CHECK ((vehicle_part_id IS NOT NULL AND formation_id IS NULL) OR
               (vehicle_part_id IS NULL AND formation_id IS NOT NULL)),
    CONSTRAINT chk_tilting_angle_positive
        CHECK (max_tilting_angle >= 0 AND max_tilting_angle <= 90)
);

COMMENT ON TABLE tilting_specifications IS 'Tilting system specifications (source: generic3.xsd TiltingSpecification)';
COMMENT ON COLUMN tilting_specifications.max_tilting_angle IS 'Maximum tilting angle in degrees';

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Vehicle table indexes
CREATE INDEX idx_vehicles_base_element ON vehicles(base_element_id);
CREATE INDEX idx_vehicles_template ON vehicles(based_on_template_id);
CREATE INDEX idx_vehicles_weight_range ON vehicles(tare_weight, brutto_weight);
CREATE INDEX idx_vehicles_speed ON vehicles(speed);
CREATE INDEX idx_vehicles_created ON vehicles(created_at);

-- Vehicle parts indexes
CREATE INDEX idx_vehicle_parts_vehicle ON vehicle_parts(vehicle_id);
CREATE INDEX idx_vehicle_parts_base_element ON vehicle_parts(base_element_id);
CREATE INDEX idx_vehicle_parts_category ON vehicle_parts(category_id);
CREATE INDEX idx_vehicle_parts_order ON vehicle_parts(vehicle_id, part_order);

-- Driving resistance indexes
CREATE INDEX idx_driving_resistance_vehicle ON vehicle_driving_resistance(vehicle_id);
CREATE INDEX idx_driving_resistance_curve ON vehicle_driving_resistance(resistance_curve_id);

-- Facilities indexes
CREATE INDEX idx_passenger_places_category ON passenger_places(category_id);
CREATE INDEX idx_passenger_services_type ON passenger_services(service_type_id);
CREATE INDEX idx_freight_facilities_type ON freight_facilities(facility_type_id);
CREATE INDEX idx_tilting_specs_actuation ON tilting_specifications(actuation_type_id);

-- ============================================================================
-- TRIGGERS FOR AUTOMATIC UPDATES
-- ============================================================================

-- Apply timestamp triggers
CREATE TRIGGER trigger_vehicles_updated_at
    BEFORE UPDATE ON vehicles
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_vehicle_parts_updated_at
    BEFORE UPDATE ON vehicle_parts
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_driving_resistance_updated_at
    BEFORE UPDATE ON vehicle_driving_resistance
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

-- ============================================================================
-- VALIDATION FUNCTIONS
-- ============================================================================

-- Function to validate vehicle weight relationships
CREATE OR REPLACE FUNCTION validate_vehicle_weights()
RETURNS TRIGGER AS $$
BEGIN
    -- Check weight hierarchy: tare <= brutto <= maximum
    IF NEW.tare_weight IS NOT NULL AND NEW.brutto_weight IS NOT NULL THEN
        IF NEW.tare_weight > NEW.brutto_weight THEN
            RAISE EXCEPTION 'Tare weight (%) cannot exceed brutto weight (%)',
                NEW.tare_weight, NEW.brutto_weight;
        END IF;
    END IF;

    IF NEW.brutto_weight IS NOT NULL AND NEW.maximum_weight IS NOT NULL THEN
        IF NEW.brutto_weight > NEW.maximum_weight THEN
            RAISE EXCEPTION 'Brutto weight (%) cannot exceed maximum weight (%)',
                NEW.brutto_weight, NEW.maximum_weight;
        END IF;
    END IF;

    -- Check adhesion weight consistency
    IF NEW.adhesion_weight IS NOT NULL AND NEW.tare_weight IS NOT NULL THEN
        IF NEW.number_of_driven_axles = 0 THEN
            IF NEW.adhesion_weight != 0 THEN
                RAISE EXCEPTION 'Adhesion weight must be 0 for vehicles with no driven axles';
            END IF;
        ELSIF NEW.adhesion_weight > NEW.tare_weight THEN
            RAISE EXCEPTION 'Adhesion weight (%) cannot exceed tare weight (%)',
                NEW.adhesion_weight, NEW.tare_weight;
        END IF;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Apply weight validation trigger
CREATE TRIGGER trigger_validate_vehicle_weights
    BEFORE INSERT OR UPDATE ON vehicles
    FOR EACH ROW EXECUTE FUNCTION validate_vehicle_weights();