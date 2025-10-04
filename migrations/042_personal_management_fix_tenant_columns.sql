-- Personal Management Module - Fix Tenant ID Columns
-- This migration removes tenant_id columns since each tenant has separate database instances
-- Table comments indicate this is for Personal Management module

SET client_min_messages = WARNING;
SET search_path TO railml_personal_management, public;

-- ============================================================================
-- REMOVE TENANT_ID COLUMNS (Each tenant has separate database)
-- ============================================================================

-- Remove tenant_id from employees table
ALTER TABLE employees DROP COLUMN IF EXISTS tenant_id;

-- Remove tenant_id from operating_units table
ALTER TABLE operating_units DROP COLUMN IF EXISTS tenant_id;

-- Remove any indexes that were created on tenant_id columns
DROP INDEX IF EXISTS idx_employees_tenant;
DROP INDEX IF EXISTS idx_operating_units_tenant;

-- ============================================================================
-- UPDATE TABLE COMMENTS TO CLARIFY TENANT SEPARATION
-- ============================================================================

COMMENT ON TABLE employees IS 'Personal Management: Employee master data with personal and employment information (separate database per tenant)';
COMMENT ON TABLE operating_units IS 'Personal Management: Operating units (Betriebsteile) within the organization (separate database per tenant)';

-- ============================================================================
-- ADD MISSING ENUMERATION LOOKUP TABLES
-- ============================================================================

