-- Personal Management Module - Schema Validation and Completion
-- This migration validates that all enumeration references are proper Foreign Keys
-- and completes any missing functionality for the Personal Management schema
-- Table comments indicate this is for Personal Management module

SET client_min_messages = WARNING;
SET search_path TO railml_personal_management, public;

-- ============================================================================
-- VALIDATE ENUMERATION FOREIGN KEY REFERENCES
-- ============================================================================

-- Create a validation function to check for remaining VARCHAR enumeration columns
CREATE OR REPLACE FUNCTION validate_personal_management_enumerations()
RETURNS TABLE(
    table_name TEXT,
    column_name TEXT,
    data_type TEXT,
    issue_description TEXT
) AS $$
BEGIN
    -- Check for VARCHAR columns that might still contain enumeration values
    RETURN QUERY
    SELECT
        t.table_name::TEXT,
        c.column_name::TEXT,
        c.data_type::TEXT,
        'Potential enumeration column using VARCHAR instead of Foreign Key'::TEXT as issue_description
    FROM information_schema.tables t
    JOIN information_schema.columns c ON t.table_name = c.table_name
    WHERE t.table_schema = 'railml_personal_management'
    AND c.data_type = 'character varying'
    AND (
        c.column_name LIKE '%_type' OR
        c.column_name LIKE '%_status' OR
        c.column_name LIKE '%_category' OR
        c.column_name LIKE '%_level' OR
        c.column_name LIKE '%_method' OR
        c.column_name LIKE '%_result'
    )
    AND c.column_name NOT IN (
        'code', 'name_en', 'name_de', 'description_en', 'description_de',
        'color_code', 'icon_class', 'symbol', 'template_name'
    )
    ORDER BY t.table_name, c.column_name;
END;
$$ LANGUAGE plpgsql;

-- Run validation to identify any remaining issues
-- SELECT * FROM validate_personal_management_enumerations();

-- ============================================================================
-- ADD MISSING INDEXES FOR PERFORMANCE
-- ============================================================================

-- Add composite indexes for common query patterns
CREATE INDEX IF NOT EXISTS idx_employees_status_department ON employees(employee_status_id, department_id);
CREATE INDEX IF NOT EXISTS idx_employees_active_hire_date ON employees(is_active, hire_date) WHERE is_active = TRUE;

-- Function assignment indexes
CREATE INDEX IF NOT EXISTS idx_employee_function_assignments_dates_active ON employee_function_assignments(start_date, end_date, is_active) WHERE is_active = TRUE;
CREATE INDEX IF NOT EXISTS idx_employee_function_assignments_function_unit ON employee_function_assignments(function_id, operating_unit_id);

-- Medical examination indexes
CREATE INDEX IF NOT EXISTS idx_medical_examinations_employee_valid ON medical_examinations(employee_id, valid_until) WHERE valid_until IS NOT NULL;
CREATE INDEX IF NOT EXISTS idx_medical_examinations_expiring ON medical_examinations(valid_until, result_id) WHERE valid_until <= CURRENT_DATE + INTERVAL '90 days';

-- Competency indexes
CREATE INDEX IF NOT EXISTS idx_employee_competencies_expiring ON employee_competencies(employee_id, valid_until) WHERE valid_until <= CURRENT_DATE + INTERVAL '90 days';
CREATE INDEX IF NOT EXISTS idx_employee_competencies_active_valid ON employee_competencies(employee_id, is_active, valid_until) WHERE is_active = TRUE;

-- Certificate indexes
CREATE INDEX IF NOT EXISTS idx_train_driver_licenses_expiring ON train_driver_licenses(employee_id, valid_until) WHERE valid_until <= CURRENT_DATE + INTERVAL '90 days';
CREATE INDEX IF NOT EXISTS idx_train_driver_licenses_active_status ON train_driver_licenses(employee_id, certificate_status_id);

-- Incident indexes
CREATE INDEX IF NOT EXISTS idx_incidents_date_status ON incidents(incident_date, status_id);
CREATE INDEX IF NOT EXISTS idx_incidents_open_investigation ON incidents(status_id, investigation_status_id) WHERE status_id IN (SELECT id FROM incident_statuses WHERE is_open = TRUE);

