-- Service and Journey Tables for RailML 3.3 Timetable Module
-- This migration creates tables for:
-- - Transport services and itineraries
-- - Train sections and section parts
-- - Timing points and stop information
-- - Service connections and dependencies

SET search_path TO railml_timetable, railml_infrastructure, public;

-- ============================================================================
-- TRANSPORT SERVICES AND ITINERARIES
-- ============================================================================

-- Transport services (abstract service definitions)
CREATE TABLE transport_services (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    named_element_id BIGINT NOT NULL REFERENCES timetable_named_elements(id) ON DELETE CASCADE,
    timetable_id BIGINT NOT NULL REFERENCES timetables(id) ON DELETE CASCADE,

    -- Service classification
    service_type VARCHAR(100) NOT NULL, -- passenger, freight, mixed, technical
    service_mode VARCHAR(100), -- regular, charter, relief, positioning

    -- Commercial attributes
    commercial_designation VARCHAR(255),
    marketing_name VARCHAR(255),
    service_brand VARCHAR(100),

    -- Operational attributes
    operator_name VARCHAR(255),
    operator_code VARCHAR(50),

    -- Service characteristics
    is_bookable BOOLEAN DEFAULT TRUE,
    is_reservation_mandatory BOOLEAN DEFAULT FALSE,
    reservation_period_hours INTEGER,

    -- Route definition
    origin_designation VARCHAR(255),
    destination_designation VARCHAR(255),
    route_description TEXT,

    -- Additional service attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(named_element_id)
);

COMMENT ON TABLE transport_services IS 'Transport services (abstract service definitions) (source: timetable3.xsd TransportService)';

-- Base itineraries for transport services
CREATE TABLE base_itineraries (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    transport_service_id BIGINT NOT NULL REFERENCES transport_services(id) ON DELETE CASCADE,

    -- Itinerary attributes
    itinerary_type VARCHAR(100) NOT NULL, -- main, alternative, bypass, diversion
    sequence_number INTEGER NOT NULL,

    -- Direction and operation
    direction_id INTEGER REFERENCES enum_direction(id),
    is_bidirectional BOOLEAN DEFAULT FALSE,

    -- Distance and timing
    total_distance_km NUMERIC(10,3),
    minimum_runtime_minutes INTEGER,
    standard_runtime_minutes INTEGER,

    -- Additional itinerary attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(transport_service_id, sequence_number),
    CONSTRAINT chk_itinerary_distance CHECK (total_distance_km IS NULL OR total_distance_km >= 0),
    CONSTRAINT chk_itinerary_runtime CHECK (minimum_runtime_minutes IS NULL OR minimum_runtime_minutes > 0)
);

COMMENT ON TABLE base_itineraries IS 'Base itineraries for transport services (source: timetable3.xsd BaseItinerary)';

-- Itinerary points (stops and timing points)
CREATE TABLE base_itinerary_points (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    base_itinerary_id BIGINT NOT NULL REFERENCES base_itineraries(id) ON DELETE CASCADE,

    -- Point sequence
    sequence_number INTEGER NOT NULL,

    -- Location reference
    location_reference_id BIGINT REFERENCES timetable_location_references(id),

    -- Infrastructure references (connecting to infrastructure schema)
    operational_point_id BIGINT, -- References infrastructure operational_points
    platform_edge_id BIGINT, -- References infrastructure platform_edges
    track_id BIGINT, -- References infrastructure tracks

    -- Position information
    mileage NUMERIC(12,3),
    distance_from_start_km NUMERIC(10,3),

    -- Timing attributes
    minimum_stop_time_seconds INTEGER DEFAULT 0,
    standard_stop_time_seconds INTEGER,
    maximum_stop_time_seconds INTEGER,

    -- Stop characteristics
    is_commercial_stop BOOLEAN DEFAULT FALSE,
    is_operational_stop BOOLEAN DEFAULT TRUE,
    is_timing_point BOOLEAN DEFAULT TRUE,
    is_request_stop BOOLEAN DEFAULT FALSE,

    -- Platform and track information
    platform_designation VARCHAR(50),
    track_designation VARCHAR(50),

    -- Additional point attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(base_itinerary_id, sequence_number),
    CONSTRAINT chk_point_distance CHECK (distance_from_start_km IS NULL OR distance_from_start_km >= 0),
    CONSTRAINT chk_point_stop_times CHECK (minimum_stop_time_seconds <= COALESCE(standard_stop_time_seconds, minimum_stop_time_seconds)),
    CONSTRAINT chk_point_max_stop_time CHECK (maximum_stop_time_seconds IS NULL OR maximum_stop_time_seconds >= minimum_stop_time_seconds)
);

