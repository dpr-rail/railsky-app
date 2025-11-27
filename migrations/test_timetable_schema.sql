-- Test Script for RailML 3.3 Timetable PostgreSQL Schema
-- This script validates the timetable schema by inserting test data and verifying relationships
-- Run after executing all timetable migration files (007-012)

SET search_path TO railml_timetable, railml_infrastructure, public;

-- ============================================================================
-- TEST DATA SETUP
-- ============================================================================

BEGIN;

-- Test base elements
INSERT INTO timetable_base_elements (railml_id, element_type) VALUES
('tt_test_001', 'timetable'),
('tt_test_002', 'commercial_train'),
('tt_test_003', 'operational_train'),
('tt_test_004', 'validity_period'),
('tt_test_005', 'category'),
('tt_test_006', 'transport_service');

-- Test named elements
INSERT INTO timetable_named_elements (base_element_id) VALUES
(1), (2), (3), (5), (6);

-- Test translations
INSERT INTO timetable_element_translations (element_id, language_code, name, description) VALUES
(1, 'en', 'Test Timetable', 'Test timetable for validation'),
(1, 'de', 'Test-Fahrplan', 'Test-Fahrplan für Validierung'),
(2, 'en', 'Test Commercial Train', 'Test commercial train service'),
(2, 'de', 'Test-Kommerzieller Zug', 'Test-kommerzieller Zugdienst'),
(3, 'en', 'Test Operational Train', 'Test operational train'),
(3, 'de', 'Test-Betriebszug', 'Test-Betriebszug'),
(4, 'en', 'Express Category', 'High-speed express service'),
(4, 'de', 'Express-Kategorie', 'Hochgeschwindigkeits-Express-Service'),
(5, 'en', 'Test Transport Service', 'Test transport service'),
(5, 'de', 'Test-Verkehrsdienst', 'Test-Verkehrsdienst');

-- Test main timetable
INSERT INTO timetables (base_element_id, named_element_id, version, primary_time_period_start, primary_time_period_end) VALUES
(1, 1, '2024.1', '2024-01-01', '2024-12-31');

-- Test validity period
INSERT INTO validity_periods (base_element_id, named_element_id, timetable_id, valid_from, valid_to, working_days, saturdays, sundays) VALUES
(4, 2, 1, '2024-01-01', '2024-12-31', true, true, false);

-- Test category
INSERT INTO categories (base_element_id, named_element_id, timetable_id, category_type, max_speed_kmh, train_type_id, is_passenger_service) VALUES
(5, 4, 1, 'express', 300, 2, true);

-- Test commercial train
INSERT INTO commercial_trains (base_element_id, named_element_id, timetable_id, category_id, commercial_train_number, brand_name) VALUES
(2, 2, 1, 1, 'ICE 123', 'ICE');

-- Test operational train
INSERT INTO operational_trains (base_element_id, named_element_id, timetable_id, category_id, operational_train_number, max_speed_kmh) VALUES
(3, 3, 1, 1, '1234', 300);

-- Test commercial train variant
INSERT INTO commercial_train_variants (base_element_id, commercial_train_id, validity_period_id, variant_name, origin_station, destination_station) VALUES
(currval('timetable_base_elements_id_seq') + 1, 1, 1, 'ICE 123 Main', 'Hamburg Hbf', 'München Hbf');

-- Insert the base element for the variant
INSERT INTO timetable_base_elements (railml_id, element_type) VALUES ('tt_var_001', 'commercial_train_variant');

-- Update the variant with correct base element ID
UPDATE commercial_train_variants SET base_element_id = currval('timetable_base_elements_id_seq') WHERE id = 1;

-- Test operational train variant
INSERT INTO timetable_base_elements (railml_id, element_type) VALUES ('tt_var_002', 'operational_train_variant');
INSERT INTO operational_train_variants (base_element_id, operational_train_id, validity_period_id, variant_name, direction_id) VALUES
(currval('timetable_base_elements_id_seq'), 1, 1, 'Variant 1', 1);

-- Test transport service
INSERT INTO transport_services (base_element_id, named_element_id, timetable_id, service_type, commercial_designation) VALUES
(6, 5, 1, 'passenger', 'Hamburg - München Express');

