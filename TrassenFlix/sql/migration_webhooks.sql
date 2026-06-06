-- Migration: Webhook-System
-- Datum: 2026-05-03

CREATE TABLE IF NOT EXISTS webhooks (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(255) NOT NULL,
    url_template VARCHAR(1000) NOT NULL,
    method       ENUM('POST','GET') NOT NULL DEFAULT 'POST',
    events       VARCHAR(500) NOT NULL,           -- kommasepariert: order.placed,order.modified,...
    bearer_token VARCHAR(500) DEFAULT NULL,
    is_active    TINYINT(1)  NOT NULL DEFAULT 1,
    created_at   DATETIME    NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS webhook_logs (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    webhook_id    INT NOT NULL,
    event         VARCHAR(50) NOT NULL,
    order_id      INT NOT NULL,
    payload       TEXT,
    http_code     SMALLINT,
    response_body TEXT,
    sent_at       DATETIME NOT NULL DEFAULT NOW(),
    FOREIGN KEY (webhook_id) REFERENCES webhooks(id) ON DELETE CASCADE
);
