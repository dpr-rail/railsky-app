-- Personal Management Module - Medical and Psychological Examinations
-- This migration creates tables for medical and psychological examinations with validity rules
-- Table comments indicate this is for Personal Management module

SET client_min_messages = WARNING;
SET search_path TO railml_personal_management, public;

-- ============================================================================
-- MEDICAL EXAMINATION REQUIREMENTS
-- ============================================================================

CREATE TABLE medical_examination_requirements (
    id BIGSERIAL PRIMARY KEY,
    function_id INTEGER NOT NULL REFERENCES functions(id) ON DELETE CASCADE,
    medical_examination_type_id INTEGER NOT NULL REFERENCES medical_examination_types(id),
    is_mandatory BOOLEAN DEFAULT TRUE,
    -- Age-based validity periods (in months)
    validity_months_under_40 INTEGER,
    validity_months_40_to_59 INTEGER,
    validity_months_over_60 INTEGER,
    -- Default validity if age-based not specified
    default_validity_months INTEGER,
    -- Special occasion requirements
    requires_on_incident BOOLEAN DEFAULT FALSE,
    requires_after_absence BOOLEAN DEFAULT FALSE,
    absence_threshold_days INTEGER, -- Days of absence that trigger requirement
    notes_en TEXT,
    notes_de TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(function_id, medical_examination_type_id)
);

COMMENT ON TABLE medical_examination_requirements IS 'Personal Management: Medical examination requirements per function with age-based validity';
COMMENT ON COLUMN medical_examination_requirements.absence_threshold_days IS 'Number of consecutive absence days that trigger medical examination requirement';

-- ============================================================================
-- MEDICAL EXAMINATIONS
-- ============================================================================

