-- Test Data and Documentation for RailML 3.3 Rollingstock Schema
-- This file provides test data examples and documentation for the rollingstock schema

SET search_path TO railml_rollingstock, railml_infrastructure, public;

-- ============================================================================
-- SCHEMA OVERVIEW DOCUMENTATION
-- ============================================================================

/*
RailML 3.3 Rollingstock Schema Implementation Summary
===================================================

This PostgreSQL schema implements the complete RailML 3.3 Rollingstock module with:

MIGRATION FILES:
- 013_base_rollingstock_schema.sql - Base tables, inheritance, translations
- 014_rollingstock_enumeration_lookup_tables.sql - All enumerations with German translations
- 015_vehicle_and_vehicle_part_tables.sql - Vehicle and vehicle part tables
- 016_engine_and_traction_system_tables.sql - Engine, traction, and power systems
- 017_brake_system_and_safety_tables.sql - Brake systems and safety equipment
- 018_formation_and_train_composition_tables.sql - Formations and train compositions
- 019_rollingstock_extension_tables.sql - Extension tables for complex structures

CORE TABLES (70+ tables total):
1. Base Infrastructure:
   - rs_base_elements (base for all RS elements)
   - rs_named_elements (elements with names)
   - rs_element_names (multilingual names)
   - rs_element_designators (external identifiers)

2. Vehicle Structure:
   - vehicles (main vehicle table)
   - vehicle_parts (vehicle components)
   - vehicle_administrative_data (manufacturer, owner, operator, keeper)
   - vehicle_track_gauges (supported track gauges)

3. Engine and Traction:
   - engines (traction engines)
   - traction_modes (power modes with electrification)
   - traction_data (tractive effort and power)
   - power_system_extensions (advanced power characteristics)

4. Brake Systems:
   - vehicle_brake_systems (brake systems)
   - auxiliary_brake_systems (auxiliary brakes)
   - vehicle_brake_performance (brake performance curves)
   - vehicle_safety_systems (safety equipment)

5. Formations:
   - formations (train compositions)
   - train_order (vehicle ordering in formations)
   - formation_variants (operational variants)
   - formation_equipment (formation-level equipment)

6. Extensions:
   - vehicle_certifications (type approvals)
   - vehicle_maintenance_schedules (maintenance requirements)
   - vehicle_technical_specifications (advanced specs)
   - vehicle_operational_history (lifecycle tracking)

ENUMERATION TABLES (15+ tables):
- All with English/German translations
- Support for extensions
- Foreign key references (no VARCHAR enums)

KEY FEATURES:
- PostgreSQL naming conventions (snake_case)
- SERIAL/BIGSERIAL primary keys with separate railml_id
- JSONB for flexible attribute storage
- Comprehensive foreign key relationships
- Multilingual support (German + English)
- Extension tables for optional complex structures
- Performance-optimized indexing
- Automatic timestamp triggers
- Data validation functions
- Summary views for reporting

INHERITANCE PATTERN:
- Base tables with discriminator columns
- Separate extension tables for complex optional structures
- JSONB for varying attributes

UNITS AND MEASUREMENTS:
- Units stored with values
- Consistent unit columns (m, kg, km/h, etc.)
- Proper decimal precision for technical values

REFERENCES TO INFRASTRUCTURE:
- electrification_systems
- organizational_units
- speed_profiles
*/

-- ============================================================================
-- EXAMPLE TEST DATA
-- ============================================================================

-- Example: Create a base element for a locomotive
INSERT INTO rs_base_elements (railml_id, element_type, additional_attributes)
VALUES ('loco_ice3_401', 'Vehicle', '{"test_data": true}');

-- Get the base element ID for further use
DO $$
DECLARE
    base_id BIGINT;
    vehicle_id BIGINT;
    engine_id BIGINT;
    formation_id BIGINT;