COMMENT ON TABLE base_itinerary_points IS 'Itinerary points (stops and timing points) (source: timetable3.xsd BaseItineraryPoint)';

-- ============================================================================
-- TRAIN SECTIONS
-- ============================================================================

-- Commercial train sections
CREATE TABLE commercial_train_sections (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    commercial_train_variant_id BIGINT NOT NULL REFERENCES commercial_train_variants(id) ON DELETE CASCADE,

    -- Section identification
    section_sequence INTEGER NOT NULL,
    section_designation VARCHAR(255),

    -- Range definition
    from_itinerary_point_id BIGINT REFERENCES base_itinerary_points(id),
    to_itinerary_point_id BIGINT REFERENCES base_itinerary_points(id),

    -- Commercial attributes
    fare_section_id VARCHAR(100),
    booking_class VARCHAR(50),
    service_class VARCHAR(50), -- first, second, business, economy

    -- Passenger services
    has_reservation BOOLEAN DEFAULT FALSE,
    has_catering BOOLEAN DEFAULT FALSE,
    has_wifi BOOLEAN DEFAULT FALSE,
    has_power_outlets BOOLEAN DEFAULT FALSE,
    has_entertainment BOOLEAN DEFAULT FALSE,

    -- Accessibility
    is_wheelchair_accessible BOOLEAN DEFAULT FALSE,
    has_bicycle_spaces BOOLEAN DEFAULT FALSE,
    has_pet_transport BOOLEAN DEFAULT FALSE,

    -- Commercial policies
    allows_children BOOLEAN DEFAULT TRUE,
    requires_ticket BOOLEAN DEFAULT TRUE,
    allows_standing BOOLEAN DEFAULT TRUE,

    -- Additional section attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(commercial_train_variant_id, section_sequence)
);

COMMENT ON TABLE commercial_train_sections IS 'Commercial train sections (source: timetable3.xsd CommercialTrainSection)';

-- Operational train sections
CREATE TABLE operational_train_sections (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    operational_train_variant_id BIGINT NOT NULL REFERENCES operational_train_variants(id) ON DELETE CASCADE,

    -- Section identification
    section_sequence INTEGER NOT NULL,
    section_designation VARCHAR(255),

    -- Range definition
    from_itinerary_point_id BIGINT REFERENCES base_itinerary_points(id),
    to_itinerary_point_id BIGINT REFERENCES base_itinerary_points(id),

    -- Operational attributes
    section_type VARCHAR(100), -- main, shunting, positioning, empty
    traction_mode VARCHAR(50), -- electric, diesel, steam, hybrid

    -- Technical specifications
    max_speed_kmh INTEGER,
    section_distance_km NUMERIC(10,3),
    runtime_minutes INTEGER,

    -- Infrastructure requirements
    requires_signaling_system VARCHAR(100),
    requires_radio_system VARCHAR(100),
    minimum_block_length_m INTEGER,

    -- Operational constraints
    needs_pilot BOOLEAN DEFAULT FALSE,
    needs_banker BOOLEAN DEFAULT FALSE,
    allows_multiple_traction BOOLEAN DEFAULT TRUE,

    -- Cancellation and modification info
    is_cancelled BOOLEAN DEFAULT FALSE,
    cancellation_reason VARCHAR(500),
    cancellation_from_date DATE,
    cancellation_to_date DATE,

    -- Additional section attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(operational_train_variant_id, section_sequence),
    CONSTRAINT chk_operational_section_speed CHECK (max_speed_kmh IS NULL OR max_speed_kmh > 0),
    CONSTRAINT chk_operational_section_distance CHECK (section_distance_km IS NULL OR section_distance_km > 0)
);

