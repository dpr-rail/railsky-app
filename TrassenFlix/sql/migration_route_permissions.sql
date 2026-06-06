-- ============================================================
-- Migration: Strecken-Berechtigungen für Planer & Besteller
-- Auf Produktionsdatenbank ausführen
-- ============================================================

-- 1) Neue Spalten in users-Tabelle
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS is_planner      TINYINT(1) NOT NULL DEFAULT 0 AFTER is_admin,
  ADD COLUMN IF NOT EXISTS can_order       TINYINT(1) NOT NULL DEFAULT 1 AFTER is_planner,
  ADD COLUMN IF NOT EXISTS order_all_routes TINYINT(1) NOT NULL DEFAULT 1 AFTER can_order;

-- 2) Neue Tabelle: Strecken-Berechtigungen pro User
CREATE TABLE IF NOT EXISTS user_route_permissions (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  user_id   INT NOT NULL,
  route_id  INT NOT NULL,
  can_plan  TINYINT(1) NOT NULL DEFAULT 0,
  can_order TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_user_route (user_id, route_id),
  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE CASCADE
);

-- 3) Passwort-Reset-Tabelle (falls noch nicht vorhanden)
CREATE TABLE IF NOT EXISTS password_resets (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  token      VARCHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
