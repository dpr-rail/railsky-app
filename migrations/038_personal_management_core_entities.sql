-- Personal Management Module - Core Entities (Employees, Functions, Operating Units)
-- This migration creates the main entities for Personal Management
-- Table comments indicate this is for Personal Management module

SET client_min_messages = WARNING;
SET search_path TO railml_personal_management, public;

-- ============================================================================
-- OPERATING UNITS (Betriebsteile)
-- ============================================================================

CREATE TABLE operating_units (
    id BIGSERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(200) NOT NULL,
    name_de VARCHAR(200),
    description_en TEXT,
    description_de TEXT,
    address_street VARCHAR(200),
    address_city VARCHAR(100),
    address_postal_code VARCHAR(20),
    address_country VARCHAR(100),
    contact_email VARCHAR(255),
    contact_phone VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    tenant_id BIGINT NOT NULL -- Reference to tenant
);

COMMENT ON TABLE operating_units IS 'Personal Management: Operating units (Betriebsteile) within the organization';
COMMENT ON COLUMN operating_units.additional_attributes IS 'JSONB field for rare optional attributes';

-- ============================================================================
-- FUNCTIONS (Funktionen)
-- ============================================================================

CREATE TABLE functions (
    id BIGSERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name_en VARCHAR(200) NOT NULL,
    name_de VARCHAR(200),
    description_en TEXT,
    description_de TEXT,
    function_category_id INTEGER NOT NULL REFERENCES function_categories(id),
    is_train_driver BOOLEAN DEFAULT FALSE,
    requires_medical_examination BOOLEAN DEFAULT FALSE,
    requires_psychological_examination BOOLEAN DEFAULT FALSE,
    medical_validity_months INTEGER, -- Validity period for medical exams
    psychological_validity_months INTEGER, -- Validity period for psychological exams
    -- Age-based validity rules
    medical_validity_months_under_40 INTEGER,
    medical_validity_months_40_to_59 INTEGER,
    medical_validity_months_over_60 INTEGER,
    psychological_validity_months_under_40 INTEGER,
    psychological_validity_months_40_to_59 INTEGER,
    psychological_validity_months_over_60 INTEGER,
    -- Monitoring cycles based on experience
    monitoring_cycle_months_inexperienced INTEGER DEFAULT 12,
    monitoring_cycle_months_experienced INTEGER DEFAULT 24,
    experience_threshold_months INTEGER DEFAULT 24, -- When to switch from inexperienced to experienced
    is_active BOOLEAN DEFAULT TRUE,
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE functions IS 'Personal Management: Job functions with medical requirements and monitoring rules';
COMMENT ON COLUMN functions.is_train_driver IS 'Special flag for train driver functions with additional requirements';
COMMENT ON COLUMN functions.additional_attributes IS 'JSONB field for rare optional attributes';

-- ============================================================================
-- EMPLOYEES (Mitarbeiter)
-- ============================================================================

CREATE TABLE employees (
    id BIGSERIAL PRIMARY KEY,
    employee_number VARCHAR(50) NOT NULL UNIQUE,
    -- Personal information
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100),
    date_of_birth DATE,
    gender_id INTEGER REFERENCES genders(id),
    nationality_id INTEGER REFERENCES nationalities(id),
    -- Contact information
    email VARCHAR(255),
    phone_private VARCHAR(50),
    phone_business VARCHAR(50),
    phone_mobile VARCHAR(50),
    -- Address information
    address_street VARCHAR(200),
    address_city VARCHAR(100),
    address_postal_code VARCHAR(20),
    address_country VARCHAR(100),
    -- Employment information
    hire_date DATE,
    termination_date DATE,
    employee_status_id INTEGER NOT NULL REFERENCES employee_statuses(id),
    -- Photo storage
    photo_path VARCHAR(500), -- Path to photo file
    photo_content_type VARCHAR(100), -- MIME type
    photo_size_bytes INTEGER,
    -- Archive management
    is_archived BOOLEAN DEFAULT FALSE,
    archived_at TIMESTAMP,
    archive_deletion_date DATE, -- Automatic deletion after 10 years
    -- Metadata
    is_active BOOLEAN DEFAULT TRUE,
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    tenant_id BIGINT NOT NULL -- Reference to tenant
);

