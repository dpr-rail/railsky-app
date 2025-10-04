-- Extension Tables for RailML 3.3 Timetable Module
-- This migration creates extension tables for:
-- - Passenger information and announcements
-- - Temporary restrictions and capacity limitations
-- - External references and integrations
-- - Additional specialized structures

SET search_path TO railml_timetable, railml_infrastructure, public;

-- ============================================================================
-- PASSENGER INFORMATION SYSTEMS
-- ============================================================================

-- Passenger text information (displays, signs, apps)
CREATE TABLE passenger_text_information (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    named_element_id BIGINT NOT NULL REFERENCES timetable_named_elements(id) ON DELETE CASCADE,
    timetable_id BIGINT NOT NULL REFERENCES timetables(id) ON DELETE CASCADE,

    -- Information classification
    info_type_id INTEGER REFERENCES enum_passenger_text_info_type(id),
    info_category VARCHAR(100), -- real_time, static, emergency, promotional

    -- Content and presentation
    display_text TEXT NOT NULL,
    display_language VARCHAR(5) DEFAULT 'en',
    font_size VARCHAR(20),
    text_color VARCHAR(7), -- Hex color
    background_color VARCHAR(7), -- Hex color

    -- Display timing and conditions
    display_start_time TIME,
    display_end_time TIME,
    display_duration_seconds INTEGER,
    priority_level INTEGER DEFAULT 50,

    -- Location and targeting
    target_locations JSONB, -- Array of location references
    target_platforms JSONB, -- Array of platform references
    target_trains JSONB, -- Array of train references

    -- Validity and scheduling
    valid_from_date DATE,
    valid_to_date DATE,
    operating_days JSONB, -- Array of operating day patterns

    -- Media and channels
    output_channels JSONB, -- Array of output channels (displays, mobile, web)
    media_resources JSONB, -- Array of media resource references

    -- Additional information attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(named_element_id),
    CONSTRAINT chk_passenger_info_priority CHECK (priority_level >= 0 AND priority_level <= 100),
    CONSTRAINT chk_passenger_info_dates CHECK (valid_from_date IS NULL OR valid_to_date IS NULL OR valid_from_date <= valid_to_date)
);

COMMENT ON TABLE passenger_text_information IS 'Passenger text information for displays and systems (source: timetable3.xsd PassengerTextInfo)';
COMMENT ON COLUMN passenger_text_information.target_locations IS 'JSONB array of locations where this information should be displayed';
COMMENT ON COLUMN passenger_text_information.output_channels IS 'JSONB array of output channels (displays, mobile_app, website, etc.)';

-- Text fragments for multilingual content
CREATE TABLE text_fragments (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    passenger_text_info_id BIGINT NOT NULL REFERENCES passenger_text_information(id) ON DELETE CASCADE,

    -- Fragment attributes
    fragment_type VARCHAR(100) NOT NULL, -- destination, via, platform, delay, cancellation
    sequence_number INTEGER NOT NULL,

    -- Content
    text_content TEXT NOT NULL,
    language_code VARCHAR(5) NOT NULL DEFAULT 'en',

    -- Formatting
    is_bold BOOLEAN DEFAULT FALSE,
    is_italic BOOLEAN DEFAULT FALSE,
    is_underlined BOOLEAN DEFAULT FALSE,
    text_size VARCHAR(20), -- small, medium, large, xlarge

    -- Additional fragment attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(passenger_text_info_id, sequence_number, language_code)
);

COMMENT ON TABLE text_fragments IS 'Text fragments for multilingual passenger information (source: timetable3.xsd TextFragment)';

-- ============================================================================
-- ANNOUNCEMENT SYSTEMS
-- ============================================================================

