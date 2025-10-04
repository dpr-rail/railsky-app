-- Electrification and Technical Systems Tables for RailML 3.3
-- This migration creates tables for electrification, ETCS, radio systems,
-- and other technical infrastructure components

SET search_path TO railml_infrastructure, public;

-- ============================================================================
-- ELECTRIFICATION SYSTEMS
-- ============================================================================

-- Electrification sections
CREATE TABLE electrification_sections (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Electrification properties
    interface_type VARCHAR(50) REFERENCES enum_electrification_interface_type(code),
    energy_supply_system_id BIGINT REFERENCES enum_energy_supply_system(id),

    -- Electrical properties
    nominal_voltage DECIMAL(10, 3),
    voltage_units VARCHAR(20) DEFAULT 'V' CHECK (voltage_units IN ('V', 'kV')),
    frequency DECIMAL(10, 3),
    frequency_units VARCHAR(20) DEFAULT 'Hz' CHECK (frequency_units IN ('Hz', 'kHz')),

    -- Current properties
    max_current DECIMAL(10, 3),
    current_units VARCHAR(20) DEFAULT 'A' CHECK (current_units IN ('A', 'kA')),

    -- Protection systems
    protection_system_id BIGINT REFERENCES enum_protection_system(id),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE electrification_sections IS 'Railway electrification sections (source: infrastructure3.xsd ElectrificationSection)';

-- Contact wires (overhead line details)
CREATE TABLE contact_wires (
    id BIGSERIAL PRIMARY KEY,
    electrification_section_id BIGINT NOT NULL REFERENCES electrification_sections(id) ON DELETE CASCADE,

    -- Wire properties
    contact_line_type_id BIGINT REFERENCES enum_contact_line_type(id),
    material_id BIGINT REFERENCES enum_material_type(id),
    cross_section DECIMAL(10, 3), -- mm²

    -- Installation properties
    height DECIMAL(6, 3), -- meters
    tension DECIMAL(10, 3), -- Newtons

    -- Position information
    lateral_side VARCHAR(20) REFERENCES enum_lateral_side(code),
    start_intrinsic_coord DECIMAL(10, 9) CHECK (start_intrinsic_coord >= 0 AND start_intrinsic_coord <= 1),
    end_intrinsic_coord DECIMAL(10, 9) CHECK (end_intrinsic_coord >= 0 AND end_intrinsic_coord <= 1),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE contact_wires IS 'Overhead contact wire systems (source: infrastructure3.xsd ContactWire)';

-- Pantograph spacing requirements
CREATE TABLE pantograph_spacing (
    id BIGSERIAL PRIMARY KEY,
    electrification_section_id BIGINT NOT NULL REFERENCES electrification_sections(id) ON DELETE CASCADE,

    -- Spacing properties
    min_spacing DECIMAL(6, 3), -- meters
    max_spacing DECIMAL(6, 3), -- meters

    -- Application
    train_type VARCHAR(50) REFERENCES enum_train_type(code),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE pantograph_spacing IS 'Pantograph spacing requirements (source: infrastructure3.xsd PantographSpacing)';

-- System separation sections
CREATE TABLE system_separation_sections (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Separation properties
    separation_type VARCHAR(50),

    -- Electrical isolation
    insulated BOOLEAN DEFAULT TRUE,

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE system_separation_sections IS 'Electrical system separation sections (source: infrastructure3.xsd SystemSeparationSection)';

-- Phase separation sections
CREATE TABLE phase_separation_sections (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Phase properties
    separation_method VARCHAR(50),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE phase_separation_sections IS 'Phase separation sections (source: infrastructure3.xsd PhaseSeparationSection)';

-- ============================================================================
-- ETCS (EUROPEAN TRAIN CONTROL SYSTEM)
-- ============================================================================

-- ETCS areas (coverage areas for ETCS)
CREATE TABLE etcs_areas (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- ETCS properties
    etcs_level VARCHAR(20) REFERENCES enum_etcs_level_type(code),
    version VARCHAR(20),

    -- Coverage properties
    coverage_type VARCHAR(50),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE etcs_areas IS 'ETCS coverage areas (source: infrastructure3.xsd EtcsArea)';

-- ETCS level transitions
CREATE TABLE etcs_level_transitions (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Transition properties
    transition_type VARCHAR(50) REFERENCES enum_level_transition_type(code),

    -- Source and destination levels
    source_level VARCHAR(20) REFERENCES enum_etcs_level_type(code),
    destination_level VARCHAR(20) REFERENCES enum_etcs_level_type(code),

    -- Transition parameters
    priority INTEGER,
    conditional BOOLEAN DEFAULT FALSE,

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE etcs_level_transitions IS 'ETCS level transitions (source: infrastructure3.xsd EtcsLevelTransition)';

-- RBC (Radio Block Centre) borders
CREATE TABLE rbc_borders (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- RBC properties
    rbc_id VARCHAR(50),
    phone_number VARCHAR(50),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE rbc_borders IS 'RBC (Radio Block Centre) borders (source: infrastructure3.xsd RbcBorder)';

-- ============================================================================
-- BALISE SYSTEMS
-- ============================================================================

-- Balise groups (ETCS transponder groups)
CREATE TABLE balise_groups (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Balise group properties
    group_type VARCHAR(50),
    functional_type VARCHAR(50),
    application_type VARCHAR(50),

    -- Technical properties
    duplicate BOOLEAN DEFAULT FALSE,
    switching BOOLEAN DEFAULT FALSE,

    -- Coverage
    coverage VARCHAR(50),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE balise_groups IS 'ETCS balise groups (source: infrastructure3.xsd BaliseGroup)';

-- Individual balises within groups
CREATE TABLE balises (
    id BIGSERIAL PRIMARY KEY,
    balise_group_id BIGINT NOT NULL REFERENCES balise_groups(id) ON DELETE CASCADE,

    -- Balise properties
    balise_type VARCHAR(50),
    balise_id VARCHAR(50),

    -- Position within group
    group_position INTEGER,

    -- Technical properties
    duplicate BOOLEAN DEFAULT FALSE,
    reversible BOOLEAN DEFAULT FALSE,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE balises IS 'Individual ETCS balises (source: infrastructure3.xsd Balise)';

-- Balise connections to LEU (Lineside Electronic Unit)
CREATE TABLE balise_connections (
    id BIGSERIAL PRIMARY KEY,
    balise_id BIGINT NOT NULL REFERENCES balises(id) ON DELETE CASCADE,

    -- Connection properties
    connection_type VARCHAR(50),
    leu_ref VARCHAR(255),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE balise_connections IS 'Balise connections to LEU (source: infrastructure3.xsd BaliseConnection)';

-- ============================================================================
-- RADIO SYSTEMS
-- ============================================================================

-- Train radio systems
CREATE TABLE train_radios (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Radio properties
    radio_system VARCHAR(50),
    network_id VARCHAR(50),

    -- Coverage properties
    coverage_type VARCHAR(50),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE train_radios IS 'Train radio communication systems (source: infrastructure3.xsd TrainRadio)';

-- Lineside Electronic Units (LEU)
CREATE TABLE lineside_electronic_units (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- LEU properties
    leu_type VARCHAR(50),
    leu_id VARCHAR(50),

    -- Technical properties
    version VARCHAR(20),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE lineside_electronic_units IS 'Lineside Electronic Units (source: infrastructure3.xsd LinesideElectronicUnitIS)';

-- ============================================================================
-- EUROLOOP SYSTEMS
-- ============================================================================

-- Euroloop systems
CREATE TABLE euroloops (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Loop properties
    loop_type VARCHAR(50),
    frequency DECIMAL(10, 3),
    frequency_units VARCHAR(20) DEFAULT 'Hz' CHECK (frequency_units IN ('Hz', 'kHz')),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE euroloops IS 'Euroloop transmission systems (source: infrastructure3.xsd Loop)';

-- Euroloop connections
CREATE TABLE euroloop_connections (
    id BIGSERIAL PRIMARY KEY,
    euroloop_id BIGINT NOT NULL REFERENCES euroloops(id) ON DELETE CASCADE,

    -- Connection properties
    connection_type VARCHAR(50),
    leu_ref VARCHAR(255),

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE euroloop_connections IS 'Euroloop connections (source: infrastructure3.xsd EuroloopConnection)';

-- ============================================================================
-- TRAIN PROTECTION ELEMENTS
-- ============================================================================

-- Train protection elements (ATP/ATC systems)
CREATE TABLE train_protection_elements (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Protection properties
    protection_system VARCHAR(50),
    protection_type VARCHAR(50),

    -- System parameters
    protection_level VARCHAR(20),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE train_protection_elements IS 'Train protection systems (source: infrastructure3.xsd TrainProtectionElement)';

-- ============================================================================
-- SPEED SECTIONS AND RESTRICTIONS
-- ============================================================================

-- Speed sections
CREATE TABLE speed_sections (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Speed properties
    max_speed DECIMAL(10, 3) NOT NULL,
    speed_units VARCHAR(20) DEFAULT 'km/h' CHECK (speed_units IN ('km/h', 'mph', 'm/s')),

    -- Applicability
    train_type VARCHAR(50) REFERENCES enum_train_type(code),
    direction VARCHAR(20) REFERENCES enum_application_direction(code),

    -- Validity
    endpoint_validity VARCHAR(50),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE speed_sections IS 'Speed restriction sections (source: infrastructure3.xsd SpeedSection)';

-- Weight limits
CREATE TABLE weight_limits (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Weight properties
    max_axle_weight DECIMAL(10, 3),
    max_weight_per_meter DECIMAL(10, 3),
    max_total_weight DECIMAL(15, 3),
    weight_units VARCHAR(20) DEFAULT 'tonnes' CHECK (weight_units IN ('tonnes', 'kg')),

    -- Applicability
    train_type VARCHAR(50) REFERENCES enum_train_type(code),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE weight_limits IS 'Weight restriction sections (source: infrastructure3.xsd WeightLimit)';

-- Loading gauge profiles
CREATE TABLE loading_gauges (
    id BIGSERIAL PRIMARY KEY,
    functional_entity_id BIGINT NOT NULL REFERENCES functional_infrastructure_entities(id) ON DELETE CASCADE,

    -- Gauge properties
    gauge_type VARCHAR(50),
    gauge_profile VARCHAR(100),

    -- Dimensions
    max_height DECIMAL(6, 3),
    max_width DECIMAL(6, 3),
    dimension_units VARCHAR(20) DEFAULT 'metres' CHECK (dimension_units IN ('metres', 'miles')),

    UNIQUE(functional_entity_id)
);

COMMENT ON TABLE loading_gauges IS 'Loading gauge restrictions (source: infrastructure3.xsd LoadingGauge)';

-- ============================================================================
-- INDEXES FOR ELECTRIFICATION AND TECHNICAL SYSTEMS
-- ============================================================================

-- Electrification indexes
CREATE INDEX idx_electrification_sections_functional_entity ON electrification_sections(functional_entity_id);
CREATE INDEX idx_contact_wires_electrification ON contact_wires(electrification_section_id);
CREATE INDEX idx_pantograph_spacing_electrification ON pantograph_spacing(electrification_section_id);
CREATE INDEX idx_system_separation_sections_functional_entity ON system_separation_sections(functional_entity_id);
CREATE INDEX idx_phase_separation_sections_functional_entity ON phase_separation_sections(functional_entity_id);

-- ETCS indexes
CREATE INDEX idx_etcs_areas_functional_entity ON etcs_areas(functional_entity_id);
CREATE INDEX idx_etcs_level_transitions_functional_entity ON etcs_level_transitions(functional_entity_id);
CREATE INDEX idx_rbc_borders_functional_entity ON rbc_borders(functional_entity_id);

-- Balise system indexes
CREATE INDEX idx_balise_groups_functional_entity ON balise_groups(functional_entity_id);
CREATE INDEX idx_balises_group ON balises(balise_group_id);
CREATE INDEX idx_balise_connections_balise ON balise_connections(balise_id);

-- Radio system indexes
CREATE INDEX idx_train_radios_functional_entity ON train_radios(functional_entity_id);
CREATE INDEX idx_lineside_electronic_units_functional_entity ON lineside_electronic_units(functional_entity_id);

-- Euroloop indexes
CREATE INDEX idx_euroloops_functional_entity ON euroloops(functional_entity_id);
CREATE INDEX idx_euroloop_connections_euroloop ON euroloop_connections(euroloop_id);

-- Protection system indexes
CREATE INDEX idx_train_protection_elements_functional_entity ON train_protection_elements(functional_entity_id);

-- Speed and restriction indexes
CREATE INDEX idx_speed_sections_functional_entity ON speed_sections(functional_entity_id);
CREATE INDEX idx_speed_sections_train_type ON speed_sections(train_type);
CREATE INDEX idx_weight_limits_functional_entity ON weight_limits(functional_entity_id);
CREATE INDEX idx_loading_gauges_functional_entity ON loading_gauges(functional_entity_id);

-- Performance indexes for technical queries
CREATE INDEX idx_electrification_sections_interface_type ON electrification_sections(interface_type);
CREATE INDEX idx_etcs_areas_level ON etcs_areas(etcs_level);
CREATE INDEX idx_balise_groups_type ON balise_groups(group_type);
CREATE INDEX idx_speed_sections_max_speed ON speed_sections(max_speed);