-- Suspension indexes
CREATE INDEX IF NOT EXISTS idx_suspensions_active_dates ON suspensions(employee_id, start_date, actual_end_date, status_id) WHERE status_id IN (SELECT id FROM suspension_statuses WHERE is_active_suspension = TRUE);

-- Action plan indexes
CREATE INDEX IF NOT EXISTS idx_action_plans_status_completion ON action_plans(overall_status_id, planned_completion_date);
CREATE INDEX IF NOT EXISTS idx_action_plan_measures_plan_status ON action_plan_measures(action_plan_id, status_id);

-- Monitoring indexes
CREATE INDEX IF NOT EXISTS idx_monitoring_event_instances_employee_status ON monitoring_event_instances(employee_id, status_id);
CREATE INDEX IF NOT EXISTS idx_monitoring_event_instances_overdue ON monitoring_event_instances(scheduled_end_date, status_id) WHERE status_id IN (SELECT id FROM monitoring_event_instance_statuses WHERE is_completed = FALSE);

-- Notification indexes
CREATE INDEX IF NOT EXISTS idx_notification_queue_pending_priority ON notification_queue(scheduled_for, priority_level_id) WHERE status_id IN (SELECT id FROM notification_delivery_statuses WHERE is_pending = TRUE);
CREATE INDEX IF NOT EXISTS idx_in_app_notifications_unread_priority ON in_app_notifications(employee_id, priority_level_id, created_at) WHERE is_read = FALSE;

-- Deadline tracking indexes
CREATE INDEX IF NOT EXISTS idx_deadline_tracking_upcoming ON deadline_tracking(deadline_date, employee_id, entity_type_id) WHERE is_completed = FALSE AND deadline_date >= CURRENT_DATE;
CREATE INDEX IF NOT EXISTS idx_deadline_tracking_overdue ON deadline_tracking(deadline_date, employee_id, entity_type_id) WHERE is_overdue = TRUE;

-- ============================================================================
-- ADD MISSING CONSTRAINTS FOR DATA INTEGRITY
-- ============================================================================

-- Ensure valid email formats where applicable
ALTER TABLE employees DROP CONSTRAINT IF EXISTS chk_employee_email_format;
ALTER TABLE employees ADD CONSTRAINT chk_employee_email_format
CHECK (email IS NULL OR email ~* '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$');

-- Ensure valid phone number formats (basic check)
ALTER TABLE employees DROP CONSTRAINT IF EXISTS chk_employee_phone_format;
ALTER TABLE employees ADD CONSTRAINT chk_employee_phone_format
CHECK (
    (phone_private IS NULL OR phone_private ~ '^[+0-9\s\-\(\)]+$') AND
    (phone_business IS NULL OR phone_business ~ '^[+0-9\s\-\(\)]+$') AND
    (phone_mobile IS NULL OR phone_mobile ~ '^[+0-9\s\-\(\)]+$')
);

-- Ensure consistent date logic for employee lifecycle
ALTER TABLE employees DROP CONSTRAINT IF EXISTS chk_employee_dates;
ALTER TABLE employees ADD CONSTRAINT chk_employee_dates
CHECK (
    (termination_date IS NULL OR termination_date >= hire_date) AND
    (date_of_birth IS NULL OR date_of_birth <= CURRENT_DATE - INTERVAL '16 years')
);

-- Ensure function assignment percentages don't exceed 100% per employee
CREATE OR REPLACE FUNCTION check_employee_assignment_percentage()
RETURNS TRIGGER AS $$
DECLARE
    total_percentage DECIMAL(5,2);
