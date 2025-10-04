-- Extension Tables for Complex Optional Structures in RailML 3.3 Rollingstock
-- This migration creates extension tables for complex optional structures, maintenance data,
-- certification information, and advanced technical specifications

SET search_path TO railml_rollingstock, railml_infrastructure, public;

-- ============================================================================
-- VEHICLE CERTIFICATION AND AUTHORIZATION TABLES
-- ============================================================================

-- Vehicle certifications and authorizations
CREATE TABLE vehicle_certifications (
    id BIGSERIAL PRIMARY KEY,
    vehicle_id BIGINT NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,

    -- Certification details
    certification_name VARCHAR(255) NOT NULL,
    certification_type VARCHAR(100), -- type approval, individual approval, series approval
    certification_authority VARCHAR(255), -- Certifying authority/agency
    certificate_number VARCHAR(255),

    -- Validity and geographical scope
    issued_date DATE,
    valid_from DATE,
    valid_to DATE,
    geographical_scope JSONB, -- Countries/regions where valid

    -- Technical compliance
    applicable_standards JSONB, -- Array of applicable technical standards
    tsi_compliance JSONB, -- Technical Specifications for Interoperability compliance
    national_regulations JSONB, -- National regulation compliance

    -- Vehicle operating conditions covered
    max_certified_speed DECIMAL(8,2), -- Maximum certified speed in km/h
    certified_track_gauges JSONB, -- Certified track gauges
    certified_electrification_systems JSONB, -- Certified electrification systems

    -- Certification status
    certification_status VARCHAR(50), -- valid, expired, suspended, revoked
    suspension_reason TEXT,
    revocation_reason TEXT,

    -- Supporting documentation
    certificate_document_path VARCHAR(500), -- Path to certificate document
    technical_file_path VARCHAR(500), -- Path to technical file

    -- Units
    speed_unit VARCHAR(10) DEFAULT 'km/h',

    -- Additional certification data
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_vehicle_certifications_vehicle (vehicle_id),
    INDEX idx_vehicle_certifications_type (certification_type),
    INDEX idx_vehicle_certifications_authority (certification_authority),
    INDEX idx_vehicle_certifications_status (certification_status),
    INDEX idx_vehicle_certifications_validity (valid_from, valid_to),

    CONSTRAINT chk_certification_validity_range
        CHECK (valid_from IS NULL OR valid_to IS NULL OR valid_from <= valid_to),
    CONSTRAINT chk_certification_status_valid
        CHECK (certification_status IN ('valid', 'expired', 'suspended', 'revoked', 'pending'))
);

COMMENT ON TABLE vehicle_certifications IS 'Vehicle certifications and type approvals';
COMMENT ON COLUMN vehicle_certifications.geographical_scope IS 'JSONB array of countries/regions where certification is valid';
COMMENT ON COLUMN vehicle_certifications.tsi_compliance IS 'JSONB data for TSI compliance details';

-- ============================================================================
-- MAINTENANCE AND LIFECYCLE TABLES
-- ============================================================================