COMMENT ON TABLE employees IS 'Personal Management: Employee master data with personal and employment information';
COMMENT ON COLUMN employees.archive_deletion_date IS 'Automatic deletion date (10 years after archiving)';
COMMENT ON COLUMN employees.additional_attributes IS 'JSONB field for rare optional attributes';

-- ============================================================================
-- EMPLOYEE FUNCTION ASSIGNMENTS
-- ============================================================================

CREATE TABLE employee_function_assignments (
    id BIGSERIAL PRIMARY KEY,
    employee_id BIGINT NOT NULL REFERENCES employees(id) ON DELETE CASCADE,
    function_id INTEGER NOT NULL REFERENCES functions(id),
    operating_unit_id BIGINT REFERENCES operating_units(id),
    manager_employee_id BIGINT REFERENCES employees(id), -- Different manager per unit
    start_date DATE NOT NULL,
    end_date DATE,
    is_primary BOOLEAN DEFAULT FALSE, -- Primary function for employee
    assignment_percentage DECIMAL(5,2) DEFAULT 100.00, -- Percentage of time allocated
    notes_en TEXT,
    notes_de TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE employee_function_assignments IS 'Personal Management: Assignment of employees to functions with operating units and managers';
COMMENT ON COLUMN employee_function_assignments.assignment_percentage IS 'Percentage of working time allocated to this function';
COMMENT ON COLUMN employee_function_assignments.additional_attributes IS 'JSONB field for rare optional attributes';

-- ============================================================================
-- FUNCTION REQUIRED COMPETENCIES
-- ============================================================================

CREATE TABLE function_required_competencies (
    id BIGSERIAL PRIMARY KEY,
    function_id INTEGER NOT NULL REFERENCES functions(id) ON DELETE CASCADE,
    competency_type_id INTEGER NOT NULL REFERENCES competency_types(id),
    is_mandatory BOOLEAN DEFAULT TRUE,
    minimum_level INTEGER DEFAULT 1, -- Minimum competency level required
    preferred_level INTEGER, -- Preferred competency level
    validity_months INTEGER, -- Override default validity from competency type
    notes_en TEXT,
    notes_de TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(function_id, competency_type_id)
);

COMMENT ON TABLE function_required_competencies IS 'Personal Management: Competencies required for specific functions';

-- ============================================================================
-- EMPLOYEE COMPETENCIES
-- ============================================================================

CREATE TABLE employee_competencies (
    id BIGSERIAL PRIMARY KEY,
    employee_id BIGINT NOT NULL REFERENCES employees(id) ON DELETE CASCADE,
    competency_type_id INTEGER NOT NULL REFERENCES competency_types(id),
    certificate_area_id INTEGER REFERENCES certificate_areas(id),
    level_achieved INTEGER DEFAULT 1,
    acquired_date DATE NOT NULL,
    valid_from DATE NOT NULL,
    valid_until DATE,
    is_auto_assigned BOOLEAN DEFAULT FALSE, -- Assigned through role
    certificate_number VARCHAR(100),
    issuing_authority VARCHAR(200),
    issuing_authority_en VARCHAR(200),
    issuing_authority_de VARCHAR(200),
    notes_en TEXT,
    notes_de TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE employee_competencies IS 'Personal Management: Employee competencies with validity periods and certification details';
COMMENT ON COLUMN employee_competencies.is_auto_assigned IS 'True if assigned automatically through role assignment';
COMMENT ON COLUMN employee_competencies.additional_attributes IS 'JSONB field for rare optional attributes';

-- ============================================================================
-- COMPETENCY HISTORY
-- ============================================================================

CREATE TABLE employee_competency_history (
    id BIGSERIAL PRIMARY KEY,
    employee_competency_id BIGINT NOT NULL REFERENCES employee_competencies(id) ON DELETE CASCADE,
    action_type VARCHAR(50) NOT NULL, -- 'ACQUIRED', 'RENEWED', 'EXPIRED', 'REVOKED'
    action_date DATE NOT NULL,
    previous_valid_until DATE,
    new_valid_until DATE,
    reason_en TEXT,
    reason_de TEXT,
    performed_by_employee_id BIGINT REFERENCES employees(id),
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE employee_competency_history IS 'Personal Management: History of competency changes and renewals';

-- ============================================================================
-- TRAIN DRIVER LICENSES
-- ============================================================================

CREATE TABLE train_driver_licenses (
    id BIGSERIAL PRIMARY KEY,
    employee_id BIGINT NOT NULL REFERENCES employees(id) ON DELETE CASCADE,
    license_number VARCHAR(100) NOT NULL UNIQUE,
    certificate_class_id INTEGER NOT NULL REFERENCES train_driver_certificate_classes(id),
    issued_date DATE NOT NULL,
    valid_from DATE NOT NULL,
    valid_until DATE NOT NULL,
    issuing_authority VARCHAR(200) NOT NULL,
    eiu_assignment VARCHAR(200), -- EIU assignment
    evu_assignment VARCHAR(200), -- EVU assignment
    certificate_status_id INTEGER NOT NULL REFERENCES certificate_statuses(id),
    authority_notification_required BOOLEAN DEFAULT FALSE,
    authority_notification_sent_at TIMESTAMP,
    restriction_text_en TEXT,
    restriction_text_de TEXT,
    notes_en TEXT,
    notes_de TEXT,
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE train_driver_licenses IS 'Personal Management: Train driver licenses with authority notifications';
COMMENT ON COLUMN train_driver_licenses.authority_notification_required IS 'True if authority must be notified of status changes';
COMMENT ON COLUMN train_driver_licenses.additional_attributes IS 'JSONB field for rare optional attributes';

-- ============================================================================
-- TRAIN DRIVER ADDITIONAL CERTIFICATES
-- ============================================================================

CREATE TABLE train_driver_additional_certificates (
    id BIGSERIAL PRIMARY KEY,
    train_driver_license_id BIGINT NOT NULL REFERENCES train_driver_licenses(id) ON DELETE CASCADE,
    certificate_class_id INTEGER NOT NULL REFERENCES train_driver_certificate_classes(id),
    certificate_number VARCHAR(100),
    issued_date DATE NOT NULL,
    valid_from DATE NOT NULL,
    valid_until DATE NOT NULL,
    issuing_authority VARCHAR(200) NOT NULL,
    certificate_status_id INTEGER NOT NULL REFERENCES certificate_statuses(id),
    restriction_text_en TEXT,
    restriction_text_de TEXT,
    notes_en TEXT,
    notes_de TEXT,
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(train_driver_license_id, certificate_class_id)
);

COMMENT ON TABLE train_driver_additional_certificates IS 'Personal Management: Additional certificates for train drivers (Class A, B, B1, B2)';

-- ============================================================================
-- CERTIFICATE HISTORY
-- ============================================================================

CREATE TABLE certificate_history (
    id BIGSERIAL PRIMARY KEY,
    certificate_type VARCHAR(50) NOT NULL, -- 'TRAIN_DRIVER_LICENSE', 'ADDITIONAL_CERTIFICATE'
    certificate_id BIGINT NOT NULL, -- Reference to train_driver_licenses or train_driver_additional_certificates
    employee_id BIGINT NOT NULL REFERENCES employees(id),
    action_type VARCHAR(50) NOT NULL, -- 'ISSUED', 'RENEWED', 'SUSPENDED', 'WITHDRAWN', 'EXPIRED'
    action_date DATE NOT NULL,
    previous_status_id INTEGER REFERENCES certificate_statuses(id),
    new_status_id INTEGER REFERENCES certificate_statuses(id),
    previous_valid_until DATE,
    new_valid_until DATE,
    reason_en TEXT,
    reason_de TEXT,
    performed_by_employee_id BIGINT REFERENCES employees(id),
    authority_notified BOOLEAN DEFAULT FALSE,
    authority_notification_date DATE,
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE certificate_history IS 'Personal Management: Complete history of all certificate status changes';

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Operating units indexes
CREATE INDEX idx_operating_units_code ON operating_units(code);
CREATE INDEX idx_operating_units_tenant ON operating_units(tenant_id);
CREATE INDEX idx_operating_units_active ON operating_units(is_active) WHERE is_active = TRUE;

-- Functions indexes
CREATE INDEX idx_functions_code ON functions(code);
CREATE INDEX idx_functions_category ON functions(function_category_id);
CREATE INDEX idx_functions_train_driver ON functions(is_train_driver) WHERE is_train_driver = TRUE;
CREATE INDEX idx_functions_active ON functions(is_active) WHERE is_active = TRUE;

-- Employee indexes
CREATE INDEX idx_employees_number ON employees(employee_number);
CREATE INDEX idx_employees_tenant ON employees(tenant_id);
CREATE INDEX idx_employees_status ON employees(employee_status_id);
CREATE INDEX idx_employees_nationality ON employees(nationality_id);
CREATE INDEX idx_employees_gender ON employees(gender_id);
CREATE INDEX idx_employees_archived ON employees(is_archived, archived_at);
CREATE INDEX idx_employees_deletion_date ON employees(archive_deletion_date) WHERE archive_deletion_date IS NOT NULL;
CREATE INDEX idx_employees_name ON employees(last_name, first_name);
CREATE INDEX idx_employees_active ON employees(is_active) WHERE is_active = TRUE;

-- Employee function assignments indexes
CREATE INDEX idx_employee_function_assignments_employee ON employee_function_assignments(employee_id);
CREATE INDEX idx_employee_function_assignments_function ON employee_function_assignments(function_id);
CREATE INDEX idx_employee_function_assignments_unit ON employee_function_assignments(operating_unit_id);
CREATE INDEX idx_employee_function_assignments_manager ON employee_function_assignments(manager_employee_id);
CREATE INDEX idx_employee_function_assignments_primary ON employee_function_assignments(employee_id, is_primary) WHERE is_primary = TRUE;
CREATE INDEX idx_employee_function_assignments_dates ON employee_function_assignments(start_date, end_date);
CREATE INDEX idx_employee_function_assignments_active ON employee_function_assignments(is_active) WHERE is_active = TRUE;

-- Function required competencies indexes
CREATE INDEX idx_function_required_competencies_function ON function_required_competencies(function_id);
CREATE INDEX idx_function_required_competencies_competency ON function_required_competencies(competency_type_id);

-- Employee competencies indexes
CREATE INDEX idx_employee_competencies_employee ON employee_competencies(employee_id);
CREATE INDEX idx_employee_competencies_type ON employee_competencies(competency_type_id);
CREATE INDEX idx_employee_competencies_area ON employee_competencies(certificate_area_id);
CREATE INDEX idx_employee_competencies_validity ON employee_competencies(valid_from, valid_until);
CREATE INDEX idx_employee_competencies_certificate ON employee_competencies(certificate_number);
CREATE INDEX idx_employee_competencies_active ON employee_competencies(is_active) WHERE is_active = TRUE;

-- Employee competency history indexes
CREATE INDEX idx_employee_competency_history_competency ON employee_competency_history(employee_competency_id);
CREATE INDEX idx_employee_competency_history_action ON employee_competency_history(action_type, action_date);

-- Train driver licenses indexes
CREATE INDEX idx_train_driver_licenses_employee ON train_driver_licenses(employee_id);
CREATE INDEX idx_train_driver_licenses_number ON train_driver_licenses(license_number);
CREATE INDEX idx_train_driver_licenses_class ON train_driver_licenses(certificate_class_id);
CREATE INDEX idx_train_driver_licenses_status ON train_driver_licenses(certificate_status_id);
CREATE INDEX idx_train_driver_licenses_validity ON train_driver_licenses(valid_from, valid_until);
CREATE INDEX idx_train_driver_licenses_notification ON train_driver_licenses(authority_notification_required) WHERE authority_notification_required = TRUE;

-- Train driver additional certificates indexes
CREATE INDEX idx_train_driver_additional_certs_license ON train_driver_additional_certificates(train_driver_license_id);
CREATE INDEX idx_train_driver_additional_certs_class ON train_driver_additional_certificates(certificate_class_id);
CREATE INDEX idx_train_driver_additional_certs_status ON train_driver_additional_certificates(certificate_status_id);
CREATE INDEX idx_train_driver_additional_certs_validity ON train_driver_additional_certificates(valid_from, valid_until);

-- Certificate history indexes
CREATE INDEX idx_certificate_history_type_id ON certificate_history(certificate_type, certificate_id);
CREATE INDEX idx_certificate_history_employee ON certificate_history(employee_id);
CREATE INDEX idx_certificate_history_action ON certificate_history(action_type, action_date);
CREATE INDEX idx_certificate_history_status ON certificate_history(previous_status_id, new_status_id);

-- ============================================================================
-- CONSTRAINTS
-- ============================================================================

-- Ensure primary function assignment is unique per employee
CREATE UNIQUE INDEX idx_employee_primary_function
ON employee_function_assignments(employee_id)
WHERE is_primary = TRUE AND is_active = TRUE;

-- Ensure valid date ranges
ALTER TABLE employee_function_assignments
ADD CONSTRAINT chk_employee_function_assignment_dates
CHECK (end_date IS NULL OR end_date >= start_date);

ALTER TABLE employee_competencies
ADD CONSTRAINT chk_employee_competency_dates
CHECK (valid_until IS NULL OR valid_until >= valid_from);

ALTER TABLE train_driver_licenses
ADD CONSTRAINT chk_train_driver_license_dates
CHECK (valid_until >= valid_from AND valid_from >= issued_date);

ALTER TABLE train_driver_additional_certificates
ADD CONSTRAINT chk_additional_certificate_dates
CHECK (valid_until >= valid_from AND valid_from >= issued_date);

-- Ensure assignment percentage is valid
ALTER TABLE employee_function_assignments
ADD CONSTRAINT chk_assignment_percentage
CHECK (assignment_percentage > 0 AND assignment_percentage <= 100);

-- Ensure competency levels are valid
ALTER TABLE function_required_competencies
ADD CONSTRAINT chk_competency_levels
CHECK (minimum_level > 0 AND (preferred_level IS NULL OR preferred_level >= minimum_level));

ALTER TABLE employee_competencies
ADD CONSTRAINT chk_employee_competency_level
CHECK (level_achieved > 0);

-- ============================================================================
-- TRIGGERS FOR UPDATED_AT
-- ============================================================================

CREATE TRIGGER update_operating_units_updated_at BEFORE UPDATE ON operating_units FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_functions_updated_at BEFORE UPDATE ON functions FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_employees_updated_at BEFORE UPDATE ON employees FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_employee_function_assignments_updated_at BEFORE UPDATE ON employee_function_assignments FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_function_required_competencies_updated_at BEFORE UPDATE ON function_required_competencies FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_employee_competencies_updated_at BEFORE UPDATE ON employee_competencies FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_train_driver_licenses_updated_at BEFORE UPDATE ON train_driver_licenses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_train_driver_additional_certificates_updated_at BEFORE UPDATE ON train_driver_additional_certificates FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- ============================================================================
-- TRIGGER FOR AUTOMATIC ARCHIVE DELETION DATE
-- ============================================================================

CREATE OR REPLACE FUNCTION set_archive_deletion_date()
RETURNS TRIGGER AS $$
BEGIN
    -- Set deletion date to 10 years after archiving
    IF NEW.is_archived = TRUE AND OLD.is_archived = FALSE THEN
        NEW.archived_at = CURRENT_TIMESTAMP;
        NEW.archive_deletion_date = CURRENT_DATE + INTERVAL '10 years';
    END IF;

    -- Clear deletion date if unarchived
    IF NEW.is_archived = FALSE AND OLD.is_archived = TRUE THEN
        NEW.archived_at = NULL;
        NEW.archive_deletion_date = NULL;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER set_employee_archive_deletion_date
    BEFORE UPDATE ON employees
    FOR EACH ROW
    EXECUTE FUNCTION set_archive_deletion_date();

-- Reset search path
SET search_path TO public;