-- Audio announcements for stations and trains
CREATE TABLE announcements (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    named_element_id BIGINT NOT NULL REFERENCES timetable_named_elements(id) ON DELETE CASCADE,
    timetable_id BIGINT NOT NULL REFERENCES timetables(id) ON DELETE CASCADE,

    -- Announcement classification
    announcement_type VARCHAR(100) NOT NULL, -- arrival, departure, delay, cancellation, platform_change
    announcement_category VARCHAR(100), -- automatic, manual, emergency

    -- Timing and triggers
    trigger_event VARCHAR(100), -- train_approach, train_arrival, train_departure, delay_threshold
    trigger_time_before_minutes INTEGER DEFAULT 0,
    trigger_conditions JSONB, -- Complex trigger conditions

    -- Audio attributes
    language_code VARCHAR(5) DEFAULT 'en',
    voice_type VARCHAR(50), -- male, female, synthetic, recorded
    volume_level INTEGER DEFAULT 50,
    speech_rate VARCHAR(20), -- slow, normal, fast

    -- Content and templates
    announcement_text TEXT,
    text_to_speech_template VARCHAR(100),
    audio_file_reference VARCHAR(500),

    -- Location and targeting
    target_locations JSONB, -- Array of location references
    announcement_zones JSONB, -- Array of announcement zone references
    maximum_range_meters INTEGER,

    -- Scheduling and validity
    valid_from_date DATE,
    valid_to_date DATE,
    operating_hours_from TIME,
    operating_hours_to TIME,

    -- Additional announcement attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(named_element_id),
    CONSTRAINT chk_announcement_volume CHECK (volume_level >= 0 AND volume_level <= 100),
    CONSTRAINT chk_announcement_dates CHECK (valid_from_date IS NULL OR valid_to_date IS NULL OR valid_from_date <= valid_to_date)
);

COMMENT ON TABLE announcements IS 'Audio announcements for stations and trains (source: timetable3.xsd Announcement)';
COMMENT ON COLUMN announcements.trigger_conditions IS 'JSONB storage for complex announcement trigger conditions';

-- Announcement variants for different conditions
CREATE TABLE announcement_variants (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    announcement_id BIGINT NOT NULL REFERENCES announcements(id) ON DELETE CASCADE,

    -- Variant attributes
    variant_name VARCHAR(255),
    variant_condition VARCHAR(500), -- Condition when this variant should be used

    -- Content variations
    variant_text TEXT,
    variant_audio_file VARCHAR(500),
    variant_language VARCHAR(5),

    -- Timing variations
    variant_duration_seconds INTEGER,
    variant_delay_seconds INTEGER,

    -- Additional variant attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id)
);

COMMENT ON TABLE announcement_variants IS 'Announcement variants for different conditions (source: timetable3.xsd AnnouncementVariant)';

-- Audio fragments for building announcements
CREATE TABLE audio_fragments (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    announcement_id BIGINT NOT NULL REFERENCES announcements(id) ON DELETE CASCADE,

    -- Fragment attributes
    fragment_type VARCHAR(100) NOT NULL, -- intro, train_number, destination, platform, time, outro
    sequence_number INTEGER NOT NULL,

    -- Audio content
    audio_file_reference VARCHAR(500),
    text_content TEXT, -- For text-to-speech
    duration_seconds NUMERIC(6,3),

    -- Audio properties
    volume_adjustment INTEGER DEFAULT 0, -- -100 to +100
    pitch_adjustment INTEGER DEFAULT 0, -- -100 to +100
    speed_adjustment INTEGER DEFAULT 0, -- -100 to +100

    -- Additional fragment attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(announcement_id, sequence_number)
);

COMMENT ON TABLE audio_fragments IS 'Audio fragments for building announcements (source: timetable3.xsd AudioFragment)';

-- ============================================================================
-- TEMPORARY RESTRICTIONS AND CAPACITY LIMITATIONS
-- ============================================================================

