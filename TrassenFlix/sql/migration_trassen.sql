-- Migration: order_trassen Tabelle
-- Schritt 1: Tabelle anlegen
-- Schritt 2: migrate_trassen.php ausführen (Daten übernehmen)
-- Schritt 3: Alte Spalten droppen (unten auskommentiert)

CREATE TABLE IF NOT EXISTS order_trassen (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    order_id       INT NOT NULL,
    operation_date DATE NOT NULL,
    is_cancelled   TINYINT(1) NOT NULL DEFAULT 0,
    cancelled_at   DATETIME NULL DEFAULT NULL,
    cancelled_by   INT NULL DEFAULT NULL,
    is_rejected    TINYINT(1) NOT NULL DEFAULT 0,
    planner_note   VARCHAR(1000) DEFAULT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    INDEX idx_order_id (order_id),
    INDEX idx_date (operation_date)
);

-- Nach erfolgreicher Datenmigration via migrate_trassen.php:
-- ALTER TABLE orders DROP COLUMN IF EXISTS operation_date;
-- ALTER TABLE orders DROP COLUMN IF EXISTS rejected_dates;
