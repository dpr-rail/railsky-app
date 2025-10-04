-- Personal Management Module - Action Plans and Monitoring Cycles
-- This migration creates tables for action plans and monitoring cycles
-- Table comments indicate this is for Personal Management module

SET client_min_messages = WARNING;
SET search_path TO railml_personal_management, public;

-- ============================================================================
-- ACTION PLANS (Aktionspläne)
-- ============================================================================

CREATE TABLE action_plans (
    id BIGSERIAL PRIMARY KEY,
    plan_number VARCHAR(100) NOT NULL UNIQUE,
    -- Basic plan information
    title_en VARCHAR(500) NOT NULL,
    title_de VARCHAR(500),
    description_en TEXT,
    description_de TEXT,
    -- Triggering events
    triggered_by_incident_id BIGINT REFERENCES incidents(id),
    triggered_by_suspension_id BIGINT REFERENCES suspensions(id),
    triggered_by_medical_examination_id BIGINT REFERENCES medical_examinations(id),
    triggered_by_psychological_examination_id BIGINT REFERENCES psychological_examinations(id),
    -- Target and scope
    target_employee_id BIGINT REFERENCES employees(id),
    target_function_id INTEGER REFERENCES functions(id),
    target_operating_unit_id BIGINT REFERENCES operating_units(id),
    applies_to_all_employees BOOLEAN DEFAULT FALSE,
    -- Planning details
    planned_by_employee_id BIGINT REFERENCES employees(id),
    approved_by_employee_id BIGINT REFERENCES employees(id),
    -- Dates and deadlines
    created_date DATE NOT NULL DEFAULT CURRENT_DATE,
    planned_start_date DATE,
    planned_completion_date DATE,
    actual_start_date DATE,
    actual_completion_date DATE,
    -- Status and tracking
    overall_status VARCHAR(50) DEFAULT 'DRAFT', -- DRAFT, APPROVED, IN_PROGRESS, COMPLETED, CANCELLED, SUSPENDED
    completion_percentage DECIMAL(5,2) DEFAULT 0.00,
    -- Suspension trigger
    creates_suspension_if_incomplete BOOLEAN DEFAULT FALSE,
    suspension_deadline DATE,
    suspension_created BOOLEAN DEFAULT FALSE,
    suspension_id BIGINT REFERENCES suspensions(id),
    -- Review and monitoring
    requires_regular_review BOOLEAN DEFAULT FALSE,
    review_frequency_days INTEGER,
    last_review_date DATE,
    next_review_date DATE,
    -- Documentation requirements
    requires_documentation BOOLEAN DEFAULT FALSE,
    documentation_template VARCHAR(200),
    documentation_completed BOOLEAN DEFAULT FALSE,
    -- Priority and classification
    priority_level INTEGER DEFAULT 3, -- 1 (highest) to 5 (lowest)
    risk_level VARCHAR(50), -- LOW, MEDIUM, HIGH, CRITICAL
    -- Notes and comments
    notes_en TEXT,
    notes_de TEXT,
    -- Metadata
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE action_plans IS 'Personal Management: Action plans with multiple measures, triggered by incidents or examinations';
COMMENT ON COLUMN action_plans.creates_suspension_if_incomplete IS 'True if incomplete plan should trigger automatic suspension';
COMMENT ON COLUMN action_plans.completion_percentage IS 'Calculated from completed measures';

-- ============================================================================
-- ACTION PLAN MEASURES
-- ============================================================================

CREATE TABLE action_plan_measures (
    id BIGSERIAL PRIMARY KEY,
    action_plan_id BIGINT NOT NULL REFERENCES action_plans(id) ON DELETE CASCADE,
    measure_number INTEGER NOT NULL, -- Sequential number within plan
    -- Measure details
    title_en VARCHAR(500) NOT NULL,
    title_de VARCHAR(500),
    description_en TEXT,
    description_de TEXT,
    measure_type VARCHAR(50), -- TRAINING, EXAMINATION, PROCEDURE_CHANGE, EQUIPMENT, DOCUMENTATION
    -- Responsibility
    responsible_employee_id BIGINT REFERENCES employees(id), -- Internal responsible person
    responsible_external_contact VARCHAR(200), -- External responsible party
    responsible_department VARCHAR(200),
    -- Status and tracking
    status_id INTEGER NOT NULL REFERENCES action_plan_measure_statuses(id),
    -- Dates and deadlines
    planned_start_date DATE,
    planned_completion_date DATE NOT NULL,
    actual_start_date DATE,
    actual_completion_date DATE,
    -- Dependencies
    depends_on_measure_id BIGINT REFERENCES action_plan_measures(id),
    dependency_type VARCHAR(50), -- MUST_COMPLETE_BEFORE, SHOULD_COMPLETE_BEFORE, PARALLEL_OK
    -- Progress tracking
    progress_percentage DECIMAL(5,2) DEFAULT 0.00,
    estimated_effort_hours DECIMAL(8,2),
    actual_effort_hours DECIMAL(8,2),
    -- Documentation and evidence
    requires_evidence BOOLEAN DEFAULT FALSE,
    evidence_type VARCHAR(100), -- DOCUMENT, PHOTO, SIGNATURE, CERTIFICATE
    evidence_provided BOOLEAN DEFAULT FALSE,
    evidence_description_en TEXT,
    evidence_description_de TEXT,
    -- Cost tracking
    estimated_cost DECIMAL(12,2),
    actual_cost DECIMAL(12,2),
    cost_currency VARCHAR(3) DEFAULT 'EUR',
    -- Review and verification
    requires_verification BOOLEAN DEFAULT FALSE,
    verified_by_employee_id BIGINT REFERENCES employees(id),
    verification_date DATE,
    verification_notes_en TEXT,
    verification_notes_de TEXT,
    -- Notes and comments
    notes_en TEXT,
    notes_de TEXT,
    -- Metadata
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(action_plan_id, measure_number)
);

COMMENT ON TABLE action_plan_measures IS 'Personal Management: Individual measures within action plans with progress tracking';
COMMENT ON COLUMN action_plan_measures.depends_on_measure_id IS 'Reference to measure that must be completed first';

-- ============================================================================
-- ACTION PLAN MEASURE ATTACHMENTS
-- ============================================================================

CREATE TABLE action_plan_measure_attachments (
    id BIGSERIAL PRIMARY KEY,
    action_plan_measure_id BIGINT NOT NULL REFERENCES action_plan_measures(id) ON DELETE CASCADE,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size_bytes INTEGER NOT NULL,
    content_type VARCHAR(100) NOT NULL,
    file_category VARCHAR(50), -- EVIDENCE, DOCUMENTATION, INSTRUCTION, PROCEDURE
    description_en TEXT,
    description_de TEXT,
    uploaded_by_employee_id BIGINT REFERENCES employees(id),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE action_plan_measure_attachments IS 'Personal Management: File attachments for action plan measures';

-- ============================================================================
-- MONITORING CYCLES (Überwachungszyklen)
-- ============================================================================

CREATE TABLE monitoring_cycles (
    id BIGSERIAL PRIMARY KEY,
    cycle_name_en VARCHAR(200) NOT NULL,
    cycle_name_de VARCHAR(200),
    description_en TEXT,
    description_de TEXT,
    -- Target and scope
    target_employee_id BIGINT REFERENCES employees(id),
    target_function_id INTEGER REFERENCES functions(id),
    target_operating_unit_id BIGINT REFERENCES operating_units(id),
    applies_to_all_employees BOOLEAN DEFAULT FALSE,
    -- Cycle configuration
    cycle_type VARCHAR(50) NOT NULL, -- EXPERIENCE_BASED, INCIDENT_BASED, REGULAR, AD_HOC
    is_active BOOLEAN DEFAULT TRUE,
    -- Experience-based rules (for train drivers)
    experience_threshold_months INTEGER,
    inexperienced_cycle_months INTEGER,
    experienced_cycle_months INTEGER,
    -- Time window configuration
    cycle_start_date DATE NOT NULL,
    cycle_end_date DATE,
    is_recurring BOOLEAN DEFAULT TRUE,
    recurrence_months INTEGER,
    -- Responsible parties
    cycle_manager_employee_id BIGINT REFERENCES employees(id),
    created_by_employee_id BIGINT REFERENCES employees(id),
    -- Status
    status VARCHAR(50) DEFAULT 'ACTIVE', -- ACTIVE, SUSPENDED, COMPLETED, CANCELLED
    -- Notes
    notes_en TEXT,
    notes_de TEXT,
    -- Metadata
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE monitoring_cycles IS 'Personal Management: Monitoring cycles with multiple events and time windows';
COMMENT ON COLUMN monitoring_cycles.cycle_type IS 'Type of monitoring cycle (experience-based for train drivers, etc.)';

-- ============================================================================
-- MONITORING EVENTS
-- ============================================================================

CREATE TABLE monitoring_events (
    id BIGSERIAL PRIMARY KEY,
    monitoring_cycle_id BIGINT NOT NULL REFERENCES monitoring_cycles(id) ON DELETE CASCADE,
    event_number INTEGER NOT NULL, -- Sequential number within cycle
    -- Event details
    event_name_en VARCHAR(200) NOT NULL,
    event_name_de VARCHAR(200),
    description_en TEXT,
    description_de TEXT,
    monitoring_event_type_id INTEGER NOT NULL REFERENCES monitoring_event_types(id),
    -- Time window configuration
    time_window_type VARCHAR(50) NOT NULL, -- ABSOLUTE, RELATIVE_TO_CYCLE_START, RELATIVE_TO_PREVIOUS_EVENT
    -- Absolute dates
    absolute_start_date DATE,
    absolute_end_date DATE,
    -- Relative timing (in days from reference point)
    relative_start_days INTEGER,
    relative_end_days INTEGER,
    -- Event requirements
    is_mandatory BOOLEAN DEFAULT TRUE,
    can_be_rescheduled BOOLEAN DEFAULT TRUE,
    max_reschedule_count INTEGER DEFAULT 1,
    -- Criteria and assessment
    has_assessment_criteria BOOLEAN DEFAULT FALSE,
    pass_threshold_percentage DECIMAL(5,2),
    -- Assignment
    assigned_to_employee_id BIGINT REFERENCES employees(id), -- Specific assignee
    assigned_to_role VARCHAR(100), -- System role assignment
    auto_assign_to_manager BOOLEAN DEFAULT FALSE,
    -- Documentation
    requires_documentation BOOLEAN DEFAULT FALSE,
    documentation_template VARCHAR(200),
    -- Notes
    notes_en TEXT,
    notes_de TEXT,
    -- Metadata
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(monitoring_cycle_id, event_number)
);

COMMENT ON TABLE monitoring_events IS 'Personal Management: Individual events within monitoring cycles with time windows';
COMMENT ON COLUMN monitoring_events.time_window_type IS 'How the time window is calculated';

-- ============================================================================
-- MONITORING EVENT CRITERIA
-- ============================================================================

CREATE TABLE monitoring_event_criteria (
    id BIGSERIAL PRIMARY KEY,
    monitoring_event_id BIGINT NOT NULL REFERENCES monitoring_events(id) ON DELETE CASCADE,
    criterion_number INTEGER NOT NULL,
    -- Criterion details
    criterion_name_en VARCHAR(200) NOT NULL,
    criterion_name_de VARCHAR(200),
    description_en TEXT,
    description_de TEXT,
    -- Weighting and scoring
    weight_percentage DECIMAL(5,2) NOT NULL DEFAULT 100.00,
    max_points DECIMAL(8,2) DEFAULT 100.00,
    pass_threshold_points DECIMAL(8,2),
    -- Visual indicators
    color_code_pass VARCHAR(7), -- Hex color for passing
    color_code_fail VARCHAR(7), -- Hex color for failing
    color_code_warning VARCHAR(7), -- Hex color for warning level
    warning_threshold_points DECIMAL(8,2),
    -- Assessment type
    assessment_type VARCHAR(50) NOT NULL, -- NUMERIC, BOOLEAN, TEXT, SCALE_1_5, SCALE_1_10
    -- Notes
    notes_en TEXT,
    notes_de TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(monitoring_event_id, criterion_number)
);

COMMENT ON TABLE monitoring_event_criteria IS 'Personal Management: Assessment criteria for monitoring events with weighting';

-- ============================================================================
-- MONITORING EVENT INSTANCES
-- ============================================================================

CREATE TABLE monitoring_event_instances (
    id BIGSERIAL PRIMARY KEY,
    monitoring_event_id BIGINT NOT NULL REFERENCES monitoring_events(id),
    monitoring_cycle_id BIGINT NOT NULL REFERENCES monitoring_cycles(id),
    employee_id BIGINT NOT NULL REFERENCES employees(id),
    -- Instance details
    instance_number INTEGER NOT NULL, -- For recurring events
    scheduled_start_date DATE NOT NULL,
    scheduled_end_date DATE NOT NULL,
    actual_start_date DATE,
    actual_completion_date DATE,
    -- Status tracking
    status VARCHAR(50) DEFAULT 'SCHEDULED', -- SCHEDULED, IN_PROGRESS, COMPLETED, CANCELLED, OVERDUE
    -- Assignment
    assigned_to_employee_id BIGINT REFERENCES employees(id),
    assigned_at TIMESTAMP,
    -- Assessment and results
    overall_score DECIMAL(8,2),
    overall_percentage DECIMAL(5,2),
    pass_status VARCHAR(50), -- PASSED, FAILED, WARNING, PENDING
    -- Rescheduling
    reschedule_count INTEGER DEFAULT 0,
    reschedule_reason_en TEXT,
    reschedule_reason_de TEXT,
    -- Documentation
    documentation_completed BOOLEAN DEFAULT FALSE,
    documentation_file_path VARCHAR(500),
    -- Notes and feedback
    assessor_notes_en TEXT,
    assessor_notes_de TEXT,
    employee_feedback_en TEXT,
    employee_feedback_de TEXT,
    -- Follow-up actions
    requires_follow_up BOOLEAN DEFAULT FALSE,
    follow_up_action_plan_id BIGINT REFERENCES action_plans(id),
    -- Metadata
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE monitoring_event_instances IS 'Personal Management: Actual instances of monitoring events for specific employees';

-- ============================================================================
-- MONITORING EVENT CRITERION ASSESSMENTS
-- ============================================================================

CREATE TABLE monitoring_event_criterion_assessments (
    id BIGSERIAL PRIMARY KEY,
    monitoring_event_instance_id BIGINT NOT NULL REFERENCES monitoring_event_instances(id) ON DELETE CASCADE,
    monitoring_event_criterion_id BIGINT NOT NULL REFERENCES monitoring_event_criteria(id),
    -- Assessment values
    numeric_score DECIMAL(8,2),
    boolean_result BOOLEAN,
    text_result TEXT,
    scale_result INTEGER,
    -- Calculated values
    weighted_score DECIMAL(8,2),
    percentage_score DECIMAL(5,2),
    pass_status VARCHAR(50), -- PASSED, FAILED, WARNING, NOT_ASSESSED
    -- Assessment details
    assessed_by_employee_id BIGINT REFERENCES employees(id),
    assessment_date DATE,
    assessment_notes_en TEXT,
    assessment_notes_de TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(monitoring_event_instance_id, monitoring_event_criterion_id)
);

COMMENT ON TABLE monitoring_event_criterion_assessments IS 'Personal Management: Individual criterion assessments for monitoring event instances';

-- ============================================================================
-- AD HOC MONITORING EVENTS
-- ============================================================================

CREATE TABLE ad_hoc_monitoring_events (
    id BIGSERIAL PRIMARY KEY,
    employee_id BIGINT NOT NULL REFERENCES employees(id) ON DELETE CASCADE,
    -- Event details
    event_name_en VARCHAR(200) NOT NULL,
    event_name_de VARCHAR(200),
    description_en TEXT,
    description_de TEXT,
    monitoring_event_type_id INTEGER NOT NULL REFERENCES monitoring_event_types(id),
    -- Triggering reason
    triggered_by_incident_id BIGINT REFERENCES incidents(id),
    triggered_by_suspension_id BIGINT REFERENCES suspensions(id),
    trigger_reason_en TEXT,
    trigger_reason_de TEXT,
    -- Scheduling
    scheduled_date DATE NOT NULL,
    completion_deadline DATE,
    actual_completion_date DATE,
    -- Assignment
    assigned_to_employee_id BIGINT REFERENCES employees(id),
    assigned_to_role VARCHAR(100),
    -- Status
    status VARCHAR(50) DEFAULT 'SCHEDULED', -- SCHEDULED, COMPLETED, CANCELLED, OVERDUE
    -- Results
    result_summary_en TEXT,
    result_summary_de TEXT,
    overall_assessment VARCHAR(50), -- SATISFACTORY, NEEDS_IMPROVEMENT, UNSATISFACTORY
    -- Follow-up
    requires_follow_up BOOLEAN DEFAULT FALSE,
    follow_up_action_plan_id BIGINT REFERENCES action_plans(id),
    -- Administrative
    created_by_employee_id BIGINT REFERENCES employees(id),
    approved_by_employee_id BIGINT REFERENCES employees(id),
    -- Notes
    notes_en TEXT,
    notes_de TEXT,
    -- Metadata
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE ad_hoc_monitoring_events IS 'Personal Management: Ad-hoc monitoring events triggered by incidents or other events';

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Action plans indexes
CREATE INDEX idx_action_plans_number ON action_plans(plan_number);
CREATE INDEX idx_action_plans_target_employee ON action_plans(target_employee_id);
CREATE INDEX idx_action_plans_target_function ON action_plans(target_function_id);
CREATE INDEX idx_action_plans_target_unit ON action_plans(target_operating_unit_id);
CREATE INDEX idx_action_plans_status ON action_plans(overall_status);
CREATE INDEX idx_action_plans_triggered_incident ON action_plans(triggered_by_incident_id);
CREATE INDEX idx_action_plans_triggered_suspension ON action_plans(triggered_by_suspension_id);
CREATE INDEX idx_action_plans_dates ON action_plans(planned_completion_date, actual_completion_date);
CREATE INDEX idx_action_plans_suspension_trigger ON action_plans(creates_suspension_if_incomplete, suspension_deadline) WHERE creates_suspension_if_incomplete = TRUE;
CREATE INDEX idx_action_plans_review ON action_plans(requires_regular_review, next_review_date) WHERE requires_regular_review = TRUE;

-- Action plan measures indexes
CREATE INDEX idx_action_plan_measures_plan ON action_plan_measures(action_plan_id);
CREATE INDEX idx_action_plan_measures_status ON action_plan_measures(status_id);
CREATE INDEX idx_action_plan_measures_responsible ON action_plan_measures(responsible_employee_id);
CREATE INDEX idx_action_plan_measures_dates ON action_plan_measures(planned_completion_date, actual_completion_date);
CREATE INDEX idx_action_plan_measures_dependency ON action_plan_measures(depends_on_measure_id);
CREATE INDEX idx_action_plan_measures_verification ON action_plan_measures(requires_verification, verified_by_employee_id);

-- Action plan measure attachments indexes
CREATE INDEX idx_action_plan_measure_attachments_measure ON action_plan_measure_attachments(action_plan_measure_id);
CREATE INDEX idx_action_plan_measure_attachments_category ON action_plan_measure_attachments(file_category);

-- Monitoring cycles indexes
CREATE INDEX idx_monitoring_cycles_target_employee ON monitoring_cycles(target_employee_id);
CREATE INDEX idx_monitoring_cycles_target_function ON monitoring_cycles(target_function_id);
CREATE INDEX idx_monitoring_cycles_target_unit ON monitoring_cycles(target_operating_unit_id);
CREATE INDEX idx_monitoring_cycles_type ON monitoring_cycles(cycle_type);
CREATE INDEX idx_monitoring_cycles_status ON monitoring_cycles(status);
CREATE INDEX idx_monitoring_cycles_manager ON monitoring_cycles(cycle_manager_employee_id);
CREATE INDEX idx_monitoring_cycles_dates ON monitoring_cycles(cycle_start_date, cycle_end_date);
CREATE INDEX idx_monitoring_cycles_active ON monitoring_cycles(is_active) WHERE is_active = TRUE;

-- Monitoring events indexes
CREATE INDEX idx_monitoring_events_cycle ON monitoring_events(monitoring_cycle_id);
CREATE INDEX idx_monitoring_events_type ON monitoring_events(monitoring_event_type_id);
CREATE INDEX idx_monitoring_events_assigned ON monitoring_events(assigned_to_employee_id);
CREATE INDEX idx_monitoring_events_time_window ON monitoring_events(time_window_type);
CREATE INDEX idx_monitoring_events_mandatory ON monitoring_events(is_mandatory) WHERE is_mandatory = TRUE;

-- Monitoring event criteria indexes
CREATE INDEX idx_monitoring_event_criteria_event ON monitoring_event_criteria(monitoring_event_id);
CREATE INDEX idx_monitoring_event_criteria_weight ON monitoring_event_criteria(weight_percentage);

-- Monitoring event instances indexes
CREATE INDEX idx_monitoring_event_instances_event ON monitoring_event_instances(monitoring_event_id);
CREATE INDEX idx_monitoring_event_instances_cycle ON monitoring_event_instances(monitoring_cycle_id);
CREATE INDEX idx_monitoring_event_instances_employee ON monitoring_event_instances(employee_id);
CREATE INDEX idx_monitoring_event_instances_status ON monitoring_event_instances(status);
CREATE INDEX idx_monitoring_event_instances_assigned ON monitoring_event_instances(assigned_to_employee_id);
CREATE INDEX idx_monitoring_event_instances_dates ON monitoring_event_instances(scheduled_start_date, scheduled_end_date);
CREATE INDEX idx_monitoring_event_instances_overdue ON monitoring_event_instances(scheduled_end_date, status) WHERE status NOT IN ('COMPLETED', 'CANCELLED');

-- Monitoring event criterion assessments indexes
CREATE INDEX idx_monitoring_criterion_assessments_instance ON monitoring_event_criterion_assessments(monitoring_event_instance_id);
CREATE INDEX idx_monitoring_criterion_assessments_criterion ON monitoring_event_criterion_assessments(monitoring_event_criterion_id);
CREATE INDEX idx_monitoring_criterion_assessments_assessor ON monitoring_event_criterion_assessments(assessed_by_employee_id);

-- Ad hoc monitoring events indexes
CREATE INDEX idx_ad_hoc_monitoring_events_employee ON ad_hoc_monitoring_events(employee_id);
CREATE INDEX idx_ad_hoc_monitoring_events_type ON ad_hoc_monitoring_events(monitoring_event_type_id);
CREATE INDEX idx_ad_hoc_monitoring_events_triggered_incident ON ad_hoc_monitoring_events(triggered_by_incident_id);
CREATE INDEX idx_ad_hoc_monitoring_events_triggered_suspension ON ad_hoc_monitoring_events(triggered_by_suspension_id);
CREATE INDEX idx_ad_hoc_monitoring_events_assigned ON ad_hoc_monitoring_events(assigned_to_employee_id);
CREATE INDEX idx_ad_hoc_monitoring_events_status ON ad_hoc_monitoring_events(status);
CREATE INDEX idx_ad_hoc_monitoring_events_dates ON ad_hoc_monitoring_events(scheduled_date, completion_deadline);

-- ============================================================================
-- CONSTRAINTS
-- ============================================================================

-- Ensure valid date ranges
ALTER TABLE action_plans
ADD CONSTRAINT chk_action_plan_dates
CHECK (
    (actual_completion_date IS NULL OR planned_completion_date IS NULL OR actual_completion_date >= planned_start_date) AND
    (planned_completion_date IS NULL OR planned_start_date IS NULL OR planned_completion_date >= planned_start_date) AND
    (actual_start_date IS NULL OR planned_start_date IS NULL OR actual_start_date >= planned_start_date)
);

ALTER TABLE action_plan_measures
ADD CONSTRAINT chk_action_plan_measure_dates
CHECK (
    (actual_completion_date IS NULL OR actual_start_date IS NULL OR actual_completion_date >= actual_start_date) AND
    (planned_completion_date >= planned_start_date) AND
    (actual_start_date IS NULL OR planned_start_date IS NULL OR actual_start_date >= planned_start_date)
);

ALTER TABLE monitoring_cycles
ADD CONSTRAINT chk_monitoring_cycle_dates
CHECK (cycle_end_date IS NULL OR cycle_end_date >= cycle_start_date);

ALTER TABLE monitoring_events
ADD CONSTRAINT chk_monitoring_event_dates
CHECK (
    (absolute_end_date IS NULL OR absolute_start_date IS NULL OR absolute_end_date >= absolute_start_date) AND
    (relative_end_days IS NULL OR relative_start_days IS NULL OR relative_end_days >= relative_start_days)
);

-- Ensure valid percentages
ALTER TABLE action_plans
ADD CONSTRAINT chk_action_plan_completion_percentage
CHECK (completion_percentage >= 0 AND completion_percentage <= 100);

ALTER TABLE action_plan_measures
ADD CONSTRAINT chk_action_plan_measure_progress
CHECK (progress_percentage >= 0 AND progress_percentage <= 100);

ALTER TABLE monitoring_event_criteria
ADD CONSTRAINT chk_monitoring_criterion_weight
CHECK (weight_percentage > 0 AND weight_percentage <= 100);

-- Ensure valid priority levels
ALTER TABLE action_plans
ADD CONSTRAINT chk_action_plan_priority
CHECK (priority_level >= 1 AND priority_level <= 5);

-- Ensure valid effort hours
ALTER TABLE action_plan_measures
ADD CONSTRAINT chk_action_plan_measure_effort
CHECK (
    (estimated_effort_hours IS NULL OR estimated_effort_hours >= 0) AND
    (actual_effort_hours IS NULL OR actual_effort_hours >= 0)
);

-- Ensure valid reschedule counts
ALTER TABLE monitoring_events
ADD CONSTRAINT chk_monitoring_event_reschedule_count
CHECK (max_reschedule_count >= 0);

ALTER TABLE monitoring_event_instances
ADD CONSTRAINT chk_monitoring_instance_reschedule_count
CHECK (reschedule_count >= 0);

-- ============================================================================
-- TRIGGERS FOR UPDATED_AT
-- ============================================================================

CREATE TRIGGER update_action_plans_updated_at BEFORE UPDATE ON action_plans FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_action_plan_measures_updated_at BEFORE UPDATE ON action_plan_measures FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_monitoring_cycles_updated_at BEFORE UPDATE ON monitoring_cycles FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_monitoring_events_updated_at BEFORE UPDATE ON monitoring_events FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_monitoring_event_criteria_updated_at BEFORE UPDATE ON monitoring_event_criteria FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_monitoring_event_instances_updated_at BEFORE UPDATE ON monitoring_event_instances FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_monitoring_event_criterion_assessments_updated_at BEFORE UPDATE ON monitoring_event_criterion_assessments FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_ad_hoc_monitoring_events_updated_at BEFORE UPDATE ON ad_hoc_monitoring_events FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- ============================================================================
-- FUNCTIONS FOR AUTOMATIC COMPLETION CALCULATION
-- ============================================================================

CREATE OR REPLACE FUNCTION calculate_action_plan_completion()
RETURNS TRIGGER AS $$
DECLARE
    total_measures INTEGER;
    completed_measures INTEGER;
    completion_pct DECIMAL(5,2);
BEGIN
    -- Calculate completion percentage based on completed measures
    SELECT COUNT(*), COUNT(CASE WHEN apm.status_id IN (
        SELECT id FROM action_plan_measure_statuses WHERE is_completed = TRUE
    ) THEN 1 END)
    INTO total_measures, completed_measures
    FROM action_plan_measures apm
    WHERE apm.action_plan_id = COALESCE(NEW.action_plan_id, OLD.action_plan_id);

    IF total_measures > 0 THEN
        completion_pct := (completed_measures::DECIMAL / total_measures::DECIMAL) * 100;
    ELSE
        completion_pct := 0;
    END IF;

    -- Update the action plan
    UPDATE action_plans
    SET completion_percentage = completion_pct,
        actual_completion_date = CASE
            WHEN completion_pct = 100 AND actual_completion_date IS NULL THEN CURRENT_DATE
            WHEN completion_pct < 100 THEN NULL
            ELSE actual_completion_date
        END,
        overall_status = CASE
            WHEN completion_pct = 100 THEN 'COMPLETED'
            WHEN completion_pct > 0 AND overall_status = 'APPROVED' THEN 'IN_PROGRESS'
            ELSE overall_status
        END
    WHERE id = COALESCE(NEW.action_plan_id, OLD.action_plan_id);

    RETURN COALESCE(NEW, OLD);
END;
$$ LANGUAGE plpgsql;

-- Apply trigger to action plan measures
CREATE TRIGGER calculate_action_plan_completion_trigger
    AFTER INSERT OR UPDATE OR DELETE ON action_plan_measures
    FOR EACH ROW
    EXECUTE FUNCTION calculate_action_plan_completion();

-- Reset search path
SET search_path TO public;