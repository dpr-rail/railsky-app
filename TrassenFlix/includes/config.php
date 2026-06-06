<?php
// ============================================================
// TrassenFlix – Zentrale Konfigurationsdatei
// Alle anpassbaren Werte hier bündeln.
// Diese Datei wird automatisch über db.php in alle Seiten geladen.
// ============================================================

// Datenbank
define('DB_HOST',    'database-5018004967.webspace-host.com');
define('DB_NAME',    'dbs14311527');
define('DB_USER',    'dbu5440558');
define('DB_PASS',    'H?Q5%PpR.E5#=3c');
define('DB_CHARSET', 'utf8mb4');

// Anwendung
define('APP_NAME',  'Ilztalbahn Bestellsystem');
define('APP_URL',   'http://trassenflix.ilztalbahn.eu');
define('APP_COLOR', '#006633');  // Navbar- und Footer-Hintergrundfarbe
define('APP_LANG',  'de');

// Admin-Kontakt (für E-Mail-Benachrichtigungen)
define('ADMIN_EMAIL', 'preis@ilztalbahn-gmbh.de');

// Debug-Modus: true = Fehler anzeigen (Entwicklung), false = Fehler verstecken (Produktion)
define('DEBUG_MODE', false);

// Datei-Upload
define('UPLOAD_DIR',      __DIR__ . '/../uploads/orders/');
define('UPLOAD_MAX_SIZE', 10 * 1024 * 1024);  // 10 MB in Bytes
define('UPLOAD_ALLOWED',  ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx']);

// Railsky-Integration
// Das Admin-Token für den Stammdaten-Sync wird in Admin → Einstellungen
// unter dem Key 'railsky_admin_token' in der settings-Tabelle konfiguriert.