COMMENT ON TABLE operational_train_sections IS 'Operational train sections (source: timetable3.xsd OperationalTrainSection)';

-- Operational train section parts (sub-sections)
CREATE TABLE operational_train_section_parts (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    operational_train_section_id BIGINT NOT NULL REFERENCES operational_train_sections(id) ON DELETE CASCADE,

    -- Part identification
    part_sequence INTEGER NOT NULL,
    part_designation VARCHAR(255),

    -- Range definition
    from_point_id BIGINT REFERENCES base_itinerary_points(id),
    to_point_id BIGINT REFERENCES base_itinerary_points(id),

    -- Technical attributes
    part_distance_km NUMERIC(10,3),
    part_runtime_minutes INTEGER,
    max_speed_kmh INTEGER,

    -- Routing information
    route_id BIGINT, -- References infrastructure routes
    track_sequence JSONB, -- Array of track references

    -- Operational characteristics
    operation_type VARCHAR(100), -- normal, shunting, coupling, uncoupling
    requires_staff_exchange BOOLEAN DEFAULT FALSE,
    requires_inspection BOOLEAN DEFAULT FALSE,

    -- Additional part attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(operational_train_section_id, part_sequence)
);

COMMENT ON TABLE operational_train_section_parts IS 'Operational train section parts (sub-sections) (source: timetable3.xsd OperationalTrainSectionPart)';

-- ============================================================================
-- TIMING POINTS AND STOP INFORMATION
-- ============================================================================

-- Stop information for itinerary points
CREATE TABLE stop_information (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    itinerary_point_id BIGINT NOT NULL REFERENCES base_itinerary_points(id) ON DELETE CASCADE,

    -- Timing information
    arrival_time_id BIGINT REFERENCES timetable_times(id),
    departure_time_id BIGINT REFERENCES timetable_times(id),

    -- Stop characteristics
    stop_type VARCHAR(100) NOT NULL, -- commercial, operational, technical, pass
    stop_purpose VARCHAR(100), -- passenger_exchange, crew_change, technical_stop, fuel, water

    -- Platform and track
    platform_designation VARCHAR(50),
    track_designation VARCHAR(50),
    sector_designation VARCHAR(50),

    -- Commercial stop attributes
    allows_boarding BOOLEAN DEFAULT TRUE,
    allows_alighting BOOLEAN DEFAULT TRUE,
    is_request_stop BOOLEAN DEFAULT FALSE,
    requires_reservation BOOLEAN DEFAULT FALSE,

    -- Timing attributes
    minimum_stop_time_seconds INTEGER DEFAULT 0,
    scheduled_stop_time_seconds INTEGER,

    -- Operational attributes
    requires_door_control BOOLEAN DEFAULT FALSE,
    requires_platform_check BOOLEAN DEFAULT FALSE,
    allows_through_passengers BOOLEAN DEFAULT TRUE,

    -- Additional stop attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    UNIQUE(itinerary_point_id)
);

COMMENT ON TABLE stop_information IS 'Stop information for itinerary points (source: timetable3.xsd StopInfo)';

-- Additional stop information (extensions)
CREATE TABLE additional_stop_information (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,
    stop_information_id BIGINT NOT NULL REFERENCES stop_information(id) ON DELETE CASCADE,

    -- Information type
    info_type VARCHAR(100) NOT NULL, -- announcement, display, reservation, accessibility

    -- Content and timing
    content_text TEXT,
    content_language VARCHAR(5) DEFAULT 'en',
    display_from_minutes INTEGER, -- Minutes before arrival to show
    display_to_minutes INTEGER, -- Minutes after departure to show

    -- Media and channels
    output_channel VARCHAR(100), -- visual, audio, both, app, web
    priority_level INTEGER DEFAULT 50,

    -- Validity
    valid_from_date DATE,
    valid_to_date DATE,

    -- Additional info attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id)
);

