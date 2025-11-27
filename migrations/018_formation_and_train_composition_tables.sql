-- Formation and Train Composition Tables for RailML 3.3 Rollingstock
-- This migration creates tables for train formations, vehicle ordering, and composition management
-- Includes formation characteristics, train ordering, and overall formation performance

SET search_path TO railml_rollingstock, railml_infrastructure, public;

-- ============================================================================
-- FORMATION TABLES
-- ============================================================================

-- Main formations table for train compositions
CREATE TABLE formations (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES rs_base_elements(id) ON DELETE CASCADE,

    -- Formation identification and classification
    formation_name VARCHAR(255),
    formation_type VARCHAR(100),

    -- Overall formation characteristics
    length DECIMAL(10,3), -- Overall formation length in meters
    brutto_weight DECIMAL(12,3), -- Maximum overall weight in tonnes
    hauling_weight DECIMAL(12,3), -- Weight of non-driven part in tonnes
    netto_weight DECIMAL(12,3), -- Maximum payload for complete formation in tonnes
    tare_weight DECIMAL(12,3), -- Empty weight of complete formation in tonnes
    timetable_weight DECIMAL(12,3), -- Formation weight for timetable calculations in tonnes

    -- Formation composition metrics
    number_of_axles INTEGER, -- Total number of axles in formation
    number_of_wagons INTEGER, -- Number of non-powered wagons
    maximum_axle_load DECIMAL(8,3), -- Maximum axle load within formation in tonnes

    -- Speed and performance characteristics
    speed DECIMAL(8,2), -- Maximum permissible speed for formation in km/h
    maximum_cant_deficiency DECIMAL(8,2), -- Maximum cant deficiency in millimeters

    -- Units
    length_unit VARCHAR(10) DEFAULT 'm',
    weight_unit VARCHAR(10) DEFAULT 't',
    speed_unit VARCHAR(10) DEFAULT 'km/h',
    cant_unit VARCHAR(10) DEFAULT 'mm',

    -- Additional formation attributes
    additional_attributes JSONB,

    -- Metadata
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),

    -- Weight relationship constraints
    CONSTRAINT chk_formation_weight_relationships
        CHECK (tare_weight <= brutto_weight),
    CONSTRAINT chk_formation_positive_values
        CHECK (length >= 0 AND brutto_weight >= 0 AND speed >= 0 AND number_of_axles >= 0)
);

COMMENT ON TABLE formations IS 'Train formations with vehicle compositions (source: rollingstock3.xsd Formation)';
COMMENT ON COLUMN formations.hauling_weight IS 'Total weight of non-driven part without locomotive in tonnes';
COMMENT ON COLUMN formations.number_of_wagons IS 'Number of non-powered wagons (useful for loco hauled trains)';
COMMENT ON COLUMN formations.maximum_cant_deficiency IS 'Maximum permissible cant deficiency in millimeters';

-- ============================================================================
-- TRAIN ORDER TABLES
-- ============================================================================

-- Vehicle ordering within formations
CREATE TABLE train_order (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES rs_base_elements(id) ON DELETE CASCADE,

    -- Formation and vehicle references
    formation_id BIGINT NOT NULL REFERENCES formations(id) ON DELETE CASCADE,
    vehicle_id BIGINT NOT NULL REFERENCES vehicles(id),

    -- Order and orientation within formation
    order_number INTEGER NOT NULL, -- Position in formation starting with 1 at front
    orientation_id INTEGER REFERENCES enum_vehicle_orientation(id), -- Normal or reverse

    -- Vehicle positioning details
    distance_from_front DECIMAL(10,3), -- Distance from formation front in meters
    coupling_type VARCHAR(100), -- Type of coupling used

    -- Additional order attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(formation_id, order_number),
    UNIQUE(formation_id, vehicle_id, order_number),

    INDEX idx_train_order_formation (formation_id),
    INDEX idx_train_order_vehicle (vehicle_id),
    INDEX idx_train_order_sequence (formation_id, order_number),

    CONSTRAINT chk_train_order_positive CHECK (order_number > 0),
    CONSTRAINT chk_distance_non_negative CHECK (distance_from_front >= 0)
);

