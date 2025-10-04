-- Core Timetable Entities for RailML 3.3 Timetable Module
-- This migration creates the main timetable entities including:
-- - Timetable root elements
-- - Validities and operating periods
-- - Categories and train classifications
-- - Commercial and operational trains
-- - Train variants and sections

SET search_path TO railml_timetable, railml_infrastructure, public;

-- ============================================================================
-- TIMETABLE ROOT ENTITIES
-- ============================================================================

-- Main timetable container
CREATE TABLE timetables (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    named_element_id BIGINT NOT NULL REFERENCES timetable_named_elements(id) ON DELETE CASCADE,

    -- Timetable metadata
    version VARCHAR(50),
    scenario_description TEXT,

    -- Time period references
    primary_time_period_start DATE,
    primary_time_period_end DATE,

    -- Additional timetable attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(named_element_id)
);

COMMENT ON TABLE timetables IS 'Main timetable container (source: timetable3.xsd Timetable)';

-- Timetable scenarios for grouping validities and trains
CREATE TABLE timetable_scenarios (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    named_element_id BIGINT NOT NULL REFERENCES timetable_named_elements(id) ON DELETE CASCADE,
    timetable_id BIGINT NOT NULL REFERENCES timetables(id) ON DELETE CASCADE,

    -- Scenario attributes
    scenario_type VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,

    -- Additional scenario attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(named_element_id)
);

COMMENT ON TABLE timetable_scenarios IS 'Timetable scenarios for grouping validities and trains (source: timetable3.xsd TimetableScenario)';

-- ============================================================================
-- VALIDITY AND OPERATING PERIODS
-- ============================================================================

-- Enhanced validity periods with full calendar support
CREATE TABLE validity_periods (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    named_element_id BIGINT NOT NULL REFERENCES timetable_named_elements(id) ON DELETE CASCADE,
    timetable_id BIGINT NOT NULL REFERENCES timetables(id) ON DELETE CASCADE,

    -- Basic validity period
    valid_from DATE NOT NULL,
    valid_to DATE NOT NULL,

    -- Operating days specification
    operating_days_pattern VARCHAR(1000), -- ISO 8601 recurrence pattern
    operating_days_bitmap BIT(366), -- Daily bitmap for leap years

    -- Day type classifications
    working_days BOOLEAN DEFAULT TRUE,
    saturdays BOOLEAN DEFAULT TRUE,
    sundays BOOLEAN DEFAULT TRUE,
    holidays BOOLEAN DEFAULT FALSE,

    -- Special day handling
    special_days JSONB, -- Array of special operating days
    excluded_dates JSONB, -- Array of excluded dates

    -- Time restrictions
    valid_from_time TIME,
    valid_to_time TIME,

    -- Reference to external calendar systems
    external_calendar_ref VARCHAR(255),

    -- Additional validity attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(named_element_id),
    CONSTRAINT chk_validity_date_order CHECK (valid_from <= valid_to),
    CONSTRAINT chk_validity_time_order CHECK (valid_from_time IS NULL OR valid_to_time IS NULL OR valid_from_time <= valid_to_time)
);

COMMENT ON TABLE validity_periods IS 'Enhanced validity periods with full calendar support (source: timetable3.xsd Validity)';
COMMENT ON COLUMN validity_periods.operating_days_bitmap IS 'Bitmap for each day of the year (1=operates, 0=does not operate)';
COMMENT ON COLUMN validity_periods.special_days IS 'JSONB array of special operating days {date, operates}';
COMMENT ON COLUMN validity_periods.excluded_dates IS 'JSONB array of dates excluded from normal pattern';

-- Operating day validity for specific dates
CREATE TABLE operating_day_validities (
    id BIGSERIAL PRIMARY KEY,
    validity_period_id BIGINT NOT NULL REFERENCES validity_periods(id) ON DELETE CASCADE,

    -- Operating day
    operating_date DATE NOT NULL,
    is_operating BOOLEAN NOT NULL DEFAULT TRUE,

    -- Day classification
    day_type VARCHAR(50), -- working_day, saturday, sunday, holiday, special
    holiday_name VARCHAR(255),

    -- Time restrictions for this specific day
    operates_from_time TIME,
    operates_to_time TIME,

    -- Override reasons
    override_reason VARCHAR(500),
    is_exception BOOLEAN DEFAULT FALSE,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(validity_period_id, operating_date)
);

