-- Brake System and Safety Tables for RailML 3.3 Rollingstock
-- This migration creates tables for brake systems, safety equipment, and deceleration characteristics
-- Includes vehicle brakes, train brakes, auxiliary brakes, and brake performance curves

SET search_path TO railml_rollingstock, railml_infrastructure, public;

-- ============================================================================
-- BRAKE SYSTEM TABLES
-- ============================================================================

-- Main brake systems for vehicles
CREATE TABLE vehicle_brake_systems (
    id BIGSERIAL PRIMARY KEY,
    vehicle_id BIGINT NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,

    -- Brake system identification
    brake_system_name VARCHAR(255),
    brake_system_type VARCHAR(100),

    -- Air brake characteristics
    air_brake_application_position_id INTEGER REFERENCES enum_air_brake_application_direction(id),

    -- Brake operation mode
    brake_operation_id INTEGER REFERENCES enum_brake_operation_type(id),

    -- Primary brake type
    brake_type_id INTEGER REFERENCES enum_brake_type(id),

    -- Brake performance metrics
    brake_percentage DECIMAL(6,2), -- Brake percentage (brake mass / vehicle mass * 100)
    brake_mass DECIMAL(10,3), -- Mass in tonnes used for brake calculation

    -- Additional brake attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_vehicle_brake_systems_vehicle (vehicle_id),
    INDEX idx_vehicle_brake_systems_type (brake_type_id),

    CONSTRAINT chk_brake_percentage_valid CHECK (brake_percentage >= 0 AND brake_percentage <= 200),
    CONSTRAINT chk_brake_mass_positive CHECK (brake_mass >= 0)
);

COMMENT ON TABLE vehicle_brake_systems IS 'Brake systems for individual vehicles (source: rollingstock3.xsd tBrakeSystem in Brakes)';
COMMENT ON COLUMN vehicle_brake_systems.brake_percentage IS 'Brake percentage: (brake mass / vehicle mass) * 100';
COMMENT ON COLUMN vehicle_brake_systems.brake_mass IS 'Mass in tonnes used for brake force calculation';

-- ============================================================================
-- AUXILIARY BRAKE SYSTEMS
-- ============================================================================

-- Auxiliary brakes working with main brake systems
CREATE TABLE auxiliary_brake_systems (
    id BIGSERIAL PRIMARY KEY,
    vehicle_brake_system_id BIGINT NOT NULL REFERENCES vehicle_brake_systems(id) ON DELETE CASCADE,

    -- Auxiliary brake type
    auxiliary_brake_type_id INTEGER REFERENCES enum_auxiliary_brake_type(id),

    -- Brake activation status
    is_active BOOLEAN DEFAULT FALSE,

    -- Performance characteristics
    brake_force DECIMAL(12,2), -- Brake force in Newton
    effectiveness_factor DECIMAL(5,4), -- Effectiveness factor (0-1)

    -- Operating conditions
    min_operating_speed DECIMAL(8,2), -- Minimum speed for operation in km/h
    max_operating_speed DECIMAL(8,2), -- Maximum speed for operation in km/h

    -- Units
    force_unit VARCHAR(10) DEFAULT 'N',
    speed_unit VARCHAR(10) DEFAULT 'km/h',

    -- Additional attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_auxiliary_brakes_type (auxiliary_brake_type_id),
    INDEX idx_auxiliary_brakes_active (is_active),

    CONSTRAINT chk_aux_brake_speed_range
        CHECK (min_operating_speed IS NULL OR max_operating_speed IS NULL OR
               min_operating_speed <= max_operating_speed),
    CONSTRAINT chk_aux_brake_effectiveness
        CHECK (effectiveness_factor >= 0 AND effectiveness_factor <= 1)
);

COMMENT ON TABLE auxiliary_brake_systems IS 'Auxiliary brake systems working with main brakes (source: generic3.xsd tAuxiliaryBrakes)';
COMMENT ON COLUMN auxiliary_brake_systems.is_active IS 'Whether auxiliary brake is active with this brake setting';
COMMENT ON COLUMN auxiliary_brake_systems.effectiveness_factor IS 'Brake effectiveness factor (0 = no effect, 1 = full effect)';

