-- ETCS Interlocking Extensions for RailML 3.3 Interlocking Module
-- This migration creates tables for ETCS-specific interlocking elements, RBC data, and train control systems
-- Source: interlocking3.xsd

SET search_path TO railml_interlocking, public;

-- ============================================================================
-- ENUMERATION TABLES FOR ETCS SYSTEMS
-- ============================================================================

-- ETCS application levels enumeration
CREATE TABLE enum_etcs_application_level (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Technical characteristics
    requires_balises BOOLEAN DEFAULT FALSE,
    requires_radio BOOLEAN DEFAULT FALSE,
    supports_full_supervision BOOLEAN DEFAULT FALSE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_etcs_application_level IS 'ETCS application levels (source: interlocking3.xsd)';

INSERT INTO enum_etcs_application_level (code, name_en, name_de, description_en, description_de, requires_balises, requires_radio, supports_full_supervision, sort_order) VALUES
('L0', 'Level 0', 'Level 0', 'No ETCS equipment. Operation according to national rules with existing ATP/ATC systems.', 'Keine ETCS-Ausrüstung. Betrieb nach nationalen Regeln mit bestehenden ATP/ATC-Systemen.', FALSE, FALSE, FALSE, 1),
('L1', 'Level 1', 'Level 1', 'ETCS information transmitted via balises with optional infill from radio or loop. Existing signalling retained.', 'ETCS-Informationen über Balisen mit optionalem Infill über Radio oder Schleife. Bestehende Signaltechnik bleibt erhalten.', TRUE, FALSE, TRUE, 2),
('L2', 'Level 2', 'Level 2', 'ETCS information transmitted via radio communication. Trackside signals not required for ETCS operation.', 'ETCS-Informationen über Funkverbindung. Streckenseitige Signale für ETCS-Betrieb nicht erforderlich.', TRUE, TRUE, TRUE, 3),
('L3', 'Level 3', 'Level 3', 'ETCS with moving block operation. Train position determined by train and communicated to RBC.', 'ETCS mit beweglichen Blockabschnitten. Zugposition vom Zug bestimmt und an RBC übermittelt.', TRUE, TRUE, TRUE, 4);

-- RBC area types enumeration
CREATE TABLE enum_rbc_area_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Area characteristics
    requires_handover BOOLEAN DEFAULT TRUE,
    supports_overlap BOOLEAN DEFAULT FALSE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_rbc_area_type IS 'RBC area types and boundaries (source: interlocking3.xsd)';

INSERT INTO enum_rbc_area_type (code, name_en, name_de, description_en, description_de, requires_handover, supports_overlap, sort_order) VALUES
('responsibility', 'Responsibility Area', 'Zuständigkeitsbereich', 'Area where RBC has primary responsibility for train supervision.', 'Bereich, in dem RBC die primäre Verantwortung für die Zugüberwachung hat.', TRUE, FALSE, 1),
('handover', 'Handover Area', 'Übergabebereich', 'Area for transferring train supervision between RBCs.', 'Bereich für die Übertragung der Zugüberwachung zwischen RBCs.', TRUE, TRUE, 2),
('coordination', 'Coordination Area', 'Koordinationsbereich', 'Area requiring coordination between multiple RBCs.', 'Bereich, der Koordination zwischen mehreren RBCs erfordert.', TRUE, TRUE, 3),
('overlap', 'Overlap Area', 'Überschneidungsbereich', 'Area with overlapping RBC responsibilities.', 'Bereich mit überlappenden RBC-Zuständigkeiten.', FALSE, TRUE, 4);

-- ============================================================================
-- ETCS GENERAL DATA AND CONFIGURATION
-- ============================================================================

-- ETCS general data table
CREATE TABLE etcs_general_data (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- ETCS system identification
    etcs_id VARCHAR(100),
    etcs_baseline_version VARCHAR(50), -- e.g., "3.6.0", "2.3.0d"
    etcs_application_level_id INTEGER REFERENCES enum_etcs_application_level(id),

    -- System configuration
    national_system_version VARCHAR(50),
    interoperability_version VARCHAR(50),
    language_code VARCHAR(10) DEFAULT 'en',

    -- Technical parameters
    maximum_train_speed_kmh INTEGER DEFAULT 350,
    minimum_curve_radius_meters INTEGER,
    maximum_gradient_permille NUMERIC(5,2),

    -- Communication settings
    radio_network_id INTEGER,
    gsm_r_network_available BOOLEAN DEFAULT TRUE,
    alternative_communication BOOLEAN DEFAULT FALSE,

    -- Operational parameters
    supports_cold_movement BOOLEAN DEFAULT FALSE,
    supports_limited_supervision BOOLEAN DEFAULT TRUE,
    supports_full_supervision BOOLEAN DEFAULT TRUE,
    supports_shunting_mode BOOLEAN DEFAULT TRUE,

    -- Safety parameters
    safety_margin_meters NUMERIC(6,1) DEFAULT 50.0,
    emergency_brake_curve_factor NUMERIC(4,3) DEFAULT 1.1,
    service_brake_curve_factor NUMERIC(4,3) DEFAULT 1.0,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_etcs_general_data_id (etcs_id),
    INDEX idx_etcs_general_data_baseline (etcs_baseline_version),
    INDEX idx_etcs_general_data_level (etcs_application_level_id)
);

COMMENT ON TABLE etcs_general_data IS 'ETCS general configuration data (source: interlocking3.xsd EtcsGeneralData)';

-- ============================================================================
-- RBC AREAS AND BOUNDARIES
-- ============================================================================

-- RBC areas table
CREATE TABLE rbc_areas (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- RBC area identification
    area_name VARCHAR(255),
    area_code VARCHAR(100),
    rbc_id INTEGER NOT NULL, -- ETCS RBC identifier

    -- Area type and classification
    area_type_id INTEGER REFERENCES enum_rbc_area_type(id),
    area_priority INTEGER DEFAULT 5,

    -- Geographic definition
    area_start_km NUMERIC(8,3),
    area_end_km NUMERIC(8,3),
    covered_tracks JSONB, -- array of track references

    -- RBC system reference
    controlling_rbc_id BIGINT REFERENCES radio_block_centers(id),
    backup_rbc_id BIGINT REFERENCES radio_block_centers(id),

    -- Handover configuration
    handover_required BOOLEAN DEFAULT TRUE,
    handover_distance_meters NUMERIC(6,1) DEFAULT 1000,
    coordination_required BOOLEAN DEFAULT FALSE,

    -- Train supervision parameters
    maximum_supervised_trains INTEGER DEFAULT 10,
    minimum_headway INTERVAL DEFAULT '2 minutes',
    supervision_timeout_minutes INTEGER DEFAULT 5,

    -- Communication parameters
    radio_coverage_quality INTEGER DEFAULT 5, -- 1=excellent, 5=minimum
    backup_communication_available BOOLEAN DEFAULT TRUE,
    emergency_communication_method VARCHAR(100),

    -- Operational restrictions
    weather_restrictions JSONB,
    speed_restrictions JSONB,
    train_type_restrictions JSONB,

    -- Status and control
    is_operational BOOLEAN DEFAULT TRUE,
    can_be_bypassed BOOLEAN DEFAULT FALSE,
    bypass_authority VARCHAR(255),

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_rbc_areas_name (area_name),
    INDEX idx_rbc_areas_rbc_id (rbc_id),
    INDEX idx_rbc_areas_type (area_type_id),
    INDEX idx_rbc_areas_controlling (controlling_rbc_id),
    INDEX idx_rbc_areas_operational (is_operational),
    INDEX idx_rbc_areas_location (area_start_km, area_end_km),

    -- Ensure valid area definition
    CHECK (area_end_km >= area_start_km),
    -- RBC cannot be its own backup
    CHECK (controlling_rbc_id != backup_rbc_id)
);

COMMENT ON TABLE rbc_areas IS 'RBC supervision areas and boundaries (source: interlocking3.xsd RbcArea)';

-- RBC borders table
CREATE TABLE rbc_borders (
    id BIGSERIAL PRIMARY KEY,

    -- Border identification
    border_name VARCHAR(255),
    border_location_km NUMERIC(8,3),

    -- Connected RBC areas
    rbc_area_a_id BIGINT NOT NULL REFERENCES rbc_areas(id),
    rbc_area_b_id BIGINT NOT NULL REFERENCES rbc_areas(id),

    -- Border characteristics
    is_overlap_border BOOLEAN DEFAULT FALSE,
    handover_distance_meters NUMERIC(6,1) DEFAULT 500,
    coordination_required BOOLEAN DEFAULT TRUE,

    -- Handover procedures
    automatic_handover BOOLEAN DEFAULT TRUE,
    handover_timeout_seconds INTEGER DEFAULT 60,
    fallback_procedure TEXT,

    -- Communication
    uses_common_communication BOOLEAN DEFAULT FALSE,
    dedicated_border_channel BOOLEAN DEFAULT FALSE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(rbc_area_a_id, rbc_area_b_id),
    INDEX idx_rbc_borders_area_a (rbc_area_a_id),
    INDEX idx_rbc_borders_area_b (rbc_area_b_id),
    INDEX idx_rbc_borders_location (border_location_km),
    INDEX idx_rbc_borders_automatic (automatic_handover),

    -- Prevent self-referencing borders
    CHECK (rbc_area_a_id != rbc_area_b_id)
);

COMMENT ON TABLE rbc_borders IS 'Borders between RBC areas (source: interlocking3.xsd RbcBorder)';

-- ============================================================================
-- TRAIN POSITION REPORTING AND SUPERVISION
-- ============================================================================

-- Train position reporting areas
CREATE TABLE train_position_reporting_areas (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Reporting area identification
    area_name VARCHAR(255),
    area_type VARCHAR(100), -- continuous, periodic, event_based

    -- Geographic definition
    area_start_km NUMERIC(8,3),
    area_end_km NUMERIC(8,3),
    reporting_track_refs JSONB, -- array of track references

    -- Reporting configuration
    reporting_interval_seconds INTEGER DEFAULT 10,
    minimum_speed_for_reporting_kmh INTEGER DEFAULT 5,
    position_accuracy_meters NUMERIC(4,1) DEFAULT 5.0,

    -- RBC association
    responsible_rbc_id BIGINT REFERENCES radio_block_centers(id),
    backup_rbc_id BIGINT REFERENCES radio_block_centers(id),

    -- Data handling
    stores_position_history BOOLEAN DEFAULT TRUE,
    history_retention_hours INTEGER DEFAULT 24,
    real_time_forwarding BOOLEAN DEFAULT TRUE,

    -- Quality parameters
    required_confidence_level NUMERIC(4,3) DEFAULT 0.95,
    maximum_position_age_seconds INTEGER DEFAULT 30,
    position_validation_required BOOLEAN DEFAULT TRUE,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    INDEX idx_train_pos_reporting_name (area_name),
    INDEX idx_train_pos_reporting_type (area_type),
    INDEX idx_train_pos_reporting_rbc (responsible_rbc_id),
    INDEX idx_train_pos_reporting_location (area_start_km, area_end_km),

    -- Ensure valid area definition
    CHECK (area_end_km >= area_start_km)
);

COMMENT ON TABLE train_position_reporting_areas IS 'Areas for train position reporting to RBC (source: interlocking3.xsd TrainPositionReportingArea)';

-- ============================================================================
-- BALISE GROUPS AND TRACKSIDE EQUIPMENT
-- ============================================================================

-- Balise groups table (interlocking view)
CREATE TABLE balise_groups_il (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- Balise group identification
    balise_group_name VARCHAR(255),
    balise_group_id VARCHAR(100), -- ETCS identifier
    balise_count INTEGER DEFAULT 1,

    -- Infrastructure reference
    refers_to_infrastructure_balise_group VARCHAR(255), -- reference to infrastructure schema

    -- Position and orientation
    milepost_km NUMERIC(8,3),
    track_side VARCHAR(20), -- center, left, right
    direction VARCHAR(20), -- both, up, down

    -- ETCS configuration
    etcs_application_level_id INTEGER REFERENCES enum_etcs_application_level(id),
    transmission_type VARCHAR(100), -- fixed, variable, transparent
    linking_accuracy NUMERIC(4,1), -- meters

    -- Data content
    provides_linking_information BOOLEAN DEFAULT TRUE,
    provides_gradient_information BOOLEAN DEFAULT FALSE,
    provides_speed_information BOOLEAN DEFAULT FALSE,
    provides_route_information BOOLEAN DEFAULT FALSE,

    -- Related interlocking elements
    related_signal_id BIGINT REFERENCES signals_il(id),
    related_route_refs JSONB, -- array of route references
    controlled_by_signalbox_id BIGINT REFERENCES signal_boxes(id),

    -- Operational parameters
    readable_at_speed_kmh INTEGER DEFAULT 160,
    minimum_reading_distance_meters NUMERIC(5,1) DEFAULT 150,
    maximum_reading_distance_meters NUMERIC(5,1) DEFAULT 1000,

    -- Monitoring and maintenance
    has_monitoring_equipment BOOLEAN DEFAULT TRUE,
    last_data_update TIMESTAMP WITH TIME ZONE,
    data_version VARCHAR(50),

    -- Status
    is_operational BOOLEAN DEFAULT TRUE,
    is_temporarily_disabled BOOLEAN DEFAULT FALSE,
    disable_reason TEXT,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    UNIQUE(balise_group_id), -- ETCS ID must be unique
    INDEX idx_balise_groups_il_name (balise_group_name),
    INDEX idx_balise_groups_il_etcs_id (balise_group_id),
    INDEX idx_balise_groups_il_level (etcs_application_level_id),
    INDEX idx_balise_groups_il_signal (related_signal_id),
    INDEX idx_balise_groups_il_signalbox (controlled_by_signalbox_id),
    INDEX idx_balise_groups_il_operational (is_operational),
    INDEX idx_balise_groups_il_location (milepost_km)
);

COMMENT ON TABLE balise_groups_il IS 'Balise groups from interlocking perspective (source: interlocking3.xsd BaliseGroupIL)';

-- ============================================================================
-- LINESIDE ELECTRONIC UNITS
-- ============================================================================

-- Lineside electronic units table (interlocking view)
CREATE TABLE lineside_electronic_units_il (
    id BIGSERIAL PRIMARY KEY,
    entity_il_id BIGINT NOT NULL REFERENCES entity_il_base(id) ON DELETE CASCADE,

    -- LEU identification
    leu_name VARCHAR(255),
    leu_id VARCHAR(100), -- ETCS identifier
    leu_type VARCHAR(100), -- standard, enhanced, specialized

    -- Infrastructure reference
    refers_to_infrastructure_leu VARCHAR(255), -- reference to infrastructure schema

    -- Position and coverage
    milepost_km NUMERIC(8,3),
    coverage_start_km NUMERIC(8,3),
    coverage_end_km NUMERIC(8,3),
    coverage_radius_meters NUMERIC(6,1),

    -- Technical specifications
    manufacturer VARCHAR(255),
    model VARCHAR(255),
    software_version VARCHAR(100),
    hardware_revision VARCHAR(100),

    -- Communication capabilities
    supports_gsm_r BOOLEAN DEFAULT TRUE,
    supports_radio_infill BOOLEAN DEFAULT FALSE,
    supports_loop_transmission BOOLEAN DEFAULT FALSE,
    communication_protocols JSONB, -- array of supported protocols

    -- Connected equipment
    connected_balise_groups JSONB, -- array of balise group references
    connected_signals JSONB, -- array of signal references
    connected_switches JSONB, -- array of switch references

    -- Controlled by
    controlled_by_signalbox_id BIGINT REFERENCES signal_boxes(id),
    controlled_by_rbc_id BIGINT REFERENCES radio_block_centers(id),

    -- Operational parameters
    maximum_transmission_distance_meters NUMERIC(6,1),
    update_frequency_hz NUMERIC(6,2) DEFAULT 1.0,
    data_packet_size_bytes INTEGER,

    -- Monitoring and diagnostics
    has_self_monitoring BOOLEAN DEFAULT TRUE,
    monitoring_interval_seconds INTEGER DEFAULT 60,
    fault_reporting_enabled BOOLEAN DEFAULT TRUE,

    -- Power and environmental
    power_consumption_watts NUMERIC(6,1),
    operating_temperature_range VARCHAR(50),
    environmental_protection_rating VARCHAR(10), -- IP rating

    -- Status
    is_operational BOOLEAN DEFAULT TRUE,
    last_communication TIMESTAMP WITH TIME ZONE,
    fault_status VARCHAR(100),

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(entity_il_id),
    UNIQUE(leu_id), -- ETCS ID must be unique
    INDEX idx_leu_il_name (leu_name),
    INDEX idx_leu_il_etcs_id (leu_id),
    INDEX idx_leu_il_type (leu_type),
    INDEX idx_leu_il_signalbox (controlled_by_signalbox_id),
    INDEX idx_leu_il_rbc (controlled_by_rbc_id),
    INDEX idx_leu_il_operational (is_operational),
    INDEX idx_leu_il_location (milepost_km),

    -- Ensure valid coverage area
    CHECK (coverage_end_km >= coverage_start_km)
);

COMMENT ON TABLE lineside_electronic_units_il IS 'Lineside Electronic Units from interlocking perspective (source: interlocking3.xsd LinesideElectronicUnitIL)';

-- ============================================================================
-- ETCS CONFIGURATION DATA
-- ============================================================================

-- ETCS configuration packages table
CREATE TABLE etcs_configuration_packages (
    id BIGSERIAL PRIMARY KEY,

    -- Package identification
    package_name VARCHAR(255),
    package_version VARCHAR(100),
    package_type VARCHAR(100), -- trackside, onboard, both

    -- Scope and application
    applies_to_entity_id BIGINT REFERENCES entity_il_base(id),
    geographic_scope_start_km NUMERIC(8,3),
    geographic_scope_end_km NUMERIC(8,3),

    -- Configuration data (stored as JSONB for flexibility)
    configuration_data JSONB NOT NULL,

    -- Validation and approval
    is_validated BOOLEAN DEFAULT FALSE,
    validated_by VARCHAR(255),
    validated_at TIMESTAMP WITH TIME ZONE,
    approval_reference VARCHAR(255),

    -- Version control
    supersedes_package_id BIGINT REFERENCES etcs_configuration_packages(id),
    is_active BOOLEAN DEFAULT FALSE,
    activation_date TIMESTAMP WITH TIME ZONE,
    deactivation_date TIMESTAMP WITH TIME ZONE,

    -- Compatibility
    etcs_baseline_compatibility VARCHAR(50),
    national_system_compatibility JSONB,
    interoperability_requirements JSONB,

    -- Additional attributes
    additional_attributes JSONB,

    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    INDEX idx_etcs_config_packages_name (package_name),
    INDEX idx_etcs_config_packages_version (package_version),
    INDEX idx_etcs_config_packages_type (package_type),
    INDEX idx_etcs_config_packages_entity (applies_to_entity_id),
    INDEX idx_etcs_config_packages_active (is_active),
    INDEX idx_etcs_config_packages_validated (is_validated)
);

COMMENT ON TABLE etcs_configuration_packages IS 'ETCS configuration packages for trackside and onboard equipment (source: interlocking3.xsd EtcsConfigurationPackage)';

-- Grant appropriate permissions
GRANT SELECT ON ALL TABLES IN SCHEMA railml_interlocking TO PUBLIC;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA railml_interlocking TO PUBLIC;

-- ============================================================================
-- COMPLETION
-- ============================================================================

-- Migration completion log
INSERT INTO migration_log (migration_name, executed_at, description)
VALUES ('031_etcs_interlocking_extensions.sql', NOW(), 'Created ETCS-specific interlocking elements, RBC areas, balise groups, LEUs and configuration packages');