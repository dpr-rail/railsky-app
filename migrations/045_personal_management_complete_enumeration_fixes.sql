-- Personal Management Module - Complete Enumeration Fixes
-- This migration creates all remaining enumeration lookup tables and converts all VARCHAR enumeration columns
-- to proper Foreign Key references with German translations
-- Table comments indicate this is for Personal Management module

SET client_min_messages = WARNING;
SET search_path TO railml_personal_management, public;

-- ============================================================================
-- CREATE ALL MISSING ENUMERATION LOOKUP TABLES
-- ============================================================================

-- Action plan measure types
CREATE TABLE action_plan_measure_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    requires_evidence BOOLEAN DEFAULT FALSE,
    typical_duration_days INTEGER,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE action_plan_measure_types IS 'Personal Management: Types of action plan measures';

-- Dependency types for action plan measures
CREATE TABLE action_plan_dependency_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    is_blocking BOOLEAN DEFAULT TRUE, -- Whether this dependency blocks execution
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE action_plan_dependency_types IS 'Personal Management: Dependency types for action plan measures';

-- File categories for attachments
CREATE TABLE file_categories (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    allowed_extensions JSONB, -- Array of allowed file extensions
    max_file_size_mb INTEGER DEFAULT 10,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE file_categories IS 'Personal Management: File categories for attachments across the system';

-- Assessment types for monitoring events
CREATE TABLE assessment_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    has_numeric_scale BOOLEAN DEFAULT FALSE,
    has_text_input BOOLEAN DEFAULT FALSE,
    has_boolean_result BOOLEAN DEFAULT FALSE,
    scale_min_value DECIMAL(8,2),
    scale_max_value DECIMAL(8,2),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE assessment_types IS 'Personal Management: Assessment types for monitoring events';

-- Overall assessment results
CREATE TABLE overall_assessment_results (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    is_satisfactory BOOLEAN DEFAULT FALSE,
    requires_follow_up BOOLEAN DEFAULT FALSE,
    color_code VARCHAR(7), -- Hex color code
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE overall_assessment_results IS 'Personal Management: Overall assessment results for monitoring events';

-- Notification delivery statuses
CREATE TABLE notification_delivery_statuses (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    is_delivered BOOLEAN DEFAULT FALSE,
    is_failed BOOLEAN DEFAULT FALSE,
    is_pending BOOLEAN DEFAULT FALSE,
    color_code VARCHAR(7), -- Hex color code
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE notification_delivery_statuses IS 'Personal Management: Delivery status enumeration for notifications';

-- Notification recipient types
CREATE TABLE notification_recipient_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    is_internal BOOLEAN DEFAULT TRUE,
    is_external BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE notification_recipient_types IS 'Personal Management: Recipient types for notifications';

-- Workflow statuses
CREATE TABLE workflow_statuses (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    is_draft BOOLEAN DEFAULT FALSE,
    is_pending BOOLEAN DEFAULT FALSE,
    is_approved BOOLEAN DEFAULT FALSE,
    is_rejected BOOLEAN DEFAULT FALSE,
    allows_editing BOOLEAN DEFAULT TRUE,
    color_code VARCHAR(7), -- Hex color code
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE workflow_statuses IS 'Personal Management: Workflow status enumeration';

-- Workflow approval step statuses
CREATE TABLE workflow_approval_step_statuses (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    is_pending BOOLEAN DEFAULT FALSE,
    is_approved BOOLEAN DEFAULT FALSE,
    is_rejected BOOLEAN DEFAULT FALSE,
    is_skipped BOOLEAN DEFAULT FALSE,
    color_code VARCHAR(7), -- Hex color code
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE workflow_approval_step_statuses IS 'Personal Management: Approval step status enumeration for workflows';

-- Automation rule trigger types
CREATE TABLE automation_rule_trigger_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    uses_schedule BOOLEAN DEFAULT FALSE,
    uses_events BOOLEAN DEFAULT FALSE,
    uses_conditions BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE automation_rule_trigger_types IS 'Personal Management: Trigger types for automation rules';

-- Automation rule action types
CREATE TABLE automation_rule_action_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    creates_notification BOOLEAN DEFAULT FALSE,
    creates_suspension BOOLEAN DEFAULT FALSE,
    creates_action_plan BOOLEAN DEFAULT FALSE,
    creates_examination BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE automation_rule_action_types IS 'Personal Management: Action types for automation rules';

-- History action types
CREATE TABLE history_action_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    entity_type VARCHAR(50), -- Which entity type this applies to
    is_creation_action BOOLEAN DEFAULT FALSE,
    is_update_action BOOLEAN DEFAULT FALSE,
    is_deletion_action BOOLEAN DEFAULT FALSE,
    is_status_change BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE history_action_types IS 'Personal Management: Action types for audit history tables';

-- Deadline types
CREATE TABLE deadline_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    default_warning_days JSONB, -- Default warning days before deadline
    is_expiry_deadline BOOLEAN DEFAULT FALSE,
    is_completion_deadline BOOLEAN DEFAULT FALSE,
    is_renewal_deadline BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE deadline_types IS 'Personal Management: Types of deadlines for deadline tracking';

-- ============================================================================
-- POPULATE ENUMERATION DATA WITH GERMAN TRANSLATIONS
-- ============================================================================

-- Action plan measure types
INSERT INTO action_plan_measure_types (code, name_en, name_de, description_en, description_de, requires_evidence, typical_duration_days) VALUES
('TRAINING', 'Training', 'Schulung', 'Training or education measure', 'Schulungs- oder Bildungsmaßnahme', TRUE, 30),
('EXAMINATION', 'Examination', 'Prüfung', 'Medical or competency examination', 'Medizinische oder Kompetenzprüfung', TRUE, 7),
('PROCEDURE_CHANGE', 'Procedure Change', 'Verfahrensänderung', 'Change in procedures or processes', 'Änderung von Verfahren oder Prozessen', TRUE, 60),
('EQUIPMENT', 'Equipment', 'Ausrüstung', 'Equipment-related measure', 'Ausrüstungsbezogene Maßnahme', TRUE, 14),
('DOCUMENTATION', 'Documentation', 'Dokumentation', 'Documentation or record keeping', 'Dokumentation oder Aufzeichnung', TRUE, 14),
('COUNSELING', 'Counseling', 'Beratung', 'Counseling or mentoring', 'Beratung oder Mentoring', FALSE, 30),
('SUPERVISION', 'Supervision', 'Überwachung', 'Increased supervision', 'Verstärkte Überwachung', FALSE, 90),
('RETRAINING', 'Retraining', 'Nachschulung', 'Retraining or refresher course', 'Nachschulung oder Auffrischungskurs', TRUE, 21);

-- Dependency types
INSERT INTO action_plan_dependency_types (code, name_en, name_de, description_en, description_de, is_blocking) VALUES
('MUST_COMPLETE_BEFORE', 'Must Complete Before', 'Muss vorher abgeschlossen sein', 'Predecessor must be completed before this can start', 'Vorgänger muss abgeschlossen sein, bevor dies beginnen kann', TRUE),
('SHOULD_COMPLETE_BEFORE', 'Should Complete Before', 'Sollte vorher abgeschlossen sein', 'Predecessor should be completed but not blocking', 'Vorgänger sollte abgeschlossen sein, aber nicht blockierend', FALSE),
('PARALLEL_OK', 'Parallel Execution OK', 'Parallele Ausführung OK', 'Can be executed in parallel with predecessor', 'Kann parallel zum Vorgänger ausgeführt werden', FALSE),
('STARTS_AFTER', 'Starts After', 'Beginnt nach', 'Starts after predecessor completion', 'Beginnt nach Abschluss des Vorgängers', TRUE);

-- File categories
INSERT INTO file_categories (code, name_en, name_de, description_en, description_de, allowed_extensions, max_file_size_mb) VALUES
('EVIDENCE', 'Evidence', 'Nachweis', 'Evidence files for measures', 'Nachweisdateien für Maßnahmen', '["pdf","doc","docx","jpg","jpeg","png"]', 10),
('DOCUMENTATION', 'Documentation', 'Dokumentation', 'Documentation files', 'Dokumentationsdateien', '["pdf","doc","docx","txt"]', 25),
('INSTRUCTION', 'Instruction', 'Anweisung', 'Instruction or procedure files', 'Anweisungs- oder Verfahrensdateien', '["pdf","doc","docx"]', 15),
('PROCEDURE', 'Procedure', 'Verfahren', 'Procedure documentation', 'Verfahrensdokumentation', '["pdf","doc","docx"]', 15),
('PHOTO', 'Photo', 'Foto', 'Photographic evidence', 'Fotografischer Nachweis', '["jpg","jpeg","png","bmp"]', 5),
('DOCUMENT', 'Document', 'Dokument', 'General document', 'Allgemeines Dokument', '["pdf","doc","docx","txt","rtf"]', 20),
('VIDEO', 'Video', 'Video', 'Video documentation', 'Videodokumentation', '["mp4","avi","mov","wmv"]', 100),
('AUDIO', 'Audio', 'Audio', 'Audio recording', 'Audioaufnahme', '["mp3","wav","m4a"]', 50),
('REPORT', 'Report', 'Bericht', 'Report or analysis', 'Bericht oder Analyse', '["pdf","doc","docx","xls","xlsx"]', 30);

-- Assessment types
INSERT INTO assessment_types (code, name_en, name_de, description_en, description_de, has_numeric_scale, has_text_input, has_boolean_result, scale_min_value, scale_max_value) VALUES
('NUMERIC', 'Numeric', 'Numerisch', 'Numeric assessment', 'Numerische Bewertung', TRUE, FALSE, FALSE, 0, 100),
('BOOLEAN', 'Boolean', 'Ja/Nein', 'Yes/No assessment', 'Ja/Nein-Bewertung', FALSE, FALSE, TRUE, NULL, NULL),
('TEXT', 'Text', 'Text', 'Text-based assessment', 'Textbasierte Bewertung', FALSE, TRUE, FALSE, NULL, NULL),
('SCALE_1_5', 'Scale 1-5', 'Skala 1-5', 'Five-point scale assessment', 'Fünf-Punkte-Skala-Bewertung', TRUE, FALSE, FALSE, 1, 5),
('SCALE_1_10', 'Scale 1-10', 'Skala 1-10', 'Ten-point scale assessment', 'Zehn-Punkte-Skala-Bewertung', TRUE, FALSE, FALSE, 1, 10),
('PERCENTAGE', 'Percentage', 'Prozent', 'Percentage-based assessment', 'Prozentbasierte Bewertung', TRUE, FALSE, FALSE, 0, 100);

-- Overall assessment results
INSERT INTO overall_assessment_results (code, name_en, name_de, description_en, description_de, is_satisfactory, requires_follow_up, color_code, sort_order) VALUES
('SATISFACTORY', 'Satisfactory', 'Zufriedenstellend', 'Assessment result is satisfactory', 'Bewertungsergebnis ist zufriedenstellend', TRUE, FALSE, '#28a745', 1),
('NEEDS_IMPROVEMENT', 'Needs Improvement', 'Verbesserungsbedürftig', 'Assessment shows need for improvement', 'Bewertung zeigt Verbesserungsbedarf', FALSE, TRUE, '#ffc107', 2),
('UNSATISFACTORY', 'Unsatisfactory', 'Unzufriedenstellend', 'Assessment result is unsatisfactory', 'Bewertungsergebnis ist unzufriedenstellend', FALSE, TRUE, '#dc3545', 3),
('EXCELLENT', 'Excellent', 'Ausgezeichnet', 'Assessment result is excellent', 'Bewertungsergebnis ist ausgezeichnet', TRUE, FALSE, '#17a2b8', 4);

-- Notification delivery statuses
INSERT INTO notification_delivery_statuses (code, name_en, name_de, description_en, description_de, is_delivered, is_failed, is_pending, color_code, sort_order) VALUES
('PENDING', 'Pending', 'Ausstehend', 'Notification is pending delivery', 'Benachrichtigung steht zur Zustellung aus', FALSE, FALSE, TRUE, '#6c757d', 1),
('SENT', 'Sent', 'Gesendet', 'Notification has been sent', 'Benachrichtigung wurde gesendet', FALSE, FALSE, FALSE, '#007bff', 2),
('DELIVERED', 'Delivered', 'Zugestellt', 'Notification was delivered successfully', 'Benachrichtigung wurde erfolgreich zugestellt', TRUE, FALSE, FALSE, '#28a745', 3),
('OPENED', 'Opened', 'Geöffnet', 'Notification was opened by recipient', 'Benachrichtigung wurde vom Empfänger geöffnet', TRUE, FALSE, FALSE, '#17a2b8', 4),
('CLICKED', 'Clicked', 'Geklickt', 'Notification link was clicked', 'Benachrichtigungslink wurde geklickt', TRUE, FALSE, FALSE, '#20c997', 5),
('BOUNCED', 'Bounced', 'Abgewiesen', 'Notification bounced back', 'Benachrichtigung wurde zurückgewiesen', FALSE, TRUE, FALSE, '#fd7e14', 6),
('COMPLAINED', 'Complained', 'Beschwerde', 'Recipient complained about notification', 'Empfänger hat sich über Benachrichtigung beschwert', FALSE, TRUE, FALSE, '#e83e8c', 7),
('FAILED', 'Failed', 'Fehlgeschlagen', 'Notification delivery failed', 'Benachrichtigungszustellung fehlgeschlagen', FALSE, TRUE, FALSE, '#dc3545', 8);

-- Notification recipient types
INSERT INTO notification_recipient_types (code, name_en, name_de, description_en, description_de, is_internal, is_external) VALUES
('EMPLOYEE', 'Employee', 'Mitarbeiter', 'Internal employee recipient', 'Interner Mitarbeiterempfänger', TRUE, FALSE),
('INTERNAL', 'Internal', 'Intern', 'Internal system or department', 'Internes System oder Abteilung', TRUE, FALSE),
('EXTERNAL', 'External', 'Extern', 'External recipient', 'Externer Empfänger', FALSE, TRUE),
('AUTHORITY', 'Authority', 'Behörde', 'External authority or regulator', 'Externe Behörde oder Aufsichtsbehörde', FALSE, TRUE),
('MANAGER', 'Manager', 'Vorgesetzter', 'Manager or supervisor', 'Manager oder Vorgesetzter', TRUE, FALSE);

-- Workflow statuses
INSERT INTO workflow_statuses (code, name_en, name_de, description_en, description_de, is_draft, is_pending, is_approved, is_rejected, allows_editing, color_code, sort_order) VALUES
('DRAFT', 'Draft', 'Entwurf', 'Workflow is in draft state', 'Workflow ist im Entwurfsstatus', TRUE, FALSE, FALSE, FALSE, TRUE, '#6c757d', 1),
('PENDING_APPROVAL', 'Pending Approval', 'Genehmigung ausstehend', 'Workflow is pending approval', 'Workflow wartet auf Genehmigung', FALSE, TRUE, FALSE, FALSE, FALSE, '#ffc107', 2),
('APPROVED', 'Approved', 'Genehmigt', 'Workflow has been approved', 'Workflow wurde genehmigt', FALSE, FALSE, TRUE, FALSE, FALSE, '#28a745', 3),
('REJECTED', 'Rejected', 'Abgelehnt', 'Workflow has been rejected', 'Workflow wurde abgelehnt', FALSE, FALSE, FALSE, TRUE, TRUE, '#dc3545', 4),
('CANCELLED', 'Cancelled', 'Storniert', 'Workflow was cancelled', 'Workflow wurde storniert', FALSE, FALSE, FALSE, FALSE, FALSE, '#17a2b8', 5);

-- Workflow approval step statuses
INSERT INTO workflow_approval_step_statuses (code, name_en, name_de, description_en, description_de, is_pending, is_approved, is_rejected, is_skipped, color_code, sort_order) VALUES
('PENDING', 'Pending', 'Ausstehend', 'Approval step is pending', 'Genehmigungsschritt steht aus', TRUE, FALSE, FALSE, FALSE, '#ffc107', 1),
('APPROVED', 'Approved', 'Genehmigt', 'Approval step was approved', 'Genehmigungsschritt wurde genehmigt', FALSE, TRUE, FALSE, FALSE, '#28a745', 2),
('REJECTED', 'Rejected', 'Abgelehnt', 'Approval step was rejected', 'Genehmigungsschritt wurde abgelehnt', FALSE, FALSE, TRUE, FALSE, '#dc3545', 3),
('SKIPPED', 'Skipped', 'Übersprungen', 'Approval step was skipped', 'Genehmigungsschritt wurde übersprungen', FALSE, FALSE, FALSE, TRUE, '#6c757d', 4);

-- Automation rule trigger types
INSERT INTO automation_rule_trigger_types (code, name_en, name_de, description_en, description_de, uses_schedule, uses_events, uses_conditions) VALUES
('SCHEDULE', 'Schedule', 'Zeitplan', 'Scheduled trigger based on cron expression', 'Geplanter Trigger basierend auf Cron-Ausdruck', TRUE, FALSE, FALSE),
('EVENT', 'Event', 'Ereignis', 'Event-based trigger', 'Ereignisbasierter Trigger', FALSE, TRUE, FALSE),
('CONDITION', 'Condition', 'Bedingung', 'Condition-based trigger', 'Bedingungsbasierter Trigger', FALSE, FALSE, TRUE),
('MANUAL', 'Manual', 'Manuell', 'Manually triggered', 'Manuell ausgelöst', FALSE, FALSE, FALSE);

-- Automation rule action types
INSERT INTO automation_rule_action_types (code, name_en, name_de, description_en, description_de, creates_notification, creates_suspension, creates_action_plan, creates_examination) VALUES
('NOTIFICATION', 'Notification', 'Benachrichtigung', 'Send notification', 'Benachrichtigung senden', TRUE, FALSE, FALSE, FALSE),
('SUSPENSION', 'Suspension', 'Sperrung', 'Create employee suspension', 'Mitarbeitersperrung erstellen', FALSE, TRUE, FALSE, FALSE),
('ACTION_PLAN', 'Action Plan', 'Aktionsplan', 'Create action plan', 'Aktionsplan erstellen', FALSE, FALSE, TRUE, FALSE),
('EXAMINATION', 'Examination', 'Untersuchung', 'Schedule examination', 'Untersuchung planen', FALSE, FALSE, FALSE, TRUE),
('COMBINED', 'Combined', 'Kombiniert', 'Multiple actions', 'Mehrere Aktionen', FALSE, FALSE, FALSE, FALSE);

-- History action types
INSERT INTO history_action_types (code, name_en, name_de, description_en, description_de, entity_type, is_creation_action, is_update_action, is_deletion_action, is_status_change) VALUES
('CREATED', 'Created', 'Erstellt', 'Record was created', 'Datensatz wurde erstellt', NULL, TRUE, FALSE, FALSE, FALSE),
('UPDATED', 'Updated', 'Aktualisiert', 'Record was updated', 'Datensatz wurde aktualisiert', NULL, FALSE, TRUE, FALSE, FALSE),
('DELETED', 'Deleted', 'Gelöscht', 'Record was deleted', 'Datensatz wurde gelöscht', NULL, FALSE, FALSE, TRUE, FALSE),
('STATUS_CHANGED', 'Status Changed', 'Status geändert', 'Record status was changed', 'Datensatzstatus wurde geändert', NULL, FALSE, FALSE, FALSE, TRUE),
('ASSIGNED', 'Assigned', 'Zugewiesen', 'Record was assigned', 'Datensatz wurde zugewiesen', NULL, FALSE, TRUE, FALSE, FALSE),
('CLOSED', 'Closed', 'Geschlossen', 'Record was closed', 'Datensatz wurde geschlossen', NULL, FALSE, FALSE, FALSE, TRUE),
('SCHEDULED', 'Scheduled', 'Geplant', 'Item was scheduled', 'Element wurde geplant', 'EXAMINATION', FALSE, TRUE, FALSE, FALSE),
('COMPLETED', 'Completed', 'Abgeschlossen', 'Item was completed', 'Element wurde abgeschlossen', NULL, FALSE, FALSE, FALSE, TRUE),
('CANCELLED', 'Cancelled', 'Storniert', 'Item was cancelled', 'Element wurde storniert', NULL, FALSE, FALSE, FALSE, TRUE),
('RESCHEDULED', 'Rescheduled', 'Verschoben', 'Item was rescheduled', 'Element wurde verschoben', 'EXAMINATION', FALSE, TRUE, FALSE, FALSE),
('RESULTS_UPDATED', 'Results Updated', 'Ergebnisse aktualisiert', 'Results were updated', 'Ergebnisse wurden aktualisiert', 'EXAMINATION', FALSE, TRUE, FALSE, FALSE),
('ACQUIRED', 'Acquired', 'Erworben', 'Competency was acquired', 'Kompetenz wurde erworben', 'COMPETENCY', FALSE, TRUE, FALSE, FALSE),
('RENEWED', 'Renewed', 'Erneuert', 'Item was renewed', 'Element wurde erneuert', NULL, FALSE, TRUE, FALSE, FALSE),
('EXPIRED', 'Expired', 'Abgelaufen', 'Item has expired', 'Element ist abgelaufen', NULL, FALSE, FALSE, FALSE, TRUE),
('REVOKED', 'Revoked', 'Widerrufen', 'Item was revoked', 'Element wurde widerrufen', NULL, FALSE, FALSE, FALSE, TRUE),
('ISSUED', 'Issued', 'Ausgestellt', 'Certificate was issued', 'Zertifikat wurde ausgestellt', 'CERTIFICATE', TRUE, FALSE, FALSE, FALSE),
('SUSPENDED', 'Suspended', 'Gesperrt', 'Item was suspended', 'Element wurde gesperrt', NULL, FALSE, FALSE, FALSE, TRUE),
('WITHDRAWN', 'Withdrawn', 'Entzogen', 'Item was withdrawn', 'Element wurde entzogen', NULL, FALSE, FALSE, FALSE, TRUE),
('EXTENDED', 'Extended', 'Verlängert', 'Suspension was extended', 'Sperrung wurde verlängert', 'SUSPENSION', FALSE, TRUE, FALSE, FALSE),
('LIFTED', 'Lifted', 'Aufgehoben', 'Suspension was lifted', 'Sperrung wurde aufgehoben', 'SUSPENSION', FALSE, FALSE, FALSE, TRUE),
('APPEALED', 'Appealed', 'Beschwerde eingelegt', 'Appeal was submitted', 'Beschwerde wurde eingereicht', 'SUSPENSION', FALSE, TRUE, FALSE, FALSE),
('REVIEW_COMPLETED', 'Review Completed', 'Überprüfung abgeschlossen', 'Review was completed', 'Überprüfung wurde abgeschlossen', NULL, FALSE, FALSE, FALSE, TRUE);

-- Deadline types
INSERT INTO deadline_types (code, name_en, name_de, description_en, description_de, default_warning_days, is_expiry_deadline, is_completion_deadline, is_renewal_deadline) VALUES
('EXPIRY', 'Expiry', 'Ablauf', 'Expiry deadline', 'Ablauftermin', '[30, 14, 7, 1]', TRUE, FALSE, FALSE),
('COMPLETION', 'Completion', 'Fertigstellung', 'Completion deadline', 'Fertigstellungstermin', '[14, 7, 3, 1]', FALSE, TRUE, FALSE),
('RENEWAL', 'Renewal', 'Erneuerung', 'Renewal deadline', 'Erneuerungstermin', '[60, 30, 14, 7]', FALSE, FALSE, TRUE),
('REVIEW', 'Review', 'Überprüfung', 'Review deadline', 'Überprüfungstermin', '[14, 7, 3, 1]', FALSE, TRUE, FALSE);

-- ============================================================================
-- ADD FOREIGN KEY COLUMNS TO EXISTING TABLES
-- ============================================================================

-- Action plan measures
ALTER TABLE action_plan_measures
ADD COLUMN measure_type_id INTEGER REFERENCES action_plan_measure_types(id),
ADD COLUMN dependency_type_id INTEGER REFERENCES action_plan_dependency_types(id);

-- Action plan measure attachments
ALTER TABLE action_plan_measure_attachments
ADD COLUMN file_category_id INTEGER REFERENCES file_categories(id);

-- Incident attachments
ALTER TABLE incident_attachments
ADD COLUMN file_category_id INTEGER REFERENCES file_categories(id);

-- Monitoring event criteria
ALTER TABLE monitoring_event_criteria
ADD COLUMN assessment_type_id INTEGER REFERENCES assessment_types(id);

-- Monitoring event criterion assessments
ALTER TABLE monitoring_event_criterion_assessments
ADD COLUMN pass_status_id INTEGER REFERENCES assessment_pass_statuses(id);

-- Ad hoc monitoring events
ALTER TABLE ad_hoc_monitoring_events
ADD COLUMN overall_assessment_id INTEGER REFERENCES overall_assessment_results(id);

-- Notification queue
ALTER TABLE notification_queue
ADD COLUMN status_id INTEGER REFERENCES notification_delivery_statuses(id);

-- Suspension notifications
ALTER TABLE suspension_notifications
ADD COLUMN recipient_type_id INTEGER REFERENCES notification_recipient_types(id),
ADD COLUMN delivery_status_id INTEGER REFERENCES notification_delivery_statuses(id);

-- Email delivery log
ALTER TABLE email_delivery_log
ADD COLUMN delivery_status_id INTEGER REFERENCES notification_delivery_statuses(id);

-- Workflow states
ALTER TABLE workflow_states
ADD COLUMN status_id INTEGER REFERENCES workflow_statuses(id);

-- Workflow approval steps
ALTER TABLE workflow_approval_steps
ADD COLUMN status_id INTEGER REFERENCES workflow_approval_step_statuses(id);

-- Automation rules
ALTER TABLE automation_rules
ADD COLUMN trigger_type_id INTEGER REFERENCES automation_rule_trigger_types(id),
ADD COLUMN action_type_id INTEGER REFERENCES automation_rule_action_types(id);

-- History tables - add action type columns
ALTER TABLE employee_competency_history
ADD COLUMN action_type_id INTEGER REFERENCES history_action_types(id);

ALTER TABLE certificate_history
ADD COLUMN action_type_id INTEGER REFERENCES history_action_types(id);

ALTER TABLE examination_history
ADD COLUMN action_type_id INTEGER REFERENCES history_action_types(id);

ALTER TABLE incident_history
ADD COLUMN action_type_id INTEGER REFERENCES history_action_types(id);

ALTER TABLE suspension_history
ADD COLUMN action_type_id INTEGER REFERENCES history_action_types(id);

-- Deadline tracking
ALTER TABLE deadline_tracking
ADD COLUMN deadline_type_id INTEGER REFERENCES deadline_types(id);

-- ============================================================================
-- MIGRATE EXISTING DATA FROM VARCHAR TO FOREIGN KEYS
-- ============================================================================

-- Action plan measures - measure type
UPDATE action_plan_measures SET measure_type_id = (
    SELECT id FROM action_plan_measure_types WHERE code = UPPER(action_plan_measures.measure_type)
) WHERE measure_type IS NOT NULL;

-- Action plan measures - dependency type
UPDATE action_plan_measures SET dependency_type_id = (
    SELECT id FROM action_plan_dependency_types WHERE code = UPPER(action_plan_measures.dependency_type)
) WHERE dependency_type IS NOT NULL;

-- Action plan measure attachments - file category
UPDATE action_plan_measure_attachments SET file_category_id = (
    SELECT id FROM file_categories WHERE code = UPPER(action_plan_measure_attachments.file_category)
) WHERE file_category IS NOT NULL;

-- Incident attachments - file category
UPDATE incident_attachments SET file_category_id = (
    SELECT id FROM file_categories WHERE code = UPPER(incident_attachments.file_category)
) WHERE file_category IS NOT NULL;

-- Monitoring event criteria - assessment type
UPDATE monitoring_event_criteria SET assessment_type_id = (
    SELECT id FROM assessment_types WHERE code = UPPER(monitoring_event_criteria.assessment_type)
) WHERE assessment_type IS NOT NULL;

-- Monitoring event criterion assessments - pass status
UPDATE monitoring_event_criterion_assessments SET pass_status_id = (
    SELECT id FROM assessment_pass_statuses WHERE code = UPPER(monitoring_event_criterion_assessments.pass_status)
) WHERE pass_status IS NOT NULL;

-- Ad hoc monitoring events - overall assessment
UPDATE ad_hoc_monitoring_events SET overall_assessment_id = (
    SELECT id FROM overall_assessment_results WHERE code = UPPER(ad_hoc_monitoring_events.overall_assessment)
) WHERE overall_assessment IS NOT NULL;

-- Notification queue - status
UPDATE notification_queue SET status_id = (
    SELECT id FROM notification_delivery_statuses WHERE code = UPPER(notification_queue.status)
) WHERE status IS NOT NULL;

-- Suspension notifications - recipient type
UPDATE suspension_notifications SET recipient_type_id = (
    SELECT id FROM notification_recipient_types WHERE code = UPPER(suspension_notifications.recipient_type)
) WHERE recipient_type IS NOT NULL;

-- Suspension notifications - delivery status
UPDATE suspension_notifications SET delivery_status_id = (
    SELECT id FROM notification_delivery_statuses WHERE code = UPPER(suspension_notifications.delivery_status)
) WHERE delivery_status IS NOT NULL;

-- Email delivery log - delivery status
UPDATE email_delivery_log SET delivery_status_id = (
    SELECT id FROM notification_delivery_statuses WHERE code = UPPER(email_delivery_log.delivery_status)
) WHERE delivery_status IS NOT NULL;

-- Workflow states - status
UPDATE workflow_states SET status_id = (
    SELECT id FROM workflow_statuses WHERE code = UPPER(workflow_states.status)
) WHERE status IS NOT NULL;

-- Workflow approval steps - status
UPDATE workflow_approval_steps SET status_id = (
    SELECT id FROM workflow_approval_step_statuses WHERE code = UPPER(workflow_approval_steps.status)
) WHERE status IS NOT NULL;

-- Automation rules - trigger type
UPDATE automation_rules SET trigger_type_id = (
    SELECT id FROM automation_rule_trigger_types WHERE code = UPPER(automation_rules.trigger_type)
) WHERE trigger_type IS NOT NULL;

-- Automation rules - action type
UPDATE automation_rules SET action_type_id = (
    SELECT id FROM automation_rule_action_types WHERE code = UPPER(automation_rules.action_type)
) WHERE action_type IS NOT NULL;

-- History tables - migrate action types
UPDATE employee_competency_history SET action_type_id = (
    SELECT id FROM history_action_types WHERE code = UPPER(employee_competency_history.action_type)
) WHERE action_type IS NOT NULL;

UPDATE certificate_history SET action_type_id = (
    SELECT id FROM history_action_types WHERE code = UPPER(certificate_history.action_type)
) WHERE action_type IS NOT NULL;

UPDATE examination_history SET action_type_id = (
    SELECT id FROM history_action_types WHERE code = UPPER(examination_history.action_type)
) WHERE action_type IS NOT NULL;

UPDATE incident_history SET action_type_id = (
    SELECT id FROM history_action_types WHERE code = UPPER(incident_history.action_type)
) WHERE action_type IS NOT NULL;

UPDATE suspension_history SET action_type_id = (
    SELECT id FROM history_action_types WHERE code = UPPER(suspension_history.action_type)
) WHERE action_type IS NOT NULL;

-- Deadline tracking - deadline type
UPDATE deadline_tracking SET deadline_type_id = (
    SELECT id FROM deadline_types WHERE code = UPPER(deadline_tracking.deadline_type)
) WHERE deadline_type IS NOT NULL;

-- ============================================================================
-- DROP OLD VARCHAR COLUMNS
-- ============================================================================

-- Action plan measures
ALTER TABLE action_plan_measures DROP COLUMN IF EXISTS measure_type;
ALTER TABLE action_plan_measures DROP COLUMN IF EXISTS dependency_type;

-- Action plan measure attachments
ALTER TABLE action_plan_measure_attachments DROP COLUMN IF EXISTS file_category;

-- Incident attachments
ALTER TABLE incident_attachments DROP COLUMN IF EXISTS file_category;

-- Monitoring event criteria
ALTER TABLE monitoring_event_criteria DROP COLUMN IF EXISTS assessment_type;

-- Monitoring event criterion assessments
ALTER TABLE monitoring_event_criterion_assessments DROP COLUMN IF EXISTS pass_status;

-- Ad hoc monitoring events
ALTER TABLE ad_hoc_monitoring_events DROP COLUMN IF EXISTS overall_assessment;

-- Notification queue
ALTER TABLE notification_queue DROP COLUMN IF EXISTS status;

-- Suspension notifications
ALTER TABLE suspension_notifications DROP COLUMN IF EXISTS recipient_type;
ALTER TABLE suspension_notifications DROP COLUMN IF EXISTS delivery_status;

-- Email delivery log
ALTER TABLE email_delivery_log DROP COLUMN IF EXISTS delivery_status;

-- Workflow states
ALTER TABLE workflow_states DROP COLUMN IF EXISTS status;

-- Workflow approval steps
ALTER TABLE workflow_approval_steps DROP COLUMN IF EXISTS status;

-- Automation rules
ALTER TABLE automation_rules DROP COLUMN IF EXISTS trigger_type;
ALTER TABLE automation_rules DROP COLUMN IF EXISTS action_type;

-- History tables
ALTER TABLE employee_competency_history DROP COLUMN IF EXISTS action_type;
ALTER TABLE certificate_history DROP COLUMN IF EXISTS action_type;
ALTER TABLE examination_history DROP COLUMN IF EXISTS action_type;
ALTER TABLE incident_history DROP COLUMN IF EXISTS action_type;
ALTER TABLE suspension_history DROP COLUMN IF EXISTS action_type;

-- Deadline tracking
ALTER TABLE deadline_tracking DROP COLUMN IF EXISTS deadline_type;

-- ============================================================================
-- ADD NOT NULL CONSTRAINTS TO REQUIRED FOREIGN KEYS
-- ============================================================================

-- Set default values for required foreign keys where NULL
UPDATE monitoring_event_criteria SET assessment_type_id = (SELECT id FROM assessment_types WHERE code = 'NUMERIC') WHERE assessment_type_id IS NULL;
UPDATE notification_queue SET status_id = (SELECT id FROM notification_delivery_statuses WHERE code = 'PENDING') WHERE status_id IS NULL;
UPDATE workflow_states SET status_id = (SELECT id FROM workflow_statuses WHERE code = 'DRAFT') WHERE status_id IS NULL;
UPDATE workflow_approval_steps SET status_id = (SELECT id FROM workflow_approval_step_statuses WHERE code = 'PENDING') WHERE status_id IS NULL;
UPDATE automation_rules SET trigger_type_id = (SELECT id FROM automation_rule_trigger_types WHERE code = 'MANUAL') WHERE trigger_type_id IS NULL;
UPDATE automation_rules SET action_type_id = (SELECT id FROM automation_rule_action_types WHERE code = 'NOTIFICATION') WHERE action_type_id IS NULL;
UPDATE deadline_tracking SET deadline_type_id = (SELECT id FROM deadline_types WHERE code = 'EXPIRY') WHERE deadline_type_id IS NULL;

-- Add NOT NULL constraints to critical foreign keys
ALTER TABLE monitoring_event_criteria ALTER COLUMN assessment_type_id SET NOT NULL;
ALTER TABLE notification_queue ALTER COLUMN status_id SET NOT NULL;
ALTER TABLE workflow_states ALTER COLUMN status_id SET NOT NULL;
ALTER TABLE workflow_approval_steps ALTER COLUMN status_id SET NOT NULL;
ALTER TABLE automation_rules ALTER COLUMN trigger_type_id SET NOT NULL;
ALTER TABLE automation_rules ALTER COLUMN action_type_id SET NOT NULL;
ALTER TABLE deadline_tracking ALTER COLUMN deadline_type_id SET NOT NULL;

-- ============================================================================
-- CREATE INDEXES FOR NEW ENUMERATION TABLES AND FOREIGN KEYS
-- ============================================================================

-- Enumeration table indexes
CREATE INDEX idx_action_plan_measure_types_code ON action_plan_measure_types(code);
CREATE INDEX idx_action_plan_measure_types_active ON action_plan_measure_types(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_action_plan_dependency_types_code ON action_plan_dependency_types(code);
CREATE INDEX idx_action_plan_dependency_types_active ON action_plan_dependency_types(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_file_categories_code ON file_categories(code);
CREATE INDEX idx_file_categories_active ON file_categories(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_assessment_types_code ON assessment_types(code);
CREATE INDEX idx_assessment_types_active ON assessment_types(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_overall_assessment_results_code ON overall_assessment_results(code);
CREATE INDEX idx_overall_assessment_results_active ON overall_assessment_results(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_notification_delivery_statuses_code ON notification_delivery_statuses(code);
CREATE INDEX idx_notification_delivery_statuses_active ON notification_delivery_statuses(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_notification_recipient_types_code ON notification_recipient_types(code);
CREATE INDEX idx_notification_recipient_types_active ON notification_recipient_types(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_workflow_statuses_code ON workflow_statuses(code);
CREATE INDEX idx_workflow_statuses_active ON workflow_statuses(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_workflow_approval_step_statuses_code ON workflow_approval_step_statuses(code);
CREATE INDEX idx_workflow_approval_step_statuses_active ON workflow_approval_step_statuses(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_automation_rule_trigger_types_code ON automation_rule_trigger_types(code);
CREATE INDEX idx_automation_rule_trigger_types_active ON automation_rule_trigger_types(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_automation_rule_action_types_code ON automation_rule_action_types(code);
CREATE INDEX idx_automation_rule_action_types_active ON automation_rule_action_types(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_history_action_types_code ON history_action_types(code);
CREATE INDEX idx_history_action_types_active ON history_action_types(is_active) WHERE is_active = TRUE;

CREATE INDEX idx_deadline_types_code ON deadline_types(code);
CREATE INDEX idx_deadline_types_active ON deadline_types(is_active) WHERE is_active = TRUE;

-- Foreign key indexes
CREATE INDEX idx_action_plan_measures_measure_type ON action_plan_measures(measure_type_id);
CREATE INDEX idx_action_plan_measures_dependency_type ON action_plan_measures(dependency_type_id);
CREATE INDEX idx_action_plan_measure_attachments_file_category ON action_plan_measure_attachments(file_category_id);
CREATE INDEX idx_incident_attachments_file_category ON incident_attachments(file_category_id);
CREATE INDEX idx_monitoring_event_criteria_assessment_type ON monitoring_event_criteria(assessment_type_id);
CREATE INDEX idx_monitoring_event_criterion_assessments_pass_status ON monitoring_event_criterion_assessments(pass_status_id);
CREATE INDEX idx_ad_hoc_monitoring_events_overall_assessment ON ad_hoc_monitoring_events(overall_assessment_id);
CREATE INDEX idx_notification_queue_status ON notification_queue(status_id);
CREATE INDEX idx_suspension_notifications_recipient_type ON suspension_notifications(recipient_type_id);
CREATE INDEX idx_suspension_notifications_delivery_status ON suspension_notifications(delivery_status_id);
CREATE INDEX idx_email_delivery_log_delivery_status ON email_delivery_log(delivery_status_id);
CREATE INDEX idx_workflow_states_status ON workflow_states(status_id);
CREATE INDEX idx_workflow_approval_steps_status ON workflow_approval_steps(status_id);
CREATE INDEX idx_automation_rules_trigger_type ON automation_rules(trigger_type_id);
CREATE INDEX idx_automation_rules_action_type ON automation_rules(action_type_id);
CREATE INDEX idx_employee_competency_history_action_type ON employee_competency_history(action_type_id);
CREATE INDEX idx_certificate_history_action_type ON certificate_history(action_type_id);
CREATE INDEX idx_examination_history_action_type ON examination_history(action_type_id);
CREATE INDEX idx_incident_history_action_type ON incident_history(action_type_id);
CREATE INDEX idx_suspension_history_action_type ON suspension_history(action_type_id);
CREATE INDEX idx_deadline_tracking_deadline_type ON deadline_tracking(deadline_type_id);

-- ============================================================================
-- ADD TRIGGERS FOR UPDATED_AT ON NEW ENUMERATION TABLES
-- ============================================================================

CREATE TRIGGER update_action_plan_measure_types_updated_at BEFORE UPDATE ON action_plan_measure_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_action_plan_dependency_types_updated_at BEFORE UPDATE ON action_plan_dependency_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_file_categories_updated_at BEFORE UPDATE ON file_categories FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_assessment_types_updated_at BEFORE UPDATE ON assessment_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_overall_assessment_results_updated_at BEFORE UPDATE ON overall_assessment_results FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_notification_delivery_statuses_updated_at BEFORE UPDATE ON notification_delivery_statuses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_notification_recipient_types_updated_at BEFORE UPDATE ON notification_recipient_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_workflow_statuses_updated_at BEFORE UPDATE ON workflow_statuses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_workflow_approval_step_statuses_updated_at BEFORE UPDATE ON workflow_approval_step_statuses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_automation_rule_trigger_types_updated_at BEFORE UPDATE ON automation_rule_trigger_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_automation_rule_action_types_updated_at BEFORE UPDATE ON automation_rule_action_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_history_action_types_updated_at BEFORE UPDATE ON history_action_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_deadline_types_updated_at BEFORE UPDATE ON deadline_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- ============================================================================
-- UPDATE TABLE COMMENTS TO REFLECT SCHEMA CHANGES
-- ============================================================================

COMMENT ON COLUMN action_plan_measures.measure_type_id IS 'Type of action plan measure (FK to action_plan_measure_types)';
COMMENT ON COLUMN action_plan_measures.dependency_type_id IS 'Dependency type for measure ordering (FK to action_plan_dependency_types)';
COMMENT ON COLUMN action_plan_measure_attachments.file_category_id IS 'File category (FK to file_categories)';
COMMENT ON COLUMN incident_attachments.file_category_id IS 'File category (FK to file_categories)';
COMMENT ON COLUMN monitoring_event_criteria.assessment_type_id IS 'Assessment type for this criterion (FK to assessment_types)';
COMMENT ON COLUMN monitoring_event_criterion_assessments.pass_status_id IS 'Pass/fail status (FK to assessment_pass_statuses)';
COMMENT ON COLUMN ad_hoc_monitoring_events.overall_assessment_id IS 'Overall assessment result (FK to overall_assessment_results)';
COMMENT ON COLUMN notification_queue.status_id IS 'Notification delivery status (FK to notification_delivery_statuses)';
COMMENT ON COLUMN suspension_notifications.recipient_type_id IS 'Recipient type (FK to notification_recipient_types)';
COMMENT ON COLUMN suspension_notifications.delivery_status_id IS 'Delivery status (FK to notification_delivery_statuses)';
COMMENT ON COLUMN email_delivery_log.delivery_status_id IS 'Email delivery status (FK to notification_delivery_statuses)';
COMMENT ON COLUMN workflow_states.status_id IS 'Workflow status (FK to workflow_statuses)';
COMMENT ON COLUMN workflow_approval_steps.status_id IS 'Approval step status (FK to workflow_approval_step_statuses)';
COMMENT ON COLUMN automation_rules.trigger_type_id IS 'Trigger type (FK to automation_rule_trigger_types)';
COMMENT ON COLUMN automation_rules.action_type_id IS 'Action type (FK to automation_rule_action_types)';
COMMENT ON COLUMN employee_competency_history.action_type_id IS 'History action type (FK to history_action_types)';
COMMENT ON COLUMN certificate_history.action_type_id IS 'History action type (FK to history_action_types)';
COMMENT ON COLUMN examination_history.action_type_id IS 'History action type (FK to history_action_types)';
COMMENT ON COLUMN incident_history.action_type_id IS 'History action type (FK to history_action_types)';
COMMENT ON COLUMN suspension_history.action_type_id IS 'History action type (FK to history_action_types)';
COMMENT ON COLUMN deadline_tracking.deadline_type_id IS 'Deadline type (FK to deadline_types)';

-- Reset search path
SET search_path TO public;