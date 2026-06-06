\c railsky_evuzehnhausen;
BEGIN;
DO $$
DECLARE
  v_line_id INT := 1;
  v_lc_id   INT;
BEGIN
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=6.369 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=6.809 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=8.707 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=10.143 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=10.423 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=11.417 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=19.104 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=21.397 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=22.278 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=27.780 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=29.001 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=29.982 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=31.229 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=33.233 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=33.955 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=34.515 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=35.132 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=35.440 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=35.802 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=36.935 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=38.564 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=20 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=38.988 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=20 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=39.780 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=20 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=40.111 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=40.796 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=40.977 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=41.324 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=41.635 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=20 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=42.312 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=20 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=43.097 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=20 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=43.834 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=20 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=44.598 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=20 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=44.898 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=45.128 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=20 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=46.404 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=46.760 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=46.943 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=50 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=47.590 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=49.208 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=10 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
  SELECT id INTO v_lc_id FROM inf_level_crossings WHERE inf_line_id=v_line_id AND km_position=49.375 LIMIT 1;
  IF v_lc_id IS NOT NULL THEN
    UPDATE inf_level_crossing_sight_measurements SET vst_kmh=20 WHERE inf_level_crossing_id=v_lc_id;
  END IF;
END $$;
COMMIT;

SELECT DISTINCT sm.vst_kmh, count(*)
FROM inf_level_crossing_sight_measurements sm
JOIN inf_level_crossings lc ON lc.id=sm.inf_level_crossing_id
JOIN inf_lines l ON l.id=lc.inf_line_id
WHERE l.code='5840'
GROUP BY sm.vst_kmh ORDER BY sm.vst_kmh;