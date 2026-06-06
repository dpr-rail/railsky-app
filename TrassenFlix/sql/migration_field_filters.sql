-- Migration: Feldoptionen-Filter für User und Firmen
-- Datum: 2026-05-17
--
-- Ermöglicht es Usern und Firmenadmins, bei Auswahlfeldern (radio, select_single,
-- select_multiple, combobox) nur bestimmte Optionen als Standard anzuzeigen.
-- Auflösung: User-Einstellung > Firmen-Einstellung > alle Optionen.

CREATE TABLE IF NOT EXISTS field_option_filters (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    form_field_id INT NOT NULL,
    user_id       INT NULL DEFAULT NULL,     -- gesetzt = userspezifisch
    company_id    INT NULL DEFAULT NULL,     -- gesetzt (user_id=NULL) = firmenweit
    allowed_options JSON NOT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (form_field_id) REFERENCES form_fields(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)       REFERENCES users(id)       ON DELETE CASCADE,
    FOREIGN KEY (company_id)    REFERENCES companies(id)   ON DELETE CASCADE,

    -- Pro User und Feld max. ein Eintrag
    UNIQUE KEY uq_user_field    (user_id,    form_field_id),
    -- Pro Firma und Feld max. ein Eintrag (nur wenn user_id NULL)
    UNIQUE KEY uq_company_field (company_id, form_field_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
