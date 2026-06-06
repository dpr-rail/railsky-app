CREATE TABLE IF NOT EXISTS settings (
    setting_key   VARCHAR(100) NOT NULL,
    setting_value VARCHAR(1000) NOT NULL DEFAULT '',
    PRIMARY KEY (setting_key)
);

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
    ('fee_new_order', '0'),
    ('fee_change',    '0'),
    ('fee_cancel',    '0');
