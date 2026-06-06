\c railsky_evuzehnhausen

BEGIN;

-- ────────────────────────────────────────────────────────────
-- 1. ia_m = d_m setzen (la-Wert aus ODS Zeile 6)
--    Die View sucht nach ia_m, nicht d_m
-- ────────────────────────────────────────────────────────────
UPDATE inf_level_crossing_sight_measurements
SET ia_m = d_m
WHERE ia_m IS NULL
  AND inf_level_crossing_id IN (
      SELECT id FROM inf_level_crossings WHERE inf_line_id = 1 AND bu_number IS NOT NULL
  );

-- ────────────────────────────────────────────────────────────
-- 2. Für la=6m-Zeilen: sa_soll_m aus der la=4m-Zeile
--    desselben Quadranten und BÜ übernehmen.
--    (Näherung: sa_soll(la=6) ≈ sa_soll(la=4) × Faktor je Wegtyp)
--    Faktor: (6 + lF + ds) / (4 + lF + ds)
--      Straße     (lF=12, ds=5): 23/21 ≈ 1.095
--      Privatweg  (lF=18, ds=5): 29/27 ≈ 1.074
--      Fußweg     (lF=0.5, ds=1): 7.5/5.5 ≈ 1.364
-- ────────────────────────────────────────────────────────────
UPDATE inf_level_crossing_sight_measurements m6
SET sa_soll_m = ROUND(
    m4.sa_soll_m * CASE lc.road_type
        WHEN 'fussweg'   THEN 7.5  / 5.5
        WHEN 'privatweg' THEN 29.0 / 27.0
        WHEN 'feldweg'   THEN 29.0 / 27.0
        ELSE                  23.0 / 21.0
    END
, 1)
FROM inf_level_crossing_sight_measurements m4,
     inf_level_crossings lc
WHERE m6.inf_level_crossing_id = m4.inf_level_crossing_id
  AND m6.inf_level_crossing_id = lc.id
  AND m6.quadrant              = m4.quadrant
  AND m6.ia_m                  = 6.0
  AND m4.ia_m                  = 4.0
  AND m6.sa_soll_m             IS NULL
  AND m4.sa_soll_m             IS NOT NULL
  AND lc.inf_line_id           = 1
  AND lc.bu_number             IS NOT NULL;

-- ────────────────────────────────────────────────────────────
-- Ergebnis prüfen
-- ────────────────────────────────────────────────────────────
SELECT
    m.ia_m,
    COUNT(*) AS rows,
    COUNT(m.sa_soll_m)       AS with_soll,
    COUNT(m.sa_ist_current_m) AS with_ist,
    COUNT(CASE WHEN m.sa_soll_m IS NOT NULL AND m.sa_ist_current_m IS NOT NULL THEN 1 END) AS both
FROM inf_level_crossing_sight_measurements m
JOIN inf_level_crossings lc ON lc.id = m.inf_level_crossing_id
WHERE lc.inf_line_id = 1 AND lc.bu_number IS NOT NULL
GROUP BY m.ia_m
ORDER BY m.ia_m;

COMMIT;