-- Vehicle maintenance schedules and requirements
CREATE TABLE vehicle_maintenance_schedules (
    id BIGSERIAL PRIMARY KEY,
    vehicle_id BIGINT NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,

    -- Maintenance type and classification
    maintenance_name VARCHAR(255) NOT NULL,
    maintenance_type VARCHAR(100), -- preventive, corrective, overhaul, inspection
    maintenance_level VARCHAR(50), -- A-check, B-check, C-check, overhaul, etc.
    maintenance_category VARCHAR(100), -- mechanical, electrical, software, safety

    -- Maintenance intervals
    interval_kilometers DECIMAL(12,2), -- Interval in kilometers
    interval_days INTEGER, -- Interval in calendar days
    interval_operating_hours DECIMAL(10,2), -- Interval in operating hours
    interval_cycles INTEGER, -- Interval in operational cycles

    -- Tolerance and flexibility
    tolerance_kilometers DECIMAL(8,2), -- Tolerance in kilometers (+/-)
    tolerance_days INTEGER, -- Tolerance in days (+/-)
    advance_warning_kilometers DECIMAL(8,2), -- Warning distance before due
    advance_warning_days INTEGER, -- Warning days before due

    -- Maintenance specifications
    estimated_duration INTERVAL, -- Estimated maintenance duration
    required_resources JSONB, -- Required tools, parts, personnel
    workshop_requirements JSONB, -- Workshop facility requirements
    downtime_category VARCHAR(50), -- planned, emergency, seasonal

    -- Cost estimation
    estimated_cost_parts DECIMAL(12,2), -- Estimated parts cost
    estimated_cost_labor DECIMAL(12,2), -- Estimated labor cost
    estimated_cost_total DECIMAL(12,2), -- Total estimated cost

    -- Compliance and regulatory requirements
    regulatory_requirement BOOLEAN DEFAULT FALSE,
    safety_critical BOOLEAN DEFAULT FALSE,
    certification_impact BOOLEAN DEFAULT FALSE,

    -- Scheduling constraints
    seasonal_constraints JSONB, -- Seasonal scheduling constraints
    operational_constraints JSONB, -- Operational scheduling constraints

    -- Units
    distance_unit VARCHAR(10) DEFAULT 'km',
    time_unit VARCHAR(10) DEFAULT 'h',
    currency_unit VARCHAR(10) DEFAULT 'EUR',

    -- Additional maintenance data
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_vehicle_maintenance_schedules_vehicle (vehicle_id),
    INDEX idx_vehicle_maintenance_schedules_type (maintenance_type),
    INDEX idx_vehicle_maintenance_schedules_level (maintenance_level),
    INDEX idx_vehicle_maintenance_schedules_safety (safety_critical),

    CONSTRAINT chk_maintenance_intervals_positive
        CHECK (interval_kilometers >= 0 AND interval_days >= 0 AND
               interval_operating_hours >= 0 AND interval_cycles >= 0),
    CONSTRAINT chk_maintenance_costs_non_negative
        CHECK (estimated_cost_parts >= 0 AND estimated_cost_labor >= 0 AND estimated_cost_total >= 0)
);

COMMENT ON TABLE vehicle_maintenance_schedules IS 'Maintenance schedules and requirements for vehicles';
COMMENT ON COLUMN vehicle_maintenance_schedules.required_resources IS 'JSONB data for required tools, parts, and personnel';
COMMENT ON COLUMN vehicle_maintenance_schedules.seasonal_constraints IS 'JSONB data for seasonal scheduling restrictions';

-- Maintenance execution records
CREATE TABLE vehicle_maintenance_records (
    id BIGSERIAL PRIMARY KEY,
    vehicle_id BIGINT NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,
    maintenance_schedule_id BIGINT REFERENCES vehicle_maintenance_schedules(id),

    -- Execution details
    maintenance_date DATE NOT NULL,
    maintenance_start_time TIMESTAMP WITH TIME ZONE,
    maintenance_end_time TIMESTAMP WITH TIME ZONE,
    actual_duration INTERVAL,

    -- Vehicle condition at maintenance
    vehicle_kilometers DECIMAL(12,2), -- Vehicle mileage at maintenance
    operating_hours DECIMAL(10,2), -- Operating hours at maintenance

    -- Maintenance execution
    performed_by VARCHAR(255), -- Person/team who performed maintenance
    workshop_location VARCHAR(255), -- Where maintenance was performed
    maintenance_report TEXT, -- Detailed maintenance report

    -- Parts and materials used
    parts_used JSONB, -- Parts and materials used
    parts_cost DECIMAL(12,2), -- Actual parts cost
    labor_cost DECIMAL(12,2), -- Actual labor cost
    total_cost DECIMAL(12,2), -- Total maintenance cost

    -- Quality and compliance
    quality_check_passed BOOLEAN DEFAULT TRUE,
    compliance_verified BOOLEAN DEFAULT TRUE,
    certification_updated BOOLEAN DEFAULT FALSE,

    -- Issues and findings
    issues_found JSONB, -- Issues discovered during maintenance
    corrective_actions JSONB, -- Corrective actions taken
    follow_up_required BOOLEAN DEFAULT FALSE,
    next_inspection_due DATE,

    -- Documentation
    maintenance_certificate_path VARCHAR(500), -- Path to maintenance certificate
    photo_documentation JSONB, -- Paths to photos/documentation

    -- Units
    distance_unit VARCHAR(10) DEFAULT 'km',
    time_unit VARCHAR(10) DEFAULT 'h',
    currency_unit VARCHAR(10) DEFAULT 'EUR',

    -- Additional maintenance record data
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_vehicle_maintenance_records_vehicle (vehicle_id),
    INDEX idx_vehicle_maintenance_records_date (maintenance_date),
    INDEX idx_vehicle_maintenance_records_schedule (maintenance_schedule_id),
    INDEX idx_vehicle_maintenance_records_follow_up (follow_up_required),

    CONSTRAINT chk_maintenance_execution_time
        CHECK (maintenance_start_time IS NULL OR maintenance_end_time IS NULL OR
               maintenance_start_time <= maintenance_end_time),
    CONSTRAINT chk_maintenance_record_costs_non_negative
        CHECK (parts_cost >= 0 AND labor_cost >= 0 AND total_cost >= 0)
);