COMMENT ON TABLE train_order IS 'Vehicle ordering within formations (source: rollingstock3.xsd TrainOrder)';
COMMENT ON COLUMN train_order.order_number IS 'Position number starting with 1 from front of formation';
COMMENT ON COLUMN train_order.orientation_id IS 'Vehicle orientation (normal=A-end front, reverse=B-end front)';
COMMENT ON COLUMN train_order.distance_from_front IS 'Distance from formation front in meters';

-- ============================================================================
-- FORMATION PERFORMANCE TABLES
-- ============================================================================

-- Add foreign key constraints now that formations table exists
-- (Referenced in previous migration files)
ALTER TABLE train_engines
ADD CONSTRAINT fk_train_engines_formation
FOREIGN KEY (formation_id) REFERENCES formations(id) ON DELETE CASCADE;

ALTER TABLE train_driving_resistance
ADD CONSTRAINT fk_train_resistance_formation
FOREIGN KEY (formation_id) REFERENCES formations(id) ON DELETE CASCADE;

ALTER TABLE formation_brake_systems
ADD CONSTRAINT fk_formation_brake_systems_formation
FOREIGN KEY (formation_id) REFERENCES formations(id) ON DELETE CASCADE;

ALTER TABLE formation_brake_performance
ADD CONSTRAINT fk_formation_brake_performance_formation
FOREIGN KEY (formation_id) REFERENCES formations(id) ON DELETE CASCADE;

-- Update tilting specifications to include formation reference
ALTER TABLE tilting_specifications
ADD CONSTRAINT fk_tilting_specs_formation
FOREIGN KEY (formation_id) REFERENCES formations(id) ON DELETE CASCADE;

-- ============================================================================
-- FORMATION VALIDATION AND COMPOSITION
-- ============================================================================

-- Formation composition validation rules
CREATE TABLE formation_composition_rules (
    id BIGSERIAL PRIMARY KEY,
    formation_id BIGINT NOT NULL REFERENCES formations(id) ON DELETE CASCADE,

    -- Rule identification
    rule_name VARCHAR(255) NOT NULL,
    rule_type VARCHAR(100), -- composition, weight, length, power, etc.

    -- Rule parameters
    min_vehicles INTEGER,
    max_vehicles INTEGER,
    required_vehicle_types JSONB, -- Array of required vehicle categories
    forbidden_vehicle_types JSONB, -- Array of forbidden vehicle categories

    -- Weight and length constraints
    min_total_weight DECIMAL(12,3),
    max_total_weight DECIMAL(12,3),
    min_total_length DECIMAL(10,3),
    max_total_length DECIMAL(10,3),

    -- Power and traction constraints
    min_power_ratio DECIMAL(6,4), -- Minimum power-to-weight ratio
    required_traction_modes JSONB, -- Required traction modes

    -- Rule status and priority
    is_mandatory BOOLEAN DEFAULT TRUE,
    rule_priority INTEGER DEFAULT 1,

    -- Rule description and validation logic
    rule_description TEXT,
    validation_logic JSONB, -- Flexible validation rules as JSON

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_formation_rules_formation (formation_id),
    INDEX idx_formation_rules_type (rule_type),
    INDEX idx_formation_rules_mandatory (is_mandatory),

    CONSTRAINT chk_vehicle_count_range
        CHECK (min_vehicles IS NULL OR max_vehicles IS NULL OR min_vehicles <= max_vehicles),
    CONSTRAINT chk_weight_range
        CHECK (min_total_weight IS NULL OR max_total_weight IS NULL OR min_total_weight <= max_total_weight),
    CONSTRAINT chk_length_range
        CHECK (min_total_length IS NULL OR max_total_length IS NULL OR min_total_length <= max_total_length)
);

COMMENT ON TABLE formation_composition_rules IS 'Validation rules for formation composition';
COMMENT ON COLUMN formation_composition_rules.required_vehicle_types IS 'JSONB array of required vehicle categories';
COMMENT ON COLUMN formation_composition_rules.validation_logic IS 'JSONB structure for complex validation rules';

-- ============================================================================
-- FORMATION VARIANTS AND ALTERNATIVES
-- ============================================================================

