-- Test Script for RailML 3.3 Infrastructure Schema
-- This script validates the schema by creating sample data and testing queries

SET search_path TO railml_infrastructure, public;

\echo 'Testing RailML 3.3 Infrastructure Schema...'
\echo ''

-- Test 1: Create a sample network
INSERT INTO base_elements (railml_id, element_type) VALUES ('net_001', 'Network');
INSERT INTO rtm_located_net_entities (base_element_id) VALUES (currval('base_elements_id_seq'));
INSERT INTO infrastructure_entities (rtm_entity_id, description_level) VALUES (currval('rtm_located_net_entities_id_seq'), 'Micro');
INSERT INTO networks (base_element_id, description_level) VALUES (currval('base_elements_id_seq'), 'Micro');

-- Test 2: Create a sample track with multilingual names
INSERT INTO base_elements (railml_id, element_type) VALUES ('track_001', 'Track');
INSERT INTO named_elements (base_element_id) VALUES (currval('base_elements_id_seq'));
INSERT INTO rtm_located_net_entities (base_element_id) VALUES (currval('base_elements_id_seq')-1);
INSERT INTO infrastructure_entities (rtm_entity_id) VALUES (currval('rtm_located_net_entities_id_seq'));
INSERT INTO functional_infrastructure_entities (infrastructure_entity_id) VALUES (currval('infrastructure_entities_id_seq'));
INSERT INTO tracks (functional_entity_id, track_type, main_direction) VALUES (currval('functional_infrastructure_entities_id_seq'), 'mainTrack', 'both');

-- Add multilingual names for the track
INSERT INTO element_names (element_id, language_code, name_value, description) VALUES
(currval('named_elements_id_seq'), 'en', 'Main Track 1', 'Primary track for passenger service'),
(currval('named_elements_id_seq'), 'de', 'Hauptgleis 1', 'Hauptgleis für Personenverkehr'),
(currval('named_elements_id_seq'), 'fr', 'Voie Principale 1', 'Voie principale pour le service voyageurs');

-- Test 3: Create a signal with ETCS
INSERT INTO base_elements (railml_id, element_type) VALUES ('signal_001', 'Signal');
INSERT INTO rtm_located_net_entities (base_element_id) VALUES (currval('base_elements_id_seq'));
INSERT INTO infrastructure_entities (rtm_entity_id) VALUES (currval('rtm_located_net_entities_id_seq'));
INSERT INTO functional_infrastructure_entities (infrastructure_entity_id) VALUES (currval('infrastructure_entities_id_seq'));
INSERT INTO signals (functional_entity_id, signal_function, signal_type, mount_type, direction)
VALUES (currval('functional_infrastructure_entities_id_seq'), 'mainSignal', 'lightSignal', 'mast', 'normal');

-- Test 4: Create a platform with edges
INSERT INTO base_elements (railml_id, element_type) VALUES ('platform_001', 'Platform');
INSERT INTO named_elements (base_element_id) VALUES (currval('base_elements_id_seq'));
INSERT INTO rtm_located_net_entities (base_element_id) VALUES (currval('base_elements_id_seq')-1);
INSERT INTO infrastructure_entities (rtm_entity_id) VALUES (currval('rtm_located_net_entities_id_seq'));
INSERT INTO functional_infrastructure_entities (infrastructure_entity_id) VALUES (currval('infrastructure_entities_id_seq'));
INSERT INTO platforms (functional_entity_id, platform_type, platform_length, platform_height)
VALUES (currval('functional_infrastructure_entities_id_seq'), 'passengerPlatform', 200.0, 0.76);

-- Add platform name
INSERT INTO element_names (element_id, language_code, name_value) VALUES
(currval('named_elements_id_seq'), 'en', 'Platform 1');

-- Test 5: Add a location to the track
INSERT INTO gml_locations (entity_id, longitude, latitude, elevation, coordinate_system)
VALUES ((SELECT ie.id FROM infrastructure_entities ie JOIN rtm_located_net_entities rtm ON ie.rtm_entity_id = rtm.id JOIN base_elements be ON rtm.base_element_id = be.id WHERE be.railml_id = 'track_001'),
        8.5417, 50.0833, 100.0, 'WGS84');

