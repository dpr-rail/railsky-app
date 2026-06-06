-- Temporäre Dateianhänge im Warenkorb (werden beim Checkout in order_files kopiert)
CREATE TABLE IF NOT EXISTS cart_files (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    filename      VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    uploaded_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_cart_files_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