-- Temporary restrictions affecting train operations
CREATE TABLE temporary_restrictions (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    named_element_id BIGINT NOT NULL REFERENCES timetable_named_elements(id) ON DELETE CASCADE,
    timetable_id BIGINT NOT NULL REFERENCES timetables(id) ON DELETE CASCADE,

    -- Restriction classification
    restriction_reason_id INTEGER REFERENCES enum_capacity_restriction_reason(id),
    restriction_type VARCHAR(100), -- speed, capacity, closure, signaling, electrification

    -- Planning and execution states
    planning_state_id INTEGER REFERENCES enum_capacity_restriction_planning_state(id),
    execution_state_id INTEGER REFERENCES enum_capacity_restriction_execution_state(id),

    -- Timing
    planned_start_datetime TIMESTAMP WITH TIME ZONE,
    planned_end_datetime TIMESTAMP WITH TIME ZONE,
    actual_start_datetime TIMESTAMP WITH TIME ZONE,
    actual_end_datetime TIMESTAMP WITH TIME ZONE,

    -- Impact description
    impact_description TEXT,
    affected_direction_id INTEGER REFERENCES enum_affected_direction(id),
    severity_level INTEGER DEFAULT 50, -- 0-100 scale

    -- Operational impact
    speed_restriction_kmh INTEGER,
    capacity_reduction_percent INTEGER,
    requires_pilot BOOLEAN DEFAULT FALSE,
    requires_special_clearance BOOLEAN DEFAULT FALSE,

    -- Responsibility and contact
    responsible_organization VARCHAR(255),
    contact_information JSONB,

    -- Additional restriction attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(named_element_id),
    CONSTRAINT chk_restriction_severity CHECK (severity_level >= 0 AND severity_level <= 100),
    CONSTRAINT chk_restriction_capacity CHECK (capacity_reduction_percent IS NULL OR (capacity_reduction_percent >= 0 AND capacity_reduction_percent <= 100)),
    CONSTRAINT chk_restriction_planned_times CHECK (planned_start_datetime IS NULL OR planned_end_datetime IS NULL OR planned_start_datetime <= planned_end_datetime)
);

COMMENT ON TABLE temporary_restrictions IS 'Temporary restrictions affecting train operations (source: timetable3.xsd TemporaryRestriction)';

-- Areas affected by temporary restrictions
CREATE TABLE temporary_restriction_areas (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    temporary_restriction_id BIGINT NOT NULL REFERENCES temporary_restrictions(id) ON DELETE CASCADE,

    -- Area identification
    area_name VARCHAR(255),
    area_type VARCHAR(100), -- track_section, operational_point, route, line

    -- Infrastructure references (connecting to infrastructure schema)
    infrastructure_element_id BIGINT, -- References various infrastructure elements
    infrastructure_element_type VARCHAR(100), -- track, operational_point, route, etc.

    -- Geographical boundaries
    from_mileage NUMERIC(12,3),
    to_mileage NUMERIC(12,3),
    from_coordinate_x NUMERIC(12,3),
    from_coordinate_y NUMERIC(12,3),
    to_coordinate_x NUMERIC(12,3),
    to_coordinate_y NUMERIC(12,3),

    -- Area-specific conditions
    area_conditions JSONB, -- Specific conditions for this area
    bypass_route_available BOOLEAN DEFAULT FALSE,
    alternative_routing JSONB, -- Array of alternative route references

    -- Additional area attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id)
);

COMMENT ON TABLE temporary_restriction_areas IS 'Areas affected by temporary restrictions (source: timetable3.xsd TemporaryRestrictionArea)';
COMMENT ON COLUMN temporary_restriction_areas.area_conditions IS 'JSONB storage for area-specific restriction conditions';

-- Operations affected by temporary restrictions
CREATE TABLE temporary_restriction_operations (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    temporary_restriction_id BIGINT NOT NULL REFERENCES temporary_restrictions(id) ON DELETE CASCADE,

    -- Operation identification
    operation_type VARCHAR(100), -- train_operation, maintenance, construction
    operation_description TEXT,

    -- Affected trains or services
    affected_train_ids JSONB, -- Array of train references
    affected_service_types JSONB, -- Array of service type references

    -- Operation timing
    operation_start_time TIME,
    operation_end_time TIME,
    operation_duration_minutes INTEGER,

    -- Impact on operations
    operation_impact VARCHAR(100), -- cancellation, diversion, delay, speed_restriction
    estimated_delay_minutes INTEGER,
    requires_bus_replacement BOOLEAN DEFAULT FALSE,

    -- Additional operation attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id)
);