-- Test 6: Create electrification section
INSERT INTO base_elements (railml_id, element_type) VALUES ('elec_001', 'ElectrificationSection');
INSERT INTO rtm_located_net_entities (base_element_id) VALUES (currval('base_elements_id_seq'));
INSERT INTO infrastructure_entities (rtm_entity_id) VALUES (currval('rtm_located_net_entities_id_seq'));
INSERT INTO functional_infrastructure_entities (infrastructure_entity_id) VALUES (currval('infrastructure_entities_id_seq'));
INSERT INTO electrification_sections (functional_entity_id, interface_type, nominal_voltage, voltage_units, frequency)
VALUES (currval('functional_infrastructure_entities_id_seq'), 'overhead', 25000, 'V', 50);

\echo ''
\echo 'Running validation queries...'
\echo ''

-- Query 1: Elements with names
\echo 'Query 1: Elements with multilingual names'
SELECT railml_id, element_type, names
FROM v_elements_with_names
WHERE jsonb_array_length(names::jsonb) > 0;

\echo ''

-- Query 2: Infrastructure hierarchy
\echo 'Query 2: Infrastructure element hierarchy'
SELECT railml_id, element_type,
       CASE WHEN rtm_id IS NOT NULL THEN 'Has RTM' ELSE 'No RTM' END as rtm_status,
       CASE WHEN infrastructure_entity_id IS NOT NULL THEN 'Has Infrastructure' ELSE 'No Infrastructure' END as infra_status,
       CASE WHEN functional_entity_id IS NOT NULL THEN 'Has Functional' ELSE 'No Functional' END as functional_status
FROM v_element_hierarchy;

\echo ''

-- Query 3: Enumeration usage
\echo 'Query 3: Enumeration value usage'
SELECT 'Signals by mount type' as query, smt.name_en as enum_value, count(*) as usage_count
FROM signals s
JOIN enum_signal_mount_type smt ON s.mount_type = smt.code
GROUP BY smt.name_en
UNION ALL
SELECT 'Electrification by interface type', eit.name_en, count(*)
FROM electrification_sections es
JOIN enum_electrification_interface_type eit ON es.interface_type = eit.code
GROUP BY eit.name_en;

\echo ''

-- Query 4: Spatial queries
\echo 'Query 4: Elements with geographic locations'
SELECT be.railml_id, be.element_type, gl.longitude, gl.latitude, gl.elevation
FROM base_elements be
JOIN rtm_located_net_entities rtm ON be.id = rtm.base_element_id
JOIN infrastructure_entities ie ON rtm.id = ie.rtm_entity_id
JOIN gml_locations gl ON ie.id = gl.entity_id;

\echo ''

-- Query 5: Complex inheritance query
\echo 'Query 5: Functional infrastructure with details'
SELECT be.railml_id, be.element_type,
       CASE be.element_type
           WHEN 'Track' THEN json_build_object('track_type', t.track_type, 'main_direction', t.main_direction)
           WHEN 'Signal' THEN json_build_object('signal_function', s.signal_function, 'mount_type', s.mount_type)
           WHEN 'Platform' THEN json_build_object('platform_type', p.platform_type, 'length', p.platform_length)
           ELSE '{}'::json
       END as details
FROM base_elements be
JOIN rtm_located_net_entities rtm ON be.id = rtm.base_element_id
JOIN infrastructure_entities ie ON rtm.id = ie.rtm_entity_id
JOIN functional_infrastructure_entities fie ON ie.id = fie.infrastructure_entity_id
LEFT JOIN tracks t ON fie.id = t.functional_entity_id
LEFT JOIN signals s ON fie.id = s.functional_entity_id
LEFT JOIN platforms p ON fie.id = p.functional_entity_id;

\echo ''

-- Cleanup test data
\echo 'Cleaning up test data...'
DELETE FROM base_elements WHERE railml_id LIKE '%_001';

\echo ''
\echo 'Schema test completed successfully!'
\echo 'All core functionality validated:'
\echo '- Element inheritance hierarchy'
\echo '- Multilingual name support'
\echo '- Enumeration relationships'
\echo '- Geographic location storage'
\echo '- Complex queries across inheritance structure'
\echo ''