-- ============================================================================
-- VEHICLE BRAKE PERFORMANCE
-- ============================================================================

-- Brake performance characteristics for vehicles
CREATE TABLE vehicle_brake_performance (
    id BIGSERIAL PRIMARY KEY,
    vehicle_id BIGINT NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,

    -- Brake effort curve reference
    brake_effort_curve_id BIGINT REFERENCES rs_curves(id),

    -- Deceleration table reference
    deceleration_curve_id BIGINT REFERENCES rs_curves(id),

    -- Performance metrics
    max_deceleration DECIMAL(6,3), -- Maximum deceleration in m/s²
    emergency_deceleration DECIMAL(6,3), -- Emergency brake deceleration in m/s²

    -- Stopping distances
    stopping_distance_100kmh DECIMAL(8,2), -- Stopping distance from 100 km/h in meters
    stopping_distance_max_speed DECIMAL(8,2), -- Stopping distance from max speed in meters

    -- Units
    deceleration_unit VARCHAR(10) DEFAULT 'm/s²',
    distance_unit VARCHAR(10) DEFAULT 'm',

    -- Additional performance data
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(vehicle_id),

    CONSTRAINT chk_brake_deceleration_positive
        CHECK (max_deceleration >= 0 AND emergency_deceleration >= 0),
    CONSTRAINT chk_brake_stopping_distance_positive
        CHECK (stopping_distance_100kmh >= 0 AND stopping_distance_max_speed >= 0)
);

COMMENT ON TABLE vehicle_brake_performance IS 'Brake performance characteristics for vehicles (source: rollingstock3.xsd Brakes)';
COMMENT ON COLUMN vehicle_brake_performance.brake_effort_curve_id IS 'Reference to brake effort vs speed curve';
COMMENT ON COLUMN vehicle_brake_performance.deceleration_curve_id IS 'Reference to deceleration vs speed curve';

-- ============================================================================
-- FORMATION BRAKE SYSTEMS
-- ============================================================================

-- Brake systems for complete formations
CREATE TABLE formation_brake_systems (
    id BIGSERIAL PRIMARY KEY,
    formation_id BIGINT NOT NULL, -- References formations table

    -- Formation brake identification
    brake_system_name VARCHAR(255),
    brake_system_type VARCHAR(100),

    -- Air brake characteristics for formation
    air_brake_application_position_id INTEGER REFERENCES enum_air_brake_application_direction(id),

    -- Formation brake operation mode
    brake_operation_id INTEGER REFERENCES enum_brake_operation_type(id),

    -- Primary brake type for formation
    brake_type_id INTEGER REFERENCES enum_brake_type(id),

    -- Formation brake performance metrics
    formation_brake_percentage DECIMAL(6,2), -- Overall formation brake percentage
    formation_brake_mass DECIMAL(12,3), -- Total brake mass in tonnes

    -- Brake force distribution
    brake_force_distribution JSONB, -- Distribution of brake forces across vehicles

    -- Additional formation brake attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_formation_brake_systems_formation (formation_id),
    INDEX idx_formation_brake_systems_type (brake_type_id),

    CONSTRAINT chk_formation_brake_percentage_valid
        CHECK (formation_brake_percentage >= 0 AND formation_brake_percentage <= 200),
    CONSTRAINT chk_formation_brake_mass_positive
        CHECK (formation_brake_mass >= 0)
);

COMMENT ON TABLE formation_brake_systems IS 'Brake systems for complete formations (source: rollingstock3.xsd tBrakeSystem in Formation)';
COMMENT ON COLUMN formation_brake_systems.formation_brake_percentage IS 'Overall brake percentage for entire formation';
COMMENT ON COLUMN formation_brake_systems.brake_force_distribution IS 'JSONB data describing brake force distribution';

