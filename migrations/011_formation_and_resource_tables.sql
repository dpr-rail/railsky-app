-- Formation and Resource Tables for RailML 3.3 Timetable Module
-- This migration creates tables for:
-- - Vehicle rostering and formation information
-- - Crew assignments and dependencies
-- - Resource allocations and equipment
-- - Work tasks and maintenance activities

SET search_path TO railml_timetable, railml_infrastructure, public;

-- ============================================================================
-- VEHICLE ROSTERING AND FORMATIONS
-- ============================================================================

-- Vehicle rostering information
CREATE TABLE vehicle_rosterings (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    named_element_id BIGINT NOT NULL REFERENCES timetable_named_elements(id) ON DELETE CASCADE,
    timetable_id BIGINT NOT NULL REFERENCES timetables(id) ON DELETE CASCADE,

    -- Rostering attributes
    roster_type VARCHAR(100) NOT NULL, -- daily, weekly, cyclical, seasonal
    roster_cycle_days INTEGER,

    -- Planning period
    roster_start_date DATE,
    roster_end_date DATE,

    -- Organizational attributes
    depot_location VARCHAR(255),
    managing_organization VARCHAR(255),
    responsible_department VARCHAR(255),

    -- Additional rostering attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(named_element_id),
    CONSTRAINT chk_roster_dates CHECK (roster_start_date IS NULL OR roster_end_date IS NULL OR roster_start_date <= roster_end_date),
    CONSTRAINT chk_roster_cycle CHECK (roster_cycle_days IS NULL OR roster_cycle_days > 0)
);

COMMENT ON TABLE vehicle_rosterings IS 'Vehicle rostering information (source: timetable3.xsd VehicleRostering)';

-- Formation information for trains
CREATE TABLE formation_information (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    train_section_id BIGINT, -- Can reference commercial or operational train sections
    train_section_type VARCHAR(100) NOT NULL, -- commercial, operational

    -- Formation identification
    formation_id VARCHAR(100) NOT NULL,
    formation_name VARCHAR(255),

    -- Vehicle composition
    vehicle_count INTEGER NOT NULL DEFAULT 1,
    total_length_m NUMERIC(8,2),
    total_weight_tons NUMERIC(10,2),
    max_speed_kmh INTEGER,

    -- Traction and power
    power_type VARCHAR(50), -- electric, diesel, steam, hybrid, multiple
    total_power_kw INTEGER,
    voltage_v INTEGER,
    frequency_hz NUMERIC(5,2),

    -- Passenger capacity (if applicable)
    total_seats INTEGER,
    first_class_seats INTEGER,
    second_class_seats INTEGER,
    standing_capacity INTEGER,

    -- Freight capacity (if applicable)
    loading_capacity_tons NUMERIC(10,2),
    loading_volume_m3 NUMERIC(10,2),
    axle_load_tons NUMERIC(6,2),

    -- Operational characteristics
    requires_reversal BOOLEAN DEFAULT FALSE,
    allows_push_pull BOOLEAN DEFAULT TRUE,
    needs_pilot BOOLEAN DEFAULT FALSE,

    -- Formation validity
    valid_from_date DATE,
    valid_to_date DATE,

    -- Additional formation attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    CONSTRAINT chk_formation_dates CHECK (valid_from_date IS NULL OR valid_to_date IS NULL OR valid_from_date <= valid_to_date),
    CONSTRAINT chk_formation_length CHECK (total_length_m IS NULL OR total_length_m > 0),
    CONSTRAINT chk_formation_weight CHECK (total_weight_tons IS NULL OR total_weight_tons > 0)
);

COMMENT ON TABLE formation_information IS 'Formation information for trains (source: timetable3.xsd FormationInformation)';

