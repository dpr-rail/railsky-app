-- Danger Points and Safety Zones for RailML 3.3 Interlocking Module
-- This migration creates tables for danger points, danger areas, safety zones, and emergency systems
-- Source: interlocking3.xsd

SET search_path TO railml_interlocking, public;

-- ============================================================================
-- ENUMERATION TABLES FOR DANGER AND SAFETY CLASSIFICATION
-- ============================================================================

-- Danger types enumeration
CREATE TABLE enum_danger_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Risk classification
    risk_level INTEGER DEFAULT 3, -- 1=critical, 5=low
    requires_immediate_action BOOLEAN DEFAULT FALSE,
    affects_train_operation BOOLEAN DEFAULT TRUE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_danger_type IS 'Types of dangers and hazards in interlocking (source: interlocking3.xsd)';

INSERT INTO enum_danger_type (code, name_en, name_de, description_en, description_de, risk_level, requires_immediate_action, affects_train_operation, sort_order) VALUES
('collision', 'Collision Risk', 'Kollisionsrisiko', 'Risk of collision between trains or with infrastructure.', 'Risiko einer Kollision zwischen Zügen oder mit der Infrastruktur.', 1, TRUE, TRUE, 1),
('derailment', 'Derailment Risk', 'Entgleisungsrisiko', 'Risk of train derailment due to track conditions.', 'Risiko einer Zugentgleisung aufgrund von Gleiszuständen.', 1, TRUE, TRUE, 2),
('overspeed', 'Overspeed Risk', 'Geschwindigkeitsüberschreitung', 'Risk of exceeding safe operating speeds.', 'Risiko der Überschreitung sicherer Betriebsgeschwindigkeiten.', 2, TRUE, TRUE, 3),
('infrastructure_failure', 'Infrastructure Failure', 'Infrastrukturausfall', 'Risk due to infrastructure component failure.', 'Risiko aufgrund des Ausfalls von Infrastrukturkomponenten.', 2, TRUE, TRUE, 4),
('weather_hazard', 'Weather Hazard', 'Wettergefahr', 'Dangerous conditions due to weather (ice, storm, flood).', 'Gefährliche Bedingungen aufgrund von Wetter (Eis, Sturm, Hochwasser).', 3, FALSE, TRUE, 5),
('external_interference', 'External Interference', 'Externe Störung', 'Danger from external sources (vandalism, trespassing).', 'Gefahr von externen Quellen (Vandalismus, Unbefugtes Betreten).', 3, FALSE, TRUE, 6),
('maintenance_risk', 'Maintenance Risk', 'Wartungsrisiko', 'Risk during maintenance operations.', 'Risiko während Wartungsarbeiten.', 2, FALSE, TRUE, 7);

-- Emergency stop types enumeration
CREATE TABLE enum_emergency_stop_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Emergency characteristics
    activation_speed VARCHAR(50), -- immediate, gradual, conditional
    affects_all_trains BOOLEAN DEFAULT TRUE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_emergency_stop_type IS 'Emergency stop types and procedures (source: interlocking3.xsd)';

INSERT INTO enum_emergency_stop_type (code, name_en, name_de, description_en, description_de, activation_speed, affects_all_trains, sort_order) VALUES
('immediate', 'Immediate Stop', 'Sofortstopp', 'Emergency stop activated immediately for all trains.', 'Notstopp wird sofort für alle Züge aktiviert.', 'immediate', TRUE, 1),
('selective', 'Selective Stop', 'Selektiver Stopp', 'Emergency stop for specific trains or areas only.', 'Notstopp nur für bestimmte Züge oder Bereiche.', 'immediate', FALSE, 2),
('conditional', 'Conditional Stop', 'Bedingter Stopp', 'Emergency stop activated based on specific conditions.', 'Notstopp wird basierend auf bestimmten Bedingungen aktiviert.', 'conditional', FALSE, 3),
('gradual', 'Gradual Stop', 'Allmählicher Stopp', 'Emergency procedure with controlled deceleration.', 'Notverfahren mit kontrollierter Verzögerung.', 'gradual', TRUE, 4);

-- ============================================================================
-- DANGER POINTS
-- ============================================================================

