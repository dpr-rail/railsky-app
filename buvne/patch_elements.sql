\c railsky_evuzehnhausen

BEGIN;

-- Step 1: Link 58 existing inf_elements to the imported inf_level_crossings (matching by km)
UPDATE inf_level_crossings lc
SET inf_element_id = e.id
FROM inf_elements e
WHERE e.line_id = 1
  AND e.element_type_id = 16
  AND e.km_from = lc.km_position
  AND lc.bu_number IS NOT NULL
  AND lc.inf_line_id = 1
  AND lc.inf_element_id IS NULL;

-- Step 2: Create inf_elements for the 29 crossings without a matching element
INSERT INTO inf_elements (line_id, element_type_id, code, km_from, state, created_at, updated_at)
SELECT
    1 AS line_id,
    16 AS element_type_id,
    'BUE_' || LPAD(REPLACE(CAST(km_position AS TEXT), '.', ''), 6, '0') AS code,
    km_position AS km_from,
    'operational' AS state,
    NOW(),
    NOW()
FROM inf_level_crossings
WHERE bu_number IS NOT NULL
  AND inf_line_id = 1
  AND inf_element_id IS NULL
ON CONFLICT (line_id, code) DO NOTHING;

-- Step 3: Link those newly created elements to the crossings
UPDATE inf_level_crossings lc
SET inf_element_id = e.id
FROM inf_elements e
WHERE e.line_id = 1
  AND e.element_type_id = 16
  AND e.km_from = lc.km_position
  AND lc.bu_number IS NOT NULL
  AND lc.inf_line_id = 1
  AND lc.inf_element_id IS NULL;

-- Step 4: Delete old duplicate inf_level_crossings (without bu_number, line 5840)
DELETE FROM inf_level_crossings
WHERE bu_number IS NULL
  AND inf_line_id = 1;

-- Verify results
SELECT
    (SELECT COUNT(*) FROM inf_level_crossings WHERE inf_line_id=1) AS level_crossings_line1,
    (SELECT COUNT(*) FROM inf_level_crossings WHERE inf_element_id IS NOT NULL AND inf_line_id=1) AS crossings_with_element,
    (SELECT COUNT(*) FROM inf_elements WHERE element_type_id=16 AND line_id=1) AS elements_total;

COMMIT;