COMMENT ON TABLE operating_day_validities IS 'Operating day validity for specific dates (source: timetable3.xsd OperatingDayValidity)';

-- ============================================================================
-- CATEGORIES AND CLASSIFICATIONS
-- ============================================================================

-- Train and service categories
CREATE TABLE categories (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    named_element_id BIGINT NOT NULL REFERENCES timetable_named_elements(id) ON DELETE CASCADE,
    timetable_id BIGINT NOT NULL REFERENCES timetables(id) ON DELETE CASCADE,

    -- Category classification
    category_type VARCHAR(100) NOT NULL, -- train_category, service_category, commercial_category
    category_code VARCHAR(50),

    -- Commercial attributes
    commercial_name VARCHAR(255),
    commercial_code VARCHAR(50),

    -- Technical attributes
    max_speed_kmh INTEGER,
    train_type_id INTEGER REFERENCES enum_train_type(id),

    -- Priority and scheduling
    priority_level INTEGER DEFAULT 50,
    is_commercial BOOLEAN DEFAULT TRUE,
    is_passenger_service BOOLEAN DEFAULT TRUE,
    is_freight_service BOOLEAN DEFAULT FALSE,

    -- Visual representation
    display_color VARCHAR(7), -- Hex color code
    display_symbol VARCHAR(10),

    -- Additional category attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(named_element_id),
    CONSTRAINT chk_category_speed CHECK (max_speed_kmh IS NULL OR max_speed_kmh > 0),
    CONSTRAINT chk_category_priority CHECK (priority_level >= 0 AND priority_level <= 100)
);

COMMENT ON TABLE categories IS 'Train and service categories (source: timetable3.xsd Category)';
COMMENT ON COLUMN categories.priority_level IS 'Priority level 0-100 (higher number = higher priority)';

-- ============================================================================
-- COMMERCIAL TRAINS
-- ============================================================================

-- Commercial trains (customer view)
CREATE TABLE commercial_trains (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    named_element_id BIGINT NOT NULL REFERENCES timetable_named_elements(id) ON DELETE CASCADE,
    timetable_id BIGINT NOT NULL REFERENCES timetables(id) ON DELETE CASCADE,

    -- Train classification
    category_id BIGINT REFERENCES categories(id),
    train_type_id INTEGER REFERENCES enum_train_type(id),

    -- Commercial attributes
    commercial_train_number VARCHAR(50),
    brand_name VARCHAR(255),
    product_name VARCHAR(255),

    -- Service characteristics
    is_reservation_mandatory BOOLEAN DEFAULT FALSE,
    is_supplement_required BOOLEAN DEFAULT FALSE,
    service_class VARCHAR(50), -- first, second, business, economy

    -- Additional commercial attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(named_element_id)
);

COMMENT ON TABLE commercial_trains IS 'Commercial trains (customer view) (source: timetable3.xsd CommercialTrain)';

-- Commercial train variants
CREATE TABLE commercial_train_variants (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    commercial_train_id BIGINT NOT NULL REFERENCES commercial_trains(id) ON DELETE CASCADE,
    validity_period_id BIGINT NOT NULL REFERENCES validity_periods(id) ON DELETE CASCADE,

    -- Variant attributes
    variant_name VARCHAR(255),
    variant_code VARCHAR(50),

    -- Path and routing
    origin_station VARCHAR(255),
    destination_station VARCHAR(255),
    via_stations JSONB, -- Array of intermediate stations

    -- Service attributes
    booking_class VARCHAR(50),
    has_catering BOOLEAN DEFAULT FALSE,
    has_wifi BOOLEAN DEFAULT FALSE,
    has_power_outlets BOOLEAN DEFAULT FALSE,

    -- Accessibility
    is_wheelchair_accessible BOOLEAN DEFAULT FALSE,
    has_bicycle_transport BOOLEAN DEFAULT FALSE,

    -- Additional variant attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id)
);