-- Formation variants (different configurations of the same basic formation)
CREATE TABLE formation_variants (
    id BIGSERIAL PRIMARY KEY,
    base_formation_id BIGINT NOT NULL REFERENCES formations(id) ON DELETE CASCADE,

    -- Variant identification
    variant_name VARCHAR(255) NOT NULL,
    variant_type VARCHAR(100), -- seasonal, operational, maintenance, etc.

    -- Variant characteristics that differ from base
    variant_length DECIMAL(10,3),
    variant_weight DECIMAL(12,3),
    variant_speed DECIMAL(8,2),
    variant_capacity INTEGER, -- Passenger or freight capacity

    -- Operational context
    operational_season VARCHAR(50), -- summer, winter, all-year
    operational_service VARCHAR(100), -- express, regional, freight, etc.
    min_service_temperature DECIMAL(5,1), -- Minimum operating temperature in °C
    max_service_temperature DECIMAL(5,1), -- Maximum operating temperature in °C

    -- Variant configuration differences
    configuration_changes JSONB, -- JSON describing changes from base formation

    -- Validity and usage
    valid_from DATE,
    valid_to DATE,
    is_active BOOLEAN DEFAULT TRUE,

    -- Additional variant data
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_formation_variants_base (base_formation_id),
    INDEX idx_formation_variants_type (variant_type),
    INDEX idx_formation_variants_active (is_active),

    CONSTRAINT chk_variant_temperature_range
        CHECK (min_service_temperature IS NULL OR max_service_temperature IS NULL OR
               min_service_temperature <= max_service_temperature),
    CONSTRAINT chk_variant_validity_range
        CHECK (valid_from IS NULL OR valid_to IS NULL OR valid_from <= valid_to)
);

COMMENT ON TABLE formation_variants IS 'Formation variants for different operational contexts';
COMMENT ON COLUMN formation_variants.configuration_changes IS 'JSONB describing differences from base formation';
COMMENT ON COLUMN formation_variants.operational_season IS 'Operational season (summer, winter, all-year)';

-- ============================================================================
-- FORMATION EQUIPMENT AND SYSTEMS
-- ============================================================================

-- Formation-level equipment and systems
CREATE TABLE formation_equipment (
    id BIGSERIAL PRIMARY KEY,
    formation_id BIGINT NOT NULL REFERENCES formations(id) ON DELETE CASCADE,

    -- Equipment identification
    equipment_name VARCHAR(255) NOT NULL,
    equipment_type VARCHAR(100), -- communication, safety, comfort, etc.
    equipment_category VARCHAR(100), -- mandatory, optional, auxiliary

    -- Equipment specifications
    manufacturer VARCHAR(255),
    model VARCHAR(255),
    serial_number VARCHAR(255),

    -- Installation details
    installation_position VARCHAR(100), -- front, rear, distributed, etc.
    installation_date DATE,

    -- Operational characteristics
    power_consumption DECIMAL(10,2), -- Power consumption in kW
    operating_voltage DECIMAL(8,2), -- Operating voltage in V
    weight DECIMAL(8,3), -- Equipment weight in kg

    -- Maintenance requirements
    maintenance_interval_km DECIMAL(12,2), -- Maintenance interval in kilometers
    maintenance_interval_days INTEGER, -- Maintenance interval in days
    last_maintenance_date DATE,

    -- Equipment status
    is_operational BOOLEAN DEFAULT TRUE,
    is_mandatory BOOLEAN DEFAULT FALSE,

    -- Units
    power_unit VARCHAR(10) DEFAULT 'kW',
    voltage_unit VARCHAR(10) DEFAULT 'V',
    weight_unit VARCHAR(10) DEFAULT 'kg',
    distance_unit VARCHAR(10) DEFAULT 'km',

    -- Additional equipment data
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_formation_equipment_formation (formation_id),
    INDEX idx_formation_equipment_type (equipment_type),
    INDEX idx_formation_equipment_operational (is_operational),
    INDEX idx_formation_equipment_mandatory (is_mandatory),

    CONSTRAINT chk_equipment_positive_values
        CHECK (power_consumption >= 0 AND operating_voltage >= 0 AND weight >= 0)
);

COMMENT ON TABLE formation_equipment IS 'Equipment and systems at formation level';
COMMENT ON COLUMN formation_equipment.installation_position IS 'Where equipment is installed in formation';
COMMENT ON COLUMN formation_equipment.is_mandatory IS 'Whether equipment is mandatory for operation';

-- ============================================================================
-- FORMATION OPERATIONAL PARAMETERS
-- ============================================================================

