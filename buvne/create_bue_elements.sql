\c railsky_evuzehnhausen;

BEGIN;

DO $$
DECLARE
  v_line_id   INT := 1;
  v_type_id   INT := 16;  -- level_crossing element type
  v_rt_attr   INT := 7;   -- road_type attribute
  v_ts_attr   INT := 247; -- technical_security attribute
  v_elem_id   INT;
  rec         RECORD;
BEGIN

  FOR rec IN
    SELECT id, bu_number, designation, km_position,
           road_type AS rt, technical_security AS ts
    FROM inf_level_crossings
    WHERE inf_line_id = v_line_id
    ORDER BY km_position
  LOOP

    -- Skip if already linked
    CONTINUE WHEN rec.id IN (SELECT id FROM inf_level_crossings WHERE inf_element_id IS NOT NULL AND id = rec.id);

    -- Create the inf_element
    INSERT INTO inf_elements
      (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)
    VALUES
      (v_line_id, v_type_id,
       'BUE_' || rec.bu_number,
       COALESCE('BÜ ' || rec.bu_number || CASE WHEN rec.designation IS NOT NULL THEN ' ' || rec.designation ELSE '' END, 'BÜ ' || rec.bu_number),
       rec.km_position, rec.km_position,
       'operational', NOW(), NOW())
    ON CONFLICT (line_id, code) DO UPDATE SET updated_at = NOW()
    RETURNING id INTO v_elem_id;

    -- road_type EAV
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_elem_id, v_rt_attr,
      CASE rec.rt
        WHEN 'gemeindestrasse' THEN 'Gemeindestraße'
        WHEN 'privatweg' THEN 'Privatweg'
        WHEN 'feldweg' THEN 'Feldweg'
        WHEN 'kreisstrasse' THEN 'Kreisstraße'
        WHEN 'landesstrasse' THEN 'Landesstraße'
        WHEN 'bundesstrasse' THEN 'Bundesstraße'
        WHEN 'fussweg' THEN 'Fußweg'
        WHEN 'sonstiger' THEN 'sonstiger'
        ELSE rec.rt
      END,
      NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- technical_security EAV
    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)
    VALUES (v_elem_id, v_ts_attr,
      CASE rec.ts
        WHEN 'ntg' THEN 'Ntg'
        WHEN 'lzg' THEN 'Bli'
        WHEN 'halbschranken' THEN 'Hs'
        WHEN 'schranken' THEN 'S'
        WHEN 'besetzt' THEN 'Po'
        WHEN 'sonstige' THEN 'sonstige'
        ELSE rec.ts
      END,
      NOW(), NOW())
    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;

    -- Link element to level crossing
    UPDATE inf_level_crossings SET inf_element_id = v_elem_id WHERE id = rec.id;

  END LOOP;

END $$;

COMMIT;

SELECT 'elements created' AS info, count(*) FROM inf_level_crossings lc
  JOIN inf_lines l ON l.id=lc.inf_line_id
  WHERE l.code='5840' AND lc.inf_element_id IS NOT NULL
UNION ALL
SELECT 'elements without link', count(*) FROM inf_level_crossings lc
  JOIN inf_lines l ON l.id=lc.inf_line_id
  WHERE l.code='5840' AND lc.inf_element_id IS NULL;