-- Danger points table
CREATE TABLE danger_points (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Danger point identification
    danger_point_name VARCHAR(255),
    danger_point_code VARCHAR(100),
    danger_point_number VARCHAR(50),

    -- Location and positioning
    milepost_km NUMERIC(8,3),
    track_reference VARCHAR(255), -- reference to track element
    precise_location_description TEXT,

    -- Danger classification
    danger_type_id INTEGER REFERENCES enum_danger_type(id),
    danger_severity INTEGER DEFAULT 3, -- 1=critical, 5=low
    danger_description TEXT,

    -- Geographic extent
    danger_radius_meters NUMERIC(6,1),
    affects_multiple_tracks BOOLEAN DEFAULT FALSE,
    affected_tracks JSONB, -- array of track references

    -- Supervision and monitoring
    last_supervised_section_ref VARCHAR(255), -- reference to last supervised TVD section
    requires_continuous_monitoring BOOLEAN DEFAULT TRUE,
    monitoring_method VARCHAR(100), -- automatic, manual, hybrid

    -- Protection measures
    protection_systems JSONB, -- array of protection system references
    required_safety_distance_meters NUMERIC(6,1),
    maximum_approach_speed_kmh INTEGER,

    -- Operational restrictions
    operational_restrictions TEXT,
    weather_restrictions JSONB,
    time_restrictions JSONB,
    seasonal_restrictions JSONB,

    -- Status and validity
    is_active BOOLEAN DEFAULT TRUE,
    activation_conditions JSONB,
    deactivation_conditions JSONB,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_danger_points_name (danger_point_name),
    INDEX idx_danger_points_code (danger_point_code),
    INDEX idx_danger_points_type (danger_type_id),
    INDEX idx_danger_points_severity (danger_severity),
    INDEX idx_danger_points_active (is_active),
    INDEX idx_danger_points_location (milepost_km)
);

COMMENT ON TABLE danger_points IS 'Danger points requiring special attention and protection (source: interlocking3.xsd DangerPoint)';

-- ============================================================================
-- DANGER AREAS
-- ============================================================================

-- Danger areas table
CREATE TABLE danger_areas (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Danger area identification
    danger_area_name VARCHAR(255),
    danger_area_code VARCHAR(100),
    area_description TEXT,

    -- Geographic definition
    area_start_milepost_km NUMERIC(8,3),
    area_end_milepost_km NUMERIC(8,3),
    area_width_meters NUMERIC(6,1),
    area_polygon JSONB, -- polygon coordinates if complex shape

    -- Danger classification
    primary_danger_type_id INTEGER REFERENCES enum_danger_type(id),
    secondary_dangers JSONB, -- array of additional danger type references
    combined_risk_level INTEGER DEFAULT 3,

    -- Area characteristics
    affects_all_traffic BOOLEAN DEFAULT TRUE,
    affects_passenger_trains BOOLEAN DEFAULT TRUE,
    affects_freight_trains BOOLEAN DEFAULT TRUE,
    affects_shunting BOOLEAN DEFAULT TRUE,

    -- Protection and monitoring
    monitoring_systems JSONB, -- array of monitoring system references
    protection_systems JSONB, -- array of protection system references
    warning_systems JSONB, -- array of warning system references

    -- Access control
    requires_authorization BOOLEAN DEFAULT FALSE,
    authorized_personnel JSONB, -- array of authorized personnel/roles
    access_restrictions TEXT,

    -- Operational parameters
    maximum_occupancy_count INTEGER DEFAULT 1,
    maximum_dwell_time INTERVAL,
    minimum_separation_distance_meters NUMERIC(6,1),

    -- Environmental conditions
    weather_dependent BOOLEAN DEFAULT FALSE,
    visibility_dependent BOOLEAN DEFAULT FALSE,
    time_dependent BOOLEAN DEFAULT FALSE,

    -- Status and control
    is_active BOOLEAN DEFAULT TRUE,
    can_be_bypassed BOOLEAN DEFAULT FALSE,
    bypass_conditions JSONB,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_danger_areas_name (danger_area_name),
    INDEX idx_danger_areas_code (danger_area_code),
    INDEX idx_danger_areas_type (primary_danger_type_id),
    INDEX idx_danger_areas_risk (combined_risk_level),
    INDEX idx_danger_areas_active (is_active),
    INDEX idx_danger_areas_location (area_start_milepost_km, area_end_milepost_km),

    -- Ensure valid area definition
    CHECK (area_end_milepost_km >= area_start_milepost_km)
);

COMMENT ON TABLE danger_areas IS 'Danger areas requiring special protection measures (source: interlocking3.xsd DangerArea)';

