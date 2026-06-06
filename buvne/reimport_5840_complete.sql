\c railsky_evuzehnhausen;

BEGIN;

-- ============================================================
-- 0. DELETE existing BÜ + signal data for line 5840
-- ============================================================
DO $$
DECLARE
  v_line_id INT;
BEGIN
  SELECT id INTO v_line_id FROM inf_lines WHERE code = '5840' LIMIT 1;
  IF v_line_id IS NULL THEN RAISE EXCEPTION 'Line 5840 not found'; END IF;

  -- Delete attribute values for BÜ-related signals
  DELETE FROM inf_element_attribute_values
  WHERE element_id IN (
    SELECT e.id FROM inf_elements e
    JOIN inf_element_types et ON e.element_type_id = et.id
    WHERE e.line_id = v_line_id
      AND et.code IN ('lf6_sign','lf7_sign','lf7_bue_sign','whistle_board')
  );

  -- Delete signal elements
  DELETE FROM inf_elements
  WHERE line_id = v_line_id
    AND element_type_id IN (
      SELECT id FROM inf_element_types
      WHERE code IN ('lf6_sign','lf7_sign','lf7_bue_sign','whistle_board')
    );

  -- Detach linked elements from level crossings (keep the regular BÜ inf_elements)
  UPDATE inf_level_crossings SET inf_element_id = NULL
  WHERE inf_line_id = v_line_id;

  -- Delete sight measurements (cascade via inf_level_crossing_id)
  DELETE FROM inf_level_crossing_sight_measurements
  WHERE inf_level_crossing_id IN (
    SELECT id FROM inf_level_crossings WHERE inf_line_id = v_line_id
  );

  -- Delete sight results (cascade via inf_level_crossing_id)
  DELETE FROM inf_level_crossing_sight_results
  WHERE inf_level_crossing_id IN (
    SELECT id FROM inf_level_crossings WHERE inf_line_id = v_line_id
  );

  -- Delete level crossings
  DELETE FROM inf_level_crossings WHERE inf_line_id = v_line_id;

END $$;

-- ============================================================
-- 1. Ensure element types exist
-- ============================================================
INSERT INTO inf_element_types (code,name_de,name_en,is_point_element,show_in_timetable,show_in_vzg,schematic_label_rotated,created_at,updated_at)
VALUES
  ('lf6_sign','Lf 6 – Anfangstafel','Lf 6 – Start board',true,false,false,true,NOW(),NOW()),
  ('lf7_sign','Lf 7 – Geschwindigkeitstafel','Lf 7 – Speed board',true,false,true,true,NOW(),NOW()),
  ('lf7_bue_sign','Lf 7 BÜ','Lf 7 Level Crossing',true,false,true,true,NOW(),NOW()),
  ('whistle_board','Bü 4 – Pfeiftafel','Bue 4 – Whistle board',true,false,false,true,NOW(),NOW())
ON CONFLICT (code) DO NOTHING;

-- ============================================================
-- 2. Ensure direction_validity attribute exists for signal types
-- ============================================================
DO $$
DECLARE
  v_enum_opts JSONB := '[{"value":"normal","label_de":"Normal (aufsteigend)","label_en":"Normal (ascending)"},{"value":"reverse","label_de":"Gegen (absteigend)","label_en":"Reverse (descending)"}]'::JSONB;
  v_type_id   INT;
BEGIN
  FOR v_type_id IN
    SELECT id FROM inf_element_types WHERE code IN ('lf6_sign','lf7_sign','lf7_bue_sign','whistle_board')
  LOOP
    INSERT INTO inf_element_type_attributes
      (element_type_id,attribute_code,label_de,label_en,data_type,is_required,is_system_attribute,enum_options,display_order,show_in_list,created_at,updated_at)
    VALUES
      (v_type_id,'direction_validity','Wirkrichtung','Direction Validity','enum',false,true,v_enum_opts,0,false,NOW(),NOW())
    ON CONFLICT DO NOTHING;
  END LOOP;
END $$;

-- ============================================================
-- 3. Insert level crossings + sight results + signals
-- ============================================================
DO $$
DECLARE
  v_line_id              INT;
  v_lc_id                INT;
  v_ri_id                INT;
  v_geri_id              INT;
  v_elem_id              INT;
  v_lf6_type_id          INT;
  v_lf7_type_id          INT;
  v_lf7bue_type_id       INT;
  v_wb_type_id           INT;
  v_dirval_lf6_attr_id   INT;
  v_dirval_lf7_attr_id   INT;
  v_dirval_lf7bue_attr_id INT;
  v_dirval_wb_attr_id    INT;
