-- Personal Management Module - Incidents and Suspensions
-- This migration creates tables for incident management and employee suspensions
-- Table comments indicate this is for Personal Management module

SET client_min_messages = WARNING;
SET search_path TO railml_personal_management, public;

-- ============================================================================
-- INCIDENTS (Ereignisse)
-- ============================================================================

CREATE TABLE incidents (
    id BIGSERIAL PRIMARY KEY,
    incident_number VARCHAR(100) NOT NULL UNIQUE,
    -- Basic incident information
    title_en VARCHAR(500) NOT NULL,
    title_de VARCHAR(500),
    description_en TEXT NOT NULL,
    description_de TEXT,
    incident_category_id INTEGER NOT NULL REFERENCES incident_categories(id),
    -- Location and timing
    incident_date DATE NOT NULL,
    incident_time TIME,
    location_description_en TEXT,
    location_description_de TEXT,
    -- Geographic location
    latitude DECIMAL(10,8),
    longitude DECIMAL(11,8),
    altitude DECIMAL(8,2),
    -- Railway-specific location
    line_number VARCHAR(100),
    station_name VARCHAR(200),
    kilometer_post DECIMAL(10,3),
    track_number VARCHAR(50),
    -- Severity and impact
    severity_level INTEGER DEFAULT 1, -- 1-5 scale
    has_injuries BOOLEAN DEFAULT FALSE,
    has_fatalities BOOLEAN DEFAULT FALSE,
    has_property_damage BOOLEAN DEFAULT FALSE,
    estimated_damage_amount DECIMAL(15,2),
    damage_currency VARCHAR(3) DEFAULT 'EUR',
    -- Weather and conditions
    weather_conditions_en TEXT,
    weather_conditions_de TEXT,
    visibility_conditions_en TEXT,
    visibility_conditions_de TEXT,
    track_conditions_en TEXT,
    track_conditions_de TEXT,
    -- Reporting
    reported_by_employee_id BIGINT REFERENCES employees(id),
    reported_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    external_report_number VARCHAR(100),
    authority_notification_required BOOLEAN DEFAULT FALSE,
    authority_notified_at TIMESTAMP,
    -- Investigation
    investigation_required BOOLEAN DEFAULT FALSE,
    investigation_status VARCHAR(50) DEFAULT 'PENDING', -- PENDING, IN_PROGRESS, COMPLETED, CLOSED
    investigation_lead_employee_id BIGINT REFERENCES employees(id),
    investigation_started_at TIMESTAMP,
    investigation_completed_at TIMESTAMP,
    -- Root cause analysis
    root_cause_en TEXT,
    root_cause_de TEXT,
    contributing_factors_en TEXT,
    contributing_factors_de TEXT,
    corrective_actions_en TEXT,
    corrective_actions_de TEXT,
    -- Status and closure
    status VARCHAR(50) DEFAULT 'OPEN', -- OPEN, UNDER_INVESTIGATION, RESOLVED, CLOSED
    closed_at TIMESTAMP,
    closed_by_employee_id BIGINT REFERENCES employees(id),
    closure_notes_en TEXT,
    closure_notes_de TEXT,
    -- File attachments
    has_attachments BOOLEAN DEFAULT FALSE,
    -- Metadata
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE incidents IS 'Personal Management: Incident records with CSM ASLP categorization and investigation tracking';
COMMENT ON COLUMN incidents.severity_level IS 'Severity scale from 1 (minor) to 5 (catastrophic)';
COMMENT ON COLUMN incidents.additional_attributes IS 'JSONB field for rare optional attributes and category-specific custom fields';

-- ============================================================================
-- INCIDENT CUSTOM FIELDS
-- ============================================================================

CREATE TABLE incident_custom_fields (
    id BIGSERIAL PRIMARY KEY,
    incident_category_id INTEGER NOT NULL REFERENCES incident_categories(id) ON DELETE CASCADE,
    field_name VARCHAR(100) NOT NULL,
    field_label_en VARCHAR(200) NOT NULL,
    field_label_de VARCHAR(200),
    field_type VARCHAR(50) NOT NULL, -- 'TEXT', 'NUMBER', 'BOOLEAN', 'DATE', 'SELECT', 'TEXTAREA'
    field_options JSONB, -- For SELECT type fields
    is_required BOOLEAN DEFAULT FALSE,
    sort_order INTEGER DEFAULT 0,
    validation_rules JSONB,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(incident_category_id, field_name)
);

COMMENT ON TABLE incident_custom_fields IS 'Personal Management: Custom fields configuration for different incident categories';

-- ============================================================================
-- INCIDENT CUSTOM FIELD VALUES
-- ============================================================================

CREATE TABLE incident_custom_field_values (
    id BIGSERIAL PRIMARY KEY,
    incident_id BIGINT NOT NULL REFERENCES incidents(id) ON DELETE CASCADE,
    custom_field_id BIGINT NOT NULL REFERENCES incident_custom_fields(id),
    field_value_text TEXT,
    field_value_number DECIMAL(15,6),
    field_value_boolean BOOLEAN,
    field_value_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(incident_id, custom_field_id)
);

COMMENT ON TABLE incident_custom_field_values IS 'Personal Management: Values for custom fields in incidents';

-- ============================================================================
-- INCIDENT EMPLOYEE INVOLVEMENT
-- ============================================================================

CREATE TABLE incident_employee_involvements (
    id BIGSERIAL PRIMARY KEY,
    incident_id BIGINT NOT NULL REFERENCES incidents(id) ON DELETE CASCADE,
    employee_id BIGINT NOT NULL REFERENCES employees(id),
    responsibility_level_id INTEGER NOT NULL REFERENCES responsibility_levels(id),
    function_id INTEGER REFERENCES functions(id), -- Function they were performing during incident
    involvement_description_en TEXT,
    involvement_description_de TEXT,
    was_on_duty BOOLEAN DEFAULT TRUE,
    shift_start_time TIME,
    shift_duration_hours DECIMAL(4,2),
    fatigue_level INTEGER, -- 1-5 scale
    alcohol_test_conducted BOOLEAN DEFAULT FALSE,
    alcohol_test_result VARCHAR(50),
    drug_test_conducted BOOLEAN DEFAULT FALSE,
    drug_test_result VARCHAR(50),
    -- Statements and interviews
    statement_given BOOLEAN DEFAULT FALSE,
    statement_date DATE,
    statement_text_en TEXT,
    statement_text_de TEXT,
    interview_conducted BOOLEAN DEFAULT FALSE,
    interview_date DATE,
    interview_notes_en TEXT,
    interview_notes_de TEXT,
    -- Follow-up actions
    requires_medical_examination BOOLEAN DEFAULT FALSE,
    medical_examination_scheduled BOOLEAN DEFAULT FALSE,
    requires_retraining BOOLEAN DEFAULT FALSE,
    retraining_scheduled BOOLEAN DEFAULT FALSE,
    -- Metadata
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(incident_id, employee_id)
);

COMMENT ON TABLE incident_employee_involvements IS 'Personal Management: Employee involvement in incidents with responsibility levels and follow-up actions';
COMMENT ON COLUMN incident_employee_involvements.fatigue_level IS 'Fatigue level from 1 (alert) to 5 (extremely fatigued)';

-- ============================================================================
-- INCIDENT ATTACHMENTS
-- ============================================================================

CREATE TABLE incident_attachments (
    id BIGSERIAL PRIMARY KEY,
    incident_id BIGINT NOT NULL REFERENCES incidents(id) ON DELETE CASCADE,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size_bytes INTEGER NOT NULL,
    content_type VARCHAR(100) NOT NULL,
    file_category VARCHAR(50), -- 'PHOTO', 'DOCUMENT', 'VIDEO', 'AUDIO', 'REPORT'
    description_en TEXT,
    description_de TEXT,
    uploaded_by_employee_id BIGINT REFERENCES employees(id),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE incident_attachments IS 'Personal Management: File attachments for incident documentation';

-- ============================================================================
-- SUSPENSIONS (Sperrungen)
-- ============================================================================

CREATE TABLE suspensions (
    id BIGSERIAL PRIMARY KEY,
    suspension_number VARCHAR(100) NOT NULL UNIQUE,
    employee_id BIGINT NOT NULL REFERENCES employees(id) ON DELETE CASCADE,
    -- Suspension details
    suspension_reason_id INTEGER NOT NULL REFERENCES suspension_reasons(id),
    reason_description_en TEXT,
    reason_description_de TEXT,
    -- Triggering events
    triggered_by_incident_id BIGINT REFERENCES incidents(id),
    triggered_by_medical_examination_id BIGINT REFERENCES medical_examinations(id),
    triggered_by_psychological_examination_id BIGINT REFERENCES psychological_examinations(id),
    -- Dates and duration
    start_date DATE NOT NULL,
    expected_end_date DATE,
    actual_end_date DATE,
    duration_indefinite BOOLEAN DEFAULT FALSE,
    -- Status
    status VARCHAR(50) DEFAULT 'ACTIVE', -- ACTIVE, LIFTED, EXPIRED, CANCELLED
    -- Notifications
    employee_notified BOOLEAN DEFAULT FALSE,
    employee_notification_date DATE,
    employee_notification_method VARCHAR(50), -- EMAIL, POST, PERSONAL
    manager_notified BOOLEAN DEFAULT FALSE,
    manager_notification_date DATE,
    authority_notification_required BOOLEAN DEFAULT FALSE,
    authority_notified BOOLEAN DEFAULT FALSE,
    authority_notification_date DATE,
    -- Review and appeal
    review_scheduled BOOLEAN DEFAULT FALSE,
    review_date DATE,
    review_notes_en TEXT,
    review_notes_de TEXT,
    appeal_submitted BOOLEAN DEFAULT FALSE,
    appeal_date DATE,
    appeal_status VARCHAR(50), -- PENDING, APPROVED, REJECTED
    appeal_notes_en TEXT,
    appeal_notes_de TEXT,
    -- Reinstatement
    reinstatement_conditions_en TEXT,
    reinstatement_conditions_de TEXT,
    conditions_met BOOLEAN DEFAULT FALSE,
    conditions_verification_date DATE,
    -- Administrative
    issued_by_employee_id BIGINT REFERENCES employees(id),
    lifted_by_employee_id BIGINT REFERENCES employees(id),
    notes_en TEXT,
    notes_de TEXT,
    -- Metadata
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE suspensions IS 'Personal Management: Employee suspensions with notification tracking and appeal process';
COMMENT ON COLUMN suspensions.duration_indefinite IS 'True for indefinite suspensions pending investigation or other conditions';

-- ============================================================================
-- SUSPENSION AFFECTED FUNCTIONS
-- ============================================================================

CREATE TABLE suspension_affected_functions (
    id BIGSERIAL PRIMARY KEY,
    suspension_id BIGINT NOT NULL REFERENCES suspensions(id) ON DELETE CASCADE,
    function_id INTEGER NOT NULL REFERENCES functions(id),
    is_partial_suspension BOOLEAN DEFAULT FALSE,
    partial_restrictions_en TEXT,
    partial_restrictions_de TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(suspension_id, function_id)
);

COMMENT ON TABLE suspension_affected_functions IS 'Personal Management: Functions affected by suspensions (1 to n functions per suspension)';

-- ============================================================================
-- SUSPENSION NOTIFICATIONS
-- ============================================================================

CREATE TABLE suspension_notifications (
    id BIGSERIAL PRIMARY KEY,
    suspension_id BIGINT NOT NULL REFERENCES suspensions(id) ON DELETE CASCADE,
    notification_type VARCHAR(50) NOT NULL, -- 'EMPLOYEE', 'MANAGER', 'AUTHORITY', 'REINSTATEMENT'
    recipient_type VARCHAR(50) NOT NULL, -- 'EMPLOYEE', 'INTERNAL', 'EXTERNAL'
    recipient_employee_id BIGINT REFERENCES employees(id),
    recipient_email VARCHAR(255),
    recipient_name VARCHAR(200),
    notification_method VARCHAR(50) NOT NULL, -- 'EMAIL', 'POST', 'PERSONAL', 'SYSTEM'
    scheduled_date DATE,
    sent_at TIMESTAMP,
    delivery_status VARCHAR(50) DEFAULT 'PENDING', -- PENDING, SENT, DELIVERED, FAILED
    failure_reason_en TEXT,
    failure_reason_de TEXT,
    template_used VARCHAR(100),
    message_content_en TEXT,
    message_content_de TEXT,
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE suspension_notifications IS 'Personal Management: Tracking of all notifications related to suspensions';

-- ============================================================================
-- INCIDENT HISTORY
-- ============================================================================

CREATE TABLE incident_history (
    id BIGSERIAL PRIMARY KEY,
    incident_id BIGINT NOT NULL REFERENCES incidents(id) ON DELETE CASCADE,
    action_type VARCHAR(50) NOT NULL, -- 'CREATED', 'UPDATED', 'STATUS_CHANGED', 'ASSIGNED', 'CLOSED'
    action_date TIMESTAMP NOT NULL,
    previous_status VARCHAR(50),
    new_status VARCHAR(50),
    previous_assigned_to BIGINT,
    new_assigned_to BIGINT,
    field_changed VARCHAR(100),
    previous_value TEXT,
    new_value TEXT,
    reason_en TEXT,
    reason_de TEXT,
    performed_by_employee_id BIGINT REFERENCES employees(id),
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE incident_history IS 'Personal Management: Complete audit trail of incident changes and status updates';

-- ============================================================================
-- SUSPENSION HISTORY
-- ============================================================================

CREATE TABLE suspension_history (
    id BIGSERIAL PRIMARY KEY,
    suspension_id BIGINT NOT NULL REFERENCES suspensions(id) ON DELETE CASCADE,
    action_type VARCHAR(50) NOT NULL, -- 'ISSUED', 'EXTENDED', 'LIFTED', 'APPEALED', 'REVIEW_COMPLETED'
    action_date TIMESTAMP NOT NULL,
    previous_status VARCHAR(50),
    new_status VARCHAR(50),
    previous_end_date DATE,
    new_end_date DATE,
    reason_en TEXT,
    reason_de TEXT,
    performed_by_employee_id BIGINT REFERENCES employees(id),
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE suspension_history IS 'Personal Management: Complete audit trail of suspension changes and status updates';

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Incidents indexes
CREATE INDEX idx_incidents_number ON incidents(incident_number);
CREATE INDEX idx_incidents_category ON incidents(incident_category_id);
CREATE INDEX idx_incidents_date ON incidents(incident_date);
CREATE INDEX idx_incidents_status ON incidents(status);
CREATE INDEX idx_incidents_severity ON incidents(severity_level);
CREATE INDEX idx_incidents_location ON incidents(latitude, longitude) WHERE latitude IS NOT NULL AND longitude IS NOT NULL;
CREATE INDEX idx_incidents_investigation ON incidents(investigation_status, investigation_required);
CREATE INDEX idx_incidents_reported_by ON incidents(reported_by_employee_id);
CREATE INDEX idx_incidents_investigation_lead ON incidents(investigation_lead_employee_id);
CREATE INDEX idx_incidents_closed_by ON incidents(closed_by_employee_id);

-- Incident custom fields indexes
CREATE INDEX idx_incident_custom_fields_category ON incident_custom_fields(incident_category_id);
CREATE INDEX idx_incident_custom_fields_sort ON incident_custom_fields(sort_order);
CREATE INDEX idx_incident_custom_fields_active ON incident_custom_fields(is_active) WHERE is_active = TRUE;

-- Incident custom field values indexes
CREATE INDEX idx_incident_custom_values_incident ON incident_custom_field_values(incident_id);
CREATE INDEX idx_incident_custom_values_field ON incident_custom_field_values(custom_field_id);

-- Incident employee involvements indexes
CREATE INDEX idx_incident_employee_involvements_incident ON incident_employee_involvements(incident_id);
CREATE INDEX idx_incident_employee_involvements_employee ON incident_employee_involvements(employee_id);
CREATE INDEX idx_incident_employee_involvements_responsibility ON incident_employee_involvements(responsibility_level_id);
CREATE INDEX idx_incident_employee_involvements_function ON incident_employee_involvements(function_id);

-- Incident attachments indexes
CREATE INDEX idx_incident_attachments_incident ON incident_attachments(incident_id);
CREATE INDEX idx_incident_attachments_category ON incident_attachments(file_category);
CREATE INDEX idx_incident_attachments_uploaded_by ON incident_attachments(uploaded_by_employee_id);

-- Suspensions indexes
CREATE INDEX idx_suspensions_number ON suspensions(suspension_number);
CREATE INDEX idx_suspensions_employee ON suspensions(employee_id);
CREATE INDEX idx_suspensions_reason ON suspensions(suspension_reason_id);
CREATE INDEX idx_suspensions_status ON suspensions(status);
CREATE INDEX idx_suspensions_dates ON suspensions(start_date, expected_end_date, actual_end_date);
CREATE INDEX idx_suspensions_triggered_incident ON suspensions(triggered_by_incident_id);
CREATE INDEX idx_suspensions_triggered_medical ON suspensions(triggered_by_medical_examination_id);
CREATE INDEX idx_suspensions_triggered_psychological ON suspensions(triggered_by_psychological_examination_id);
CREATE INDEX idx_suspensions_issued_by ON suspensions(issued_by_employee_id);
CREATE INDEX idx_suspensions_lifted_by ON suspensions(lifted_by_employee_id);
CREATE INDEX idx_suspensions_active ON suspensions(status, actual_end_date) WHERE status = 'ACTIVE';

-- Suspension affected functions indexes
CREATE INDEX idx_suspension_affected_functions_suspension ON suspension_affected_functions(suspension_id);
CREATE INDEX idx_suspension_affected_functions_function ON suspension_affected_functions(function_id);

-- Suspension notifications indexes
CREATE INDEX idx_suspension_notifications_suspension ON suspension_notifications(suspension_id);
CREATE INDEX idx_suspension_notifications_type ON suspension_notifications(notification_type);
CREATE INDEX idx_suspension_notifications_recipient ON suspension_notifications(recipient_employee_id);
CREATE INDEX idx_suspension_notifications_status ON suspension_notifications(delivery_status);
CREATE INDEX idx_suspension_notifications_scheduled ON suspension_notifications(scheduled_date) WHERE scheduled_date IS NOT NULL;

-- History indexes
CREATE INDEX idx_incident_history_incident ON incident_history(incident_id);
CREATE INDEX idx_incident_history_action ON incident_history(action_type, action_date);
CREATE INDEX idx_incident_history_performed_by ON incident_history(performed_by_employee_id);

CREATE INDEX idx_suspension_history_suspension ON suspension_history(suspension_id);
CREATE INDEX idx_suspension_history_action ON suspension_history(action_type, action_date);
CREATE INDEX idx_suspension_history_performed_by ON suspension_history(performed_by_employee_id);

-- ============================================================================
-- CONSTRAINTS
-- ============================================================================

-- Ensure valid date ranges
ALTER TABLE incidents
ADD CONSTRAINT chk_incident_investigation_dates
CHECK (investigation_completed_at IS NULL OR investigation_started_at IS NULL OR investigation_completed_at >= investigation_started_at);

ALTER TABLE suspensions
ADD CONSTRAINT chk_suspension_dates
CHECK (
    (actual_end_date IS NULL OR actual_end_date >= start_date) AND
    (expected_end_date IS NULL OR expected_end_date >= start_date)
);

-- Ensure severity levels are valid
ALTER TABLE incidents
ADD CONSTRAINT chk_incident_severity_level
CHECK (severity_level >= 1 AND severity_level <= 5);

-- Ensure fatigue levels are valid
ALTER TABLE incident_employee_involvements
ADD CONSTRAINT chk_fatigue_level
CHECK (fatigue_level IS NULL OR (fatigue_level >= 1 AND fatigue_level <= 5));

-- Ensure coordinates are valid
ALTER TABLE incidents
ADD CONSTRAINT chk_incident_coordinates
CHECK (
    (latitude IS NULL OR (latitude >= -90 AND latitude <= 90)) AND
    (longitude IS NULL OR (longitude >= -180 AND longitude <= 180))
);

-- Ensure file sizes are positive
ALTER TABLE incident_attachments
ADD CONSTRAINT chk_incident_attachment_size
CHECK (file_size_bytes > 0);

-- ============================================================================
-- TRIGGERS FOR UPDATED_AT
-- ============================================================================

CREATE TRIGGER update_incidents_updated_at BEFORE UPDATE ON incidents FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_incident_custom_fields_updated_at BEFORE UPDATE ON incident_custom_fields FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_incident_custom_field_values_updated_at BEFORE UPDATE ON incident_custom_field_values FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_incident_employee_involvements_updated_at BEFORE UPDATE ON incident_employee_involvements FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_suspensions_updated_at BEFORE UPDATE ON suspensions FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_suspension_notifications_updated_at BEFORE UPDATE ON suspension_notifications FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- ============================================================================
-- TRIGGERS FOR STATUS TRACKING
-- ============================================================================

-- Trigger to update incident status when investigation is completed
CREATE OR REPLACE FUNCTION update_incident_status_on_investigation()
RETURNS TRIGGER AS $$
BEGIN
    -- When investigation is completed, update status if still under investigation
    IF NEW.investigation_status = 'COMPLETED' AND OLD.investigation_status != 'COMPLETED' AND NEW.status = 'UNDER_INVESTIGATION' THEN
        NEW.status = 'RESOLVED';
    END IF;

    -- When investigation starts, update status
    IF NEW.investigation_status = 'IN_PROGRESS' AND OLD.investigation_status != 'IN_PROGRESS' AND NEW.status = 'OPEN' THEN
        NEW.status = 'UNDER_INVESTIGATION';
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER update_incident_status_on_investigation_trigger
    BEFORE UPDATE ON incidents
    FOR EACH ROW
    EXECUTE FUNCTION update_incident_status_on_investigation();

-- Trigger to automatically set actual_end_date when suspension is lifted
CREATE OR REPLACE FUNCTION update_suspension_end_date()
RETURNS TRIGGER AS $$
BEGIN
    -- When status changes to LIFTED, set actual_end_date if not already set
    IF NEW.status = 'LIFTED' AND OLD.status != 'LIFTED' AND NEW.actual_end_date IS NULL THEN
        NEW.actual_end_date = CURRENT_DATE;
    END IF;

    -- When status changes from LIFTED, clear actual_end_date
    IF NEW.status != 'LIFTED' AND OLD.status = 'LIFTED' AND NEW.actual_end_date IS NOT NULL THEN
        NEW.actual_end_date = NULL;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER update_suspension_end_date_trigger
    BEFORE UPDATE ON suspensions
    FOR EACH ROW
    EXECUTE FUNCTION update_suspension_end_date();

-- Reset search path
SET search_path TO public;