-- ================================================================
-- Import v2: Bahnübergänge Strecke 5840 (Passau - Freyung)
-- Tenant: EVU Zehnhausen (tenant_id=2)
-- Generated: 2026-03-29 14:55:48
-- Source: Sichtflächen BU ITB.ods / Nachweis
-- Crossings: 87
--
-- Neuerungen vs v1:
--   * inf_element (type=level_crossing) pro BÜ
--   * Signal-inf_elements mit parent_id = BÜ-Element
--   * EAV: road_type + technical_security auf BÜ-Element
--   * EAV: direction_validity + speed_kmh auf Signal-Elementen
--   * lf7_current_speed_kmh + lf7_bue_current_speed_kmh in sight_results
--   * d_m = Sperrstrecke (aus Spalte S/T), vst_kmh aus la-Position
-- ================================================================

\c railsky_evuzehnhausen

-- Strecke 5840 anlegen (falls noch nicht vorhanden)
INSERT INTO inf_lines (code, name, description, is_active, created_at, updated_at)
VALUES ('5840', 'Passau - Freyung', 'Eingleisige Nebenbahn, Passau Hbf – Freyung', true, NOW(), NOW())
ON CONFLICT (code) DO NOTHING;

-- Vorhandene Daten löschen (Signal-Elemente, BÜ-Elemente, Kreuzungsdaten)
-- Signal-inf_elements (Lf6, Lf7, Lf7+BÜ, Pfeiftafeln)
DELETE FROM inf_elements
WHERE line_id = (SELECT id FROM inf_lines WHERE code = '5840')
  AND element_type_id IN (
      SELECT id FROM inf_element_types
      WHERE code IN ('lf6_sign','lf7_sign','lf7_bue_sign','whistle_board')
  );

-- BÜ-inf_elements (nullOnDelete → inf_level_crossings.inf_element_id wird NULL)
DELETE FROM inf_elements
WHERE line_id = (SELECT id FROM inf_lines WHERE code = '5840')
  AND element_type_id = 16;

-- Kreuzungsdatensätze (cascades: sight_results, measurements, signs, traffic_counts)
DELETE FROM inf_level_crossings
WHERE inf_line_id = (SELECT id FROM inf_lines WHERE code = '5840');

BEGIN;

DO $$
DECLARE
    v_line_id              bigint;
    -- BÜ-Laufvariablen
    v_bue_elem_id          bigint;
    v_lc_id                bigint;
    v_sig_id               bigint;
    -- Element-Typ IDs
    v_lc_type_id           bigint := 16;
    v_lf6_type_id          bigint;
    v_lf7_type_id          bigint;
    v_lf7_bue_type_id      bigint;
    v_whistle_type_id      bigint;
    -- EAV-Attribut IDs (auf BÜ-Element)
    v_road_type_attr_id    bigint;
    v_tech_sec_attr_id     bigint;
    -- EAV-Attribut IDs (auf Signal-Elementen)
    v_dir_attr_lf6         bigint;
    v_dir_attr_lf7         bigint;
    v_dir_attr_lf7bue      bigint;
    v_dir_attr_whistle     bigint;
    v_spd_attr_lf6         bigint;
    v_spd_attr_lf7         bigint;
    v_spd_attr_lf7bue      bigint;
