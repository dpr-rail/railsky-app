-- Migration: order_stops auf Trassen-Ebene (trasse_id statt order_id)
-- Datum: 2026-05-17
--
-- Vorher: order_stops.order_id  → eine Stop-Liste für die gesamte Bestellung
-- Nachher: order_stops.trasse_id → eine Stop-Liste pro Trasse (order_trassen.id)
--
-- Damit können zwei Trassen in einer Bestellung (z.B. Hin- und Rückfahrt)
-- vollständig unterschiedliche Halte, Reihenfolgen und Zeiten haben.
--
-- Voraussetzung: migration_stops.sql wurde bereits ausgeführt.
-- Wenn order_stops noch Daten enthält, werden sie verworfen (Feature ist neu).

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS order_stops;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE order_stops (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    trasse_id         INT NOT NULL                    COMMENT 'FK → order_trassen.id',
    route_location_id INT NOT NULL,
    sort_order        SMALLINT NOT NULL DEFAULT 0     COMMENT 'Reihenfolge im Fahrtweg, 1 = Start',
    arrival_time      TIME NULL,
    departure_time    TIME NULL,
    stop_type_id      INT NULL,
    bemerkung         TEXT NULL,
    FOREIGN KEY (trasse_id)         REFERENCES order_trassen(id)   ON DELETE CASCADE,
    FOREIGN KEY (route_location_id) REFERENCES route_locations(id),
    FOREIGN KEY (stop_type_id)      REFERENCES stop_types(id)      ON DELETE SET NULL,
    INDEX idx_order_stops_trasse_id (trasse_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