-- ============================================================================
-- VALIDATION QUERIES
-- ============================================================================

-- Test 1: Verify basic structure
SELECT 'Test 1: Basic Structure' as test_name;
SELECT
    t.id,
    t.version,
    tr_en.name as name_en,
    tr_de.name as name_de
FROM timetables t
JOIN timetable_element_translations tr_en ON tr_en.element_id = t.named_element_id AND tr_en.language_code = 'en'
JOIN timetable_element_translations tr_de ON tr_de.element_id = t.named_element_id AND tr_de.language_code = 'de';

-- Test 2: Verify enumeration tables with German translations
SELECT 'Test 2: Enumeration Tables' as test_name;
SELECT code, name_en, name_de FROM enum_direction ORDER BY sort_order;
SELECT code, name_en, name_de FROM enum_train_type ORDER BY sort_order;
SELECT code, name_en, name_de FROM enum_crew_type ORDER BY sort_order;

-- Test 3: Verify train hierarchy (Commercial -> Operational)
SELECT 'Test 3: Train Hierarchy' as test_name;
SELECT
    ct.commercial_train_number,
    ot.operational_train_number,
    cat.category_type,
    tt.train_type_id
FROM commercial_trains ct
JOIN operational_trains ot ON ot.timetable_id = ct.timetable_id
JOIN categories cat ON cat.id = ct.category_id
LEFT JOIN enum_train_type tt ON tt.id = cat.train_type_id;

-- Test 4: Verify validity periods
SELECT 'Test 4: Validity Periods' as test_name;
SELECT
    vp.valid_from,
    vp.valid_to,
    vp.working_days,
    vp.saturdays,
    vp.sundays,
    tr.name as validity_name
FROM validity_periods vp
JOIN timetable_element_translations tr ON tr.element_id = vp.named_element_id AND tr.language_code = 'en';

-- Test 5: Verify foreign key relationships
SELECT 'Test 5: Foreign Key Relationships' as test_name;
SELECT
    COUNT(*) as total_tables,
    COUNT(CASE WHEN table_name LIKE 'enum_%' THEN 1 END) as enum_tables,
    COUNT(CASE WHEN table_name NOT LIKE 'enum_%' THEN 1 END) as data_tables
FROM information_schema.tables
WHERE table_schema = 'railml_timetable' AND table_type = 'BASE TABLE';

-- Test 6: Verify inheritance structure
SELECT 'Test 6: Inheritance Structure' as test_name;
SELECT
    be.element_type,
    COUNT(*) as count
FROM timetable_base_elements be
GROUP BY be.element_type
ORDER BY be.element_type;

-- Test 7: Verify indexes exist
SELECT 'Test 7: Index Verification' as test_name;
SELECT
    schemaname,
    tablename,
    indexname,
    indexdef
FROM pg_indexes
WHERE schemaname = 'railml_timetable'
    AND indexname LIKE 'idx_%'
ORDER BY tablename, indexname
LIMIT 10;

-- Test 8: Verify constraints
SELECT 'Test 8: Constraint Verification' as test_name;
SELECT
    tc.table_name,
    tc.constraint_name,
    tc.constraint_type
FROM information_schema.table_constraints tc
WHERE tc.table_schema = 'railml_timetable'
    AND tc.constraint_type IN ('FOREIGN KEY', 'CHECK', 'UNIQUE')
ORDER BY tc.table_name, tc.constraint_type
LIMIT 15;

-- Test 9: Verify JSONB columns for flexible attributes
SELECT 'Test 9: JSONB Column Verification' as test_name;
SELECT
    table_name,
    column_name,
    data_type
FROM information_schema.columns
WHERE table_schema = 'railml_timetable'
    AND data_type = 'jsonb'
ORDER BY table_name, column_name
LIMIT 10;

-- Test 10: Verify trigger functions
SELECT 'Test 10: Trigger Verification' as test_name;
SELECT
    trigger_name,
    event_object_table,
    event_manipulation,
    action_timing
FROM information_schema.triggers
WHERE trigger_schema = 'railml_timetable'
    AND trigger_name LIKE 'tr_%_updated'
ORDER BY event_object_table
LIMIT 10;

-- ============================================================================
-- PERFORMANCE TEST QUERIES
-- ============================================================================