COMMENT ON TABLE temporary_restriction_operations IS 'Operations affected by temporary restrictions (source: timetable3.xsd TemporaryRestrictionOperation)';

-- ============================================================================
-- EXTERNAL REFERENCES AND INTEGRATIONS
-- ============================================================================

-- External references to other systems
CREATE TABLE external_references (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    parent_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,

    -- Reference attributes
    reference_type VARCHAR(100) NOT NULL, -- train, stop, route, system
    external_system VARCHAR(100) NOT NULL,
    external_id VARCHAR(255) NOT NULL,
    external_url VARCHAR(1000),

    -- Reference metadata
    reference_description TEXT,
    reference_version VARCHAR(50),
    last_synchronized_at TIMESTAMP WITH TIME ZONE,

    -- Mapping information
    mapping_rules JSONB, -- Rules for data mapping between systems
    data_transformation JSONB, -- Transformation rules for data conversion

    -- Additional reference attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(external_system, external_id)
);

COMMENT ON TABLE external_references IS 'External references to other systems (source: timetable3.xsd ExternalReference*)';

-- External train numbers and identifiers
CREATE TABLE external_train_numbers (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    train_id BIGINT, -- Can reference commercial or operational trains
    train_type VARCHAR(100) NOT NULL, -- commercial, operational

    -- External identifier
    external_system VARCHAR(100) NOT NULL,
    external_train_number VARCHAR(100) NOT NULL,
    external_train_name VARCHAR(255),

    -- Company and operator information
    company_code VARCHAR(10),
    operator_code VARCHAR(10),
    commercial_code VARCHAR(50),

    -- TAF/TAP TSI attributes
    taf_tap_object_type_id INTEGER REFERENCES enum_taf_tap_tsi_object_type(id),
    taf_tap_case_id VARCHAR(100),
    taf_tap_path_id VARCHAR(100),

    -- Validity period
    valid_from_date DATE,
    valid_to_date DATE,

    -- Additional external attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(external_system, external_train_number, valid_from_date),
    CONSTRAINT chk_external_train_dates CHECK (valid_from_date IS NULL OR valid_to_date IS NULL OR valid_from_date <= valid_to_date)
);

COMMENT ON TABLE external_train_numbers IS 'External train numbers and identifiers (source: timetable3.xsd ExternalTrainNumber)';

-- ============================================================================
-- MEDIA RESOURCES AND CATEGORIES
-- ============================================================================

-- Media categories for organizing content
CREATE TABLE media_categories (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    named_element_id BIGINT NOT NULL REFERENCES timetable_named_elements(id) ON DELETE CASCADE,

    -- Category attributes
    category_type VARCHAR(100) NOT NULL, -- audio, video, image, document
    category_purpose VARCHAR(100), -- announcement, information, emergency, entertainment

    -- Organization
    parent_category_id BIGINT REFERENCES media_categories(id),
    sort_order INTEGER,

    -- Access control
    access_level VARCHAR(50) DEFAULT 'public', -- public, internal, restricted
    required_permissions JSONB,

    -- Additional category attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(named_element_id)
);

COMMENT ON TABLE media_categories IS 'Media categories for organizing content (source: timetable3.xsd MediaCategory)';