-- Operational parameters and restrictions for formations
CREATE TABLE formation_operational_parameters (
    id BIGSERIAL PRIMARY KEY,
    formation_id BIGINT NOT NULL REFERENCES formations(id) ON DELETE CASCADE,

    -- Operating environment restrictions
    min_operating_temperature DECIMAL(5,1), -- Minimum temperature in °C
    max_operating_temperature DECIMAL(5,1), -- Maximum temperature in °C
    max_operating_altitude DECIMAL(8,2), -- Maximum altitude in meters
    max_operating_gradient DECIMAL(6,3), -- Maximum gradient in %

    -- Infrastructure compatibility
    min_platform_length DECIMAL(8,2), -- Minimum platform length required in meters
    min_curve_radius DECIMAL(8,2), -- Minimum curve radius in meters
    track_gauge_compatibility JSONB, -- Compatible track gauges

    -- Loading and capacity constraints
    max_passenger_capacity INTEGER, -- Maximum passenger capacity
    max_freight_capacity DECIMAL(12,3), -- Maximum freight capacity in tonnes
    loading_gauge_profile VARCHAR(100), -- Loading gauge profile designation

    -- Operational speed restrictions
    max_speed_curves DECIMAL(6,2), -- Maximum speed in curves in km/h
    max_speed_freight DECIMAL(6,2), -- Maximum speed with freight in km/h
    max_speed_passenger DECIMAL(6,2), -- Maximum speed with passengers in km/h

    -- Environmental and noise restrictions
    noise_level_db DECIMAL(5,2), -- Noise level in dB
    emission_class VARCHAR(50), -- Emission class designation

    -- Units
    temperature_unit VARCHAR(10) DEFAULT '°C',
    distance_unit VARCHAR(10) DEFAULT 'm',
    weight_unit VARCHAR(10) DEFAULT 't',
    speed_unit VARCHAR(10) DEFAULT 'km/h',
    noise_unit VARCHAR(10) DEFAULT 'dB',

    -- Additional operational data
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(formation_id),

    CONSTRAINT chk_operational_temperature_range
        CHECK (min_operating_temperature IS NULL OR max_operating_temperature IS NULL OR
               min_operating_temperature <= max_operating_temperature),
    CONSTRAINT chk_operational_positive_values
        CHECK (max_operating_altitude >= 0 AND max_passenger_capacity >= 0 AND max_freight_capacity >= 0)
);

COMMENT ON TABLE formation_operational_parameters IS 'Operational parameters and restrictions for formations';
COMMENT ON COLUMN formation_operational_parameters.track_gauge_compatibility IS 'JSONB array of compatible track gauges';
COMMENT ON COLUMN formation_operational_parameters.loading_gauge_profile IS 'Loading gauge profile (UIC, etc.)';

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Formation indexes
CREATE INDEX idx_formations_base_element ON formations(base_element_id);
CREATE INDEX idx_formations_type ON formations(formation_type);
CREATE INDEX idx_formations_weight_range ON formations(tare_weight, brutto_weight);
CREATE INDEX idx_formations_speed ON formations(speed);
CREATE INDEX idx_formations_created ON formations(created_at);
CREATE INDEX idx_formations_updated ON formations(updated_at);

-- Formation rules indexes
CREATE INDEX idx_formation_rules_updated ON formation_composition_rules(updated_at);
CREATE INDEX idx_formation_rules_priority ON formation_composition_rules(rule_priority);

-- Formation variants indexes
CREATE INDEX idx_formation_variants_updated ON formation_variants(updated_at);
CREATE INDEX idx_formation_variants_validity ON formation_variants(valid_from, valid_to);
CREATE INDEX idx_formation_variants_season ON formation_variants(operational_season);

-- Formation equipment indexes
CREATE INDEX idx_formation_equipment_updated ON formation_equipment(updated_at);
CREATE INDEX idx_formation_equipment_category ON formation_equipment(equipment_category);
CREATE INDEX idx_formation_equipment_maintenance ON formation_equipment(last_maintenance_date);

-- Formation operational parameters indexes
CREATE INDEX idx_formation_operational_updated ON formation_operational_parameters(updated_at);
CREATE INDEX idx_formation_operational_temperature ON formation_operational_parameters(min_operating_temperature, max_operating_temperature);

-- ============================================================================
-- TRIGGERS FOR AUTOMATIC UPDATES
-- ============================================================================

