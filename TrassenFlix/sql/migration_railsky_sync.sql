-- TrassenFlix: Railsky-Synchronisations-Felder
-- Ausführen wenn Railsky-Integration aktiviert wird.
-- Diese Felder ermöglichen die Rückverfolgung welcher TrassenFlix-Eintrag
-- zu welchem Railsky-Eintrag gehört (Railsky ist die führende Stammdaten-Quelle).

ALTER TABLE companies
    ADD COLUMN railsky_id INT NULL UNIQUE COMMENT 'Railsky InfRailwayOperator ID';

ALTER TABLE routes
    ADD COLUMN railsky_id INT NULL UNIQUE COMMENT 'Railsky InfLine ID';

ALTER TABLE route_locations
    ADD COLUMN railsky_id INT NULL UNIQUE COMMENT 'Railsky InfElement ID';

-- Railsky Admin-Token als konfigurierbares Setting (verwaltet über Admin → Einstellungen)
-- Wert leer lassen bis der SuperAdmin den Token einträgt.
INSERT IGNORE INTO settings (setting_key, setting_value)
VALUES ('railsky_admin_token', '');