-- ============================================================================
-- FORMATION BRAKE PERFORMANCE
-- ============================================================================

-- Brake performance for complete formations
CREATE TABLE formation_brake_performance (
    id BIGSERIAL PRIMARY KEY,
    formation_id BIGINT NOT NULL, -- References formations table

    -- Deceleration characteristics for formation
    deceleration_curve_id BIGINT REFERENCES rs_curves(id),

    -- Formation performance metrics
    max_formation_deceleration DECIMAL(6,3), -- Maximum formation deceleration in m/s²
    emergency_formation_deceleration DECIMAL(6,3), -- Emergency deceleration in m/s²

    -- Formation stopping distances
    formation_stopping_distance_100kmh DECIMAL(10,2), -- From 100 km/h in meters
    formation_stopping_distance_max_speed DECIMAL(10,2), -- From max speed in meters

    -- Brake force characteristics
    total_brake_force DECIMAL(15,2), -- Total brake force in Newton
    distributed_brake_force JSONB, -- Brake force distribution per vehicle

    -- Units
    deceleration_unit VARCHAR(10) DEFAULT 'm/s²',
    distance_unit VARCHAR(10) DEFAULT 'm',
    force_unit VARCHAR(10) DEFAULT 'N',

    -- Additional performance data
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(formation_id),

    CONSTRAINT chk_formation_deceleration_positive
        CHECK (max_formation_deceleration >= 0 AND emergency_formation_deceleration >= 0),
    CONSTRAINT chk_formation_stopping_distance_positive
        CHECK (formation_stopping_distance_100kmh >= 0 AND formation_stopping_distance_max_speed >= 0)
);

COMMENT ON TABLE formation_brake_performance IS 'Brake performance for complete formations (source: rollingstock3.xsd decelerationTable in Formation)';
COMMENT ON COLUMN formation_brake_performance.distributed_brake_force IS 'JSONB data for brake force per vehicle';

-- ============================================================================
-- SAFETY SYSTEMS
-- ============================================================================

-- Safety and protection systems for vehicles
CREATE TABLE vehicle_safety_systems (
    id BIGSERIAL PRIMARY KEY,
    vehicle_id BIGINT NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,

    -- Safety system identification
    safety_system_name VARCHAR(255),
    safety_system_type VARCHAR(100),

    -- Emergency brake systems
    has_emergency_brake_override BOOLEAN DEFAULT FALSE,
    emergency_brake_response_time DECIMAL(6,3), -- Response time in seconds

    -- Dead man's switch / vigilance systems
    has_dead_mans_switch BOOLEAN DEFAULT FALSE,
    vigilance_interval INTERVAL, -- Vigilance check interval

    -- Train protection systems
    has_atp_system BOOLEAN DEFAULT FALSE, -- Automatic Train Protection
    atp_system_type VARCHAR(100),
    has_etcs BOOLEAN DEFAULT FALSE, -- European Train Control System
    etcs_level VARCHAR(10), -- ETCS Level (1, 2, 3)

    -- Fire safety systems
    has_fire_detection BOOLEAN DEFAULT FALSE,
    has_fire_suppression BOOLEAN DEFAULT FALSE,

    -- Communication systems
    has_gsm_r BOOLEAN DEFAULT FALSE, -- GSM-R communication
    has_radio_system BOOLEAN DEFAULT FALSE,
    radio_frequencies JSONB, -- Supported radio frequencies

    -- Units
    time_unit VARCHAR(10) DEFAULT 's',

    -- Additional safety data
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_vehicle_safety_systems_vehicle (vehicle_id),
    INDEX idx_vehicle_safety_systems_atp (has_atp_system),
    INDEX idx_vehicle_safety_systems_etcs (has_etcs),

    CONSTRAINT chk_safety_response_time_positive
        CHECK (emergency_brake_response_time >= 0)
);

COMMENT ON TABLE vehicle_safety_systems IS 'Safety and protection systems for vehicles';
COMMENT ON COLUMN vehicle_safety_systems.emergency_brake_response_time IS 'Emergency brake response time in seconds';
COMMENT ON COLUMN vehicle_safety_systems.etcs_level IS 'ETCS Level (1, 2, 3, STM)';

