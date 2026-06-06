-- Unterscheidung: wer hat die Datei hochgeladen?
ALTER TABLE order_files
    ADD COLUMN uploaded_by ENUM('planner','customer','railsky') NOT NULL DEFAULT 'planner' AFTER original_name;