-- Media resources (files, URLs, etc.)
CREATE TABLE media_resources (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    media_category_id BIGINT REFERENCES media_categories(id),

    -- Resource identification
    resource_name VARCHAR(255) NOT NULL,
    resource_type VARCHAR(100) NOT NULL, -- audio_file, video_file, image, url, text
    mime_type VARCHAR(100),

    -- Resource location
    file_path VARCHAR(1000),
    file_url VARCHAR(1000),
    file_size_bytes BIGINT,

    -- Resource properties
    duration_seconds NUMERIC(10,3), -- For audio/video
    resolution VARCHAR(20), -- For images/video
    language_code VARCHAR(5),

    -- Usage tracking
    usage_count INTEGER DEFAULT 0,
    last_used_at TIMESTAMP WITH TIME ZONE,

    -- Validity and versioning
    version VARCHAR(50),
    valid_from_date DATE,
    valid_to_date DATE,

    -- Additional resource attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    CONSTRAINT chk_media_resource_dates CHECK (valid_from_date IS NULL OR valid_to_date IS NULL OR valid_from_date <= valid_to_date)
);

COMMENT ON TABLE media_resources IS 'Media resources (files, URLs, etc.) (source: timetable3.xsd MediaResources)';

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Passenger information indexes
CREATE INDEX idx_passenger_text_info_timetable ON passenger_text_information(timetable_id);
CREATE INDEX idx_passenger_text_info_type ON passenger_text_information(info_type_id);
CREATE INDEX idx_passenger_text_info_dates ON passenger_text_information(valid_from_date, valid_to_date);
CREATE INDEX idx_text_fragments_info ON text_fragments(passenger_text_info_id);
CREATE INDEX idx_text_fragments_language ON text_fragments(language_code);

-- Announcement indexes
CREATE INDEX idx_announcements_timetable ON announcements(timetable_id);
CREATE INDEX idx_announcements_type ON announcements(announcement_type);
CREATE INDEX idx_announcements_dates ON announcements(valid_from_date, valid_to_date);
CREATE INDEX idx_announcement_variants_announcement ON announcement_variants(announcement_id);
CREATE INDEX idx_audio_fragments_announcement ON audio_fragments(announcement_id);

-- Temporary restriction indexes
CREATE INDEX idx_temp_restrictions_timetable ON temporary_restrictions(timetable_id);
CREATE INDEX idx_temp_restrictions_reason ON temporary_restrictions(restriction_reason_id);
CREATE INDEX idx_temp_restrictions_state ON temporary_restrictions(planning_state_id, execution_state_id);
CREATE INDEX idx_temp_restrictions_times ON temporary_restrictions(planned_start_datetime, planned_end_datetime);
CREATE INDEX idx_temp_restriction_areas_restriction ON temporary_restriction_areas(temporary_restriction_id);
CREATE INDEX idx_temp_restriction_operations_restriction ON temporary_restriction_operations(temporary_restriction_id);

-- External reference indexes
CREATE INDEX idx_external_references_parent ON external_references(parent_element_id);
CREATE INDEX idx_external_references_system ON external_references(external_system, external_id);
CREATE INDEX idx_external_train_numbers_train ON external_train_numbers(train_id, train_type);
CREATE INDEX idx_external_train_numbers_system ON external_train_numbers(external_system, external_train_number);

-- Media indexes
CREATE INDEX idx_media_categories_parent ON media_categories(parent_category_id);
CREATE INDEX idx_media_categories_type ON media_categories(category_type);
CREATE INDEX idx_media_resources_category ON media_resources(media_category_id);
CREATE INDEX idx_media_resources_type ON media_resources(resource_type);

-- ============================================================================
-- TRIGGERS FOR AUTOMATIC TIMESTAMP UPDATES
-- ============================================================================

CREATE TRIGGER tr_passenger_text_information_updated
    BEFORE UPDATE ON passenger_text_information
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_announcements_updated
    BEFORE UPDATE ON announcements
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_temporary_restrictions_updated
    BEFORE UPDATE ON temporary_restrictions
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_external_references_updated
    BEFORE UPDATE ON external_references
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_external_train_numbers_updated
    BEFORE UPDATE ON external_train_numbers
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_media_categories_updated
    BEFORE UPDATE ON media_categories
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_media_resources_updated
    BEFORE UPDATE ON media_resources
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

-- Reset search path
SET search_path TO public;