-- ============================================================================
-- BRAKE MAINTENANCE AND INSPECTION
-- ============================================================================

-- Brake maintenance requirements and schedules
CREATE TABLE brake_maintenance_requirements (
    id BIGSERIAL PRIMARY KEY,
    vehicle_brake_system_id BIGINT NOT NULL REFERENCES vehicle_brake_systems(id) ON DELETE CASCADE,

    -- Maintenance type
    maintenance_type VARCHAR(100), -- Inspection, overhaul, replacement, etc.

    -- Maintenance intervals
    interval_kilometers DECIMAL(12,2), -- Maintenance interval in kilometers
    interval_days INTEGER, -- Maintenance interval in days
    interval_operating_hours DECIMAL(10,2), -- Maintenance interval in operating hours

    -- Last maintenance
    last_maintenance_date DATE,
    last_maintenance_kilometers DECIMAL(12,2),

    -- Next maintenance due
    next_maintenance_date DATE,
    next_maintenance_kilometers DECIMAL(12,2),

    -- Maintenance specifications
    maintenance_description TEXT,
    required_tools JSONB, -- Required tools and equipment
    estimated_duration INTERVAL, -- Estimated maintenance duration

    -- Units
    distance_unit VARCHAR(10) DEFAULT 'km',
    time_unit VARCHAR(10) DEFAULT 'h',

    -- Additional maintenance data
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_brake_maintenance_vehicle_system (vehicle_brake_system_id),
    INDEX idx_brake_maintenance_next_date (next_maintenance_date),

    CONSTRAINT chk_maintenance_intervals_positive
        CHECK (interval_kilometers >= 0 AND interval_days >= 0 AND interval_operating_hours >= 0)
);

COMMENT ON TABLE brake_maintenance_requirements IS 'Brake maintenance requirements and schedules';
COMMENT ON COLUMN brake_maintenance_requirements.interval_kilometers IS 'Maintenance interval in kilometers';
COMMENT ON COLUMN brake_maintenance_requirements.required_tools IS 'JSONB data for required maintenance tools';

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Brake system indexes
CREATE INDEX idx_vehicle_brake_systems_updated ON vehicle_brake_systems(updated_at);
CREATE INDEX idx_vehicle_brake_systems_percentage ON vehicle_brake_systems(brake_percentage);
CREATE INDEX idx_auxiliary_brakes_effectiveness ON auxiliary_brake_systems(effectiveness_factor);

-- Performance indexes
CREATE INDEX idx_vehicle_brake_performance_updated ON vehicle_brake_performance(updated_at);
CREATE INDEX idx_vehicle_brake_performance_max_decel ON vehicle_brake_performance(max_deceleration);
CREATE INDEX idx_formation_brake_performance_updated ON formation_brake_performance(updated_at);

-- Safety system indexes
CREATE INDEX idx_safety_systems_updated ON vehicle_safety_systems(updated_at);
CREATE INDEX idx_safety_systems_etcs_level ON vehicle_safety_systems(etcs_level);

-- Maintenance indexes
CREATE INDEX idx_brake_maintenance_updated ON brake_maintenance_requirements(updated_at);
CREATE INDEX idx_brake_maintenance_type ON brake_maintenance_requirements(maintenance_type);

-- ============================================================================
-- TRIGGERS FOR AUTOMATIC UPDATES
-- ============================================================================

-- Apply timestamp triggers
CREATE TRIGGER trigger_vehicle_brake_systems_updated_at
    BEFORE UPDATE ON vehicle_brake_systems
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_vehicle_brake_performance_updated_at
    BEFORE UPDATE ON vehicle_brake_performance
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_formation_brake_systems_updated_at
    BEFORE UPDATE ON formation_brake_systems
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_formation_brake_performance_updated_at
    BEFORE UPDATE ON formation_brake_performance
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_vehicle_safety_systems_updated_at
    BEFORE UPDATE ON vehicle_safety_systems
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_brake_maintenance_requirements_updated_at
    BEFORE UPDATE ON brake_maintenance_requirements
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