COMMENT ON TABLE vehicle_maintenance_records IS 'Records of executed maintenance activities';
COMMENT ON COLUMN vehicle_maintenance_records.issues_found IS 'JSONB array of issues discovered during maintenance';
COMMENT ON COLUMN vehicle_maintenance_records.corrective_actions IS 'JSONB array of corrective actions taken';

-- ============================================================================
-- TECHNICAL SPECIFICATIONS EXTENSION TABLES
-- ============================================================================

-- Advanced technical specifications for vehicles
CREATE TABLE vehicle_technical_specifications (
    id BIGSERIAL PRIMARY KEY,
    vehicle_id BIGINT NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,

    -- Dimensional specifications
    overall_length DECIMAL(10,3), -- Overall length including couplers in meters
    body_length DECIMAL(10,3), -- Body length excluding couplers in meters
    overall_width DECIMAL(8,3), -- Overall width in meters
    overall_height DECIMAL(8,3), -- Overall height in meters
    floor_height DECIMAL(6,3), -- Floor height above rail in meters
    wheelbase DECIMAL(8,3), -- Wheelbase in meters
    bogie_wheelbase DECIMAL(8,3), -- Bogie wheelbase in meters

    -- Weight distribution
    front_axle_load DECIMAL(8,3), -- Front axle load in tonnes
    rear_axle_load DECIMAL(8,3), -- Rear axle load in tonnes
    load_distribution JSONB, -- Load distribution across axles

    -- Aerodynamic characteristics
    drag_coefficient DECIMAL(6,4), -- Aerodynamic drag coefficient
    frontal_area DECIMAL(8,4), -- Frontal cross-sectional area in m²
    side_area DECIMAL(10,4), -- Side area in m²

    -- Thermal characteristics
    heat_capacity DECIMAL(12,2), -- Thermal heat capacity in J/K
    thermal_conductivity DECIMAL(8,4), -- Thermal conductivity in W/(m·K)
    insulation_rating VARCHAR(50), -- Thermal insulation rating

    -- Acoustic characteristics
    interior_noise_level DECIMAL(5,2), -- Interior noise level in dB
    exterior_noise_level DECIMAL(5,2), -- Exterior noise level in dB
    noise_frequency_spectrum JSONB, -- Noise frequency analysis data

    -- Environmental resistance
    ip_protection_rating VARCHAR(10), -- IP protection rating (IP65, etc.)
    corrosion_resistance_class VARCHAR(50), -- Corrosion resistance classification
    fire_resistance_rating VARCHAR(50), -- Fire resistance rating
    chemical_resistance JSONB, -- Chemical resistance specifications

    -- Units
    length_unit VARCHAR(10) DEFAULT 'm',
    weight_unit VARCHAR(10) DEFAULT 't',
    area_unit VARCHAR(10) DEFAULT 'm²',
    thermal_unit VARCHAR(20) DEFAULT 'J/K',
    conductivity_unit VARCHAR(20) DEFAULT 'W/(m·K)',
    noise_unit VARCHAR(10) DEFAULT 'dB',

    -- Additional technical specifications
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(vehicle_id),

    CONSTRAINT chk_technical_specs_positive_values
        CHECK (overall_length >= 0 AND overall_width >= 0 AND overall_height >= 0),
    CONSTRAINT chk_noise_levels_reasonable
        CHECK (interior_noise_level >= 0 AND interior_noise_level <= 150 AND
               exterior_noise_level >= 0 AND exterior_noise_level <= 150)
);

