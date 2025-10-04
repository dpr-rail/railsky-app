# RailML 3.3 Infrastructure PostgreSQL Schema

This directory contains comprehensive PostgreSQL migration files that implement a complete database schema for RailML 3.3 infrastructure data. The schema has been designed to handle the complex inheritance structures, multilingual support, and extensibility requirements of the RailML standard.

## Overview

The schema converts all RailML infrastructure elements to PostgreSQL tables following these design principles:

- **Snake_case naming**: All table and column names use snake_case (converted from camelCase)
- **Inheritance patterns**: Base tables with discriminator columns and JSONB for varying attributes
- **Multilingual support**: Separate translation tables for names, descriptions, and designators
- **Simple coordinates**: Numeric columns instead of PostGIS for coordinate storage
- **Flexible attributes**: JSONB storage for rare optional attributes
- **Extensibility**: Custom attribute and extension mechanisms
- **Performance optimized**: Comprehensive indexing strategy

## Migration Files

### 001_base_infrastructure_schema.sql
**Foundation tables and inheritance structure**

- `base_elements`: Root table for all RailML elements with ID
- `named_elements`: Extension for elements supporting names
- `element_names`: Multilingual name translations
- `element_designators`: External identifier system
- `element_type_designators`: Type classification system
- `validity_periods`: Reusable temporal validity structures
- `element_states`: State management with temporal validity
- `rtm_located_net_entities`: RailTopoModel base entities
- `infrastructure_entities`: Infrastructure-specific entities
- `functional_infrastructure_entities`: Functional infrastructure base
- Location and positioning support tables
- Administrative and audit structures

### 002_enumeration_lookup_tables.sql
**Comprehensive enumeration lookup tables**

Contains lookup tables for all enumeration types found in the RailML schemas:

- **Common enumerations**: States, train types, directions
- **Electrification types**: Interface types, power systems
- **ETCS enumerations**: Levels, transition types
- **Signal types**: Mount types, functions
- **Border and boundary types**
- **Detection and monitoring types**
- **Technical system classifications**

Each enumeration table includes:
- Unique code values
- English names and descriptions
- Extension support for custom values
- Sort ordering
- Multilingual translation support via `enum_translations`

### 003_topology_and_network_tables.sql
**Railway topology and network structure**

- **Networks**: Top-level network containers with hierarchy
- **Net Elements**: Backbone topology elements
- **Net Connectors**: Connection points between elements
- **Net Relations**: Logical relationships
- **Positioning Systems**: Linear referencing systems
- **Travel Paths**: Defined routes through networks
- **Geometry Support**: Points, curves, gradients
- **Borders and Areas**: Boundaries and generic areas

### 004_functional_infrastructure_tables.sql
**Core railway infrastructure elements**

- **Track Infrastructure**: Tracks, nodes, gauges, beds
- **Switches and Crossings**: Turnouts, branches, track crossings
- **Signals and Signaling**: Railway signals, construction details, types
- **Level Crossings**: Road/rail intersections with protection systems
- **Platforms**: Passenger facilities with edges and dimensions
- **Detection Equipment**: Train detection, general detectors
- **Buffer Stops and Barriers**: Track termination and safety devices
- **Operational Infrastructure**: Lines, performance characteristics, service sections

### 005_electrification_and_technical_systems.sql
**Electrification and control systems**

- **Electrification**: Sections, contact wires, pantograph spacing
- **ETCS Systems**: Areas, level transitions, RBC borders
- **Balise Systems**: Groups, individual balises, connections
- **Radio Systems**: Train radio, LEU units
- **Euroloop Systems**: Transmission systems and connections
- **Protection Systems**: ATP/ATC elements
- **Speed and Weight Restrictions**: Operational limits
- **Loading Gauges**: Dimensional restrictions

### 006_physical_facilities_and_extensions.sql
**Physical facilities and extensibility**

