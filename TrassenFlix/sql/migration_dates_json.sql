-- ============================================================
-- Migration: Verkehrstage als JSON (mehrere Tage pro Bestellung)
-- Auf Produktionsdatenbank ausführen
-- ============================================================

-- Bestehende DATE-Werte bleiben als 'YYYY-MM-DD'-String kompatibel
-- (PHP-Code liest: json_decode($val, true) ?? [$val])

ALTER TABLE cart
  MODIFY COLUMN operation_date VARCHAR(255) NOT NULL;

ALTER TABLE orders
  MODIFY COLUMN operation_date VARCHAR(255) NOT NULL,
  ADD COLUMN IF NOT EXISTS rejected_dates TEXT DEFAULT NULL
    COMMENT 'JSON-Array der vom Planer abgelehnten Verkehrstage';
