-- Operational Rules and Procedures for RailML 3.3 Interlocking Module
-- This migration creates tables for operational rules, procedures, train path management, and workforce operations
-- Source: interlocking3.xsd

SET search_path TO railml_interlocking, public;

-- ============================================================================
-- ENUMERATION TABLES FOR OPERATIONAL PROCEDURES
-- ============================================================================

-- Procedure types enumeration
CREATE TABLE enum_procedure_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Procedure characteristics
    is_safety_critical BOOLEAN DEFAULT FALSE,
    requires_authorization BOOLEAN DEFAULT FALSE,
    requires_documentation BOOLEAN DEFAULT FALSE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_procedure_type IS 'Operational procedure types and classifications (source: interlocking3.xsd)';

INSERT INTO enum_procedure_type (code, name_en, name_de, description_en, description_de, is_safety_critical, requires_authorization, requires_documentation, sort_order) VALUES
('normal', 'Normal Operation', 'Normalbetrieb', 'Standard operational procedures for normal traffic conditions.', 'Standard-Betriebsverfahren für normale Verkehrsbedingungen.', FALSE, FALSE, FALSE, 1),
('emergency', 'Emergency Procedure', 'Notfallverfahren', 'Emergency procedures for incident response and safety.', 'Notfallverfahren für Zwischenfälle und Sicherheit.', TRUE, TRUE, TRUE, 2),
('maintenance', 'Maintenance Procedure', 'Wartungsverfahren', 'Procedures during maintenance and construction work.', 'Verfahren während Wartungs- und Bauarbeiten.', TRUE, TRUE, TRUE, 3),
('degraded', 'Degraded Operation', 'Eingeschränkter Betrieb', 'Procedures for operation with reduced functionality.', 'Verfahren für Betrieb mit reduzierter Funktionalität.', TRUE, TRUE, FALSE, 4),
('special', 'Special Operation', 'Sonderbetrieb', 'Special procedures for exceptional circumstances.', 'Sonderverfahren für außergewöhnliche Umstände.', FALSE, TRUE, TRUE, 5),
('testing', 'Testing Procedure', 'Testverfahren', 'Procedures for system testing and commissioning.', 'Verfahren für Systemtests und Inbetriebnahme.', FALSE, TRUE, TRUE, 6);

