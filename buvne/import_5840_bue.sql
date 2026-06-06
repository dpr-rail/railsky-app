-- ============================================================
-- SQL Import: Bahnübergänge Strecke 5840 (Passau - Freyung)
-- Tenant: EVU Zehnhausen (tenant_id=2)
-- Generated: 2026-03-20 09:46:48
-- Source: Sichtflächen BU ITB.ods / Nachweis-Sheet
-- Crossings: 87
-- ============================================================

\c railsky_evuzehnhausen

BEGIN;

-- 1. Strecke 5840 anlegen
INSERT INTO inf_lines (code, name, description, is_active, created_at, updated_at)
VALUES ('5840', 'Passau - Freyung', 'Eingleisige Nebenbahn, Passau Hbf - Freyung', true, NOW(), NOW())
ON CONFLICT (code) DO NOTHING;

DO $$
DECLARE
    v_line_id bigint;
    v_bue_id  bigint;
BEGIN
    SELECT id INTO v_line_id FROM inf_lines WHERE code = '5840';

    -- 2. Bahnübergänge
    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '1', 1, 'Stelzlhof',
        'gemeindestrasse', false, 3.395, 'lzg',
        'mittel', NULL,
        NULL, NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '2', 2, NULL,
        'privatweg', true, 6.056, 'ntg',
        'gering', 'Wald',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 5.781
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 6.331
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '3', 3, NULL,
        'feldweg', false, 6.369, 'ntg',
        'gering', 'Einschnitt',
        14.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 5.964, bue4_far_current_km = 6.114
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 6.624, bue4_far_current_km = 6.774
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 405.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 255.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 405.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 255.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '4', 4, NULL,
        'feldweg', false, 6.809, 'ntg',
        'gering', 'Einschnitt',
        8.0, 8.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 6.464, bue4_far_current_km = 6.584
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 7.034, bue4_far_current_km = 7.154
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '5', 5, NULL,
        'privatweg', true, 7.015, 'ntg',
        'gering', NULL,
        5.0, 5.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 6.740
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 7.290
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '6', 6, NULL,
        'feldweg', false, 8.707, 'ntg',
        'gering', 'Wald',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 8.362, bue4_far_current_km = 8.482
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 8.932, bue4_far_current_km = 9.052
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '7', 7, 'Tiefenbach',
        'gemeindestrasse', false, 9.020, 'ntg',
        'gering', 'Wald',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 10, lf6_current_km = 8.595, lf7_current_km = 8.975, bue4_near_current_km = 8.975, bue4_far_current_km = 8.988
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 20, lf6_current_km = 9.490, lf7_current_km = 9.110, bue4_near_current_km = 9.085, bue4_far_current_km = 9.110
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 45.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 16, NULL, 32.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 45.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 16, NULL, 32.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 90.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 16, NULL, 65.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 90.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 16, NULL, 65.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '8', 8, NULL,
        'privatweg', true, 9.450, 'ntg',
        'gering', 'Wald',
        5.0, 5.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 9.175
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 9.725
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '9', 9, NULL,
        'privatweg', true, 9.649, 'ntg',
        'gering', 'Wald',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 9.374
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 9.924
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '10', 10, NULL,
        'feldweg', false, 10.143, 'ntg',
        'gering', 'Einschnitt',
        8.0, 8.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 9.798, bue4_far_current_km = 9.918
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 10.368, bue4_far_current_km = 10.488
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '11', 11, NULL,
        'feldweg', false, 10.423, 'ntg',
        'gering', 'Wald',
        8.0, 8.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 10.078, bue4_far_current_km = 10.198
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 10.648, bue4_far_current_km = 10.768
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '12', 12, NULL,
        'privatweg', true, 11.291, 'ntg',
        'gering', 'Wald',
        5.0, 5.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 11.016
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 11.566
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '13', 13, NULL,
        'feldweg', false, 11.417, 'ntg',
        'gering', 'Wald/Einschnitt',
        13.0, 8.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 11.012, bue4_far_current_km = 11.162
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 11.672, bue4_far_current_km = 11.822
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 405.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 255.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 405.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 255.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '14', 14, 'Fischhaus',
        'landesstrasse', false, 15.700, 'halbschranken',
        'hoch', NULL,
        NULL, NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '15', 15, 'Kalteneck',
        'landesstrasse', false, 20.174, 'lzg',
        'mittel', NULL,
        NULL, NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '16', 16, NULL,
        'privatweg', true, 20.585, 'ntg',
        'gering', 'Gebäude',
        10.0, 10.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 20.310
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 20.860
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '17', 17, NULL,
        'privatweg', true, 21.114, 'ntg',
        'gering', 'Vegetation',
        5.0, 5.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 20.839
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 21.389
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '18', 18, NULL,
        'feldweg', false, 21.397, 'ntg',
        'gering', 'Vegetation',
        8.0, 9.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 21.032, bue4_far_current_km = 21.162
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 21.632, bue4_far_current_km = 21.762
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '19', 19, NULL,
        'feldweg', false, 22.278, 'ntg',
        'gering', 'Wald',
        8.0, 8.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 21.933, bue4_far_current_km = 22.053
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 22.503, bue4_far_current_km = 22.623
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '20', 20, NULL,
        'privatweg', true, 22.929, 'ntg',
        'gering', 'Wald',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 22.654
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 23.168
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 239.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 239.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '21', 21, NULL,
        'privatweg', true, 23.716, 'ntg',
        'gering', 'Wald',
        6.0, 6.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 23.441
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 23.991
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '22', 22, 'Fürsteneck',
        'gemeindestrasse', false, 24.366, 'lzg',
        'gering', NULL,
        NULL, NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '23', 23, 'St 2321 Fürsteneck',
        'landesstrasse', false, 24.385, 'lzg',
        'mittel', NULL,
        NULL, NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '24', 24, 'Kr PA 17',
        'kreisstrasse', false, 25.041, 'ntg',
        'mittel', NULL,
        8.0, 8.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 25, lf6_current_km = 24.620, lf7_current_km = 24.920, bue4_near_current_km = 24.920, bue4_far_current_km = 24.955
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 10, lf6_current_km = 25.460, lf7_current_km = 25.080, bue4_near_current_km = 25.067, bue4_far_current_km = 25.080
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 115.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 16, NULL, 80.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 45.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 16, NULL, 32.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 45.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 16, NULL, 32.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '25', 25, NULL,
        'privatweg', true, 26.958, 'ntg',
        'gering', 'Wald',
        6.0, 6.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 26.683
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 27.233
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '26', 26, NULL,
        'feldweg', false, 27.780, 'ntg',
        'gering', 'Wald',
        14.0, 21.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 27.315, bue4_far_current_km = 27.495
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 28.065, bue4_far_current_km = 28.245
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 405.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 255.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 465.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 285.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 465.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 285.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 405.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '27', 27, 'Neuhausmühle',
        'gemeindestrasse', false, 28.119, 'ntg',
        'gering', 'Gebäude/Einschnitt',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 30, lf6_current_km = 27.719, lf7_current_km = 27.979, bue4_near_current_km = 27.979, bue4_far_current_km = 28.014
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 15, lf6_current_km = 28.541, lf7_current_km = 28.181, bue4_near_current_km = 28.162, bue4_far_current_km = 28.181
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 135.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 16, NULL, 100.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 67.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 16, NULL, 48.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '28', 28, NULL,
        'privatweg', true, 28.554, 'ntg',
        'gering', 'Wald',
        6.0, 6.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 28.279
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 28.829
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '29', 29, 'Kläranlage Röhrnbach',
        'gemeindestrasse', false, 29.001, 'ntg',
        'gering', 'Einschnitt',
        6.0, 6.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 28.786, bue4_far_current_km = 28.846
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 10, lf6_current_km = 29.424, lf7_current_km = 29.044, bue4_near_current_km = 29.032, bue4_far_current_km = 29.044
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 215.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 16, NULL, 155.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 43.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 16, NULL, 31.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '30', 30, NULL,
        'feldweg', false, 29.982, 'ntg',
        'gering', 'Einschnitt',
        14.0, 21.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 29.517, bue4_far_current_km = 29.697
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 30.267, bue4_far_current_km = 30.447
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 405.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 255.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 465.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 285.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 465.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 285.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 405.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '31', 31, NULL,
        'fussweg', false, 30.089, 'sonstige',
        'gering', NULL,
        5.2, 5.2,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 30.014
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '32', 32, 'Röhrnbach',
        'kreisstrasse', false, 30.763, 'lzg',
        'mittel', NULL,
        NULL, NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '33', 33, NULL,
        'privatweg', true, 31.070, 'ntg',
        'gering', 'Einschnitt',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 30.795
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 31.345
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '34', 34, NULL,
        'feldweg', false, 31.229, 'ntg',
        'gering', 'Einschnitt',
        10.0, 8.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 30.864, bue4_far_current_km = 30.994
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 31.464, bue4_far_current_km = 31.594
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '35', 35, NULL,
        'privatweg', true, 32.770, 'ntg',
        'gering', 'Wald',
        5.0, 5.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 32.495
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 33.045
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '36', 36, NULL,
        'feldweg', false, 33.233, 'ntg',
        'gering', 'Wald',
        10.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 32.868, bue4_far_current_km = 32.998
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 33.468, bue4_far_current_km = 33.598
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '37', 37, NULL,
        'privatweg', true, 33.668, 'ntg',
        'gering', 'Wald',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 33.393
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 33.943
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '38', 38, NULL,
        'feldweg', false, 33.955, 'ntg',
        'gering', 'Wald',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 33.610, bue4_far_current_km = 33.730
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 34.180, bue4_far_current_km = 34.300
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '39', 39, NULL,
        'privatweg', true, 34.288, 'ntg',
        'gering', 'Wald',
        5.0, 5.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 34.013
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 34.563
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '40', 40, NULL,
        'feldweg', false, 34.515, 'ntg',
        'gering', 'Wald',
        8.0, 8.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 34.170, bue4_far_current_km = 34.290
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 34.740, bue4_far_current_km = 34.860
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '41', 41, NULL,
        'feldweg', false, 35.132, 'ntg',
        'gering', 'Wald',
        11.0, 8.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 34.747, bue4_far_current_km = 34.887
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 35.377, bue4_far_current_km = 35.517
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 385.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 245.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 385.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 245.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '42', 42, NULL,
        'feldweg', false, 35.440, 'ntg',
        'gering', 'Wald',
        10.0, 10.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 35.075, bue4_far_current_km = 35.205
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 35.675, bue4_far_current_km = 35.805
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '43', 43, NULL,
        'feldweg', false, 35.802, 'ntg',
        'gering', 'Haus/Einschnitt',
        10.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 35.437, bue4_far_current_km = 35.567
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 36.037, bue4_far_current_km = 36.167
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '44', 44, NULL,
        'privatweg', true, 35.870, 'ntg',
        'gering', 'Haus/Einschnitt',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 35.595
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 36.145
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '45', 45, NULL,
        'feldweg', false, 36.935, 'ntg',
        'gering', NULL,
        9.0, 11.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 36.550, bue4_far_current_km = 36.690
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 37.180, bue4_far_current_km = 37.320
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 385.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 245.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 385.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 245.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '46', 46, NULL,
        'privatweg', true, 37.068, 'ntg',
        'gering', 'Vegetation',
        5.0, 5.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 36.793
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 37.343
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '47', 47, 'Schiefweg',
        'gemeindestrasse', false, 37.165, 'ntg',
        'mittel', 'Bäume/Einschnitt',
        NULL, NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '48', 48, 'Bahnhofstraße',
        'gemeindestrasse', false, 38.050, 'schranken',
        'mittel', NULL,
        NULL, NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '49', 49, 'Richardsreut',
        'gemeindestrasse', false, 38.560, 'ntg',
        'mittel', 'Gebäude/Einschnitt',
        10.0, 10.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 25, lf6_current_km = 38.124, lf7_current_km = 38.444, bue4_near_current_km = 38.444, bue4_far_current_km = 38.479
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 5, lf6_current_km = 38.968, lf7_current_km = 38.588, bue4_near_current_km = 38.581, bue4_far_current_km = 38.588
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 120.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 16, NULL, 85.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 120.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 16, NULL, 85.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 95.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 16, NULL, 70.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 24.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 16, NULL, 17.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '50', 50, 'Manding Sägewerk',
        'gemeindestrasse', false, 38.988, 'ntg',
        'mittel', 'Einschnitt',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 10, lf6_current_km = 38.563, lf7_current_km = 38.943, bue4_near_current_km = 38.943, bue4_far_current_km = 38.956
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 30, lf6_current_km = 39.383, lf7_current_km = 39.123, bue4_near_current_km = 39.088, bue4_far_current_km = 39.123
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 45.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 16, NULL, 32.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 45.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 16, NULL, 32.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 100.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 16, NULL, 135.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 100.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 16, NULL, 135.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '51', 51, NULL,
        'privatweg', true, 39.354, 'ntg',
        'gering', 'Vegetation',
        6.0, 6.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 39.079
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 39.629
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '52', 52, NULL,
        'privatweg', true, 39.590, 'ntg',
        'gering', 'Vegetation',
        5.2, 5.2,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 39.515
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 39.665
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 75.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 75.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 75.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 75.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '53', 53, 'Mayersäge',
        'gemeindestrasse', false, 39.870, 'ntg',
        'mittel', 'Gebäude',
        NULL, NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '54', 54, NULL,
        'feldweg', false, 40.111, 'ntg',
        'gering', 'Einschnitt',
        7.0, 10.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 39.746, bue4_far_current_km = 39.876
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 40.346, bue4_far_current_km = 40.476
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '55', 55, NULL,
        'feldweg', false, 40.796, 'ntg',
        'gering', 'Einschnitt/Wald',
        9.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 40.431, bue4_far_current_km = 40.561
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 41.031, bue4_far_current_km = 41.161
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '56', 56, NULL,
        'feldweg', false, 40.977, 'ntg',
        'gering', 'Einschnitt/Wald',
        9.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 40.612, bue4_far_current_km = 40.742
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 41.212, bue4_far_current_km = 41.342
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '57', 57, NULL,
        'feldweg', false, 41.324, 'ntg',
        'gering', 'Wald',
        9.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 40.959, bue4_far_current_km = 41.089
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 41.559, bue4_far_current_km = 41.689
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '58', 58, 'Neuwotzmannsreut',
        'gemeindestrasse', false, 41.635, 'ntg',
        'mittel', 'Einschnitt',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 10, lf6_current_km = 41.210, lf7_current_km = 41.590, bue4_near_current_km = 41.590, bue4_far_current_km = 41.603
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 25, lf6_current_km = 42.070, lf7_current_km = 41.750, bue4_near_current_km = 41.715, bue4_far_current_km = 41.750
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 45.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 16, NULL, 32.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 45.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 16, NULL, 32.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 115.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 16, NULL, 80.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 135.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 16, NULL, 100.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '59', 59, 'Weg nach Raffelsberg',
        'gemeindestrasse', false, 42.312, 'ntg',
        'mittel', 'Vegetation',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 20, lf6_current_km = 41.882, lf7_current_km = 42.222, bue4_near_current_km = 42.222, bue4_far_current_km = 42.247
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 30, lf6_current_km = 42.672, lf7_current_km = 42.412, bue4_near_current_km = 42.447, bue4_far_current_km = 42.412
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 90.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 16, NULL, 65.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 90.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 16, NULL, 65.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 135.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 16, NULL, 100.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 180.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 16, NULL, 130.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '60', 60, NULL,
        'privatweg', true, 42.749, 'ntg',
        'gering', 'Vegetation',
        6.0, 6.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 42.474
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 43.024
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '61', 61, 'Karlsbach Ortseinfahrt',
        'kreisstrasse', false, 43.097, 'ntg',
        'mittel', 'Einschnitt',
        7.0, 10.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 5, lf6_current_km = 42.693, lf7_current_km = 43.073, bue4_near_current_km = 43.073, bue4_far_current_km = 43.080
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 20, lf6_current_km = 43.572, lf7_current_km = 43.192, bue4_near_current_km = 43.167, bue4_far_current_km = 43.192
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 45.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 16, NULL, 32.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 24.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 16, NULL, 17.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 95.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 16, NULL, 70.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 95.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 16, NULL, 70.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '62', 62, NULL,
        'privatweg', true, 43.308, 'ntg',
        'gering', 'Vegetation',
        8.0, 8.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 43.033
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 43.583
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '63', 63, NULL,
        'privatweg', true, 43.355, 'ntg',
        'gering', 'Vegetation',
        5.0, 5.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 43.085
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 43.630
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '64', 64, NULL,
        'privatweg', true, 43.472, 'ntg',
        'gering', 'Vegetation',
        5.0, 5.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 43.197
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 43.747
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '65', 65, NULL,
        'privatweg', true, 43.612, 'ntg',
        'gering', 'Vegetation',
        8.0, 8.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 43.337
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 43.887
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '66', 66, 'Karlsbach Ortsausfahrt',
        'gemeindestrasse', false, 43.834, 'ntg',
        'mittel', 'Einschnitt',
        10.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 10, lf6_current_km = 43.407, lf7_current_km = 43.787, bue4_near_current_km = 43.787, bue4_far_current_km = 43.801
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 10, lf6_current_km = 44.261, lf7_current_km = 43.881, bue4_near_current_km = 43.867, bue4_far_current_km = 43.881
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 47.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 16, NULL, 33.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 45.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 16, NULL, 32.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 45.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 16, NULL, 32.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 47.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 16, NULL, 33.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '67', 67, NULL,
        'privatweg', true, 44.321, 'ntg',
        'gering', 'Vegetation',
        5.0, 5.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 44.046
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 44.596
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '68', 68, 'Werenain Einfahrt Süd',
        'gemeindestrasse', false, 44.598, 'ntg',
        'mittel', 'Einschnitt',
        16.0, 13.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 20, lf6_current_km = 44.153, lf7_current_km = 44.493, bue4_near_current_km = 44.493, bue4_far_current_km = 44.523
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 44.778, bue4_far_current_km = 44.863
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 105.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 16, NULL, 75.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 105.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 16, NULL, 75.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 265.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 16, NULL, 180.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 265.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 16, NULL, 180.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '69', 69, NULL,
        'privatweg', true, 44.694, 'ntg',
        'gering', 'Vegetation',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '70', 70, NULL,
        'feldweg', false, 44.898, 'ntg',
        'gering', 'Vegetation',
        8.0, 8.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 44.553, bue4_far_current_km = 44.673
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 45.123, bue4_far_current_km = 45.243
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '71', 71, 'Werenain Ausfahrt Nord',
        'gemeindestrasse', false, 45.128, 'ntg',
        'mittel', 'Einschnitt',
        6.5, 6.5,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 30, lf6_current_km = 44.653, lf7_current_km = 44.993, bue4_near_current_km = 44.993, bue4_far_current_km = 45.028
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 10, lf6_current_km = 45.553, lf7_current_km = 45.173, bue4_near_current_km = 45.160, bue4_far_current_km = 45.173
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 135.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 16, NULL, 100.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 135.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 16, NULL, 100.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 45.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 16, NULL, 32.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 45.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 16, NULL, 32.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '72', 72, NULL,
        'privatweg', true, 45.808, 'ntg',
        'gering', 'Vegetation',
        6.0, 6.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 45.533
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 46.083
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '73', 73, NULL,
        'privatweg', true, 46.034, 'ntg',
        'gering', 'Einschnitt',
        6.0, 6.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 45.759
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 46.309
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '74', 74, NULL,
        'privatweg', true, 46.254, 'ntg',
        'gering', 'Wald',
        5.0, 5.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 45.979
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 46.529
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '75', 75, NULL,
        'feldweg', false, 46.404, 'ntg',
        'gering', 'Wald',
        8.0, 8.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 46.059, bue4_far_current_km = 46.179
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 46.629, bue4_far_current_km = 46.749
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '76', 76, NULL,
        'feldweg', false, 46.760, 'ntg',
        'gering', 'Wald',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 46.415, bue4_far_current_km = 46.535
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 46.985, bue4_far_current_km = 47.105
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '77', 77, 'Grillaberg',
        'gemeindestrasse', false, 46.953, 'ntg',
        'mittel', 'Wald',
        5.0, 5.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 46.728, bue4_far_current_km = 46.808
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 47.078, bue4_far_current_km = 47.158
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 215.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 41, NULL, 135.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 215.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 41, NULL, 135.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 215.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 41, NULL, 135.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 215.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 41, NULL, 135.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '78', 78, NULL,
        'privatweg', true, 47.270, 'ntg',
        'gering', 'Wald',
        5.0, 5.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 46.995
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 47.545
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '79', 79, NULL,
        'privatweg', true, 47.424, 'ntg',
        'gering', 'Wald',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 47.149
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 47.699
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '80', 80, NULL,
        'feldweg', false, 47.590, 'ntg',
        'gering', 'Wald',
        8.0, 10.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 47.225, bue4_far_current_km = 47.355
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 47.825, bue4_far_current_km = 47.955
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 365.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 235.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '81', 81, NULL,
        'privatweg', true, 47.747, 'ntg',
        'gering', 'Wald',
        5.0, 5.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 47.472
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 48.022
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '82', 82, NULL,
        'privatweg', true, 48.133, 'ntg',
        'gering', 'Wald',
        6.0, 6.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 47.858
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 48.408
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '83', 83, NULL,
        'privatweg', true, 48.246, 'ntg',
        'gering', 'Wald',
        6.0, 6.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 47.971
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 48.521
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '84', 84, NULL,
        'privatweg', true, 48.561, 'ntg',
        'gering', 'Vegetation',
        5.0, 5.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 48.286
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 48.836
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '85', 85, NULL,
        'privatweg', true, 48.907, 'ntg',
        'gering', 'Einschnitt',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_far_current_km = 48.632
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET bue4_near_current_km = 49.182
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 275.0, NULL, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '86', 86, NULL,
        'feldweg', false, 49.208, 'ntg',
        'gering', 'Einschnitt',
        8.0, 8.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 50, bue4_near_current_km = 48.863, bue4_far_current_km = 48.983
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 20, bue4_near_current_km = 49.298, bue4_far_current_km = 49.348
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 4, 345.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 225.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 4, 140.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 90.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 4, 140.0, NULL, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 90.0, NOW(), NOW());

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, bu_number, sort_order, designation,
        road_type, is_private_way, km_position, technical_security,
        traffic_load_category, visibility_reason,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, '87', 87, 'Freyung Einfahrt',
        'gemeindestrasse', false, 49.375, 'ntg',
        'mittel', 'Bahnhof/Einschnitt',
        7.0, 7.0,
        true, NOW(), NOW())
    RETURNING id INTO v_bue_id;

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'ri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 10, lf6_current_km = 48.950, lf7_current_km = 49.330, bue4_near_current_km = 49.330, bue4_far_current_km = 49.343
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';

    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)
    VALUES (v_bue_id, 'geri', NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;
    UPDATE inf_level_crossing_sight_results SET veue_current_kmh = 10, lf6_current_km = 49.462, lf7_current_km = 49.420, bue4_near_current_km = 49.407, bue4_far_current_km = 49.420
    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 6, NULL, 45.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'I', 0, 16, NULL, 32.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 6, NULL, 45.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'II', 0, 16, NULL, 32.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 6, NULL, 45.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'III', 0, 16, NULL, 32.0, NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 6, NULL, 45.0, NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)
    VALUES (v_bue_id, 'IV', 0, 16, NULL, 32.0, NOW(), NOW());

END $$;

COMMIT;

-- Import complete: 87 Bahnübergänge auf Strecke 5840