-- Apply timestamp triggers
CREATE TRIGGER trigger_formations_updated_at
    BEFORE UPDATE ON formations
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_formation_composition_rules_updated_at
    BEFORE UPDATE ON formation_composition_rules
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_formation_variants_updated_at
    BEFORE UPDATE ON formation_variants
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_formation_equipment_updated_at
    BEFORE UPDATE ON formation_equipment
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_formation_operational_parameters_updated_at
    BEFORE UPDATE ON formation_operational_parameters
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

-- ============================================================================
-- VALIDATION FUNCTIONS
-- ============================================================================

-- Function to validate formation composition
CREATE OR REPLACE FUNCTION validate_formation_composition()
RETURNS TRIGGER AS $$
DECLARE
    vehicle_count INTEGER;
    total_length DECIMAL(10,3);
    total_weight DECIMAL(12,3);
BEGIN
    -- Count vehicles in formation
    SELECT COUNT(*) INTO vehicle_count
    FROM train_order
    WHERE formation_id = NEW.formation_id;

    -- Calculate total length and weight from vehicles
    SELECT
        COALESCE(SUM(v.length), 0),
        COALESCE(SUM(v.tare_weight), 0)
    INTO total_length, total_weight
    FROM train_order to_item
    JOIN vehicles v ON to_item.vehicle_id = v.id
    WHERE to_item.formation_id = NEW.formation_id;

    -- Update formation totals if they're not manually set
    UPDATE formations SET
        length = CASE WHEN length IS NULL THEN total_length ELSE length END,
        tare_weight = CASE WHEN tare_weight IS NULL THEN total_weight ELSE tare_weight END,
        number_of_vehicles = vehicle_count
    WHERE id = NEW.formation_id;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Apply composition validation trigger
CREATE TRIGGER trigger_validate_formation_composition
    AFTER INSERT OR UPDATE OR DELETE ON train_order
    FOR EACH ROW EXECUTE FUNCTION validate_formation_composition();

-- Function to validate train order sequence
CREATE OR REPLACE FUNCTION validate_train_order_sequence()
RETURNS TRIGGER AS $$
DECLARE
    gap_exists BOOLEAN;
BEGIN
    -- Check for gaps in order sequence
    SELECT EXISTS(
        SELECT 1 FROM generate_series(1, (
            SELECT MAX(order_number) FROM train_order WHERE formation_id = NEW.formation_id
        )) AS seq(order_num)
        WHERE seq.order_num NOT IN (
            SELECT order_number FROM train_order WHERE formation_id = NEW.formation_id
        )
    ) INTO gap_exists;

    IF gap_exists THEN
        RAISE WARNING 'Gaps detected in train order sequence for formation %', NEW.formation_id;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Apply train order validation trigger
CREATE TRIGGER trigger_validate_train_order_sequence
    AFTER INSERT OR UPDATE ON train_order
    FOR EACH ROW EXECUTE FUNCTION validate_train_order_sequence();

-- Function to auto-calculate formation characteristics
CREATE OR REPLACE FUNCTION calculate_formation_characteristics()
RETURNS TRIGGER AS $$
DECLARE
    calc_length DECIMAL(10,3);
    calc_weight DECIMAL(12,3);
    calc_axles INTEGER;
    calc_max_speed DECIMAL(8,2);
BEGIN
    -- Calculate formation characteristics from constituent vehicles
    SELECT
        COALESCE(SUM(v.length), 0),
        COALESCE(SUM(v.tare_weight), 0),
        COALESCE(SUM(v.number_of_driven_axles + v.number_of_non_driven_axles), 0),
        COALESCE(MIN(v.speed), 0)
    INTO calc_length, calc_weight, calc_axles, calc_max_speed
    FROM train_order to_item
    JOIN vehicles v ON to_item.vehicle_id = v.id
    WHERE to_item.formation_id = NEW.id;

    -- Update calculated values if not manually set
    NEW.length := COALESCE(NEW.length, calc_length);
    NEW.tare_weight := COALESCE(NEW.tare_weight, calc_weight);
    NEW.number_of_axles := COALESCE(NEW.number_of_axles, calc_axles);
    NEW.speed := COALESCE(NEW.speed, calc_max_speed);

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Apply formation characteristics calculation trigger
CREATE TRIGGER trigger_calculate_formation_characteristics
    BEFORE INSERT OR UPDATE ON formations
    FOR EACH ROW EXECUTE FUNCTION calculate_formation_characteristics();