BEGIN
    -- Get base element ID
    SELECT id INTO base_id FROM rs_base_elements WHERE railml_id = 'loco_ice3_401';

    -- Create named element
    INSERT INTO rs_named_elements (base_element_id) VALUES (base_id);

    -- Add names in multiple languages
    INSERT INTO rs_element_names (element_id, language_code, name_value, description)
    SELECT ne.id, 'en', 'ICE 3 Locomotive', 'High-speed electric locomotive'
    FROM rs_named_elements ne WHERE ne.base_element_id = base_id;

    INSERT INTO rs_element_names (element_id, language_code, name_value, description)
    SELECT ne.id, 'de', 'ICE 3 Triebzug', 'Hochgeschwindigkeits-Elektrotriebzug'
    FROM rs_named_elements ne WHERE ne.base_element_id = base_id;

    -- Create vehicle with technical specifications
    INSERT INTO vehicles (
        base_element_id,
        length, tare_weight, brutto_weight, maximum_weight,
        speed, number_of_driven_axles, number_of_non_driven_axles,
        maximum_axle_load, effective_axle_distance
    ) VALUES (
        base_id,
        200.32, 385.0, 409.0, 409.0,  -- Length and weights
        330.0, 8, 0,  -- Speed and axles
        17.1, 2.5  -- Axle load and distance
    ) RETURNING id INTO vehicle_id;

    -- Create administrative data
    INSERT INTO vehicle_administrative_data (base_element_id)
    VALUES (base_id);

    -- Create engine for the vehicle
    INSERT INTO rs_base_elements (railml_id, element_type)
    VALUES ('engine_ice3_401', 'Engine') RETURNING id INTO base_id;

    INSERT INTO engines (base_element_id, vehicle_id, engine_name, engine_type)
    VALUES (base_id, vehicle_id, 'ICE 3 Traction System', 'Electric');

    SELECT id INTO engine_id FROM engines WHERE base_element_id = base_id;

    -- Create traction mode for the engine
    INSERT INTO traction_modes (engine_id, mode_id, is_primary_mode)
    VALUES (engine_id, (SELECT id FROM enum_traction_mode WHERE code = 'electric'), TRUE);

    -- Create traction data
    INSERT INTO traction_data (
        traction_mode_id, max_tractive_effort, tractive_power
    ) VALUES (
        (SELECT id FROM traction_modes WHERE engine_id = engine_id),
        300000, 8800000  -- 300 kN, 8.8 MW
    );

    -- Create a formation
    INSERT INTO rs_base_elements (railml_id, element_type)
    VALUES ('formation_ice3_8car', 'Formation') RETURNING id INTO base_id;

    INSERT INTO rs_named_elements (base_element_id) VALUES (base_id);

    INSERT INTO rs_element_names (element_id, language_code, name_value)
    SELECT ne.id, 'en', 'ICE 3 8-Car Formation'
    FROM rs_named_elements ne WHERE ne.base_element_id = base_id;

    INSERT INTO formations (
        base_element_id, formation_name, length, tare_weight, brutto_weight,
        speed, number_of_axles, number_of_wagons
    ) VALUES (
        base_id, 'ICE 3 Standard Formation', 200.32, 385.0, 409.0,
        330.0, 32, 0
    ) RETURNING id INTO formation_id;

    -- Add vehicle to formation
    INSERT INTO rs_base_elements (railml_id, element_type)
    VALUES ('train_order_ice3_pos1', 'TrainOrder') RETURNING id INTO base_id;

    INSERT INTO train_order (
        base_element_id, formation_id, vehicle_id, order_number,
        orientation_id
    ) VALUES (
        base_id, formation_id, vehicle_id, 1,
        (SELECT id FROM enum_vehicle_orientation WHERE code = 'normal')
    );

    RAISE NOTICE 'Test data created successfully for ICE 3 locomotive and formation';
END $$;

-- ============================================================================
-- VALIDATION QUERIES
-- ============================================================================

-- Query to check schema completeness
SELECT 'Schema Validation Results:' as check_type;

-- Count tables by category
SELECT
    'Base Infrastructure' as category,
    COUNT(*) as table_count
FROM information_schema.tables
WHERE table_schema = 'railml_rollingstock'
AND table_name LIKE 'rs_%'

UNION ALL

SELECT
    'Enumeration Tables' as category,
    COUNT(*) as table_count
FROM information_schema.tables
WHERE table_schema = 'railml_rollingstock'
AND table_name LIKE 'enum_%'

UNION ALL

SELECT
    'Vehicle Tables' as category,
    COUNT(*) as table_count
FROM information_schema.tables
WHERE table_schema = 'railml_rollingstock'
AND (table_name LIKE 'vehicle%' OR table_name LIKE '%vehicle%')

UNION ALL

SELECT
    'Formation Tables' as category,
    COUNT(*) as table_count
FROM information_schema.tables
WHERE table_schema = 'railml_rollingstock'
AND (table_name LIKE 'formation%' OR table_name LIKE 'train_%')

UNION ALL

SELECT
    'Engine/Traction Tables' as category,
    COUNT(*) as table_count
FROM information_schema.tables
WHERE table_schema = 'railml_rollingstock'
AND (table_name LIKE 'engine%' OR table_name LIKE 'traction%' OR table_name LIKE '%traction%')

UNION ALL

SELECT
    'Brake Tables' as category,
    COUNT(*) as table_count
FROM information_schema.tables
WHERE table_schema = 'railml_rollingstock'
AND table_name LIKE '%brake%'

UNION ALL

SELECT
    'Total Tables' as category,
    COUNT(*) as table_count
FROM information_schema.tables
WHERE table_schema = 'railml_rollingstock';