COMMENT ON TABLE additional_stop_information IS 'Additional stop information (extensions) (source: timetable3.xsd AdditionalStopInfo)';

-- ============================================================================
-- SERVICE CONNECTIONS AND DEPENDENCIES
-- ============================================================================

-- Commercial connections between services
CREATE TABLE commercial_connections (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,

    -- Connection participants
    feeder_train_section_id BIGINT NOT NULL REFERENCES commercial_train_sections(id),
    connector_train_section_id BIGINT NOT NULL REFERENCES commercial_train_sections(id),

    -- Connection location
    connection_point_id BIGINT REFERENCES base_itinerary_points(id),

    -- Connection attributes
    connection_type VARCHAR(100) DEFAULT 'transfer', -- transfer, through, correspondence
    is_guaranteed BOOLEAN DEFAULT FALSE,

    -- Timing
    minimum_transfer_time_minutes INTEGER DEFAULT 5,
    maximum_transfer_time_minutes INTEGER,
    standard_transfer_time_minutes INTEGER,

    -- Commercial attributes
    allows_baggage_transfer BOOLEAN DEFAULT FALSE,
    requires_new_ticket BOOLEAN DEFAULT TRUE,
    transfer_fare_policy VARCHAR(100), -- none, reduced, full

    -- Additional connection attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    CONSTRAINT chk_commercial_connection_times CHECK (minimum_transfer_time_minutes <= COALESCE(standard_transfer_time_minutes, minimum_transfer_time_minutes))
);

COMMENT ON TABLE commercial_connections IS 'Commercial connections between services (source: timetable3.xsd CommercialConnection)';

-- Operational connections between trains
CREATE TABLE operational_connections (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,

    -- Connection participants
    feeder_train_section_id BIGINT NOT NULL REFERENCES operational_train_sections(id),
    connector_train_section_id BIGINT NOT NULL REFERENCES operational_train_sections(id),

    -- Connection location
    connection_point_id BIGINT REFERENCES base_itinerary_points(id),

    -- Connection type and purpose
    connection_type VARCHAR(100) NOT NULL, -- block, crew, vehicle, operational
    connection_purpose VARCHAR(100), -- continuation, crew_change, vehicle_change, coupling

    -- Dependencies
    dependency_type VARCHAR(100), -- strict, preferred, optional
    cohesion_level_id INTEGER REFERENCES enum_cohesion_level(id),

    -- Timing constraints
    minimum_connection_time_minutes INTEGER DEFAULT 0,
    maximum_waiting_time_minutes INTEGER,
    day_offset INTEGER DEFAULT 0,

    -- Operational attributes
    requires_same_platform BOOLEAN DEFAULT FALSE,
    requires_same_track BOOLEAN DEFAULT FALSE,
    allows_partial_transfer BOOLEAN DEFAULT TRUE,

    -- Additional connection attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    CONSTRAINT chk_operational_day_offset CHECK (day_offset >= -7 AND day_offset <= 7)
);

COMMENT ON TABLE operational_connections IS 'Operational connections between trains (source: timetable3.xsd OperationalConnection)';

-- Block connections for vehicle and crew continuity
CREATE TABLE block_connections (
    id BIGSERIAL PRIMARY KEY,
    base_element_id BIGINT NOT NULL REFERENCES timetable_base_elements(id) ON DELETE CASCADE,

    -- Block identification
    block_name VARCHAR(255),
    block_type VARCHAR(100) NOT NULL, -- vehicle, crew, mixed

    -- Connection timing
    day_offset INTEGER DEFAULT 0,

    -- Cohesion attributes
    cohesion_level_id INTEGER REFERENCES enum_cohesion_level(id),
    priority_level INTEGER DEFAULT 50,

    -- Block characteristics
    is_fixed_composition BOOLEAN DEFAULT FALSE,
    allows_partial_blocks BOOLEAN DEFAULT TRUE,
    requires_preparation_time BOOLEAN DEFAULT FALSE,

    -- Additional block attributes
    additional_attributes JSONB,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    UNIQUE(base_element_id),
    CONSTRAINT chk_block_day_offset CHECK (day_offset >= -7 AND day_offset <= 7),
    CONSTRAINT chk_block_priority CHECK (priority_level >= 0 AND priority_level <= 100)
);