-- Authorization levels enumeration
CREATE TABLE enum_authorization_level (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Authorization characteristics
    hierarchy_level INTEGER DEFAULT 5, -- 1=highest, 10=lowest
    requires_dual_authorization BOOLEAN DEFAULT FALSE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_authorization_level IS 'Authorization levels for operational procedures (source: interlocking3.xsd)';

INSERT INTO enum_authorization_level (code, name_en, name_de, description_en, description_de, hierarchy_level, requires_dual_authorization, sort_order) VALUES
('operator', 'Operator', 'Bediener', 'Standard operator authorization for routine operations.', 'Standard-Bedienerberechtigungen für Routineoperationen.', 5, FALSE, 1),
('supervisor', 'Supervisor', 'Aufsicht', 'Supervisor authorization for non-routine operations.', 'Aufsichtsberechtigungen für nicht-routinemäßige Operationen.', 3, FALSE, 2),
('chief', 'Chief Signaller', 'Fahrdienstleiter', 'Chief signaller authorization for complex operations.', 'Fahrdienstleiterberechtigungen für komplexe Operationen.', 2, FALSE, 3),
('safety', 'Safety Officer', 'Sicherheitsbeauftragter', 'Safety officer authorization for safety-critical operations.', 'Sicherheitsbeauftragtenberechtigungen für sicherheitskritische Operationen.', 1, TRUE, 4),
('maintenance', 'Maintenance Chief', 'Wartungsleiter', 'Maintenance chief authorization for technical operations.', 'Wartungsleiterberechtigungen für technische Operationen.', 2, FALSE, 5),
('emergency', 'Emergency Controller', 'Notfallcontroller', 'Emergency controller authorization for crisis situations.', 'Notfallcontrollerberechtigungen für Krisensituationen.', 1, TRUE, 6);

-- ============================================================================
-- OPERATIONAL PROCEDURES
-- ============================================================================

-- Operational procedures table
CREATE TABLE operational_procedures (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Procedure identification
    procedure_name VARCHAR(255),
    procedure_code VARCHAR(100),
    procedure_version VARCHAR(50),

    -- Classification
    procedure_type_id INTEGER REFERENCES enum_procedure_type(id),
    safety_classification INTEGER DEFAULT 3, -- 1=critical, 5=routine

    -- Scope and applicability
    applies_to_signalbox_id BIGINT REFERENCES signal_boxes(id),
    geographic_scope_start_km NUMERIC(8,3),
    geographic_scope_end_km NUMERIC(8,3),
    affected_routes JSONB, -- array of route references

    -- Authorization requirements
    required_authorization_level_id INTEGER REFERENCES enum_authorization_level(id),
    requires_dual_confirmation BOOLEAN DEFAULT FALSE,
    authorized_personnel JSONB, -- array of authorized personnel/roles

    -- Procedure content
    procedure_description TEXT,
    step_by_step_instructions JSONB, -- ordered array of procedure steps
    safety_instructions TEXT,
    emergency_instructions TEXT,

    -- Preconditions and requirements
    required_conditions JSONB, -- conditions that must be met
    required_equipment JSONB, -- equipment that must be available
    weather_restrictions JSONB,
    time_restrictions JSONB,

    -- Timing and duration
    estimated_duration INTERVAL,
    maximum_duration INTERVAL,
    preparation_time INTERVAL,
    cleanup_time INTERVAL,

    -- Documentation and reporting
    requires_pre_documentation BOOLEAN DEFAULT FALSE,
    requires_post_documentation BOOLEAN DEFAULT FALSE,
    reporting_requirements TEXT,
    log_entry_template TEXT,

    -- Training and competency
    required_training_modules JSONB,
    minimum_experience_months INTEGER,
    recertification_required BOOLEAN DEFAULT FALSE,

    -- Validity and maintenance
    effective_from DATE,
    effective_until DATE,
    review_date DATE,
    supersedes_procedure_id BIGINT REFERENCES operational_procedures(id),

    -- Status
    is_active BOOLEAN DEFAULT TRUE,
    is_temporarily_suspended BOOLEAN DEFAULT FALSE,
    suspension_reason TEXT,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_operational_procedures_name (procedure_name),
    INDEX idx_operational_procedures_code (procedure_code),
    INDEX idx_operational_procedures_type (procedure_type_id),
    INDEX idx_operational_procedures_signalbox (applies_to_signalbox_id),
    INDEX idx_operational_procedures_authorization (required_authorization_level_id),
    INDEX idx_operational_procedures_active (is_active),
    INDEX idx_operational_procedures_validity (effective_from, effective_until)
);

COMMENT ON TABLE operational_procedures IS 'Operational procedures for interlocking systems (source: interlocking3.xsd OperationalProcedure)';

-- ============================================================================
-- TRAIN PATH MANAGEMENT
-- ============================================================================

-- Train paths table (interlocking view)
CREATE TABLE train_paths_il (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Train path identification
    path_name VARCHAR(255),
    path_code VARCHAR(100),
    train_number VARCHAR(50),

    -- Path characteristics
    path_type VARCHAR(100), -- scheduled, extra, emergency, test
    path_priority INTEGER DEFAULT 5, -- 1=highest, 10=lowest
    path_category VARCHAR(100), -- passenger, freight, empty, special

    -- Route composition
    route_sequence JSONB NOT NULL, -- ordered array of route references
    alternative_routes JSONB, -- array of alternative route options
    mandatory_stops JSONB, -- array of mandatory stop points

    -- Timing requirements
    scheduled_departure TIMESTAMP WITH TIME ZONE,
    scheduled_arrival TIMESTAMP WITH TIME ZONE,
    minimum_runtime INTERVAL,
    maximum_runtime INTERVAL,
    buffer_time INTERVAL,

    -- Speed and performance
    maximum_authorized_speed_kmh INTEGER,
    typical_speed_kmh INTEGER,
    minimum_speed_kmh INTEGER DEFAULT 0,
    acceleration_profile JSONB,

    -- Resource requirements
    requires_power_supply BOOLEAN DEFAULT FALSE,
    requires_specific_signalling BOOLEAN DEFAULT FALSE,
    rolling_stock_requirements JSONB,
    crew_requirements JSONB,

    -- Operational constraints
    weather_dependent BOOLEAN DEFAULT FALSE,
    seasonal_restrictions JSONB,
    maintenance_windows JSONB,
    conflict_resolution_priority INTEGER DEFAULT 5,

    -- Quality of service
    punctuality_target_percentage NUMERIC(5,2) DEFAULT 95.0,
    reliability_requirements TEXT,
    passenger_information_required BOOLEAN DEFAULT FALSE,

    -- Coordination
    requires_coordination_with JSONB, -- array of other train path references
    handover_points JSONB, -- array of control handover points
    international_coordination BOOLEAN DEFAULT FALSE,

    -- Status tracking
    is_confirmed BOOLEAN DEFAULT FALSE,
    confirmation_deadline TIMESTAMP WITH TIME ZONE,
    current_status VARCHAR(100) DEFAULT 'planned',
    last_status_update TIMESTAMP WITH TIME ZONE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_train_paths_il_name (path_name),
    INDEX idx_train_paths_il_code (path_code),
    INDEX idx_train_paths_il_train_number (train_number),
    INDEX idx_train_paths_il_type (path_type),
    INDEX idx_train_paths_il_priority (path_priority),
    INDEX idx_train_paths_il_departure (scheduled_departure),
    INDEX idx_train_paths_il_status (current_status),
    INDEX idx_train_paths_il_confirmed (is_confirmed)
);

COMMENT ON TABLE train_paths_il IS 'Train paths from interlocking perspective (source: interlocking3.xsd TrainPathIL)';

-- ============================================================================
-- WORKFORCE AND COMPETENCY MANAGEMENT
-- ============================================================================

-- Workforce roles table
CREATE TABLE workforce_roles (
    id BIGSERIAL PRIMARY KEY,

    -- Role identification
    role_name VARCHAR(255) NOT NULL,
    role_code VARCHAR(100) NOT NULL,
    role_category VARCHAR(100), -- operations, maintenance, safety, management

    -- Competency requirements
    required_qualifications JSONB,
    minimum_experience_years INTEGER DEFAULT 0,
    required_certifications JSONB,
    language_requirements JSONB,

    -- Responsibilities and authorities
    operational_responsibilities TEXT,
    safety_responsibilities TEXT,
    emergency_responsibilities TEXT,
    authorization_scope JSONB,

    -- Shift and scheduling
    typical_shift_duration INTERVAL DEFAULT '8 hours',
    maximum_shift_duration INTERVAL DEFAULT '12 hours',
    minimum_rest_period INTERVAL DEFAULT '11 hours',
    night_shift_eligible BOOLEAN DEFAULT TRUE,

    -- Training requirements
    initial_training_duration INTERVAL,
    recurrent_training_interval INTERVAL DEFAULT '1 year',
    competency_assessment_interval INTERVAL DEFAULT '2 years',
    simulator_training_required BOOLEAN DEFAULT FALSE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(role_code),
    INDEX idx_workforce_roles_name (role_name),
    INDEX idx_workforce_roles_category (role_category)
);

COMMENT ON TABLE workforce_roles IS 'Workforce roles and competency requirements (source: interlocking3.xsd WorkforceRole)';

-- Basic workforce roles
INSERT INTO workforce_roles (role_name, role_code, role_category, minimum_experience_years, typical_shift_duration, initial_training_duration) VALUES
('Signal Box Operator', 'SBO', 'operations', 1, '8 hours', '6 months'),
('Chief Signaller', 'CS', 'operations', 5, '8 hours', '12 months'),
('Maintenance Technician', 'MT', 'maintenance', 2, '8 hours', '9 months'),
('Safety Officer', 'SO', 'safety', 3, '8 hours', '12 months'),
('Train Traffic Controller', 'TTC', 'operations', 2, '8 hours', '9 months'),
('Emergency Response Coordinator', 'ERC', 'safety', 5, '12 hours', '12 months');

-- Workforce assignments table
CREATE TABLE workforce_assignments (
    id BIGSERIAL PRIMARY KEY,

    -- Assignment identification
    assignment_name VARCHAR(255),
    assignment_type VARCHAR(100), -- permanent, temporary, emergency, training

    -- Personnel and role
    personnel_id VARCHAR(100), -- reference to personnel system
    workforce_role_id BIGINT NOT NULL REFERENCES workforce_roles(id),

    -- Scope of assignment
    assigned_signalbox_id BIGINT REFERENCES signal_boxes(id),
    assigned_controller_id BIGINT REFERENCES controllers(id),
    geographic_scope JSONB, -- geographic areas covered

    -- Timing
    assignment_start TIMESTAMP WITH TIME ZONE,
    assignment_end TIMESTAMP WITH TIME ZONE,
    shift_pattern JSONB, -- shift schedule information

    -- Competency validation
    competency_verified BOOLEAN DEFAULT FALSE,
    verification_date DATE,
    verification_authority VARCHAR(255),
    next_assessment_due DATE,

    -- Supervision and reporting
    supervisor_personnel_id VARCHAR(100),
    reports_to_signalbox_id BIGINT REFERENCES signal_boxes(id),
    emergency_contact_info JSONB,

    -- Status
    is_active BOOLEAN DEFAULT TRUE,
    is_on_duty BOOLEAN DEFAULT FALSE,
    last_duty_start TIMESTAMP WITH TIME ZONE,
    last_duty_end TIMESTAMP WITH TIME ZONE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_workforce_assignments_personnel (personnel_id),
    INDEX idx_workforce_assignments_role (workforce_role_id),
    INDEX idx_workforce_assignments_signalbox (assigned_signalbox_id),
    INDEX idx_workforce_assignments_controller (assigned_controller_id),
    INDEX idx_workforce_assignments_active (is_active),
    INDEX idx_workforce_assignments_on_duty (is_on_duty),
    INDEX idx_workforce_assignments_period (assignment_start, assignment_end)
);

COMMENT ON TABLE workforce_assignments IS 'Workforce assignments to interlocking systems (source: interlocking3.xsd WorkforceAssignment)';

-- ============================================================================
-- INCIDENT AND EVENT MANAGEMENT
-- ============================================================================

-- Operational incidents table
CREATE TABLE operational_incidents (
    id BIGSERIAL PRIMARY KEY,

    -- Incident identification
    incident_number VARCHAR(100) NOT NULL,
    incident_type VARCHAR(100), -- technical_failure, operational_error, external_event
    incident_severity INTEGER DEFAULT 3, -- 1=critical, 5=minor

    -- Location and context
    incident_location_km NUMERIC(8,3),
    affected_signalbox_id BIGINT REFERENCES signal_boxes(id),
    affected_routes JSONB, -- array of affected route references
    affected_equipment JSONB, -- array of affected equipment references

    -- Timing
    incident_start_time TIMESTAMP WITH TIME ZONE NOT NULL,
    incident_end_time TIMESTAMP WITH TIME ZONE,
    detection_time TIMESTAMP WITH TIME ZONE,
    response_time TIMESTAMP WITH TIME ZONE,

    -- Description and analysis
    incident_description TEXT NOT NULL,
    initial_cause TEXT,
    contributing_factors JSONB,
    impact_assessment TEXT,

    -- Response and resolution
    immediate_actions_taken TEXT,
    workaround_applied TEXT,
    resolution_actions TEXT,
    lessons_learned TEXT,

    -- Personnel involved
    reporting_personnel_id VARCHAR(100),
    investigating_personnel JSONB,
    authorized_by_personnel_id VARCHAR(100),

    -- Compliance and reporting
    regulatory_notification_required BOOLEAN DEFAULT FALSE,
    regulatory_bodies_notified JSONB,
    investigation_required BOOLEAN DEFAULT FALSE,
    investigation_status VARCHAR(100),

    -- Follow-up actions
    preventive_actions JSONB,
    follow_up_required BOOLEAN DEFAULT FALSE,
    follow_up_deadline DATE,

    -- Status
    incident_status VARCHAR(100) DEFAULT 'open', -- open, under_investigation, resolved, closed
    resolution_verified BOOLEAN DEFAULT FALSE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(incident_number),
    INDEX idx_operational_incidents_number (incident_number),
    INDEX idx_operational_incidents_type (incident_type),
    INDEX idx_operational_incidents_severity (incident_severity),
    INDEX idx_operational_incidents_signalbox (affected_signalbox_id),
    INDEX idx_operational_incidents_start (incident_start_time),
    INDEX idx_operational_incidents_status (incident_status),
    INDEX idx_operational_incidents_location (incident_location_km)
);

COMMENT ON TABLE operational_incidents IS 'Operational incidents and events (source: interlocking3.xsd OperationalIncident)';

-- ============================================================================
-- PERFORMANCE MONITORING AND METRICS
-- ============================================================================

-- Performance metrics table
CREATE TABLE performance_metrics (
    id BIGSERIAL PRIMARY KEY,

    -- Metric identification
    metric_name VARCHAR(255) NOT NULL,
    metric_category VARCHAR(100), -- availability, reliability, performance, safety
    measurement_unit VARCHAR(50),

    -- Scope
    applies_to_entity_id BIGINT REFERENCES entity_il_base(id),
    measurement_period_start TIMESTAMP WITH TIME ZONE,
    measurement_period_end TIMESTAMP WITH TIME ZONE,

    -- Measured values
    measured_value NUMERIC(15,6),
    target_value NUMERIC(15,6),
    threshold_warning NUMERIC(15,6),
    threshold_critical NUMERIC(15,6),

    -- Context and conditions
    measurement_conditions JSONB,
    external_factors JSONB,
    data_quality_indicator INTEGER DEFAULT 5, -- 1=poor, 5=excellent

    -- Analysis
    trend_direction VARCHAR(20), -- improving, stable, deteriorating
    variance_from_target NUMERIC(10,6),
    statistical_confidence NUMERIC(5,4),

    -- Actions and follow-up
    requires_action BOOLEAN DEFAULT FALSE,
    recommended_actions JSONB,
    action_deadline DATE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_performance_metrics_name (metric_name),
    INDEX idx_performance_metrics_category (metric_category),
    INDEX idx_performance_metrics_entity (applies_to_entity_id),
    INDEX idx_performance_metrics_period (measurement_period_start, measurement_period_end),
    INDEX idx_performance_metrics_requires_action (requires_action)
);

COMMENT ON TABLE performance_metrics IS 'Performance metrics and KPIs for interlocking systems (source: interlocking3.xsd PerformanceMetric)';

-- Grant appropriate permissions
GRANT SELECT ON ALL TABLES IN SCHEMA railml_interlocking TO PUBLIC;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA railml_interlocking TO PUBLIC;

-- ============================================================================
-- COMPLETION
-- ============================================================================

-- Migration completion log
INSERT INTO migration_log (migration_name, executed_at, description)
VALUES ('032_operational_rules_and_procedures.sql', NOW(), 'Created operational procedures, train path management, workforce roles, incident management and performance metrics');