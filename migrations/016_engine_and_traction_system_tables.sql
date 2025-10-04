-- Engine and Traction System Tables for RailML 3.3 Rollingstock
-- This migration creates tables for engines, traction systems, and power modes
-- Includes tractive effort, power characteristics, and electrification systems

SET search_path TO railml_rollingstock, railml_infrastructure, public;

-- ============================================================================
-- ENGINE TABLES
-- ============================================================================

-- Main engine table for vehicles
CREATE TABLE engines (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES rs_base_elements(id) ON DELETE CASCADE,

    -- Parent vehicle reference
    vehicle_id BIGINT NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,

    -- Engine identification
    engine_name VARCHAR(255),
    engine_type VARCHAR(100),

    -- Additional engine attributes
    additional_attributes JSONB,

    -- Metadata
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    INDEX idx_engines_vehicle (vehicle_id)
);

COMMENT ON TABLE engines IS 'Traction engines for vehicles (source: rollingstock3.xsd Engine)';
COMMENT ON COLUMN engines.vehicle_id IS 'Reference to parent vehicle';

-- ============================================================================
-- TRACTION MODE TABLES
-- ============================================================================

-- Traction modes for engines (each engine can have multiple power modes)
CREATE TABLE traction_modes (
    id BIGSERIAL PRIMARY KEY,
    engine_id BIGINT NOT NULL REFERENCES engines(id) ON DELETE CASCADE,

    -- Mode characteristics
    mode_id INTEGER REFERENCES enum_traction_mode(id),
    is_primary_mode BOOLEAN DEFAULT FALSE,

    -- Electrification system reference
    electrification_system_ref BIGINT REFERENCES railml_infrastructure.electrification_systems(id),

    -- Additional mode attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_traction_modes_engine (engine_id),
    INDEX idx_traction_modes_electrification (electrification_system_ref)
);

COMMENT ON TABLE traction_modes IS 'Power modes for engines with electrification system references (source: rollingstock3.xsd TractionMode)';
COMMENT ON COLUMN traction_modes.is_primary_mode IS 'Flag whether this is the primary traction mode';
COMMENT ON COLUMN traction_modes.electrification_system_ref IS 'Reference to electrification system from infrastructure';

-- ============================================================================
-- TRACTION DATA TABLES
-- ============================================================================

-- Traction characteristics for each power mode
CREATE TABLE traction_data (
    id BIGSERIAL PRIMARY KEY,
    traction_mode_id BIGINT NOT NULL REFERENCES traction_modes(id) ON DELETE CASCADE,

    -- Basic traction parameters
    max_tractive_effort DECIMAL(12,2), -- Maximum tractive force in Newton
    tractive_power DECIMAL(12,2), -- Tractive power in Watt

    -- Units
    force_unit VARCHAR(10) DEFAULT 'N',
    power_unit VARCHAR(10) DEFAULT 'W',

    -- Reference to detailed tractive effort curve
    tractive_effort_curve_id BIGINT REFERENCES rs_curves(id),

    -- Additional traction data
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(traction_mode_id),

    CONSTRAINT chk_traction_positive_values
        CHECK (max_tractive_effort >= 0 AND tractive_power >= 0)
);

COMMENT ON TABLE traction_data IS 'Detailed traction characteristics for power modes (source: rollingstock3.xsd Traction)';
COMMENT ON COLUMN traction_data.max_tractive_effort IS 'Maximum tractive force at wheels in Newton';
COMMENT ON COLUMN traction_data.tractive_power IS 'Tractive power at the wheel in Watt';
COMMENT ON COLUMN traction_data.tractive_effort_curve_id IS 'Reference to detailed tractive effort curve';

-- ============================================================================
-- FORMATION ENGINE TABLES (for complete formations)
-- ============================================================================