COMMENT ON TABLE block_connections IS 'Block connections for vehicle and crew continuity (source: timetable3.xsd BlockConnection)';

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Transport service indexes
CREATE INDEX idx_transport_services_timetable ON transport_services(timetable_id);
CREATE INDEX idx_transport_services_type ON transport_services(service_type, service_mode);
CREATE INDEX idx_transport_services_operator ON transport_services(operator_code);

-- Itinerary indexes
CREATE INDEX idx_base_itineraries_service ON base_itineraries(transport_service_id);
CREATE INDEX idx_base_itineraries_sequence ON base_itineraries(sequence_number);
CREATE INDEX idx_base_itinerary_points_itinerary ON base_itinerary_points(base_itinerary_id);
CREATE INDEX idx_base_itinerary_points_sequence ON base_itinerary_points(sequence_number);
CREATE INDEX idx_base_itinerary_points_location ON base_itinerary_points(location_reference_id);

-- Train section indexes
CREATE INDEX idx_commercial_sections_variant ON commercial_train_sections(commercial_train_variant_id);
CREATE INDEX idx_commercial_sections_sequence ON commercial_train_sections(section_sequence);
CREATE INDEX idx_operational_sections_variant ON operational_train_sections(operational_train_variant_id);
CREATE INDEX idx_operational_sections_sequence ON operational_train_sections(section_sequence);
CREATE INDEX idx_operational_section_parts_section ON operational_train_section_parts(operational_train_section_id);

-- Stop information indexes
CREATE INDEX idx_stop_info_point ON stop_information(itinerary_point_id);
CREATE INDEX idx_stop_info_type ON stop_information(stop_type);
CREATE INDEX idx_stop_info_times ON stop_information(arrival_time_id, departure_time_id);
CREATE INDEX idx_additional_stop_info_stop ON additional_stop_information(stop_information_id);

-- Connection indexes
CREATE INDEX idx_commercial_connections_feeder ON commercial_connections(feeder_train_section_id);
CREATE INDEX idx_commercial_connections_connector ON commercial_connections(connector_train_section_id);
CREATE INDEX idx_commercial_connections_point ON commercial_connections(connection_point_id);
CREATE INDEX idx_operational_connections_feeder ON operational_connections(feeder_train_section_id);
CREATE INDEX idx_operational_connections_connector ON operational_connections(connector_train_section_id);
CREATE INDEX idx_block_connections_type ON block_connections(block_type);

-- ============================================================================
-- TRIGGERS FOR AUTOMATIC TIMESTAMP UPDATES
-- ============================================================================

CREATE TRIGGER tr_transport_services_updated
    BEFORE UPDATE ON transport_services
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_base_itineraries_updated
    BEFORE UPDATE ON base_itineraries
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_base_itinerary_points_updated
    BEFORE UPDATE ON base_itinerary_points
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_commercial_train_sections_updated
    BEFORE UPDATE ON commercial_train_sections
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_operational_train_sections_updated
    BEFORE UPDATE ON operational_train_sections
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_operational_train_section_parts_updated
    BEFORE UPDATE ON operational_train_section_parts
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_stop_information_updated
    BEFORE UPDATE ON stop_information
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_additional_stop_information_updated
    BEFORE UPDATE ON additional_stop_information
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_commercial_connections_updated
    BEFORE UPDATE ON commercial_connections
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_operational_connections_updated
    BEFORE UPDATE ON operational_connections
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

CREATE TRIGGER tr_block_connections_updated
    BEFORE UPDATE ON block_connections
    FOR EACH ROW EXECUTE FUNCTION update_timetable_updated_at();

-- Reset search path
SET search_path TO public;