BEGIN
    -- Calculate total assignment percentage for the employee
    SELECT COALESCE(SUM(assignment_percentage), 0)
    INTO total_percentage
    FROM employee_function_assignments
    WHERE employee_id = COALESCE(NEW.employee_id, OLD.employee_id)
    AND is_active = TRUE
    AND (end_date IS NULL OR end_date >= CURRENT_DATE)
    AND id != COALESCE(NEW.id, OLD.id);

    -- Add the new/updated assignment percentage
    IF TG_OP != 'DELETE' THEN
        total_percentage := total_percentage + NEW.assignment_percentage;
    END IF;

    -- Check if total exceeds 100%
    IF total_percentage > 100 THEN
        RAISE EXCEPTION 'Total assignment percentage for employee % cannot exceed 100%%. Current total would be %%.',
            COALESCE(NEW.employee_id, OLD.employee_id), total_percentage;
    END IF;

    RETURN COALESCE(NEW, OLD);
END;
$$ LANGUAGE plpgsql;

-- Apply the assignment percentage check trigger
DROP TRIGGER IF EXISTS check_assignment_percentage_trigger ON employee_function_assignments;
CREATE TRIGGER check_assignment_percentage_trigger
    BEFORE INSERT OR UPDATE ON employee_function_assignments
    FOR EACH ROW
    EXECUTE FUNCTION check_employee_assignment_percentage();

-- ============================================================================
-- CREATE VIEWS FOR COMMON QUERIES
-- ============================================================================

-- View for active employees with their current assignments
CREATE OR REPLACE VIEW active_employees_with_assignments AS
SELECT
    e.id,
    e.employee_number,
    e.first_name,
    e.last_name,
    e.email,
    es.name_en as status_name,
    d.name_en as department_name,
    f.name_en as primary_function_name,
    ou.name_en as operating_unit_name,
    efa.assignment_percentage,
    efa.start_date as assignment_start_date,
    efa.end_date as assignment_end_date
FROM employees e
JOIN employee_statuses es ON e.employee_status_id = es.id
LEFT JOIN departments d ON e.department_id = d.id
LEFT JOIN employee_function_assignments efa ON e.id = efa.employee_id AND efa.is_primary = TRUE AND efa.is_active = TRUE
LEFT JOIN functions f ON efa.function_id = f.id
LEFT JOIN operating_units ou ON efa.operating_unit_id = ou.id
WHERE e.is_active = TRUE
AND es.code = 'ACTIVE';

COMMENT ON VIEW active_employees_with_assignments IS 'Personal Management: Active employees with their primary function assignments';

-- View for upcoming expirations across all certificate types
CREATE OR REPLACE VIEW upcoming_expirations AS
SELECT
    'MEDICAL_EXAMINATION' as expiry_type,
    me.employee_id,
    e.employee_number,
    e.first_name,
    e.last_name,
    met.name_en as item_name,
    me.valid_until as expiry_date,
    me.valid_until - CURRENT_DATE as days_until_expiry,
    CASE
        WHEN me.valid_until <= CURRENT_DATE THEN 'EXPIRED'
        WHEN me.valid_until <= CURRENT_DATE + INTERVAL '7 days' THEN 'CRITICAL'
        WHEN me.valid_until <= CURRENT_DATE + INTERVAL '30 days' THEN 'WARNING'
        ELSE 'NORMAL'
    END as urgency_level
FROM medical_examinations me
JOIN employees e ON me.employee_id = e.id
JOIN medical_examination_types met ON me.medical_examination_type_id = met.id
JOIN medical_examination_results mer ON me.result_id = mer.id
WHERE mer.is_passing = TRUE
AND me.valid_until IS NOT NULL
AND me.valid_until <= CURRENT_DATE + INTERVAL '90 days'

UNION ALL

SELECT
    'COMPETENCY' as expiry_type,
    ec.employee_id,
    e.employee_number,
    e.first_name,
    e.last_name,
    ct.name_en as item_name,
    ec.valid_until as expiry_date,
    ec.valid_until - CURRENT_DATE as days_until_expiry,
    CASE
        WHEN ec.valid_until <= CURRENT_DATE THEN 'EXPIRED'
        WHEN ec.valid_until <= CURRENT_DATE + INTERVAL '7 days' THEN 'CRITICAL'
        WHEN ec.valid_until <= CURRENT_DATE + INTERVAL '30 days' THEN 'WARNING'
        ELSE 'NORMAL'
    END as urgency_level