-- ============================================================================
-- EMERGENCY STOP AREAS
-- ============================================================================

-- Emergency stop areas table
CREATE TABLE emergency_stop_areas (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Emergency stop area identification
    area_name VARCHAR(255),
    area_code VARCHAR(100),
    area_purpose TEXT,

    -- Geographic definition
    area_start_milepost_km NUMERIC(8,3),
    area_end_milepost_km NUMERIC(8,3),
    coverage_tracks JSONB, -- array of track references

    -- Emergency stop configuration
    emergency_stop_type_id INTEGER REFERENCES enum_emergency_stop_type(id),
    activation_method VARCHAR(100), -- manual, automatic, remote
    activation_trigger JSONB, -- conditions or events that trigger emergency stop

    -- Timing parameters
    activation_delay INTERVAL,
    stop_distance_meters NUMERIC(7,1),
    maximum_stopping_time INTERVAL,

    -- Communication and coordination
    automatic_notification BOOLEAN DEFAULT TRUE,
    notification_recipients JSONB, -- array of notification targets
    requires_confirmation BOOLEAN DEFAULT TRUE,

    -- Train handling
    allows_emergency_evacuation BOOLEAN DEFAULT TRUE,
    evacuation_procedures TEXT,
    rescue_access_points JSONB, -- array of access point references

    -- Deactivation and recovery
    deactivation_authority VARCHAR(255),
    deactivation_procedure TEXT,
    recovery_checklist JSONB,

    -- Status monitoring
    is_armed BOOLEAN DEFAULT TRUE,
    last_activation_timestamp TIMESTAMP WITH TIME ZONE,
    test_frequency INTERVAL DEFAULT '1 month',
    last_test_timestamp TIMESTAMP WITH TIME ZONE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_emergency_stop_areas_name (area_name),
    INDEX idx_emergency_stop_areas_code (area_code),
    INDEX idx_emergency_stop_areas_type (emergency_stop_type_id),
    INDEX idx_emergency_stop_areas_armed (is_armed),
    INDEX idx_emergency_stop_areas_location (area_start_milepost_km, area_end_milepost_km),

    -- Ensure valid area definition
    CHECK (area_end_milepost_km >= area_start_milepost_km)
);

COMMENT ON TABLE emergency_stop_areas IS 'Areas designated for emergency stop procedures (source: interlocking3.xsd EmergencyStopArea)';

-- ============================================================================
-- PROTECTION AND MONITORING RELATIONSHIPS
-- ============================================================================

-- Danger point protection relationships
CREATE TABLE danger_point_protections (
    id BIGSERIAL PRIMARY KEY,

    -- Danger point reference
    danger_point_id BIGINT NOT NULL REFERENCES danger_points(id) ON DELETE CASCADE,

    -- Protection system reference (signal, detector, barrier, etc.)
    protection_entity_ref VARCHAR(255) NOT NULL,
    protection_entity_type VARCHAR(100), -- signal, detector, barrier, tvd_section

    -- Protection characteristics
    protection_type VARCHAR(100), -- prevention, detection, warning, mitigation
    protection_effectiveness INTEGER DEFAULT 3, -- 1=highest, 5=lowest
    is_primary_protection BOOLEAN DEFAULT FALSE,

    -- Activation conditions
    activation_distance_meters NUMERIC(6,1),
    activation_conditions JSONB,
    deactivation_conditions JSONB,

    -- Response actions
    automatic_actions JSONB, -- automatic responses when protection triggers
    manual_actions_required JSONB, -- required manual interventions

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_danger_point_protections_point (danger_point_id),
    INDEX idx_danger_point_protections_entity (protection_entity_ref),
    INDEX idx_danger_point_protections_type (protection_type),
    INDEX idx_danger_point_protections_primary (is_primary_protection)
);

COMMENT ON TABLE danger_point_protections IS 'Protection systems for danger points (source: interlocking3.xsd DangerPointProtection)';