BEGIN

    SELECT id INTO v_line_id FROM inf_lines WHERE code = '5840';

    -- Typ-Lookups
    SELECT id INTO v_lf6_type_id      FROM inf_element_types WHERE code = 'lf6_sign';
    SELECT id INTO v_lf7_type_id      FROM inf_element_types WHERE code = 'lf7_sign';
    SELECT id INTO v_lf7_bue_type_id  FROM inf_element_types WHERE code = 'lf7_bue_sign';
    SELECT id INTO v_whistle_type_id  FROM inf_element_types WHERE code = 'whistle_board';

    -- EAV-Attribut-IDs für BÜ-Stammelement (element_type_id=16)
    SELECT id INTO v_road_type_attr_id FROM inf_element_type_attributes
        WHERE element_type_id = 16 AND attribute_code = 'road_type';
    SELECT id INTO v_tech_sec_attr_id FROM inf_element_type_attributes
        WHERE element_type_id = 16 AND attribute_code = 'technical_security';

    -- EAV-Attribut-IDs für Signal-Elemente (direction_validity, speed_kmh)
    SELECT id INTO v_dir_attr_lf6    FROM inf_element_type_attributes WHERE element_type_id = v_lf6_type_id     AND attribute_code = 'direction_validity';
    SELECT id INTO v_dir_attr_lf7    FROM inf_element_type_attributes WHERE element_type_id = v_lf7_type_id     AND attribute_code = 'direction_validity';
    SELECT id INTO v_dir_attr_lf7bue FROM inf_element_type_attributes WHERE element_type_id = v_lf7_bue_type_id AND attribute_code = 'direction_validity';
    SELECT id INTO v_dir_attr_whistle FROM inf_element_type_attributes WHERE element_type_id = v_whistle_type_id AND attribute_code = 'direction_validity';
    SELECT id INTO v_spd_attr_lf6    FROM inf_element_type_attributes WHERE element_type_id = v_lf6_type_id     AND attribute_code = 'speed_kmh';
    SELECT id INTO v_spd_attr_lf7    FROM inf_element_type_attributes WHERE element_type_id = v_lf7_type_id     AND attribute_code = 'speed_kmh';
    SELECT id INTO v_spd_attr_lf7bue FROM inf_element_type_attributes WHERE element_type_id = v_lf7_bue_type_id AND attribute_code = 'speed_kmh';

    -- ── BÜ 1 (Stelzlhof, km 3.395) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_1_5840', 'BÜ 1 km 3.395 Stelzlhof',
         3.395, 3.395, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = gemeindestrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'gemeindestrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = lzg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'lzg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '1', 1, 'Stelzlhof',
        false, 3.395,
        50, 50,
        NULL, NULL,
        400, 'mittel', NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    -- ── BÜ 2 (–, km 6.056) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_2_5840', 'BÜ 2 km 6.056',
         6.056, 6.056, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '2', 2, NULL,
        true, 6.056,
        50, 50,
        7.0, 7.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        5.781, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        6.331, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE2 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE2', 'BUE4N_RI_BUE2',
         5.781, 5.781, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE2 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE2', 'BUE4N_GERI_BUE2',
         6.331, 6.331, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 3 (–, km 6.369) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_3_5840', 'BÜ 3 km 6.369',
         6.369, 6.369, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '3', 3, NULL,
        false, 6.369,
        50, 50,
        14.0, 7.0,
        400, 'gering', 'Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        6.114, 5.964,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        6.624, 6.774,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            405.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 7.0, 10,
            255.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 14.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 14.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 14.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 14.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            405.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 7.0, 10,
            255.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE3 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE3', 'BUE4F_RI_BUE3',
         5.964, 5.964, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE3 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE3', 'BUE4N_RI_BUE3',
         6.114, 6.114, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE3 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE3', 'BUE4F_GERI_BUE3',
         6.774, 6.774, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE3 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE3', 'BUE4N_GERI_BUE3',
         6.624, 6.624, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 4 (–, km 6.809) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_4_5840', 'BÜ 4 km 6.809',
         6.809, 6.809, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '4', 4, NULL,
        false, 6.809,
        50, 50,
        8.0, 8.0,
        400, 'gering', 'Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        6.584, 6.464,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        7.034, 7.154,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE4 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE4', 'BUE4F_RI_BUE4',
         6.464, 6.464, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE4 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE4', 'BUE4N_RI_BUE4',
         6.584, 6.584, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE4 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE4', 'BUE4F_GERI_BUE4',
         7.154, 7.154, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE4 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE4', 'BUE4N_GERI_BUE4',
         7.034, 7.034, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 5 (–, km 7.015) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_5_5840', 'BÜ 5 km 7.015',
         7.015, 7.015, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '5', 5, NULL,
        true, 7.015,
        50, 50,
        5.0, 5.0,
        400, 'gering', NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        6.740, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        7.290, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE5 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE5', 'BUE4N_RI_BUE5',
         6.740, 6.740, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE5 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE5', 'BUE4N_GERI_BUE5',
         7.290, 7.290, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 6 (–, km 8.707) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_6_5840', 'BÜ 6 km 8.707',
         8.707, 8.707, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '6', 6, NULL,
        false, 8.707,
        50, 50,
        7.0, 7.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        8.482, 8.362,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        8.932, 9.052,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 7.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 7.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 7.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 7.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE6 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE6', 'BUE4F_RI_BUE6',
         8.362, 8.362, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE6 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE6', 'BUE4N_RI_BUE6',
         8.482, 8.482, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE6 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE6', 'BUE4F_GERI_BUE6',
         9.052, 9.052, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE6 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE6', 'BUE4N_GERI_BUE6',
         8.932, 8.932, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 7 (Tiefenbach, km 9.020) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_7_5840', 'BÜ 7 km 9.020 Tiefenbach',
         9.020, 9.020, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = gemeindestrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'gemeindestrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '7', 7, 'Tiefenbach',
        false, 9.020,
        10, 20,
        7.0, 7.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        10,
        8.595, 10,
        8.975, 10,
        9.010, 50,
        8.988, 8.975,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        20,
        9.490, 20,
        9.110, 20,
        9.030, 50,
        9.085, 9.110,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 10,
            45.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 7.0, 20,
            32.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 10,
            45.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 7.0, 20,
            32.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 10,
            90.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 7.0, 20,
            65.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 10,
            90.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 7.0, 20,
            65.0, 'strasse', NOW(), NOW());

    -- Signal LF6_RI_BUE7 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_RI_BUE7', 'LF6_RI_BUE7',
         8.595, 8.595, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_RI_BUE7 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_RI_BUE7', 'LF7_RI_BUE7',
         8.975, 8.975, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_RI_BUE7 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_RI_BUE7', 'LF7NAH_RI_BUE7',
         9.010, 9.010, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_RI_BUE7 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE7', 'BUE4F_RI_BUE7',
         8.975, 8.975, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE7 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE7', 'BUE4N_RI_BUE7',
         8.988, 8.988, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal LF6_GERI_BUE7 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_GERI_BUE7', 'LF6_GERI_BUE7',
         9.490, 9.490, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 20, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_GERI_BUE7 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_GERI_BUE7', 'LF7_GERI_BUE7',
         9.110, 9.110, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 20, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_GERI_BUE7 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_GERI_BUE7', 'LF7NAH_GERI_BUE7',
         9.030, 9.030, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_GERI_BUE7 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE7', 'BUE4F_GERI_BUE7',
         9.110, 9.110, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE7 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE7', 'BUE4N_GERI_BUE7',
         9.085, 9.085, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 8 (–, km 9.450) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_8_5840', 'BÜ 8 km 9.450',
         9.450, 9.450, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '8', 8, NULL,
        true, 9.450,
        50, 50,
        5.0, 5.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        9.175, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        9.725, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE8 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE8', 'BUE4N_RI_BUE8',
         9.175, 9.175, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE8 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE8', 'BUE4N_GERI_BUE8',
         9.725, 9.725, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 9 (–, km 9.649) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_9_5840', 'BÜ 9 km 9.649',
         9.649, 9.649, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '9', 9, NULL,
        true, 9.649,
        50, 50,
        7.0, 7.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        9.374, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        9.924, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE9 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE9', 'BUE4N_RI_BUE9',
         9.374, 9.374, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE9 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE9', 'BUE4N_GERI_BUE9',
         9.924, 9.924, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 10 (–, km 10.143) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_10_5840', 'BÜ 10 km 10.143',
         10.143, 10.143, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '10', 10, NULL,
        false, 10.143,
        50, 50,
        8.0, 8.0,
        400, 'gering', 'Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        9.918, 9.798,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        10.368, 10.488,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE10 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE10', 'BUE4F_RI_BUE10',
         9.798, 9.798, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE10 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE10', 'BUE4N_RI_BUE10',
         9.918, 9.918, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE10 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE10', 'BUE4F_GERI_BUE10',
         10.488, 10.488, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE10 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE10', 'BUE4N_GERI_BUE10',
         10.368, 10.368, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 11 (–, km 10.423) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_11_5840', 'BÜ 11 km 10.423',
         10.423, 10.423, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '11', 11, NULL,
        false, 10.423,
        50, 50,
        8.0, 8.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        10.198, 10.078,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        10.648, 10.768,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE11 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE11', 'BUE4F_RI_BUE11',
         10.078, 10.078, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE11 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE11', 'BUE4N_RI_BUE11',
         10.198, 10.198, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE11 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE11', 'BUE4F_GERI_BUE11',
         10.768, 10.768, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE11 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE11', 'BUE4N_GERI_BUE11',
         10.648, 10.648, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 12 (–, km 11.291) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_12_5840', 'BÜ 12 km 11.291',
         11.291, 11.291, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '12', 12, NULL,
        true, 11.291,
        50, 50,
        5.0, 5.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        11.016, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        11.566, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE12 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE12', 'BUE4N_RI_BUE12',
         11.016, 11.016, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE12 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE12', 'BUE4N_GERI_BUE12',
         11.566, 11.566, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 13 (–, km 11.417) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_13_5840', 'BÜ 13 km 11.417',
         11.417, 11.417, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '13', 13, NULL,
        false, 11.417,
        50, 50,
        13.0, 8.0,
        400, 'gering', 'Wald/Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        11.162, 11.012,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        11.672, 11.822,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 8.0, 5,
            405.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 8.0, 10,
            255.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 13.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 13.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 13.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 13.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 8.0, 5,
            405.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 8.0, 10,
            255.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE13 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE13', 'BUE4F_RI_BUE13',
         11.012, 11.012, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE13 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE13', 'BUE4N_RI_BUE13',
         11.162, 11.162, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE13 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE13', 'BUE4F_GERI_BUE13',
         11.822, 11.822, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE13 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE13', 'BUE4N_GERI_BUE13',
         11.672, 11.672, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 14 (Fischhaus, km 15.700) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_14_5840', 'BÜ 14 km 15.700 Fischhaus',
         15.700, 15.700, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = landesstrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'landesstrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = halbschranken
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'halbschranken', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '14', 14, 'Fischhaus',
        false, 15.700,
        50, 50,
        NULL, NULL,
        400, 'hoch', NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    -- ── BÜ 15 (Kalteneck, km 20.174) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_15_5840', 'BÜ 15 km 20.174 Kalteneck',
         20.174, 20.174, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = landesstrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'landesstrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = lzg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'lzg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '15', 15, 'Kalteneck',
        false, 20.174,
        50, 50,
        NULL, NULL,
        400, 'mittel', NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    -- ── BÜ 16 (–, km 20.585) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_16_5840', 'BÜ 16 km 20.585',
         20.585, 20.585, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '16', 16, NULL,
        true, 20.585,
        50, 50,
        10.0, 10.0,
        400, 'gering', 'Gebäude',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        20.310, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        20.860, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 10.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 10.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 10.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 10.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE16 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE16', 'BUE4N_RI_BUE16',
         20.310, 20.310, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE16 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE16', 'BUE4N_GERI_BUE16',
         20.860, 20.860, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 17 (–, km 21.114) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_17_5840', 'BÜ 17 km 21.114',
         21.114, 21.114, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '17', 17, NULL,
        true, 21.114,
        50, 50,
        5.0, 5.0,
        400, 'gering', 'Vegetation',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        20.839, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        21.389, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE17 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE17', 'BUE4N_RI_BUE17',
         20.839, 20.839, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE17 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE17', 'BUE4N_GERI_BUE17',
         21.389, 21.389, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 18 (–, km 21.397) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_18_5840', 'BÜ 18 km 21.397',
         21.397, 21.397, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '18', 18, NULL,
        false, 21.397,
        50, 50,
        8.0, 9.0,
        400, 'gering', 'Vegetation',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        21.162, 21.032,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        21.632, 21.762,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 9.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 9.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 8.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 8.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 8.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 8.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 9.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 9.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE18 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE18', 'BUE4F_RI_BUE18',
         21.032, 21.032, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE18 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE18', 'BUE4N_RI_BUE18',
         21.162, 21.162, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE18 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE18', 'BUE4F_GERI_BUE18',
         21.762, 21.762, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE18 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE18', 'BUE4N_GERI_BUE18',
         21.632, 21.632, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 19 (–, km 22.278) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_19_5840', 'BÜ 19 km 22.278',
         22.278, 22.278, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '19', 19, NULL,
        false, 22.278,
        50, 50,
        8.0, 8.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        22.053, 21.933,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        22.503, 22.623,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE19 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE19', 'BUE4F_RI_BUE19',
         21.933, 21.933, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE19 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE19', 'BUE4N_RI_BUE19',
         22.053, 22.053, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE19 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE19', 'BUE4F_GERI_BUE19',
         22.623, 22.623, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE19 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE19', 'BUE4N_GERI_BUE19',
         22.503, 22.503, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 20 (–, km 22.929) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_20_5840', 'BÜ 20 km 22.929',
         22.929, 22.929, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '20', 20, NULL,
        true, 22.929,
        50, 50,
        7.0, 7.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        22.654, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        23.168, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 5,
            239.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            239.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE20 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE20', 'BUE4N_RI_BUE20',
         22.654, 22.654, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE20 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE20', 'BUE4N_GERI_BUE20',
         23.168, 23.168, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 21 (–, km 23.716) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_21_5840', 'BÜ 21 km 23.716',
         23.716, 23.716, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '21', 21, NULL,
        true, 23.716,
        50, 50,
        6.0, 6.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        23.441, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        23.991, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE21 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE21', 'BUE4N_RI_BUE21',
         23.441, 23.441, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE21 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE21', 'BUE4N_GERI_BUE21',
         23.991, 23.991, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 22 (Fürsteneck, km 24.366) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_22_5840', 'BÜ 22 km 24.366 Fürsteneck',
         24.366, 24.366, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = gemeindestrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'gemeindestrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = lzg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'lzg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '22', 22, 'Fürsteneck',
        false, 24.366,
        50, 50,
        NULL, NULL,
        400, 'gering', NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    -- ── BÜ 23 (St 2321 Fürsteneck, km 24.385) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_23_5840', 'BÜ 23 km 24.385 St 2321 Fürsteneck',
         24.385, 24.385, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = landesstrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'landesstrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = lzg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'lzg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '23', 23, 'St 2321 Fürsteneck',
        false, 24.385,
        50, 50,
        NULL, NULL,
        400, 'mittel', NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    -- ── BÜ 24 (Kr PA 17, km 25.041) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_24_5840', 'BÜ 24 km 25.041 Kr PA 17',
         25.041, 25.041, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = kreisstrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'kreisstrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '24', 24, 'Kr PA 17',
        false, 25.041,
        25, 10,
        8.0, 8.0,
        400, 'mittel', NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        25,
        24.620, 25,
        24.920, 25,
        25.031, 50,
        24.955, 24.920,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        10,
        25.460, 10,
        25.080, 10,
        25.051, 50,
        25.067, 25.080,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 8.0, 10,
            115.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 8.0, 20,
            80.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 8.0, 10,
            45.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 8.0, 20,
            32.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 8.0, 10,
            45.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 8.0, 20,
            32.0, 'strasse', NOW(), NOW());

    -- Signal LF6_RI_BUE24 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_RI_BUE24', 'LF6_RI_BUE24',
         24.620, 24.620, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 25, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_RI_BUE24 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_RI_BUE24', 'LF7_RI_BUE24',
         24.920, 24.920, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 25, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_RI_BUE24 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_RI_BUE24', 'LF7NAH_RI_BUE24',
         25.031, 25.031, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_RI_BUE24 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE24', 'BUE4F_RI_BUE24',
         24.920, 24.920, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE24 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE24', 'BUE4N_RI_BUE24',
         24.955, 24.955, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal LF6_GERI_BUE24 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_GERI_BUE24', 'LF6_GERI_BUE24',
         25.460, 25.460, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_GERI_BUE24 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_GERI_BUE24', 'LF7_GERI_BUE24',
         25.080, 25.080, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_GERI_BUE24 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_GERI_BUE24', 'LF7NAH_GERI_BUE24',
         25.051, 25.051, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_GERI_BUE24 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE24', 'BUE4F_GERI_BUE24',
         25.080, 25.080, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE24 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE24', 'BUE4N_GERI_BUE24',
         25.067, 25.067, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 25 (–, km 26.958) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_25_5840', 'BÜ 25 km 26.958',
         26.958, 26.958, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '25', 25, NULL,
        true, 26.958,
        50, 50,
        6.0, 6.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        26.683, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        27.233, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE25 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE25', 'BUE4N_RI_BUE25',
         26.683, 26.683, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE25 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE25', 'BUE4N_GERI_BUE25',
         27.233, 27.233, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 26 (–, km 27.780) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_26_5840', 'BÜ 26 km 27.780',
         27.780, 27.780, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '26', 26, NULL,
        false, 27.780,
        50, 50,
        14.0, 21.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        27.495, 27.315,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        28.065, 28.245,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 21.0, 5,
            405.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 21.0, 10,
            255.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 14.0, 5,
            465.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 14.0, 10,
            285.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 14.0, 5,
            465.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 14.0, 10,
            285.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 21.0, 5,
            405.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 21.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE26 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE26', 'BUE4F_RI_BUE26',
         27.315, 27.315, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE26 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE26', 'BUE4N_RI_BUE26',
         27.495, 27.495, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE26 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE26', 'BUE4F_GERI_BUE26',
         28.245, 28.245, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE26 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE26', 'BUE4N_GERI_BUE26',
         28.065, 28.065, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 27 (Neuhausmühle, km 28.119) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_27_5840', 'BÜ 27 km 28.119 Neuhausmühle',
         28.119, 28.119, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = gemeindestrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'gemeindestrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '27', 27, 'Neuhausmühle',
        false, 28.119,
        30, 15,
        7.0, 7.0,
        400, 'gering', 'Gebäude/Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        30,
        27.719, 30,
        27.979, 30,
        28.109, 50,
        28.014, 27.979,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        15,
        28.541, 15,
        28.181, 15,
        28.129, 50,
        28.162, 28.181,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 10,
            135.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 7.0, 20,
            100.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 10,
            67.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 7.0, 20,
            48.0, 'strasse', NOW(), NOW());

    -- Signal LF6_RI_BUE27 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_RI_BUE27', 'LF6_RI_BUE27',
         27.719, 27.719, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 30, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_RI_BUE27 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_RI_BUE27', 'LF7_RI_BUE27',
         27.979, 27.979, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 30, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_RI_BUE27 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_RI_BUE27', 'LF7NAH_RI_BUE27',
         28.109, 28.109, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_RI_BUE27 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE27', 'BUE4F_RI_BUE27',
         27.979, 27.979, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE27 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE27', 'BUE4N_RI_BUE27',
         28.014, 28.014, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal LF6_GERI_BUE27 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_GERI_BUE27', 'LF6_GERI_BUE27',
         28.541, 28.541, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 15, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_GERI_BUE27 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_GERI_BUE27', 'LF7_GERI_BUE27',
         28.181, 28.181, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 15, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_GERI_BUE27 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_GERI_BUE27', 'LF7NAH_GERI_BUE27',
         28.129, 28.129, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_GERI_BUE27 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE27', 'BUE4F_GERI_BUE27',
         28.181, 28.181, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE27 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE27', 'BUE4N_GERI_BUE27',
         28.162, 28.162, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 28 (–, km 28.554) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_28_5840', 'BÜ 28 km 28.554',
         28.554, 28.554, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '28', 28, NULL,
        true, 28.554,
        50, 50,
        6.0, 6.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        28.279, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        28.829, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE28 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE28', 'BUE4N_RI_BUE28',
         28.279, 28.279, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE28 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE28', 'BUE4N_GERI_BUE28',
         28.829, 28.829, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 29 (Kläranlage Röhrnbach, km 29.001) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_29_5840', 'BÜ 29 km 29.001 Kläranlage Röhrnbach',
         29.001, 29.001, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = gemeindestrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'gemeindestrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '29', 29, 'Kläranlage Röhrnbach',
        false, 29.001,
        50, 10,
        6.0, 6.0,
        400, 'gering', 'Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        28.846, 28.786,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        10,
        29.424, 10,
        29.044, 10,
        29.011, 50,
        29.032, 29.044,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 6.0, 10,
            215.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 6.0, 20,
            155.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 6.0, 10,
            43.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 6.0, 20,
            31.0, 'strasse', NOW(), NOW());

    -- Signal BUE4F_RI_BUE29 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE29', 'BUE4F_RI_BUE29',
         28.786, 28.786, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE29 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE29', 'BUE4N_RI_BUE29',
         28.846, 28.846, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal LF6_GERI_BUE29 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_GERI_BUE29', 'LF6_GERI_BUE29',
         29.424, 29.424, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_GERI_BUE29 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_GERI_BUE29', 'LF7_GERI_BUE29',
         29.044, 29.044, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_GERI_BUE29 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_GERI_BUE29', 'LF7NAH_GERI_BUE29',
         29.011, 29.011, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_GERI_BUE29 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE29', 'BUE4F_GERI_BUE29',
         29.044, 29.044, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE29 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE29', 'BUE4N_GERI_BUE29',
         29.032, 29.032, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 30 (–, km 29.982) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_30_5840', 'BÜ 30 km 29.982',
         29.982, 29.982, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '30', 30, NULL,
        false, 29.982,
        50, 50,
        14.0, 21.0,
        400, 'gering', 'Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        29.697, 29.517,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        30.267, 30.447,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 21.0, 5,
            405.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 21.0, 10,
            255.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 14.0, 5,
            465.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 14.0, 10,
            285.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 14.0, 5,
            465.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 14.0, 10,
            285.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 21.0, 5,
            405.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 21.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE30 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE30', 'BUE4F_RI_BUE30',
         29.517, 29.517, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE30 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE30', 'BUE4N_RI_BUE30',
         29.697, 29.697, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE30 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE30', 'BUE4F_GERI_BUE30',
         30.447, 30.447, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE30 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE30', 'BUE4N_GERI_BUE30',
         30.267, 30.267, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 31 (–, km 30.089) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_31_5840', 'BÜ 31 km 30.089',
         30.089, 30.089, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = fussweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'fussweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = sonstige
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'sonstige', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '31', 31, NULL,
        false, 30.089,
        50, 50,
        5.2, 5.2,
        400, 'gering', NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, 30.014,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    -- Signal BUE4F_RI_BUE31 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE31', 'BUE4F_RI_BUE31',
         30.014, 30.014, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 32 (Röhrnbach, km 30.763) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_32_5840', 'BÜ 32 km 30.763 Röhrnbach',
         30.763, 30.763, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = kreisstrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'kreisstrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = lzg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'lzg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '32', 32, 'Röhrnbach',
        false, 30.763,
        50, 50,
        NULL, NULL,
        400, 'mittel', NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    -- ── BÜ 33 (–, km 31.070) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_33_5840', 'BÜ 33 km 31.070',
         31.070, 31.070, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '33', 33, NULL,
        true, 31.070,
        50, 50,
        7.0, 7.0,
        400, 'gering', 'Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        30.795, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        31.345, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE33 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE33', 'BUE4N_RI_BUE33',
         30.795, 30.795, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE33 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE33', 'BUE4N_GERI_BUE33',
         31.345, 31.345, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 34 (–, km 31.229) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_34_5840', 'BÜ 34 km 31.229',
         31.229, 31.229, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '34', 34, NULL,
        false, 31.229,
        50, 50,
        10.0, 8.0,
        400, 'gering', 'Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        30.994, 30.864,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        31.464, 31.594,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 8.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 8.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 10.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 10.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 10.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 10.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 8.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 8.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE34 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE34', 'BUE4F_RI_BUE34',
         30.864, 30.864, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE34 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE34', 'BUE4N_RI_BUE34',
         30.994, 30.994, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE34 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE34', 'BUE4F_GERI_BUE34',
         31.594, 31.594, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE34 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE34', 'BUE4N_GERI_BUE34',
         31.464, 31.464, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 35 (–, km 32.770) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_35_5840', 'BÜ 35 km 32.770',
         32.770, 32.770, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '35', 35, NULL,
        true, 32.770,
        50, 50,
        5.0, 5.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        32.495, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        33.045, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE35 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE35', 'BUE4N_RI_BUE35',
         32.495, 32.495, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE35 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE35', 'BUE4N_GERI_BUE35',
         33.045, 33.045, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 36 (–, km 33.233) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_36_5840', 'BÜ 36 km 33.233',
         33.233, 33.233, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '36', 36, NULL,
        false, 33.233,
        50, 50,
        10.0, 7.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        32.998, 32.868,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        33.468, 33.598,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 7.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 10.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 10.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 10.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 10.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 7.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE36 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE36', 'BUE4F_RI_BUE36',
         32.868, 32.868, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE36 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE36', 'BUE4N_RI_BUE36',
         32.998, 32.998, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE36 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE36', 'BUE4F_GERI_BUE36',
         33.598, 33.598, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE36 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE36', 'BUE4N_GERI_BUE36',
         33.468, 33.468, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 37 (–, km 33.668) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_37_5840', 'BÜ 37 km 33.668',
         33.668, 33.668, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '37', 37, NULL,
        true, 33.668,
        50, 50,
        7.0, 7.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        33.393, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        33.943, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE37 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE37', 'BUE4N_RI_BUE37',
         33.393, 33.393, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE37 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE37', 'BUE4N_GERI_BUE37',
         33.943, 33.943, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 38 (–, km 33.955) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_38_5840', 'BÜ 38 km 33.955',
         33.955, 33.955, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '38', 38, NULL,
        false, 33.955,
        50, 50,
        7.0, 7.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        33.730, 33.610,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        34.180, 34.300,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 7.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 7.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 7.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 7.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE38 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE38', 'BUE4F_RI_BUE38',
         33.610, 33.610, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE38 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE38', 'BUE4N_RI_BUE38',
         33.730, 33.730, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE38 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE38', 'BUE4F_GERI_BUE38',
         34.300, 34.300, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE38 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE38', 'BUE4N_GERI_BUE38',
         34.180, 34.180, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 39 (–, km 34.288) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_39_5840', 'BÜ 39 km 34.288',
         34.288, 34.288, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '39', 39, NULL,
        true, 34.288,
        50, 50,
        5.0, 5.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        34.013, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        34.563, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE39 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE39', 'BUE4N_RI_BUE39',
         34.013, 34.013, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE39 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE39', 'BUE4N_GERI_BUE39',
         34.563, 34.563, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 40 (–, km 34.515) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_40_5840', 'BÜ 40 km 34.515',
         34.515, 34.515, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '40', 40, NULL,
        false, 34.515,
        50, 50,
        8.0, 8.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        34.290, 34.170,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        34.740, 34.860,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE40 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE40', 'BUE4F_RI_BUE40',
         34.170, 34.170, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE40 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE40', 'BUE4N_RI_BUE40',
         34.290, 34.290, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE40 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE40', 'BUE4F_GERI_BUE40',
         34.860, 34.860, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE40 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE40', 'BUE4N_GERI_BUE40',
         34.740, 34.740, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 41 (–, km 35.132) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_41_5840', 'BÜ 41 km 35.132',
         35.132, 35.132, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '41', 41, NULL,
        false, 35.132,
        50, 50,
        11.0, 8.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        34.887, 34.747,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        35.377, 35.517,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 8.0, 5,
            385.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 8.0, 10,
            245.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 11.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 11.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 11.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 11.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 8.0, 5,
            385.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 8.0, 10,
            245.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE41 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE41', 'BUE4F_RI_BUE41',
         34.747, 34.747, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE41 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE41', 'BUE4N_RI_BUE41',
         34.887, 34.887, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE41 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE41', 'BUE4F_GERI_BUE41',
         35.517, 35.517, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE41 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE41', 'BUE4N_GERI_BUE41',
         35.377, 35.377, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 42 (–, km 35.440) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_42_5840', 'BÜ 42 km 35.440',
         35.440, 35.440, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '42', 42, NULL,
        false, 35.440,
        50, 50,
        10.0, 10.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        35.205, 35.075,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        35.675, 35.805,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 10.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 10.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 10.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 10.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 10.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 10.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 10.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 10.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE42 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE42', 'BUE4F_RI_BUE42',
         35.075, 35.075, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE42 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE42', 'BUE4N_RI_BUE42',
         35.205, 35.205, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE42 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE42', 'BUE4F_GERI_BUE42',
         35.805, 35.805, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE42 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE42', 'BUE4N_GERI_BUE42',
         35.675, 35.675, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 43 (–, km 35.802) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_43_5840', 'BÜ 43 km 35.802',
         35.802, 35.802, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '43', 43, NULL,
        false, 35.802,
        50, 50,
        10.0, 7.0,
        400, 'gering', 'Haus/Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        35.567, 35.437,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        36.037, 36.167,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 7.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 10.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 10.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 10.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 10.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 7.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE43 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE43', 'BUE4F_RI_BUE43',
         35.437, 35.437, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE43 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE43', 'BUE4N_RI_BUE43',
         35.567, 35.567, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE43 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE43', 'BUE4F_GERI_BUE43',
         36.167, 36.167, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE43 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE43', 'BUE4N_GERI_BUE43',
         36.037, 36.037, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 44 (–, km 35.870) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_44_5840', 'BÜ 44 km 35.870',
         35.870, 35.870, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '44', 44, NULL,
        true, 35.870,
        50, 50,
        7.0, 7.0,
        400, 'gering', 'Haus/Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        35.595, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        36.145, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE44 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE44', 'BUE4N_RI_BUE44',
         35.595, 35.595, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE44 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE44', 'BUE4N_GERI_BUE44',
         36.145, 36.145, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 45 (–, km 36.935) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_45_5840', 'BÜ 45 km 36.935',
         36.935, 36.935, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '45', 45, NULL,
        false, 36.935,
        50, 50,
        9.0, 11.0,
        400, 'gering', NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        36.690, 36.550,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        37.180, 37.320,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 11.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 11.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 9.0, 5,
            385.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 9.0, 10,
            245.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 9.0, 5,
            385.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 9.0, 10,
            245.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 11.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 11.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE45 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE45', 'BUE4F_RI_BUE45',
         36.550, 36.550, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE45 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE45', 'BUE4N_RI_BUE45',
         36.690, 36.690, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE45 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE45', 'BUE4F_GERI_BUE45',
         37.320, 37.320, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE45 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE45', 'BUE4N_GERI_BUE45',
         37.180, 37.180, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 46 (–, km 37.068) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_46_5840', 'BÜ 46 km 37.068',
         37.068, 37.068, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '46', 46, NULL,
        true, 37.068,
        50, 50,
        5.0, 5.0,
        400, 'gering', 'Vegetation',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        36.793, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        37.343, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE46 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE46', 'BUE4N_RI_BUE46',
         36.793, 36.793, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE46 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE46', 'BUE4N_GERI_BUE46',
         37.343, 37.343, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 47 (Schiefweg, km 37.165) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_47_5840', 'BÜ 47 km 37.165 Schiefweg',
         37.165, 37.165, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = gemeindestrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'gemeindestrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '47', 47, 'Schiefweg',
        false, 37.165,
        50, 50,
        NULL, NULL,
        400, 'mittel', 'Bäume/Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    -- ── BÜ 48 (Bahnhofstraße, km 38.050) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_48_5840', 'BÜ 48 km 38.050 Bahnhofstraße',
         38.050, 38.050, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = gemeindestrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'gemeindestrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = schranken
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'schranken', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '48', 48, 'Bahnhofstraße',
        false, 38.050,
        50, 50,
        NULL, NULL,
        400, 'mittel', NULL,
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    -- ── BÜ 49 (Richardsreut, km 38.560) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_49_5840', 'BÜ 49 km 38.560 Richardsreut',
         38.560, 38.560, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = gemeindestrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'gemeindestrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '49', 49, 'Richardsreut',
        false, 38.560,
        25, 5,
        10.0, 10.0,
        400, 'mittel', 'Gebäude/Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        25,
        38.124, 25,
        38.444, 25,
        38.550, 50,
        38.479, 38.444,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        5,
        38.968, 5,
        38.588, 5,
        38.570, 50,
        38.581, 38.588,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 10.0, 10,
            120.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 10.0, 20,
            85.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 10.0, 10,
            120.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 10.0, 20,
            85.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 10.0, 10,
            95.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 10.0, 20,
            70.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 10.0, 10,
            24.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 10.0, 20,
            17.0, 'strasse', NOW(), NOW());

    -- Signal LF6_RI_BUE49 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_RI_BUE49', 'LF6_RI_BUE49',
         38.124, 38.124, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 25, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_RI_BUE49 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_RI_BUE49', 'LF7_RI_BUE49',
         38.444, 38.444, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 25, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_RI_BUE49 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_RI_BUE49', 'LF7NAH_RI_BUE49',
         38.550, 38.550, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_RI_BUE49 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE49', 'BUE4F_RI_BUE49',
         38.444, 38.444, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE49 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE49', 'BUE4N_RI_BUE49',
         38.479, 38.479, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal LF6_GERI_BUE49 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_GERI_BUE49', 'LF6_GERI_BUE49',
         38.968, 38.968, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 5, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_GERI_BUE49 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_GERI_BUE49', 'LF7_GERI_BUE49',
         38.588, 38.588, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 5, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_GERI_BUE49 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_GERI_BUE49', 'LF7NAH_GERI_BUE49',
         38.570, 38.570, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_GERI_BUE49 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE49', 'BUE4F_GERI_BUE49',
         38.588, 38.588, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE49 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE49', 'BUE4N_GERI_BUE49',
         38.581, 38.581, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 50 (Manding Sägewerk, km 38.988) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_50_5840', 'BÜ 50 km 38.988 Manding Sägewerk',
         38.988, 38.988, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = gemeindestrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'gemeindestrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '50', 50, 'Manding Sägewerk',
        false, 38.988,
        10, 30,
        7.0, 7.0,
        400, 'mittel', 'Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        10,
        38.563, 10,
        38.943, 10,
        38.978, 50,
        38.956, 38.943,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        30,
        39.383, 30,
        39.123, 30,
        38.998, 50,
        39.088, 39.123,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 10,
            45.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 7.0, 20,
            32.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 10,
            45.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 7.0, 20,
            32.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 10,
            100.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 7.0, 20,
            135.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 10,
            100.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 7.0, 20,
            135.0, 'strasse', NOW(), NOW());

    -- Signal LF6_RI_BUE50 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_RI_BUE50', 'LF6_RI_BUE50',
         38.563, 38.563, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_RI_BUE50 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_RI_BUE50', 'LF7_RI_BUE50',
         38.943, 38.943, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_RI_BUE50 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_RI_BUE50', 'LF7NAH_RI_BUE50',
         38.978, 38.978, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_RI_BUE50 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE50', 'BUE4F_RI_BUE50',
         38.943, 38.943, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE50 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE50', 'BUE4N_RI_BUE50',
         38.956, 38.956, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal LF6_GERI_BUE50 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_GERI_BUE50', 'LF6_GERI_BUE50',
         39.383, 39.383, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 30, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_GERI_BUE50 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_GERI_BUE50', 'LF7_GERI_BUE50',
         39.123, 39.123, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 30, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_GERI_BUE50 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_GERI_BUE50', 'LF7NAH_GERI_BUE50',
         38.998, 38.998, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_GERI_BUE50 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE50', 'BUE4F_GERI_BUE50',
         39.123, 39.123, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE50 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE50', 'BUE4N_GERI_BUE50',
         39.088, 39.088, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 51 (–, km 39.354) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_51_5840', 'BÜ 51 km 39.354',
         39.354, 39.354, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '51', 51, NULL,
        true, 39.354,
        50, 50,
        6.0, 6.0,
        400, 'gering', 'Vegetation',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        39.079, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        39.629, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE51 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE51', 'BUE4N_RI_BUE51',
         39.079, 39.079, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE51 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE51', 'BUE4N_GERI_BUE51',
         39.629, 39.629, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 52 (–, km 39.590) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_52_5840', 'BÜ 52 km 39.590',
         39.590, 39.590, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '52', 52, NULL,
        true, 39.590,
        50, 50,
        5.2, 5.2,
        400, 'gering', 'Vegetation',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        39.515, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        39.665, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 5.2, 5,
            75.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 5.2, 5,
            75.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 5.2, 5,
            75.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 5.2, 5,
            75.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE52 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE52', 'BUE4N_RI_BUE52',
         39.515, 39.515, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE52 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE52', 'BUE4N_GERI_BUE52',
         39.665, 39.665, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 53 (Mayersäge, km 39.870) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_53_5840', 'BÜ 53 km 39.870 Mayersäge',
         39.870, 39.870, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = gemeindestrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'gemeindestrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '53', 53, 'Mayersäge',
        false, 39.870,
        50, 50,
        NULL, NULL,
        400, 'mittel', 'Gebäude',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    -- ── BÜ 54 (–, km 40.111) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_54_5840', 'BÜ 54 km 40.111',
         40.111, 40.111, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '54', 54, NULL,
        false, 40.111,
        50, 50,
        7.0, 10.0,
        400, 'gering', 'Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        39.876, 39.746,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        40.346, 40.476,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 10.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 10.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 7.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 7.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 10.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 10.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE54 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE54', 'BUE4F_RI_BUE54',
         39.746, 39.746, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE54 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE54', 'BUE4N_RI_BUE54',
         39.876, 39.876, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE54 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE54', 'BUE4F_GERI_BUE54',
         40.476, 40.476, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE54 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE54', 'BUE4N_GERI_BUE54',
         40.346, 40.346, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 55 (–, km 40.796) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_55_5840', 'BÜ 55 km 40.796',
         40.796, 40.796, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '55', 55, NULL,
        false, 40.796,
        50, 50,
        9.0, 7.0,
        400, 'gering', 'Einschnitt/Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        40.561, 40.431,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        41.031, 41.161,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 7.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 9.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 9.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 9.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 9.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 7.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE55 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE55', 'BUE4F_RI_BUE55',
         40.431, 40.431, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE55 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE55', 'BUE4N_RI_BUE55',
         40.561, 40.561, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE55 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE55', 'BUE4F_GERI_BUE55',
         41.161, 41.161, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE55 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE55', 'BUE4N_GERI_BUE55',
         41.031, 41.031, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 56 (–, km 40.977) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_56_5840', 'BÜ 56 km 40.977',
         40.977, 40.977, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '56', 56, NULL,
        false, 40.977,
        50, 50,
        9.0, 7.0,
        400, 'gering', 'Einschnitt/Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        40.742, 40.612,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        41.212, 41.342,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 7.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 9.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 9.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 9.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 9.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 7.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE56 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE56', 'BUE4F_RI_BUE56',
         40.612, 40.612, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE56 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE56', 'BUE4N_RI_BUE56',
         40.742, 40.742, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE56 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE56', 'BUE4F_GERI_BUE56',
         41.342, 41.342, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE56 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE56', 'BUE4N_GERI_BUE56',
         41.212, 41.212, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 57 (–, km 41.324) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_57_5840', 'BÜ 57 km 41.324',
         41.324, 41.324, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '57', 57, NULL,
        false, 41.324,
        50, 50,
        9.0, 7.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        41.089, 40.959,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        41.559, 41.689,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 7.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 9.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 9.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 9.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 9.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 7.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE57 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE57', 'BUE4F_RI_BUE57',
         40.959, 40.959, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE57 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE57', 'BUE4N_RI_BUE57',
         41.089, 41.089, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE57 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE57', 'BUE4F_GERI_BUE57',
         41.689, 41.689, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE57 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE57', 'BUE4N_GERI_BUE57',
         41.559, 41.559, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 58 (Neuwotzmannsreut, km 41.635) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_58_5840', 'BÜ 58 km 41.635 Neuwotzmannsreut',
         41.635, 41.635, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = gemeindestrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'gemeindestrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '58', 58, 'Neuwotzmannsreut',
        false, 41.635,
        10, 25,
        7.0, 7.0,
        400, 'mittel', 'Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        10,
        41.210, 10,
        41.590, 10,
        41.625, 50,
        41.603, 41.590,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        25,
        42.070, 25,
        41.750, 25,
        41.645, 50,
        41.715, 41.750,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 10,
            45.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 7.0, 20,
            32.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 10,
            45.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 7.0, 20,
            32.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 10,
            115.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 7.0, 20,
            80.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 10,
            135.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 7.0, 20,
            100.0, 'strasse', NOW(), NOW());

    -- Signal LF6_RI_BUE58 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_RI_BUE58', 'LF6_RI_BUE58',
         41.210, 41.210, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_RI_BUE58 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_RI_BUE58', 'LF7_RI_BUE58',
         41.590, 41.590, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_RI_BUE58 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_RI_BUE58', 'LF7NAH_RI_BUE58',
         41.625, 41.625, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_RI_BUE58 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE58', 'BUE4F_RI_BUE58',
         41.590, 41.590, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE58 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE58', 'BUE4N_RI_BUE58',
         41.603, 41.603, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal LF6_GERI_BUE58 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_GERI_BUE58', 'LF6_GERI_BUE58',
         42.070, 42.070, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 25, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_GERI_BUE58 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_GERI_BUE58', 'LF7_GERI_BUE58',
         41.750, 41.750, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 25, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_GERI_BUE58 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_GERI_BUE58', 'LF7NAH_GERI_BUE58',
         41.645, 41.645, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_GERI_BUE58 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE58', 'BUE4F_GERI_BUE58',
         41.750, 41.750, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE58 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE58', 'BUE4N_GERI_BUE58',
         41.715, 41.715, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 59 (Weg nach Raffelsberg, km 42.312) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_59_5840', 'BÜ 59 km 42.312 Weg nach Raffelsberg',
         42.312, 42.312, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = gemeindestrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'gemeindestrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '59', 59, 'Weg nach Raffelsberg',
        false, 42.312,
        20, 30,
        7.0, 7.0,
        400, 'mittel', 'Vegetation',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        20,
        41.882, 20,
        42.222, 20,
        42.302, 50,
        42.247, 42.222,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        30,
        42.672, 30,
        42.412, 30,
        42.322, 50,
        42.447, 42.412,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 10,
            90.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 7.0, 20,
            65.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 10,
            90.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 7.0, 20,
            65.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 10,
            135.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 7.0, 20,
            100.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 10,
            180.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 7.0, 20,
            130.0, 'strasse', NOW(), NOW());

    -- Signal LF6_RI_BUE59 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_RI_BUE59', 'LF6_RI_BUE59',
         41.882, 41.882, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 20, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_RI_BUE59 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_RI_BUE59', 'LF7_RI_BUE59',
         42.222, 42.222, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 20, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_RI_BUE59 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_RI_BUE59', 'LF7NAH_RI_BUE59',
         42.302, 42.302, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_RI_BUE59 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE59', 'BUE4F_RI_BUE59',
         42.222, 42.222, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE59 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE59', 'BUE4N_RI_BUE59',
         42.247, 42.247, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal LF6_GERI_BUE59 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_GERI_BUE59', 'LF6_GERI_BUE59',
         42.672, 42.672, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 30, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_GERI_BUE59 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_GERI_BUE59', 'LF7_GERI_BUE59',
         42.412, 42.412, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 30, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_GERI_BUE59 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_GERI_BUE59', 'LF7NAH_GERI_BUE59',
         42.322, 42.322, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_GERI_BUE59 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE59', 'BUE4F_GERI_BUE59',
         42.412, 42.412, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE59 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE59', 'BUE4N_GERI_BUE59',
         42.447, 42.447, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 60 (–, km 42.749) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_60_5840', 'BÜ 60 km 42.749',
         42.749, 42.749, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '60', 60, NULL,
        true, 42.749,
        50, 50,
        6.0, 6.0,
        400, 'gering', 'Vegetation',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        42.474, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        43.024, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE60 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE60', 'BUE4N_RI_BUE60',
         42.474, 42.474, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE60 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE60', 'BUE4N_GERI_BUE60',
         43.024, 43.024, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 61 (Karlsbach Ortseinfahrt, km 43.097) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_61_5840', 'BÜ 61 km 43.097 Karlsbach Ortseinfahrt',
         43.097, 43.097, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = kreisstrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'kreisstrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '61', 61, 'Karlsbach Ortseinfahrt',
        false, 43.097,
        5, 20,
        7.0, 10.0,
        400, 'mittel', 'Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        5,
        42.693, 5,
        43.073, 5,
        43.087, 50,
        43.080, 43.073,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        20,
        43.572, 20,
        43.192, 20,
        43.107, 50,
        43.167, 43.192,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 10.0, 10,
            45.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 10.0, 20,
            32.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 10,
            24.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 7.0, 20,
            17.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 10,
            95.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 7.0, 20,
            70.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 10.0, 10,
            95.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 10.0, 20,
            70.0, 'strasse', NOW(), NOW());

    -- Signal LF6_RI_BUE61 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_RI_BUE61', 'LF6_RI_BUE61',
         42.693, 42.693, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 5, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_RI_BUE61 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_RI_BUE61', 'LF7_RI_BUE61',
         43.073, 43.073, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 5, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_RI_BUE61 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_RI_BUE61', 'LF7NAH_RI_BUE61',
         43.087, 43.087, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_RI_BUE61 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE61', 'BUE4F_RI_BUE61',
         43.073, 43.073, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE61 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE61', 'BUE4N_RI_BUE61',
         43.080, 43.080, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal LF6_GERI_BUE61 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_GERI_BUE61', 'LF6_GERI_BUE61',
         43.572, 43.572, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 20, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_GERI_BUE61 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_GERI_BUE61', 'LF7_GERI_BUE61',
         43.192, 43.192, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 20, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_GERI_BUE61 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_GERI_BUE61', 'LF7NAH_GERI_BUE61',
         43.107, 43.107, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_GERI_BUE61 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE61', 'BUE4F_GERI_BUE61',
         43.192, 43.192, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE61 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE61', 'BUE4N_GERI_BUE61',
         43.167, 43.167, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 62 (–, km 43.308) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_62_5840', 'BÜ 62 km 43.308',
         43.308, 43.308, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '62', 62, NULL,
        true, 43.308,
        50, 50,
        8.0, 8.0,
        400, 'gering', 'Vegetation',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        43.033, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        43.583, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 8.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 8.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 8.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 8.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE62 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE62', 'BUE4N_RI_BUE62',
         43.033, 43.033, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE62 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE62', 'BUE4N_GERI_BUE62',
         43.583, 43.583, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 63 (–, km 43.355) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_63_5840', 'BÜ 63 km 43.355',
         43.355, 43.355, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '63', 63, NULL,
        true, 43.355,
        50, 50,
        5.0, 5.0,
        400, 'gering', 'Vegetation',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        43.085, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        43.630, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE63 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE63', 'BUE4N_RI_BUE63',
         43.085, 43.085, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE63 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE63', 'BUE4N_GERI_BUE63',
         43.630, 43.630, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 64 (–, km 43.472) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_64_5840', 'BÜ 64 km 43.472',
         43.472, 43.472, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '64', 64, NULL,
        true, 43.472,
        50, 50,
        5.0, 5.0,
        400, 'gering', 'Vegetation',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        43.197, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        43.747, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE64 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE64', 'BUE4N_RI_BUE64',
         43.197, 43.197, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE64 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE64', 'BUE4N_GERI_BUE64',
         43.747, 43.747, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 65 (–, km 43.612) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_65_5840', 'BÜ 65 km 43.612',
         43.612, 43.612, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '65', 65, NULL,
        true, 43.612,
        50, 50,
        8.0, 8.0,
        400, 'gering', 'Vegetation',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        43.337, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        43.887, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 8.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 8.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 8.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 8.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE65 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE65', 'BUE4N_RI_BUE65',
         43.337, 43.337, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE65 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE65', 'BUE4N_GERI_BUE65',
         43.887, 43.887, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 66 (Karlsbach Ortsausfahrt, km 43.834) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_66_5840', 'BÜ 66 km 43.834 Karlsbach Ortsausfahrt',
         43.834, 43.834, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = gemeindestrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'gemeindestrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '66', 66, 'Karlsbach Ortsausfahrt',
        false, 43.834,
        10, 10,
        10.0, 7.0,
        400, 'mittel', 'Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        10,
        43.407, 10,
        43.787, 10,
        43.824, 50,
        43.801, 43.787,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        10,
        44.261, 10,
        43.881, 10,
        43.844, 50,
        43.867, 43.881,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 10,
            47.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 7.0, 20,
            33.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 10.0, 10,
            45.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 10.0, 20,
            32.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 10.0, 10,
            45.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 10.0, 20,
            32.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 10,
            47.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 7.0, 20,
            33.0, 'strasse', NOW(), NOW());

    -- Signal LF6_RI_BUE66 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_RI_BUE66', 'LF6_RI_BUE66',
         43.407, 43.407, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_RI_BUE66 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_RI_BUE66', 'LF7_RI_BUE66',
         43.787, 43.787, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_RI_BUE66 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_RI_BUE66', 'LF7NAH_RI_BUE66',
         43.824, 43.824, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_RI_BUE66 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE66', 'BUE4F_RI_BUE66',
         43.787, 43.787, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE66 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE66', 'BUE4N_RI_BUE66',
         43.801, 43.801, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal LF6_GERI_BUE66 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_GERI_BUE66', 'LF6_GERI_BUE66',
         44.261, 44.261, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_GERI_BUE66 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_GERI_BUE66', 'LF7_GERI_BUE66',
         43.881, 43.881, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_GERI_BUE66 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_GERI_BUE66', 'LF7NAH_GERI_BUE66',
         43.844, 43.844, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_GERI_BUE66 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE66', 'BUE4F_GERI_BUE66',
         43.881, 43.881, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE66 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE66', 'BUE4N_GERI_BUE66',
         43.867, 43.867, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 67 (–, km 44.321) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_67_5840', 'BÜ 67 km 44.321',
         44.321, 44.321, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '67', 67, NULL,
        true, 44.321,
        50, 50,
        5.0, 5.0,
        400, 'gering', 'Vegetation',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        44.046, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        44.596, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE67 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE67', 'BUE4N_RI_BUE67',
         44.046, 44.046, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE67 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE67', 'BUE4N_GERI_BUE67',
         44.596, 44.596, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 68 (Werenain Einfahrt Süd, km 44.598) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_68_5840', 'BÜ 68 km 44.598 Werenain Einfahrt Süd',
         44.598, 44.598, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = gemeindestrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'gemeindestrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '68', 68, 'Werenain Einfahrt Süd',
        false, 44.598,
        20, 50,
        16.0, 13.0,
        400, 'mittel', 'Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        20,
        44.153, 20,
        44.493, 20,
        44.588, 50,
        44.523, 44.493,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        44.778, 44.863,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 13.0, 10,
            105.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 13.0, 20,
            75.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 16.0, 10,
            105.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 16.0, 20,
            75.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 16.0, 10,
            265.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 16.0, 20,
            180.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 13.0, 10,
            265.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 13.0, 20,
            180.0, 'strasse', NOW(), NOW());

    -- Signal LF6_RI_BUE68 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_RI_BUE68', 'LF6_RI_BUE68',
         44.153, 44.153, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 20, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_RI_BUE68 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_RI_BUE68', 'LF7_RI_BUE68',
         44.493, 44.493, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 20, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_RI_BUE68 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_RI_BUE68', 'LF7NAH_RI_BUE68',
         44.588, 44.588, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_RI_BUE68 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE68', 'BUE4F_RI_BUE68',
         44.493, 44.493, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE68 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE68', 'BUE4N_RI_BUE68',
         44.523, 44.523, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE68 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE68', 'BUE4F_GERI_BUE68',
         44.863, 44.863, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE68 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE68', 'BUE4N_GERI_BUE68',
         44.778, 44.778, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 69 (–, km 44.694) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_69_5840', 'BÜ 69 km 44.694',
         44.694, 44.694, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '69', 69, NULL,
        true, 44.694,
        50, 50,
        7.0, 7.0,
        400, 'gering', 'Vegetation',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        NULL, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- ── BÜ 70 (–, km 44.898) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_70_5840', 'BÜ 70 km 44.898',
         44.898, 44.898, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '70', 70, NULL,
        false, 44.898,
        50, 50,
        8.0, 8.0,
        400, 'gering', 'Vegetation',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        44.673, 44.553,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        45.123, 45.243,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE70 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE70', 'BUE4F_RI_BUE70',
         44.553, 44.553, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE70 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE70', 'BUE4N_RI_BUE70',
         44.673, 44.673, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE70 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE70', 'BUE4F_GERI_BUE70',
         45.243, 45.243, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE70 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE70', 'BUE4N_GERI_BUE70',
         45.123, 45.123, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 71 (Werenain Ausfahrt Nord, km 45.128) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_71_5840', 'BÜ 71 km 45.128 Werenain Ausfahrt Nord',
         45.128, 45.128, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = gemeindestrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'gemeindestrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '71', 71, 'Werenain Ausfahrt Nord',
        false, 45.128,
        30, 10,
        6.5, 6.5,
        400, 'mittel', 'Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        30,
        44.653, 30,
        44.993, 30,
        45.118, 50,
        45.028, 44.993,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        10,
        45.553, 10,
        45.173, 10,
        45.138, 50,
        45.160, 45.173,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 6.5, 10,
            135.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 6.5, 20,
            100.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 6.5, 10,
            135.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 6.5, 20,
            100.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 6.5, 10,
            45.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 6.5, 20,
            32.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 6.5, 10,
            45.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 6.5, 20,
            32.0, 'strasse', NOW(), NOW());

    -- Signal LF6_RI_BUE71 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_RI_BUE71', 'LF6_RI_BUE71',
         44.653, 44.653, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 30, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_RI_BUE71 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_RI_BUE71', 'LF7_RI_BUE71',
         44.993, 44.993, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 30, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_RI_BUE71 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_RI_BUE71', 'LF7NAH_RI_BUE71',
         45.118, 45.118, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_RI_BUE71 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE71', 'BUE4F_RI_BUE71',
         44.993, 44.993, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE71 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE71', 'BUE4N_RI_BUE71',
         45.028, 45.028, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal LF6_GERI_BUE71 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_GERI_BUE71', 'LF6_GERI_BUE71',
         45.553, 45.553, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_GERI_BUE71 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_GERI_BUE71', 'LF7_GERI_BUE71',
         45.173, 45.173, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_GERI_BUE71 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_GERI_BUE71', 'LF7NAH_GERI_BUE71',
         45.138, 45.138, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_GERI_BUE71 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE71', 'BUE4F_GERI_BUE71',
         45.173, 45.173, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE71 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE71', 'BUE4N_GERI_BUE71',
         45.160, 45.160, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 72 (–, km 45.808) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_72_5840', 'BÜ 72 km 45.808',
         45.808, 45.808, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '72', 72, NULL,
        true, 45.808,
        50, 50,
        6.0, 6.0,
        400, 'gering', 'Vegetation',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        45.533, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        46.083, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE72 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE72', 'BUE4N_RI_BUE72',
         45.533, 45.533, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE72 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE72', 'BUE4N_GERI_BUE72',
         46.083, 46.083, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 73 (–, km 46.034) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_73_5840', 'BÜ 73 km 46.034',
         46.034, 46.034, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '73', 73, NULL,
        true, 46.034,
        50, 50,
        6.0, 6.0,
        400, 'gering', 'Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        45.759, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        46.309, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE73 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE73', 'BUE4N_RI_BUE73',
         45.759, 45.759, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE73 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE73', 'BUE4N_GERI_BUE73',
         46.309, 46.309, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 74 (–, km 46.254) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_74_5840', 'BÜ 74 km 46.254',
         46.254, 46.254, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '74', 74, NULL,
        true, 46.254,
        50, 50,
        5.0, 5.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        45.979, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        46.529, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE74 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE74', 'BUE4N_RI_BUE74',
         45.979, 45.979, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE74 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE74', 'BUE4N_GERI_BUE74',
         46.529, 46.529, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 75 (–, km 46.404) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_75_5840', 'BÜ 75 km 46.404',
         46.404, 46.404, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '75', 75, NULL,
        false, 46.404,
        50, 50,
        8.0, 8.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        46.179, 46.059,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        46.629, 46.749,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE75 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE75', 'BUE4F_RI_BUE75',
         46.059, 46.059, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE75 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE75', 'BUE4N_RI_BUE75',
         46.179, 46.179, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE75 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE75', 'BUE4F_GERI_BUE75',
         46.749, 46.749, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE75 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE75', 'BUE4N_GERI_BUE75',
         46.629, 46.629, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 76 (–, km 46.760) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_76_5840', 'BÜ 76 km 46.760',
         46.760, 46.760, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '76', 76, NULL,
        false, 46.760,
        50, 50,
        7.0, 7.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        46.535, 46.415,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        46.985, 47.105,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 7.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 7.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 7.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 7.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE76 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE76', 'BUE4F_RI_BUE76',
         46.415, 46.415, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE76 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE76', 'BUE4N_RI_BUE76',
         46.535, 46.535, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE76 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE76', 'BUE4F_GERI_BUE76',
         47.105, 47.105, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE76 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE76', 'BUE4N_GERI_BUE76',
         46.985, 46.985, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 77 (Grillaberg, km 46.953) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_77_5840', 'BÜ 77 km 46.953 Grillaberg',
         46.953, 46.953, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = gemeindestrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'gemeindestrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '77', 77, 'Grillaberg',
        false, 46.953,
        50, 50,
        5.0, 5.0,
        400, 'mittel', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        46.808, 46.728,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        47.078, 47.158,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 5.0, 10,
            215.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 5.0, 50,
            135.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 5.0, 10,
            215.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 5.0, 50,
            135.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 5.0, 10,
            215.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 5.0, 50,
            135.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 5.0, 10,
            215.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 5.0, 50,
            135.0, 'strasse', NOW(), NOW());

    -- Signal BUE4F_RI_BUE77 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE77', 'BUE4F_RI_BUE77',
         46.728, 46.728, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE77 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE77', 'BUE4N_RI_BUE77',
         46.808, 46.808, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE77 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE77', 'BUE4F_GERI_BUE77',
         47.158, 47.158, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE77 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE77', 'BUE4N_GERI_BUE77',
         47.078, 47.078, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 78 (–, km 47.270) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_78_5840', 'BÜ 78 km 47.270',
         47.270, 47.270, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '78', 78, NULL,
        true, 47.270,
        50, 50,
        5.0, 5.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        46.995, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        47.545, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE78 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE78', 'BUE4N_RI_BUE78',
         46.995, 46.995, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE78 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE78', 'BUE4N_GERI_BUE78',
         47.545, 47.545, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 79 (–, km 47.424) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_79_5840', 'BÜ 79 km 47.424',
         47.424, 47.424, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '79', 79, NULL,
        true, 47.424,
        50, 50,
        7.0, 7.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        47.149, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        47.699, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE79 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE79', 'BUE4N_RI_BUE79',
         47.149, 47.149, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE79 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE79', 'BUE4N_GERI_BUE79',
         47.699, 47.699, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 80 (–, km 47.590) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_80_5840', 'BÜ 80 km 47.590',
         47.590, 47.590, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '80', 80, NULL,
        false, 47.590,
        50, 50,
        8.0, 10.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        47.355, 47.225,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        47.825, 47.955,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 10.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 10.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 8.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 8.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 8.0, 5,
            365.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 8.0, 10,
            235.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 10.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 10.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE80 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE80', 'BUE4F_RI_BUE80',
         47.225, 47.225, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE80 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE80', 'BUE4N_RI_BUE80',
         47.355, 47.355, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE80 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE80', 'BUE4F_GERI_BUE80',
         47.955, 47.955, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE80 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE80', 'BUE4N_GERI_BUE80',
         47.825, 47.825, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 81 (–, km 47.747) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_81_5840', 'BÜ 81 km 47.747',
         47.747, 47.747, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '81', 81, NULL,
        true, 47.747,
        50, 50,
        5.0, 5.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        47.472, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        48.022, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE81 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE81', 'BUE4N_RI_BUE81',
         47.472, 47.472, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE81 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE81', 'BUE4N_GERI_BUE81',
         48.022, 48.022, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 82 (–, km 48.133) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_82_5840', 'BÜ 82 km 48.133',
         48.133, 48.133, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '82', 82, NULL,
        true, 48.133,
        50, 50,
        6.0, 6.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        47.858, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        48.408, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE82 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE82', 'BUE4N_RI_BUE82',
         47.858, 47.858, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE82 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE82', 'BUE4N_GERI_BUE82',
         48.408, 48.408, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 83 (–, km 48.246) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_83_5840', 'BÜ 83 km 48.246',
         48.246, 48.246, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '83', 83, NULL,
        true, 48.246,
        50, 50,
        6.0, 6.0,
        400, 'gering', 'Wald',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        47.971, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        48.521, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 6.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE83 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE83', 'BUE4N_RI_BUE83',
         47.971, 47.971, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE83 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE83', 'BUE4N_GERI_BUE83',
         48.521, 48.521, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 84 (–, km 48.561) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_84_5840', 'BÜ 84 km 48.561',
         48.561, 48.561, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '84', 84, NULL,
        true, 48.561,
        50, 50,
        5.0, 5.0,
        400, 'gering', 'Vegetation',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        48.286, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        48.836, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 5.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE84 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE84', 'BUE4N_RI_BUE84',
         48.286, 48.286, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE84 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE84', 'BUE4N_GERI_BUE84',
         48.836, 48.836, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 85 (–, km 48.907) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_85_5840', 'BÜ 85 km 48.907',
         48.907, 48.907, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = privatweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'privatweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '85', 85, NULL,
        true, 48.907,
        50, 50,
        7.0, 7.0,
        400, 'gering', 'Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        48.632, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        49.182, NULL,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 5,
            275.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4N_RI_BUE85 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE85', 'BUE4N_RI_BUE85',
         48.632, 48.632, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE85 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE85', 'BUE4N_GERI_BUE85',
         49.182, 49.182, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 86 (–, km 49.208) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_86_5840', 'BÜ 86 km 49.208',
         49.208, 49.208, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = feldweg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'feldweg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '86', 86, NULL,
        false, 49.208,
        50, 20,
        8.0, 8.0,
        400, 'gering', 'Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        50,
        NULL, 50,
        NULL, 50,
        NULL, 50,
        48.983, 48.863,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        20,
        NULL, 20,
        NULL, 20,
        NULL, 50,
        49.298, 49.348,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 8.0, 5,
            345.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 8.0, 10,
            225.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 8.0, 5,
            140.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 8.0, 10,
            90.0, 'privatweg', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 8.0, 5,
            140.0, 'privatweg', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 8.0, 10,
            90.0, 'privatweg', NOW(), NOW());

    -- Signal BUE4F_RI_BUE86 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE86', 'BUE4F_RI_BUE86',
         48.863, 48.863, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE86 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE86', 'BUE4N_RI_BUE86',
         48.983, 48.983, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4F_GERI_BUE86 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE86', 'BUE4F_GERI_BUE86',
         49.348, 49.348, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE86 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE86', 'BUE4N_GERI_BUE86',
         49.298, 49.298, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- ── BÜ 87 (Freyung Einfahrt, km 49.375) ──────────

    INSERT INTO inf_elements
        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lc_type_id, 'BUE_87_5840', 'BÜ 87 km 49.375 Freyung Einfahrt',
         49.375, 49.375, 'operational', NOW(), NOW())
    RETURNING id INTO v_bue_elem_id;

    -- EAV: road_type = gemeindestrasse
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_road_type_attr_id, 'gemeindestrasse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- EAV: technical_security = ntg
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_bue_elem_id, v_tech_sec_attr_id, 'ntg', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    INSERT INTO inf_level_crossings (
        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,
        is_private_way, km_position,
        veue_ri_kmh, veue_geri_kmh,
        blocking_distance_ldb_m, blocking_distance_rdb_m,
        braking_table_m, traffic_load_category, visibility_reason,
        is_active, created_at, updated_at)
    VALUES (
        2, v_line_id, v_bue_elem_id, '87', 87, 'Freyung Einfahrt',
        false, 49.375,
        10, 10,
        7.0, 7.0,
        400, 'mittel', 'Bahnhof/Einschnitt',
        true, NOW(), NOW())
    RETURNING id INTO v_lc_id;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'ri',
        10,
        48.950, 10,
        49.330, 10,
        49.365, 50,
        49.343, 49.330,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_results (
        inf_level_crossing_id, direction,
        veue_current_kmh,
        lf6_current_km, lf6_current_speed_kmh,
        lf7_current_km, lf7_current_speed_kmh,
        lf7_bue_current_km, lf7_bue_current_speed_kmh,
        bue4_near_current_km, bue4_far_current_km,
        created_at, updated_at)
    VALUES (
        v_lc_id, 'geri',
        10,
        49.462, 10,
        49.420, 10,
        49.385, 50,
        49.407, 49.420,
        NOW(), NOW())
    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET
        veue_current_kmh = EXCLUDED.veue_current_kmh,
        lf6_current_km = EXCLUDED.lf6_current_km,
        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,
        lf7_current_km = EXCLUDED.lf7_current_km,
        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,
        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,
        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,
        bue4_near_current_km = EXCLUDED.bue4_near_current_km,
        bue4_far_current_km = EXCLUDED.bue4_far_current_km;

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 0, 7.0, 10,
            45.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'I', 1, 7.0, 20,
            32.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 0, 7.0, 10,
            45.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'II', 1, 7.0, 20,
            32.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 0, 7.0, 10,
            45.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'III', 1, 7.0, 20,
            32.0, 'strasse', NOW(), NOW());

    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 0, 7.0, 10,
            45.0, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements
        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh,
         sa_ist_current_m, calculation_type, created_at, updated_at)
    VALUES (v_lc_id, 'IV', 1, 7.0, 20,
            32.0, 'strasse', NOW(), NOW());

    -- Signal LF6_RI_BUE87 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_RI_BUE87', 'LF6_RI_BUE87',
         48.950, 48.950, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_RI_BUE87 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_RI_BUE87', 'LF7_RI_BUE87',
         49.330, 49.330, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_RI_BUE87 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_RI_BUE87', 'LF7NAH_RI_BUE87',
         49.365, 49.365, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_RI_BUE87 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_RI_BUE87', 'BUE4F_RI_BUE87',
         49.330, 49.330, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_RI_BUE87 (ri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_RI_BUE87', 'BUE4N_RI_BUE87',
         49.343, 49.343, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'normal', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal LF6_GERI_BUE87 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf6_type_id, v_bue_elem_id, 'LF6_GERI_BUE87', 'LF6_GERI_BUE87',
         49.462, 49.462, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf6, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf6, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7_GERI_BUE87 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_type_id, v_bue_elem_id, 'LF7_GERI_BUE87', 'LF7_GERI_BUE87',
         49.420, 49.420, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7, 10, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal LF7NAH_GERI_BUE87 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_lf7_bue_type_id, v_bue_elem_id, 'LF7NAH_GERI_BUE87', 'LF7NAH_GERI_BUE87',
         49.385, 49.385, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_lf7bue, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)
    VALUES (v_sig_id, v_spd_attr_lf7bue, 50, NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;

    -- Signal BUE4F_GERI_BUE87 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4F_GERI_BUE87', 'BUE4F_GERI_BUE87',
         49.420, 49.420, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Signal BUE4N_GERI_BUE87 (geri)
    INSERT INTO inf_elements
        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
        (v_line_id, v_whistle_type_id, v_bue_elem_id, 'BUE4N_GERI_BUE87', 'BUE4N_GERI_BUE87',
         49.407, 49.407, 'operational', NOW(), NOW())
    RETURNING id INTO v_sig_id;
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_sig_id, v_dir_attr_whistle, 'reverse', NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

END $$;

COMMIT;

-- Import v2 complete: 87 Bahnübergänge auf Strecke 5840