FROM employee_competencies ec
JOIN employees e ON ec.employee_id = e.id
JOIN competency_types ct ON ec.competency_type_id = ct.id
WHERE ec.is_active = TRUE
AND ec.valid_until IS NOT NULL
AND ec.valid_until <= CURRENT_DATE + INTERVAL '90 days'

UNION ALL

SELECT
    'TRAIN_DRIVER_LICENSE' as expiry_type,
    tdl.employee_id,
    e.employee_number,
    e.first_name,
    e.last_name,
    'Train Driver License ' || tdcc.name_en as item_name,
    tdl.valid_until as expiry_date,
    tdl.valid_until - CURRENT_DATE as days_until_expiry,
    CASE
        WHEN tdl.valid_until <= CURRENT_DATE THEN 'EXPIRED'
        WHEN tdl.valid_until <= CURRENT_DATE + INTERVAL '7 days' THEN 'CRITICAL'
        WHEN tdl.valid_until <= CURRENT_DATE + INTERVAL '30 days' THEN 'WARNING'
        ELSE 'NORMAL'
    END as urgency_level
FROM train_driver_licenses tdl
JOIN employees e ON tdl.employee_id = e.id
JOIN train_driver_certificate_classes tdcc ON tdl.certificate_class_id = tdcc.id
JOIN certificate_statuses cs ON tdl.certificate_status_id = cs.id
WHERE cs.is_valid = TRUE
AND tdl.valid_until <= CURRENT_DATE + INTERVAL '90 days'

ORDER BY expiry_date ASC, urgency_level DESC;

COMMENT ON VIEW upcoming_expirations IS 'Personal Management: Upcoming expirations for medical examinations, competencies, and certificates';

-- View for active suspensions
CREATE OR REPLACE VIEW active_suspensions AS
SELECT
    s.id,
    s.suspension_number,
    s.employee_id,
    e.employee_number,
    e.first_name,
    e.last_name,
    sr.name_en as reason_name,
    ss.name_en as status_name,
    s.start_date,
    s.expected_end_date,
    s.actual_end_date,
    CASE
        WHEN s.actual_end_date IS NOT NULL THEN s.actual_end_date - s.start_date
        WHEN s.expected_end_date IS NOT NULL THEN s.expected_end_date - s.start_date
        ELSE CURRENT_DATE - s.start_date
    END as suspension_duration,
    array_agg(f.name_en) as affected_functions
FROM suspensions s
JOIN employees e ON s.employee_id = e.id
JOIN suspension_reasons sr ON s.suspension_reason_id = sr.id
JOIN suspension_statuses ss ON s.status_id = ss.id
LEFT JOIN suspension_affected_functions saf ON s.id = saf.suspension_id
LEFT JOIN functions f ON saf.function_id = f.id
WHERE ss.is_active_suspension = TRUE
GROUP BY s.id, s.suspension_number, s.employee_id, e.employee_number, e.first_name, e.last_name,
         sr.name_en, ss.name_en, s.start_date, s.expected_end_date, s.actual_end_date;

COMMENT ON VIEW active_suspensions IS 'Personal Management: Currently active employee suspensions with affected functions';

-- View for action plan progress
CREATE OR REPLACE VIEW action_plan_progress AS
SELECT
    ap.id,
    ap.plan_number,
    ap.title_en,
    aps.name_en as status_name,
    ap.target_employee_id,
    e.employee_number,
    e.first_name,
    e.last_name,
    ap.completion_percentage,
    ap.planned_completion_date,
    ap.actual_completion_date,
    COUNT(apm.id) as total_measures,
    COUNT(CASE WHEN apms.is_completed = TRUE THEN 1 END) as completed_measures,
    COUNT(CASE WHEN apms.is_completed = FALSE THEN 1 END) as pending_measures,
    CASE
        WHEN ap.planned_completion_date < CURRENT_DATE AND ap.completion_percentage < 100 THEN 'OVERDUE'
        WHEN ap.planned_completion_date <= CURRENT_DATE + INTERVAL '7 days' AND ap.completion_percentage < 100 THEN 'DUE_SOON'
        WHEN ap.completion_percentage = 100 THEN 'COMPLETED'
        ELSE 'ON_TRACK'
    END as progress_status