COMMENT ON TABLE vehicle_technical_specifications IS 'Advanced technical specifications for vehicles';
COMMENT ON COLUMN vehicle_technical_specifications.load_distribution IS 'JSONB data for axle load distribution';
COMMENT ON COLUMN vehicle_technical_specifications.noise_frequency_spectrum IS 'JSONB data for frequency analysis';

-- ============================================================================
-- EQUIPMENT AND SYSTEMS EXTENSION TABLES
-- ============================================================================

-- Advanced equipment systems for vehicles
CREATE TABLE vehicle_equipment_systems (
    id BIGSERIAL PRIMARY KEY,
    vehicle_id BIGINT NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,

    -- System identification
    system_name VARCHAR(255) NOT NULL,
    system_type VARCHAR(100), -- hvac, lighting, communication, control, etc.
    system_category VARCHAR(100), -- mandatory, optional, auxiliary, safety

    -- System specifications
    manufacturer VARCHAR(255),
    model VARCHAR(255),
    software_version VARCHAR(100),
    hardware_version VARCHAR(100),
    serial_number VARCHAR(255),

    -- Power and connectivity
    power_consumption DECIMAL(10,2), -- Power consumption in kW
    operating_voltage DECIMAL(8,2), -- Operating voltage in V
    backup_power_available BOOLEAN DEFAULT FALSE,
    network_connectivity VARCHAR(100), -- Ethernet, CAN, wireless, etc.

    -- Environmental specifications
    operating_temperature_min DECIMAL(5,1), -- Minimum operating temperature °C
    operating_temperature_max DECIMAL(5,1), -- Maximum operating temperature °C
    storage_temperature_min DECIMAL(5,1), -- Minimum storage temperature °C
    storage_temperature_max DECIMAL(5,1), -- Maximum storage temperature °C
    humidity_resistance DECIMAL(5,2), -- Humidity resistance % RH

    -- Reliability and availability
    mtbf_hours DECIMAL(12,2), -- Mean Time Between Failures in hours
    mttr_hours DECIMAL(8,2), -- Mean Time To Repair in hours
    availability_target DECIMAL(5,4), -- Target availability (0-1)

    -- Maintenance requirements
    maintenance_interval_hours DECIMAL(10,2), -- Maintenance interval in hours
    calibration_interval_days INTEGER, -- Calibration interval in days
    software_update_frequency VARCHAR(50), -- Software update frequency

    -- Safety and compliance
    safety_integrity_level VARCHAR(10), -- SIL level (SIL0-SIL4)
    emc_compliance VARCHAR(100), -- EMC compliance standard
    cyber_security_level VARCHAR(50), -- Cyber security classification

    -- Units
    power_unit VARCHAR(10) DEFAULT 'kW',
    voltage_unit VARCHAR(10) DEFAULT 'V',
    temperature_unit VARCHAR(10) DEFAULT '°C',
    time_unit VARCHAR(10) DEFAULT 'h',

    -- Additional system data
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_vehicle_equipment_systems_vehicle (vehicle_id),
    INDEX idx_vehicle_equipment_systems_type (system_type),
    INDEX idx_vehicle_equipment_systems_category (system_category),
    INDEX idx_vehicle_equipment_systems_safety (safety_integrity_level),

    CONSTRAINT chk_equipment_temperature_ranges
        CHECK (operating_temperature_min <= operating_temperature_max AND
               storage_temperature_min <= storage_temperature_max),
    CONSTRAINT chk_equipment_reliability_positive
        CHECK (mtbf_hours >= 0 AND mttr_hours >= 0),
    CONSTRAINT chk_equipment_availability_valid
        CHECK (availability_target >= 0 AND availability_target <= 1)
);