-- Individual vehicles in formations
CREATE TABLE formation_vehicles (
    id BIGSERIAL PRIMARY KEY,
    formation_information_id BIGINT NOT NULL REFERENCES formation_information(id) ON DELETE CASCADE,

    -- Vehicle position in formation
    position_in_formation INTEGER NOT NULL,
    is_leading_vehicle BOOLEAN DEFAULT FALSE,
    is_trailing_vehicle BOOLEAN DEFAULT FALSE,

    -- Vehicle identification
    vehicle_number VARCHAR(100),
    vehicle_type VARCHAR(100),
    vehicle_class VARCHAR(50),

    -- Vehicle specifications
    length_m NUMERIC(8,2),
    weight_tons NUMERIC(8,2),
    max_speed_kmh INTEGER,

    -- Passenger vehicle attributes (if applicable)
    passenger_capacity INTEGER,
    first_class_seats INTEGER,
    second_class_seats INTEGER,
    has_restaurant BOOLEAN DEFAULT FALSE,
    has_wifi BOOLEAN DEFAULT FALSE,
    has_air_conditioning BOOLEAN DEFAULT FALSE,

    -- Freight vehicle attributes (if applicable)
    loading_capacity_tons NUMERIC(8,2),
    loading_volume_m3 NUMERIC(8,2),
    cargo_type VARCHAR(100),

    -- Traction attributes (if applicable)
    is_traction_vehicle BOOLEAN DEFAULT FALSE,
    power_kw INTEGER,
    tractive_effort_kn NUMERIC(8,2),

    -- Additional vehicle attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(formation_information_id, position_in_formation)
);

COMMENT ON TABLE formation_vehicles IS 'Individual vehicles in formations';

-- ============================================================================
-- CREW ASSIGNMENTS AND DEPENDENCIES
-- ============================================================================

-- Crew assignments for train operations
CREATE TABLE crew_assignments (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    train_section_id BIGINT, -- Can reference commercial or operational train sections
    train_section_type VARCHAR(100) NOT NULL, -- commercial, operational

    -- Crew identification
    crew_id VARCHAR(100),
    crew_base_location VARCHAR(255),

    -- Assignment period
    duty_start_time TIME,
    duty_end_time TIME,
    duty_date DATE,

    -- Crew composition
    crew_type_id INTEGER REFERENCES enum_crew_type(id),
    crew_count INTEGER DEFAULT 1,

    -- Qualifications and requirements
    required_qualifications JSONB, -- Array of required qualifications
    required_certifications JSONB, -- Array of required certifications
    language_requirements JSONB, -- Array of required languages

    -- Working time regulations
    max_working_hours_per_day NUMERIC(4,2) DEFAULT 8.0,
    required_rest_time_hours NUMERIC(4,2) DEFAULT 11.0,
    allows_overtime BOOLEAN DEFAULT FALSE,

    -- Crew change points
    crew_change_points JSONB, -- Array of crew change locations

    -- Additional crew attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id)
);

COMMENT ON TABLE crew_assignments IS 'Crew assignments for train operations';
COMMENT ON COLUMN crew_assignments.required_qualifications IS 'JSONB array of required crew qualifications';
COMMENT ON COLUMN crew_assignments.crew_change_points IS 'JSONB array of locations where crew changes occur';

-- Crew dependencies between train operations
CREATE TABLE crew_dependencies (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,

    -- Dependency participants
    preceding_assignment_id BIGINT NOT NULL REFERENCES crew_assignments(id),
    following_assignment_id BIGINT NOT NULL REFERENCES crew_assignments(id),

    -- Dependency attributes
    dependency_type VARCHAR(100) NOT NULL, -- continuation, relief, standby
    minimum_rest_time_minutes INTEGER DEFAULT 0,
    maximum_gap_time_minutes INTEGER,

    -- Location constraints
    handover_location VARCHAR(255),
    requires_same_location BOOLEAN DEFAULT TRUE,

    -- Additional dependency attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(preceding_assignment_id, following_assignment_id)
);

COMMENT ON TABLE crew_dependencies IS 'Crew dependencies between train operations (source: timetable3.xsd CrewDependencyDescription)';

-- ============================================================================
-- RESOURCE ALLOCATIONS AND EQUIPMENT
-- ============================================================================

-- Equipment information for trains
CREATE TABLE equipment_information (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    train_section_id BIGINT, -- Can reference commercial or operational train sections
    train_section_type VARCHAR(100) NOT NULL, -- commercial, operational

    -- Equipment classification
    equipment_type VARCHAR(100) NOT NULL, -- catering, cleaning, maintenance, safety
    equipment_category VARCHAR(100),

    -- Equipment specifications
    equipment_description TEXT,
    equipment_model VARCHAR(255),
    equipment_serial_number VARCHAR(100),

    -- Operational attributes
    is_mandatory BOOLEAN DEFAULT FALSE,
    is_redundant BOOLEAN DEFAULT FALSE,
    requires_specialist BOOLEAN DEFAULT FALSE,

    -- Availability and scheduling
    available_from_time TIME,
    available_to_time TIME,
    setup_time_minutes INTEGER DEFAULT 0,
    breakdown_time_minutes INTEGER DEFAULT 0,

    -- Location and access
    equipment_location VARCHAR(255),
    access_requirements VARCHAR(500),

    -- Additional equipment attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id)
);