-- Danger area monitoring systems
CREATE TABLE danger_area_monitoring (
    id BIGSERIAL PRIMARY KEY,

    -- Danger area reference
    danger_area_id BIGINT NOT NULL REFERENCES danger_areas(id) ON DELETE CASCADE,

    -- Monitoring system reference
    monitoring_system_ref VARCHAR(255) NOT NULL,
    monitoring_system_type VARCHAR(100), -- camera, sensor, detector, manual

    -- Monitoring coverage
    coverage_percentage NUMERIC(5,2) DEFAULT 100.00, -- percentage of area covered
    monitoring_resolution VARCHAR(100), -- high, medium, low
    detection_accuracy NUMERIC(5,2), -- percentage accuracy

    -- Monitoring schedule
    continuous_monitoring BOOLEAN DEFAULT TRUE,
    monitoring_hours JSONB, -- operating hours if not continuous
    monitoring_frequency INTERVAL, -- for periodic monitoring

    -- Data handling
    records_data BOOLEAN DEFAULT TRUE,
    data_retention_days INTEGER DEFAULT 30,
    real_time_alerts BOOLEAN DEFAULT TRUE,

    -- Response integration
    integrates_with_signalling BOOLEAN DEFAULT TRUE,
    automatic_responses JSONB, -- automatic actions on detection
    alert_thresholds JSONB, -- conditions that trigger alerts

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_danger_area_monitoring_area (danger_area_id),
    INDEX idx_danger_area_monitoring_system (monitoring_system_ref),
    INDEX idx_danger_area_monitoring_continuous (continuous_monitoring)
);

COMMENT ON TABLE danger_area_monitoring IS 'Monitoring systems for danger areas (source: interlocking3.xsd DangerAreaMonitoring)';

-- ============================================================================
-- SAFETY ZONE MANAGEMENT
-- ============================================================================

-- Safety zones table (areas requiring special safety measures)
CREATE TABLE safety_zones (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Safety zone identification
    zone_name VARCHAR(255),
    zone_code VARCHAR(100),
    zone_classification VARCHAR(100), -- restricted, protected, supervised, public

    -- Geographic definition
    zone_start_milepost_km NUMERIC(8,3),
    zone_end_milepost_km NUMERIC(8,3),
    zone_boundary_definition JSONB, -- detailed boundary coordinates

    -- Safety requirements
    safety_level INTEGER DEFAULT 3, -- 1=highest, 5=basic
    requires_escorts BOOLEAN DEFAULT FALSE,
    maximum_train_count INTEGER DEFAULT 1,
    minimum_headway INTERVAL,

    -- Speed restrictions
    maximum_speed_kmh INTEGER,
    approach_speed_kmh INTEGER,
    departure_speed_kmh INTEGER,

    -- Access control
    entry_authorization_required BOOLEAN DEFAULT FALSE,
    exit_authorization_required BOOLEAN DEFAULT FALSE,
    authorized_train_types JSONB, -- array of permitted train types

    -- Environmental considerations
    weather_restrictions JSONB,
    visibility_requirements JSONB,
    noise_restrictions JSONB,

    -- Communication requirements
    radio_communication_required BOOLEAN DEFAULT FALSE,
    visual_contact_required BOOLEAN DEFAULT FALSE,
    continuous_supervision BOOLEAN DEFAULT FALSE,

    -- Emergency procedures
    emergency_evacuation_plan TEXT,
    emergency_contact_points JSONB,
    emergency_equipment_locations JSONB,

    -- Status and control
    is_active BOOLEAN DEFAULT TRUE,
    can_be_temporarily_disabled BOOLEAN DEFAULT FALSE,
    temporary_disable_authority VARCHAR(255),

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_safety_zones_name (zone_name),
    INDEX idx_safety_zones_code (zone_code),
    INDEX idx_safety_zones_classification (zone_classification),
    INDEX idx_safety_zones_safety_level (safety_level),
    INDEX idx_safety_zones_active (is_active),
    INDEX idx_safety_zones_location (zone_start_milepost_km, zone_end_milepost_km),

    -- Ensure valid zone definition
    CHECK (zone_end_milepost_km >= zone_start_milepost_km)
);

COMMENT ON TABLE safety_zones IS 'Safety zones with special protection requirements (source: interlocking3.xsd SafetyZone)';

-- Grant appropriate permissions
GRANT SELECT ON ALL TABLES IN SCHEMA railml_interlocking TO PUBLIC;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA railml_interlocking TO PUBLIC;

-- ============================================================================
-- COMPLETION
-- ============================================================================

-- Migration completion log
INSERT INTO migration_log (migration_name, executed_at, description)
VALUES ('029_danger_points_and_safety_zones.sql', NOW(), 'Created danger points, danger areas, emergency stop areas, safety zones and protection monitoring systems');