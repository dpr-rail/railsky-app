-- Personal Management Module - Fix Enumeration Lookup Tables
-- This migration fixes all VARCHAR enumeration columns to use proper Foreign Key references
-- Converts VARCHAR "type" columns to proper enumeration lookup tables with German translations
-- Table comments indicate this is for Personal Management module

SET client_min_messages = WARNING;
SET search_path TO railml_personal_management, public;

-- ============================================================================
-- CREATE MISSING ENUMERATION LOOKUP TABLES
-- ============================================================================

-- Examination schedule statuses
CREATE TABLE examination_schedule_statuses (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(50) NOT NULL,
    name_de VARCHAR(50),
    description_en TEXT,
    description_de TEXT,
    is_completed BOOLEAN DEFAULT FALSE,
    is_cancelled BOOLEAN DEFAULT FALSE,
    color_code VARCHAR(7), -- Hex color code
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE examination_schedule_statuses IS 'Personal Management: Status enumeration for examination schedules';

-- Test result types (for alcohol/drug tests)
CREATE TABLE test_result_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(50) NOT NULL,
    name_de VARCHAR(50),
    description_en TEXT,
    description_de TEXT,
    is_positive BOOLEAN DEFAULT FALSE,
    is_negative BOOLEAN DEFAULT FALSE,
    color_code VARCHAR(7), -- Hex color code
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE test_result_types IS 'Personal Management: Test result types for alcohol and drug tests';

-- Investigation statuses
CREATE TABLE investigation_statuses (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(50) NOT NULL,
    name_de VARCHAR(50),
    description_en TEXT,
    description_de TEXT,
    is_completed BOOLEAN DEFAULT FALSE,
    is_active_status BOOLEAN DEFAULT TRUE, -- Whether investigation is still active
    color_code VARCHAR(7), -- Hex color code
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE investigation_statuses IS 'Personal Management: Status enumeration for incident investigations';

-- Incident statuses
CREATE TABLE incident_statuses (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(50) NOT NULL,
    name_de VARCHAR(50),
    description_en TEXT,
    description_de TEXT,
    is_open BOOLEAN DEFAULT TRUE,
    is_closed BOOLEAN DEFAULT FALSE,
    allows_updates BOOLEAN DEFAULT TRUE,
    color_code VARCHAR(7), -- Hex color code
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE incident_statuses IS 'Personal Management: Status enumeration for incidents';

-- Suspension statuses
CREATE TABLE suspension_statuses (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(50) NOT NULL,
    name_de VARCHAR(50),
    description_en TEXT,
    description_de TEXT,
    is_active_suspension BOOLEAN DEFAULT TRUE,
    is_lifted BOOLEAN DEFAULT FALSE,
    color_code VARCHAR(7), -- Hex color code
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE suspension_statuses IS 'Personal Management: Status enumeration for employee suspensions';

-- Notification methods
CREATE TABLE notification_methods (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(50) NOT NULL,
    name_de VARCHAR(50),
    description_en TEXT,
    description_de TEXT,
    requires_delivery_confirmation BOOLEAN DEFAULT FALSE,
    is_electronic BOOLEAN DEFAULT FALSE,
    is_physical BOOLEAN DEFAULT FALSE,
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE notification_methods IS 'Personal Management: Notification methods for employee communications';

-- Appeal statuses
CREATE TABLE appeal_statuses (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(50) NOT NULL,
    name_de VARCHAR(50),
    description_en TEXT,
    description_de TEXT,
    is_pending BOOLEAN DEFAULT FALSE,
    is_completed BOOLEAN DEFAULT FALSE,
    is_approved BOOLEAN DEFAULT FALSE,
    color_code VARCHAR(7), -- Hex color code
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE appeal_statuses IS 'Personal Management: Status enumeration for suspension appeals';

-- Action plan statuses
CREATE TABLE action_plan_statuses (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(50) NOT NULL,
    name_de VARCHAR(50),
    description_en TEXT,
    description_de TEXT,
    is_draft BOOLEAN DEFAULT FALSE,
    is_approved BOOLEAN DEFAULT FALSE,
    is_in_progress BOOLEAN DEFAULT FALSE,
    is_completed BOOLEAN DEFAULT FALSE,
    allows_editing BOOLEAN DEFAULT TRUE,
    color_code VARCHAR(7), -- Hex color code
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE action_plan_statuses IS 'Personal Management: Status enumeration for action plans';

-- Risk levels
CREATE TABLE risk_levels (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(50) NOT NULL,
    name_de VARCHAR(50),
    description_en TEXT,
    description_de TEXT,
    severity_weight INTEGER DEFAULT 0, -- For sorting/prioritization
    color_code VARCHAR(7), -- Hex color code
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE risk_levels IS 'Personal Management: Risk level enumeration for action plans and assessments';

-- Monitoring cycle types
CREATE TABLE monitoring_cycle_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    is_experience_based BOOLEAN DEFAULT FALSE,
    is_scheduled BOOLEAN DEFAULT FALSE,
    is_ad_hoc BOOLEAN DEFAULT FALSE,
    default_cycle_months INTEGER,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE monitoring_cycle_types IS 'Personal Management: Types of monitoring cycles';

-- Monitoring cycle statuses
CREATE TABLE monitoring_cycle_statuses (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(50) NOT NULL,
    name_de VARCHAR(50),
    description_en TEXT,
    description_de TEXT,
    is_active_status BOOLEAN DEFAULT TRUE,
    is_completed BOOLEAN DEFAULT FALSE,
    color_code VARCHAR(7), -- Hex color code
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE monitoring_cycle_statuses IS 'Personal Management: Status enumeration for monitoring cycles';

-- Time window types for monitoring events
CREATE TABLE time_window_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    uses_absolute_dates BOOLEAN DEFAULT FALSE,
    uses_relative_timing BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE time_window_types IS 'Personal Management: Time window calculation types for monitoring events';

-- Monitoring event instance statuses
CREATE TABLE monitoring_event_instance_statuses (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(50) NOT NULL,
    name_de VARCHAR(50),
    description_en TEXT,
    description_de TEXT,
    is_scheduled BOOLEAN DEFAULT FALSE,
    is_in_progress BOOLEAN DEFAULT FALSE,
    is_completed BOOLEAN DEFAULT FALSE,
    is_cancelled BOOLEAN DEFAULT FALSE,
    is_overdue BOOLEAN DEFAULT FALSE,
    color_code VARCHAR(7), -- Hex color code
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE monitoring_event_instance_statuses IS 'Personal Management: Status enumeration for monitoring event instances';

-- Pass/fail statuses for monitoring assessments
CREATE TABLE assessment_pass_statuses (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(50) NOT NULL,
    name_de VARCHAR(50),
    description_en TEXT,
    description_de TEXT,
    is_passed BOOLEAN DEFAULT FALSE,
    is_failed BOOLEAN DEFAULT FALSE,
    is_warning BOOLEAN DEFAULT FALSE,
    is_pending BOOLEAN DEFAULT FALSE,
    color_code VARCHAR(7), -- Hex color code
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE assessment_pass_statuses IS 'Personal Management: Pass/fail status enumeration for monitoring assessments';

-- ============================================================================
-- POPULATE ENUMERATION DATA WITH GERMAN TRANSLATIONS
-- ============================================================================

-- Examination schedule statuses
INSERT INTO examination_schedule_statuses (code, name_en, name_de, description_en, description_de, is_completed, is_cancelled, color_code, sort_order) VALUES
('SCHEDULED', 'Scheduled', 'Geplant', 'Examination is scheduled', 'Untersuchung ist geplant', FALSE, FALSE, '#007bff', 1),
('COMPLETED', 'Completed', 'Abgeschlossen', 'Examination has been completed', 'Untersuchung wurde abgeschlossen', TRUE, FALSE, '#28a745', 2),
('CANCELLED', 'Cancelled', 'Storniert', 'Examination was cancelled', 'Untersuchung wurde storniert', FALSE, TRUE, '#6c757d', 3),
('OVERDUE', 'Overdue', 'Überfällig', 'Examination is overdue', 'Untersuchung ist überfällig', FALSE, FALSE, '#dc3545', 4),
('RESCHEDULED', 'Rescheduled', 'Verschoben', 'Examination has been rescheduled', 'Untersuchung wurde verschoben', FALSE, FALSE, '#ffc107', 5);

-- Test result types
INSERT INTO test_result_types (code, name_en, name_de, description_en, description_de, is_positive, is_negative, color_code) VALUES
('NEGATIVE', 'Negative', 'Negativ', 'Test result is negative', 'Testergebnis ist negativ', FALSE, TRUE, '#28a745'),
('POSITIVE', 'Positive', 'Positiv', 'Test result is positive', 'Testergebnis ist positiv', TRUE, FALSE, '#dc3545'),
('INCONCLUSIVE', 'Inconclusive', 'Nicht eindeutig', 'Test result is inconclusive', 'Testergebnis ist nicht eindeutig', FALSE, FALSE, '#ffc107'),
('NOT_CONDUCTED', 'Not Conducted', 'Nicht durchgeführt', 'Test was not conducted', 'Test wurde nicht durchgeführt', FALSE, FALSE, '#6c757d'),
('REFUSED', 'Refused', 'Verweigert', 'Test was refused by employee', 'Test wurde vom Mitarbeiter verweigert', FALSE, FALSE, '#fd7e14');

-- Investigation statuses
INSERT INTO investigation_statuses (code, name_en, name_de, description_en, description_de, is_completed, is_active_status, color_code, sort_order) VALUES
('PENDING', 'Pending', 'Ausstehend', 'Investigation is pending', 'Untersuchung ist ausstehend', FALSE, FALSE, '#6c757d', 1),
('IN_PROGRESS', 'In Progress', 'In Bearbeitung', 'Investigation is in progress', 'Untersuchung läuft', FALSE, TRUE, '#007bff', 2),
('COMPLETED', 'Completed', 'Abgeschlossen', 'Investigation is completed', 'Untersuchung abgeschlossen', TRUE, FALSE, '#28a745', 3),
('CLOSED', 'Closed', 'Geschlossen', 'Investigation is closed', 'Untersuchung geschlossen', TRUE, FALSE, '#17a2b8', 4),
('SUSPENDED', 'Suspended', 'Ausgesetzt', 'Investigation is suspended', 'Untersuchung ausgesetzt', FALSE, FALSE, '#ffc107', 5);

-- Incident statuses
INSERT INTO incident_statuses (code, name_en, name_de, description_en, description_de, is_open, is_closed, allows_updates, color_code, sort_order) VALUES
('OPEN', 'Open', 'Offen', 'Incident is open', 'Ereignis ist offen', TRUE, FALSE, TRUE, '#dc3545', 1),
('UNDER_INVESTIGATION', 'Under Investigation', 'In Untersuchung', 'Incident is under investigation', 'Ereignis wird untersucht', TRUE, FALSE, TRUE, '#007bff', 2),
('RESOLVED', 'Resolved', 'Gelöst', 'Incident is resolved', 'Ereignis ist gelöst', FALSE, FALSE, TRUE, '#ffc107', 3),
('CLOSED', 'Closed', 'Geschlossen', 'Incident is closed', 'Ereignis ist geschlossen', FALSE, TRUE, FALSE, '#28a745', 4);

-- Suspension statuses
INSERT INTO suspension_statuses (code, name_en, name_de, description_en, description_de, is_active_suspension, is_lifted, color_code, sort_order) VALUES
('ACTIVE', 'Active', 'Aktiv', 'Suspension is active', 'Sperre ist aktiv', TRUE, FALSE, '#dc3545', 1),
('LIFTED', 'Lifted', 'Aufgehoben', 'Suspension has been lifted', 'Sperre wurde aufgehoben', FALSE, TRUE, '#28a745', 2),
('EXPIRED', 'Expired', 'Abgelaufen', 'Suspension has expired', 'Sperre ist abgelaufen', FALSE, TRUE, '#6c757d', 3),
('CANCELLED', 'Cancelled', 'Storniert', 'Suspension was cancelled', 'Sperre wurde storniert', FALSE, TRUE, '#17a2b8', 4),
('UNDER_REVIEW', 'Under Review', 'In Prüfung', 'Suspension is under review', 'Sperre wird geprüft', TRUE, FALSE, '#ffc107', 5);

-- Notification methods
INSERT INTO notification_methods (code, name_en, name_de, description_en, description_de, requires_delivery_confirmation, is_electronic, is_physical, sort_order) VALUES
('EMAIL', 'Email', 'E-Mail', 'Electronic mail notification', 'E-Mail-Benachrichtigung', FALSE, TRUE, FALSE, 1),
('POST', 'Postal Mail', 'Briefpost', 'Physical postal mail', 'Physische Briefpost', TRUE, FALSE, TRUE, 2),
('PERSONAL', 'Personal Delivery', 'Persönliche Übergabe', 'Personal hand delivery', 'Persönliche Übergabe', TRUE, FALSE, TRUE, 3),
('REGISTERED_POST', 'Registered Post', 'Einschreiben', 'Registered postal mail', 'Eingeschriebene Post', TRUE, FALSE, TRUE, 4),
('SYSTEM', 'System Notification', 'Systembenachrichtigung', 'In-system notification', 'System-interne Benachrichtigung', FALSE, TRUE, FALSE, 5);

-- Appeal statuses
INSERT INTO appeal_statuses (code, name_en, name_de, description_en, description_de, is_pending, is_completed, is_approved, color_code, sort_order) VALUES
('PENDING', 'Pending', 'Ausstehend', 'Appeal is pending review', 'Beschwerde ist in der Prüfung', TRUE, FALSE, FALSE, '#ffc107', 1),
('APPROVED', 'Approved', 'Genehmigt', 'Appeal has been approved', 'Beschwerde wurde genehmigt', FALSE, TRUE, TRUE, '#28a745', 2),
('REJECTED', 'Rejected', 'Abgelehnt', 'Appeal has been rejected', 'Beschwerde wurde abgelehnt', FALSE, TRUE, FALSE, '#dc3545', 3),
('WITHDRAWN', 'Withdrawn', 'Zurückgezogen', 'Appeal was withdrawn', 'Beschwerde wurde zurückgezogen', FALSE, TRUE, FALSE, '#6c757d', 4);

-- Action plan statuses
INSERT INTO action_plan_statuses (code, name_en, name_de, description_en, description_de, is_draft, is_approved, is_in_progress, is_completed, allows_editing, color_code, sort_order) VALUES
('DRAFT', 'Draft', 'Entwurf', 'Action plan is in draft', 'Aktionsplan ist im Entwurf', TRUE, FALSE, FALSE, FALSE, TRUE, '#6c757d', 1),
('APPROVED', 'Approved', 'Genehmigt', 'Action plan is approved', 'Aktionsplan ist genehmigt', FALSE, TRUE, FALSE, FALSE, TRUE, '#17a2b8', 2),
('IN_PROGRESS', 'In Progress', 'In Bearbeitung', 'Action plan is in progress', 'Aktionsplan in Bearbeitung', FALSE, TRUE, TRUE, FALSE, TRUE, '#007bff', 3),
('COMPLETED', 'Completed', 'Abgeschlossen', 'Action plan is completed', 'Aktionsplan ist abgeschlossen', FALSE, TRUE, FALSE, TRUE, FALSE, '#28a745', 4),
('CANCELLED', 'Cancelled', 'Storniert', 'Action plan was cancelled', 'Aktionsplan wurde storniert', FALSE, FALSE, FALSE, FALSE, FALSE, '#dc3545', 5),
('SUSPENDED', 'Suspended', 'Ausgesetzt', 'Action plan is suspended', 'Aktionsplan ist ausgesetzt', FALSE, TRUE, FALSE, FALSE, TRUE, '#ffc107', 6);

-- Risk levels
INSERT INTO risk_levels (code, name_en, name_de, description_en, description_de, severity_weight, color_code, sort_order) VALUES
('LOW', 'Low', 'Niedrig', 'Low risk level', 'Niedriges Risiko', 1, '#28a745', 1),
('MEDIUM', 'Medium', 'Mittel', 'Medium risk level', 'Mittleres Risiko', 2, '#ffc107', 2),
('HIGH', 'High', 'Hoch', 'High risk level', 'Hohes Risiko', 3, '#fd7e14', 3),
('CRITICAL', 'Critical', 'Kritisch', 'Critical risk level', 'Kritisches Risiko', 4, '#dc3545', 4);

-- Monitoring cycle types
INSERT INTO monitoring_cycle_types (code, name_en, name_de, description_en, description_de, is_experience_based, is_scheduled, is_ad_hoc, default_cycle_months) VALUES
('EXPERIENCE_BASED', 'Experience Based', 'Erfahrungsbasiert', 'Monitoring based on employee experience level', 'Überwachung basierend auf Mitarbeitererfahrung', TRUE, FALSE, FALSE, NULL),
('INCIDENT_BASED', 'Incident Based', 'Ereignisbasiert', 'Monitoring triggered by incidents', 'Überwachung ausgelöst durch Ereignisse', FALSE, FALSE, TRUE, NULL),
('REGULAR', 'Regular', 'Regulär', 'Regular scheduled monitoring', 'Reguläre geplante Überwachung', FALSE, TRUE, FALSE, 12),
('AD_HOC', 'Ad Hoc', 'Ad Hoc', 'Ad hoc monitoring as needed', 'Ad-hoc-Überwachung bei Bedarf', FALSE, FALSE, TRUE, NULL),
('PERFORMANCE_BASED', 'Performance Based', 'Leistungsbasiert', 'Monitoring based on performance indicators', 'Überwachung basierend auf Leistungsindikatoren', FALSE, TRUE, FALSE, 6);

-- Monitoring cycle statuses
INSERT INTO monitoring_cycle_statuses (code, name_en, name_de, description_en, description_de, is_active_status, is_completed, color_code, sort_order) VALUES
('ACTIVE', 'Active', 'Aktiv', 'Monitoring cycle is active', 'Überwachungszyklus ist aktiv', TRUE, FALSE, '#28a745', 1),
('SUSPENDED', 'Suspended', 'Ausgesetzt', 'Monitoring cycle is suspended', 'Überwachungszyklus ist ausgesetzt', FALSE, FALSE, '#ffc107', 2),
('COMPLETED', 'Completed', 'Abgeschlossen', 'Monitoring cycle is completed', 'Überwachungszyklus ist abgeschlossen', FALSE, TRUE, '#17a2b8', 3),
('CANCELLED', 'Cancelled', 'Storniert', 'Monitoring cycle was cancelled', 'Überwachungszyklus wurde storniert', FALSE, FALSE, '#6c757d', 4);

-- Time window types
INSERT INTO time_window_types (code, name_en, name_de, description_en, description_de, uses_absolute_dates, uses_relative_timing) VALUES
('ABSOLUTE', 'Absolute', 'Absolut', 'Uses absolute start and end dates', 'Verwendet absolute Start- und Enddaten', TRUE, FALSE),
('RELATIVE_TO_CYCLE_START', 'Relative to Cycle Start', 'Relativ zum Zyklusstart', 'Relative to monitoring cycle start date', 'Relativ zum Startdatum des Überwachungszyklus', FALSE, TRUE),
('RELATIVE_TO_PREVIOUS_EVENT', 'Relative to Previous Event', 'Relativ zum vorherigen Event', 'Relative to completion of previous event', 'Relativ zum Abschluss des vorherigen Events', FALSE, TRUE),
('FLEXIBLE', 'Flexible', 'Flexibel', 'Flexible timing within constraints', 'Flexible Zeitplanung innerhalb von Grenzen', FALSE, TRUE);

-- Monitoring event instance statuses
INSERT INTO monitoring_event_instance_statuses (code, name_en, name_de, description_en, description_de, is_scheduled, is_in_progress, is_completed, is_cancelled, is_overdue, color_code, sort_order) VALUES
('SCHEDULED', 'Scheduled', 'Geplant', 'Event is scheduled', 'Event ist geplant', TRUE, FALSE, FALSE, FALSE, FALSE, '#007bff', 1),
('IN_PROGRESS', 'In Progress', 'In Bearbeitung', 'Event is in progress', 'Event in Bearbeitung', FALSE, TRUE, FALSE, FALSE, FALSE, '#17a2b8', 2),
('COMPLETED', 'Completed', 'Abgeschlossen', 'Event is completed', 'Event ist abgeschlossen', FALSE, FALSE, TRUE, FALSE, FALSE, '#28a745', 3),
('CANCELLED', 'Cancelled', 'Storniert', 'Event was cancelled', 'Event wurde storniert', FALSE, FALSE, FALSE, TRUE, FALSE, '#6c757d', 4),
('OVERDUE', 'Overdue', 'Überfällig', 'Event is overdue', 'Event ist überfällig', TRUE, FALSE, FALSE, FALSE, TRUE, '#dc3545', 5),
('RESCHEDULED', 'Rescheduled', 'Verschoben', 'Event has been rescheduled', 'Event wurde verschoben', TRUE, FALSE, FALSE, FALSE, FALSE, '#ffc107', 6);

-- Assessment pass statuses
INSERT INTO assessment_pass_statuses (code, name_en, name_de, description_en, description_de, is_passed, is_failed, is_warning, is_pending, color_code, sort_order) VALUES
('PASSED', 'Passed', 'Bestanden', 'Assessment was passed', 'Bewertung wurde bestanden', TRUE, FALSE, FALSE, FALSE, '#28a745', 1),
('FAILED', 'Failed', 'Nicht bestanden', 'Assessment was failed', 'Bewertung wurde nicht bestanden', FALSE, TRUE, FALSE, FALSE, '#dc3545', 2),
('WARNING', 'Warning', 'Warnung', 'Assessment shows warning level', 'Bewertung zeigt Warnstufe', FALSE, FALSE, TRUE, FALSE, '#ffc107', 3),
('PENDING', 'Pending', 'Ausstehend', 'Assessment is pending', 'Bewertung ist ausstehend', FALSE, FALSE, FALSE, TRUE, '#6c757d', 4),
('NOT_ASSESSED', 'Not Assessed', 'Nicht bewertet', 'Not yet assessed', 'Noch nicht bewertet', FALSE, FALSE, FALSE, TRUE, '#17a2b8', 5);

-- ============================================================================
-- ADD FOREIGN KEY COLUMNS TO EXISTING TABLES
-- ============================================================================

-- Add new foreign key columns for examination schedules
ALTER TABLE examination_schedules
ADD COLUMN status_id INTEGER REFERENCES examination_schedule_statuses(id);

-- Add new foreign key columns for incident employee involvements
ALTER TABLE incident_employee_involvements
ADD COLUMN alcohol_test_result_id INTEGER REFERENCES test_result_types(id),
ADD COLUMN drug_test_result_id INTEGER REFERENCES test_result_types(id);

-- Add new foreign key columns for incidents
ALTER TABLE incidents
ADD COLUMN investigation_status_id INTEGER REFERENCES investigation_statuses(id),
ADD COLUMN status_id INTEGER REFERENCES incident_statuses(id);

-- Add new foreign key columns for suspensions
ALTER TABLE suspensions
ADD COLUMN status_id INTEGER REFERENCES suspension_statuses(id),
ADD COLUMN employee_notification_method_id INTEGER REFERENCES notification_methods(id),
ADD COLUMN appeal_status_id INTEGER REFERENCES appeal_statuses(id);

-- Add new foreign key columns for action plans
ALTER TABLE action_plans
ADD COLUMN overall_status_id INTEGER REFERENCES action_plan_statuses(id),
ADD COLUMN risk_level_id INTEGER REFERENCES risk_levels(id);

-- Add new foreign key columns for monitoring cycles
ALTER TABLE monitoring_cycles
ADD COLUMN cycle_type_id INTEGER REFERENCES monitoring_cycle_types(id),
ADD COLUMN status_id INTEGER REFERENCES monitoring_cycle_statuses(id);

-- Add new foreign key columns for monitoring events
ALTER TABLE monitoring_events
ADD COLUMN time_window_type_id INTEGER REFERENCES time_window_types(id);

-- Add new foreign key columns for monitoring event instances
ALTER TABLE monitoring_event_instances
ADD COLUMN status_id INTEGER REFERENCES monitoring_event_instance_statuses(id),
ADD COLUMN pass_status_id INTEGER REFERENCES assessment_pass_statuses(id);

-- ============================================================================
-- MIGRATE EXISTING DATA FROM VARCHAR TO FOREIGN KEYS
-- ============================================================================

-- Update examination schedules
UPDATE examination_schedules SET status_id = (
    SELECT id FROM examination_schedule_statuses WHERE code = UPPER(examination_schedules.status)
) WHERE status IS NOT NULL;

-- Update incident employee involvements - alcohol test results
UPDATE incident_employee_involvements SET alcohol_test_result_id = (
    SELECT id FROM test_result_types WHERE code = UPPER(incident_employee_involvements.alcohol_test_result)
) WHERE alcohol_test_result IS NOT NULL;

-- Update incident employee involvements - drug test results
UPDATE incident_employee_involvements SET drug_test_result_id = (
    SELECT id FROM test_result_types WHERE code = UPPER(incident_employee_involvements.drug_test_result)
) WHERE drug_test_result IS NOT NULL;

-- Update incidents - investigation status
UPDATE incidents SET investigation_status_id = (
    SELECT id FROM investigation_statuses WHERE code = UPPER(incidents.investigation_status)
) WHERE investigation_status IS NOT NULL;

-- Update incidents - status
UPDATE incidents SET status_id = (
    SELECT id FROM incident_statuses WHERE code = UPPER(incidents.status)
) WHERE status IS NOT NULL;

-- Update suspensions - status
UPDATE suspensions SET status_id = (
    SELECT id FROM suspension_statuses WHERE code = UPPER(suspensions.status)
) WHERE status IS NOT NULL;

-- Update suspensions - notification method
UPDATE suspensions SET employee_notification_method_id = (
    SELECT id FROM notification_methods WHERE code = UPPER(suspensions.employee_notification_method)
) WHERE employee_notification_method IS NOT NULL;

-- Update suspensions - appeal status
UPDATE suspensions SET appeal_status_id = (
    SELECT id FROM appeal_statuses WHERE code = UPPER(suspensions.appeal_status)
) WHERE appeal_status IS NOT NULL;

-- Update action plans - overall status
UPDATE action_plans SET overall_status_id = (
    SELECT id FROM action_plan_statuses WHERE code = UPPER(action_plans.overall_status)
) WHERE overall_status IS NOT NULL;

-- Update action plans - risk level
UPDATE action_plans SET risk_level_id = (
    SELECT id FROM risk_levels WHERE code = UPPER(action_plans.risk_level)
) WHERE risk_level IS NOT NULL;

-- Update monitoring cycles - cycle type
UPDATE monitoring_cycles SET cycle_type_id = (
    SELECT id FROM monitoring_cycle_types WHERE code = UPPER(monitoring_cycles.cycle_type)
) WHERE cycle_type IS NOT NULL;

-- Update monitoring cycles - status
UPDATE monitoring_cycles SET status_id = (
    SELECT id FROM monitoring_cycle_statuses WHERE code = UPPER(monitoring_cycles.status)
) WHERE status IS NOT NULL;

-- Update monitoring events - time window type
UPDATE monitoring_events SET time_window_type_id = (
    SELECT id FROM time_window_types WHERE code = UPPER(monitoring_events.time_window_type)
) WHERE time_window_type IS NOT NULL;

-- Update monitoring event instances - status
UPDATE monitoring_event_instances SET status_id = (
    SELECT id FROM monitoring_event_instance_statuses WHERE code = UPPER(monitoring_event_instances.status)
) WHERE status IS NOT NULL;

-- Update monitoring event instances - pass status
UPDATE monitoring_event_instances SET pass_status_id = (
    SELECT id FROM assessment_pass_statuses WHERE code = UPPER(monitoring_event_instances.pass_status)
) WHERE pass_status IS NOT NULL;

-- ============================================================================
-- DROP OLD VARCHAR COLUMNS AND RENAME FOREIGN KEY COLUMNS
-- ============================================================================

-- Examination schedules
ALTER TABLE examination_schedules DROP COLUMN IF EXISTS status;
ALTER TABLE examination_schedules RENAME COLUMN status_id TO status_id;

-- Incident employee involvements
ALTER TABLE incident_employee_involvements DROP COLUMN IF EXISTS alcohol_test_result;
ALTER TABLE incident_employee_involvements DROP COLUMN IF EXISTS drug_test_result;

-- Incidents
ALTER TABLE incidents DROP COLUMN IF EXISTS investigation_status;
ALTER TABLE incidents DROP COLUMN IF EXISTS status;

-- Suspensions
ALTER TABLE suspensions DROP COLUMN IF EXISTS status;
ALTER TABLE suspensions DROP COLUMN IF EXISTS employee_notification_method;
ALTER TABLE suspensions DROP COLUMN IF EXISTS appeal_status;

-- Action plans
ALTER TABLE action_plans DROP COLUMN IF EXISTS overall_status;
ALTER TABLE action_plans DROP COLUMN IF EXISTS risk_level;

-- Monitoring cycles
ALTER TABLE monitoring_cycles DROP COLUMN IF EXISTS cycle_type;
ALTER TABLE monitoring_cycles DROP COLUMN IF EXISTS status;

-- Monitoring events
ALTER TABLE monitoring_events DROP COLUMN IF EXISTS time_window_type;

-- Monitoring event instances
ALTER TABLE monitoring_event_instances DROP COLUMN IF EXISTS status;
ALTER TABLE monitoring_event_instances DROP COLUMN IF EXISTS pass_status;

-- ============================================================================
-- ADD NOT NULL CONSTRAINTS TO REQUIRED FOREIGN KEYS
-- ============================================================================

-- Set default values for required foreign keys where NULL
UPDATE examination_schedules SET status_id = (SELECT id FROM examination_schedule_statuses WHERE code = 'SCHEDULED') WHERE status_id IS NULL;
UPDATE incidents SET investigation_status_id = (SELECT id FROM investigation_statuses WHERE code = 'PENDING') WHERE investigation_status_id IS NULL;
UPDATE incidents SET status_id = (SELECT id FROM incident_statuses WHERE code = 'OPEN') WHERE status_id IS NULL;
UPDATE suspensions SET status_id = (SELECT id FROM suspension_statuses WHERE code = 'ACTIVE') WHERE status_id IS NULL;
UPDATE action_plans SET overall_status_id = (SELECT id FROM action_plan_statuses WHERE code = 'DRAFT') WHERE overall_status_id IS NULL;
UPDATE monitoring_cycles SET cycle_type_id = (SELECT id FROM monitoring_cycle_types WHERE code = 'REGULAR') WHERE cycle_type_id IS NULL;
UPDATE monitoring_cycles SET status_id = (SELECT id FROM monitoring_cycle_statuses WHERE code = 'ACTIVE') WHERE status_id IS NULL;
UPDATE monitoring_events SET time_window_type_id = (SELECT id FROM time_window_types WHERE code = 'ABSOLUTE') WHERE time_window_type_id IS NULL;
UPDATE monitoring_event_instances SET status_id = (SELECT id FROM monitoring_event_instance_statuses WHERE code = 'SCHEDULED') WHERE status_id IS NULL;

-- Add NOT NULL constraints to critical foreign keys
ALTER TABLE examination_schedules ALTER COLUMN status_id SET NOT NULL;
ALTER TABLE incidents ALTER COLUMN investigation_status_id SET NOT NULL;
ALTER TABLE incidents ALTER COLUMN status_id SET NOT NULL;
ALTER TABLE suspensions ALTER COLUMN status_id SET NOT NULL;
ALTER TABLE action_plans ALTER COLUMN overall_status_id SET NOT NULL;
ALTER TABLE monitoring_cycles ALTER COLUMN cycle_type_id SET NOT NULL;
ALTER TABLE monitoring_cycles ALTER COLUMN status_id SET NOT NULL;
ALTER TABLE monitoring_events ALTER COLUMN time_window_type_id SET NOT NULL;
ALTER TABLE monitoring_event_instances ALTER COLUMN status_id SET NOT NULL;

-- ============================================================================
-- CREATE INDEXES FOR NEW FOREIGN KEY COLUMNS
-- ============================================================================

-- Examination schedule indexes
CREATE INDEX idx_examination_schedules_status ON examination_schedules(status_id);

-- Incident employee involvement indexes
CREATE INDEX idx_incident_employee_involvements_alcohol_result ON incident_employee_involvements(alcohol_test_result_id);
CREATE INDEX idx_incident_employee_involvements_drug_result ON incident_employee_involvements(drug_test_result_id);

-- Incident indexes
CREATE INDEX idx_incidents_investigation_status ON incidents(investigation_status_id);
CREATE INDEX idx_incidents_status ON incidents(status_id);

-- Suspension indexes
CREATE INDEX idx_suspensions_status ON suspensions(status_id);
CREATE INDEX idx_suspensions_notification_method ON suspensions(employee_notification_method_id);
CREATE INDEX idx_suspensions_appeal_status ON suspensions(appeal_status_id);

-- Action plan indexes
CREATE INDEX idx_action_plans_overall_status ON action_plans(overall_status_id);
CREATE INDEX idx_action_plans_risk_level ON action_plans(risk_level_id);

-- Monitoring cycle indexes
CREATE INDEX idx_monitoring_cycles_cycle_type ON monitoring_cycles(cycle_type_id);
CREATE INDEX idx_monitoring_cycles_status ON monitoring_cycles(status_id);

-- Monitoring event indexes
CREATE INDEX idx_monitoring_events_time_window_type ON monitoring_events(time_window_type_id);

-- Monitoring event instance indexes
CREATE INDEX idx_monitoring_event_instances_status ON monitoring_event_instances(status_id);
CREATE INDEX idx_monitoring_event_instances_pass_status ON monitoring_event_instances(pass_status_id);

-- Enumeration table indexes
CREATE INDEX idx_examination_schedule_statuses_code ON examination_schedule_statuses(code);
CREATE INDEX idx_examination_schedule_statuses_active ON examination_schedule_statuses(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_test_result_types_code ON test_result_types(code);
CREATE INDEX idx_test_result_types_active ON test_result_types(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_investigation_statuses_code ON investigation_statuses(code);
CREATE INDEX idx_investigation_statuses_active ON investigation_statuses(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_incident_statuses_code ON incident_statuses(code);
CREATE INDEX idx_incident_statuses_active ON incident_statuses(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_suspension_statuses_code ON suspension_statuses(code);
CREATE INDEX idx_suspension_statuses_active ON suspension_statuses(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_notification_methods_code ON notification_methods(code);
CREATE INDEX idx_notification_methods_active ON notification_methods(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_appeal_statuses_code ON appeal_statuses(code);
CREATE INDEX idx_appeal_statuses_active ON appeal_statuses(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_action_plan_statuses_code ON action_plan_statuses(code);
CREATE INDEX idx_action_plan_statuses_active ON action_plan_statuses(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_risk_levels_code ON risk_levels(code);
CREATE INDEX idx_risk_levels_active ON risk_levels(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_monitoring_cycle_types_code ON monitoring_cycle_types(code);
CREATE INDEX idx_monitoring_cycle_types_active ON monitoring_cycle_types(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_monitoring_cycle_statuses_code ON monitoring_cycle_statuses(code);
CREATE INDEX idx_monitoring_cycle_statuses_active ON monitoring_cycle_statuses(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_time_window_types_code ON time_window_types(code);
CREATE INDEX idx_time_window_types_active ON time_window_types(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_monitoring_event_instance_statuses_code ON monitoring_event_instance_statuses(code);
CREATE INDEX idx_monitoring_event_instance_statuses_active ON monitoring_event_instance_statuses(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_assessment_pass_statuses_code ON assessment_pass_statuses(code);
CREATE INDEX idx_assessment_pass_statuses_active ON assessment_pass_statuses(is_active) WHERE is_active = TRUE;

-- ============================================================================
-- ADD TRIGGERS FOR UPDATED_AT ON NEW ENUMERATION TABLES
-- ============================================================================

CREATE TRIGGER update_examination_schedule_statuses_updated_at BEFORE UPDATE ON examination_schedule_statuses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_test_result_types_updated_at BEFORE UPDATE ON test_result_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_investigation_statuses_updated_at BEFORE UPDATE ON investigation_statuses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_incident_statuses_updated_at BEFORE UPDATE ON incident_statuses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_suspension_statuses_updated_at BEFORE UPDATE ON suspension_statuses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_notification_methods_updated_at BEFORE UPDATE ON notification_methods FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_appeal_statuses_updated_at BEFORE UPDATE ON appeal_statuses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_action_plan_statuses_updated_at BEFORE UPDATE ON action_plan_statuses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_risk_levels_updated_at BEFORE UPDATE ON risk_levels FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_monitoring_cycle_types_updated_at BEFORE UPDATE ON monitoring_cycle_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_monitoring_cycle_statuses_updated_at BEFORE UPDATE ON monitoring_cycle_statuses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_time_window_types_updated_at BEFORE UPDATE ON time_window_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_monitoring_event_instance_statuses_updated_at BEFORE UPDATE ON monitoring_event_instance_statuses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_assessment_pass_statuses_updated_at BEFORE UPDATE ON assessment_pass_statuses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- ============================================================================
-- UPDATE TABLE COMMENTS TO REFLECT SCHEMA CHANGES
-- ============================================================================

COMMENT ON COLUMN examination_schedules.status_id IS 'Status of the examination schedule (FK to examination_schedule_statuses)';
COMMENT ON COLUMN incident_employee_involvements.alcohol_test_result_id IS 'Result of alcohol test (FK to test_result_types)';
COMMENT ON COLUMN incident_employee_involvements.drug_test_result_id IS 'Result of drug test (FK to test_result_types)';
COMMENT ON COLUMN incidents.investigation_status_id IS 'Investigation status (FK to investigation_statuses)';
COMMENT ON COLUMN incidents.status_id IS 'Incident status (FK to incident_statuses)';
COMMENT ON COLUMN suspensions.status_id IS 'Suspension status (FK to suspension_statuses)';
COMMENT ON COLUMN suspensions.employee_notification_method_id IS 'Employee notification method (FK to notification_methods)';
COMMENT ON COLUMN suspensions.appeal_status_id IS 'Appeal status (FK to appeal_statuses)';
COMMENT ON COLUMN action_plans.overall_status_id IS 'Overall action plan status (FK to action_plan_statuses)';
COMMENT ON COLUMN action_plans.risk_level_id IS 'Risk level (FK to risk_levels)';
COMMENT ON COLUMN monitoring_cycles.cycle_type_id IS 'Monitoring cycle type (FK to monitoring_cycle_types)';
COMMENT ON COLUMN monitoring_cycles.status_id IS 'Monitoring cycle status (FK to monitoring_cycle_statuses)';
COMMENT ON COLUMN monitoring_events.time_window_type_id IS 'Time window calculation type (FK to time_window_types)';
COMMENT ON COLUMN monitoring_event_instances.status_id IS 'Monitoring event instance status (FK to monitoring_event_instance_statuses)';
COMMENT ON COLUMN monitoring_event_instances.pass_status_id IS 'Assessment pass/fail status (FK to assessment_pass_statuses)';

-- Reset search path
SET search_path TO public;