-- Train engines for formations (overall traction characteristics)
CREATE TABLE train_engines (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES rs_base_elements(id) ON DELETE CASCADE,

    -- Formation reference (will be defined in formation tables)
    formation_id BIGINT NOT NULL, -- References formations table

    -- Overall acceleration characteristics
    max_acceleration DECIMAL(8,4), -- Maximum acceleration in m/s²
    mean_acceleration DECIMAL(8,4), -- Mean acceleration in m/s²

    -- Operational constraints
    min_time_hold_speed INTERVAL, -- Minimum time to hold speed after acceleration

    -- Units
    acceleration_unit VARCHAR(10) DEFAULT 'm/s²',

    -- Additional attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    INDEX idx_train_engines_formation (formation_id),

    CONSTRAINT chk_train_engine_accelerations
        CHECK (max_acceleration >= 0 AND mean_acceleration >= 0 AND mean_acceleration <= max_acceleration)
);

COMMENT ON TABLE train_engines IS 'Overall traction characteristics for formations (source: rollingstock3.xsd TrainEngine)';
COMMENT ON COLUMN train_engines.max_acceleration IS 'Maximum acceleration possible with traction system in m/s²';
COMMENT ON COLUMN train_engines.mean_acceleration IS 'Mean acceleration possible with traction system in m/s²';
COMMENT ON COLUMN train_engines.min_time_hold_speed IS 'Minimum time to maintain speed after acceleration';

-- Formation traction modes (for train engines)
CREATE TABLE train_traction_modes (
    id BIGSERIAL PRIMARY KEY,
    train_engine_id BIGINT NOT NULL REFERENCES train_engines(id) ON DELETE CASCADE,

    -- Mode characteristics
    mode_id INTEGER REFERENCES enum_traction_mode(id),
    is_primary_mode BOOLEAN DEFAULT FALSE,

    -- Electrification system reference
    electrification_system_ref BIGINT REFERENCES railml_infrastructure.electrification_systems(id),

    -- Additional mode attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_train_traction_modes_engine (train_engine_id),
    INDEX idx_train_traction_modes_electrification (electrification_system_ref)
);

COMMENT ON TABLE train_traction_modes IS 'Traction modes for train engines (source: rollingstock3.xsd TractionMode in TrainEngine)';

-- Formation traction data
CREATE TABLE train_traction_data (
    id BIGSERIAL PRIMARY KEY,
    train_traction_mode_id BIGINT NOT NULL REFERENCES train_traction_modes(id) ON DELETE CASCADE,

    -- Basic traction parameters for entire formation
    max_tractive_effort DECIMAL(15,2), -- Maximum tractive force in Newton
    tractive_power DECIMAL(15,2), -- Tractive power in Watt

    -- Units
    force_unit VARCHAR(10) DEFAULT 'N',
    power_unit VARCHAR(10) DEFAULT 'W',

    -- Reference to detailed tractive effort curve
    tractive_effort_curve_id BIGINT REFERENCES rs_curves(id),

    -- Additional traction data
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(train_traction_mode_id),

    CONSTRAINT chk_train_traction_positive_values
        CHECK (max_tractive_effort >= 0 AND tractive_power >= 0)
);

COMMENT ON TABLE train_traction_data IS 'Traction data for complete formations (source: rollingstock3.xsd Traction in TrainEngine)';

-- ============================================================================
-- DAVIES FORMULA FOR TRAIN RESISTANCE
-- ============================================================================

-- Davies formula parameters for train driving resistance calculations
CREATE TABLE davies_formula_factors (
    id BIGSERIAL PRIMARY KEY,

    -- Can be associated with train driving resistance
    train_resistance_id BIGINT, -- Will reference train_driving_resistance table

    -- Davies formula coefficients (R = A + B*v + C*v²)
    constant_factor_a DECIMAL(12,6) NOT NULL, -- Constant factor A
    speed_dependent_factor_b DECIMAL(12,6) NOT NULL, -- Speed-dependent factor B
    square_speed_dependent_factor_c DECIMAL(12,6) NOT NULL, -- Square speed-dependent factor C

    -- Mass dependency flag
    mass_dependent BOOLEAN DEFAULT FALSE,

    -- Additional attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_davies_formula_train_resistance (train_resistance_id)
);