COMMENT ON TABLE equipment_information IS 'Equipment information for trains (source: timetable3.xsd EquipmentInformation)';

-- Resource allocations for infrastructure usage
CREATE TABLE resource_allocations (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    train_section_id BIGINT, -- Can reference commercial or operational train sections
    train_section_type VARCHAR(100) NOT NULL, -- commercial, operational

    -- Resource identification
    resource_type VARCHAR(100) NOT NULL, -- track, platform, crew, vehicle, equipment
    resource_id VARCHAR(255),

    -- Infrastructure references (connecting to infrastructure schema)
    infrastructure_element_id BIGINT, -- References various infrastructure elements
    infrastructure_element_type VARCHAR(100), -- track, platform, signal, etc.

    -- Allocation timing
    allocated_from_time TIME,
    allocated_to_time TIME,
    allocation_date DATE,

    -- Allocation characteristics
    allocation_type VARCHAR(100), -- exclusive, shared, conditional, backup
    priority_level INTEGER DEFAULT 50,

    -- Capacity and constraints
    allocated_capacity_percent INTEGER DEFAULT 100,
    minimum_required_capacity_percent INTEGER DEFAULT 100,
    maximum_usage_minutes INTEGER,

    -- Conflict handling
    allows_conflicts BOOLEAN DEFAULT FALSE,
    conflict_resolution_priority INTEGER DEFAULT 50,

    -- Additional allocation attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    CONSTRAINT chk_allocation_capacity CHECK (allocated_capacity_percent >= 0 AND allocated_capacity_percent <= 100),
    CONSTRAINT chk_allocation_priority CHECK (priority_level >= 0 AND priority_level <= 100)
);

COMMENT ON TABLE resource_allocations IS 'Resource allocations for infrastructure usage';

-- ============================================================================
-- WORK TASKS AND MAINTENANCE ACTIVITIES
-- ============================================================================

-- Work tasks related to train operations
CREATE TABLE work_tasks (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    named_element_id BIGINT NOT NULL REFERENCES timetable_named_elements(id) ON DELETE CASCADE,

    -- Task classification
    task_type VARCHAR(100) NOT NULL, -- maintenance, inspection, cleaning, fueling, preparation
    task_category VARCHAR(100),
    task_priority INTEGER DEFAULT 50,

    -- Task timing
    scheduled_start_time TIME,
    scheduled_end_time TIME,
    estimated_duration_minutes INTEGER,

    -- Task location
    task_location VARCHAR(255),
    facility_type VARCHAR(100), -- depot, station, yard, workshop

    -- Resource requirements
    required_staff_count INTEGER DEFAULT 1,
    required_equipment JSONB, -- Array of required equipment
    required_materials JSONB, -- Array of required materials

    -- Task attributes
    is_mandatory BOOLEAN DEFAULT TRUE,
    can_be_postponed BOOLEAN DEFAULT FALSE,
    requires_train_availability BOOLEAN DEFAULT TRUE,

    -- Dependencies
    depends_on_tasks JSONB, -- Array of prerequisite task IDs
    blocks_tasks JSONB, -- Array of tasks that cannot run simultaneously

    -- Additional task attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(named_element_id),
    CONSTRAINT chk_task_priority CHECK (task_priority >= 0 AND task_priority <= 100),
    CONSTRAINT chk_task_duration CHECK (estimated_duration_minutes IS NULL OR estimated_duration_minutes > 0)
);

COMMENT ON TABLE work_tasks IS 'Work tasks related to train operations (source: timetable3.xsd WorkTask)';

-- Work task blocks for grouping related tasks
CREATE TABLE work_task_blocks (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    named_element_id BIGINT NOT NULL REFERENCES timetable_named_elements(id) ON DELETE CASCADE,

    -- Block attributes
    block_type VARCHAR(100) NOT NULL, -- maintenance_block, inspection_block, preparation_block
    block_priority INTEGER DEFAULT 50,

    -- Block timing
    block_start_time TIME,
    block_end_time TIME,
    total_duration_minutes INTEGER,

    -- Block location and resources
    primary_location VARCHAR(255),
    requires_specialized_facility BOOLEAN DEFAULT FALSE,
    maximum_parallel_tasks INTEGER DEFAULT 1,

    -- Additional block attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(named_element_id),
    CONSTRAINT chk_block_priority CHECK (block_priority >= 0 AND block_priority <= 100)
);

