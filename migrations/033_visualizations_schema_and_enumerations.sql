-- RailML 3.3 Visualizations Module Schema
-- This migration creates the complete schema for visualization elements and projections
-- Source: visualizations3.xsd

-- Create the visualizations schema
CREATE SCHEMA IF NOT EXISTS railml_visualizations;
SET search_path TO railml_visualizations, public;

-- ============================================================================
-- ENUMERATION TABLES
-- ============================================================================

-- Element projection symbol orientation enumeration
CREATE TABLE enum_element_projection_symbol_orientation (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Technical properties
    rotation_degrees INTEGER,
    is_default BOOLEAN DEFAULT FALSE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_element_projection_symbol_orientation IS 'Symbol orientation values for element projections (source: visualizations3.xsd)';

INSERT INTO enum_element_projection_symbol_orientation (code, name_en, name_de, description_en, description_de, rotation_degrees, is_default, sort_order) VALUES
('up', 'Up', 'Oben', 'Standard orientation of icon or symbol', 'Standard-Ausrichtung von Symbol oder Icon', 0, TRUE, 1),
('down', 'Down', 'Unten', 'The icon or symbol is turned 180 degrees', 'Das Symbol oder Icon ist um 180 Grad gedreht', 180, FALSE, 2),
('left', 'Left', 'Links', 'Icon or symbol turned 90 degrees left', 'Symbol oder Icon um 90 Grad nach links gedreht', 270, FALSE, 3),
('right', 'Right', 'Rechts', 'Icon or symbol turned 90 degrees right', 'Symbol oder Icon um 90 Grad nach rechts gedreht', 90, FALSE, 4);

-- Projection types enumeration for discriminator
CREATE TABLE enum_projection_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Technical properties
    min_coordinates INTEGER,
    max_coordinates INTEGER,
    supports_symbols BOOLEAN DEFAULT FALSE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_projection_type IS 'Types of element projections available in the visualization system (source: visualizations3.xsd)';

INSERT INTO enum_projection_type (code, name_en, name_de, description_en, description_de, min_coordinates, max_coordinates, supports_symbols, sort_order) VALUES
('spot', 'Spot Projection', 'Punktprojektion', 'Element projection as spot location (1 coordinate)', 'Element-Projektion als Punktposition (1 Koordinate)', 1, 1, TRUE, 1),
('linear', 'Linear Projection', 'Lineare Projektion', 'Element projection as linear location (min 2 coordinates)', 'Element-Projektion als lineare Position (min 2 Koordinaten)', 2, NULL, TRUE, 2),
('area', 'Area Projection', 'Flächenprojektion', 'Element projection as area location (min 3 coordinates)', 'Element-Projektion als Flächenposition (min 3 Koordinaten)', 3, NULL, FALSE, 3),
('elliptical', 'Elliptical Projection', 'Elliptische Projektion', 'Element projection in form of an ellipse or circle', 'Element-Projektion in Form einer Ellipse oder eines Kreises', 1, 1, FALSE, 4);

-- ============================================================================
-- REUSABLE TABLES FOR COMMON STRUCTURES
-- ============================================================================

-- Reusable table for administrative information
CREATE TABLE administrative_info (
    id BIGSERIAL PRIMARY KEY,
    created_by VARCHAR(100),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    modified_by VARCHAR(100),
    modified_at TIMESTAMP WITH TIME ZONE,
    version VARCHAR(50),
    additional_attributes JSONB,

    CONSTRAINT administrative_info_created_at_check CHECK (created_at IS NOT NULL)
);

COMMENT ON TABLE administrative_info IS 'Reusable administrative information for visualization elements (source: visualizations3.xsd)';

-- Reusable table for validity periods
CREATE TABLE validity_period (
    id BIGSERIAL PRIMARY KEY,
    valid_from DATE,
    valid_to DATE,
    description_en TEXT,
    description_de TEXT,
    additional_attributes JSONB,

    CONSTRAINT validity_period_dates_check CHECK (valid_to IS NULL OR valid_from <= valid_to)
);

COMMENT ON TABLE validity_period IS 'Reusable validity periods for visualization elements (source: visualizations3.xsd)';

-- ============================================================================
-- MULTILINGUAL SUPPORT TABLES
-- ============================================================================

-- Names table for multilingual names
CREATE TABLE names (
    id BIGSERIAL PRIMARY KEY,
    parent_table VARCHAR(100) NOT NULL,
    parent_id BIGINT NOT NULL,
    language_code CHAR(2) NOT NULL DEFAULT 'en',
    name VARCHAR(255) NOT NULL,
    description TEXT,

    -- Administrative
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    CONSTRAINT names_language_check CHECK (language_code IN ('en', 'de', 'fr', 'es', 'it', 'nl')),
    CONSTRAINT names_unique_per_parent UNIQUE (parent_table, parent_id, language_code)
);

COMMENT ON TABLE names IS 'Multilingual names for visualization elements (source: visualizations3.xsd)';

-- Index for efficient name lookups
CREATE INDEX idx_names_parent ON names(parent_table, parent_id);
CREATE INDEX idx_names_language ON names(language_code);

-- Designators table for external identifiers
CREATE TABLE designators (
    id BIGSERIAL PRIMARY KEY,
    parent_table VARCHAR(100) NOT NULL,
    parent_id BIGINT NOT NULL,
    register VARCHAR(255) NOT NULL,
    entry VARCHAR(255) NOT NULL,
    description TEXT,

    -- Administrative
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    CONSTRAINT designators_unique_per_parent UNIQUE (parent_table, parent_id, register, entry)
);

COMMENT ON TABLE designators IS 'External identifiers (designators) for visualization elements (source: visualizations3.xsd)';

-- Index for efficient designator lookups
CREATE INDEX idx_designators_parent ON designators(parent_table, parent_id);
CREATE INDEX idx_designators_register ON designators(register);

-- ============================================================================
-- COORDINATE STORAGE
-- ============================================================================

-- Table for projection coordinates
CREATE TABLE projection_coordinates (
    id BIGSERIAL PRIMARY KEY,
    parent_table VARCHAR(100) NOT NULL,
    parent_id BIGINT NOT NULL,
    sequence_order INTEGER NOT NULL,

    -- Coordinate values (simple numeric columns, not PostGIS)
    x DECIMAL(15,6) NOT NULL,
    y DECIMAL(15,6),
    z DECIMAL(15,6),

    -- Additional coordinate attributes
    additional_attributes JSONB,

    -- Administrative
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    CONSTRAINT coordinates_sequence_positive CHECK (sequence_order > 0),
    CONSTRAINT coordinates_unique_sequence UNIQUE (parent_table, parent_id, sequence_order)
);

COMMENT ON TABLE projection_coordinates IS 'Coordinate storage for all projection types (source: visualizations3.xsd)';

-- Indexes for efficient coordinate operations
CREATE INDEX idx_coordinates_parent ON projection_coordinates(parent_table, parent_id);
CREATE INDEX idx_coordinates_sequence ON projection_coordinates(parent_table, parent_id, sequence_order);
CREATE INDEX idx_coordinates_spatial ON projection_coordinates(x, y) WHERE y IS NOT NULL;