COMMENT ON TABLE davies_formula_factors IS 'Davies formula coefficients for driving resistance calculation (source: rollingstock3.xsd DaviesFormula)';
COMMENT ON COLUMN davies_formula_factors.constant_factor_a IS 'Constant resistance factor A in Davies formula';
COMMENT ON COLUMN davies_formula_factors.speed_dependent_factor_b IS 'Speed-dependent factor B in Davies formula';
COMMENT ON COLUMN davies_formula_factors.square_speed_dependent_factor_c IS 'Square speed-dependent factor C in Davies formula';

-- ============================================================================
-- TRAIN DRIVING RESISTANCE
-- ============================================================================

-- Overall driving resistance for complete formations
CREATE TABLE train_driving_resistance (
    id BIGSERIAL PRIMARY KEY,

    -- Formation reference
    formation_id BIGINT NOT NULL, -- References formations table

    -- Basic resistance parameters
    tunnel_factor DECIMAL(6,4), -- Factor for tunnel resistance

    -- Air drag parameters for entire formation
    air_drag_coefficient DECIMAL(8,6),
    cross_section_area DECIMAL(8,4), -- in square meters
    rolling_resistance DECIMAL(8,6), -- Force per weight unit (N/kN)

    -- Units
    area_unit VARCHAR(10) DEFAULT 'm²',
    force_unit VARCHAR(10) DEFAULT 'N/kN',

    -- Reference to detailed resistance curve
    resistance_curve_id BIGINT REFERENCES rs_curves(id),

    -- Mass dependency flag
    mass_dependent BOOLEAN DEFAULT FALSE,

    -- Davies formula reference
    davies_formula_id BIGINT REFERENCES davies_formula_factors(id),

    -- Additional attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(formation_id),
    INDEX idx_train_driving_resistance_davies (davies_formula_id)
);

COMMENT ON TABLE train_driving_resistance IS 'Driving resistance for complete formations (source: rollingstock3.xsd TrainDrivingResistance)';
COMMENT ON COLUMN train_driving_resistance.tunnel_factor IS 'Factor for additional resistance in tunnels';
COMMENT ON COLUMN train_driving_resistance.davies_formula_id IS 'Reference to Davies formula coefficients';

-- Add the back-reference to davies formula
ALTER TABLE davies_formula_factors
ADD CONSTRAINT fk_davies_formula_train_resistance
FOREIGN KEY (train_resistance_id) REFERENCES train_driving_resistance(id) ON DELETE CASCADE;

-- ============================================================================
-- POWER SYSTEM EXTENSIONS
-- ============================================================================

-- Extended power system characteristics
CREATE TABLE power_system_extensions (
    id BIGSERIAL PRIMARY KEY,
    engine_id BIGINT NOT NULL REFERENCES engines(id) ON DELETE CASCADE,

    -- Energy storage systems
    battery_capacity DECIMAL(12,2), -- Battery capacity in kWh
    battery_voltage DECIMAL(8,2), -- Battery voltage in V

    -- Fuel systems
    fuel_capacity DECIMAL(10,2), -- Fuel tank capacity in liters
    fuel_type VARCHAR(100), -- Diesel, gas, hydrogen, etc.

    -- Electrical characteristics
    nominal_voltage DECIMAL(8,2), -- Nominal voltage in V
    nominal_current DECIMAL(8,2), -- Nominal current in A
    power_factor DECIMAL(4,3), -- Power factor (0-1)

    -- Efficiency characteristics
    energy_efficiency DECIMAL(5,3), -- Energy efficiency ratio (0-1)
    regenerative_braking BOOLEAN DEFAULT FALSE, -- Supports regenerative braking

    -- Units
    energy_unit VARCHAR(10) DEFAULT 'kWh',
    voltage_unit VARCHAR(10) DEFAULT 'V',
    current_unit VARCHAR(10) DEFAULT 'A',
    fuel_unit VARCHAR(10) DEFAULT 'l',

    -- Additional power system data
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(engine_id),

    CONSTRAINT chk_power_system_positive_values
        CHECK (battery_capacity >= 0 AND battery_voltage >= 0 AND fuel_capacity >= 0)
);

