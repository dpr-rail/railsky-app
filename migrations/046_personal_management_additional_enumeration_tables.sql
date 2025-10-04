-- Personal Management Module - Additional Enumeration Tables
-- This migration adds any remaining missing enumeration lookup tables
-- and fixes specialized VARCHAR columns that need enumeration lookups
-- Table comments indicate this is for Personal Management module

SET client_min_messages = WARNING;
SET search_path TO railml_personal_management, public;

-- ============================================================================
-- CREATE ADDITIONAL MISSING ENUMERATION LOOKUP TABLES
-- ============================================================================

-- Notification categories for in-app notifications
CREATE TABLE notification_categories (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    color_code VARCHAR(7), -- Hex color code
    icon_class VARCHAR(100), -- CSS icon class
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE notification_categories IS 'Personal Management: Categories for in-app notifications (INFO, WARNING, ERROR, SUCCESS)';

-- Priority levels for notifications and action plans
CREATE TABLE priority_levels (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    priority_weight INTEGER NOT NULL, -- 1 = highest, 5 = lowest
    color_code VARCHAR(7), -- Hex color code
    requires_immediate_action BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE priority_levels IS 'Personal Management: Priority levels for notifications, action plans, and other prioritized items';

-- Approval types for workflow steps
CREATE TABLE approval_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    requires_single_approver BOOLEAN DEFAULT TRUE,
    allows_multiple_approvers BOOLEAN DEFAULT FALSE,
    requires_all_approvers BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE approval_types IS 'Personal Management: Types of approval requirements for workflow steps';

-- Workflow types for different approval processes
CREATE TABLE workflow_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    default_total_stages INTEGER DEFAULT 1,
    is_parallel_workflow BOOLEAN DEFAULT FALSE,
    is_sequential_workflow BOOLEAN DEFAULT TRUE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE workflow_types IS 'Personal Management: Types of workflows for approval processes';

-- Entity types for context references
CREATE TABLE entity_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    table_name VARCHAR(100), -- Actual table name
    schema_name VARCHAR(100) DEFAULT 'railml_personal_management',
    has_deadlines BOOLEAN DEFAULT FALSE,
    has_notifications BOOLEAN DEFAULT FALSE,
    has_workflow BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE entity_types IS 'Personal Management: Entity types for context references throughout the system';

-- Automation execution statuses
CREATE TABLE automation_execution_statuses (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    is_successful BOOLEAN DEFAULT FALSE,
    is_failed BOOLEAN DEFAULT FALSE,
    is_partial BOOLEAN DEFAULT FALSE,
    color_code VARCHAR(7), -- Hex color code
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE automation_execution_statuses IS 'Personal Management: Execution status enumeration for automation rules';

-- Monitoring event assignment roles
CREATE TABLE monitoring_assignment_roles (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    can_assess BOOLEAN DEFAULT FALSE,
    can_approve BOOLEAN DEFAULT FALSE,
    can_assign_others BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE monitoring_assignment_roles IS 'Personal Management: Assignment roles for monitoring events';

-- Evidence types for action plan measures
CREATE TABLE evidence_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    requires_file_upload BOOLEAN DEFAULT FALSE,
    requires_verification BOOLEAN DEFAULT FALSE,
    allowed_file_types JSONB, -- Array of allowed MIME types
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE evidence_types IS 'Personal Management: Types of evidence required for action plan measures';

-- Currency codes for cost tracking
CREATE TABLE currencies (
    id SERIAL PRIMARY KEY,
    code VARCHAR(3) NOT NULL UNIQUE, -- ISO 4217 code
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    symbol VARCHAR(10),
    decimal_places INTEGER DEFAULT 2,
    is_default BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE currencies IS 'Personal Management: Currency codes for cost tracking (ISO 4217)';

-- ============================================================================
-- POPULATE ENUMERATION DATA WITH GERMAN TRANSLATIONS
-- ============================================================================

-- Notification categories
INSERT INTO notification_categories (code, name_en, name_de, description_en, description_de, color_code, icon_class) VALUES
('INFO', 'Information', 'Information', 'Informational notification', 'Informationsbenachrichtigung', '#17a2b8', 'fas fa-info-circle'),
('WARNING', 'Warning', 'Warnung', 'Warning notification', 'Warnungsbenachrichtigung', '#ffc107', 'fas fa-exclamation-triangle'),
('ERROR', 'Error', 'Fehler', 'Error notification', 'Fehlerbenachrichtigung', '#dc3545', 'fas fa-times-circle'),
('SUCCESS', 'Success', 'Erfolg', 'Success notification', 'Erfolgsbenachrichtigung', '#28a745', 'fas fa-check-circle'),
('REMINDER', 'Reminder', 'Erinnerung', 'Reminder notification', 'Erinnerungsbenachrichtigung', '#fd7e14', 'fas fa-bell'),
('DEADLINE', 'Deadline', 'Frist', 'Deadline notification', 'Fristbenachrichtigung', '#e83e8c', 'fas fa-clock');

-- Priority levels
INSERT INTO priority_levels (code, name_en, name_de, description_en, description_de, priority_weight, color_code, requires_immediate_action) VALUES
('CRITICAL', 'Critical', 'Kritisch', 'Critical priority - immediate action required', 'Kritische Priorität - sofortiges Handeln erforderlich', 1, '#dc3545', TRUE),
('HIGH', 'High', 'Hoch', 'High priority', 'Hohe Priorität', 2, '#fd7e14', FALSE),
('MEDIUM', 'Medium', 'Mittel', 'Medium priority', 'Mittlere Priorität', 3, '#ffc107', FALSE),
('LOW', 'Low', 'Niedrig', 'Low priority', 'Niedrige Priorität', 4, '#28a745', FALSE),
('VERY_LOW', 'Very Low', 'Sehr niedrig', 'Very low priority', 'Sehr niedrige Priorität', 5, '#6c757d', FALSE);

-- Approval types
INSERT INTO approval_types (code, name_en, name_de, description_en, description_de, requires_single_approver, allows_multiple_approvers, requires_all_approvers) VALUES
('SINGLE', 'Single Approver', 'Einzelgenehmiger', 'Single approver required', 'Einzelgenehmiger erforderlich', TRUE, FALSE, FALSE),
('ANY_OF_MULTIPLE', 'Any of Multiple', 'Einer von mehreren', 'Any one of multiple approvers can approve', 'Einer von mehreren Genehmigern kann genehmigen', FALSE, TRUE, FALSE),
('ALL_OF_MULTIPLE', 'All of Multiple', 'Alle von mehreren', 'All specified approvers must approve', 'Alle angegebenen Genehmiger müssen genehmigen', FALSE, TRUE, TRUE),
('MAJORITY', 'Majority', 'Mehrheit', 'Majority of approvers must approve', 'Mehrheit der Genehmiger muss genehmigen', FALSE, TRUE, FALSE);

-- Workflow types
INSERT INTO workflow_types (code, name_en, name_de, description_en, description_de, default_total_stages, is_parallel_workflow, is_sequential_workflow) VALUES
('SIMPLE_APPROVAL', 'Simple Approval', 'Einfache Genehmigung', 'Simple single-stage approval', 'Einfache einstufige Genehmigung', 1, FALSE, TRUE),
('MULTI_STAGE', 'Multi-Stage', 'Mehrstufig', 'Sequential multi-stage approval', 'Sequenzielle mehrstufige Genehmigung', 3, FALSE, TRUE),
('PARALLEL', 'Parallel', 'Parallel', 'Parallel approval workflow', 'Paralleler Genehmigungsworkflow', 2, TRUE, FALSE),
('SEQUENTIAL', 'Sequential', 'Sequenziell', 'Sequential approval workflow', 'Sequenzieller Genehmigungsworkflow', 3, FALSE, TRUE),
('HIERARCHICAL', 'Hierarchical', 'Hierarchisch', 'Hierarchical approval workflow', 'Hierarchischer Genehmigungsworkflow', 4, FALSE, TRUE);

-- Entity types
INSERT INTO entity_types (code, name_en, name_de, description_en, description_de, table_name, has_deadlines, has_notifications, has_workflow) VALUES
('EMPLOYEE', 'Employee', 'Mitarbeiter', 'Employee records', 'Mitarbeiterdatensätze', 'employees', TRUE, TRUE, FALSE),
('INCIDENT', 'Incident', 'Ereignis', 'Incident records', 'Ereignisdatensätze', 'incidents', TRUE, TRUE, TRUE),
('EXAMINATION', 'Examination', 'Untersuchung', 'Medical/psychological examinations', 'Medizinische/psychologische Untersuchungen', 'medical_examinations', TRUE, TRUE, FALSE),
('SUSPENSION', 'Suspension', 'Sperrung', 'Employee suspensions', 'Mitarbeitersperrungen', 'suspensions', TRUE, TRUE, TRUE),
('ACTION_PLAN', 'Action Plan', 'Aktionsplan', 'Action plans', 'Aktionspläne', 'action_plans', TRUE, TRUE, TRUE),
('MONITORING', 'Monitoring', 'Überwachung', 'Monitoring events', 'Überwachungsevents', 'monitoring_event_instances', TRUE, TRUE, FALSE),
('COMPETENCY', 'Competency', 'Kompetenz', 'Employee competencies', 'Mitarbeiterkompetenzen', 'employee_competencies', TRUE, TRUE, FALSE),
('CERTIFICATE', 'Certificate', 'Zertifikat', 'Train driver certificates', 'Triebfahrzeugführerzertifikate', 'train_driver_licenses', TRUE, TRUE, FALSE);

-- Automation execution statuses
INSERT INTO automation_execution_statuses (code, name_en, name_de, description_en, description_de, is_successful, is_failed, is_partial, color_code) VALUES
('SUCCESS', 'Success', 'Erfolgreich', 'Execution completed successfully', 'Ausführung erfolgreich abgeschlossen', TRUE, FALSE, FALSE, '#28a745'),
('FAILED', 'Failed', 'Fehlgeschlagen', 'Execution failed', 'Ausführung fehlgeschlagen', FALSE, TRUE, FALSE, '#dc3545'),
('PARTIAL', 'Partial Success', 'Teilweise erfolgreich', 'Execution partially successful', 'Ausführung teilweise erfolgreich', FALSE, FALSE, TRUE, '#ffc107'),
('CANCELLED', 'Cancelled', 'Abgebrochen', 'Execution was cancelled', 'Ausführung wurde abgebrochen', FALSE, TRUE, FALSE, '#6c757d'),
('TIMEOUT', 'Timeout', 'Zeitüberschreitung', 'Execution timed out', 'Ausführung erreichte Zeitlimit', FALSE, TRUE, FALSE, '#fd7e14');

-- Monitoring assignment roles
INSERT INTO monitoring_assignment_roles (code, name_en, name_de, description_en, description_de, can_assess, can_approve, can_assign_others) VALUES
('SUPERVISOR', 'Supervisor', 'Vorgesetzter', 'Supervisory role with full permissions', 'Vorgesetzte Rolle mit allen Berechtigungen', TRUE, TRUE, TRUE),
('TRAINER', 'Trainer', 'Ausbilder', 'Training role with assessment permissions', 'Ausbilderrolle mit Bewertungsberechtigungen', TRUE, FALSE, FALSE),
('SAFETY_OFFICER', 'Safety Officer', 'Sicherheitsbeauftragte', 'Safety officer with approval permissions', 'Sicherheitsbeauftragte mit Genehmigungsberechtigungen', TRUE, TRUE, FALSE),
('HR_MANAGER', 'HR Manager', 'Personalleiter', 'HR management role', 'Personalmanagement-Rolle', FALSE, TRUE, TRUE),
('MEDICAL_OFFICER', 'Medical Officer', 'Betriebsarzt', 'Medical officer for health-related assessments', 'Betriebsarzt für gesundheitsbezogene Bewertungen', TRUE, TRUE, FALSE),
('ASSESSOR', 'Assessor', 'Bewerter', 'Assessment role only', 'Nur Bewertungsrolle', TRUE, FALSE, FALSE);

-- Evidence types
INSERT INTO evidence_types (code, name_en, name_de, description_en, description_de, requires_file_upload, requires_verification, allowed_file_types) VALUES
('DOCUMENT', 'Document', 'Dokument', 'Written document evidence', 'Schriftliche Dokumentation', TRUE, TRUE, '["application/pdf","application/msword","application/vnd.openxmlformats-officedocument.wordprocessingml.document"]'),
('PHOTO', 'Photograph', 'Foto', 'Photographic evidence', 'Fotografischer Nachweis', TRUE, FALSE, '["image/jpeg","image/png","image/bmp"]'),
('SIGNATURE', 'Signature', 'Unterschrift', 'Signature confirmation', 'Unterschriftsbestätigung', TRUE, TRUE, '["application/pdf","image/jpeg","image/png"]'),
('CERTIFICATE', 'Certificate', 'Zertifikat', 'Official certificate', 'Offizielles Zertifikat', TRUE, TRUE, '["application/pdf"]'),
('VIDEO', 'Video', 'Video', 'Video evidence', 'Video-Nachweis', TRUE, TRUE, '["video/mp4","video/avi","video/quicktime"]'),
('ORAL_CONFIRMATION', 'Oral Confirmation', 'Mündliche Bestätigung', 'Verbal confirmation recorded', 'Aufgezeichnete mündliche Bestätigung', FALSE, TRUE, NULL),
('SYSTEM_LOG', 'System Log', 'Systemprotokoll', 'System-generated log evidence', 'Systemgenerierter Protokollnachweis', FALSE, FALSE, NULL);

-- Currencies
INSERT INTO currencies (code, name_en, name_de, symbol, decimal_places, is_default) VALUES
('EUR', 'Euro', 'Euro', '€', 2, TRUE),
('USD', 'US Dollar', 'US-Dollar', '$', 2, FALSE),
('GBP', 'British Pound', 'Britisches Pfund', '£', 2, FALSE),
('CHF', 'Swiss Franc', 'Schweizer Franken', 'CHF', 2, FALSE),
('SEK', 'Swedish Krona', 'Schwedische Krone', 'kr', 2, FALSE),
('NOK', 'Norwegian Krone', 'Norwegische Krone', 'kr', 2, FALSE),
('DKK', 'Danish Krone', 'Dänische Krone', 'kr', 2, FALSE);

-- ============================================================================
-- ADD FOREIGN KEY COLUMNS TO EXISTING TABLES
-- ============================================================================

-- In-app notifications
ALTER TABLE in_app_notifications
ADD COLUMN category_id INTEGER REFERENCES notification_categories(id),
ADD COLUMN priority_level_id INTEGER REFERENCES priority_levels(id);

-- Notification queue
ALTER TABLE notification_queue
ADD COLUMN priority_level_id INTEGER REFERENCES priority_levels(id);

-- Action plans
ALTER TABLE action_plans
ADD COLUMN priority_level_id INTEGER REFERENCES priority_levels(id);

-- Workflow states
ALTER TABLE workflow_states
ADD COLUMN workflow_type_id INTEGER REFERENCES workflow_types(id);

-- Workflow approval steps
ALTER TABLE workflow_approval_steps
ADD COLUMN approval_type_id INTEGER REFERENCES approval_types(id);

-- Automation executions
ALTER TABLE automation_executions
ADD COLUMN status_id INTEGER REFERENCES automation_execution_statuses(id);

-- Monitoring events
ALTER TABLE monitoring_events
ADD COLUMN assigned_to_role_id INTEGER REFERENCES monitoring_assignment_roles(id);

-- Action plan measures
ALTER TABLE action_plan_measures
ADD COLUMN evidence_type_id INTEGER REFERENCES evidence_types(id),
ADD COLUMN cost_currency_id INTEGER REFERENCES currencies(id);

-- Deadline tracking
ALTER TABLE deadline_tracking
ADD COLUMN entity_type_id INTEGER REFERENCES entity_types(id);

-- Notification queue and in-app notifications for context references
ALTER TABLE notification_queue
ADD COLUMN context_entity_type_id INTEGER REFERENCES entity_types(id);

ALTER TABLE in_app_notifications
ADD COLUMN context_entity_type_id INTEGER REFERENCES entity_types(id);

-- ============================================================================
-- MIGRATE EXISTING DATA FROM VARCHAR TO FOREIGN KEYS
-- ============================================================================

-- In-app notifications - category
UPDATE in_app_notifications SET category_id = (
    SELECT id FROM notification_categories WHERE code = UPPER(in_app_notifications.category)
) WHERE category IS NOT NULL;

-- In-app notifications - priority level
UPDATE in_app_notifications SET priority_level_id = (
    SELECT id FROM priority_levels WHERE priority_weight = in_app_notifications.priority_level
) WHERE priority_level IS NOT NULL;

-- Notification queue - priority level
UPDATE notification_queue SET priority_level_id = (
    SELECT id FROM priority_levels WHERE priority_weight = notification_queue.priority_level
) WHERE priority_level IS NOT NULL;

-- Action plans - priority level
UPDATE action_plans SET priority_level_id = (
    SELECT id FROM priority_levels WHERE priority_weight = action_plans.priority_level
) WHERE priority_level IS NOT NULL;

-- Workflow states - workflow type
UPDATE workflow_states SET workflow_type_id = (
    SELECT id FROM workflow_types WHERE code = UPPER(workflow_states.workflow_type)
) WHERE workflow_type IS NOT NULL;

-- Workflow approval steps - approval type
UPDATE workflow_approval_steps SET approval_type_id = (
    SELECT id FROM approval_types WHERE code = UPPER(workflow_approval_steps.approval_type)
) WHERE approval_type IS NOT NULL;

-- Automation executions - status
UPDATE automation_executions SET status_id = (
    SELECT id FROM automation_execution_statuses WHERE code = UPPER(automation_executions.status)
) WHERE status IS NOT NULL;

-- Monitoring events - assigned to role
UPDATE monitoring_events SET assigned_to_role_id = (
    SELECT id FROM monitoring_assignment_roles WHERE code = UPPER(monitoring_events.assigned_to_role)
) WHERE assigned_to_role IS NOT NULL;

-- Action plan measures - evidence type
UPDATE action_plan_measures SET evidence_type_id = (
    SELECT id FROM evidence_types WHERE code = UPPER(action_plan_measures.evidence_type)
) WHERE evidence_type IS NOT NULL;

-- Action plan measures - cost currency
UPDATE action_plan_measures SET cost_currency_id = (
    SELECT id FROM currencies WHERE code = action_plan_measures.cost_currency
) WHERE cost_currency IS NOT NULL;

-- Deadline tracking - entity type
UPDATE deadline_tracking SET entity_type_id = (
    SELECT id FROM entity_types WHERE code = UPPER(deadline_tracking.entity_type)
) WHERE entity_type IS NOT NULL;

-- Notification queue - context entity type
UPDATE notification_queue SET context_entity_type_id = (
    SELECT id FROM entity_types WHERE code = UPPER(notification_queue.context_type)
) WHERE context_type IS NOT NULL;

-- In-app notifications - context entity type
UPDATE in_app_notifications SET context_entity_type_id = (
    SELECT id FROM entity_types WHERE code = UPPER(in_app_notifications.context_type)
) WHERE context_type IS NOT NULL;

-- ============================================================================
-- DROP OLD VARCHAR COLUMNS
-- ============================================================================

-- In-app notifications
ALTER TABLE in_app_notifications DROP COLUMN IF EXISTS category;
ALTER TABLE in_app_notifications DROP COLUMN IF EXISTS priority_level;

-- Notification queue
ALTER TABLE notification_queue DROP COLUMN IF EXISTS priority_level;

-- Action plans
ALTER TABLE action_plans DROP COLUMN IF EXISTS priority_level;

-- Workflow states
ALTER TABLE workflow_states DROP COLUMN IF EXISTS workflow_type;

-- Workflow approval steps
ALTER TABLE workflow_approval_steps DROP COLUMN IF EXISTS approval_type;

-- Automation executions
ALTER TABLE automation_executions DROP COLUMN IF EXISTS status;

-- Monitoring events
ALTER TABLE monitoring_events DROP COLUMN IF EXISTS assigned_to_role;

-- Action plan measures
ALTER TABLE action_plan_measures DROP COLUMN IF EXISTS evidence_type;
ALTER TABLE action_plan_measures DROP COLUMN IF EXISTS cost_currency;

-- Deadline tracking
ALTER TABLE deadline_tracking DROP COLUMN IF EXISTS entity_type;

-- Notification queue and in-app notifications
ALTER TABLE notification_queue DROP COLUMN IF EXISTS context_type;
ALTER TABLE in_app_notifications DROP COLUMN IF EXISTS context_type;

-- ============================================================================
-- ADD NOT NULL CONSTRAINTS TO REQUIRED FOREIGN KEYS
-- ============================================================================

-- Set default values for required foreign keys where NULL
UPDATE automation_executions SET status_id = (SELECT id FROM automation_execution_statuses WHERE code = 'SUCCESS') WHERE status_id IS NULL;
UPDATE deadline_tracking SET entity_type_id = (SELECT id FROM entity_types WHERE code = 'EMPLOYEE') WHERE entity_type_id IS NULL;

-- Add NOT NULL constraints to critical foreign keys
ALTER TABLE automation_executions ALTER COLUMN status_id SET NOT NULL;
ALTER TABLE deadline_tracking ALTER COLUMN entity_type_id SET NOT NULL;

-- ============================================================================
-- CREATE INDEXES FOR NEW ENUMERATION TABLES AND FOREIGN KEYS
-- ============================================================================

-- Enumeration table indexes
CREATE INDEX idx_notification_categories_code ON notification_categories(code);
CREATE INDEX idx_notification_categories_active ON notification_categories(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_priority_levels_code ON priority_levels(code);
CREATE INDEX idx_priority_levels_weight ON priority_levels(priority_weight);
CREATE INDEX idx_priority_levels_active ON priority_levels(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_approval_types_code ON approval_types(code);
CREATE INDEX idx_approval_types_active ON approval_types(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_workflow_types_code ON workflow_types(code);
CREATE INDEX idx_workflow_types_active ON workflow_types(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_entity_types_code ON entity_types(code);
CREATE INDEX idx_entity_types_table ON entity_types(table_name);
CREATE INDEX idx_entity_types_active ON entity_types(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_automation_execution_statuses_code ON automation_execution_statuses(code);
CREATE INDEX idx_automation_execution_statuses_active ON automation_execution_statuses(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_monitoring_assignment_roles_code ON monitoring_assignment_roles(code);
CREATE INDEX idx_monitoring_assignment_roles_active ON monitoring_assignment_roles(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_evidence_types_code ON evidence_types(code);
CREATE INDEX idx_evidence_types_active ON evidence_types(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_currencies_code ON currencies(code);
CREATE INDEX idx_currencies_default ON currencies(is_default) WHERE is_default = TRUE;
CREATE INDEX idx_currencies_active ON currencies(is_active) WHERE is_active = TRUE;

-- Foreign key indexes
CREATE INDEX idx_in_app_notifications_category ON in_app_notifications(category_id);
CREATE INDEX idx_in_app_notifications_priority ON in_app_notifications(priority_level_id);
CREATE INDEX idx_notification_queue_priority ON notification_queue(priority_level_id);
CREATE INDEX idx_action_plans_priority ON action_plans(priority_level_id);
CREATE INDEX idx_workflow_states_workflow_type ON workflow_states(workflow_type_id);
CREATE INDEX idx_workflow_approval_steps_approval_type ON workflow_approval_steps(approval_type_id);
CREATE INDEX idx_automation_executions_status ON automation_executions(status_id);
CREATE INDEX idx_monitoring_events_assigned_role ON monitoring_events(assigned_to_role_id);
CREATE INDEX idx_action_plan_measures_evidence_type ON action_plan_measures(evidence_type_id);
CREATE INDEX idx_action_plan_measures_cost_currency ON action_plan_measures(cost_currency_id);
CREATE INDEX idx_deadline_tracking_entity_type ON deadline_tracking(entity_type_id);
CREATE INDEX idx_notification_queue_context_entity_type ON notification_queue(context_entity_type_id);
CREATE INDEX idx_in_app_notifications_context_entity_type ON in_app_notifications(context_entity_type_id);

-- ============================================================================
-- ADD TRIGGERS FOR UPDATED_AT ON NEW ENUMERATION TABLES
-- ============================================================================

CREATE TRIGGER update_notification_categories_updated_at BEFORE UPDATE ON notification_categories FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_priority_levels_updated_at BEFORE UPDATE ON priority_levels FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_approval_types_updated_at BEFORE UPDATE ON approval_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_workflow_types_updated_at BEFORE UPDATE ON workflow_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_entity_types_updated_at BEFORE UPDATE ON entity_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_automation_execution_statuses_updated_at BEFORE UPDATE ON automation_execution_statuses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_monitoring_assignment_roles_updated_at BEFORE UPDATE ON monitoring_assignment_roles FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_evidence_types_updated_at BEFORE UPDATE ON evidence_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_currencies_updated_at BEFORE UPDATE ON currencies FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- ============================================================================
-- UPDATE TABLE COMMENTS TO REFLECT SCHEMA CHANGES
-- ============================================================================

COMMENT ON COLUMN in_app_notifications.category_id IS 'Notification category (FK to notification_categories)';
COMMENT ON COLUMN in_app_notifications.priority_level_id IS 'Priority level (FK to priority_levels)';
COMMENT ON COLUMN notification_queue.priority_level_id IS 'Priority level (FK to priority_levels)';
COMMENT ON COLUMN action_plans.priority_level_id IS 'Priority level (FK to priority_levels)';
COMMENT ON COLUMN workflow_states.workflow_type_id IS 'Workflow type (FK to workflow_types)';
COMMENT ON COLUMN workflow_approval_steps.approval_type_id IS 'Approval type (FK to approval_types)';
COMMENT ON COLUMN automation_executions.status_id IS 'Execution status (FK to automation_execution_statuses)';
COMMENT ON COLUMN monitoring_events.assigned_to_role_id IS 'Assigned role (FK to monitoring_assignment_roles)';
COMMENT ON COLUMN action_plan_measures.evidence_type_id IS 'Evidence type required (FK to evidence_types)';
COMMENT ON COLUMN action_plan_measures.cost_currency_id IS 'Currency for cost amounts (FK to currencies)';
COMMENT ON COLUMN deadline_tracking.entity_type_id IS 'Entity type (FK to entity_types)';
COMMENT ON COLUMN notification_queue.context_entity_type_id IS 'Context entity type (FK to entity_types)';
COMMENT ON COLUMN in_app_notifications.context_entity_type_id IS 'Context entity type (FK to entity_types)';

-- Reset search path
SET search_path TO public;