COMMENT ON TABLE commercial_train_variants IS 'Commercial train variants (source: timetable3.xsd CommercialTrainVariant)';
COMMENT ON COLUMN commercial_train_variants.via_stations IS 'JSONB array of intermediate stations for display';

-- ============================================================================
-- OPERATIONAL TRAINS
-- ============================================================================

-- Operational trains (infrastructure manager view)
CREATE TABLE operational_trains (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    named_element_id BIGINT NOT NULL REFERENCES timetable_named_elements(id) ON DELETE CASCADE,
    timetable_id BIGINT NOT NULL REFERENCES timetables(id) ON DELETE CASCADE,

    -- Train classification
    category_id BIGINT REFERENCES categories(id),
    train_type_id INTEGER REFERENCES enum_train_type(id),

    -- Operational attributes
    operational_train_number VARCHAR(50),
    train_series VARCHAR(50),

    -- Technical specifications
    max_speed_kmh INTEGER,
    train_length_m NUMERIC(8,2),
    train_weight_tons NUMERIC(10,2),
    axle_load_tons NUMERIC(6,2),

    -- Power and traction
    power_type VARCHAR(50), -- electric, diesel, hybrid, steam
    power_kw INTEGER,
    voltage_v INTEGER,
    frequency_hz NUMERIC(5,2),

    -- Operational constraints
    needs_pilot BOOLEAN DEFAULT FALSE,
    needs_banker BOOLEAN DEFAULT FALSE,
    min_crew_count INTEGER DEFAULT 1,

    -- Infrastructure requirements
    requires_etcs BOOLEAN DEFAULT FALSE,
    requires_pzb BOOLEAN DEFAULT FALSE,
    minimum_platform_length_m INTEGER,

    -- Additional operational attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(named_element_id),
    CONSTRAINT chk_operational_max_speed CHECK (max_speed_kmh IS NULL OR max_speed_kmh > 0),
    CONSTRAINT chk_operational_length CHECK (train_length_m IS NULL OR train_length_m > 0),
    CONSTRAINT chk_operational_weight CHECK (train_weight_tons IS NULL OR train_weight_tons > 0)
);

COMMENT ON TABLE operational_trains IS 'Operational trains (infrastructure manager view) (source: timetable3.xsd OperationalTrain)';

-- Operational train variants
CREATE TABLE operational_train_variants (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    operational_train_id BIGINT NOT NULL REFERENCES operational_trains(id) ON DELETE CASCADE,
    validity_period_id BIGINT NOT NULL REFERENCES validity_periods(id) ON DELETE CASCADE,

    -- Variant attributes
    variant_name VARCHAR(255),
    variant_code VARCHAR(50),

    -- Path and routing
    origin_operational_point VARCHAR(255),
    destination_operational_point VARCHAR(255),
    route_description TEXT,

    -- Technical variant attributes
    variant_max_speed_kmh INTEGER,
    variant_length_m NUMERIC(8,2),
    variant_weight_tons NUMERIC(10,2),

    -- Operational specifics
    direction_id INTEGER REFERENCES enum_direction(id),
    is_return_trip BOOLEAN DEFAULT FALSE,
    requires_path_conflict_detection BOOLEAN DEFAULT TRUE,

    -- Additional variant attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id)
);

COMMENT ON TABLE operational_train_variants IS 'Operational train variants (source: timetable3.xsd OperationalTrainVariant)';

-- ============================================================================
-- TRAIN RELATIONSHIPS
-- ============================================================================

-- Relationship between commercial and operational trains
CREATE TABLE commercial_operational_train_relations (
    id BIGSERIAL PRIMARY KEY,
    commercial_train_variant_id BIGINT NOT NULL REFERENCES commercial_train_variants(id) ON DELETE CASCADE,
    operational_train_variant_id BIGINT NOT NULL REFERENCES operational_train_variants(id) ON DELETE CASCADE,

    -- Relationship attributes
    relation_type VARCHAR(50) DEFAULT 'implements', -- implements, supplements, replaces
    effective_from DATE,
    effective_to DATE,

    -- Mapping attributes
    section_mapping JSONB, -- Maps commercial sections to operational sections

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(commercial_train_variant_id, operational_train_variant_id),
    CONSTRAINT chk_relation_dates CHECK (effective_from IS NULL OR effective_to IS NULL OR effective_from <= effective_to)
);

