\c railsky_evuzehnhausen

BEGIN;

-- ────────────────────────────────────────────────────────────
-- 1. Element-Typen für Lf6, Lf7 anlegen (whistle_board id=24 existiert bereits)
-- ────────────────────────────────────────────────────────────
INSERT INTO inf_element_types
    (code, name_de, name_en, is_point_element, is_system_type, is_active,
     show_in_vzg, show_in_timetable, schematic_type, sort_order, created_at, updated_at)
VALUES
    ('lf6_sign', 'Lf 6 – Beginn Geschwindigkeitsbeschränkung', 'Lf 6 – Speed Restriction Start',
     true, true, true, true, false, 'point', 310, NOW(), NOW()),
    ('lf7_sign', 'Lf 7 – Ende Geschwindigkeitsbeschränkung',   'Lf 7 – Speed Restriction End',
     true, true, true, true, false, 'point', 311, NOW(), NOW()),
    ('lf7_bue_sign', 'Lf 7 + Zusatzschild BÜ (Höhersignalisierung)', 'Lf 7 + Level Crossing Supplement',
     true, true, true, true, false, 'point', 312, NOW(), NOW())
ON CONFLICT (code) DO NOTHING;

-- ────────────────────────────────────────────────────────────
-- 2. Lf6-Signale als inf_elements anlegen
-- ────────────────────────────────────────────────────────────
INSERT INTO inf_elements (line_id, element_type_id, code, km_from, state, parent_id, created_at, updated_at)
SELECT
    lc.inf_line_id,
    (SELECT id FROM inf_element_types WHERE code = 'lf6_sign'),
    'LF6_' || UPPER(sr.direction) || '_BUE' || lc.bu_number,
    sr.lf6_current_km,
    'operational',
    lc.inf_element_id,
    NOW(), NOW()
FROM inf_level_crossing_sight_results sr
JOIN inf_level_crossings lc ON lc.id = sr.inf_level_crossing_id
WHERE sr.lf6_current_km IS NOT NULL
  AND lc.inf_line_id = 1
  AND lc.bu_number IS NOT NULL
ON CONFLICT (line_id, code) DO NOTHING;

-- ────────────────────────────────────────────────────────────
-- 3. Lf7-Signale als inf_elements anlegen
-- ────────────────────────────────────────────────────────────
INSERT INTO inf_elements (line_id, element_type_id, code, km_from, state, parent_id, created_at, updated_at)
SELECT
    lc.inf_line_id,
    (SELECT id FROM inf_element_types WHERE code = 'lf7_sign'),
    'LF7_' || UPPER(sr.direction) || '_BUE' || lc.bu_number,
    sr.lf7_current_km,
    'operational',
    lc.inf_element_id,
    NOW(), NOW()
FROM inf_level_crossing_sight_results sr
JOIN inf_level_crossings lc ON lc.id = sr.inf_level_crossing_id
WHERE sr.lf7_current_km IS NOT NULL
  AND lc.inf_line_id = 1
  AND lc.bu_number IS NOT NULL
ON CONFLICT (line_id, code) DO NOTHING;

-- ────────────────────────────────────────────────────────────
-- 4. Bü4 Pfeiftafeln (near) als inf_elements anlegen
-- ────────────────────────────────────────────────────────────
INSERT INTO inf_elements (line_id, element_type_id, code, km_from, state, parent_id, created_at, updated_at)
SELECT
    lc.inf_line_id,
    24,  -- whistle_board
    'BUE4N_' || UPPER(sr.direction) || '_BUE' || lc.bu_number,
    sr.bue4_near_current_km,
    'operational',
    lc.inf_element_id,
    NOW(), NOW()
FROM inf_level_crossing_sight_results sr
JOIN inf_level_crossings lc ON lc.id = sr.inf_level_crossing_id
WHERE sr.bue4_near_current_km IS NOT NULL
  AND lc.inf_line_id = 1
  AND lc.bu_number IS NOT NULL
ON CONFLICT (line_id, code) DO NOTHING;

-- ────────────────────────────────────────────────────────────
-- 5. Bü4 Pfeiftafeln (far) als inf_elements anlegen
-- ────────────────────────────────────────────────────────────
INSERT INTO inf_elements (line_id, element_type_id, code, km_from, state, parent_id, created_at, updated_at)
SELECT
    lc.inf_line_id,
    24,  -- whistle_board
    'BUE4F_' || UPPER(sr.direction) || '_BUE' || lc.bu_number,
    sr.bue4_far_current_km,
    'operational',
    lc.inf_element_id,
    NOW(), NOW()
FROM inf_level_crossing_sight_results sr
JOIN inf_level_crossings lc ON lc.id = sr.inf_level_crossing_id
WHERE sr.bue4_far_current_km IS NOT NULL
  AND lc.inf_line_id = 1
  AND lc.bu_number IS NOT NULL
ON CONFLICT (line_id, code) DO NOTHING;

-- ────────────────────────────────────────────────────────────
-- Ergebnis
-- ────────────────────────────────────────────────────────────
SELECT
    et.code,
    et.name_de,
    COUNT(e.id) AS anzahl_elemente
FROM inf_element_types et
LEFT JOIN inf_elements e ON e.element_type_id = et.id AND e.line_id = 1
WHERE et.code IN ('lf6_sign','lf7_sign','lf7_bue_sign','whistle_board','level_crossing')
GROUP BY et.code, et.name_de
ORDER BY et.code;

COMMIT;