COMMENT ON TABLE power_system_extensions IS 'Extended power system characteristics for engines';
COMMENT ON COLUMN power_system_extensions.battery_capacity IS 'Battery energy capacity in kWh';
COMMENT ON COLUMN power_system_extensions.regenerative_braking IS 'Whether system supports energy recovery';

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Engine and traction indexes
CREATE INDEX idx_engines_updated ON engines(updated_at);
CREATE INDEX idx_traction_modes_mode ON traction_modes(mode_id);
CREATE INDEX idx_traction_modes_primary ON traction_modes(is_primary_mode);
CREATE INDEX idx_traction_data_effort_range ON traction_data(max_tractive_effort);
CREATE INDEX idx_traction_data_power_range ON traction_data(tractive_power);

-- Train engine indexes
CREATE INDEX idx_train_engines_updated ON train_engines(updated_at);
CREATE INDEX idx_train_traction_modes_mode ON train_traction_modes(mode_id);
CREATE INDEX idx_train_traction_data_effort ON train_traction_data(max_tractive_effort);

-- Resistance indexes
CREATE INDEX idx_train_resistance_updated ON train_driving_resistance(updated_at);
CREATE INDEX idx_davies_formula_created ON davies_formula_factors(created_at);

-- Power system indexes
CREATE INDEX idx_power_systems_fuel_type ON power_system_extensions(fuel_type);
CREATE INDEX idx_power_systems_regenerative ON power_system_extensions(regenerative_braking);

-- ============================================================================
-- TRIGGERS FOR AUTOMATIC UPDATES
-- ============================================================================

-- Apply timestamp triggers
CREATE TRIGGER trigger_engines_updated_at
    BEFORE UPDATE ON engines
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_train_engines_updated_at
    BEFORE UPDATE ON train_engines
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_train_driving_resistance_updated_at
    BEFORE UPDATE ON train_driving_resistance
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

-- ============================================================================
-- VALIDATION FUNCTIONS
-- ============================================================================

-- Function to validate traction characteristics
CREATE OR REPLACE FUNCTION validate_traction_data()
RETURNS TRIGGER AS $$
BEGIN
    -- Ensure power and force values are reasonable
    IF NEW.tractive_power IS NOT NULL AND NEW.max_tractive_effort IS NOT NULL THEN
        -- Basic physics check: Power = Force × Speed (at some reasonable speed)
        -- This is just a sanity check, not a strict validation
        IF NEW.tractive_power > 0 AND NEW.max_tractive_effort = 0 THEN
            RAISE WARNING 'Vehicle has tractive power but no tractive effort - verify configuration';
        END IF;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Apply traction validation trigger
CREATE TRIGGER trigger_validate_traction_data
    BEFORE INSERT OR UPDATE ON traction_data
    FOR EACH ROW EXECUTE FUNCTION validate_traction_data();

-- Function to ensure only one primary mode per engine
CREATE OR REPLACE FUNCTION validate_primary_traction_mode()
RETURNS TRIGGER AS $$
BEGIN
    -- If setting this mode as primary, unset others for the same engine
    IF NEW.is_primary_mode = TRUE THEN
        UPDATE traction_modes
        SET is_primary_mode = FALSE
        WHERE engine_id = NEW.engine_id AND id != NEW.id;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Apply primary mode validation trigger
CREATE TRIGGER trigger_validate_primary_traction_mode
    BEFORE INSERT OR UPDATE ON traction_modes
    FOR EACH ROW EXECUTE FUNCTION validate_primary_traction_mode();

-- Same for train traction modes
CREATE TRIGGER trigger_validate_primary_train_traction_mode
    BEFORE INSERT OR UPDATE ON train_traction_modes
    FOR EACH ROW EXECUTE FUNCTION validate_primary_traction_mode();