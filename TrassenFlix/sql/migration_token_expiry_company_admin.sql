-- Migration: Token-Ablaufdaten und Unternehmensadmin
-- Datum: 2026-05-03

ALTER TABLE api_tokens
    ADD COLUMN IF NOT EXISTS expires_at    DATETIME      NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS reminder_sent TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE calendar_tokens
    ADD COLUMN IF NOT EXISTS expires_at    DATETIME      NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS reminder_sent TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS is_company_admin TINYINT(1) NOT NULL DEFAULT 0;
