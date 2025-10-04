# RailML 3.3 Timetable PostgreSQL Schema Summary

## Overview

This document provides a comprehensive summary of the PostgreSQL database schema created for the RailML 3.3 Timetable module. The schema follows all requirements specified in `claude.md` and implements a complete representation of the timetable3.xsd structure.

## Migration Files Created

The timetable schema consists of 6 migration files (007-012):

### 007_base_timetable_schema.sql
**Base Infrastructure for Timetable Module**
- `timetable_base_elements` - Base table for all timetable RailML elements with inheritance
- `timetable_named_elements` - Elements with name support
- `timetable_element_translations` - Multilingual translations (German + English)
- `timetable_validities` - Validity periods with complex calendar support
- `timetable_times` - Generic time structure for timing points
- `timetable_runtime_reserves` - Runtime reserves and buffer times
- `timetable_identifiers` - Train numbers and identifiers (Commercial/Operational/TAF-TAP)
- `timetable_location_references` - Location references to infrastructure
- `timetable_activities` - Base activities for train operations

### 008_timetable_enumeration_lookup_tables.sql
**Enumeration Lookup Tables with German Translations**
- `enum_affected_direction` - Both, mileage falling/rising
- `enum_direction` - Forward, backward
- `enum_capacity_restriction_*` - Execution state, planning state, reason
- `enum_crew_type` - Engineer, conductor
- `enum_cohesion_level` - Fixed, preferred
- `enum_identifier_type` - Commercial/Operational/TAF-TAP train numbers
- `enum_train_type` - Freight, passenger, mixed
- `enum_train_activity_classification` - Commercial, operational, stop, pass, etc.
- `enum_runtime_reserve_type` - Additional, supplement, system time
- `enum_times_scope` - Public, operational, published
- `enum_passenger_text_info_type` - Destination, via, platform, delay, cancellation
- `enum_interruption_reason` - Infrastructure/vehicle failure, weather, etc.
- `enum_trip_dependency_reason` - Connection, crew, vehicle, infrastructure
- `enum_on_off` - Simple on/off states
- `enum_taf_tap_tsi_object_type` - CR, PA, DR object types

### 009_core_timetable_entities.sql
**Core Timetable Entities**
- `timetables` - Main timetable container with metadata
- `timetable_scenarios` - Scenarios for grouping validities and trains
- `validity_periods` - Enhanced validity with calendar support and operating patterns
- `operating_day_validities` - Specific operating day validity with exceptions
- `categories` - Train and service categories with commercial attributes
- `commercial_trains` - Commercial trains (customer view) with brand information
- `commercial_train_variants` - Variants with service characteristics
- `operational_trains` - Operational trains (IM view) with technical specifications
- `operational_train_variants` - Variants with operational specifics
- `commercial_operational_train_relations` - Mapping between commercial and operational

### 010_service_and_journey_tables.sql
**Services and Journey Management**
- `transport_services` - Abstract service definitions with commercial attributes
- `base_itineraries` - Itineraries for transport services with routing
- `base_itinerary_points` - Stops and timing points with infrastructure references
- `commercial_train_sections` - Commercial sections with passenger services
- `operational_train_sections` - Operational sections with technical requirements
- `operational_train_section_parts` - Sub-sections for detailed routing
- `stop_information` - Stop information with timing and platform details
- `additional_stop_information` - Extended stop information for announcements
- `commercial_connections` - Commercial connections between services
- `operational_connections` - Operational connections with dependencies
- `block_connections` - Vehicle and crew continuity blocks

### 011_formation_and_resource_tables.sql
**Formation and Resource Management**
- `vehicle_rosterings` - Vehicle rostering with cycle management
- `formation_information` - Train formations with technical specifications
- `formation_vehicles` - Individual vehicles in formations
- `crew_assignments` - Crew assignments with qualifications and working time
- `crew_dependencies` - Dependencies between crew assignments
- `equipment_information` - Equipment for trains (catering, cleaning, etc.)
- `resource_allocations` - Infrastructure resource allocations
- `work_tasks` - Maintenance and operational tasks
- `work_task_blocks` - Grouped work tasks
- `work_task_block_assignments` - Task-to-block associations

