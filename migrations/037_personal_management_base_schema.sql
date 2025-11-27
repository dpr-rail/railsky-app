-- Personal Management Module - Base Schema and Enumerations
-- This migration creates the foundational schema for Personal Management
-- Table comments indicate this is for Personal Management module

SET client_min_messages = WARNING;

-- ============================================================================
-- CREATE SCHEMA
-- ============================================================================

CREATE SCHEMA IF NOT EXISTS railml_personal_management;
SET search_path TO railml_personal_management, public;

-- ============================================================================
-- BASE ENUMERATION LOOKUP TABLES
-- ============================================================================

-- Nationality lookup table
CREATE TABLE nationalities (
    id SERIAL PRIMARY KEY,
    code VARCHAR(3) NOT NULL UNIQUE, -- ISO 3166-1 alpha-3
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE nationalities IS 'Personal Management: Lookup table for employee nationalities';

-- Gender enumeration
CREATE TABLE genders (
    id SERIAL PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    name_en VARCHAR(50) NOT NULL,
    name_de VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE genders IS 'Personal Management: Gender enumeration lookup table';

-- Employee status enumeration
CREATE TABLE employee_statuses (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    is_archived BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE employee_statuses IS 'Personal Management: Employee status enumeration (active, inactive, archived, etc.)';

-- Function category enumeration
CREATE TABLE function_categories (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE function_categories IS 'Personal Management: Categories for employee functions (operations, maintenance, administration, etc.)';

-- Medical examination types
CREATE TABLE medical_examination_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE medical_examination_types IS 'Personal Management: Types of medical examinations (G25, G37, psychological, etc.)';

-- Medical examination results
CREATE TABLE medical_examination_results (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(50) NOT NULL,
    name_de VARCHAR(50),
    is_passing BOOLEAN DEFAULT FALSE,
    color_code VARCHAR(7), -- Hex color code
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE medical_examination_results IS 'Personal Management: Medical examination results (passed, failed, restricted, pending)';

-- Competency types hierarchy
CREATE TABLE competency_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    parent_id INTEGER REFERENCES competency_types(id),
    hierarchy_level INTEGER DEFAULT 0,
    max_validity_months INTEGER, -- Maximum validity in months
    is_auto_assigned BOOLEAN DEFAULT FALSE, -- Can be auto-assigned through roles
    requires_certificate BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE competency_types IS 'Personal Management: Hierarchical competency types with validity and assignment rules';

-- Certificate areas (Infrastructure/Vehicles)
CREATE TABLE certificate_areas (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE certificate_areas IS 'Personal Management: Areas for additional certificates (Infrastructure, Vehicles, etc.)';

-- Train driver certificate classes
CREATE TABLE train_driver_certificate_classes (
    id SERIAL PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE, -- A, B, B1, B2
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE train_driver_certificate_classes IS 'Personal Management: Train driver certificate classes (A, B, B1, B2)';

-- Certificate statuses
CREATE TABLE certificate_statuses (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(50) NOT NULL,
    name_de VARCHAR(50),
    is_valid BOOLEAN DEFAULT TRUE,
    color_code VARCHAR(7), -- Hex color code
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE certificate_statuses IS 'Personal Management: Certificate statuses (active, suspended, withdrawn, expired)';

-- Incident categories (CSM ASLP)
CREATE TABLE incident_categories (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    csm_aslp_code VARCHAR(20), -- CSM ASLP category code
    is_customizable BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE incident_categories IS 'Personal Management: Incident categories based on CSM ASLP with custom extensions';

-- Responsibility levels for incident involvement
CREATE TABLE responsibility_levels (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    severity_weight INTEGER DEFAULT 0, -- For sorting/filtering
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE responsibility_levels IS 'Personal Management: Levels of responsibility in incidents (primary, secondary, witness, etc.)';

-- Suspension reasons
CREATE TABLE suspension_reasons (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    requires_notification BOOLEAN DEFAULT FALSE,
    is_configurable BOOLEAN DEFAULT TRUE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE suspension_reasons IS 'Personal Management: Configurable reasons for function suspensions';

-- Action plan measure statuses
CREATE TABLE action_plan_measure_statuses (
    id SERIAL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(50) NOT NULL,
    name_de VARCHAR(50),
    is_completed BOOLEAN DEFAULT FALSE,
    is_cancelled BOOLEAN DEFAULT FALSE,
    color_code VARCHAR(7), -- Hex color code
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE action_plan_measure_statuses IS 'Personal Management: Status enumeration for action plan measures';

-- Monitoring event types
CREATE TABLE monitoring_event_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,
    is_ad_hoc BOOLEAN DEFAULT FALSE, -- Can be added ad-hoc
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE monitoring_event_types IS 'Personal Management: Types of monitoring events in cycles';

-- ============================================================================
-- POPULATE BASIC ENUMERATION DATA
-- ============================================================================

-- Insert basic genders
INSERT INTO genders (code, name_en, name_de) VALUES
('MALE', 'Male', 'Männlich'),
('FEMALE', 'Female', 'Weiblich'),
('DIVERSE', 'Diverse', 'Divers'),
('NOT_SPECIFIED', 'Not Specified', 'Nicht angegeben');

-- Insert basic employee statuses
INSERT INTO employee_statuses (code, name_en, name_de, is_archived) VALUES
('ACTIVE', 'Active', 'Aktiv', FALSE),
('INACTIVE', 'Inactive', 'Inaktiv', FALSE),
('SUSPENDED', 'Suspended', 'Gesperrt', FALSE),
('TERMINATED', 'Terminated', 'Gekündigt', FALSE),
('ARCHIVED', 'Archived', 'Archiviert', TRUE);

-- Insert basic function categories
INSERT INTO function_categories (code, name_en, name_de, description_en, description_de) VALUES
('TRAIN_OPERATIONS', 'Train Operations', 'Zugbetrieb', 'Functions related to train operations', 'Funktionen im Zugbetrieb'),
('INFRASTRUCTURE', 'Infrastructure', 'Infrastruktur', 'Infrastructure maintenance and operations', 'Infrastruktur-Wartung und -Betrieb'),
('CUSTOMER_SERVICE', 'Customer Service', 'Kundenservice', 'Customer-facing roles', 'Kundenbezogene Rollen'),
('MAINTENANCE', 'Maintenance', 'Wartung', 'Equipment and facility maintenance', 'Fahrzeug- und Anlagenwartung'),
('ADMINISTRATION', 'Administration', 'Verwaltung', 'Administrative functions', 'Verwaltungsfunktionen'),
('SAFETY', 'Safety', 'Sicherheit', 'Safety-related functions', 'Sicherheitsbezogene Funktionen');

-- Insert basic medical examination results
INSERT INTO medical_examination_results (code, name_en, name_de, is_passing, color_code) VALUES
('PASSED', 'Passed', 'Bestanden', TRUE, '#28a745'),
('FAILED', 'Failed', 'Nicht bestanden', FALSE, '#dc3545'),
('RESTRICTED', 'Restricted', 'Eingeschränkt', TRUE, '#ffc107'),
('PENDING', 'Pending', 'Ausstehend', FALSE, '#6c757d'),
('EXPIRED', 'Expired', 'Abgelaufen', FALSE, '#fd7e14');

-- Insert certificate areas
INSERT INTO certificate_areas (code, name_en, name_de, description_en, description_de) VALUES
('INFRASTRUCTURE', 'Infrastructure', 'Infrastruktur', 'Infrastructure-related certificates', 'Infrastrukturbezogene Zertifikate'),
('VEHICLES', 'Vehicles', 'Fahrzeuge', 'Vehicle-related certificates', 'Fahrzeugbezogene Zertifikate'),
('ROLLING_STOCK', 'Rolling Stock', 'Rollmaterial', 'Rolling stock certificates', 'Rollmaterial-Zertifikate'),
('SIGNALS', 'Signals', 'Signale', 'Signal system certificates', 'Signalsystem-Zertifikate');

-- Insert train driver certificate classes
INSERT INTO train_driver_certificate_classes (code, name_en, name_de, description_en, description_de) VALUES
('A', 'Class A', 'Klasse A', 'Shunting operations', 'Rangierfahrten'),
('B', 'Class B', 'Klasse B', 'Passenger and freight trains', 'Personen- und Güterzüge'),
('B1', 'Class B1', 'Klasse B1', 'Regional passenger trains', 'Regionale Personenzüge'),
('B2', 'Class B2', 'Klasse B2', 'High-speed and long-distance trains', 'Hochgeschwindigkeits- und Fernverkehrszüge');

-- Insert certificate statuses
INSERT INTO certificate_statuses (code, name_en, name_de, is_valid, color_code) VALUES
('ACTIVE', 'Active', 'Aktiv', TRUE, '#28a745'),
('SUSPENDED', 'Suspended', 'Gesperrt', FALSE, '#ffc107'),
('WITHDRAWN', 'Withdrawn', 'Entzogen', FALSE, '#dc3545'),
('EXPIRED', 'Expired', 'Abgelaufen', FALSE, '#fd7e14'),
('PENDING', 'Pending', 'Ausstehend', FALSE, '#6c757d');

-- Insert responsibility levels
INSERT INTO responsibility_levels (code, name_en, name_de, description_en, description_de, severity_weight) VALUES
('PRIMARY', 'Primary Responsibility', 'Hauptverantwortung', 'Primary responsible party', 'Hauptverantwortlicher', 100),
('SECONDARY', 'Secondary Responsibility', 'Mitverantwortung', 'Secondary responsible party', 'Mitverantwortlicher', 75),
('CONTRIBUTING', 'Contributing Factor', 'Beitragender Faktor', 'Contributing to the incident', 'Beitragend zum Ereignis', 50),
('WITNESS', 'Witness', 'Zeuge', 'Witnessed the incident', 'Zeuge des Ereignisses', 25),
('INVOLVED', 'Involved', 'Beteiligt', 'Involved but not responsible', 'Beteiligt aber nicht verantwortlich', 10);

-- Insert action plan measure statuses
INSERT INTO action_plan_measure_statuses (code, name_en, name_de, is_completed, is_cancelled, color_code, sort_order) VALUES
('NECESSARY', 'Necessary', 'Erforderlich', FALSE, FALSE, '#dc3545', 1),
('PLANNED', 'Planned', 'Geplant', FALSE, FALSE, '#ffc107', 2),
('IN_PROGRESS', 'In Progress', 'In Bearbeitung', FALSE, FALSE, '#17a2b8', 3),
('COMPLETED', 'Completed', 'Erledigt', TRUE, FALSE, '#28a745', 4),
('CANCELLED', 'Cancelled', 'Storniert', FALSE, TRUE, '#6c757d', 5);

-- ============================================================================
-- CREATE INDEXES FOR PERFORMANCE
-- ============================================================================

-- Nationality indexes
CREATE INDEX idx_nationalities_code ON nationalities(code);
CREATE INDEX idx_nationalities_active ON nationalities(is_active) WHERE is_active = TRUE;

-- Gender indexes
CREATE INDEX idx_genders_code ON genders(code);
CREATE INDEX idx_genders_active ON genders(is_active) WHERE is_active = TRUE;

-- Employee status indexes
CREATE INDEX idx_employee_statuses_code ON employee_statuses(code);
CREATE INDEX idx_employee_statuses_active ON employee_statuses(is_active) WHERE is_active = TRUE;

-- Function category indexes
CREATE INDEX idx_function_categories_code ON function_categories(code);
CREATE INDEX idx_function_categories_active ON function_categories(is_active) WHERE is_active = TRUE;

-- Competency type indexes
CREATE INDEX idx_competency_types_code ON competency_types(code);
CREATE INDEX idx_competency_types_parent ON competency_types(parent_id);
CREATE INDEX idx_competency_types_hierarchy ON competency_types(hierarchy_level);
CREATE INDEX idx_competency_types_active ON competency_types(is_active) WHERE is_active = TRUE;

-- Certificate area indexes
CREATE INDEX idx_certificate_areas_code ON certificate_areas(code);
CREATE INDEX idx_certificate_areas_active ON certificate_areas(is_active) WHERE is_active = TRUE;

-- Medical examination type indexes
CREATE INDEX idx_medical_exam_types_code ON medical_examination_types(code);
CREATE INDEX idx_medical_exam_types_active ON medical_examination_types(is_active) WHERE is_active = TRUE;

-- Medical examination result indexes
CREATE INDEX idx_medical_exam_results_code ON medical_examination_results(code);
CREATE INDEX idx_medical_exam_results_active ON medical_examination_results(is_active) WHERE is_active = TRUE;

-- Train driver certificate class indexes
CREATE INDEX idx_train_driver_cert_classes_code ON train_driver_certificate_classes(code);
CREATE INDEX idx_train_driver_cert_classes_active ON train_driver_certificate_classes(is_active) WHERE is_active = TRUE;

-- Certificate status indexes
CREATE INDEX idx_certificate_statuses_code ON certificate_statuses(code);
CREATE INDEX idx_certificate_statuses_active ON certificate_statuses(is_active) WHERE is_active = TRUE;

-- Incident category indexes
CREATE INDEX idx_incident_categories_code ON incident_categories(code);
CREATE INDEX idx_incident_categories_csm_aslp ON incident_categories(csm_aslp_code);
CREATE INDEX idx_incident_categories_active ON incident_categories(is_active) WHERE is_active = TRUE;

-- Responsibility level indexes
CREATE INDEX idx_responsibility_levels_code ON responsibility_levels(code);
CREATE INDEX idx_responsibility_levels_weight ON responsibility_levels(severity_weight);
CREATE INDEX idx_responsibility_levels_active ON responsibility_levels(is_active) WHERE is_active = TRUE;

-- Suspension reason indexes
CREATE INDEX idx_suspension_reasons_code ON suspension_reasons(code);
CREATE INDEX idx_suspension_reasons_active ON suspension_reasons(is_active) WHERE is_active = TRUE;

-- Action plan measure status indexes
CREATE INDEX idx_action_plan_measure_statuses_code ON action_plan_measure_statuses(code);
CREATE INDEX idx_action_plan_measure_statuses_sort ON action_plan_measure_statuses(sort_order);
CREATE INDEX idx_action_plan_measure_statuses_active ON action_plan_measure_statuses(is_active) WHERE is_active = TRUE;

-- Monitoring event type indexes
CREATE INDEX idx_monitoring_event_types_code ON monitoring_event_types(code);
CREATE INDEX idx_monitoring_event_types_active ON monitoring_event_types(is_active) WHERE is_active = TRUE;

-- ============================================================================
-- TRIGGERS FOR UPDATED_AT
-- ============================================================================

-- Function to update updated_at timestamp
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ language 'plpgsql';

-- Apply updated_at triggers to all enumeration tables
CREATE TRIGGER update_nationalities_updated_at BEFORE UPDATE ON nationalities FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_genders_updated_at BEFORE UPDATE ON genders FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_employee_statuses_updated_at BEFORE UPDATE ON employee_statuses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_function_categories_updated_at BEFORE UPDATE ON function_categories FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_medical_examination_types_updated_at BEFORE UPDATE ON medical_examination_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_medical_examination_results_updated_at BEFORE UPDATE ON medical_examination_results FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_competency_types_updated_at BEFORE UPDATE ON competency_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_certificate_areas_updated_at BEFORE UPDATE ON certificate_areas FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_train_driver_certificate_classes_updated_at BEFORE UPDATE ON train_driver_certificate_classes FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_certificate_statuses_updated_at BEFORE UPDATE ON certificate_statuses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_incident_categories_updated_at BEFORE UPDATE ON incident_categories FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_responsibility_levels_updated_at BEFORE UPDATE ON responsibility_levels FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_suspension_reasons_updated_at BEFORE UPDATE ON suspension_reasons FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_action_plan_measure_statuses_updated_at BEFORE UPDATE ON action_plan_measure_statuses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_monitoring_event_types_updated_at BEFORE UPDATE ON monitoring_event_types FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- Reset search path
SET search_path TO public;