- **Additional Enumerations**: Technical system classifications
- **Stopping Places**: Passenger boarding facilities
- **Crossings**: Over and under crossings, tunnels
- **Tunnel Infrastructure**: Gates, resistance factors
- **Interlocking**: Key locks and mechanical systems
- **Restriction Areas**: Safety and operational restrictions
- **Operational Equipment**: General equipment and procedures
- **Performance Factors**: Track resistance characteristics
- **Extension Mechanisms**: Custom attributes and complex extensions
- **Utility Views**: Convenient access patterns

## Schema Architecture

### Inheritance Hierarchy

```
base_elements (root)
├── named_elements (adds name support)
├── rtm_located_net_entities (RailTopoModel)
│   └── infrastructure_entities
│       └── functional_infrastructure_entities
│           ├── tracks
│           ├── switches
│           ├── signals
│           ├── platforms
│           └── ... (all functional elements)
└── networks, lines (direct inheritance)
```

### Multilingual Support

The schema provides comprehensive multilingual support through:

- **element_names**: Names and descriptions in multiple languages
- **element_designators**: External identifiers with descriptions
- **enum_translations**: Enumeration value translations
- Language codes following ISO standards

### Location and Positioning

Two complementary positioning systems:

- **GML Locations**: Coordinate-based positioning (longitude, latitude, elevation)
- **Network Locations**: Topology-based positioning (intrinsic coordinates, linear referencing)

### Extensibility Mechanisms

- **additional_attributes**: JSONB storage for rare optional attributes
- **element_extensions**: Complex extension structures
- **custom_attributes**: Flexible custom attribute system with type safety

## Usage Examples

### Querying Elements with Names

```sql
SELECT * FROM v_elements_with_names
WHERE element_type = 'Track'
AND names @> '[{"language": "en"}]';
```

### Finding Infrastructure in Geographic Area

```sql
SELECT be.railml_id, gl.longitude, gl.latitude
FROM base_elements be
JOIN rtm_located_net_entities rtm ON be.id = rtm.base_element_id
JOIN infrastructure_entities ie ON rtm.id = ie.rtm_entity_id
JOIN gml_locations gl ON ie.id = gl.entity_id
WHERE gl.longitude BETWEEN 8.0 AND 9.0
AND gl.latitude BETWEEN 50.0 AND 51.0;
```

### Speed Restrictions by Train Type

```sql
SELECT ss.max_speed, ss.speed_units, ett.name_en as train_type
FROM speed_sections ss
JOIN enum_train_type ett ON ss.train_type = ett.code
WHERE ss.max_speed < 100;
```

## Performance Considerations

The schema includes comprehensive indexing:

- **Primary lookups**: RailML IDs, element types
- **Spatial queries**: Coordinate-based indexes
- **Temporal queries**: Validity period indexes
- **Reference integrity**: Foreign key indexes
- **JSONB queries**: GIN indexes for flexible data

## Extension Guidelines

When extending the schema:

1. **Use enum tables**: Add new enumeration values through enum tables
2. **Leverage JSONB**: Store complex optional data in additional_attributes
3. **Custom attributes**: Use the custom_attributes table for ad-hoc extensions
4. **Element extensions**: Use element_extensions for complex structured extensions
5. **Maintain inheritance**: Follow the established inheritance patterns

## Data Import Strategy

1. **Base elements first**: Create base_elements entries
2. **Build hierarchy**: Populate inheritance tables in order
3. **Add locations**: Insert positioning information
4. **Link relationships**: Establish references between elements
5. **Populate extensions**: Add custom attributes and extensions

## Maintenance

Regular maintenance tasks:

- **Enum translations**: Update multilingual enum translations
- **Index maintenance**: Monitor and optimize query performance
- **Extension cleanup**: Archive obsolete extensions
- **Validation**: Ensure referential integrity

This schema provides a robust, scalable foundation for managing RailML 3.3 infrastructure data while maintaining flexibility for future extensions and modifications.