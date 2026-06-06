-- Schritt 1: Trip-Felder zu order_trassen hinzufügen
-- (jede Trasse trägt nun ihre eigenen Verbindungsdetails)
ALTER TABLE order_trassen
    ADD COLUMN departure_location_id INT NULL          AFTER operation_date,
    ADD COLUMN arrival_location_id   INT NULL          AFTER departure_location_id,
    ADD COLUMN train_number          INT NULL          AFTER arrival_location_id,
    ADD COLUMN train_type            VARCHAR(50) NULL  AFTER train_number,
    ADD COLUMN departure_time        TIME NULL         AFTER train_type,
    ADD COLUMN arrival_time          TIME NULL         AFTER departure_time,
    ADD COLUMN no_offer              TINYINT(1) NOT NULL DEFAULT 0 AFTER arrival_time;

-- Schritt 2: Bestehende Daten aus orders → order_trassen übernehmen (Backfill)
UPDATE order_trassen ot
JOIN orders o ON o.id = ot.order_id
SET
    ot.departure_location_id = o.departure_location_id,
    ot.arrival_location_id   = o.arrival_location_id,
    ot.train_number          = o.train_number,
    ot.train_type            = COALESCE(o.train_type, 'passenger'),
    ot.departure_time        = o.departure_time,
    ot.arrival_time          = o.arrival_time,
    ot.no_offer              = o.no_offer;

-- Schritt 3: orders.departure_location_id und arrival_location_id nullable machen
-- (neue Orders haben NULL hier; trip-Details stehen in order_trassen)
ALTER TABLE orders
    MODIFY COLUMN departure_location_id INT NULL,
    MODIFY COLUMN arrival_location_id   INT NULL;