-- EIU/EVU entities for train driver assignments
CREATE TABLE eiu_entities (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(200) NOT NULL,
    name_de VARCHAR(200),
    description_en TEXT,
    description_de TEXT,
    contact_email VARCHAR(255),
    contact_phone VARCHAR(50),
    address_street VARCHAR(200),
    address_city VARCHAR(100),
    address_postal_code VARCHAR(20),
    address_country VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE eiu_entities IS 'Personal Management: Railway Infrastructure Undertaking (EIU) entities for train driver assignments';

CREATE TABLE evu_entities (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(200) NOT NULL,
    name_de VARCHAR(200),
    description_en TEXT,
    description_de TEXT,
    contact_email VARCHAR(255),
    contact_phone VARCHAR(50),
    address_street VARCHAR(200),
    address_city VARCHAR(100),
    address_postal_code VARCHAR(20),
    address_country VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE evu_entities IS 'Personal Management: Railway Undertaking (EVU) entities for train driver assignments';

-- Department lookup table
CREATE TABLE departments (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(200) NOT NULL,
    name_de VARCHAR(200),
    description_en TEXT,
    description_de TEXT,
    parent_department_id INTEGER REFERENCES departments(id),
    manager_employee_id BIGINT REFERENCES employees(id),
    cost_center VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE departments IS 'Personal Management: Organizational departments with hierarchy and cost centers';

-- System roles for monitoring assignments
CREATE TABLE system_roles (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    permissions JSONB, -- Permissions configuration
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE system_roles IS 'Personal Management: System roles for monitoring event assignments and permissions';

-- Notification types
CREATE TABLE notification_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    default_template_en TEXT,
    default_template_de TEXT,
    is_email_enabled BOOLEAN DEFAULT TRUE,
    is_in_app_enabled BOOLEAN DEFAULT TRUE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE notification_types IS 'Personal Management: Types of notifications with default templates';

-- ============================================================================
-- POPULATE BASIC DATA
-- ============================================================================

-- Insert basic departments
INSERT INTO departments (code, name_en, name_de, description_en, description_de) VALUES
('OPERATIONS', 'Operations', 'Betrieb', 'Train operations department', 'Zugbetrieb-Abteilung'),
('MAINTENANCE', 'Maintenance', 'Wartung', 'Maintenance department', 'Wartungs-Abteilung'),
('SAFETY', 'Safety & Quality', 'Sicherheit & Qualität', 'Safety and quality assurance', 'Sicherheit und Qualitätssicherung'),
('HR', 'Human Resources', 'Personalwesen', 'Human resources department', 'Personalabteilung'),
('ADMIN', 'Administration', 'Verwaltung', 'Administrative department', 'Verwaltungsabteilung');

-- Insert basic system roles
INSERT INTO system_roles (code, name_en, name_de, description_en, description_de) VALUES
('SUPERVISOR', 'Supervisor', 'Vorgesetzter', 'Supervisory role for monitoring events', 'Vorgesetzte Rolle für Überwachungsevents'),
('TRAINER', 'Trainer', 'Ausbilder', 'Training and assessment role', 'Ausbildungs- und Bewertungsrolle'),
('SAFETY_OFFICER', 'Safety Officer', 'Sicherheitsbeauftragte', 'Safety assessment and monitoring', 'Sicherheitsbewertung und -überwachung'),
('HR_MANAGER', 'HR Manager', 'Personalleiter', 'Human resources management role', 'Personalmanagement-Rolle'),
('MEDICAL_OFFICER', 'Medical Officer', 'Betriebsarzt', 'Medical examination oversight', 'Betriebsärztliche Überwachung');

-- Insert notification types
INSERT INTO notification_types (code, name_en, name_de, description_en, description_de, default_template_en, default_template_de) VALUES
('MEDICAL_EXPIRY_WARNING', 'Medical Certificate Expiry Warning', 'Warnung vor Ablauf der Gesundheitszeugnis', 'Warning before medical certificate expires', 'Warnung vor Ablauf des Gesundheitszeugnisses',
 'Your medical certificate for {function_name} will expire on {expiry_date}. Please schedule a renewal examination.',
 'Ihr Gesundheitszeugnis für {function_name} läuft am {expiry_date} ab. Bitte vereinbaren Sie einen Termin zur Erneuerung.'),
('COMPETENCY_EXPIRY_WARNING', 'Competency Expiry Warning', 'Warnung vor Ablauf der Kompetenz', 'Warning before competency expires', 'Warnung vor Ablauf der Kompetenz',
 'Your competency {competency_name} will expire on {expiry_date}. Please arrange for renewal.',
 'Ihre Kompetenz {competency_name} läuft am {expiry_date} ab. Bitte veranlassen Sie die Erneuerung.'),
('SUSPENSION_NOTICE', 'Function Suspension Notice', 'Mitteilung über Funktionssperre', 'Notice of function suspension', 'Mitteilung über Funktionssperre',
 'Your function {function_name} has been suspended due to: {reason}. Contact your supervisor for details.',
 'Ihre Funktion {function_name} wurde gesperrt aufgrund von: {reason}. Kontaktieren Sie Ihren Vorgesetzten für Details.'),
('ACTION_PLAN_ASSIGNED', 'Action Plan Assigned', 'Aktionsplan zugewiesen', 'Notification of action plan assignment', 'Benachrichtigung über Aktionsplan-Zuweisung',
 'You have been assigned action plan: {plan_title}. Due date: {due_date}.',
 'Ihnen wurde der Aktionsplan zugewiesen: {plan_title}. Fälligkeitsdatum: {due_date}.'),
('MONITORING_EVENT_SCHEDULED', 'Monitoring Event Scheduled', 'Überwachungsevent geplant', 'Notification of scheduled monitoring event', 'Benachrichtigung über geplantes Überwachungsevent',
 'A monitoring event {event_name} has been scheduled for {scheduled_date}.',
 'Ein Überwachungsevent {event_name} wurde für {scheduled_date} geplant.');

-- ============================================================================
-- UPDATE EXISTING TABLES TO REFERENCE NEW ENTITIES
-- ============================================================================

-- Add references to EIU/EVU entities in train driver licenses
ALTER TABLE train_driver_licenses
ADD COLUMN eiu_entity_id INTEGER REFERENCES eiu_entities(id),
ADD COLUMN evu_entity_id INTEGER REFERENCES evu_entities(id);

-- Update existing columns to be references instead of text
-- Note: This would need data migration in a real scenario
COMMENT ON COLUMN train_driver_licenses.eiu_assignment IS 'DEPRECATED: Use eiu_entity_id instead';
COMMENT ON COLUMN train_driver_licenses.evu_assignment IS 'DEPRECATED: Use evu_entity_id instead';

-- Add department reference to employees
ALTER TABLE employees ADD COLUMN department_id INTEGER REFERENCES departments(id);

-- Add department reference to operating units
ALTER TABLE operating_units ADD COLUMN parent_department_id INTEGER REFERENCES departments(id);

-- ============================================================================
-- CREATE INDEXES FOR NEW TABLES
-- ============================================================================

-- EIU entities indexes
CREATE INDEX idx_eiu_entities_code ON eiu_entities(code);
CREATE INDEX idx_eiu_entities_active ON eiu_entities(is_active) WHERE is_active = TRUE;

-- EVU entities indexes
CREATE INDEX idx_evu_entities_code ON evu_entities(code);
CREATE INDEX idx_evu_entities_active ON evu_entities(is_active) WHERE is_active = TRUE;

-- Departments indexes
CREATE INDEX idx_departments_code ON departments(code);
CREATE INDEX idx_departments_parent ON departments(parent_department_id);
CREATE INDEX idx_departments_manager ON departments(manager_employee_id);
CREATE INDEX idx_departments_active ON departments(is_active) WHERE is_active = TRUE;

-- System roles indexes
CREATE INDEX idx_system_roles_code ON system_roles(code);
CREATE INDEX idx_system_roles_active ON system_roles(is_active) WHERE is_active = TRUE;

-- Notification types indexes
CREATE INDEX idx_notification_types_code ON notification_types(code);
CREATE INDEX idx_notification_types_active ON notification_types(is_active) WHERE is_active = TRUE;

-- New foreign key indexes
CREATE INDEX idx_train_driver_licenses_eiu ON train_driver_licenses(eiu_entity_id);
CREATE INDEX idx_train_driver_licenses_evu ON train_driver_licenses(evu_entity_id);
CREATE INDEX idx_employees_department ON employees(department_id);
CREATE INDEX idx_operating_units_department ON operating_units(parent_department_id);

-- ============================================================================
-- TRIGGERS FOR UPDATED_AT
-- ============================================================================

CREATE TRIGGER update_eiu_entities_updated_at BEFORE UPDATE ON eiu_entities FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_evu_entities_updated_at BEFORE UPDATE ON evu_entities FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_departments_updated_at BEFORE UPDATE ON departments FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_system_roles_updated_at BEFORE UPDATE ON system_roles FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_notification_types_updated_at BEFORE UPDATE ON notification_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- Reset search path
SET search_path TO public;