-- Migration: train_type field for orders and cart
-- Matches Railsky InfTrainPath train_type values

ALTER TABLE orders
    ADD COLUMN train_type ENUM('passenger','freight','mixed','work','empty') NOT NULL DEFAULT 'passenger'
    AFTER train_number;

-- operation_date in orders is unused (dates live in order_trassen) — make nullable
ALTER TABLE orders
    MODIFY COLUMN operation_date VARCHAR(255) NULL DEFAULT NULL;

ALTER TABLE cart
    ADD COLUMN train_type ENUM('passenger','freight','mixed','work','empty') NOT NULL DEFAULT 'passenger'
    AFTER train_number;