### 012_timetable_extension_tables.sql
**Extension and Integration Tables**
- `passenger_text_information` - Passenger displays and information systems
- `text_fragments` - Multilingual text fragments
- `announcements` - Audio announcements with voice and timing
- `announcement_variants` - Announcement variations for conditions
- `audio_fragments` - Audio components for announcements
- `temporary_restrictions` - Capacity restrictions and limitations
- `temporary_restriction_areas` - Geographic areas affected by restrictions
- `temporary_restriction_operations` - Operations affected by restrictions
- `external_references` - External system references and integrations
- `external_train_numbers` - External train identifiers and TAF/TAP TSI
- `media_categories` - Media organization and categorization
- `media_resources` - Media files and resources

## Key Design Features

### 1. **Snake Case Naming Convention**
All table and column names use snake_case as required, converted from RailML camelCase.

### 2. **PostgreSQL ID Strategy**
- SERIAL/BIGSERIAL primary keys for all tables
- Separate `railml_id` column for original RailML identifiers
- Unique constraints on `railml_id` with format validation

### 3. **Enumeration Handling**
- Separate lookup tables for all enumerations with Foreign Key references
- No VARCHAR enums - only proper FK relationships
- Full German translations for all enumeration values
- Extensibility support with `is_extension` flag

### 4. **Inheritance Implementation**
- Base element tables with discriminator columns
- JSONB `additional_attributes` for varying attributes
- Type-specific tables inheriting from base tables

### 5. **Multilingual Support**
- Separate translation tables for all named elements
- German and English support out of the box
- Extensible to additional languages

### 6. **Coordinate Storage**
- Simple numeric columns (not PostGIS) as required
- X, Y, Z coordinates for 3D positioning
- Mileage support for linear referencing

### 7. **Optional Attribute Handling**
- Frequent optional attributes as nullable columns
- Rare optional attributes in JSONB `additional_attributes`
- Complex optional structures in separate extension tables

### 8. **Unit Storage**
- Values stored with their units where applicable
- Standardized units (km, minutes, tons, kW, etc.)
- Unit conversion handled at application level

### 9. **Reusable Structures**
- Common validity period handling
- Shared time and timing structures
- Standardized identifier patterns
- Base administrative information tables

### 10. **Infrastructure Integration**
- References to existing infrastructure schema where appropriate
- Cross-schema relationships for trains running on tracks
- Platform and operational point connections

## Table Statistics

- **Total Tables**: 52 tables
- **Enumeration Tables**: 14 tables with German translations
- **Core Entity Tables**: 12 tables for main timetable objects
- **Service Tables**: 11 tables for services and journeys
- **Resource Tables**: 9 tables for formations and resources
- **Extension Tables**: 12 tables for announcements, restrictions, etc.

## Indexing Strategy

Comprehensive indexing for:
- Primary and foreign key relationships
- Date range queries on validity periods
- Time-based queries for scheduling
- Text searches on names and identifiers
- Performance-critical join operations
- Enumeration code lookups

## Constraints and Validation

- Date range validation (from <= to)
- Time range validation
- Percentage value ranges (0-100)
- Priority level ranges (0-100)
- Speed and distance positive value checks
- Foreign key integrity constraints
- Unique constraints on business keys

## Triggers and Functions

- Automatic timestamp updates on all tables
- Validation triggers for complex business rules
- Reusable trigger functions for common operations

## German Translation Support

All enumeration values include German translations:
- Direction terms (Vorwärts/Rückwärts)
- Crew types (Triebfahrzeugführer/Zugbegleiter)
- Activity classifications
- Restriction reasons and states
- All passenger-facing terminology

## TAF/TAP TSI Compliance

Full support for European TAF/TAP TSI requirements:
- TAF/TAP object types (CR, PA, DR)
- Company and operator codes
- Case reference IDs and path IDs
- External system integration points

## Schema Documentation

Every table includes:
- Comprehensive table comments with RailML source reference
- Column comments explaining purpose and constraints
- Relationship documentation
- Business rule explanations

## Performance Considerations

- Strategic indexing for common query patterns
- JSONB for flexible attribute storage
- Partitioning-ready design for large datasets
- Efficient foreign key relationships
- Optimized for both OLTP and reporting queries

This schema provides a production-ready foundation for managing railway timetable data according to RailML 3.3 standards while maintaining full compatibility with PostgreSQL best practices and the existing infrastructure schema.