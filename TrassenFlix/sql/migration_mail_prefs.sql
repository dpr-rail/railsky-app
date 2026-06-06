-- ============================================================
-- Migration: Mail-Benachrichtigungseinstellungen pro User
-- ============================================================

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS mail_order_confirm TINYINT(1) NOT NULL DEFAULT 1
    COMMENT 'Bestellbestätigung beim Aufgeben',
  ADD COLUMN IF NOT EXISTS mail_status_change TINYINT(1) NOT NULL DEFAULT 1
    COMMENT 'Statusänderung durch Planer (angeboten/angenommen/abgelehnt)',
  ADD COLUMN IF NOT EXISTS mail_new_order     TINYINT(1) NOT NULL DEFAULT 1
    COMMENT 'Neue Bestellung eingegangen (nur für Planer/Admin)';