-- Performance Test 1: Complex join query
SELECT 'Performance Test 1: Complex Join' as test_name;
EXPLAIN (ANALYZE, BUFFERS)
SELECT
    t.version,
    ct.commercial_train_number,
    ot.operational_train_number,
    cat.category_type,
    vp.valid_from,
    vp.valid_to
FROM timetables t
JOIN commercial_trains ct ON ct.timetable_id = t.id
JOIN operational_trains ot ON ot.timetable_id = t.id AND ot.category_id = ct.category_id
JOIN categories cat ON cat.id = ct.category_id
JOIN commercial_train_variants ctv ON ctv.commercial_train_id = ct.id
JOIN validity_periods vp ON vp.id = ctv.validity_period_id;

-- Performance Test 2: Translation query
SELECT 'Performance Test 2: Translation Query' as test_name;
EXPLAIN (ANALYZE, BUFFERS)
SELECT
    te_en.name as name_en,
    te_de.name as name_de,
    ct.commercial_train_number
FROM commercial_trains ct
JOIN timetable_element_translations te_en ON te_en.element_id = ct.named_element_id AND te_en.language_code = 'en'
JOIN timetable_element_translations te_de ON te_de.element_id = ct.named_element_id AND te_de.language_code = 'de';

-- ============================================================================
-- DATA INTEGRITY TESTS
-- ============================================================================

-- Integrity Test 1: Check for orphaned records
SELECT 'Integrity Test 1: Orphaned Records' as test_name;
SELECT
    'timetable_base_elements without named_elements' as check_type,
    COUNT(*) as orphan_count
FROM timetable_base_elements be
LEFT JOIN timetable_named_elements ne ON ne.base_element_id = be.id
WHERE be.element_type IN ('timetable', 'commercial_train', 'operational_train', 'category', 'transport_service')
    AND ne.id IS NULL;

-- Integrity Test 2: Verify enumeration references
SELECT 'Integrity Test 2: Enumeration References' as test_name;
SELECT
    'operational_trains with invalid direction_id' as check_type,
    COUNT(*) as invalid_count
FROM operational_train_variants otv
LEFT JOIN enum_direction ed ON ed.id = otv.direction_id
WHERE otv.direction_id IS NOT NULL AND ed.id IS NULL;

-- Integrity Test 3: Date consistency checks
SELECT 'Integrity Test 3: Date Consistency' as test_name;
SELECT
    'validity_periods with invalid date ranges' as check_type,
    COUNT(*) as invalid_count
FROM validity_periods vp
WHERE vp.valid_from > vp.valid_to;

-- ============================================================================
-- CLEANUP
-- ============================================================================

-- Clean up test data
DELETE FROM commercial_train_variants WHERE id = 1;
DELETE FROM operational_train_variants WHERE id = 1;
DELETE FROM transport_services WHERE id = 1;
DELETE FROM commercial_trains WHERE id = 1;
DELETE FROM operational_trains WHERE id = 1;
DELETE FROM categories WHERE id = 1;
DELETE FROM validity_periods WHERE id = 1;
DELETE FROM timetables WHERE id = 1;
DELETE FROM timetable_element_translations WHERE element_id IN (1,2,3,4,5);
DELETE FROM timetable_named_elements WHERE id IN (1,2,3,4,5);
DELETE FROM timetable_base_elements WHERE railml_id LIKE 'tt_test_%' OR railml_id LIKE 'tt_var_%';

COMMIT;

-- ============================================================================
-- FINAL VALIDATION SUMMARY
-- ============================================================================

SELECT 'SCHEMA VALIDATION COMPLETE' as status;
SELECT
    'Total tables created: ' || COUNT(*) as summary
FROM information_schema.tables
WHERE table_schema = 'railml_timetable';

SELECT
    'Total indexes created: ' || COUNT(*) as summary
FROM pg_indexes
WHERE schemaname = 'railml_timetable';

SELECT
    'Total constraints created: ' || COUNT(*) as summary
FROM information_schema.table_constraints
WHERE table_schema = 'railml_timetable'
    AND constraint_type IN ('FOREIGN KEY', 'CHECK', 'UNIQUE');

-- Reset search path
SET search_path TO public;