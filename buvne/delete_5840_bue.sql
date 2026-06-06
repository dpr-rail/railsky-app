\c railsky_evuzehnhausen;

BEGIN;

DO $$
DECLARE
    v_line_id bigint;
    v_elem_ids bigint[];
BEGIN
    SELECT id INTO v_line_id FROM inf_lines WHERE code = '5840';
    IF v_line_id IS NULL THEN RAISE EXCEPTION 'Line 5840 not found'; END IF;

    -- Collect all inf_element IDs linked to level crossings (BÜ-Elemente)
    SELECT ARRAY_AGG(inf_element_id) INTO v_elem_ids
    FROM inf_level_crossings
    WHERE inf_line_id = v_line_id AND inf_element_id IS NOT NULL;

    -- Delete all child tables of inf_level_crossings
    DELETE FROM inf_level_crossing_sight_measurements
    WHERE inf_level_crossing_id IN (
        SELECT id FROM inf_level_crossings WHERE inf_line_id = v_line_id
    );

    DELETE FROM inf_level_crossing_sight_results
    WHERE inf_level_crossing_id IN (
        SELECT id FROM inf_level_crossings WHERE inf_line_id = v_line_id
    );

    DELETE FROM inf_level_crossing_signs
    WHERE inf_level_crossing_id IN (
        SELECT id FROM inf_level_crossings WHERE inf_line_id = v_line_id
    );

    DELETE FROM inf_level_crossing_traffic_counts
    WHERE inf_level_crossing_id IN (
        SELECT id FROM inf_level_crossings WHERE inf_line_id = v_line_id
    );

    DELETE FROM inf_level_crossing_log_entries
    WHERE inf_level_crossing_id IN (
        SELECT id FROM inf_level_crossings WHERE inf_line_id = v_line_id
    );

    -- Delete the level crossings themselves
    DELETE FROM inf_level_crossings WHERE inf_line_id = v_line_id;

    -- Delete linked BÜ-Elemente (level_crossing type elements)
    IF v_elem_ids IS NOT NULL AND array_length(v_elem_ids, 1) > 0 THEN
        DELETE FROM inf_element_attribute_values WHERE element_id = ANY(v_elem_ids);
        DELETE FROM inf_elements WHERE id = ANY(v_elem_ids);
    END IF;

    -- Delete all signal elements for this line (Lf6, Lf7, Lf7_BÜ, whistle_board/Warnbake, andrew_cross)
    -- These have codes matching patterns like LF6_*, LF7_*, BUE4_*, WB_*, AC_*
    DELETE FROM inf_element_attribute_values
    WHERE element_id IN (
        SELECT e.id FROM inf_elements e
        JOIN inf_element_types t ON t.id = e.element_type_id
        WHERE e.line_id = v_line_id
          AND t.code IN ('lf6_sign', 'lf7_sign', 'lf7_bue_sign', 'whistle_board', 'andrew_cross')
    );

    DELETE FROM inf_elements
    WHERE line_id = v_line_id
      AND element_type_id IN (
          SELECT id FROM inf_element_types
          WHERE code IN ('lf6_sign', 'lf7_sign', 'lf7_bue_sign', 'whistle_board', 'andrew_cross')
      );

    RAISE NOTICE 'Deleted all BÜ data and signals for line 5840';
END $$;

COMMIT;
