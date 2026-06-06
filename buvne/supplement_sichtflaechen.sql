\c railsky_evuzehnhausen;

BEGIN;

DO $$
DECLARE
  v_line_id  INT;
  v_lc_id    INT;
BEGIN
  SELECT id INTO v_line_id FROM inf_lines WHERE code = '5840' LIMIT 1;
  IF v_line_id IS NULL THEN RAISE EXCEPTION 'Line 5840 not found'; END IF;

  -- BÜ 1 km 3.395
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 3.395 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 2 km 6.056
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 6.056 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 3 km 6.369
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 6.369 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 255.0, 10.0, 50, 255.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 405.0, 10.0, 50, 405.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 405.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 255.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 255.0, 10.0, 50, 255.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 405.0, 10.0, 50, 405.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 405.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 255.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 4 km 6.809
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 6.809 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 5 km 7.015
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 7.015 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 6 km 8.707
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 8.707 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 7 km 9.020
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 9.020 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 10
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'ri';
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 20
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'geri';
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 16.0, NULL, 32.0, 10, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 1.0, 6.0, NULL, 45.0, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 16.0, NULL, 32.0, 10, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 1.0, 6.0, NULL, 45.0, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 16.0, 160.0, 16.0, 5, 65.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 1.0, 6.0, 225.0, 23.0, 5, 90.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 16.0, 160.0, 50.0, 10, 65.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 1.0, 6.0, 225.0, 50.0, 10, 90.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 20, 90.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 65.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 8 km 9.450
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 9.450 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 9 km 9.649
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 9.649 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 10 km 10.143
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 10.143 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 11 km 10.423
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 10.423 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 12 km 11.291
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 11.291 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 13 km 11.417
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 11.417 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 255.0, 10.0, 50, 255.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 405.0, 10.0, 50, 405.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 405.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 255.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 255.0, 10.0, 50, 255.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 405.0, 10.0, 50, 405.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 405.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 255.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 14 km 15.700
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 15.700 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 15 km 20.174
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 20.174 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 16 km 20.585
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 20.585 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 17 km 21.114
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 21.114 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 18 km 21.397
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 21.397 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 19 km 22.278
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 22.278 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 20 km 22.929
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 22.929 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 21 km 23.716
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 23.716 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 22 km 24.366
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 24.366 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 23 km 24.385
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 24.385 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 24 km 25.041
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 25.041 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 25
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'ri';
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 10
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'geri';
  END IF;

  -- BÜ 25 km 26.958
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 26.958 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 26 km 27.780
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 27.780 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 255.0, 10.0, 50, 255.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 405.0, 10.0, 50, 405.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 285.0, 10.0, 50, 285.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 465.0, 10.0, 50, 465.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 465.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 285.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 285.0, 10.0, 50, 285.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 465.0, 10.0, 50, 465.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 405.0, 10.0, 50, 405.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 465.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 285.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 27 km 28.119
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 28.119 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 30
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'ri';
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 15
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'geri';
  END IF;

  -- BÜ 28 km 28.554
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 28.554 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 29 km 29.001
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 29.001 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 10
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'geri';
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 16.0, 155.0, 155.0, 50, 155.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 1.0, 6.0, 215.0, 215.0, 50, 215.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 215.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 155.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 16.0, 155.0, 31.0, 10, 31.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 1.0, 6.0, 215.0, 43.0, 10, 43.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, NULL, NULL, NULL, NULL, 10, 43.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, NULL, NULL, NULL, NULL, NULL, 31.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 30 km 29.982
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 29.982 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 255.0, 10.0, 50, 255.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 405.0, 10.0, 50, 405.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 285.0, 10.0, 50, 285.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 465.0, 10.0, 50, 465.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 465.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 285.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 285.0, 10.0, 50, 285.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 465.0, 10.0, 50, 465.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 405.0, 10.0, 50, 405.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 465.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 285.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 31 km 30.089
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 30.089 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 32 km 30.763
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 30.763 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 33 km 31.070
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 31.070 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 34 km 31.229
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 31.229 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 235.0, 20.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 365.0, 20.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 20.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 20.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 35 km 32.770
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 32.770 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 36 km 33.233
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 33.233 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 37 km 33.668
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 33.668 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 38 km 33.955
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 33.955 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 39 km 34.288
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 34.288 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 40 km 34.515
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 34.515 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 41 km 35.132
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 35.132 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 245.0, 10.0, 50, 245.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 385.0, 10.0, 50, 385.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 385.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 245.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 245.0, 10.0, 50, 245.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 385.0, 10.0, 50, 385.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 385.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 245.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 42 km 35.440
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 35.440 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 43 km 35.802
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 35.802 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 44 km 35.870
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 35.870 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 45 km 36.935
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 36.935 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 245.0, 10.0, 50, 245.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 385.0, 10.0, 50, 385.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 385.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 245.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 245.0, 10.0, 50, 245.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 385.0, 10.0, 50, 385.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 385.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 245.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 46 km 37.068
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 37.068 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 47 km 37.165
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 37.165 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 16.0, 170.0, 34.0, 10, 34.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 1.0, 6.0, 245.0, 49.0, 10, 49.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 10, 49.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 34.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 16.0, 170.0, 70.0, 20, 70.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 1.0, 6.0, 245.0, 100.0, 20, 100.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, NULL, NULL, NULL, NULL, 20, 100.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, NULL, NULL, NULL, NULL, NULL, 70.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 48 km 38.050
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 38.050 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 49 km 38.560
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 38.560 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 25
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'ri';
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 5
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'geri';
  END IF;

  -- BÜ 50 km 38.988
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 38.988 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 10
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'ri';
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 30
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'geri';
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 16.0, NULL, 32.0, 10, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 1.0, 6.0, NULL, 45.0, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 16.0, NULL, 32.0, 10, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 1.0, 6.0, NULL, 45.0, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 16.0, NULL, 135.0, 30, 135.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 1.0, 6.0, NULL, 100.0, 30, 100.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 16.0, NULL, 135.0, 30, 135.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 1.0, 6.0, NULL, 100.0, 30, 100.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 30, 135.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 100.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 51 km 39.354
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 39.354 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 52 km 39.590
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 39.590 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 53 km 39.870
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 39.870 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 54 km 40.111
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 40.111 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 25.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 120.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 185.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 115.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 175.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 55 km 40.796
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 40.796 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 56 km 40.977
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 40.977 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 57 km 41.324
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 41.324 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 58 km 41.635
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 41.635 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 10
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'ri';
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 25
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'geri';
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 16.0, 160.0, 55.0, 10, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 1.0, 6.0, 225.0, 87.0, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 16.0, 160.0, 51.0, 10, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 1.0, 6.0, 225.0, 85.0, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 16.0, 160.0, 83.0, 25, 80.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 1.0, 6.0, 225.0, 115.0, 25, 115.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 16.0, 160.0, 120.0, 30, 100.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 1.0, 6.0, 225.0, 150.0, 30, 135.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 25, 115.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 80.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 59 km 42.312
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 42.312 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 20
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'ri';
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 30
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'geri';
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 16.0, 160.0, 65.0, 20, 65.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 1.0, 6.0, 225.0, 90.0, 20, 90.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 16.0, 160.0, 65.0, 20, 65.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 1.0, 6.0, 225.0, 90.0, 20, 90.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 20, 90.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 65.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 16.0, 160.0, 100.0, 30, 100.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 1.0, 6.0, 225.0, 135.0, 30, 135.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 16.0, 160.0, 150.0, 40, 130.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 1.0, 6.0, 225.0, 185.0, 40, 180.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 30, 100.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 135.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 60 km 42.749
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 42.749 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 61 km 43.097
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 43.097 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 5
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'ri';
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 20
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'geri';
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 16.0, 160.0, 32.0, 10, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 1.0, 6.0, 225.0, 45.0, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 16.0, 165.0, 17.0, 5, 17.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 1.0, 6.0, 235.0, 24.0, 5, 24.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 5, 24.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 17.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 16.0, 165.0, 17.0, 20, 70.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 1.0, 6.0, 235.0, 24.0, 20, 95.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 16.0, 160.0, 45.0, 20, 70.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 1.0, 6.0, 225.0, 48.0, 20, 95.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 20, 95.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 70.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 62 km 43.308
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 43.308 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 63 km 43.355
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 43.355 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 64 km 43.472
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 43.472 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 65 km 43.612
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 43.612 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 66 km 43.834
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 43.834 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 10
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'ri';
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 10
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'geri';
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 16.0, 165.0, 33.0, 10, 33.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 1.0, 6.0, 235.0, 47.0, 10, 47.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 16.0, 160.0, 33.0, 10, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 1.0, 6.0, 225.0, 47.0, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 10, 47.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 33.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 16.0, 160.0, 33.0, 10, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 1.0, 6.0, 225.0, 47.0, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 16.0, 165.0, 33.0, 10, 33.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 1.0, 6.0, 235.0, 47.0, 10, 47.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 10, 47.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 33.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 67 km 44.321
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 44.321 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 68 km 44.598
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 44.598 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 20
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'ri';
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 16.0, 180.0, 75.0, 20, 75.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 1.0, 6.0, 265.0, 105.0, 20, 105.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 16.0, 175.0, 75.0, 20, 75.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 1.0, 6.0, 255.0, 105.0, 20, 105.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 20, 105.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 75.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 16.0, 175.0, 180.0, 50, 180.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 1.0, 6.0, 255.0, 265.0, 50, 265.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 16.0, 180.0, 180.0, 50, 180.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 1.0, 6.0, 265.0, 265.0, 50, 265.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 265.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 180.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 69 km 44.694
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 44.694 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 70 km 44.898
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 44.898 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 71 km 45.128
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 45.128 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 30
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'ri';
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 10
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'geri';
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 16.0, 160.0, 100.0, 30, 100.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 1.0, 6.0, 225.0, 135.0, 30, 135.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 16.0, 160.0, 100.0, 30, 100.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 1.0, 6.0, 225.0, 135.0, 30, 135.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 30, 135.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 100.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 16.0, 160.0, 32.0, 10, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 1.0, 6.0, 225.0, 45.0, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 16.0, 160.0, 32.0, 10, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 1.0, 6.0, 225.0, 45.0, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 72 km 45.808
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 45.808 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 73 km 46.034
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 46.034 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 74 km 46.254
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 46.254 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 75 km 46.404
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 46.404 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 76 km 46.760
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 46.760 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 77 km 46.953
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 46.953 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 78 km 47.270
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 47.270 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 79 km 47.424
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 47.424 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 80 km 47.590
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 47.590 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 235.0, 10.0, 50, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 365.0, 10.0, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 50, 365.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 235.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 81 km 47.747
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 47.747 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 82 km 48.133
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 48.133 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 83 km 48.246
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 48.246 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 84 km 48.561
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 48.561 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 85 km 48.907
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 48.907 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
  END IF;

  -- BÜ 86 km 49.208
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 49.208 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 6.0, 225.0, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 0.0, 4.0, 345.0, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 6.0, NULL, 10.0, 50, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 0.0, 4.0, NULL, 10.0, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 50, 345.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 225.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 6.0, 225.0, 10.0, 20, 90.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 0.0, 4.0, 345.0, 10.0, 20, 140.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 6.0, 225.0, 10.0, 20, 90.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 0.0, 4.0, 345.0, 10.0, 20, 140.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 20, 140.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 90.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

  -- BÜ 87 km 49.375
  SELECT id INTO v_lc_id FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND km_position = 49.375 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 10
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'ri';
    UPDATE inf_level_crossing_sight_results
      SET lf6_current_speed_kmh = 10
      WHERE inf_level_crossing_id = v_lc_id AND direction = 'geri';
    DELETE FROM inf_level_crossing_sight_measurements WHERE inf_level_crossing_id = v_lc_id;
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 0, NULL, 1.0, 16.0, NULL, 32.0, 10, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'I', 1, NULL, 1.0, 6.0, NULL, 45.0, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 0, NULL, 1.0, 16.0, NULL, 32.0, 10, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 1, NULL, 1.0, 6.0, NULL, 45.0, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 2, NULL, NULL, NULL, NULL, NULL, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 3, NULL, NULL, NULL, NULL, NULL, NULL, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'II', 4, NULL, NULL, NULL, 50.0, NULL, NULL, NULL, 400.0, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 0, NULL, 1.0, 16.0, NULL, 32.0, 10, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'III', 1, NULL, 1.0, 6.0, NULL, 45.0, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 0, NULL, 1.0, 16.0, NULL, 32.0, 10, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 1, NULL, 1.0, 6.0, NULL, 45.0, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 2, NULL, NULL, NULL, NULL, NULL, 10, 45.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
    INSERT INTO inf_level_crossing_sight_measurements (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m, sa_soll_m, sa_ist_current_m, veue_current_kmh, erforderl_sa_current_m, sa_ist_improved_m, veue_improved_kmh, erforderl_sa_improved_m, calculation_type, created_at, updated_at) VALUES (v_lc_id, 'IV', 3, NULL, NULL, NULL, NULL, NULL, NULL, 32.0, NULL, NULL, NULL, 'strasse', NOW(), NOW());
  END IF;

END $$;

COMMIT;

SELECT 'sight_measurements' AS tbl, count(*) FROM inf_level_crossing_sight_measurements sm
  JOIN inf_level_crossings lc ON lc.id = sm.inf_level_crossing_id
  JOIN inf_lines l ON l.id = lc.inf_line_id WHERE l.code = '5840'
UNION ALL
SELECT 'lf6_speeds_set', count(*) FROM inf_level_crossing_sight_results sr
  JOIN inf_level_crossings lc ON lc.id = sr.inf_level_crossing_id
  JOIN inf_lines l ON l.id = lc.inf_line_id
  WHERE l.code = '5840' AND sr.lf6_current_speed_kmh IS NOT NULL;