-- ============================================================================
-- VALIDATION FUNCTIONS
-- ============================================================================

-- Function to validate brake performance consistency
CREATE OR REPLACE FUNCTION validate_brake_performance()
RETURNS TRIGGER AS $$
BEGIN
    -- Emergency deceleration should be higher than or equal to normal max deceleration
    IF NEW.max_deceleration IS NOT NULL AND NEW.emergency_deceleration IS NOT NULL THEN
        IF NEW.emergency_deceleration < NEW.max_deceleration THEN
            RAISE WARNING 'Emergency deceleration (%) is less than maximum deceleration (%) - verify configuration',
                NEW.emergency_deceleration, NEW.max_deceleration;
        END IF;
    END IF;

    -- Stopping distance from max speed should be greater than from 100 km/h (if both are set)
    IF NEW.stopping_distance_100kmh IS NOT NULL AND NEW.stopping_distance_max_speed IS NOT NULL THEN
        -- Get vehicle max speed to compare
        DECLARE
            vehicle_max_speed DECIMAL(8,2);
        BEGIN
            SELECT speed INTO vehicle_max_speed
            FROM vehicles
            WHERE id = NEW.vehicle_id;

            -- Only check if max speed > 100 km/h
            IF vehicle_max_speed > 100 AND NEW.stopping_distance_max_speed < NEW.stopping_distance_100kmh THEN
                RAISE WARNING 'Stopping distance from max speed (%) is less than from 100 km/h (%) - verify configuration',
                    NEW.stopping_distance_max_speed, NEW.stopping_distance_100kmh;
            END IF;
        END;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Apply brake performance validation trigger
CREATE TRIGGER trigger_validate_brake_performance
    BEFORE INSERT OR UPDATE ON vehicle_brake_performance
    FOR EACH ROW EXECUTE FUNCTION validate_brake_performance();

-- Function to validate brake system consistency
CREATE OR REPLACE FUNCTION validate_brake_system()
RETURNS TRIGGER AS $$
BEGIN
    -- Brake percentage should be reasonable (typically between 50% and 150%)
    IF NEW.brake_percentage IS NOT NULL THEN
        IF NEW.brake_percentage < 30 THEN
            RAISE WARNING 'Brake percentage (%) seems very low - verify configuration', NEW.brake_percentage;
        ELSIF NEW.brake_percentage > 180 THEN
            RAISE WARNING 'Brake percentage (%) seems very high - verify configuration', NEW.brake_percentage;
        END IF;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Apply brake system validation trigger
CREATE TRIGGER trigger_validate_brake_system
    BEFORE INSERT OR UPDATE ON vehicle_brake_systems
    FOR EACH ROW EXECUTE FUNCTION validate_brake_system();

-- Function to update next maintenance dates
CREATE OR REPLACE FUNCTION update_next_maintenance_date()
RETURNS TRIGGER AS $$
BEGIN
    -- Auto-calculate next maintenance date if interval is set
    IF NEW.last_maintenance_date IS NOT NULL AND NEW.interval_days IS NOT NULL THEN
        NEW.next_maintenance_date := NEW.last_maintenance_date + (NEW.interval_days || ' days')::INTERVAL;
    END IF;

    -- Auto-calculate next maintenance kilometers if interval is set
    IF NEW.last_maintenance_kilometers IS NOT NULL AND NEW.interval_kilometers IS NOT NULL THEN
        NEW.next_maintenance_kilometers := NEW.last_maintenance_kilometers + NEW.interval_kilometers;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Apply maintenance calculation trigger
CREATE TRIGGER trigger_update_next_maintenance_date
    BEFORE INSERT OR UPDATE ON brake_maintenance_requirements
    FOR EACH ROW EXECUTE FUNCTION update_next_maintenance_date();