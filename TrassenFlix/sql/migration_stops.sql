-- Migration: Zwischenhalte mit Halttypen
-- Reihenfolge: zuerst laufen lassen, dann Railsky "Stammdaten synchronisieren"

-- sort_order in route_locations (Reihenfolge entlang der Strecke = km_from aus Railsky)
ALTER TABLE route_locations
    ADD COLUMN sort_order SMALLINT NOT NULL DEFAULT 0 AFTER name,
    ADD INDEX idx_route_locations_sort (route_id, sort_order);

-- Halttypen (aus Railsky sync oder manuell wenn kein Railsky)
CREATE TABLE IF NOT EXISTS stop_types (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    railsky_id  BIGINT NULL           COMMENT 'Referenz auf inf_stop_types.id in Railsky',
    code        VARCHAR(20) NOT NULL,
    name_de     VARCHAR(255) NOT NULL,
    name_en     VARCHAR(255) NULL,
    sort_order  SMALLINT NOT NULL DEFAULT 0,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_stop_types_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Standard-Halttypen (werden beim Railsky-Sync überschrieben/ergänzt)
INSERT IGNORE INTO stop_types (code, name_de, sort_order) VALUES
  ('Hp',  'Planmäßiger Halt', 10),
  ('beD', 'Bedarfshalt',      20),
  ('D',   'Durchfahrt',       30),
  ('Bh',  'Betriebshalt',     40);

-- Halte im Warenkorb
CREATE TABLE IF NOT EXISTS cart_stops (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    cart_id           INT NOT NULL,
    route_location_id INT NOT NULL,
    sort_order        SMALLINT NOT NULL DEFAULT 0  COMMENT 'Reihenfolge im Fahrtweg, 1=Start',
    arrival_time      TIME NULL,
    departure_time    TIME NULL,
    stop_type_id      INT NULL,
    bemerkung         TEXT NULL,
    FOREIGN KEY (cart_id) REFERENCES cart(id) ON DELETE CASCADE,
    FOREIGN KEY (route_location_id) REFERENCES route_locations(id),
    FOREIGN KEY (stop_type_id) REFERENCES stop_types(id) ON DELETE SET NULL,
    INDEX idx_cart_stops_cart_id (cart_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Halte in Bestellungen
CREATE TABLE IF NOT EXISTS order_stops (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    order_id          INT NOT NULL,
    route_location_id INT NOT NULL,
    sort_order        SMALLINT NOT NULL DEFAULT 0  COMMENT 'Reihenfolge im Fahrtweg, 1=Start',
    arrival_time      TIME NULL,
    departure_time    TIME NULL,
    stop_type_id      INT NULL,
    bemerkung         TEXT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (route_location_id) REFERENCES route_locations(id),
    FOREIGN KEY (stop_type_id) REFERENCES stop_types(id) ON DELETE SET NULL,
    INDEX idx_order_stops_order_id (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
