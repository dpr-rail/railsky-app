<?php
/**
 * CSRF-Schutz Hilfsfunktionen.
 * Wird automatisch über db.php in alle Seiten geladen.
 */

function csrf_token(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        $session_token = $_SESSION['csrf_token'] ?? '';
        if (!$session_token || !hash_equals($session_token, $token)) {
            http_response_code(403);
            die('Ungültige Anfrage (CSRF-Validierung fehlgeschlagen).');
        }
    }
}