CREATE TABLE medical_examinations (
    id BIGSERIAL PRIMARY KEY,
    employee_id BIGINT NOT NULL REFERENCES employees(id) ON DELETE CASCADE,
    medical_examination_type_id INTEGER NOT NULL REFERENCES medical_examination_types(id),
    function_id INTEGER REFERENCES functions(id), -- Function this examination is for
    -- Examination details
    examination_date DATE NOT NULL,
    examiner_name VARCHAR(200),
    examiner_license_number VARCHAR(100),
    examining_institution VARCHAR(200),
    examination_location VARCHAR(200),
    -- Results
    result_id INTEGER NOT NULL REFERENCES medical_examination_results(id),
    valid_from DATE,
    valid_until DATE,
    -- Special occasion flags
    is_special_occasion BOOLEAN DEFAULT FALSE,
    special_occasion_reason_en TEXT,
    special_occasion_reason_de TEXT,
    triggered_by_incident_id BIGINT, -- Reference to incident that triggered this
    triggered_by_absence_days INTEGER,
    -- Medical restrictions and aids
    requires_hearing_aid BOOLEAN DEFAULT FALSE,
    requires_vision_aid BOOLEAN DEFAULT FALSE,
    has_medical_restrictions BOOLEAN DEFAULT FALSE,
    restriction_text_en TEXT,
    restriction_text_de TEXT,
    -- Additional findings
    findings_en TEXT,
    findings_de TEXT,
    recommendations_en TEXT,
    recommendations_de TEXT,
    -- Follow-up requirements
    requires_follow_up BOOLEAN DEFAULT FALSE,
    follow_up_date DATE,
    follow_up_notes_en TEXT,
    follow_up_notes_de TEXT,
    -- File attachments
    report_file_path VARCHAR(500),
    report_file_name VARCHAR(255),
    report_file_size_bytes INTEGER,
    -- Metadata
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE medical_examinations IS 'Personal Management: Medical examinations with results, restrictions, and follow-up requirements';
COMMENT ON COLUMN medical_examinations.is_special_occasion IS 'True for examinations triggered by incidents or special circumstances';
COMMENT ON COLUMN medical_examinations.additional_attributes IS 'JSONB field for rare optional attributes';

-- ============================================================================
-- PSYCHOLOGICAL EXAMINATIONS
-- ============================================================================

CREATE TABLE psychological_examinations (
    id BIGSERIAL PRIMARY KEY,
    employee_id BIGINT NOT NULL REFERENCES employees(id) ON DELETE CASCADE,
    function_id INTEGER REFERENCES functions(id), -- Function this examination is for
    -- Examination details
    examination_date DATE NOT NULL,
    examiner_name VARCHAR(200),
    examiner_license_number VARCHAR(100),
    examining_institution VARCHAR(200),
    examination_location VARCHAR(200),
    -- Results
    result_id INTEGER NOT NULL REFERENCES medical_examination_results(id),
    valid_from DATE,
    valid_until DATE,
    -- Special occasion flags
    is_special_occasion BOOLEAN DEFAULT FALSE,
    special_occasion_reason_en TEXT,
    special_occasion_reason_de TEXT,
    triggered_by_incident_id BIGINT, -- Reference to incident that triggered this
    triggered_by_absence_days INTEGER,
    -- Psychological findings
    has_psychological_restrictions BOOLEAN DEFAULT FALSE,
    restriction_text_en TEXT,
    restriction_text_de TEXT,
    fitness_assessment_en TEXT,
    fitness_assessment_de TEXT,
    stress_handling_assessment_en TEXT,
    stress_handling_assessment_de TEXT,
    -- Recommendations
    recommendations_en TEXT,
    recommendations_de TEXT,
    -- Follow-up requirements
    requires_follow_up BOOLEAN DEFAULT FALSE,
    follow_up_date DATE,
    follow_up_notes_en TEXT,
    follow_up_notes_de TEXT,
    -- File attachments
    report_file_path VARCHAR(500),
    report_file_name VARCHAR(255),
    report_file_size_bytes INTEGER,
    -- Metadata
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE psychological_examinations IS 'Personal Management: Psychological examinations with fitness assessments and restrictions';
COMMENT ON COLUMN psychological_examinations.is_special_occasion IS 'True for examinations triggered by incidents or special circumstances';
COMMENT ON COLUMN psychological_examinations.additional_attributes IS 'JSONB field for rare optional attributes';

-- ============================================================================
-- EXAMINATION VALIDITY CALCULATIONS
-- ============================================================================

CREATE TABLE examination_validity_rules (
    id BIGSERIAL PRIMARY KEY,
    examination_type VARCHAR(50) NOT NULL, -- 'MEDICAL' or 'PSYCHOLOGICAL'
    medical_examination_type_id INTEGER REFERENCES medical_examination_types(id),
    function_id INTEGER REFERENCES functions(id),
    -- Age-based validity rules
    min_age INTEGER,
    max_age INTEGER,
    validity_months INTEGER NOT NULL,
    -- Override rules
    is_default_rule BOOLEAN DEFAULT FALSE,
    priority INTEGER DEFAULT 0, -- Higher priority rules override lower ones
    notes_en TEXT,
    notes_de TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE examination_validity_rules IS 'Personal Management: Rules for calculating examination validity based on age and function';
COMMENT ON COLUMN examination_validity_rules.priority IS 'Higher priority rules take precedence over lower priority ones';

-- ============================================================================
-- EXAMINATION SCHEDULING AND NOTIFICATIONS
-- ============================================================================

CREATE TABLE examination_schedules (
    id BIGSERIAL PRIMARY KEY,
    employee_id BIGINT NOT NULL REFERENCES employees(id) ON DELETE CASCADE,
    examination_type VARCHAR(50) NOT NULL, -- 'MEDICAL' or 'PSYCHOLOGICAL'
    medical_examination_type_id INTEGER REFERENCES medical_examination_types(id),
    function_id INTEGER REFERENCES functions(id),
    -- Scheduling details
    due_date DATE NOT NULL,
    scheduled_date DATE,
    scheduled_time TIME,
    examiner_name VARCHAR(200),
    examining_institution VARCHAR(200),
    examination_location VARCHAR(200),
    -- Status tracking
    status VARCHAR(50) DEFAULT 'SCHEDULED', -- SCHEDULED, COMPLETED, CANCELLED, OVERDUE
    -- Notification tracking
    first_notification_sent_at TIMESTAMP,
    reminder_notification_sent_at TIMESTAMP,
    overdue_notification_sent_at TIMESTAMP,
    -- Completion tracking
    completed_examination_id BIGINT, -- Reference to completed medical_examinations or psychological_examinations
    completed_at TIMESTAMP,
    -- Cancellation
    cancelled_at TIMESTAMP,
    cancellation_reason_en TEXT,
    cancellation_reason_de TEXT,
    -- Metadata
    notes_en TEXT,
    notes_de TEXT,
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE examination_schedules IS 'Personal Management: Scheduling and tracking of upcoming medical and psychological examinations';
COMMENT ON COLUMN examination_schedules.completed_examination_id IS 'References completed examination (medical_examinations.id or psychological_examinations.id)';

-- ============================================================================
-- EXAMINATION HISTORY AND AUDIT
-- ============================================================================

CREATE TABLE examination_history (
    id BIGSERIAL PRIMARY KEY,
    examination_type VARCHAR(50) NOT NULL, -- 'MEDICAL' or 'PSYCHOLOGICAL'
    examination_id BIGINT NOT NULL, -- Reference to medical_examinations or psychological_examinations
    employee_id BIGINT NOT NULL REFERENCES employees(id),
    action_type VARCHAR(50) NOT NULL, -- 'SCHEDULED', 'COMPLETED', 'CANCELLED', 'RESCHEDULED', 'RESULTS_UPDATED'
    action_date TIMESTAMP NOT NULL,
    previous_status VARCHAR(50),
    new_status VARCHAR(50),
    previous_due_date DATE,
    new_due_date DATE,
    previous_result_id INTEGER,
    new_result_id INTEGER,
    reason_en TEXT,
    reason_de TEXT,
    performed_by_employee_id BIGINT REFERENCES employees(id),
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE examination_history IS 'Personal Management: Complete audit trail of examination scheduling and status changes';

-- ============================================================================
-- MEDICAL EXAMINATION CUSTOM FIELDS
-- ============================================================================

CREATE TABLE medical_examination_custom_fields (
    id BIGSERIAL PRIMARY KEY,
    medical_examination_type_id INTEGER NOT NULL REFERENCES medical_examination_types(id) ON DELETE CASCADE,
    field_name VARCHAR(100) NOT NULL,
    field_label_en VARCHAR(200) NOT NULL,
    field_label_de VARCHAR(200),
    field_type VARCHAR(50) NOT NULL, -- 'TEXT', 'NUMBER', 'BOOLEAN', 'DATE', 'SELECT'
    field_options JSONB, -- For SELECT type fields
    is_required BOOLEAN DEFAULT FALSE,
    sort_order INTEGER DEFAULT 0,
    validation_rules JSONB,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(medical_examination_type_id, field_name)
);

COMMENT ON TABLE medical_examination_custom_fields IS 'Personal Management: Custom fields configuration for different examination types';

-- ============================================================================
-- MEDICAL EXAMINATION CUSTOM FIELD VALUES
-- ============================================================================

CREATE TABLE medical_examination_custom_field_values (
    id BIGSERIAL PRIMARY KEY,
    medical_examination_id BIGINT NOT NULL REFERENCES medical_examinations(id) ON DELETE CASCADE,
    custom_field_id BIGINT NOT NULL REFERENCES medical_examination_custom_fields(id),
    field_value_text TEXT,
    field_value_number DECIMAL(15,6),
    field_value_boolean BOOLEAN,
    field_value_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(medical_examination_id, custom_field_id)
);

COMMENT ON TABLE medical_examination_custom_field_values IS 'Personal Management: Values for custom fields in medical examinations';

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Medical examination requirements indexes
CREATE INDEX idx_medical_exam_requirements_function ON medical_examination_requirements(function_id);
CREATE INDEX idx_medical_exam_requirements_type ON medical_examination_requirements(medical_examination_type_id);
CREATE INDEX idx_medical_exam_requirements_active ON medical_examination_requirements(is_active) WHERE is_active = TRUE;

-- Medical examinations indexes
CREATE INDEX idx_medical_examinations_employee ON medical_examinations(employee_id);
CREATE INDEX idx_medical_examinations_type ON medical_examinations(medical_examination_type_id);
CREATE INDEX idx_medical_examinations_function ON medical_examinations(function_id);
CREATE INDEX idx_medical_examinations_date ON medical_examinations(examination_date);
CREATE INDEX idx_medical_examinations_result ON medical_examinations(result_id);
CREATE INDEX idx_medical_examinations_validity ON medical_examinations(valid_from, valid_until);
CREATE INDEX idx_medical_examinations_special ON medical_examinations(is_special_occasion) WHERE is_special_occasion = TRUE;
CREATE INDEX idx_medical_examinations_followup ON medical_examinations(requires_follow_up, follow_up_date) WHERE requires_follow_up = TRUE;

-- Psychological examinations indexes
CREATE INDEX idx_psychological_examinations_employee ON psychological_examinations(employee_id);
CREATE INDEX idx_psychological_examinations_function ON psychological_examinations(function_id);
CREATE INDEX idx_psychological_examinations_date ON psychological_examinations(examination_date);
CREATE INDEX idx_psychological_examinations_result ON psychological_examinations(result_id);
CREATE INDEX idx_psychological_examinations_validity ON psychological_examinations(valid_from, valid_until);
CREATE INDEX idx_psychological_examinations_special ON psychological_examinations(is_special_occasion) WHERE is_special_occasion = TRUE;
CREATE INDEX idx_psychological_examinations_followup ON psychological_examinations(requires_follow_up, follow_up_date) WHERE requires_follow_up = TRUE;

-- Examination validity rules indexes
CREATE INDEX idx_examination_validity_rules_type ON examination_validity_rules(examination_type);
CREATE INDEX idx_examination_validity_rules_medical_type ON examination_validity_rules(medical_examination_type_id);
CREATE INDEX idx_examination_validity_rules_function ON examination_validity_rules(function_id);
CREATE INDEX idx_examination_validity_rules_age ON examination_validity_rules(min_age, max_age);
CREATE INDEX idx_examination_validity_rules_priority ON examination_validity_rules(priority DESC);
CREATE INDEX idx_examination_validity_rules_active ON examination_validity_rules(is_active) WHERE is_active = TRUE;

-- Examination schedules indexes
CREATE INDEX idx_examination_schedules_employee ON examination_schedules(employee_id);
CREATE INDEX idx_examination_schedules_type ON examination_schedules(examination_type);
CREATE INDEX idx_examination_schedules_medical_type ON examination_schedules(medical_examination_type_id);
CREATE INDEX idx_examination_schedules_function ON examination_schedules(function_id);
CREATE INDEX idx_examination_schedules_due_date ON examination_schedules(due_date);
CREATE INDEX idx_examination_schedules_scheduled_date ON examination_schedules(scheduled_date);
CREATE INDEX idx_examination_schedules_status ON examination_schedules(status);
CREATE INDEX idx_examination_schedules_overdue ON examination_schedules(due_date, status) WHERE status != 'COMPLETED';
CREATE INDEX idx_examination_schedules_notifications ON examination_schedules(first_notification_sent_at, reminder_notification_sent_at);

-- Examination history indexes
CREATE INDEX idx_examination_history_type_id ON examination_history(examination_type, examination_id);
CREATE INDEX idx_examination_history_employee ON examination_history(employee_id);
CREATE INDEX idx_examination_history_action ON examination_history(action_type, action_date);

-- Custom fields indexes
CREATE INDEX idx_medical_exam_custom_fields_type ON medical_examination_custom_fields(medical_examination_type_id);
CREATE INDEX idx_medical_exam_custom_fields_sort ON medical_examination_custom_fields(sort_order);
CREATE INDEX idx_medical_exam_custom_fields_active ON medical_examination_custom_fields(is_active) WHERE is_active = TRUE;

-- Custom field values indexes
CREATE INDEX idx_medical_exam_custom_values_examination ON medical_examination_custom_field_values(medical_examination_id);
CREATE INDEX idx_medical_exam_custom_values_field ON medical_examination_custom_field_values(custom_field_id);

-- ============================================================================
-- CONSTRAINTS
-- ============================================================================

-- Ensure valid date ranges for examinations
ALTER TABLE medical_examinations
ADD CONSTRAINT chk_medical_examination_dates
CHECK (valid_until IS NULL OR valid_until >= valid_from);

ALTER TABLE psychological_examinations
ADD CONSTRAINT chk_psychological_examination_dates
CHECK (valid_until IS NULL OR valid_until >= valid_from);

-- Ensure follow-up dates are in the future if required
ALTER TABLE medical_examinations
ADD CONSTRAINT chk_medical_examination_followup
CHECK (NOT requires_follow_up OR follow_up_date IS NOT NULL);

ALTER TABLE psychological_examinations
ADD CONSTRAINT chk_psychological_examination_followup
CHECK (NOT requires_follow_up OR follow_up_date IS NOT NULL);

-- Ensure scheduled dates are valid
ALTER TABLE examination_schedules
ADD CONSTRAINT chk_examination_schedule_dates
CHECK (scheduled_date IS NULL OR scheduled_date >= due_date);

-- Ensure age ranges are valid in validity rules
ALTER TABLE examination_validity_rules
ADD CONSTRAINT chk_examination_validity_age_range
CHECK (max_age IS NULL OR min_age IS NULL OR max_age >= min_age);

-- Ensure validity months are positive
ALTER TABLE examination_validity_rules
ADD CONSTRAINT chk_examination_validity_months
CHECK (validity_months > 0);

ALTER TABLE medical_examination_requirements
ADD CONSTRAINT chk_medical_exam_requirements_validity
CHECK (
    (validity_months_under_40 IS NULL OR validity_months_under_40 > 0) AND
    (validity_months_40_to_59 IS NULL OR validity_months_40_to_59 > 0) AND
    (validity_months_over_60 IS NULL OR validity_months_over_60 > 0) AND
    (default_validity_months IS NULL OR default_validity_months > 0)
);

-- ============================================================================
-- TRIGGERS FOR UPDATED_AT
-- ============================================================================

CREATE TRIGGER update_medical_examination_requirements_updated_at BEFORE UPDATE ON medical_examination_requirements FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_medical_examinations_updated_at BEFORE UPDATE ON medical_examinations FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_psychological_examinations_updated_at BEFORE UPDATE ON psychological_examinations FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_examination_validity_rules_updated_at BEFORE UPDATE ON examination_validity_rules FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_examination_schedules_updated_at BEFORE UPDATE ON examination_schedules FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_medical_examination_custom_fields_updated_at BEFORE UPDATE ON medical_examination_custom_fields FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_medical_examination_custom_field_values_updated_at BEFORE UPDATE ON medical_examination_custom_field_values FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- ============================================================================
-- FUNCTIONS FOR EXAMINATION VALIDITY CALCULATION
-- ============================================================================

CREATE OR REPLACE FUNCTION calculate_examination_validity(
    p_employee_id BIGINT,
    p_examination_date DATE,
    p_examination_type VARCHAR(50),
    p_medical_examination_type_id INTEGER DEFAULT NULL,
    p_function_id INTEGER DEFAULT NULL
) RETURNS DATE AS $$
DECLARE
    employee_birth_date DATE;
    employee_age INTEGER;
    validity_months INTEGER;
    validity_rule RECORD;
BEGIN
    -- Get employee birth date
    SELECT date_of_birth INTO employee_birth_date
    FROM employees
    WHERE id = p_employee_id;

    -- Calculate age at examination date
    IF employee_birth_date IS NOT NULL THEN
        employee_age := EXTRACT(YEAR FROM AGE(p_examination_date, employee_birth_date));
    ELSE
        employee_age := NULL;
    END IF;

    -- Find applicable validity rule with highest priority
    SELECT validity_months INTO validity_months
    FROM examination_validity_rules
    WHERE examination_type = p_examination_type
      AND (medical_examination_type_id IS NULL OR medical_examination_type_id = p_medical_examination_type_id)
      AND (function_id IS NULL OR function_id = p_function_id)
      AND (min_age IS NULL OR employee_age IS NULL OR employee_age >= min_age)
      AND (max_age IS NULL OR employee_age IS NULL OR employee_age <= max_age)
      AND is_active = TRUE
    ORDER BY priority DESC,
             CASE WHEN function_id IS NOT NULL THEN 1 ELSE 0 END DESC,
             CASE WHEN medical_examination_type_id IS NOT NULL THEN 1 ELSE 0 END DESC
    LIMIT 1;

    -- If no specific rule found, use function-based defaults
    IF validity_months IS NULL AND p_examination_type = 'MEDICAL' AND p_function_id IS NOT NULL THEN
        SELECT
            CASE
                WHEN employee_age IS NULL THEN f.medical_validity_months
                WHEN employee_age < 40 THEN COALESCE(f.medical_validity_months_under_40, f.medical_validity_months)
                WHEN employee_age <= 59 THEN COALESCE(f.medical_validity_months_40_to_59, f.medical_validity_months)
                ELSE COALESCE(f.medical_validity_months_over_60, f.medical_validity_months)
            END
        INTO validity_months
        FROM functions f
        WHERE f.id = p_function_id;
    END IF;

    IF validity_months IS NULL AND p_examination_type = 'PSYCHOLOGICAL' AND p_function_id IS NOT NULL THEN
        SELECT
            CASE
                WHEN employee_age IS NULL THEN f.psychological_validity_months
                WHEN employee_age < 40 THEN COALESCE(f.psychological_validity_months_under_40, f.psychological_validity_months)
                WHEN employee_age <= 59 THEN COALESCE(f.psychological_validity_months_40_to_59, f.psychological_validity_months)
                ELSE COALESCE(f.psychological_validity_months_over_60, f.psychological_validity_months)
            END
        INTO validity_months
        FROM functions f
        WHERE f.id = p_function_id;
    END IF;

    -- Default fallback
    IF validity_months IS NULL THEN
        validity_months := 12; -- Default 1 year
    END IF;

    -- Calculate valid until date
    RETURN p_examination_date + (validity_months || ' months')::INTERVAL;
END;
$$ LANGUAGE plpgsql;

COMMENT ON FUNCTION calculate_examination_validity IS 'Personal Management: Calculate examination validity date based on age, function, and type';

-- Reset search path
SET search_path TO public;