COMMENT ON TABLE commercial_operational_train_relations IS 'Relationship between commercial and operational trains';
COMMENT ON COLUMN commercial_operational_train_relations.section_mapping IS 'JSONB mapping of commercial to operational sections';

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Timetable indexes
CREATE INDEX idx_timetables_base_element ON timetables(base_element_id);
CREATE INDEX idx_timetables_period ON timetables(primary_time_period_start, primary_time_period_end);

-- Scenario indexes
CREATE INDEX idx_scenarios_timetable ON timetable_scenarios(timetable_id);
CREATE INDEX idx_scenarios_active ON timetable_scenarios(is_active);

-- Validity indexes
CREATE INDEX idx_validities_timetable ON validity_periods(timetable_id);
CREATE INDEX idx_validities_period ON validity_periods(valid_from, valid_to);
CREATE INDEX idx_validities_days ON validity_periods(working_days, saturdays, sundays, holidays);

-- Operating day indexes
CREATE INDEX idx_operating_days_validity ON operating_day_validities(validity_period_id);
CREATE INDEX idx_operating_days_date ON operating_day_validities(operating_date);
CREATE INDEX idx_operating_days_operating ON operating_day_validities(is_operating);

-- Category indexes
CREATE INDEX idx_categories_timetable ON categories(timetable_id);
CREATE INDEX idx_categories_type ON categories(category_type);
CREATE INDEX idx_categories_commercial ON categories(is_commercial, is_passenger_service, is_freight_service);

-- Commercial train indexes
CREATE INDEX idx_commercial_trains_timetable ON commercial_trains(timetable_id);
CREATE INDEX idx_commercial_trains_category ON commercial_trains(category_id);
CREATE INDEX idx_commercial_trains_number ON commercial_trains(commercial_train_number);

-- Commercial variant indexes
CREATE INDEX idx_commercial_variants_train ON commercial_train_variants(commercial_train_id);
CREATE INDEX idx_commercial_variants_validity ON commercial_train_variants(validity_period_id);

-- Operational train indexes
CREATE INDEX idx_operational_trains_timetable ON operational_trains(timetable_id);
CREATE INDEX idx_operational_trains_category ON operational_trains(category_id);
CREATE INDEX idx_operational_trains_number ON operational_trains(operational_train_number);

-- Operational variant indexes
CREATE INDEX idx_operational_variants_train ON operational_train_variants(operational_train_id);
CREATE INDEX idx_operational_variants_validity ON operational_train_variants(validity_period_id);
CREATE INDEX idx_operational_variants_direction ON operational_train_variants(direction_id);

-- Relation indexes
CREATE INDEX idx_train_relations_commercial ON commercial_operational_train_relations(commercial_train_variant_id);
CREATE INDEX idx_train_relations_operational ON commercial_operational_train_relations(operational_train_variant_id);

-- ============================================================================
-- TRIGGERS FOR AUTOMATIC TIMESTAMP UPDATES
-- ============================================================================

CREATE TRIGGER tr_timetables_updated
    BEFORE UPDATE ON timetables
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_timetable_scenarios_updated
    BEFORE UPDATE ON timetable_scenarios
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_validity_periods_updated
    BEFORE UPDATE ON validity_periods
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_categories_updated
    BEFORE UPDATE ON categories
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_commercial_trains_updated
    BEFORE UPDATE ON commercial_trains
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_commercial_train_variants_updated
    BEFORE UPDATE ON commercial_train_variants
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_operational_trains_updated
    BEFORE UPDATE ON operational_trains
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_operational_train_variants_updated
    BEFORE UPDATE ON operational_train_variants
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

-- Reset search path
SET search_path TO public;