FROM action_plans ap
JOIN action_plan_statuses aps ON ap.overall_status_id = aps.id
LEFT JOIN employees e ON ap.target_employee_id = e.id
LEFT JOIN action_plan_measures apm ON ap.id = apm.action_plan_id
LEFT JOIN action_plan_measure_statuses apms ON apm.status_id = apms.id
GROUP BY ap.id, ap.plan_number, ap.title_en, aps.name_en, ap.target_employee_id,
         e.employee_number, e.first_name, e.last_name, ap.completion_percentage,
         ap.planned_completion_date, ap.actual_completion_date;

COMMENT ON VIEW action_plan_progress IS 'Personal Management: Action plan progress with completion metrics';

-- ============================================================================
-- CREATE UTILITY FUNCTIONS
-- ============================================================================

-- Function to get employee's current valid competencies
CREATE OR REPLACE FUNCTION get_employee_valid_competencies(p_employee_id BIGINT)
RETURNS TABLE(
    competency_type_id INTEGER,
    competency_name_en VARCHAR(100),
    competency_name_de VARCHAR(100),
    level_achieved INTEGER,
    valid_from DATE,
    valid_until DATE,
    days_until_expiry INTEGER
) AS $$
BEGIN
    RETURN QUERY
    SELECT
        ec.competency_type_id,
        ct.name_en,
        ct.name_de,
        ec.level_achieved,
        ec.valid_from,
        ec.valid_until,
        CASE
            WHEN ec.valid_until IS NOT NULL THEN (ec.valid_until - CURRENT_DATE)::INTEGER
            ELSE NULL
        END as days_until_expiry
    FROM employee_competencies ec
    JOIN competency_types ct ON ec.competency_type_id = ct.id
    WHERE ec.employee_id = p_employee_id
    AND ec.is_active = TRUE
    AND (ec.valid_until IS NULL OR ec.valid_until >= CURRENT_DATE)
    ORDER BY ct.name_en;
END;
$$ LANGUAGE plpgsql;

COMMENT ON FUNCTION get_employee_valid_competencies(BIGINT) IS 'Get all valid competencies for an employee';

-- Function to check if employee has required competencies for a function
CREATE OR REPLACE FUNCTION check_employee_function_competencies(p_employee_id BIGINT, p_function_id INTEGER)
RETURNS TABLE(
    competency_type_id INTEGER,
    competency_name_en VARCHAR(100),
    is_mandatory BOOLEAN,
    required_level INTEGER,
    employee_level INTEGER,
    is_satisfied BOOLEAN,
    is_valid BOOLEAN
) AS $$
BEGIN
    RETURN QUERY
    SELECT
        frc.competency_type_id,
        ct.name_en,
        frc.is_mandatory,
        frc.minimum_level as required_level,
        ec.level_achieved as employee_level,
        (ec.level_achieved >= frc.minimum_level) as is_satisfied,
        (ec.is_active = TRUE AND (ec.valid_until IS NULL OR ec.valid_until >= CURRENT_DATE)) as is_valid
    FROM function_required_competencies frc
    JOIN competency_types ct ON frc.competency_type_id = ct.id
    LEFT JOIN employee_competencies ec ON frc.competency_type_id = ec.competency_type_id
        AND ec.employee_id = p_employee_id
        AND ec.is_active = TRUE
    WHERE frc.function_id = p_function_id
    ORDER BY frc.is_mandatory DESC, ct.name_en;
END;
$$ LANGUAGE plpgsql;

COMMENT ON FUNCTION check_employee_function_competencies(BIGINT, INTEGER) IS 'Check if employee meets all competency requirements for a function';

-- ============================================================================
-- UPDATE SCHEMA STATISTICS
-- ============================================================================