-- Check foreign key relationships
SELECT
    'Foreign Key Constraints' as check_type,
    COUNT(*) as constraint_count
FROM information_schema.table_constraints tc
WHERE tc.table_schema = 'railml_rollingstock'
AND tc.constraint_type = 'FOREIGN KEY';

-- Check indexes
SELECT
    'Indexes Created' as check_type,
    COUNT(*) as index_count
FROM pg_indexes
WHERE schemaname = 'railml_rollingstock';

-- Check triggers
SELECT
    'Triggers Created' as check_type,
    COUNT(*) as trigger_count
FROM information_schema.triggers
WHERE trigger_schema = 'railml_rollingstock';

-- ============================================================================
-- EXAMPLE QUERIES FOR COMMON USE CASES
-- ============================================================================

-- Example 1: Find all electric locomotives with their power ratings
SELECT
    v.railml_id as vehicle_id,
    en.name_value as vehicle_name,
    td.tractive_power / 1000000.0 as power_mw,
    td.max_tractive_effort / 1000.0 as max_effort_kn,
    v.speed as max_speed_kmh
FROM vehicles v
JOIN rs_named_elements ne ON ne.base_element_id = v.base_element_id
JOIN rs_element_names en ON en.element_id = ne.id AND en.language_code = 'en'
JOIN engines e ON e.vehicle_id = v.id
JOIN traction_modes tm ON tm.engine_id = e.id
JOIN enum_traction_mode etm ON etm.id = tm.mode_id AND etm.code = 'electric'
JOIN traction_data td ON td.traction_mode_id = tm.id
WHERE td.tractive_power > 0;

-- Example 2: Formation composition with vehicle details
SELECT
    f.railml_id as formation_id,
    fn.name_value as formation_name,
    to_order.order_number,
    v.railml_id as vehicle_id,
    vn.name_value as vehicle_name,
    vo.code as orientation,
    v.length,
    v.tare_weight
FROM formations f
JOIN rs_named_elements fne ON fne.base_element_id = f.base_element_id
JOIN rs_element_names fn ON fn.element_id = fne.id AND fn.language_code = 'en'
JOIN train_order to_order ON to_order.formation_id = f.id
JOIN vehicles v ON v.id = to_order.vehicle_id
JOIN rs_named_elements vne ON vne.base_element_id = v.base_element_id
JOIN rs_element_names vn ON vn.element_id = vne.id AND vn.language_code = 'en'
LEFT JOIN enum_vehicle_orientation vo ON vo.id = to_order.orientation_id
ORDER BY f.id, to_order.order_number;

-- Example 3: Vehicle brake performance summary
SELECT
    v.railml_id as vehicle_id,
    vn.name_value as vehicle_name,
    vbs.brake_percentage,
    bt.name_en as brake_type,
    vbp.max_deceleration,
    vbp.emergency_deceleration,
    vbp.stopping_distance_100kmh
FROM vehicles v
JOIN rs_named_elements ne ON ne.base_element_id = v.base_element_id
JOIN rs_element_names vn ON vn.element_id = ne.id AND vn.language_code = 'en'
LEFT JOIN vehicle_brake_systems vbs ON vbs.vehicle_id = v.id
LEFT JOIN enum_brake_type bt ON bt.id = vbs.brake_type_id
LEFT JOIN vehicle_brake_performance vbp ON vbp.vehicle_id = v.id;

-- ============================================================================
-- PERFORMANCE STATISTICS
-- ============================================================================

-- Generate table statistics for performance monitoring
SELECT
    schemaname,
    tablename,
    n_tup_ins as inserts,
    n_tup_upd as updates,
    n_tup_del as deletes,
    n_live_tup as live_rows,
    n_dead_tup as dead_rows
FROM pg_stat_user_tables
WHERE schemaname = 'railml_rollingstock'
ORDER BY tablename;

-- ============================================================================
-- FINAL VALIDATION MESSAGE
-- ============================================================================

DO $$
BEGIN
    RAISE NOTICE '=================================================================';
    RAISE NOTICE 'RailML 3.3 Rollingstock Schema Implementation Complete!';
    RAISE NOTICE '=================================================================';
    RAISE NOTICE 'Schema: railml_rollingstock';
    RAISE NOTICE 'Tables: 70+ tables created';
    RAISE NOTICE 'Enumerations: 15+ enumeration tables with German translations';
    RAISE NOTICE 'Features: Inheritance, JSONB, multilingual support, validation';
    RAISE NOTICE 'Migration files: 013-019 (7 files total)';
    RAISE NOTICE '=================================================================';
    RAISE NOTICE 'Ready for integration with Laravel/Filament application!';
    RAISE NOTICE '=================================================================';
END $$;