BEGIN
  SELECT id INTO v_line_id FROM inf_lines WHERE code = '5840' LIMIT 1;
  IF v_line_id IS NULL THEN RAISE EXCEPTION 'Line 5840 not found'; END IF;
  SELECT id INTO v_lf6_type_id     FROM inf_element_types WHERE code = 'lf6_sign'     LIMIT 1;
  SELECT id INTO v_lf7_type_id     FROM inf_element_types WHERE code = 'lf7_sign'     LIMIT 1;
  SELECT id INTO v_lf7bue_type_id  FROM inf_element_types WHERE code = 'lf7_bue_sign' LIMIT 1;
  SELECT id INTO v_wb_type_id      FROM inf_element_types WHERE code = 'whistle_board' LIMIT 1;
  SELECT id INTO v_dirval_lf6_attr_id    FROM inf_element_type_attributes WHERE element_type_id=v_lf6_type_id    AND attribute_code='direction_validity' LIMIT 1;
  SELECT id INTO v_dirval_lf7_attr_id    FROM inf_element_type_attributes WHERE element_type_id=v_lf7_type_id    AND attribute_code='direction_validity' LIMIT 1;
  SELECT id INTO v_dirval_lf7bue_attr_id FROM inf_element_type_attributes WHERE element_type_id=v_lf7bue_type_id AND attribute_code='direction_validity' LIMIT 1;
  SELECT id INTO v_dirval_wb_attr_id     FROM inf_element_type_attributes WHERE element_type_id=v_wb_type_id     AND attribute_code='direction_validity' LIMIT 1;

  -- BÜ 1 km 3.395
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,1,'Stelzlhof','gemeindestrasse',3.395,
          'lzg',false,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_geri_id;

  -- BÜ 2 km 6.056
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,2,NULL,'privatweg',6.056,
          'ntg',true,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,5.781,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,6.331,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE2','Bü 4 BÜ 2 Ri fern',5.781,5.781,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE2','Bü 4 BÜ 2 GeRi fern',6.331,6.331,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 3 km 6.369
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,3,NULL,'feldweg',6.369,
          'ntg',false,14.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,6.114,5.964,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,6.624,6.774,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE3','Bü 4 BÜ 3 Ri fern',5.964,5.964,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE3','Bü 4 BÜ 3 Ri nah',6.114,6.114,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE3','Bü 4 BÜ 3 GeRi fern',6.774,6.774,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE3','Bü 4 BÜ 3 GeRi nah',6.624,6.624,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 4 km 6.809
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,4,NULL,'feldweg',6.809,
          'ntg',false,8.0,8.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,6.584,6.464,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,7.034,7.154,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE4','Bü 4 BÜ 4 Ri fern',6.464,6.464,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE4','Bü 4 BÜ 4 Ri nah',6.584,6.584,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE4','Bü 4 BÜ 4 GeRi fern',7.154,7.154,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE4','Bü 4 BÜ 4 GeRi nah',7.034,7.034,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 5 km 7.015
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,5,NULL,'privatweg',7.015,
          'ntg',true,5.0,5.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,6.740,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,7.290,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE5','Bü 4 BÜ 5 Ri fern',6.740,6.740,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE5','Bü 4 BÜ 5 GeRi fern',7.290,7.290,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 6 km 8.707
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,6,NULL,'feldweg',8.707,
          'ntg',false,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,8.482,8.362,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,8.932,9.052,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE6','Bü 4 BÜ 6 Ri fern',8.362,8.362,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE6','Bü 4 BÜ 6 Ri nah',8.482,8.482,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE6','Bü 4 BÜ 6 GeRi fern',9.052,9.052,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE6','Bü 4 BÜ 6 GeRi nah',8.932,8.932,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 7 km 9.020
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,7,'Tiefenbach','gemeindestrasse',9.020,
          'ntg',false,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,8.595,8.975,8.988,8.975,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,9.490,9.110,9.085,9.110,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_RI_BUE7','Lf 6 BÜ 7 Ri',8.595,8.595,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_RI_BUE7','Lf 7 BÜ 7 Ri',8.975,8.975,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_RI_BUE7','Lf 7 BÜ 7 Ri (5m)',9.010,9.010,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE7','Bü 4 BÜ 7 Ri fern',8.975,8.975,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE7','Bü 4 BÜ 7 Ri nah',8.988,8.988,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_GERI_BUE7','Lf 6 BÜ 7 GeRi',9.490,9.490,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_GERI_BUE7','Lf 7 BÜ 7 GeRi',9.110,9.110,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_GERI_BUE7','Lf 7 BÜ 7 GeRi (5m)',9.030,9.030,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE7','Bü 4 BÜ 7 GeRi fern',9.110,9.110,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE7','Bü 4 BÜ 7 GeRi nah',9.085,9.085,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 8 km 9.450
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,8,NULL,'privatweg',9.450,
          'ntg',true,5.0,5.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,9.175,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,9.725,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE8','Bü 4 BÜ 8 Ri fern',9.175,9.175,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE8','Bü 4 BÜ 8 GeRi fern',9.725,9.725,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 9 km 9.649
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,9,NULL,'privatweg',9.649,
          'ntg',true,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,9.374,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,9.924,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE9','Bü 4 BÜ 9 Ri fern',9.374,9.374,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE9','Bü 4 BÜ 9 GeRi fern',9.924,9.924,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 10 km 10.143
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,10,NULL,'feldweg',10.143,
          'ntg',false,8.0,8.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,9.918,9.798,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,10.368,10.488,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE10','Bü 4 BÜ 10 Ri fern',9.798,9.798,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE10','Bü 4 BÜ 10 Ri nah',9.918,9.918,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE10','Bü 4 BÜ 10 GeRi fern',10.488,10.488,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE10','Bü 4 BÜ 10 GeRi nah',10.368,10.368,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 11 km 10.423
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,11,NULL,'feldweg',10.423,
          'ntg',false,8.0,8.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,10.198,10.078,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,10.648,10.768,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE11','Bü 4 BÜ 11 Ri fern',10.078,10.078,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE11','Bü 4 BÜ 11 Ri nah',10.198,10.198,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE11','Bü 4 BÜ 11 GeRi fern',10.768,10.768,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE11','Bü 4 BÜ 11 GeRi nah',10.648,10.648,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 12 km 11.291
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,12,NULL,'privatweg',11.291,
          'ntg',true,5.0,5.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,11.016,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,11.566,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE12','Bü 4 BÜ 12 Ri fern',11.016,11.016,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE12','Bü 4 BÜ 12 GeRi fern',11.566,11.566,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 13 km 11.417
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,13,NULL,'feldweg',11.417,
          'ntg',false,13.0,8.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,11.162,11.012,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,11.672,11.822,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE13','Bü 4 BÜ 13 Ri fern',11.012,11.012,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE13','Bü 4 BÜ 13 Ri nah',11.162,11.162,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE13','Bü 4 BÜ 13 GeRi fern',11.822,11.822,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE13','Bü 4 BÜ 13 GeRi nah',11.672,11.672,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 14 km 15.700
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,14,'Fischhaus','landesstrasse',15.700,
          'halbschranken',false,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_geri_id;

  -- BÜ 15 km 20.174
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,15,'Kalteneck','landesstrasse',20.174,
          'lzg',false,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_geri_id;

  -- BÜ 16 km 20.585
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,16,NULL,'privatweg',20.585,
          'ntg',true,10.0,10.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,20.310,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,20.860,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE16','Bü 4 BÜ 16 Ri fern',20.310,20.310,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE16','Bü 4 BÜ 16 GeRi fern',20.860,20.860,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 17 km 21.114
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,17,NULL,'privatweg',21.114,
          'ntg',true,5.0,5.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,20.839,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,21.389,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE17','Bü 4 BÜ 17 Ri fern',20.839,20.839,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE17','Bü 4 BÜ 17 GeRi fern',21.389,21.389,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 18 km 21.397
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,18,NULL,'feldweg',21.397,
          'ntg',false,8.0,9.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,21.162,21.032,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,21.632,21.762,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE18','Bü 4 BÜ 18 Ri fern',21.032,21.032,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE18','Bü 4 BÜ 18 Ri nah',21.162,21.162,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE18','Bü 4 BÜ 18 GeRi fern',21.762,21.762,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE18','Bü 4 BÜ 18 GeRi nah',21.632,21.632,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 19 km 22.278
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,19,NULL,'feldweg',22.278,
          'ntg',false,8.0,8.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,22.053,21.933,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,22.503,22.623,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE19','Bü 4 BÜ 19 Ri fern',21.933,21.933,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE19','Bü 4 BÜ 19 Ri nah',22.053,22.053,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE19','Bü 4 BÜ 19 GeRi fern',22.623,22.623,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE19','Bü 4 BÜ 19 GeRi nah',22.503,22.503,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 20 km 22.929
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,20,NULL,'privatweg',22.929,
          'ntg',true,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,22.654,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,23.168,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE20','Bü 4 BÜ 20 Ri fern',22.654,22.654,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE20','Bü 4 BÜ 20 GeRi fern',23.168,23.168,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 21 km 23.716
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,21,NULL,'privatweg',23.716,
          'ntg',true,6.0,6.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,23.441,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,23.991,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE21','Bü 4 BÜ 21 Ri fern',23.441,23.441,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE21','Bü 4 BÜ 21 GeRi fern',23.991,23.991,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 22 km 24.366
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,22,'Fürsteneck','gemeindestrasse',24.366,
          'lzg',false,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_geri_id;

  -- BÜ 23 km 24.385
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,23,'St 2321 Fürsteneck','landesstrasse',24.385,
          'lzg',false,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_geri_id;

  -- BÜ 24 km 25.041
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,24,'Kr PA 17','kreisstrasse',25.041,
          'ntg',false,8.0,8.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,24.620,24.920,24.955,24.920,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,25.460,25.080,25.067,25.080,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_RI_BUE24','Lf 6 BÜ 24 Ri',24.620,24.620,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_RI_BUE24','Lf 7 BÜ 24 Ri',24.920,24.920,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_RI_BUE24','Lf 7 BÜ 24 Ri (5m)',25.025,25.025,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE24','Bü 4 BÜ 24 Ri fern',24.920,24.920,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE24','Bü 4 BÜ 24 Ri nah',24.955,24.955,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_GERI_BUE24','Lf 6 BÜ 24 GeRi',25.460,25.460,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_GERI_BUE24','Lf 7 BÜ 24 GeRi',25.080,25.080,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_GERI_BUE24','Lf 7 BÜ 24 GeRi (5m)',25.045,25.045,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE24','Bü 4 BÜ 24 GeRi fern',25.080,25.080,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE24','Bü 4 BÜ 24 GeRi nah',25.067,25.067,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 25 km 26.958
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,25,NULL,'privatweg',26.958,
          'ntg',true,6.0,6.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,26.683,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,27.233,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE25','Bü 4 BÜ 25 Ri fern',26.683,26.683,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE25','Bü 4 BÜ 25 GeRi fern',27.233,27.233,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 26 km 27.780
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,26,NULL,'feldweg',27.780,
          'ntg',false,14.0,21.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,27.495,27.315,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,28.065,28.245,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE26','Bü 4 BÜ 26 Ri fern',27.315,27.315,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE26','Bü 4 BÜ 26 Ri nah',27.495,27.495,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE26','Bü 4 BÜ 26 GeRi fern',28.245,28.245,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE26','Bü 4 BÜ 26 GeRi nah',28.065,28.065,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 27 km 28.119
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,27,'Neuhausmühle','gemeindestrasse',28.119,
          'ntg',false,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,27.719,27.979,28.014,27.979,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,28.541,28.181,28.162,28.181,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_RI_BUE27','Lf 6 BÜ 27 Ri',27.719,27.719,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_RI_BUE27','Lf 7 BÜ 27 Ri',27.979,27.979,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_RI_BUE27','Lf 7 BÜ 27 Ri (5m)',28.104,28.104,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE27','Bü 4 BÜ 27 Ri fern',27.979,27.979,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE27','Bü 4 BÜ 27 Ri nah',28.014,28.014,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_GERI_BUE27','Lf 6 BÜ 27 GeRi',28.541,28.541,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_GERI_BUE27','Lf 7 BÜ 27 GeRi',28.181,28.181,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_GERI_BUE27','Lf 7 BÜ 27 GeRi (5m)',28.124,28.124,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE27','Bü 4 BÜ 27 GeRi fern',28.181,28.181,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE27','Bü 4 BÜ 27 GeRi nah',28.162,28.162,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 28 km 28.554
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,28,NULL,'privatweg',28.554,
          'ntg',true,6.0,6.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,28.279,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,28.829,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE28','Bü 4 BÜ 28 Ri fern',28.279,28.279,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE28','Bü 4 BÜ 28 GeRi fern',28.829,28.829,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 29 km 29.001
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,29,'Kläranlage Röhrnbach','gemeindestrasse',29.001,
          'ntg',false,6.0,6.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,28.846,28.786,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,29.424,29.044,29.032,29.044,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE29','Bü 4 BÜ 29 Ri fern',28.786,28.786,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE29','Bü 4 BÜ 29 Ri nah',28.846,28.846,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_GERI_BUE29','Lf 6 BÜ 29 GeRi',29.424,29.424,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_GERI_BUE29','Lf 7 BÜ 29 GeRi',29.044,29.044,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_GERI_BUE29','Lf 7 BÜ 29 GeRi (5m)',29.011,29.011,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE29','Bü 4 BÜ 29 GeRi fern',29.044,29.044,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE29','Bü 4 BÜ 29 GeRi nah',29.032,29.032,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 30 km 29.982
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,30,NULL,'feldweg',29.982,
          'ntg',false,14.0,21.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,29.697,29.517,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,30.267,30.447,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE30','Bü 4 BÜ 30 Ri fern',29.517,29.517,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE30','Bü 4 BÜ 30 Ri nah',29.697,29.697,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE30','Bü 4 BÜ 30 GeRi fern',30.447,30.447,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE30','Bü 4 BÜ 30 GeRi nah',30.267,30.267,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 31 km 30.089
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,31,NULL,'fussweg',30.089,
          'sonstige',false,5.2,5.2,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_geri_id;

  -- BÜ 32 km 30.763
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,32,'Röhrnbach','kreisstrasse',30.763,
          'lzg',false,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_geri_id;

  -- BÜ 33 km 31.070
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,33,NULL,'privatweg',31.070,
          'ntg',true,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,30.795,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,31.345,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE33','Bü 4 BÜ 33 Ri fern',30.795,30.795,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE33','Bü 4 BÜ 33 GeRi fern',31.345,31.345,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 34 km 31.229
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,34,NULL,'feldweg',31.229,
          'ntg',false,10.0,8.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,30.994,30.864,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,31.464,31.594,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE34','Bü 4 BÜ 34 Ri fern',30.864,30.864,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE34','Bü 4 BÜ 34 Ri nah',30.994,30.994,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE34','Bü 4 BÜ 34 GeRi fern',31.594,31.594,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE34','Bü 4 BÜ 34 GeRi nah',31.464,31.464,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 35 km 32.770
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,35,NULL,'privatweg',32.770,
          'ntg',true,5.0,5.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,32.495,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,33.045,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE35','Bü 4 BÜ 35 Ri fern',32.495,32.495,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE35','Bü 4 BÜ 35 GeRi fern',33.045,33.045,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 36 km 33.233
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,36,NULL,'feldweg',33.233,
          'ntg',false,10.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,32.998,32.868,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,33.468,33.598,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE36','Bü 4 BÜ 36 Ri fern',32.868,32.868,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE36','Bü 4 BÜ 36 Ri nah',32.998,32.998,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE36','Bü 4 BÜ 36 GeRi fern',33.598,33.598,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE36','Bü 4 BÜ 36 GeRi nah',33.468,33.468,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 37 km 33.668
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,37,NULL,'privatweg',33.668,
          'ntg',true,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,33.393,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,33.943,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE37','Bü 4 BÜ 37 Ri fern',33.393,33.393,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE37','Bü 4 BÜ 37 GeRi fern',33.943,33.943,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 38 km 33.955
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,38,NULL,'feldweg',33.955,
          'ntg',false,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,33.730,33.610,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,34.180,34.300,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE38','Bü 4 BÜ 38 Ri fern',33.610,33.610,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE38','Bü 4 BÜ 38 Ri nah',33.730,33.730,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE38','Bü 4 BÜ 38 GeRi fern',34.300,34.300,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE38','Bü 4 BÜ 38 GeRi nah',34.180,34.180,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 39 km 34.288
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,39,NULL,'privatweg',34.288,
          'ntg',true,5.0,5.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,34.013,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,34.563,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE39','Bü 4 BÜ 39 Ri fern',34.013,34.013,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE39','Bü 4 BÜ 39 GeRi fern',34.563,34.563,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 40 km 34.515
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,40,NULL,'feldweg',34.515,
          'ntg',false,8.0,8.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,34.290,34.170,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,34.740,34.860,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE40','Bü 4 BÜ 40 Ri fern',34.170,34.170,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE40','Bü 4 BÜ 40 Ri nah',34.290,34.290,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE40','Bü 4 BÜ 40 GeRi fern',34.860,34.860,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE40','Bü 4 BÜ 40 GeRi nah',34.740,34.740,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 41 km 35.132
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,41,NULL,'feldweg',35.132,
          'ntg',false,11.0,8.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,34.887,34.747,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,35.377,35.517,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE41','Bü 4 BÜ 41 Ri fern',34.747,34.747,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE41','Bü 4 BÜ 41 Ri nah',34.887,34.887,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE41','Bü 4 BÜ 41 GeRi fern',35.517,35.517,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE41','Bü 4 BÜ 41 GeRi nah',35.377,35.377,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 42 km 35.440
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,42,NULL,'feldweg',35.440,
          'ntg',false,10.0,10.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,35.205,35.075,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,35.675,35.805,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE42','Bü 4 BÜ 42 Ri fern',35.075,35.075,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE42','Bü 4 BÜ 42 Ri nah',35.205,35.205,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE42','Bü 4 BÜ 42 GeRi fern',35.805,35.805,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE42','Bü 4 BÜ 42 GeRi nah',35.675,35.675,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 43 km 35.802
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,43,NULL,'feldweg',35.802,
          'ntg',false,10.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,35.567,35.437,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,36.037,36.167,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE43','Bü 4 BÜ 43 Ri fern',35.437,35.437,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE43','Bü 4 BÜ 43 Ri nah',35.567,35.567,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE43','Bü 4 BÜ 43 GeRi fern',36.167,36.167,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE43','Bü 4 BÜ 43 GeRi nah',36.037,36.037,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 44 km 35.870
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,44,NULL,'privatweg',35.870,
          'ntg',true,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,35.595,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,36.145,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE44','Bü 4 BÜ 44 Ri fern',35.595,35.595,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE44','Bü 4 BÜ 44 GeRi fern',36.145,36.145,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 45 km 36.935
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,45,NULL,'feldweg',36.935,
          'ntg',false,9.0,11.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,36.690,36.550,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,37.180,37.320,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE45','Bü 4 BÜ 45 Ri fern',36.550,36.550,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE45','Bü 4 BÜ 45 Ri nah',36.690,36.690,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE45','Bü 4 BÜ 45 GeRi fern',37.320,37.320,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE45','Bü 4 BÜ 45 GeRi nah',37.180,37.180,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 46 km 37.068
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,46,NULL,'privatweg',37.068,
          'ntg',true,5.0,5.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,36.793,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,37.343,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE46','Bü 4 BÜ 46 Ri fern',36.793,36.793,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE46','Bü 4 BÜ 46 GeRi fern',37.343,37.343,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 47 km 37.165
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,47,'Schiefweg','gemeindestrasse',37.165,
          'ntg',false,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,36.736,37.116,37.131,37.116,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,37.605,37.265,37.235,37.265,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_RI_BUE47','Lf 6 BÜ 47 Ri',36.736,36.736,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_RI_BUE47','Lf 7 BÜ 47 Ri',37.116,37.116,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_RI_BUE47','Lf 7 BÜ 47 Ri (5m)',37.155,37.155,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE47','Bü 4 BÜ 47 Ri fern',37.116,37.116,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE47','Bü 4 BÜ 47 Ri nah',37.131,37.131,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_GERI_BUE47','Lf 6 BÜ 47 GeRi',37.605,37.605,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_GERI_BUE47','Lf 7 BÜ 47 GeRi',37.265,37.265,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_GERI_BUE47','Lf 7 BÜ 47 GeRi (5m)',37.175,37.175,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE47','Bü 4 BÜ 47 GeRi fern',37.265,37.265,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE47','Bü 4 BÜ 47 GeRi nah',37.235,37.235,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 48 km 38.050
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,48,'Bahnhofstraße','gemeindestrasse',38.050,
          'schranken',false,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_geri_id;

  -- BÜ 49 km 38.560
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,49,'Richardsreut','gemeindestrasse',38.560,
          'ntg',false,10.0,10.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,38.124,38.444,38.479,38.444,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,38.968,38.588,38.581,38.588,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_RI_BUE49','Lf 6 BÜ 49 Ri',38.124,38.124,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_RI_BUE49','Lf 7 BÜ 49 Ri',38.444,38.444,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_RI_BUE49','Lf 7 BÜ 49 Ri (5m)',38.555,38.555,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE49','Bü 4 BÜ 49 Ri fern',38.444,38.444,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE49','Bü 4 BÜ 49 Ri nah',38.479,38.479,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_GERI_BUE49','Lf 6 BÜ 49 GeRi',38.968,38.968,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_GERI_BUE49','Lf 7 BÜ 49 GeRi',38.588,38.588,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_GERI_BUE49','Lf 7 BÜ 49 GeRi (5m)',38.573,38.573,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE49','Bü 4 BÜ 49 GeRi fern',38.588,38.588,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE49','Bü 4 BÜ 49 GeRi nah',38.581,38.581,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 50 km 38.988
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,50,'Manding Sägewerk','gemeindestrasse',38.988,
          'ntg',false,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,38.563,38.943,38.956,38.943,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,39.383,39.123,39.088,39.123,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_RI_BUE50','Lf 6 BÜ 50 Ri',38.563,38.563,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_RI_BUE50','Lf 7 BÜ 50 Ri',38.943,38.943,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_RI_BUE50','Lf 7 BÜ 50 Ri (5m)',38.980,38.980,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE50','Bü 4 BÜ 50 Ri fern',38.943,38.943,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE50','Bü 4 BÜ 50 Ri nah',38.956,38.956,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_GERI_BUE50','Lf 6 BÜ 50 GeRi',39.383,39.383,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_GERI_BUE50','Lf 7 BÜ 50 GeRi',39.123,39.123,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_GERI_BUE50','Lf 7 BÜ 50 GeRi (5m)',38.996,38.996,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE50','Bü 4 BÜ 50 GeRi fern',39.123,39.123,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE50','Bü 4 BÜ 50 GeRi nah',39.088,39.088,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 51 km 39.354
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,51,NULL,'privatweg',39.354,
          'ntg',true,6.0,6.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,39.079,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,39.629,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE51','Bü 4 BÜ 51 Ri fern',39.079,39.079,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE51','Bü 4 BÜ 51 GeRi fern',39.629,39.629,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 52 km 39.590
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,52,NULL,'privatweg',39.590,
          'ntg',true,5.2,5.2,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_geri_id;

  -- BÜ 53 km 39.870
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,53,'Mayersäge','gemeindestrasse',39.870,
          'ntg',false,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,39.327,39.707,39.730,39.707,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,40.305,39.925,39.885,39.925,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_RI_BUE53','Lf 6 BÜ 53 Ri',39.327,39.327,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_RI_BUE53','Lf 7 BÜ 53 Ri',39.707,39.707,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_RI_BUE53','Lf 7 BÜ 53 Ri (5m)',39.771,39.771,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE53','Bü 4 BÜ 53 Ri fern',39.707,39.707,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE53','Bü 4 BÜ 53 Ri nah',39.730,39.730,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_GERI_BUE53','Lf 6 BÜ 53 GeRi',40.305,40.305,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_GERI_BUE53','Lf 7 BÜ 53 GeRi',39.925,39.925,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_GERI_BUE53','Lf 7 BÜ 53 GeRi (5m)',39.788,39.788,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE53','Bü 4 BÜ 53 GeRi fern',39.925,39.925,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE53','Bü 4 BÜ 53 GeRi nah',39.885,39.885,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 54 km 40.111
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,54,NULL,'feldweg',40.111,
          'ntg',false,7.0,10.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,39.876,39.746,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,40.346,40.476,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE54','Bü 4 BÜ 54 Ri fern',39.746,39.746,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE54','Bü 4 BÜ 54 Ri nah',39.876,39.876,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE54','Bü 4 BÜ 54 GeRi fern',40.476,40.476,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE54','Bü 4 BÜ 54 GeRi nah',40.346,40.346,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 55 km 40.796
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,55,NULL,'feldweg',40.796,
          'ntg',false,9.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,40.561,40.431,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,41.031,41.161,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE55','Bü 4 BÜ 55 Ri fern',40.431,40.431,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE55','Bü 4 BÜ 55 Ri nah',40.561,40.561,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE55','Bü 4 BÜ 55 GeRi fern',41.161,41.161,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE55','Bü 4 BÜ 55 GeRi nah',41.031,41.031,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 56 km 40.977
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,56,NULL,'feldweg',40.977,
          'ntg',false,9.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,40.742,40.612,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,41.212,41.342,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE56','Bü 4 BÜ 56 Ri fern',40.612,40.612,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE56','Bü 4 BÜ 56 Ri nah',40.742,40.742,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE56','Bü 4 BÜ 56 GeRi fern',41.342,41.342,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE56','Bü 4 BÜ 56 GeRi nah',41.212,41.212,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 57 km 41.324
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,57,NULL,'feldweg',41.324,
          'ntg',false,9.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,41.089,40.959,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,41.559,41.689,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE57','Bü 4 BÜ 57 Ri fern',40.959,40.959,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE57','Bü 4 BÜ 57 Ri nah',41.089,41.089,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE57','Bü 4 BÜ 57 GeRi fern',41.689,41.689,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE57','Bü 4 BÜ 57 GeRi nah',41.559,41.559,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 58 km 41.635
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,58,'Neuwotzmannsreut','gemeindestrasse',41.635,
          'ntg',false,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,41.210,41.590,41.603,41.590,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,42.070,41.750,41.715,41.750,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_RI_BUE58','Lf 6 BÜ 58 Ri',41.210,41.210,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_RI_BUE58','Lf 7 BÜ 58 Ri',41.590,41.590,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_RI_BUE58','Lf 7 BÜ 58 Ri (5m)',41.627,41.627,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE58','Bü 4 BÜ 58 Ri fern',41.590,41.590,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE58','Bü 4 BÜ 58 Ri nah',41.603,41.603,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_GERI_BUE58','Lf 6 BÜ 58 GeRi',42.070,42.070,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_GERI_BUE58','Lf 7 BÜ 58 GeRi',41.750,41.750,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_GERI_BUE58','Lf 7 BÜ 58 GeRi (5m)',41.643,41.643,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE58','Bü 4 BÜ 58 GeRi fern',41.750,41.750,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE58','Bü 4 BÜ 58 GeRi nah',41.715,41.715,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 59 km 42.312
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,59,'Weg nach Raffelsberg','gemeindestrasse',42.312,
          'ntg',false,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,41.882,42.222,42.247,42.222,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,42.672,42.412,42.447,42.412,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_RI_BUE59','Lf 6 BÜ 59 Ri',41.882,41.882,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_RI_BUE59','Lf 7 BÜ 59 Ri',42.222,42.222,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_RI_BUE59','Lf 7 BÜ 59 Ri (5m)',42.301,42.301,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE59','Bü 4 BÜ 59 Ri fern',42.222,42.222,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE59','Bü 4 BÜ 59 Ri nah',42.247,42.247,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_GERI_BUE59','Lf 6 BÜ 59 GeRi',42.672,42.672,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_GERI_BUE59','Lf 7 BÜ 59 GeRi',42.412,42.412,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_GERI_BUE59','Lf 7 BÜ 59 GeRi (5m)',42.319,42.319,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE59','Bü 4 BÜ 59 GeRi fern',42.412,42.412,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE59','Bü 4 BÜ 59 GeRi nah',42.447,42.447,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 60 km 42.749
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,60,NULL,'privatweg',42.749,
          'ntg',true,6.0,6.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,42.474,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,43.024,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE60','Bü 4 BÜ 60 Ri fern',42.474,42.474,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE60','Bü 4 BÜ 60 GeRi fern',43.024,43.024,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 61 km 43.097
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,61,'Karlsbach Ortseinfahrt','kreisstrasse',43.097,
          'ntg',false,7.0,10.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,42.693,43.073,43.080,43.073,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,43.572,43.192,43.167,43.192,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_RI_BUE61','Lf 6 BÜ 61 Ri',42.693,42.693,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_RI_BUE61','Lf 7 BÜ 61 Ri',43.073,43.073,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_RI_BUE61','Lf 7 BÜ 61 Ri (5m)',43.085,43.085,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE61','Bü 4 BÜ 61 Ri fern',43.073,43.073,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE61','Bü 4 BÜ 61 Ri nah',43.080,43.080,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_GERI_BUE61','Lf 6 BÜ 61 GeRi',43.572,43.572,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_GERI_BUE61','Lf 7 BÜ 61 GeRi',43.192,43.192,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_GERI_BUE61','Lf 7 BÜ 61 GeRi (5m)',43.109,43.109,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE61','Bü 4 BÜ 61 GeRi fern',43.192,43.192,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE61','Bü 4 BÜ 61 GeRi nah',43.167,43.167,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 62 km 43.308
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,62,NULL,'privatweg',43.308,
          'ntg',true,8.0,8.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,43.033,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,43.583,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE62','Bü 4 BÜ 62 Ri fern',43.033,43.033,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE62','Bü 4 BÜ 62 GeRi fern',43.583,43.583,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 63 km 43.355
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,63,NULL,'privatweg',43.355,
          'ntg',true,5.0,5.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,43.085,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,43.630,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE63','Bü 4 BÜ 63 Ri fern',43.085,43.085,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE63','Bü 4 BÜ 63 GeRi fern',43.630,43.630,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 64 km 43.472
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,64,NULL,'privatweg',43.472,
          'ntg',true,5.0,5.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,43.197,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,43.747,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE64','Bü 4 BÜ 64 Ri fern',43.197,43.197,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE64','Bü 4 BÜ 64 GeRi fern',43.747,43.747,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 65 km 43.612
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,65,NULL,'privatweg',43.612,
          'ntg',true,8.0,8.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,43.337,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,43.887,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE65','Bü 4 BÜ 65 Ri fern',43.337,43.337,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE65','Bü 4 BÜ 65 GeRi fern',43.887,43.887,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 66 km 43.834
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,66,'Karlsbach Ortsausfahrt','gemeindestrasse',43.834,
          'ntg',false,10.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,43.407,43.787,43.801,43.787,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,44.261,43.881,43.867,43.881,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_RI_BUE66','Lf 6 BÜ 66 Ri',43.407,43.407,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_RI_BUE66','Lf 7 BÜ 66 Ri',43.787,43.787,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_RI_BUE66','Lf 7 BÜ 66 Ri (5m)',43.821,43.821,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE66','Bü 4 BÜ 66 Ri fern',43.787,43.787,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE66','Bü 4 BÜ 66 Ri nah',43.801,43.801,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_GERI_BUE66','Lf 6 BÜ 66 GeRi',44.261,44.261,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_GERI_BUE66','Lf 7 BÜ 66 GeRi',43.881,43.881,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_GERI_BUE66','Lf 7 BÜ 66 GeRi (5m)',43.822,43.822,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE66','Bü 4 BÜ 66 GeRi fern',43.881,43.881,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE66','Bü 4 BÜ 66 GeRi nah',43.867,43.867,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 67 km 44.321
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,67,NULL,'privatweg',44.321,
          'ntg',true,5.0,5.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,44.046,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,44.596,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE67','Bü 4 BÜ 67 Ri fern',44.046,44.046,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE67','Bü 4 BÜ 67 GeRi fern',44.596,44.596,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 68 km 44.598
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,68,'Werenain Einfahrt Süd','gemeindestrasse',44.598,
          'ntg',false,16.0,13.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,44.153,44.493,44.523,44.493,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,44.778,44.863,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_RI_BUE68','Lf 6 BÜ 68 Ri',44.153,44.153,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_RI_BUE68','Lf 7 BÜ 68 Ri',44.493,44.493,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_RI_BUE68','Lf 7 BÜ 68 Ri (5m)',44.585,44.585,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE68','Bü 4 BÜ 68 Ri fern',44.493,44.493,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE68','Bü 4 BÜ 68 Ri nah',44.523,44.523,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE68','Bü 4 BÜ 68 GeRi fern',44.863,44.863,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE68','Bü 4 BÜ 68 GeRi nah',44.778,44.778,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 69 km 44.694
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,69,NULL,'privatweg',44.694,
          'ntg',true,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,NULL,NOW(),NOW())
  RETURNING id INTO v_geri_id;

  -- BÜ 70 km 44.898
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,70,NULL,'feldweg',44.898,
          'ntg',false,8.0,8.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,44.673,44.553,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,45.123,45.243,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE70','Bü 4 BÜ 70 Ri fern',44.553,44.553,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE70','Bü 4 BÜ 70 Ri nah',44.673,44.673,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE70','Bü 4 BÜ 70 GeRi fern',45.243,45.243,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE70','Bü 4 BÜ 70 GeRi nah',45.123,45.123,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 71 km 45.128
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,71,'Werenain Ausfahrt Nord','gemeindestrasse',45.128,
          'ntg',false,6.5,6.5,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,44.653,44.993,45.028,44.993,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,45.553,45.173,45.160,45.173,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_RI_BUE71','Lf 6 BÜ 71 Ri',44.653,44.653,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_RI_BUE71','Lf 7 BÜ 71 Ri',44.993,44.993,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_RI_BUE71','Lf 7 BÜ 71 Ri (5m)',45.113,45.113,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE71','Bü 4 BÜ 71 Ri fern',44.993,44.993,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE71','Bü 4 BÜ 71 Ri nah',45.028,45.028,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_GERI_BUE71','Lf 6 BÜ 71 GeRi',45.553,45.553,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_GERI_BUE71','Lf 7 BÜ 71 GeRi',45.173,45.173,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_GERI_BUE71','Lf 7 BÜ 71 GeRi (5m)',45.138,45.138,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE71','Bü 4 BÜ 71 GeRi fern',45.173,45.173,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE71','Bü 4 BÜ 71 GeRi nah',45.160,45.160,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 72 km 45.808
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,72,NULL,'privatweg',45.808,
          'ntg',true,6.0,6.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,45.533,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,46.083,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE72','Bü 4 BÜ 72 Ri fern',45.533,45.533,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE72','Bü 4 BÜ 72 GeRi fern',46.083,46.083,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 73 km 46.034
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,73,NULL,'privatweg',46.034,
          'ntg',true,6.0,6.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,45.759,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,46.309,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE73','Bü 4 BÜ 73 Ri fern',45.759,45.759,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE73','Bü 4 BÜ 73 GeRi fern',46.309,46.309,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 74 km 46.254
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,74,NULL,'privatweg',46.254,
          'ntg',true,5.0,5.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,45.979,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,46.529,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE74','Bü 4 BÜ 74 Ri fern',45.979,45.979,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE74','Bü 4 BÜ 74 GeRi fern',46.529,46.529,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 75 km 46.404
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,75,NULL,'feldweg',46.404,
          'ntg',false,8.0,8.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,46.179,46.059,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,46.629,46.749,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE75','Bü 4 BÜ 75 Ri fern',46.059,46.059,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE75','Bü 4 BÜ 75 Ri nah',46.179,46.179,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE75','Bü 4 BÜ 75 GeRi fern',46.749,46.749,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE75','Bü 4 BÜ 75 GeRi nah',46.629,46.629,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 76 km 46.760
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,76,NULL,'feldweg',46.760,
          'ntg',false,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,46.535,46.415,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,46.985,47.105,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE76','Bü 4 BÜ 76 Ri fern',46.415,46.415,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE76','Bü 4 BÜ 76 Ri nah',46.535,46.535,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE76','Bü 4 BÜ 76 GeRi fern',47.105,47.105,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE76','Bü 4 BÜ 76 GeRi nah',46.985,46.985,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 77 km 46.953
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,77,'Grillaberg','gemeindestrasse',46.953,
          'ntg',false,5.0,5.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,46.808,46.728,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,47.078,47.158,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE77','Bü 4 BÜ 77 Ri fern',46.728,46.728,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE77','Bü 4 BÜ 77 Ri nah',46.808,46.808,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE77','Bü 4 BÜ 77 GeRi fern',47.158,47.158,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE77','Bü 4 BÜ 77 GeRi nah',47.078,47.078,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 78 km 47.270
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,78,NULL,'privatweg',47.270,
          'ntg',true,5.0,5.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,46.995,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,47.545,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE78','Bü 4 BÜ 78 Ri fern',46.995,46.995,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE78','Bü 4 BÜ 78 GeRi fern',47.545,47.545,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 79 km 47.424
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,79,NULL,'privatweg',47.424,
          'ntg',true,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,47.149,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,47.699,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE79','Bü 4 BÜ 79 Ri fern',47.149,47.149,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE79','Bü 4 BÜ 79 GeRi fern',47.699,47.699,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 80 km 47.590
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,80,NULL,'feldweg',47.590,
          'ntg',false,8.0,10.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,47.355,47.225,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,47.825,47.955,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE80','Bü 4 BÜ 80 Ri fern',47.225,47.225,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE80','Bü 4 BÜ 80 Ri nah',47.355,47.355,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE80','Bü 4 BÜ 80 GeRi fern',47.955,47.955,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE80','Bü 4 BÜ 80 GeRi nah',47.825,47.825,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 81 km 47.747
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,81,NULL,'privatweg',47.747,
          'ntg',true,5.0,5.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,47.472,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,48.022,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE81','Bü 4 BÜ 81 Ri fern',47.472,47.472,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE81','Bü 4 BÜ 81 GeRi fern',48.022,48.022,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 82 km 48.133
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,82,NULL,'privatweg',48.133,
          'ntg',true,6.0,6.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,47.858,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,48.408,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE82','Bü 4 BÜ 82 Ri fern',47.858,47.858,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE82','Bü 4 BÜ 82 GeRi fern',48.408,48.408,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 83 km 48.246
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,83,NULL,'privatweg',48.246,
          'ntg',true,6.0,6.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,47.971,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,48.521,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE83','Bü 4 BÜ 83 Ri fern',47.971,47.971,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE83','Bü 4 BÜ 83 GeRi fern',48.521,48.521,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 84 km 48.561
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,84,NULL,'privatweg',48.561,
          'ntg',true,5.0,5.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,48.286,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,48.836,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE84','Bü 4 BÜ 84 Ri fern',48.286,48.286,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE84','Bü 4 BÜ 84 GeRi fern',48.836,48.836,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 85 km 48.907
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,85,NULL,'privatweg',48.907,
          'ntg',true,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,NULL,48.632,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,NULL,49.182,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE85','Bü 4 BÜ 85 Ri fern',48.632,48.632,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE85','Bü 4 BÜ 85 GeRi fern',49.182,49.182,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 86 km 49.208
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,86,NULL,'feldweg',49.208,
          'ntg',false,8.0,8.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,NULL,NULL,48.983,48.863,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,NULL,NULL,49.298,49.348,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE86','Bü 4 BÜ 86 Ri fern',48.863,48.863,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE86','Bü 4 BÜ 86 Ri nah',48.983,48.983,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE86','Bü 4 BÜ 86 GeRi fern',49.348,49.348,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE86','Bü 4 BÜ 86 GeRi nah',49.298,49.298,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

  -- BÜ 87 km 49.375
  INSERT INTO inf_level_crossings
    (inf_line_id,tenant_id,bu_number,designation,road_type,km_position,
     technical_security,is_private_way,blocking_distance_ldb_m,blocking_distance_rdb_m,created_at,updated_at)
  VALUES (v_line_id,2,87,'Freyung Einfahrt','gemeindestrasse',49.375,
          'ntg',false,7.0,7.0,NOW(),NOW())
  RETURNING id INTO v_lc_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'ri',50,48.950,49.330,49.343,49.330,NOW(),NOW())
  RETURNING id INTO v_ri_id;
  INSERT INTO inf_level_crossing_sight_results
    (inf_level_crossing_id,direction,veue_current_kmh,
     lf6_current_km,lf7_current_km,bue4_near_current_km,bue4_far_current_km,created_at,updated_at)
  VALUES (v_lc_id,'geri',50,49.462,49.420,49.407,49.420,NOW(),NOW())
  RETURNING id INTO v_geri_id;
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_RI_BUE87','Lf 6 BÜ 87 Ri',48.950,48.950,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_RI_BUE87','Lf 7 BÜ 87 Ri',49.330,49.330,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_RI_BUE87','Bü 4 BÜ 87 Ri fern',49.330,49.330,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_RI_BUE87','Bü 4 BÜ 87 Ri nah',49.343,49.343,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'normal',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf6_type_id,'LF6_GERI_BUE87','Lf 6 BÜ 87 GeRi',49.462,49.462,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf6_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7_type_id,'LF7_GERI_BUE87','Lf 7 BÜ 87 GeRi',49.420,49.420,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_lf7bue_type_id,'LF7NAH_GERI_BUE87','Lf 7 BÜ 87 GeRi (5m)',49.385,49.385,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_lf7bue_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4F_GERI_BUE87','Bü 4 BÜ 87 GeRi fern',49.420,49.420,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());
  INSERT INTO inf_elements (line_id,element_type_id,code,name,km_from,km_to,state,created_at,updated_at)
  VALUES (v_line_id,v_wb_type_id,'BUE4N_GERI_BUE87','Bü 4 BÜ 87 GeRi nah',49.407,49.407,'operational',NOW(),NOW())
  RETURNING id INTO v_elem_id;
  INSERT INTO inf_element_attribute_values (element_id,attribute_id,value_string,created_at,updated_at)
  VALUES (v_elem_id,v_dirval_wb_attr_id,'reverse',NOW(),NOW());

END $$;

COMMIT;

-- Verification
SELECT 'level_crossings' AS tbl, count(*) FROM inf_level_crossings lc JOIN inf_lines l ON l.id=lc.inf_line_id WHERE l.code='5840'
UNION ALL SELECT 'sight_results', count(*) FROM inf_level_crossing_sight_results sr JOIN inf_level_crossings lc ON lc.id=sr.inf_level_crossing_id JOIN inf_lines l ON l.id=lc.inf_line_id WHERE l.code='5840'
UNION ALL SELECT 'signals', count(*) FROM inf_elements e JOIN inf_element_types et ON e.element_type_id=et.id JOIN inf_lines l ON l.id=e.line_id WHERE l.code='5840' AND et.code IN ('lf6_sign','lf7_sign','lf7_bue_sign','whistle_board');