COMMENT ON TABLE vehicle_equipment_systems IS 'Advanced equipment and systems for vehicles';
COMMENT ON COLUMN vehicle_equipment_systems.safety_integrity_level IS 'Safety Integrity Level (SIL0-SIL4)';
COMMENT ON COLUMN vehicle_equipment_systems.availability_target IS 'Target system availability (0-1)';

-- ============================================================================
-- OPERATIONAL HISTORY AND LIFECYCLE TRACKING
-- ============================================================================

-- Vehicle operational history and lifecycle tracking
CREATE TABLE vehicle_operational_history (
    id BIGSERIAL PRIMARY KEY,
    vehicle_id BIGINT NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,

    -- Lifecycle events
    event_date DATE NOT NULL,
    event_type VARCHAR(100), -- commissioning, in_service, maintenance, incident, retirement
    event_description TEXT,
    event_location VARCHAR(255),

    -- Operational metrics at event time
    total_kilometers DECIMAL(15,2), -- Total kilometers at event
    total_operating_hours DECIMAL(12,2), -- Total operating hours at event
    service_days INTEGER, -- Days in service at event

    -- Performance metrics
    availability_percentage DECIMAL(5,2), -- Availability at event time
    reliability_score DECIMAL(5,2), -- Reliability score
    maintenance_cost_to_date DECIMAL(15,2), -- Cumulative maintenance cost

    -- Formation and service context
    formation_context VARCHAR(255), -- Formation vehicle was part of
    service_type VARCHAR(100), -- Type of service (passenger, freight, etc.)
    route_information VARCHAR(500), -- Route or service information

    -- Incident or issue tracking
    incident_severity VARCHAR(50), -- minor, major, critical
    incident_category VARCHAR(100), -- mechanical, electrical, operational, safety
    root_cause_analysis TEXT, -- Root cause analysis if applicable
    corrective_actions_taken TEXT, -- Actions taken to address issue

    -- Documentation and evidence
    supporting_documents JSONB, -- Paths to supporting documents
    photo_evidence JSONB, -- Paths to photos or evidence

    -- Units
    distance_unit VARCHAR(10) DEFAULT 'km',
    time_unit VARCHAR(10) DEFAULT 'h',
    currency_unit VARCHAR(10) DEFAULT 'EUR',

    -- Additional operational data
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_vehicle_operational_history_vehicle (vehicle_id),
    INDEX idx_vehicle_operational_history_date (event_date),
    INDEX idx_vehicle_operational_history_type (event_type),
    INDEX idx_vehicle_operational_history_severity (incident_severity),

    CONSTRAINT chk_operational_metrics_non_negative
        CHECK (total_kilometers >= 0 AND total_operating_hours >= 0 AND service_days >= 0),
    CONSTRAINT chk_operational_percentages_valid
        CHECK (availability_percentage >= 0 AND availability_percentage <= 100)
);

COMMENT ON TABLE vehicle_operational_history IS 'Operational history and lifecycle tracking for vehicles';
COMMENT ON COLUMN vehicle_operational_history.supporting_documents IS 'JSONB array of document paths';
COMMENT ON COLUMN vehicle_operational_history.incident_severity IS 'Incident severity classification';

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Certification indexes
CREATE INDEX idx_vehicle_certifications_updated ON vehicle_certifications(updated_at);
CREATE INDEX idx_vehicle_certifications_certificate_number ON vehicle_certifications(certificate_number);

-- Maintenance indexes
CREATE INDEX idx_vehicle_maintenance_schedules_updated ON vehicle_maintenance_schedules(updated_at);
CREATE INDEX idx_vehicle_maintenance_schedules_regulatory ON vehicle_maintenance_schedules(regulatory_requirement);
CREATE INDEX idx_vehicle_maintenance_records_updated ON vehicle_maintenance_records(updated_at);
CREATE INDEX idx_vehicle_maintenance_records_quality ON vehicle_maintenance_records(quality_check_passed);

-- Technical specifications indexes
CREATE INDEX idx_vehicle_technical_specs_updated ON vehicle_technical_specifications(updated_at);