COMMENT ON TABLE work_task_blocks IS 'Work task blocks for grouping related tasks (source: timetable3.xsd WorkTaskBlocks)';

-- Association between work tasks and task blocks
CREATE TABLE work_task_block_assignments (
    id BIGSERIAL PRIMARY KEY,
    work_task_id BIGINT NOT NULL REFERENCES work_tasks(id) ON DELETE CASCADE,
    work_task_block_id BIGINT NOT NULL REFERENCES work_task_blocks(id) ON DELETE CASCADE,

    -- Assignment attributes
    sequence_in_block INTEGER,
    is_critical_task BOOLEAN DEFAULT FALSE,
    can_be_parallel BOOLEAN DEFAULT TRUE,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(work_task_id, work_task_block_id)
);

COMMENT ON TABLE work_task_block_assignments IS 'Association between work tasks and task blocks';

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Vehicle rostering indexes
CREATE INDEX idx_vehicle_rosterings_timetable ON vehicle_rosterings(timetable_id);
CREATE INDEX idx_vehicle_rosterings_type ON vehicle_rosterings(roster_type);
CREATE INDEX idx_vehicle_rosterings_dates ON vehicle_rosterings(roster_start_date, roster_end_date);

-- Formation indexes
CREATE INDEX idx_formation_info_section ON formation_information(train_section_id, train_section_type);
CREATE INDEX idx_formation_info_formation ON formation_information(formation_id);
CREATE INDEX idx_formation_info_dates ON formation_information(valid_from_date, valid_to_date);
CREATE INDEX idx_formation_vehicles_formation ON formation_vehicles(formation_information_id);
CREATE INDEX idx_formation_vehicles_position ON formation_vehicles(position_in_formation);

-- Crew assignment indexes
CREATE INDEX idx_crew_assignments_section ON crew_assignments(train_section_id, train_section_type);
CREATE INDEX idx_crew_assignments_type ON crew_assignments(crew_type_id);
CREATE INDEX idx_crew_assignments_duty ON crew_assignments(duty_date, duty_start_time);
CREATE INDEX idx_crew_dependencies_preceding ON crew_dependencies(preceding_assignment_id);
CREATE INDEX idx_crew_dependencies_following ON crew_dependencies(following_assignment_id);

-- Equipment and resource indexes
CREATE INDEX idx_equipment_info_section ON equipment_information(train_section_id, train_section_type);
CREATE INDEX idx_equipment_info_type ON equipment_information(equipment_type, equipment_category);
CREATE INDEX idx_resource_allocations_section ON resource_allocations(train_section_id, train_section_type);
CREATE INDEX idx_resource_allocations_resource ON resource_allocations(resource_type, resource_id);
CREATE INDEX idx_resource_allocations_infrastructure ON resource_allocations(infrastructure_element_id, infrastructure_element_type);
CREATE INDEX idx_resource_allocations_time ON resource_allocations(allocation_date, allocated_from_time, allocated_to_time);

-- Work task indexes
CREATE INDEX idx_work_tasks_type ON work_tasks(task_type, task_category);
CREATE INDEX idx_work_tasks_location ON work_tasks(task_location);
CREATE INDEX idx_work_tasks_timing ON work_tasks(scheduled_start_time, scheduled_end_time);
CREATE INDEX idx_work_task_blocks_type ON work_task_blocks(block_type);
CREATE INDEX idx_work_task_block_assignments_task ON work_task_block_assignments(work_task_id);
CREATE INDEX idx_work_task_block_assignments_block ON work_task_block_assignments(work_task_block_id);

-- ============================================================================
-- TRIGGERS FOR AUTOMATIC TIMESTAMP UPDATES
-- ============================================================================

CREATE TRIGGER tr_vehicle_rosterings_updated
    BEFORE UPDATE ON vehicle_rosterings
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_formation_information_updated
    BEFORE UPDATE ON formation_information
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_crew_assignments_updated
    BEFORE UPDATE ON crew_assignments
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_crew_dependencies_updated
    BEFORE UPDATE ON crew_dependencies
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_equipment_information_updated
    BEFORE UPDATE ON equipment_information
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_resource_allocations_updated
    BEFORE UPDATE ON resource_allocations
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_work_tasks_updated
    BEFORE UPDATE ON work_tasks
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_work_task_blocks_updated
    BEFORE UPDATE ON work_task_blocks
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

-- Reset search path
SET search_path TO public;