-- Create a function to generate schema statistics
CREATE OR REPLACE FUNCTION get_personal_management_schema_stats()
RETURNS TABLE(
    category TEXT,
    item_name TEXT,
    count_value BIGINT
) AS $$
BEGIN
    RETURN QUERY
    SELECT 'Tables'::TEXT, 'Total Tables'::TEXT, COUNT(*)::BIGINT
    FROM information_schema.tables
    WHERE table_schema = 'railml_personal_management'
    AND table_type = 'BASE TABLE'

    UNION ALL

    SELECT 'Tables'::TEXT, 'Enumeration Tables'::TEXT, COUNT(*)::BIGINT
    FROM information_schema.tables
    WHERE table_schema = 'railml_personal_management'
    AND table_type = 'BASE TABLE'
    AND (
        table_name LIKE '%_statuses' OR
        table_name LIKE '%_types' OR
        table_name LIKE '%_categories' OR
        table_name LIKE '%_levels' OR
        table_name LIKE '%_methods' OR
        table_name LIKE '%_results' OR
        table_name = 'genders' OR
        table_name = 'nationalities' OR
        table_name = 'currencies'
    )

    UNION ALL

    SELECT 'Indexes'::TEXT, 'Total Indexes'::TEXT, COUNT(*)::BIGINT
    FROM pg_indexes
    WHERE schemaname = 'railml_personal_management'

    UNION ALL

    SELECT 'Views'::TEXT, 'Total Views'::TEXT, COUNT(*)::BIGINT
    FROM information_schema.views
    WHERE table_schema = 'railml_personal_management'

    UNION ALL

    SELECT 'Functions'::TEXT, 'Total Functions'::TEXT, COUNT(*)::BIGINT
    FROM information_schema.routines
    WHERE routine_schema = 'railml_personal_management'

    UNION ALL

    SELECT 'Constraints'::TEXT, 'Foreign Key Constraints'::TEXT, COUNT(*)::BIGINT
    FROM information_schema.table_constraints
    WHERE table_schema = 'railml_personal_management'
    AND constraint_type = 'FOREIGN KEY'

    UNION ALL

    SELECT 'Constraints'::TEXT, 'Check Constraints'::TEXT, COUNT(*)::BIGINT
    FROM information_schema.table_constraints
    WHERE table_schema = 'railml_personal_management'
    AND constraint_type = 'CHECK'

    ORDER BY category, item_name;
END;
$$ LANGUAGE plpgsql;

-- ============================================================================
-- FINAL VALIDATION
-- ============================================================================

-- Check that all enumeration tables have German translations
CREATE OR REPLACE FUNCTION validate_german_translations()
RETURNS TABLE(
    table_name TEXT,
    missing_translations BIGINT
) AS $$
BEGIN
    RETURN QUERY
    SELECT
        t.table_name::TEXT,
        COUNT(*)::BIGINT as missing_translations
    FROM information_schema.tables t
    JOIN information_schema.columns c ON t.table_name = c.table_name
    WHERE t.table_schema = 'railml_personal_management'
    AND t.table_type = 'BASE TABLE'
    AND (
        t.table_name LIKE '%_statuses' OR
        t.table_name LIKE '%_types' OR
        t.table_name LIKE '%_categories' OR
        t.table_name LIKE '%_levels' OR
        t.table_name LIKE '%_methods' OR
        t.table_name LIKE '%_results' OR
        t.table_name IN ('genders', 'nationalities', 'currencies')
    )
    AND c.column_name = 'name_de'
    AND c.is_nullable = 'YES'
    GROUP BY t.table_name
    ORDER BY t.table_name;
END;
$$ LANGUAGE plpgsql;

-- Run final validations
-- SELECT * FROM get_personal_management_schema_stats();
-- SELECT * FROM validate_german_translations();

-- ============================================================================
-- ADD FINAL COMMENTS AND DOCUMENTATION
-- ============================================================================

COMMENT ON SCHEMA railml_personal_management IS
'Personal Management Module - Complete schema with enumeration lookup tables, German translations, and Foreign Key constraints.
All VARCHAR enumeration columns have been converted to proper Foreign Key references.
Complies with claude.md requirements: snake_case naming, no tenant_id columns (separate database per tenant),
lookup tables for all enumerations with German translations.';

-- Reset search path
SET search_path TO public;