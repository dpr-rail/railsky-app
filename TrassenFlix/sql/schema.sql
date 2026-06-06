-- TrassenFlix Datenbankschema
-- Synchronisiert mit Produktionsdatenbank (dbs14311527)

CREATE TABLE companies (
  id   INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL UNIQUE
);

CREATE TABLE users (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  username         VARCHAR(255) NOT NULL UNIQUE,
  email            VARCHAR(255) NOT NULL UNIQUE,
  password_hash    VARCHAR(255) NOT NULL,
  is_admin         TINYINT(1) DEFAULT 0,
  is_planner       TINYINT(1) NOT NULL DEFAULT 0,
  can_order        TINYINT(1) NOT NULL DEFAULT 1,   -- darf Bestellungen aufgeben
  order_all_routes TINYINT(1) NOT NULL DEFAULT 1,   -- alle Strecken oder nur zugewiesene
  company_id       INT DEFAULT NULL,
  is_verified      TINYINT(1) DEFAULT 0,
  force_pw_change  TINYINT(1) DEFAULT 1,
  totp_secret      VARCHAR(255) DEFAULT NULL,
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL
);

CREATE TABLE routes (
  id   INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL UNIQUE
);

CREATE TABLE route_locations (
  id       INT AUTO_INCREMENT PRIMARY KEY,
  route_id INT NOT NULL,
  name     VARCHAR(255) NOT NULL,
  FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE CASCADE
);

CREATE TABLE orders (
  id                   INT AUTO_INCREMENT PRIMARY KEY,
  user_id              INT NOT NULL,
  route_id             INT NOT NULL,
  departure_location_id INT NOT NULL,
  arrival_location_id  INT NOT NULL,
  operation_date       DATE NOT NULL,
  train_number         INT DEFAULT NULL,
  departure_time       DATETIME DEFAULT NULL,
  arrival_time         DATETIME DEFAULT NULL,
  no_offer             TINYINT(1) NOT NULL DEFAULT 0,
  deleted_at           TIMESTAMP NULL DEFAULT NULL,
  created_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (route_id) REFERENCES routes(id),
  FOREIGN KEY (departure_location_id) REFERENCES route_locations(id),
  FOREIGN KEY (arrival_location_id) REFERENCES route_locations(id)
);

CREATE TABLE order_statuses (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  order_id   INT NOT NULL,
  status     VARCHAR(32) NOT NULL,
  changed_by INT NOT NULL,
  changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  comment    TEXT DEFAULT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (changed_by) REFERENCES users(id)
);

CREATE TABLE form_fields (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(255) NOT NULL,
  label       VARCHAR(255) NOT NULL,
  field_type  ENUM('checkbox','radio','text_single','text_multi','date','int','float','time','select_single','select_multiple') NOT NULL,
  field_order INT NOT NULL,
  required    TINYINT(1) DEFAULT 0,
  options     TEXT DEFAULT NULL  -- JSON-kodierte Liste für select/radio
);

CREATE TABLE order_field_values (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  order_id     INT NOT NULL,
  form_field_id INT NOT NULL,
  value        TEXT NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (form_field_id) REFERENCES form_fields(id) ON DELETE CASCADE
);

CREATE TABLE cart (
  id                    INT AUTO_INCREMENT PRIMARY KEY,
  user_id               INT NOT NULL,
  route_id              INT NOT NULL,
  departure_location_id INT NOT NULL,
  arrival_location_id   INT NOT NULL,
  operation_date        DATE NOT NULL,
  train_number          INT DEFAULT NULL,
  departure_time        DATETIME DEFAULT NULL,
  arrival_time          DATETIME DEFAULT NULL,
  no_offer              TINYINT(1) DEFAULT 0,
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (route_id) REFERENCES routes(id),
  FOREIGN KEY (departure_location_id) REFERENCES route_locations(id),
  FOREIGN KEY (arrival_location_id) REFERENCES route_locations(id)
);

CREATE TABLE cart_field_values (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  cart_id       INT NOT NULL,
  form_field_id INT NOT NULL,
  value         TEXT NOT NULL,
  FOREIGN KEY (cart_id) REFERENCES cart(id) ON DELETE CASCADE,
  FOREIGN KEY (form_field_id) REFERENCES form_fields(id) ON DELETE CASCADE
);

CREATE TABLE api_tokens (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  token      VARCHAR(64) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE calendar_tokens (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token   VARCHAR(255) NOT NULL UNIQUE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE order_files (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  order_id      INT NOT NULL,
  filename      VARCHAR(255) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  uploaded_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- Strecken-Berechtigungen pro User (Planen und/oder Bestellen)
CREATE TABLE user_route_permissions (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  user_id   INT NOT NULL,
  route_id  INT NOT NULL,
  can_plan  TINYINT(1) NOT NULL DEFAULT 0,
  can_order TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_user_route (user_id, route_id),
  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE CASCADE
);

-- Für Passwort-Reset (noch nicht implementiert, vorbereitet für auth/forgot_password.php)
CREATE TABLE password_resets (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  token      VARCHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
