-- ============================================================
-- Migration: Dokumenten-Link pro Strecke
-- ============================================================

ALTER TABLE routes
  ADD COLUMN IF NOT EXISTS docs_url VARCHAR(500) DEFAULT NULL
    COMMENT 'Link zu den betrieblichen Unterlagen';