-- Equipment systems indexes
CREATE INDEX idx_vehicle_equipment_systems_updated ON vehicle_equipment_systems(updated_at);
CREATE INDEX idx_vehicle_equipment_systems_manufacturer ON vehicle_equipment_systems(manufacturer);

-- Operational history indexes
CREATE INDEX idx_vehicle_operational_history_updated ON vehicle_operational_history(updated_at);
CREATE INDEX idx_vehicle_operational_history_kilometers ON vehicle_operational_history(total_kilometers);

-- ============================================================================
-- TRIGGERS FOR AUTOMATIC UPDATES
-- ============================================================================

-- Apply timestamp triggers
CREATE TRIGGER trigger_vehicle_certifications_updated_at
    BEFORE UPDATE ON vehicle_certifications
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_vehicle_maintenance_schedules_updated_at
    BEFORE UPDATE ON vehicle_maintenance_schedules
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_vehicle_maintenance_records_updated_at
    BEFORE UPDATE ON vehicle_maintenance_records
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_vehicle_technical_specifications_updated_at
    BEFORE UPDATE ON vehicle_technical_specifications
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_vehicle_equipment_systems_updated_at
    BEFORE UPDATE ON vehicle_equipment_systems
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

CREATE TRIGGER trigger_vehicle_operational_history_updated_at
    BEFORE UPDATE ON vehicle_operational_history
    FOR EACH ROW EXECUTE FUNCTION update_rs_timestamp();

-- ============================================================================
-- SUMMARY VIEWS FOR REPORTING
-- ============================================================================

-- View for vehicle summary with key characteristics
CREATE VIEW vehicle_summary AS
SELECT
    v.id,
    v.railml_id,
    v.length,
    v.tare_weight,
    v.brutto_weight,
    v.speed,
    v.number_of_driven_axles + v.number_of_non_driven_axles AS total_axles,

    -- Administrative data
    ad.manufacturer_org_unit_ref,
    ad.owner_org_unit_ref,

    -- Latest maintenance
    (SELECT MAX(maintenance_date) FROM vehicle_maintenance_records vmr WHERE vmr.vehicle_id = v.id) AS last_maintenance_date,

    -- Certification status
    (SELECT COUNT(*) FROM vehicle_certifications vc
     WHERE vc.vehicle_id = v.id AND vc.certification_status = 'valid'
     AND (vc.valid_to IS NULL OR vc.valid_to >= CURRENT_DATE)) AS valid_certifications,

    -- Formation count
    (SELECT COUNT(DISTINCT formation_id) FROM train_order tr WHERE tr.vehicle_id = v.id) AS formation_count,

    v.created_at,
    v.updated_at
FROM vehicles v
LEFT JOIN vehicle_administrative_data ad ON ad.base_element_id = v.base_element_id;

COMMENT ON VIEW vehicle_summary IS 'Summary view of vehicles with key characteristics and status';

-- View for formation summary
CREATE VIEW formation_summary AS
SELECT
    f.id,
    f.railml_id,
    f.length,
    f.tare_weight,
    f.brutto_weight,
    f.speed,
    f.number_of_axles,
    f.number_of_wagons,

    -- Vehicle count
    (SELECT COUNT(*) FROM train_order tr WHERE tr.formation_id = f.id) AS vehicle_count,

    -- Equipment count
    (SELECT COUNT(*) FROM formation_equipment fe WHERE fe.formation_id = f.id) AS equipment_count,

    -- Brake systems count
    (SELECT COUNT(*) FROM formation_brake_systems fbs WHERE fbs.formation_id = f.id) AS brake_system_count,

    f.created_at,
    f.updated_at
FROM formations f;

COMMENT ON VIEW formation_summary IS 'Summary view of formations with key characteristics';

-- ============================================================================
-- FINAL CLEANUP AND OPTIMIZATION
-- ============================================================================

-- Update table statistics for better query planning
ANALYZE;

-- Grant permissions for extension tables
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA railml_rollingstock TO railml_app;
GRANT SELECT ON ALL VIEWS IN SCHEMA railml_rollingstock TO railml_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA railml_rollingstock TO railml_app;